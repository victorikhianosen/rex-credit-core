<?php

namespace App\Jobs;

use App\Models\AccountGlMapping;
use App\Models\Borrower;
use App\Models\ChartOfAccount;
use App\Models\Savings;
use App\Models\SavingsProduct;
use App\Models\User;
use App\Services\SavingsLedgerService;
use App\Services\Sls\BalanceEnquiryService;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * One chunk of a Mifos migration run. HomeController::add_bulk_mifos_migration_csv
 * groups the rows into persons and passes with MifosMigrationPlanner, splits
 * each pass into chunks holding at most `services.sls_esb.concurrency` ACTIVE
 * rows, and runs the passes one Bus::batch after another (dispatchPasses), so
 * a person's second account is only processed once the first one exists.
 * FinalizeMifosMigrationJob merges the per-chunk results into one report and
 * sends the single completion notification.
 *
 * Each chunk runs in three phases:
 *
 *  A. Filter (no HTTP, no transaction): the additive-only skip rules — not
 *     ACTIVE, missing fields, duplicate in file, savings account already
 *     exists, no resolvable savings product, email ambiguous across several
 *     borrowers. It also resolves which existing Borrower (if any) the new
 *     account attaches to — see filterRows().
 *     Only rows that would actually be created reach phase B, so the slow
 *     balance endpoint is never called for a row that would be skipped anyway.
 *  B. Balance check (no transaction): BalanceEnquiryService reads every
 *     candidate's live SLS balance in one pooled wave. Rows whose
 *     availableBalance != currentBalance, whose balance is negative, or whose
 *     enquiry failed are skipped and reported — never migrated.
 *  C. Create + post (one DB transaction): Borrower (if new) and Savings are
 *     created at a 0 balance, then every positive balance is credited through
 *     SavingsLedgerService::postBatch — Dr Migration GL (99999999) / Cr the
 *     product's savings control GL — which raises available_balance and
 *     ledger_balance together. If posting fails the whole chunk rolls back, so
 *     an account never exists without its opening balance.
 *
 * One chunk is one pooled wave (plus at most one retry wave), which keeps a
 * chunk well under the database queue's 90s retry_after.
 *
 * Additive-only: a row whose savings account number already exists is
 * skipped; a row that belongs to an existing borrower only gets a new Savings
 * row attached — the Borrower is never updated. Re-running the same or an
 * overlapping export is always safe.
 *
 * Savings product: the CSV's savings_product column names it; customer_category
 * (CATEGORY_PRODUCT_MAP) is only the fallback when it is blank or unknown.
 *
 * Borrower rows are created through Eloquent (not insertOrIgnore) so the
 * SafeEncrypted cast on bvn/nin runs and those values are encrypted at rest.
 */
class ProcessMifosMigrationJob implements ShouldQueue
{
    use Batchable, Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 85;
    public int $tries = 1;

    /** customer_category (lowercased) => fallback savings product name when the CSV has no usable savings_product */
    public const CATEGORY_PRODUCT_MAP = [
        'individual' => 'Rex Channels',
        'business' => 'RexBiz',
        'merchant' => 'Rex Merchants',
    ];

    /** Report outcomes, also used by FinalizeMifosMigrationJob for the summary. */
    public const CREATED_POSTED = 'created_posted';
    public const CREATED_ZERO = 'created_zero_balance';
    public const SKIPPED_NOT_ACTIVE = 'skipped_not_active';
    public const SKIPPED_DUPLICATE = 'skipped_duplicate_in_file';
    public const SKIPPED_EXISTS = 'skipped_account_exists';
    public const SKIPPED_EMAIL_MATCH = 'skipped_email_match';
    public const SKIPPED_MISMATCH = 'skipped_balance_mismatch';
    public const SKIPPED_NEGATIVE = 'skipped_negative_balance';
    public const SKIPPED_CHECK_FAILED = 'skipped_balance_check_failed';
    public const ERROR = 'error';
    public const ROLLED_BACK = 'rolled_back';

