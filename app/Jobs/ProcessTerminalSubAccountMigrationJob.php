<?php

namespace App\Jobs;

use App\Models\BusinessApplication;
use App\Models\Savings;
use App\Models\Terminal;
use App\Models\User;
use App\Services\SavingsSubAccounts\SavingsSubAccountAdminService;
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
 * Imports legacy terminal/merchant data where the terminal often does NOT
 * already exist in this system. Every terminal ends up with its own
 * sub-account: a legacy virtual terminal's already-issued NUBAN is reused
 * as-is; a terminal that had none (it settled straight into the merchant's
 * main account) gets a freshly minted savings_sub_account number.
 *
 * Per row:
 * 1. `account_no` locates the EXISTING parent `savings` row (never created
 *    here) — gives company_id/borrower_id for everything else. The business
 *    comes from the optional `business_code` column (business_applications.
 *    serial_number), falling back to the parent's business_id.
 * 2. `serial_no` locates the `terminals` row, globally (not scoped to a
 *    company — a terminal serial number is physical hardware, treated as
 *    unique system-wide). Creates it if missing; if found, its
 *    savings_id/savings_account_number/borrower_id/business_id/company_id
 *    are always overwritten to match the resolved parent (deliberate —
 *    the sheet is treated as authoritative for this import, confirmed
 *    with the business owner).
 * 3. `terminal_virtual_account_no`, when present, becomes the sub-account's
 *    account_number verbatim (normalized to digits, zero-padded to 10).
 *    SavingsSubAccountAdminService::createFromImport() validates it against
 *    every account-bearing table before insert and advances the
 *    `savings_sub_account` mint sequence's cursor past it if needed, so a
 *    later fresh mint can never re-issue a number this import already
 *    claimed. When blank, createMintedForTerminal() mints a new number.
 *    Rows with a legacy number always run first, so within one file no mint
 *    can take a legacy number that is still waiting to be imported.
 *
 * No ledger/GL posting happens here — total_received starts at 0 and only
 * ever moves via a real external inbound credit, handled entirely by
 * rexmobileapp's own RexAppAdapter::processFtDc() /ft/dc rail.
 */
class ProcessTerminalSubAccountMigrationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, NotifiesUserOnCompletion;

    public int $timeout = 3600;
    public int $tries = 1;

    protected string $notifyType = 'terminal_sub_account_migration';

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

    public function handle(SavingsSubAccountAdminService $adminService): void
    {
        DB::reconnect();

        $fullPath = storage_path('app/'.$this->filePath);
        $errors = [];
        $skipped = [];
        $successCount = 0;
        $mintedCount = 0;

        if (! file_exists($fullPath)) {
            $this->failEarly("CSV file not found: {$this->filePath}");

            return;
        }

        $user = User::find($this->userId);
        if (! $user) {
            $this->failEarly("User {$this->userId} not found.");

            return;
        }

        if (($handle = fopen($fullPath, 'r')) === false) {
            $this->failEarly("Unable to open CSV file: {$this->filePath}");

            return;
        }

        $headers = fgetcsv($handle, 0, ',');
        if (! $headers) {
            fclose($handle);
            $this->failEarly('Invalid or missing header row in CSV file.');

            return;
        }

        $headerMap = [];
        foreach ($headers as $i => $header) {
            $headerMap[strtolower(trim($header))] = $i;
        }

        $required = ['account_no', 'serial_no', 'terminal_virtual_account_no'];
        $missingColumns = array_diff($required, array_keys($headerMap));
        if (! empty($missingColumns)) {
            fclose($handle);
            $this->failEarly('Missing required column(s): '.implode(', ', $missingColumns));

            return;
        }

        // Read the whole file first so rows carrying a legacy number can run
        // before any row that needs a freshly minted one: legacy numbers live in
        // the same savings_sub_account range, and createFromImport() moves the
        // sequence cursor past each one, so a later mint can never take a
        // legacy number that is still waiting to be imported.
        $rows = [];
        $rowNum = 1;
        while (($data = fgetcsv($handle, 0, ',')) !== false) {
            $rowNum++;
            $rows[$rowNum] = $data;
        }
        fclose($handle);

        $subAccountIdx = $headerMap['terminal_virtual_account_no'];
        $hasLegacyNumber = fn (array $data) => trim((string) ($data[$subAccountIdx] ?? '')) !== '';
        $rows = array_filter($rows, $hasLegacyNumber) + array_filter($rows, fn ($data) => ! $hasLegacyNumber($data));

        try {
            DB::beginTransaction();

            foreach ($rows as $rowNum => $data) {
                $get = function (string $column) use ($headerMap, $data): ?string {
                    $idx = $headerMap[$column] ?? null;
                    if ($idx === null || ! isset($data[$idx])) {
                        return null;
                    }
                    $value = trim((string) $data[$idx]);

                    return $value === '' ? null : $value;
                };

                $accountNo = $get('account_no');
                $serialNo = $get('serial_no');
                $rawSubAccountNo = $get('terminal_virtual_account_no');

                if (! $accountNo || ! $serialNo) {
                    $errors[] = "Row {$rowNum}: missing account_no or serial_no";

                    continue;
                }

                // --- Step 1: normalize the legacy number, if the terminal had one ---
                // Blank = the terminal settled straight into the main account in the
                // old system; it gets a freshly minted sub-account number instead.
                $normalizedAccountNo = null;
                if ($rawSubAccountNo !== null) {
                    $digitsOnly = preg_replace('/\D/', '', $rawSubAccountNo);
                    if ($digitsOnly === '' || strlen($digitsOnly) > 10) {
                        $errors[] = "Row {$rowNum}: terminal_virtual_account_no {$rawSubAccountNo} is not a valid account number — malformed";

                        continue;
                    }
                    $normalizedAccountNo = str_pad($digitsOnly, 10, '0', STR_PAD_LEFT);
                }

                // --- Step 2: resolve the existing parent Savings row ---
                $parent = Savings::withoutGlobalScopes()->where('account_number', $accountNo)->first();
                if (! $parent) {
                    $errors[] = "Row {$rowNum}: no savings account found with account_no {$accountNo}";

                    continue;
                }

                // --- Step 3: find-or-create the Terminal, globally by serial_no ---
                // business_code picks the business explicitly — the parent's own
                // business_id is only the fallback, because one account can own
                // several businesses and the parent row holds just one of them.
                $businessId = $parent->business_id;
                $businessCode = $get('business_code');
                if ($businessCode) {
                    $businessId = BusinessApplication::withoutGlobalScopes()
                        ->where('company_id', $parent->company_id)
                        ->where('serial_number', $businessCode)
                        ->value('id');
                    if (! $businessId) {
                        $errors[] = "Row {$rowNum}: no business application found with business_code {$businessCode}";

                        continue;
                    }
                }

                $terminal = Terminal::withoutGlobalScopes()->where('serial_no', $serialNo)->first();

                $linkage = [
                    'savings_id' => $parent->id,
                    'savings_account_number' => $parent->account_number,
                    'borrower_id' => $parent->borrower_id,
                    'business_id' => $businessId,
                    'company_id' => $parent->company_id,
                ];

                if (! $terminal) {
                    $terminal = Terminal::create(array_merge($linkage, [
                        'serial_no' => $serialNo,
                        'merchant_id' => $get('merchant_id'),
                        'terminal_id' => $get('terminal_id'),
                        'status' => $get('terminal_status') ?? 'active',
                    ]));
                } else {
                    // Always overwrite to match the sheet — confirmed
                    // deliberate, not a defensive/additive-only backfill.
                    $terminal->update($linkage);
                }

                $merchantName = $get('merchant_name');
                $label = $get('label') ?? "Terminal {$serialNo}";
                $accountName = $get('account_name');
                if (! $accountName) {
                    $business = $businessId
                        ? BusinessApplication::withoutGlobalScopes()->find($businessId)
                        : null;
                    $accountName = mb_substr(trim(($merchantName ?? $business?->business_name ?? 'Business').' - '.$label), 0, 191);
                }

                $identity = [
                    'account_name' => $accountName,
                    'label' => $label,
                    'business_id' => $businessId,
                    // Inbound credits only route to an active sub-account, so an
                    // inactive legacy terminal keeps its number without going live.
                    'status' => strtolower((string) $get('terminal_status')) === 'inactive' ? 'inactive' : 'active',
                ];

                // --- Step 4: create the sub-account, linked to both ---
                try {
                    if ($normalizedAccountNo !== null) {
                        $adminService->createFromImport($parent, $terminal, $normalizedAccountNo, $identity);
                    } else {
                        $adminService->createMintedForTerminal($parent, $terminal, $identity);
                        $mintedCount++;
                    }
                } catch (\RuntimeException $e) {
                    if ($e->getMessage() === 'SUB_ACCOUNT_ALREADY_EXISTS') {
                        $skipped[] = "Row {$rowNum}: terminal {$serialNo} already has a savings sub-account";
                    } elseif ($e->getMessage() === 'SEQUENCE_CURSOR_INSIDE_LEGACY_RANGE') {
                        $errors[] = "Row {$rowNum}: terminal {$serialNo} — no sub-account created: the savings_sub_account number sequence is still inside the range reserved for legacy virtual accounts (up to ".SavingsSubAccountAdminService::LEGACY_RESERVED_THROUGH.'). Advance account_number_sequences.last_minted past it, then re-upload.';
                    } else {
                        $errors[] = "Row {$rowNum}: {$e->getMessage()} for terminal {$serialNo}"
                            .($normalizedAccountNo !== null ? " (terminal_virtual_account_no {$normalizedAccountNo})" : ' (new sub-account number)');
                    }

                    continue;
                }

                $successCount++;
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('ProcessTerminalSubAccountMigrationJob: import failed, rolled back', [
                'file' => $this->filePath,
                'error' => $e->getMessage(),
            ]);
            $this->failEarly('Import failed: '.$e->getMessage());

            return;
        }

        $message = "Terminal savings sub-account import complete: {$successCount} created ({$mintedCount} with a newly issued number), ".count($skipped).' skipped, '.count($errors).' error(s).';

        Log::warning('ProcessTerminalSubAccountMigrationJob: import summary', [
            'file' => $this->filePath,
            'success_count' => $successCount,
            'skipped_count' => count($skipped),
            'error_count' => count($errors),
        ]);

        if (! $this->suppressNotification) {
            $this->notifyUser($message, $successCount, count($skipped), $errors, $skipped);
        }

        $this->storeSummaryResult($successCount, $skipped, $errors);
    }

    private function failEarly(string $message): void
    {
        if (! $this->suppressNotification) {
            $this->notifyUser($message, 0, 0, [$message], []);
        }

        $this->storeSummaryResult(0, [], [$message]);
    }

    private function storeSummaryResult(int $successCount, array $skipped, array $errors): void
    {
        if (! $this->resultCacheKey) {
            return;
        }

        Cache::put($this->resultCacheKey, [
            'success_count' => $successCount,
            'skipped' => $skipped,
            'errors' => $errors,
        ], now()->addHours(6));
    }
}
