<?php

namespace App\Jobs;

use App\Jobs\Concerns\NotifiesUserOnCompletion;
use App\Models\AccountGlMapping;
use App\Models\ChartOfAccount;
use App\Models\FixedDeposit;
use App\Models\InterestAccrual;
use App\Models\InterestAccrualDetails;
use App\Models\Savings;
use App\Models\SavingsProduct;
use App\Models\User;
use App\Services\FixedDepositLedgerService;
use App\Services\Migration\MifosTargetSavingsFields;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Migrates ACTIVE Mifos target-savings plans. Target savings in this app is
 * a FixedDeposit row with account_type='target_savings' — there is no
 * separate table, and the existing daily EOD job (ProcessFixedDepositMigrate)
 * already sweeps every active FixedDeposit regardless of account_type, so a
 * migrated row just needs to land in a state that job can continue from
 * tomorrow. No new EOD job is needed.
 *
 * Source_Account is matched against savings.account_number (falling back to
 * old_account_number) to resolve the owning borrower — never creates a
 * Borrower or Savings account itself.
 *
 * Money movement is booked against the Migration GL (chart_of_accounts code
 * 99999999), not the customer's live savings balance — that balance already
 * moved inside Mifos, so debiting it again here would double-count it. This
 * mirrors ProcessSavingsCsvJob's opening-balance migration pattern.
 *
 * Interest already accrued in Mifos (Interest_Accrued) is trusted and imported
 * as-is rather than recomputed from start_date — a flat amount*rate/365*days
 * recompute assumes a fixed principal, which does not hold for a target-savings
 * plan whose balance grew via recurring top-ups. It is dated on the Mifos
 * last-accrued date (last_accrued_interest); only the days after that are left
 * for the regular EOD job to accrue.
 */
class ProcessTargetSavingsMigrationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, NotifiesUserOnCompletion;

    public int $timeout = 3600;
    public int $tries = 1;

    protected string $notifyType = 'target_savings_migration';

    protected string $filePath;
    protected int $userId;
    protected ?string $resultCacheKey;
    protected bool $suppressNotification;

    public function __construct(string $filePath, int $userId, ?string $resultCacheKey = null, bool $suppressNotification = false)
    {
        $this->onQueue(config('queue.migration_queue'));
        $this->filePath = $filePath;
        $this->userId = $userId;
        $this->resultCacheKey = $resultCacheKey;
        $this->suppressNotification = $suppressNotification;
    }

    public function handle(): void
    {
        DB::reconnect();

        $fullPath = storage_path('app/' . $this->filePath);
        $errors = [];
        $successCount = 0;
        $skippedDuplicateCount = 0;
        $skippedStatusCount = 0;

        if (!file_exists($fullPath)) {
            $this->failEarly("CSV file not found: {$this->filePath}");
            return;
        }

        $user = User::find($this->userId);
        if (!$user) {
            $this->failEarly("User {$this->userId} not found.");
            return;
        }

        $companyId = $user->company_id;
        $branchId = $user->branch_id;

        $migrationGl = ChartOfAccount::withoutGlobalScopes()
            ->where('code', '99999999')
            ->where('company_id', $companyId)
            ->first();
        if (!$migrationGl) {
            $this->failEarly('Migration GL (code 99999999) not found for company.');
            return;
        }

        // Queue workers have no authenticated user, so CompanyScope is a no-op here — scope explicitly,
        // or another tenant's product and GL mapping can be picked up.
        $savingsProduct = SavingsProduct::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('account_type', 'target_savings')
            ->orderBy('id', 'desc')
            ->first();
        if (!$savingsProduct) {
            $this->failEarly('Target Savings product not found.');
            return;
        }

        $glMapping = $this->resolveTargetSavingsGlMapping((int) $companyId, (int) $savingsProduct->id);
        if (!$glMapping || empty($glMapping->control_gl)) {
            $this->failEarly('Target Savings GL mapping not found.');
            return;
        }

        if (($handle = fopen($fullPath, 'r')) === false) {
            $this->failEarly("Unable to open CSV file: {$this->filePath}");
            return;
        }

        $headers = fgetcsv($handle, 0, ',');
        if (!$headers) {
            fclose($handle);
            $this->failEarly('Invalid or missing header row in CSV file.');
            return;
        }

        $headerMap = [];
        foreach ($headers as $i => $header) {
            $headerMap[strtolower(trim($header))] = $i;
        }

        $today = business_date($companyId)
            ? Carbon::parse(business_date($companyId))->toDateString()
            : Carbon::today()->toDateString();
        $todayDate = Carbon::parse($today);

        // owner_id (borrower id) => Collection of that borrower's existing target-savings rows.
        $existingTargetSavingsCache = [];

        $rowNum = 1;

        try {
            DB::beginTransaction();

            while (($data = fgetcsv($handle, 0, ',')) !== false) {
                $rowNum++;

                $get = function (string $column) use ($headerMap, $data): ?string {
                    $idx = $headerMap[$column] ?? null;
                    if ($idx === null || !isset($data[$idx])) {
                        return null;
                    }
                    $value = trim((string) $data[$idx]);
                    return $value === '' ? null : $value;
                };

                $sourceAccount = $get('source_account');
                $planName = $get('plan_name');
                $status = $get('status');

                if (!$sourceAccount || !$planName || !$status) {
                    $errors[] = "Row {$rowNum}: missing source_account, plan_name, or status";
                    continue;
                }

                if (strtolower($status) !== 'active') {
                    $skippedStatusCount++;
                    continue;
                }

                $savings = Savings::withoutGlobalScopes()
                    ->where('company_id', $companyId)
                    ->where(function ($q) use ($sourceAccount) {
                        $q->where('account_number', $sourceAccount)
                            ->orWhere('old_account_number', $sourceAccount);
                    })
                    ->first();

                if (!$savings) {
                    $errors[] = "Row {$rowNum}: no savings account found for source_account {$sourceAccount}";
                    continue;
                }

                $borrowerId = $savings->borrower_id;

                if (!array_key_exists($borrowerId, $existingTargetSavingsCache)) {
                    $existingTargetSavingsCache[$borrowerId] = FixedDeposit::withoutGlobalScopes()
                        ->where('owner_id', $borrowerId)
                        ->where('account_type', 'target_savings')
                        ->get();
                }

                $accountNo = $get('account_no');
                $startDate = $get('created_date')
                    ? Carbon::parse($get('created_date'))->toDateString()
                    : $today;

                $isDuplicate = $existingTargetSavingsCache[$borrowerId]->contains(function (FixedDeposit $existing) use ($accountNo, $planName, $startDate) {
                    if ($accountNo && $existing->fd_account_no) {
                        return $existing->fd_account_no === $accountNo;
                    }

                    return strcasecmp((string) $existing->deposit_description, $planName) === 0
                        && optional($existing->start_date)->toDateString() === $startDate;
                });

                if ($isDuplicate) {
                    $skippedDuplicateCount++;
                    continue;
                }

                $totalAmount = round((float) ($get('total_amount') ?? 0), 2);
                $interestRate = (float) ($get('interest_rate') ?? $savingsProduct->interest_rate_per_annum ?? 0);
                $maturityDate = $get('maturity_date') ? Carbon::parse($get('maturity_date'))->toDateString() : null;
                $durationDays = $maturityDate
                    ? max(0, (int) Carbon::parse($startDate)->diffInDays(Carbon::parse($maturityDate), true))
                    : 0;

                $accruedBackfill = round((float) ($get('interest_accrued') ?? 0), 2);

                // last_accrued_interest is the date Mifos last accrued this plan up to (inclusive).
                // Date the imported accrual on it, so the EOD job carries on from the next day
                // instead of re-accruing days Mifos already covered. Fall back to the business
                // date only when the column is missing or not a date.
                $lastAccruedRaw = trim((string) ($get('last_accrued_interest') ?? ''));
                $accrualDate = $todayDate->copy();
                if ($lastAccruedRaw !== '' && ! is_numeric($lastAccruedRaw)) {
                    try {
                        $accrualDate = Carbon::parse($lastAccruedRaw)->startOfDay();
                    } catch (\Throwable) {
                        // unparseable — keep the business date
                    }
                }

                // Raw Mifos values; MifosTargetSavingsFields types them (auto_save bool,
                // lowercase frequency, numeric amounts) and adds the auto-save and
                // funding-account keys an app-created plan carries.
                $configuration = MifosTargetSavingsFields::configuration([
                    'migrated_from' => 'mifos',
                    'mifos_source_account' => $sourceAccount,
                    'target_amount' => $get('target_amount'),
                    'initial_amount' => $get('initial_amount'),
                    'recurring_amount' => $get('recurring_amount'),
                    'frequency' => $get('frequency'),
                    'auto_save' => $get('auto_save'),
                    'next_saving_date' => $get('next_saving_date'),
                    'funding_source_type' => $get('funding_source_type'),
                    'funding_source_id' => $get('funding_source_id'),
                    'withholding_tax' => $get('withholding_tax'),
                    'penalty_fee' => $get('penalty_fee'),
                    'amount_paid_out' => $get('amount_paid_out'),
                    'category' => $get('category'),
                ], $savings, $today);

                try {
                    $fd = FixedDeposit::create([
                        'owner' => 'customer',
                        'owner_id' => $borrowerId,
                        ...MifosTargetSavingsFields::fundingColumns($savings),
                        'fd_account_no' => $accountNo,
                        'amount' => $totalAmount,
                        'interest_rate' => $interestRate,
                        'duration_days' => $durationDays,
                        'start_date' => $startDate,
                        'maturity_date' => $maturityDate ?? $startDate,
                        'deposit_description' => $planName,
                        'account_type' => 'target_savings',
                        'status' => 'active',
                        'company_id' => $companyId,
                        'branch_id' => $branchId,
                        'savings_product_id' => $savingsProduct->id,
                        'interest_payment_type' => null,
                        'roll_over_option' => 'no-rollover',
                        'withholding_tax_rate' => $savingsProduct->withholding_tax_rate ?? 10,
                        'penalty_rate' => $savingsProduct->penalty_rate ?? 0,
                        'total_interest_accrued' => $accruedBackfill,
                        'configuration' => $configuration,
                    ]);
                } catch (\Throwable $e) {
                    $errors[] = "Row {$rowNum}: failed to create target savings for source_account {$sourceAccount}: " . $e->getMessage();
                    continue;
                }

                if ($totalAmount > 0) {
                    $batchRef = 'TS-MIGRATE-PRINCIPAL-' . $fd->id . '-' . (int) (microtime(true) * 1000);
                    $narration = "Target Savings Migration Principal for Plan #{$fd->id}";

                    app(FixedDepositLedgerService::class)->post([
                        [
                            'debit_amount' => $totalAmount,
                            'credit_amount' => 0,
                            'coa_id' => $migrationGl->id,
                            'narration' => $narration,
                            'journal_date' => $today,
                            'description' => $narration,
                            'link_id' => $fd->id,
                            'link_type' => 'FixedDeposit',
                            'company_id' => $companyId,
                            'branch_id' => $branchId,
                            'batch_ref' => $batchRef,
                            'created_at' => now(),
                            'updated_at' => now(),
                            'status' => 'approved',
                            'type' => 'debit',
                            // Migration write, not a live customer transaction — see class docblock.
                            'allow_savings_control_gl_post' => true,
                        ],
                        [
                            'credit_amount' => $totalAmount,
                            'debit_amount' => 0,
                            'coa_id' => $glMapping->control_gl,
                            'narration' => $narration,
                            'journal_date' => $today,
                            'description' => $narration,
                            'link_id' => $fd->id,
                            'link_type' => 'FixedDeposit',
                            'company_id' => $companyId,
                            'branch_id' => $branchId,
                            'batch_ref' => $batchRef,
                            'created_at' => now(),
                            'updated_at' => now(),
                            'status' => 'approved',
                            'type' => 'credit',
                        ],
                    ]);
                }

                if ($accruedBackfill > 0) {
                    $dailyInterest = $totalAmount > 0 && $interestRate > 0
                        ? round(($totalAmount * $interestRate / 100) / 365, 6)
                        : 0;
                    $daysSinceStart = max(0, (int) Carbon::parse($startDate)->diffInDays($accrualDate, true));

                    DB::table('interest_accruals')->upsert(
                        [[
                            'link_id' => $fd->id,
                            'link_type' => 'FixedDeposit',
                            'borrower_id' => $borrowerId,
                            'start_date' => $startDate,
                            'interest_per_annum' => $interestRate,
                            'interest_per_day' => $dailyInterest,
                            'daily_accrued_interest' => $accruedBackfill,
                            'company_id' => $companyId,
                            'branch_id' => $branchId,
                            'no_of_days' => $daysSinceStart,
                            'last_accrual_date' => $accrualDate->toDateString(),
                            'status' => 'pending',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]],
                        ['link_id', 'link_type'],
                        ['borrower_id', 'start_date', 'interest_per_annum', 'interest_per_day', 'daily_accrued_interest', 'company_id', 'branch_id', 'no_of_days', 'last_accrual_date', 'status', 'updated_at']
                    );

                    InterestAccrualDetails::create([
                        'link_id' => $fd->id,
                        'link_type' => 'FixedDeposit',
                        'borrower_id' => $borrowerId,
                        'balance' => $totalAmount,
                        'daily_accrued_interest' => $accruedBackfill,
                        'total_accrued_interest' => $accruedBackfill,
                        'interest_rate_per_annum' => $interestRate,
                        'no_of_days' => $daysSinceStart,
                        'accrual_date' => $accrualDate->toDateString(),
                        'month' => $accrualDate->format('Y-m'),
                        'company_id' => $companyId,
                        'branch_id' => $branchId,
                        'status' => 'posted',
                    ]);

                    if (!empty($glMapping->interest_payable_gl)) {
                        $interestBatchRef = 'TS-MIGRATE-INTEREST-' . $fd->id . '-' . (int) (microtime(true) * 1000);
                        $interestNarration = "Target Savings Migration Accrued Interest for Plan #{$fd->id}";

                        app(FixedDepositLedgerService::class)->post([
                            [
                                'debit_amount' => $accruedBackfill,
                                'credit_amount' => 0,
                                'coa_id' => $migrationGl->id,
                                'narration' => $interestNarration,
                                'journal_date' => $today,
                                'description' => $interestNarration,
                                'link_id' => $fd->id,
                                'link_type' => 'FixedDeposit',
                                'company_id' => $companyId,
                                'branch_id' => $branchId,
                                'batch_ref' => $interestBatchRef,
                                'created_at' => now(),
                                'updated_at' => now(),
                                'status' => 'approved',
                                'type' => 'debit',
                                // Migration write, not a live customer transaction — see class docblock.
                                'allow_savings_control_gl_post' => true,
                            ],
                            [
                                'credit_amount' => $accruedBackfill,
                                'debit_amount' => 0,
                                'coa_id' => $glMapping->interest_payable_gl,
                                'narration' => $interestNarration,
                                'journal_date' => $today,
                                'description' => $interestNarration,
                                'link_id' => $fd->id,
                                'link_type' => 'FixedDeposit',
                                'company_id' => $companyId,
                                'branch_id' => $branchId,
                                'batch_ref' => $interestBatchRef,
                                'created_at' => now(),
                                'updated_at' => now(),
                                'status' => 'approved',
                                'type' => 'credit',
                            ],
                        ]);
                    } else {
                        Log::warning('ProcessTargetSavingsMigrationJob: missing interest_payable_gl, skipped interest GL post', [
                            'fd_id' => $fd->id,
                            'company_id' => $companyId,
                        ]);
                    }
                }

                $existingTargetSavingsCache[$borrowerId]->push($fd);
                $successCount++;
            }

            fclose($handle);
            DB::commit();

            $message = "Target savings migration completed. Created: {$successCount}. Not Active (skipped): {$skippedStatusCount}. Already migrated (skipped): {$skippedDuplicateCount}. Errors: " . count($errors) . '.';

            if (!empty($errors)) {
                Log::warning('ProcessTargetSavingsMigrationJob: row-level errors', [
                    'company_id' => $companyId,
                    'file_path' => $this->filePath,
                    'error_count' => count($errors),
                    'errors' => $errors,
                ]);
            }

            if (!$this->suppressNotification) {
                $this->notifyUser($message, $successCount, count($errors), $errors);
            }
            $this->storeSummaryResult([
                'success' => true,
                'message' => $message,
                'success_count' => $successCount,
                'skipped_status_count' => $skippedStatusCount,
                'skipped_count' => $skippedDuplicateCount,
                'error_count' => count($errors),
                'errors' => $errors,
            ]);
        } catch (\Throwable $e) {
            if (isset($handle) && is_resource($handle)) {
                fclose($handle);
            }
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            Log::error('ProcessTargetSavingsMigrationJob failed and rolled back.', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            if (!$this->suppressNotification) {
                $this->notifyUser('Target savings migration failed and was rolled back: ' . $e->getMessage(), 0, count($errors), $errors);
            }
            $this->storeSummaryResult([
                'success' => false,
                'message' => 'Target savings migration failed and was rolled back: ' . $e->getMessage(),
                'success_count' => 0,
                'skipped_status_count' => $skippedStatusCount,
                'skipped_count' => $skippedDuplicateCount,
                'error_count' => count($errors) ?: 1,
                'errors' => $errors ?: [$e->getMessage()],
            ]);
        }
    }

    private function resolveTargetSavingsGlMapping(int $companyId, int $productId): ?AccountGlMapping
    {
        return AccountGlMapping::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('product_type', 'target_savings')
            ->where('product_id', $productId)
            ->first()
            ?? AccountGlMapping::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('product_type', 'fixed_deposit')
            ->where('product_id', $productId)
            ->first();
    }

    private function failEarly(string $message): void
    {
        Log::error('ProcessTargetSavingsMigrationJob: ' . $message);
        if (!$this->suppressNotification) {
            $this->notifyUser($message, 0, 0, [$message]);
        }
        $this->storeSummaryResult([
            'success' => false,
            'message' => $message,
            'success_count' => 0,
            'skipped_status_count' => 0,
            'skipped_count' => 0,
            'error_count' => 1,
            'errors' => [$message],
        ]);
    }

    protected function storeSummaryResult(array $summary): void
    {
        if (!$this->resultCacheKey) {
            return;
        }

        Cache::put($this->resultCacheKey, $summary, now()->addMinutes(15));
    }
}