    public function __construct(
        protected string $filePath,
        protected int $userId,
        protected string $runId,
        protected int $chunkIndex,
        protected int $firstRow,
        protected int $lastRow,
        /** CSV line number => line number of the first occurrence of the same account_no */
        protected array $duplicateRows = [],
        /** CSV line numbers this chunk owns; empty = every row in firstRow..lastRow */
        protected array $rowNumbers = [],
        /** CSV line number => account numbers of the same person's other rows (MifosMigrationPlanner) */
        protected array $siblings = [],
    ) {
        $this->onQueue(config('queue.migration_queue'));
    }

    public static function storageDir(string $runId): string
    {
        return 'mifos_migration/' . $runId;
    }

    /**
     * Runs the planner's passes one after another — pass N+1's batch is only
     * dispatched from pass N's finally callback — then finalizes the run.
     *
     * @param  array<int, ProcessMifosMigrationJob[]>  $passes  list of per-pass job lists
     */
    public static function dispatchPasses(array $passes, string $runId, int $userId): void
    {
        $jobs = array_shift($passes);

        if (!$jobs) {
            FinalizeMifosMigrationJob::dispatch($runId, $userId);
            return;
        }

        Bus::batch($jobs)
            ->name("Mifos-Migration-{$runId}")
            ->onQueue(config('queue.migration_queue'))
            ->allowFailures()   // one failed chunk must not cancel the rest
            ->finally(function () use ($passes, $runId, $userId) {
                ProcessMifosMigrationJob::dispatchPasses($passes, $runId, $userId);
            })
            ->dispatch();
    }

    public function handle(SavingsLedgerService $savingsLedger, BalanceEnquiryService $balanceEnquiry): void
    {
        if ($this->batch()?->cancelled()) {
            return;
        }

        // Queue workers reuse connections that may have timed out while this job waited in the queue.
        DB::reconnect();

        $report = [];

        try {
            $rows = $this->readRows();
        } catch (\Throwable $e) {
            $this->writeChunkResult([], "Could not read rows {$this->firstRow}-{$this->lastRow}: " . $e->getMessage());
            return;
        }

        $user = User::find($this->userId);
        $setup = $user ? $this->loadSetup($user->company_id) : null;

        if (!$user || is_string($setup)) {
            $reason = !$user ? "User {$this->userId} not found." : $setup;
            foreach ($rows as $rowNum => $row) {
                $report[$rowNum] = $this->line($rowNum, $row, self::ERROR, $reason);
            }
            $this->writeChunkResult($report);
            return;
        }

        $companyId = $user->company_id;
        $branchId = $user->branch_id;
        $staffId = $user->staff->id ?? null;

        // ── Phase A: additive-only filter ──────────────────────────────────
        $candidates = $this->filterRows($rows, $companyId, $setup, $report);

        // ── Phase B: live balance check, outside any transaction ──────────
        $balances = $candidates
            ? $balanceEnquiry->fetchMany(array_column($candidates, 'account_no'))
            : [];

        $toCreate = [];
        foreach ($candidates as $rowNum => $row) {
            $result = $balances[$row['account_no']] ?? ['status' => 'error', 'error' => 'No balance enquiry result'];

            if ($result['status'] === 'error') {
                $report[$rowNum] = $this->line($rowNum, $row, self::SKIPPED_CHECK_FAILED, $result['error']);
                continue;
            }

            $available = $this->naira($result['available_kobo']);
            $current = $this->naira($result['current_kobo']);

            if ($result['status'] === 'mismatch') {
                $report[$rowNum] = $this->line($rowNum, $row, self::SKIPPED_MISMATCH, 'availableBalance and currentBalance differ by a kobo or more', $available, $current);
                continue;
            }

            if ($result['current_kobo'] < 0) {
                $report[$rowNum] = $this->line($rowNum, $row, self::SKIPPED_NEGATIVE, 'Balance is negative', $available, $current);
                continue;
            }

            $toCreate[$rowNum] = $row + ['balance_kobo' => $result['current_kobo']];
        }

        // ── Phase C: create accounts and post opening balances ────────────
        if ($toCreate) {
            $this->createAndPost($toCreate, $companyId, $branchId, $staffId, $setup, $savingsLedger, $report);
        }

        ksort($report);
        $this->writeChunkResult(array_values($report));
    }

