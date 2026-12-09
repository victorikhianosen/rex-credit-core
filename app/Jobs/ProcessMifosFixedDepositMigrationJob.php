<?php

namespace App\Jobs;

use App\Models\AccountGlMapping;
use App\Models\ChartOfAccount;
use App\Models\FixedDeposit;
use App\Models\Savings;
use App\Models\SavingsProduct;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Jobs\Concerns\NotifiesUserOnCompletion;
use App\Services\FixedDepositLedgerService;
use Carbon\Carbon;

/**
 * Backfills fixed_deposits from a Mifos term-deposit export. Rows whose
 * Status is Paid/Completed/Terminated are historical/closed — created as-is,
 * total_interest_accrued taken directly from the CSV. Active/Waiting Approval
 * rows are still live, so after creation this calls
 * ProcessFixedDepositMigrate::handleSingle($fd) — the exact same backdated
 * catch-up accrual mechanism FixedDepositController already uses right after
 * creating a new FD — rather than reimplementing the interest math here.
 *
 * Unlike the borrower+savings/business-application jobs (one transaction
 * wrapping the whole file), this does not wrap the file in a single
 * transaction: handleSingle() performs its own DB writes (accrual upserts,
 * GL posting) outside any transaction control when called standalone, same
 * as its existing call site — each row is its own unit of work.
 */
class ProcessMifosFixedDepositMigrationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, NotifiesUserOnCompletion;

    public int $timeout = 3600;
    public int $tries = 1;

    protected string $notifyType = 'mifos_fixed_deposit_migration';

    protected string $filePath;
    protected int $userId;
    protected ?string $resultCacheKey;
    protected bool $suppressNotification;

    /** CSV Status value (lowercased, trimmed) => [enum value, needs interest calc] */
    private const STATUS_MAP = [
        'active' => ['active', true],
        'waiting approval' => ['awaiting_approval', true],
        'paid' => ['paid', false],
        'completed' => ['matured', false],
        'terminated' => ['terminated', false],
    ];

    /** CSV interest_type value (lowercased, trimmed) => enum value */
    private const INTEREST_TYPE_MAP = [
        'end_of_tenure' => 'end_of_contract',
        'end of tenure' => 'end_of_contract',
        'upfront' => 'upfront',
        'monthly' => 'drop_interest_monthly',
        'drop_interest_monthly' => 'drop_interest_monthly',
    ];

    /** CSV rollover value (lowercased, trimmed) => enum value */
    private const ROLLOVER_MAP = [
        'no_rollover' => 'no_rollover',
        'no rollover' => 'no_rollover',
        'only_principal' => 'only_principal',
        'principal only' => 'only_principal',
        'roll_over_with_interest' => 'roll_over_with_interest',
        'principal and interest' => 'roll_over_with_interest',
    ];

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
        $skipped = [];
        $successCount = 0;
        $processedAccountNumbers = [];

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

        // Queue workers have no authenticated user, so CompanyScope is a no-op here — scope explicitly.
        $fdProducts = SavingsProduct::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('account_type', 'fixed_deposit')
            ->get();

        if ($fdProducts->count() !== 1) {
            $this->failEarly(
                $fdProducts->isEmpty()
                    ? 'No fixed_deposit savings product found for this company. Create one before running this migration.'
                    : 'Multiple fixed_deposit savings products found for this company (' . $fdProducts->pluck('product_name')->implode(', ') . ') — this migration cannot tell which one to use.'
            );
            return;
        }

        $fdProduct = $fdProducts->first();

        // Loan and savings products share an id space: without the type filter a
        // loan product's mapping with the same id can match.
        $glMapping = AccountGlMapping::withoutGlobalScopes()
            ->where('product_id', $fdProduct->id)
            ->where('company_id', $companyId)
            ->whereIn('product_type', ['fixed_deposit', 'savings'])
            ->orderByRaw("product_type = 'fixed_deposit' DESC")
            ->orderBy('id')
            ->first();

        if (!$glMapping) {
            $this->failEarly("No AccountGlMapping found for the fixed_deposit product \"{$fdProduct->product_name}\" — Active/Waiting Approval rows need this to calculate interest accrued. Create the GL mapping before running this migration.");
            return;
        }

        // Active deposits carry their principal into rexcore's GL: Dr Migration GL,
        // Cr the FD control GL, linked to the new deposit — same as the target
        // savings migration — so the GL holds what the deposit says it holds.
        $migrationGl = ChartOfAccount::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('code', '99999999')
            ->first();

        if (!$migrationGl || empty($glMapping->control_gl)) {
            $this->failEarly(!$migrationGl
                ? 'Migration GL (code 99999999) not found for this company — Active rows need it to book their principal.'
                : "The GL mapping for \"{$fdProduct->product_name}\" has no control GL — Active rows need it to book their principal.");
            return;
        }

        $journalDate = business_date($companyId)
            ? Carbon::parse(business_date($companyId))->toDateString()
            : Carbon::today()->toDateString();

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

        $savingsByAccountNumber = Savings::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->get(['id', 'borrower_id', 'account_number'])
            ->keyBy('account_number');

        $existingFdAccountNumbers = FixedDeposit::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->pluck('id', 'fd_account_no')
            ->toArray();

        $rowNum = 1;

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

            $csvId = $get('id');
            $sourceAccount = $get('source_account');
            $rawStatus = $get('status');
            $fdAccountNo = 'MIFOS-FD-' . ($csvId ?? $rowNum);

            $statusEntry = $rawStatus ? (self::STATUS_MAP[strtolower($rawStatus)] ?? null) : null;
            if (!$statusEntry) {
                $errors[] = "Row {$rowNum}: unrecognized Status \"" . ($rawStatus ?? '') . "\" — expected Active, Waiting Approval, Paid, Completed, or Terminated";
                continue;
            }
            [$status, $needsInterestCalc] = $statusEntry;

            if (isset($existingFdAccountNumbers[$fdAccountNo])) {
                $skipped[] = "Row {$rowNum}: {$fdAccountNo} — already migrated (FixedDeposit #{$existingFdAccountNumbers[$fdAccountNo]})";
                continue;
            }

            if (!$sourceAccount || !$savingsByAccountNumber->has($sourceAccount)) {
                $errors[] = "Row {$rowNum}: no savings account found for source_account " . ($sourceAccount ?? '(missing)');
                continue;
            }

            $amount = (float) str_replace(',', '', (string) $get('amount'));
            $startDate = $get('created_date');
            $maturityDate = $get('maturity_date');

            if (!$startDate) {
                $errors[] = "Row {$rowNum}: missing created_date (used as start_date) for {$fdAccountNo}";
                continue;
            }

            $savings = $savingsByAccountNumber->get($sourceAccount);
            $interestAccrued = $get('interest_accrued');

            // last_accrued_interest is the date Mifos last accrued this deposit up to
            // (inclusive). The catch-up accrual stops there instead of at the business
            // date, so the EOD job carries on from the next day without re-accruing days
            // Mifos already covered. Missing or not a date: accrue up to the business date.
            $lastAccruedRaw = trim((string) ($get('last_accrued_interest') ?? ''));
            $accruedThrough = null;
            if ($lastAccruedRaw !== '' && ! is_numeric($lastAccruedRaw)) {
                try {
                    $accruedThrough = Carbon::parse($lastAccruedRaw)->startOfDay();
                } catch (\Throwable) {
                    // unparseable — fall back to the business date
                }
            }

            $descriptionParts = array_filter([
                $get('plan_name') ? "Plan: {$get('plan_name')}" : null,
                $get('funding_source_type') ? "Funding source: {$get('funding_source_type')}" : null,
                $get('document_url') ? "Document: {$get('document_url')}" : null,
                $get('payment_stage') ? "Payment stage: {$get('payment_stage')}" : null,
                $get('request_status') ? "Request status: {$get('request_status')}" : null,
                $get('created_by') ? "Created by: {$get('created_by')}" : null,
            ]);
            $description = 'Migrated from Mifos (id ' . ($csvId ?? '?') . ')' . (empty($descriptionParts) ? '' : ' — ' . implode('; ', $descriptionParts));

            try {
                $fd = DB::transaction(function () use (
                    $savings, $amount, $fdAccountNo, $get, $startDate, $maturityDate, $description, $fdProduct,
                    $interestAccrued, $status, $companyId, $branchId, $migrationGl, $glMapping, $journalDate
                ) {
                    $fd = FixedDeposit::create([
                        'owner' => 'customer',
                        'owner_id' => $savings->borrower_id,
                        'amount' => $amount,
                        'fd_account_no' => $fdAccountNo,
                        'interest_rate' => (float) str_replace(',', '', (string) $get('interest_rate')),
                        'duration_days' => (int) $get('duration'),
                        'start_date' => $startDate,
                        'maturity_date' => $maturityDate,
                        'deposit_description' => $description,
                        'savings_product_id' => $fdProduct->id,
                        'interest_payment_type' => $this->normalize($get('interest_type'), self::INTEREST_TYPE_MAP, 'end_of_contract'),
                        'total_interest_payable' => $get('expected_interest') !== null ? (float) str_replace(',', '', $get('expected_interest')) : null,
                        'total_interest_accrued' => $interestAccrued !== null ? (float) str_replace(',', '', $interestAccrued) : 0,
                        'roll_over_option' => $this->normalize($get('rollover'), self::ROLLOVER_MAP, 'no_rollover'),
                        'withholding_tax_rate' => $get('withholding_tax') !== null ? (float) str_replace(',', '', $get('withholding_tax')) : null,
                        'penalty_rate' => $get('penalty_rate') !== null ? (float) str_replace(',', '', $get('penalty_rate')) : null,
                        'status' => $status,
                        'company_id' => $companyId,
                        'branch_id' => $branchId,
                    ]);

                    if ($status === 'active' && $amount > 0) {
                        $this->postPrincipal($fd, $amount, (int) $migrationGl->id, (int) $glMapping->control_gl, $journalDate, $companyId, $branchId);
                    }

                    return $fd;
                });
            } catch (\Throwable $e) {
                $errors[] = "Row {$rowNum}: failed to create fixed deposit {$fdAccountNo}: " . $e->getMessage();
                continue;
            }

            if ($needsInterestCalc) {
                try {
                    (new ProcessFixedDepositMigrate($companyId))->handleSingle($fd, $accruedThrough);
                } catch (\Throwable $e) {
                    $errors[] = "Row {$rowNum}: {$fdAccountNo} created, but interest accrual calculation failed: " . $e->getMessage();
                }
            }

            $existingFdAccountNumbers[$fdAccountNo] = $fd->id;
            $processedAccountNumbers[] = $fdAccountNo;
            $successCount++;
        }

        fclose($handle);

        $message = "Mifos fixed deposit migration completed. Created: {$successCount}. Already migrated (skipped): " . count($skipped) . '. Errors: ' . count($errors) . '.';

        if (!empty($errors) || !empty($skipped)) {
            Log::warning('ProcessMifosFixedDepositMigrationJob: row-level errors/skips', [
                'company_id' => $companyId,
                'file_path' => $this->filePath,
                'error_count' => count($errors),
                'errors' => $errors,
                'skipped_count' => count($skipped),
                'skipped' => $skipped,
            ]);
        }

        if (!$this->suppressNotification) {
            $this->notifyUser($message, $successCount, count($errors), $errors, $skipped);
        }
        $this->storeSummaryResult([
            'success' => true,
            'message' => $message,
            'success_count' => $successCount,
            'skipped_count' => count($skipped),
            'error_count' => count($errors),
            'account_numbers' => array_values(array_unique($processedAccountNumbers)),
            'errors' => $errors,
            'skipped' => $skipped,
        ]);
    }

    private function postPrincipal(FixedDeposit $fd, float $amount, int $migrationGlId, int $controlGlId, string $journalDate, int $companyId, ?int $branchId): void
    {
        $batchRef = 'MIFOS-FD-PRINCIPAL-' . $fd->id;
        $narration = "Mifos FD Migration Principal for {$fd->fd_account_no}";
        $line = [
            'narration' => $narration,
            'description' => $narration,
            'journal_date' => $journalDate,
            'link_id' => $fd->id,
            'link_type' => 'FixedDeposit',
            'company_id' => $companyId,
            'branch_id' => $branchId,
            'batch_ref' => $batchRef,
            'status' => 'approved',
            'created_at' => now(),
            'updated_at' => now(),
            // Migration write, not a live customer transaction; the FD control GL
            // can also be a savings product's control GL.
            'allow_savings_control_gl_post' => true,
        ];

        app(FixedDepositLedgerService::class)->post([
            $line + ['coa_id' => $migrationGlId, 'debit_amount' => $amount, 'credit_amount' => 0, 'type' => 'debit'],
            $line + ['coa_id' => $controlGlId, 'debit_amount' => 0, 'credit_amount' => $amount, 'type' => 'credit'],
        ]);
    }

    private function normalize(?string $value, array $map, string $default): string
    {
        if ($value === null) {
            return $default;
        }

        return $map[strtolower(trim($value))] ?? $default;
    }

    private function failEarly(string $message): void
    {
        Log::error('ProcessMifosFixedDepositMigrationJob: ' . $message);
        if (!$this->suppressNotification) {
            $this->notifyUser($message, 0, 0, [$message]);
        }
        $this->storeSummaryResult([
            'success' => false,
            'message' => $message,
            'success_count' => 0,
            'skipped_count' => 0,
            'error_count' => 1,
            'account_numbers' => [],
            'errors' => [$message],
            'skipped' => [],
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
