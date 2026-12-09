<?php

namespace App\Http\Helpers;

use App\Models\ChartOfAccount;
use App\Models\GlBalance;
use App\Models\Journal;
use App\Models\SavingsTransaction;
use App\Models\Savings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class JournalHelper
{
    public static array $businessDateCache = [];

    // ── Helpers ──────────────────────────────────────────────────────────────────

    protected static function businessDate(?int $companyId): string
    {
        $cacheKey = $companyId ?? 0;
        if (!isset(self::$businessDateCache[$cacheKey])) {
            $date = business_date($companyId);
            self::$businessDateCache[$cacheKey] = $date
                ? (string) $date
                : Carbon::today()->toDateString();
        }
        return self::$businessDateCache[$cacheKey];
    }

    /**
     * Resolve whether a COA is debit-normal from its code.
     * Debit-normal: assets (1xx), expenses (5xx).
     * Credit-normal: liabilities (2xx), equity (3xx), income (4xx).
     */
    protected static function isDebitNormal(?string $code): bool
    {
        return $code !== null && in_array(substr($code, 0, 1), ['1', '5'], true);
    }

    /**
     * Read the current closing balance for a COA from gl_balances.
     * Falls back to the COA's seed opening balance when no snapshot exists yet.
     */
    protected static function currentBalanceFromGl(int $coaId, int $companyId, ?string $code): float
    {
        // Last closed snapshot
        $row = DB::table('gl_balances')
            ->where('coa_id', $coaId)
            ->where('company_id', $companyId)
            ->where('status', 'closed')
            ->orderByDesc('balance_date')
            ->first(['closing_balance']);

        if ($row !== null) {
            return (float) $row->closing_balance;
        }

        // No snapshot yet — fall back to COA opening seed balance
        $coa = DB::table('chart_of_accounts')
            ->where('id', $coaId)
            ->first(['debit_balance', 'credit_balance']);

        if (!$coa) {
            return 0.0;
        }

        $isDebitNormal  = self::isDebitNormal($code);
        $seedDebit  = (float) ($coa->debit_balance  ?? 0);
        $seedCredit = (float) ($coa->credit_balance ?? 0);

        return $isDebitNormal
            ? $seedDebit - $seedCredit
            : $seedCredit - $seedDebit;
    }

    protected static function resolvePostedBy(array $entry): array
    {
        $userId = $entry['posted_by_user_id'] ?? null;
        $name   = $entry['posted_by_name'] ?? null;

        if ($userId !== null || $name !== null) {
            return ['posted_by_user_id' => $userId, 'posted_by_name' => $name];
        }

        if (Auth::check()) {
            $user   = Auth::user();
            $userId = $user?->id;
            $name   = trim(($user?->first_name ?? '') . ' ' . ($user?->last_name ?? ''));
            $name   = $name !== '' ? $name : ($user?->name ?? null);
        }

        return ['posted_by_user_id' => $userId, 'posted_by_name' => $name];
    }

    // ── Append-only post (EOD & general use) ─────────────────────────────────────

    /**
     * Insert journal entries without computing balance_after.
     *
     * No lockForUpdate. No read-modify-write. Pure INSERT.
     * Multiple workers can call this simultaneously for different (or even the
     * same) COAs — correctness is maintained by CaptureGlDailyBalanceSnapshotJob
     * at EOD close, not by per-row balance tracking.
     *
     * If an idempotency_key is present on an entry and a row with that key already
     * exists (job retry scenario), insertOrIgnore silently skips the duplicate so
     * gl_balances is never double-counted (Bug 1 fix).
     */
    public static function post(array $entries): void
    {
        self::assertBalanced($entries);

        DB::transaction(function () use ($entries) {
            $isBatch = isset($entries[0]);
            $list    = $isBatch ? $entries : [$entries];

            $coaCache     = [];
            $journalDate  = null;
            $toInsert     = [];

            foreach ($list as $entry) {
                $coaId     = (int) ($entry['coa_id'] ?? 0);
                $companyId = (int) ($entry['company_id'] ?? 0);
                $branchId  = (int) ($entry['branch_id']  ?? 0);

                if ($coaId && (!$companyId || !$branchId)) {
                    if (!isset($coaCache[$coaId])) {
                        $coaCache[$coaId] = ChartOfAccount::find($coaId);
                    }
                    $coa       = $coaCache[$coaId];
                    $companyId = $companyId ?: ($coa?->company_id ?? 0);
                    $branchId  = $branchId  ?: ($coa?->branch_id  ?? 0);
                }

                if (!$journalDate) {
                    $journalDate = self::businessDate($companyId ?: null);
                }

                $debit  = (float) ($entry['debit_amount']  ?? 0);
                $credit = (float) ($entry['credit_amount'] ?? 0);

                $postedBy = self::resolvePostedBy($entry);

                $toInsert[] = [
                    'coa_id'             => $coaId ?: null,
                    'company_id'         => $companyId ?: null,
                    'branch_id'          => $branchId  ?: null,
                    'posted_by_user_id'  => $postedBy['posted_by_user_id'],
                    'posted_by_name'     => $postedBy['posted_by_name'],
                    'journal_date'       => $entry['journal_date'] ?? $journalDate,
                    'narration'          => $entry['narration']    ?? null,
                    'type'               => $debit > 0 ? 'debit' : 'credit',
                    'status'             => $entry['status']       ?? 'pending',
                    'batch_ref'          => $entry['batch_ref']    ?? self::generateBatchRef(),
                    'debit_amount'       => $debit,
                    'credit_amount'      => $credit,
                    'description'        => $entry['description']  ?? null,
                    'link_id'            => $entry['link_id']      ?? null,
                    'link_type'          => $entry['link_type']    ?? null,
                    'balance_after'      => null,        // intentionally null — append-only
                    'balance_mode'       => 'append',
                    'idempotency_key'    => $entry['idempotency_key'] ?? null,
                    'created_at'         => $entry['created_at']   ?? now(),
                    'updated_at'         => $entry['updated_at']   ?? now(),
                ];
            }

            if (!empty($toInsert)) {
                // insertOrIgnore: duplicate idempotency_key rows are silently dropped
                // on retry — gl_balances SUM stays correct (Bug 1 fix).
                Journal::insertOrIgnore($toInsert);
            }
        });
    }

    /**
     * Manual posting path — still computes balance_after for audit display,
     * reading the current balance from gl_balances rather than the last journal row.
     * This is NOT used by EOD; EOD uses post() directly.
     */
    public static function insertWithBalance(array $journals): void
    {
        if (empty($journals)) {
            return;
        }

        self::assertBalanced($journals);

        DB::transaction(function () use ($journals) {
            $coaCache = [];

            foreach ($journals as $index => $entry) {
                if (!empty($entry['coa_id']) && (empty($entry['company_id']) || empty($entry['branch_id']))) {
                    $coaId = (int) $entry['coa_id'];
                    if (!isset($coaCache[$coaId])) {
                        $chart = ChartOfAccount::find($coaId);
                        $coaCache[$coaId] = [
                            'company_id' => $chart?->company_id,
                            'branch_id'  => $chart?->branch_id,
                            'code'       => $chart?->code,
                        ];
                    }
                    $journals[$index]['company_id'] = $journals[$index]['company_id'] ?? $coaCache[$coaId]['company_id'];
                    $journals[$index]['branch_id']  = $journals[$index]['branch_id']  ?? $coaCache[$coaId]['branch_id'];
                }
            }

            // Group by COA so we can compute per-COA running balance
            $grouped = collect($journals)->groupBy(function ($entry) {
                return implode('|', [
                    $entry['company_id'] ?? 'null',
                    $entry['branch_id']  ?? 'null',
                    $entry['coa_id']     ?? 'null',
                ]);
            });

            $toInsert = [];

            foreach ($grouped as $key => $group) {
                [$companyId, $branchId, $coaId] = explode('|', $key);
                $companyId = $companyId === 'null' ? null : (int) $companyId;
                $branchId  = $branchId  === 'null' ? null : (int) $branchId;
                $coaId     = $coaId     === 'null' ? null : (int) $coaId;

                if (!$coaId) {
                    continue;
                }

                if (!isset($coaCache[$coaId])) {
                    $chart = ChartOfAccount::find($coaId);
                    $coaCache[$coaId] = ['code' => $chart?->code];
                }

                $code          = $coaCache[$coaId]['code'] ?? null;
                $isDebitNormal = self::isDebitNormal($code);
                $journalDate   = self::businessDate($companyId);

                // Read opening from gl_balances (Bug 5 — not from last journal row)
                $runningBalance = self::currentBalanceFromGl($coaId, (int) $companyId, $code);

                // Add any intra-day movements not yet snapshotted
                $intradayDebit  = (float) DB::table('journals')
                    ->where('coa_id', $coaId)
                    ->where('company_id', $companyId)
                    ->whereDate('journal_date', '=', $journalDate)
                    ->whereNull('deleted_at')
                    ->sum('debit_amount');

                $intradayCredit = (float) DB::table('journals')
                    ->where('coa_id', $coaId)
                    ->where('company_id', $companyId)
                    ->whereDate('journal_date', '=', $journalDate)
                    ->whereNull('deleted_at')
                    ->sum('credit_amount');

                $runningBalance = GlBalance::computeClosing(
                    $runningBalance,
                    $intradayDebit,
                    $intradayCredit,
                    $isDebitNormal
                );

                $postedBy = self::resolvePostedBy($group->first());

                foreach ($group as $entry) {
                    $debit  = (float) ($entry['debit_amount']  ?? 0);
                    $credit = (float) ($entry['credit_amount'] ?? 0);

                    $closingBalance = GlBalance::computeClosing(
                        $runningBalance, $debit, $credit, $isDebitNormal
                    );

                    $toInsert[] = [
                        'coa_id'            => $coaId,
                        'company_id'        => $entry['company_id'] ?? $companyId,
                        'branch_id'         => $entry['branch_id']  ?? $branchId,
                        'posted_by_user_id' => $postedBy['posted_by_user_id'],
                        'posted_by_name'    => $postedBy['posted_by_name'],
                        'journal_date'      => $journalDate,
                        'narration'         => $entry['narration']   ?? null,
                        'type'              => $debit > 0 ? 'debit' : 'credit',
                        'status'            => $entry['status']      ?? 'pending',
                        'batch_ref'         => $entry['batch_ref']   ?? self::generateBatchRef(),
                        'debit_amount'      => $debit,
                        'credit_amount'     => $credit,
                        'description'       => $entry['description'] ?? null,
                        'link_id'           => $entry['link_id']     ?? null,
                        'link_type'         => $entry['link_type']   ?? null,
                        'balance_after'     => $closingBalance,
                        'balance_mode'      => 'computed',
                        'idempotency_key'   => $entry['idempotency_key'] ?? null,
                        'created_at'        => $entry['created_at']  ?? now(),
                        'updated_at'        => $entry['updated_at']  ?? now(),
                    ];

                    $runningBalance = $closingBalance;
                }
            }

            Journal::insert($toInsert);
        });
    }

    // ── Reverse ───────────────────────────────────────────────────────────────────

    /**
     * Reverse all journal entries for a batch_ref.
     * Reversal entries are plain appends — balance_after is null.
     * gl_balances will correct itself at next EOD snapshot.
     */
    public static function reverse(string $batchRef, ?string $reason = null): void
    {
        DB::transaction(function () use ($batchRef, $reason) {
            $originals = Journal::where('batch_ref', $batchRef)
                ->orderBy('journal_date')
                ->orderBy('id')
                ->get();

            if ($originals->isEmpty()) {
                return;
            }

            $newBatchRef = self::generateBatchRef('REV');
            $now         = now();
            $reversals   = [];

            foreach ($originals as $entry) {
                $journalDate = self::businessDate($entry->company_id ?? null);

                // Opposite of the original DR/CR
                $debit  = (float) ($entry->credit_amount ?? 0);
                $credit = (float) ($entry->debit_amount  ?? 0);

                $reversals[] = [
                    'coa_id'            => $entry->coa_id,
                    'company_id'        => $entry->company_id,
                    'branch_id'         => $entry->branch_id,
                    'journal_date'      => $journalDate,
                    'narration'         => 'REVERSAL: ' . ($reason ?? $entry->narration),
                    'type'              => $debit > 0 ? 'debit' : 'credit',
                    'status'            => 'reversed',
                    'batch_ref'         => $newBatchRef,
                    'debit_amount'      => $debit,
                    'credit_amount'     => $credit,
                    'description'       => 'Reversal of ' . $entry->description,
                    'balance_after'     => null,    // append-only
                    'balance_mode'      => 'append',
                    'idempotency_key'   => null,
                    'link_id'           => $entry->link_id,
                    'link_type'         => $entry->link_type,
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ];

                if ($entry->link_type === 'savings' && $entry->link_id) {
                    self::reverseSavingsTransaction($entry, $newBatchRef);
                }
            }

            Journal::insertOrIgnore($reversals);
        });
    }

    /**
     * Edit journal entries by batch_ref (soft-delete old, re-insert new).
     */
    public static function edit(string $batchRef, array $newEntries): void
    {
        DB::transaction(function () use ($batchRef, $newEntries) {
            Journal::where('batch_ref', $batchRef)->update(['status' => 'edited']);

            foreach ($newEntries as &$entry) {
                $entry['batch_ref'] = $batchRef;
            }

            self::post($newEntries);
        });
    }

    // ── Reconciliation / repair ───────────────────────────────────────────────────

    /**
     * Recalculate balance_after on legacy 'computed' journal rows and sync
     * gl_balances for the affected COAs and dates (Bug 6 fix).
     *
     * Scope by $coaId, $batchRef, or $companyId.  Calling with no arguments
     * processes the entire dataset — use with care on large tables.
     */
    public static function recalculateBalances(
        ?int    $coaId     = null,
        ?string $batchRef  = null,
        ?int    $companyId = null
    ): void {
        $query = Journal::where('balance_mode', 'computed');

        if ($coaId !== null)     $query->where('coa_id', $coaId);
        if ($batchRef !== null)  $query->where('batch_ref', $batchRef);
        if ($companyId !== null) $query->where('company_id', $companyId);

        $grouped = $query
            ->orderBy('coa_id')
            ->orderBy('journal_date')
            ->orderBy('id')
            ->get()
            ->groupBy(fn($row) => implode('|', [$row->company_id ?? 'null', $row->coa_id ?? 'null']));

        if ($grouped->isEmpty()) {
            return;
        }

        // Track which (coa, company) pairs need gl_balances resync after the walk
        $affectedPairs = [];

        DB::transaction(function () use ($grouped, &$affectedPairs) {
            foreach ($grouped as $key => $entries) {
                [$groupCompanyId, $groupCoaId] = explode('|', $key);
                $groupCompanyId = $groupCompanyId === 'null' ? null : (int) $groupCompanyId;
                $groupCoaId     = $groupCoaId     === 'null' ? null : (int) $groupCoaId;

                if (!$groupCoaId) {
                    continue;
                }

                $chart = ChartOfAccount::find($groupCoaId);
                $code  = $chart?->code;
                $isDebitNormal = self::isDebitNormal($code);

                // Opening: last balance_after before this group's first row
                $first   = $entries->first();
                $opening = Journal::where('coa_id', $groupCoaId)
                    ->where('balance_mode', 'computed')
                    ->when($groupCompanyId !== null, fn($q) => $q->where('company_id', $groupCompanyId))
                    ->where(fn($q) => $q
                        ->where('journal_date', '<', $first->journal_date)
                        ->orWhere(fn($q2) => $q2
                            ->where('journal_date', $first->journal_date)
                            ->where('id', '<', $first->id)
                        )
                    )
                    ->orderByDesc('journal_date')
                    ->orderByDesc('id')
                    ->value('balance_after') ?? 0.0;

                $running = (float) $opening;

                foreach ($entries as $entry) {
                    $debit    = (float) $entry->debit_amount;
                    $credit   = (float) $entry->credit_amount;
                    $expected = GlBalance::computeClosing($running, $debit, $credit, $isDebitNormal);

                    Journal::where('id', $entry->id)->update(['balance_after' => $expected]);

                    $running = $expected;
                }

                $affectedPairs[] = [
                    'coa_id'     => $groupCoaId,
                    'company_id' => $groupCompanyId,
                ];
            }
        });

        // ── Resync gl_balances for every affected COA/company pair ───────────────
        // We re-aggregate from raw journals so gl_balances reflects the repaired data.
        foreach ($affectedPairs as ['coa_id' => $cId, 'company_id' => $cmpId]) {
            self::resyncGlBalancesForCoa($cId, $cmpId);
        }
    }

    /**
     * Re-aggregate ALL journal rows for a single COA and rebuild gl_balances day-by-day.
     * Called by recalculateBalances after repairing balance_after (Bug 6 fix).
     */
    private static function resyncGlBalancesForCoa(int $coaId, ?int $companyId): void
    {
        if (!$companyId) {
            return;
        }

        $chart = ChartOfAccount::find($coaId);
        $code  = $chart?->code ?? '';
        $isDebitNormal = self::isDebitNormal($code);

        // COA seed opening balance
        $seedDebit  = (float) ($chart?->debit_balance  ?? 0);
        $seedCredit = (float) ($chart?->credit_balance ?? 0);
        $seedOpening = $isDebitNormal
            ? $seedDebit - $seedCredit
            : $seedCredit - $seedDebit;

        // Aggregate per-day totals from journals
        $dailyTotals = DB::table('journals')
            ->select('journal_date')
            ->selectRaw('SUM(debit_amount)  AS total_debit')
            ->selectRaw('SUM(credit_amount) AS total_credit')
            ->where('coa_id', $coaId)
            ->where('company_id', $companyId)
            ->whereNull('deleted_at')
            ->groupBy('journal_date')
            ->orderBy('journal_date')
            ->get();

        $running = $seedOpening;
        $now     = now();
        $rows    = [];

        foreach ($dailyTotals as $day) {
            $totalDebit  = (float) $day->total_debit;
            $totalCredit = (float) $day->total_credit;
            $closing     = GlBalance::computeClosing($running, $totalDebit, $totalCredit, $isDebitNormal);

            $rows[] = [
                'coa_id'          => $coaId,
                'company_id'      => $companyId,
                'balance_date'    => $day->journal_date,
                'opening_balance' => round($running,      4),
                'total_debit'     => round($totalDebit,   4),
                'total_credit'    => round($totalCredit,  4),
                'closing_balance' => round($closing,      4),
                'status'          => 'closed',
                'created_at'      => $now,
                'updated_at'      => $now,
            ];

            $running = $closing;
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('gl_balances')->upsert(
                $chunk,
                ['coa_id', 'company_id', 'balance_date'],
                ['opening_balance', 'total_debit', 'total_credit', 'closing_balance', 'status', 'updated_at']
            );
        }
    }

    // ── Diagnostics ───────────────────────────────────────────────────────────────

    /**
     * Cross-table balance verifier (Bug 10 fix from plan).
     *
     * For 'computed' rows: walks the balance_after chain and reports mismatches.
     * For gl_balances: compares the stored closing_balance against a fresh SUM
     * from journals for each day and reports any drift.
     */
    public static function debugBalanceSequence(
        string $batchRef,
        ?int   $coaId     = null,
        ?int   $companyId = null,
        int    $maxRows   = 50
    ): void {
        // ── Part A: journal row balance_after chain check (computed rows only) ───
        $query = Journal::query()
            ->where('batch_ref', $batchRef)
            ->where('balance_mode', 'computed');

        if ($coaId !== null)     $query->where('coa_id', $coaId);
        if ($companyId !== null) $query->where('company_id', $companyId);

        $rows = $query->orderBy('coa_id')->orderBy('journal_date')->orderBy('id')
            ->get(['id', 'company_id', 'coa_id', 'journal_date', 'debit_amount', 'credit_amount', 'balance_after']);

        $rowMismatches = [];

        if ($rows->isNotEmpty()) {
            $grouped = $rows->groupBy(fn($r) => implode('|', [$r->company_id, $r->coa_id]));

            foreach ($grouped as $key => $group) {
                [$groupCompanyId, $groupCoaId] = explode('|', $key);
                $groupCoaId = (int) $groupCoaId;

                $chart = ChartOfAccount::find($groupCoaId);
                $isDebitNormal = self::isDebitNormal($chart?->code);

                $first   = $group->first();
                $opening = Journal::where('coa_id', $groupCoaId)
                    ->where('balance_mode', 'computed')
                    ->when($groupCompanyId !== '', fn($q) => $q->where('company_id', $groupCompanyId))
                    ->where(fn($q) => $q
                        ->where('journal_date', '<', $first->journal_date)
                        ->orWhere(fn($q2) => $q2
                            ->where('journal_date', $first->journal_date)
                            ->where('id', '<', $first->id)
                        )
                    )
                    ->orderByDesc('journal_date')->orderByDesc('id')
                    ->value('balance_after');

                $running = (float) ($opening ?? 0);

                foreach ($group as $row) {
                    $expected = GlBalance::computeClosing(
                        $running,
                        (float) $row->debit_amount,
                        (float) $row->credit_amount,
                        $isDebitNormal
                    );

                    if (bccomp((string) round($expected, 2), (string) round($row->balance_after, 2), 2) !== 0) {
                        $rowMismatches[] = [
                            'id'       => $row->id,
                            'coa_id'   => $row->coa_id,
                            'expected' => $expected,
                            'actual'   => $row->balance_after,
                        ];
                    }

                    $running = $expected;

                    if (count($rowMismatches) >= $maxRows) {
                        break 2;
                    }
                }
            }
        }

        // ── Part B: gl_balances cross-check ──────────────────────────────────────
        $glMismatches = [];

        if ($coaId !== null && $companyId !== null) {
            $glRows = DB::table('gl_balances')
                ->where('coa_id', $coaId)
                ->where('company_id', $companyId)
                ->orderBy('balance_date')
                ->get(['balance_date', 'total_debit', 'total_credit', 'closing_balance']);

            foreach ($glRows as $glRow) {
                $actualDebit  = (float) DB::table('journals')
                    ->where('coa_id', $coaId)
                    ->where('company_id', $companyId)
                    ->whereDate('journal_date', '=', $glRow->balance_date)
                    ->whereNull('deleted_at')
                    ->sum('debit_amount');

                $actualCredit = (float) DB::table('journals')
                    ->where('coa_id', $coaId)
                    ->where('company_id', $companyId)
                    ->whereDate('journal_date', '=', $glRow->balance_date)
                    ->whereNull('deleted_at')
                    ->sum('credit_amount');

                if (
                    bccomp((string) round($actualDebit,  2), (string) round($glRow->total_debit,  2), 2) !== 0 ||
                    bccomp((string) round($actualCredit, 2), (string) round($glRow->total_credit, 2), 2) !== 0
                ) {
                    $glMismatches[] = [
                        'balance_date'     => $glRow->balance_date,
                        'stored_debit'     => $glRow->total_debit,
                        'computed_debit'   => $actualDebit,
                        'stored_credit'    => $glRow->total_credit,
                        'computed_credit'  => $actualCredit,
                        'stored_closing'   => $glRow->closing_balance,
                    ];
                }
            }
        }

        Log::info('JournalHelper::debugBalanceSequence report', [
            'batch_ref'     => $batchRef,
            'coa_id'        => $coaId,
            'company_id'    => $companyId,
            'row_mismatches'  => $rowMismatches,
            'gl_mismatches'   => $glMismatches,
        ]);
    }

    // ── Balance assertion ─────────────────────────────────────────────────────────

    public static function assertBalanced(array $entries): void
    {
        if (!isset($entries[0]) && !empty($entries)) {
            $entries = [$entries];
        }

        $groups = [];
        foreach ($entries as $entry) {
            $ref = $entry['batch_ref'] ?? '__default__';
            $groups[$ref]['debit']  = ($groups[$ref]['debit']  ?? 0) + (float) ($entry['debit_amount']  ?? 0);
            $groups[$ref]['credit'] = ($groups[$ref]['credit'] ?? 0) + (float) ($entry['credit_amount'] ?? 0);
        }

        foreach ($groups as $ref => $totals) {
            $debit    = round($totals['debit'],  2);
            $credit   = round($totals['credit'], 2);
            $diff     = abs($debit - $credit);
            $tolerance = 0.02;

            if ($diff > $tolerance) {
                $payload = array_values(array_filter(
                    $entries,
                    fn($e) => ($e['batch_ref'] ?? '__default__') === $ref
                ));

                Log::error("JournalHelper: imbalance for {$ref}: DR {$debit} CR {$credit} diff {$diff}", [
                    'entries' => $payload,
                ]);

                throw new \RuntimeException(
                    "Journal batch imbalance for {$ref}: debit {$debit} != credit {$credit} (diff {$diff}, tolerance {$tolerance})."
                );
            }
        }
    }

    // ── Batch ref generation ──────────────────────────────────────────────────────

    public static function generateBatchRef(string $prefix = 'REX'): string
    {
        return $prefix . '-' . strtoupper(Str::random(8));
    }

    // ── Private helpers ───────────────────────────────────────────────────────────

    protected static function reverseSavingsTransaction(Journal $journal, string $batchRef): void
    {
        $savings = Savings::find($journal->link_id);
        if (!$savings) {
            return;
        }

        $reverseType   = $journal->debit_amount > 0 ? 'withdrawal' : 'deposit';
        $amount        = $journal->debit_amount > 0 ? $journal->debit_amount : $journal->credit_amount;
        $businessDate  = self::businessDate($savings->company_id ?? null);

        SavingsTransaction::create([
            'savings_id'       => $savings->id,
            'transaction_type' => $reverseType,
            'amount'           => $amount,
            'reference'        => 'REV-' . strtoupper(Str::random(10)),
            'description'      => 'Reversal of journal entry: ' . $journal->description,
            'transacted_at'    => Carbon::now(),
            'created_at'       => $businessDate,
            'updated_at'       => $businessDate,
            'batch_ref'        => $batchRef,
            'category'         => 'reversal',
        ]);

        $savings->balance += ($reverseType === 'deposit') ? $amount : -$amount;
        $savings->save();
    }
}