    /**
     * @return array<int, array>  CSV line number => consumed columns
     */
    private function readRows(): array
    {
        $handle = fopen(storage_path('app/' . $this->filePath), 'r');
        if ($handle === false) {
            throw new \RuntimeException("Unable to open CSV file: {$this->filePath}");
        }

        try {
            $headers = fgetcsv($handle, 0, ',');
            if (!$headers) {
                throw new \RuntimeException('Invalid or missing header row in CSV file.');
            }

            $headerMap = [];
            foreach ($headers as $i => $header) {
                $headerMap[strtolower(trim($header))] = $i;
            }

            $columns = ['account_no', 'account_name', 'status', 'email', 'mobile_no', 'bvn', 'national_id', 'customer_category', 'customer_tier', 'savings_product'];
            $owned = $this->rowNumbers ? array_flip($this->rowNumbers) : null;
            $rows = [];
            $rowNum = 1;

            while (($data = fgetcsv($handle, 0, ',')) !== false) {
                $rowNum++;
                if ($rowNum < $this->firstRow) {
                    continue;
                }
                if ($rowNum > $this->lastRow) {
                    break;
                }
                if ($owned !== null && !isset($owned[$rowNum])) {
                    continue;
                }

                $row = [];
                foreach ($columns as $column) {
                    $idx = $headerMap[$column] ?? null;
                    $value = ($idx !== null && isset($data[$idx])) ? trim((string) $data[$idx]) : '';
                    $row[$column] = $value === '' ? null : $value;
                }

                $rawMobile = $row['mobile_no'];
                $row['mobile_no'] = $this->normalizeMobileNo($rawMobile);
                $row['mobile_note'] = $rawMobile !== null && $row['mobile_no'] === null
                    ? "mobile_no '{$rawMobile}' is not an 11-digit number — phone left blank"
                    : null;

                $rows[$rowNum] = $row;
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }

    /**
     * Queue workers have no authenticated user, so CompanyScope is a no-op here — scope explicitly.
     *
     * @return array|string  setup, or the reason the chunk cannot run
     */
    private function loadSetup(int $companyId): array|string
    {
        $categoryProducts = [];
        foreach (self::CATEGORY_PRODUCT_MAP as $category => $productName) {
            $productId = SavingsProduct::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->where('account_type', 'savings')
                ->where('product_name', $productName)
                ->value('id');

            if (!$productId) {
                return "Missing required savings product \"{$productName}\" for this company.";
            }
            $categoryProducts[$category] = $productId;
        }

        $migrationGlCode = config('posting.migration_gl_code', '99999999');
        $migrationGlId = ChartOfAccount::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('code', $migrationGlCode)
            ->value('id');

        if (!$migrationGlId) {
            return "Migration GL ({$migrationGlCode}) not found for company.";
        }

        $glMappings = AccountGlMapping::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('product_type', 'savings')
            ->get()
            ->keyBy('product_id');

        foreach ($categoryProducts as $category => $productId) {
            if (empty($glMappings[$productId]->control_gl ?? null)) {
                return 'Missing savings control GL mapping for product "' . self::CATEGORY_PRODUCT_MAP[$category] . '".';
            }
        }

        // A CSV savings_product names the product directly; the category map is only the fallback.
        $productsByName = SavingsProduct::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('account_type', 'savings')
            ->pluck('id', 'product_name')
            ->mapWithKeys(fn ($id, $name) => [strtolower(trim($name)) => $id])
            ->all();

        return [
            'category_products' => $categoryProducts,
            'products_by_name' => $productsByName,
            'migration_gl_id' => $migrationGlId,
            'gl_mappings' => $glMappings,
        ];
    }

    /**
     * The savings product for a row: the CSV's savings_product when it names a
     * product of this company that has a control GL, else the customer_category
     * fallback. Returns [productId|null, note] — the note explains a fallback.
     */
    private function resolveProduct(array $row, array $setup): array
    {
        $named = $row['savings_product'];
        $note = '';

        if ($named !== null) {
            $productId = $setup['products_by_name'][strtolower($named)] ?? null;
            if ($productId && !empty($setup['gl_mappings'][$productId]->control_gl ?? null)) {
                return [$productId, ''];
            }
            $note = $productId
                ? "savings_product \"{$named}\" has no savings control GL mapping — used customer_category fallback"
                : "savings_product \"{$named}\" not found — used customer_category fallback";
        }

        return [$setup['category_products'][strtolower((string) $row['customer_category'])] ?? null, $note];
    }

    /**
     * Phase A. Returns the rows that would be created, each with its
     * savings_product_id and the borrower_id it attaches to (null = create a
     * new Borrower) resolved. A new account attaches to an existing Borrower,
     * in order, when:
     *   1. a Borrower already has unique_number == account_no;
     *   2. one of the same person's other accounts (planner siblings) already
     *      exists as a Savings row — earlier pass, or an earlier upload;
     *   3. exactly one Borrower has the same email and its BVN does not
     *      contradict the row's. Different BVN = different person sharing an
     *      email, so a new Borrower is created instead.
     * Attaching only adds a Savings row; the Borrower itself is never updated.
     */
    private function filterRows(array $rows, int $companyId, array $setup, array &$report): array
    {
        $accountNos = array_values(array_filter(array_column($rows, 'account_no')));
        $emails = array_values(array_unique(array_map('strtolower', array_filter(array_column($rows, 'email')))));
        $siblingNos = array_values(array_unique(array_merge([], ...array_values(array_intersect_key($this->siblings, $rows)))));

        $existingSavings = $accountNos
            ? Savings::withoutGlobalScopes()->where('company_id', $companyId)->whereIn('account_number', $accountNos)->pluck('id', 'account_number')->all()
            : [];

        $existingBorrowers = $accountNos
            ? Borrower::withoutGlobalScopes()->where('company_id', $companyId)->whereIn('unique_number', $accountNos)->pluck('id', 'unique_number')->all()
            : [];

        $siblingBorrowers = $siblingNos
            ? Savings::withoutGlobalScopes()->where('company_id', $companyId)->whereIn('account_number', $siblingNos)->pluck('borrower_id', 'account_number')->all()
            : [];

        // Loaded as models (not plucked) so the SafeEncrypted bvn can be compared in PHP.
        $existingByEmail = $emails
            ? Borrower::withoutGlobalScopes()->where('company_id', $companyId)->whereIn(DB::raw('LOWER(email)'), $emails)->get(['id', 'email', 'bvn'])
                ->groupBy(fn (Borrower $b) => strtolower(trim((string) $b->email)))->all()
            : [];

        $candidates = [];
        foreach ($rows as $rowNum => $row) {
            $accountNo = $row['account_no'];

            if (!$row['status'] || strtoupper($row['status']) !== 'ACTIVE') {
                $report[$rowNum] = $this->line($rowNum, $row, self::SKIPPED_NOT_ACTIVE, "Status '" . ($row['status'] ?? '') . "' is not ACTIVE");
                continue;
            }

            if (!$accountNo || !$row['account_name']) {
                $report[$rowNum] = $this->line($rowNum, $row, self::ERROR, 'Missing account_no or account_name');
                continue;
            }

            if (isset($this->duplicateRows[$rowNum])) {
                $report[$rowNum] = $this->line($rowNum, $row, self::SKIPPED_DUPLICATE, "Duplicate of row {$this->duplicateRows[$rowNum]} in this file");
                continue;
            }

            if (isset($existingSavings[$accountNo])) {
                $report[$rowNum] = $this->line($rowNum, $row, self::SKIPPED_EXISTS, "Savings account {$accountNo} already exists");
                continue;
            }

            [$savingsProductId, $note] = $this->resolveProduct($row, $setup);
            if (!$savingsProductId) {
                $report[$rowNum] = $this->line($rowNum, $row, self::ERROR, ($note !== '' ? "{$note}, but " : '') . 'unrecognized customer_category "' . ($row['customer_category'] ?? '') . '" — expected individual, business, or merchant');
                continue;
            }

            if ($row['mobile_note']) {
                $note = trim("{$note}; {$row['mobile_note']}", '; ');
            }

            $borrowerId = $existingBorrowers[$accountNo] ?? null;

            if (!$borrowerId) {
                foreach ($this->siblings[$rowNum] ?? [] as $siblingNo) {
                    if (!empty($siblingBorrowers[$siblingNo])) {
                        $borrowerId = (int) $siblingBorrowers[$siblingNo];
                        $note = trim("{$note}; attached to borrower #{$borrowerId} via sibling account {$siblingNo}", '; ');
                        break;
                    }
                }
            }

            if (!$borrowerId && $row['email']) {
                $matches = collect($existingByEmail[strtolower($row['email'])] ?? [])
                    ->filter(fn (Borrower $b) => !$this->bvnConflicts($b->bvn, $row['bvn']));

                if ($matches->count() > 1) {
                    $report[$rowNum] = $this->line($rowNum, $row, self::SKIPPED_EMAIL_MATCH, "Email {$row['email']} matches {$matches->count()} existing borrowers (ids " . $matches->pluck('id')->implode(', ') . ') — cannot tell which one owns this account');
                    continue;
                }

                if ($matches->count() === 1) {
                    $borrowerId = (int) $matches->first()->id;
                    $note = trim("{$note}; attached to borrower #{$borrowerId} via email {$row['email']}", '; ');
                }
            }

            $candidates[$rowNum] = $row + [
                'savings_product_id' => $savingsProductId,
                'borrower_id' => $borrowerId,
                'note' => $note,
            ];
        }

        return $candidates;
    }

    /** Both BVNs present and different = two different people. */
    private function bvnConflicts(?string $existing, ?string $incoming): bool
    {
        $existing = $existing !== null ? trim($existing) : '';
        $incoming = $incoming !== null ? trim($incoming) : '';

        return $existing !== '' && $incoming !== '' && $existing !== $incoming;
    }

    /**
     * Phase C. Everything (borrowers, savings, ledger posting) commits or rolls back together.
     */
    private function createAndPost(array $toCreate, int $companyId, ?int $branchId, ?int $staffId, array $setup, SavingsLedgerService $savingsLedger, array &$report): void
    {
        $batchRef = 'MIFOSMIG-' . $this->runId . '-' . $this->chunkIndex;
        $transactionDate = business_date($companyId) ?? now()->toDateString();
        $nowTs = now()->toDateTimeString();
        $nowTime = now()->toTimeString();

        $events = [];
        $snapshot = [];
        $created = [];

        DB::beginTransaction();

        try {
            foreach ($toCreate as $rowNum => $row) {
                $accountNo = $row['account_no'];

                // Savepoint per row: a failed borrower/savings insert rolls back only that row.
                try {
                    $savings = DB::transaction(function () use ($row, $accountNo, $companyId, $branchId, $staffId) {
                        $borrowerId = $row['borrower_id'];
                        $tier = $this->normalizeKycTier($row['customer_tier']);

                        if (!$borrowerId) {
                            $borrowerId = Borrower::create([
                                ...$this->splitAccountName($row['account_name']),
                                'unique_number' => $accountNo,
                                'email' => $row['email'],
                                'phone' => $row['mobile_no'],
                                'bvn' => $row['bvn'],
                                'nin' => $row['national_id'],
                                'customer_type' => $row['customer_category'],
                                'kyc_tier' => $tier,
                                'kyc_status' => 'is_migrated_user',
                                // Not left to the column default (pending_otp, which means an unfinished signup).
                                'status' => 'active',
                                'pin' => null,
                                'password' => null,
                                'company_id' => $companyId,
                                'branch_id' => $branchId,
                            ])->id;
                        }

                        // Created at 0 — the opening balance arrives through the ledger posting
                        // below; writing it here as well would double it.
                        return Savings::create([
                            'borrower_id' => $borrowerId,
                            'savings_product_id' => $row['savings_product_id'],
                            'account_number' => $accountNo,
                            'nuban' => $accountNo,
                            'account_name' => $row['account_name'],
                            'available_balance' => 0,
                            'ledger_balance' => 0,
                            'status' => 'active',
                            // Numeric string ("3"), the format TierLimitService/KycController expect;
                            // without it the account shows "unset" and the tier is only on the borrower.
                            'account_tier' => (string) $tier,
                            'company_id' => $companyId,
                            'branch_id' => $branchId,
                            'staff_id' => $staffId,
                        ]);
                    });
                } catch (\Throwable $e) {
                    $report[$rowNum] = $this->line($rowNum, $row, self::ERROR, 'Failed to create borrower/savings: ' . Str::limit($e->getMessage(), 300));
                    continue;
                }

                $created[$rowNum] = $row;
                $balance = $this->naira($row['balance_kobo']);

                if ($row['balance_kobo'] === 0) {
                    $report[$rowNum] = $this->line($rowNum, $row, self::CREATED_ZERO, $row['note'], $balance, $balance, '0.00');
                    continue;
                }

                $snapshot[$savings->id] = [
                    'id' => $savings->id,
                    'borrower_id' => $savings->borrower_id,
                    'available_balance' => 0,
                    'ledger_balance' => 0,
                    'overdraft_balance' => 0,
                    'overdraft_fees' => 0,
                    'savings_product_id' => $row['savings_product_id'],
                    'company_id' => $companyId,
                    'branch_id' => $branchId,
                ];

                $events[] = [
                    'company_id' => $companyId,
                    'branch_id' => $branchId,
                    'borrower_id' => $savings->borrower_id,
                    'savings_id' => $savings->id,
                    'direction' => 'credit',
                    'amount' => $row['balance_kobo'] / 100,
                    'second_leg_coa_id' => $setup['migration_gl_id'],
                    'transaction_date' => $transactionDate,
                    'transaction_time' => $nowTime,
                    'description' => 'Mifos opening balance migration',
                    'narration' => 'Mifos migration opening balance - ' . $accountNo,
                    'reference' => $batchRef . '-' . $accountNo,
                    'status' => 'approved',
                    'link_id' => $savings->id,
                    'link_type' => 'savings',
                    'apply_holds' => false,
                    'skip_overdraft' => true,
                ];

                $report[$rowNum] = $this->line($rowNum, $row, self::CREATED_POSTED, $row['note'], $balance, $balance, $balance);
            }

            if ($events) {
                $savingsLedger->postBatch($events, [
                    'batch_ref' => $batchRef,
                    'now' => $nowTs,
                    // Must stay false: besides skipping postBatch's own DB::transaction
                    // (a savepoint here), skip_transaction also suppresses the
                    // savings_transactions rows, leaving balances with no statement line.
                    'skip_transaction' => false,
                    'savings_snapshot' => $snapshot,
                    'savings_gl_map' => $setup['gl_mappings'],
                    'skip_holds' => true,
                ]);
            }

            DB::commit();
        } catch (\Throwable $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            Log::error('ProcessMifosMigrationJob: chunk rolled back', [
                'run_id' => $this->runId,
                'chunk' => $this->chunkIndex,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            foreach ($created as $rowNum => $row) {
                $balance = $this->naira($row['balance_kobo']);
                $report[$rowNum] = $this->line($rowNum, $row, self::ROLLED_BACK, 'Opening balance posting failed, chunk rolled back: ' . Str::limit($e->getMessage(), 300), $balance, $balance);
            }
        }
    }

    private function line(int $rowNum, array $row, string $outcome, string $reason, ?string $available = null, ?string $current = null, ?string $posted = null): array
    {
        return [
            'row' => $rowNum,
            'account_no' => $row['account_no'] ?? null,
            'account_name' => $row['account_name'] ?? null,
            'outcome' => $outcome,
            'available_balance' => $available,
            'current_balance' => $current,
            'amount_posted' => $posted,
            'reason' => $reason,
        ];
    }

    /**
     * Mifos exports mix 2348031234567, +234 803 123 4567, 08031234567 and
     * 8031234567 (leading 0 lost to Excel). All become the 11-digit local
     * form 08031234567; anything that can't is null rather than stored wrong.
     */
    private function normalizeMobileNo(?string $mobile): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $mobile);

        if (strlen($digits) === 13 && str_starts_with($digits, '234')) {
            $digits = '0' . substr($digits, 3);
        } elseif (strlen($digits) === 14 && str_starts_with($digits, '2340')) {
            $digits = '0' . substr($digits, 4);
        } elseif (strlen($digits) === 10 && !str_starts_with($digits, '0')) {
            $digits = '0' . $digits;
        }

        return strlen($digits) === 11 && str_starts_with($digits, '0') ? $digits : null;
    }

    private function naira(int $kobo): string
    {
        return number_format($kobo / 100, 2, '.', '');
    }

    private function writeChunkResult(array $lines, ?string $chunkError = null): void
    {
        Storage::disk('local')->put(
            self::storageDir($this->runId) . "/chunk_{$this->chunkIndex}.json",
            json_encode([
                'chunk' => $this->chunkIndex,
                'first_row' => $this->firstRow,
                'last_row' => $this->lastRow,
                'chunk_error' => $chunkError,
                'lines' => $lines,
            ])
        );
    }

    /**
     * Mifos exports typically carry a single display name — split into
     * first/last the same way ProcessBulkBorrower does for its "Account Name"
     * fallback, so both bulk-import paths behave consistently.
     */
    private function splitAccountName(string $accountName): array
    {
        $parts = preg_split('/\s+/', trim($accountName));

        if (count($parts) === 1) {
            return ['first_name' => ucfirst(strtolower($parts[0])), 'last_name' => 'Unknown'];
        }

        if (count($parts) === 2) {
            return [
                'first_name' => ucfirst(strtolower($parts[0])),
                'last_name' => ucfirst(strtolower($parts[1])),
            ];
        }

        return [
            'first_name' => ucfirst(strtolower($parts[0])),
            'last_name' => ucfirst(strtolower(array_pop($parts))),
        ];
    }

    /**
     * kyc_tier is a tinyint validated elsewhere as between:1,7 — fall back to
     * the safe default (1) rather than rejecting the row over a tier field.
     * Accepts either a plain number ("2") or Mifos-style labels like
     * "CUSTOMER_TIER_2" — the trailing digit is what's extracted.
     */
    private function normalizeKycTier(?string $customerTier): int
    {
        if ($customerTier === null) {
            return 1;
        }

        if (!preg_match('/(\d+)/', $customerTier, $matches)) {
            return 1;
        }

        $tier = (int) $matches[1];

        return ($tier >= 1 && $tier <= 7) ? $tier : 1;
    }
}
