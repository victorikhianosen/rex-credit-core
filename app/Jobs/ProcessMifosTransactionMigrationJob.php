<?php

namespace App\Jobs;

use App\Models\Savings;
use App\Models\SavingsTransaction;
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

/**
 * Backfills savings_transactions for accounts already created by the
 * borrower+savings Mifos migration. This is a transaction-log/audit backfill,
 * not a balance-accurate ledger: `balance` is always 0.00 (satisfies the
 * NOT NULL column) and `balance_after` is left null — historical running
 * balances are not reconstructed. SavingsLedgerService is never called and
 * Savings.available_balance/ledger_balance are never touched, consistent with
 * the borrower+savings migration's "balances start at 0" design.
 *
 * Unlike ProcessMifosMigrationJob/ProcessBusinessApplicationMigrationJob
 * (one transaction wrapping the whole file), this job commits every 500 rows
 * — transaction-history exports are typically far larger than account/business
 * lists, so a single all-or-nothing transaction risks very long lock times.
 * A failure partway through leaves earlier chunks committed rather than
 * cleanly rolled back.
 */
class ProcessMifosTransactionMigrationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, NotifiesUserOnCompletion;

    public int $timeout = 3600;
    public int $tries = 1;

    protected string $notifyType = 'mifos_transaction_migration';

    protected string $filePath;
    protected int $userId;
    protected ?string $resultCacheKey;
    protected bool $suppressNotification;

    private const CHUNK_SIZE = 500;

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
        $processedReferences = [];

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
        $staffId = $user->staff->id ?? null;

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

        // Queue workers have no authenticated user, so CompanyScope is a no-op here — scope explicitly.
        $savingsByAccountNumber = Savings::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->get(['id', 'borrower_id', 'account_number'])
            ->keyBy('account_number');

        $existingReferences = SavingsTransaction::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->pluck('id', 'reference')
            ->toArray();

        $rowNum = 1;
        $rowsSinceCommit = 0;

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

                $respCode = $get('payment_rsp_code');
                $reference = $get('tran_ref_no');
                $accountNo = $get('account_no');

                if ($respCode !== '000') {
                    $skipped[] = "Row {$rowNum}: tran_ref_no " . ($reference ?? '(missing)') . " — payment_rsp_code '" . ($respCode ?? '') . "' != 000";
                    continue;
                }

                if (!$reference) {
                    $errors[] = "Row {$rowNum}: missing tran_ref_no";
                    continue;
                }

                if (isset($existingReferences[$reference])) {
                    $skipped[] = "Row {$rowNum}: tran_ref_no {$reference} — already migrated (SavingsTransaction #{$existingReferences[$reference]})";
                    continue;
                }

                if (!$accountNo || !$savingsByAccountNumber->has($accountNo)) {
                    $errors[] = "Row {$rowNum}: no migrated savings account found for account_no " . ($accountNo ?? '(missing)');
                    continue;
                }

                $crDr = strtoupper((string) $get('cr_dr'));
                if (!in_array($crDr, ['C', 'D'], true)) {
                    $errors[] = "Row {$rowNum}: unrecognized cr_dr \"" . ($get('cr_dr') ?? '') . "\" for tran_ref_no {$reference} — expected C or D";
                    continue;
                }

                $amount = (float) str_replace(',', '', (string) $get('amount'));
                $transactionDate = $this->parseDate($get('tran_date'));
                if (!$transactionDate) {
                    $errors[] = "Row {$rowNum}: invalid or missing tran_date for tran_ref_no {$reference}";
                    continue;
                }

                $savings = $savingsByAccountNumber->get($accountNo);
                $status = $get('status');
                $statusId = (strtolower((string) $status) === 'success') ? 'Successful' : $status;
                $cardNo = $get('card_no');

                $data_json = json_encode([
                    'value_date' => $get('value_date'),
                    'notes' => $get('notes'),
                    'created_date' => $get('created_date'),
                    'geo_location' => $get('geo_location'),
                    'beneficiary_account' => $get('beneficiary_account'),
                    'beneficiary_name' => $get('beneficiary_name'),
                    'sender_name' => $get('sender_name'),
                    'sender_account' => $get('sender_account'),
                    // Raw Mifos channel value (e.g. "MOBILE"/"POS"/"USSD") — not stored in the
                    // `channel` column, which SavingsTransaction::booted() force-normalizes to a
                    // fixed app-internal allow-list (admin/mobile/pos/whatsapp/system/web) and
                    // silently collapses anything else to "system", discarding the real value.
                    'channel_type' => $get('channel_type'),
                ]);

                try {
                    $transaction = SavingsTransaction::create([
                        'company_id' => $companyId,
                        'branch_id' => $branchId,
                        'borrower_id' => $savings->borrower_id,
                        'savings_id' => $savings->id,
                        'staff_id' => $staffId,
                        'reference' => $reference,
                        'transaction_amount' => $amount,
                        'balance' => 0,
                        'balance_after' => null,
                        'transaction_date' => $transactionDate->format('Y-m-d'),
                        'financial_date' => $transactionDate->format('Y-m-d'),
                        'transaction_time' => $transactionDate->format('H:i:s'),
                        'transaction_type' => $crDr === 'C' ? 'credit' : 'debit',
                        'transaction_description' => $get('tran_desc') ?? 'Migrated transaction',
                        'debit' => $crDr === 'D' ? $amount : null,
                        'credit' => $crDr === 'C' ? $amount : null,
                        'amount_signed' => $crDr === 'C' ? $amount : -$amount,
                        'status_id' => $statusId,
                        'comment' => $cardNo,
                        'data' => $data_json,
                    ]);
                } catch (\Throwable $e) {
                    $errors[] = "Row {$rowNum}: failed to create transaction for {$reference}: " . $e->getMessage();
                    continue;
                }

                $existingReferences[$reference] = $transaction->id;
                $processedReferences[] = $reference;
                $successCount++;
                $rowsSinceCommit++;

                if ($rowsSinceCommit >= self::CHUNK_SIZE) {
                    DB::commit();
                    DB::beginTransaction();
                    $rowsSinceCommit = 0;
                }
            }

            fclose($handle);
            DB::commit();

            $message = "Mifos transaction migration completed. Created: {$successCount}. Skipped: " . count($skipped) . '. Errors: ' . count($errors) . '.';

            if (!empty($errors) || !empty($skipped)) {
                Log::warning('ProcessMifosTransactionMigrationJob: row-level errors/skips', [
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
                'references' => array_values(array_unique($processedReferences)),
                'errors' => $errors,
                'skipped' => $skipped,
            ]);
        } catch (\Throwable $e) {
            if (isset($handle) && is_resource($handle)) {
                fclose($handle);
            }
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            Log::error('ProcessMifosTransactionMigrationJob failed partway through (earlier committed chunks remain).', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'success_count_before_failure' => $successCount,
            ]);
            if (!$this->suppressNotification) {
                $this->notifyUser('Mifos transaction migration failed partway through: ' . $e->getMessage() . " ({$successCount} rows were already committed before the failure.)", $successCount, count($errors), $errors, $skipped);
            }
            $this->storeSummaryResult([
                'success' => false,
                'message' => 'Mifos transaction migration failed partway through: ' . $e->getMessage(),
                'success_count' => $successCount,
                'skipped_count' => count($skipped),
                'error_count' => count($errors) ?: 1,
                'references' => array_values(array_unique($processedReferences)),
                'errors' => $errors ?: [$e->getMessage()],
                'skipped' => $skipped,
            ]);
        }
    }

    /**
     * Accepts a handful of common export date formats, with or without a time
     * component. Returns null (row error) rather than guessing on failure.
     */
    private function parseDate(?string $value): ?\DateTime
    {
        if (!$value) {
            return null;
        }

        $formats = [
            'Y-m-d H:i:s',
            'Y-m-d\TH:i:s',
            'd/m/Y H:i:s',
            'd-m-Y H:i:s',
            'Y-m-d',
            'd/m/Y',
            'd-m-Y',
            'm/d/Y',
        ];

        foreach ($formats as $format) {
            $parsed = \DateTime::createFromFormat($format, $value);
            if ($parsed !== false) {
                return $parsed;
            }
        }

        $timestamp = strtotime($value);
        return $timestamp !== false ? (new \DateTime())->setTimestamp($timestamp) : null;
    }

    private function failEarly(string $message): void
    {
        Log::error('ProcessMifosTransactionMigrationJob: ' . $message);
        if (!$this->suppressNotification) {
            $this->notifyUser($message, 0, 0, [$message]);
        }
        $this->storeSummaryResult([
            'success' => false,
            'message' => $message,
            'success_count' => 0,
            'skipped_count' => 0,
            'error_count' => 1,
            'references' => [],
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
