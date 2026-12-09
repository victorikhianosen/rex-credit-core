<?php

namespace App\Services;

use App\Http\Helpers\JournalHelper;
use App\Models\AccountGlMapping;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * @internal Use ledger services (Savings/Loan/FixedDeposit/General) instead of calling directly.
 */
final class JournalService
{
    private const ALLOWED_CALLERS = [
        SavingsLedgerService::class,
        LoanLedgerService::class,
        FixedDepositLedgerService::class,
        GeneralLedgerService::class,
    ];

    public function recalculateBalances(?int $coaId = null, ?string $batchRef = null, ?int $companyId = null): void
    {
        $this->assertAllowedCaller();
        JournalHelper::recalculateBalances($coaId, $batchRef, $companyId);
    }

    public function post(array $entries): void
    {
        $caller = $this->assertAllowedCaller();
        $this->assertBalanced($entries);
        $this->assertCoasExist($entries);
        $this->assertSavingsControlGlAccess($entries, $caller);
        $normalized = $this->normalizeEntries($entries);
        if (empty($normalized)) {
            return;
        }
        // No global lock needed: journals are append-only (balance_after = null).
        // gl_balances is updated atomically by CaptureGlDailyBalanceSnapshotJob at EOD.
        // Multiple workers can post in parallel without any coordination here.
        $grouped = $this->groupByBatchRef($normalized);
        foreach ($grouped as $batchEntries) {
            JournalHelper::post($batchEntries);
        }
    }

    public function insertWithBalance(array $entries): void
    {
        $this->assertAllowedCaller();
        $this->post($entries);
    }

    public function reverse(string $batchRef, ?string $reason = null): void
    {
        $this->assertAllowedCaller();
        JournalHelper::reverse($batchRef, $reason);
    }

    public function correct(string $batchRef, array $entries): void
    {
        $this->assertAllowedCaller();
        $normalized = $this->normalizeEntries($entries, ['force_batch_ref' => $batchRef]);
        JournalHelper::edit($batchRef, $normalized);
    }

    private function normalizeEntries(array $entries, array $options = []): array
    {
        if (!isset($entries[0]) && !empty($entries)) {
            $entries = [$entries];
        }

        $forceBatch = $options['force_batch_ref'] ?? null;
        $groupRefs = [];

        foreach ($entries as $index => $entry) {
            if (empty($entry['coa_id'])) {
                Log::error('JournalService: Missing coa_id on entry.', ['entry' => $entry]);
                throw new \RuntimeException('Journal entry missing coa_id.');
            }

            if (empty($entry['link_type']) || empty($entry['link_id'])) {
                Log::warning('JournalService: Missing link_type/link_id. Defaulting to manual.', ['entry' => $entry]);
                $entry['link_type'] = $entry['link_type'] ?? 'manual';
                $entry['link_id'] = $entry['link_id'] ?? 0;
            }

            $groupKey = implode('|', [
                $entry['link_type'],
                $entry['link_id'],
                $entry['company_id'] ?? 'null',
                $entry['branch_id'] ?? 'null',
            ]);

            if (!empty($entry['batch_ref'])) {
                $groupRefs[$groupKey] = $entry['batch_ref'];
            }

            $entries[$index] = $entry;
        }

        foreach ($entries as $index => $entry) {
            if (!empty($forceBatch)) {
                $entry['batch_ref'] = $forceBatch;
            }

            if (empty($entry['batch_ref'])) {
                $groupKey = implode('|', [
                    $entry['link_type'],
                    $entry['link_id'],
                    $entry['company_id'] ?? 'null',
                    $entry['branch_id'] ?? 'null',
                ]);

                if (!empty($groupRefs[$groupKey])) {
                    $entry['batch_ref'] = $groupRefs[$groupKey];
                } else {
                    $entry['batch_ref'] = JournalHelper::generateBatchRef('JR');
                    $groupRefs[$groupKey] = $entry['batch_ref'];
                }
            }

            $entries[$index] = $entry;
        }

        return $entries;
    }

    private function assertCoasExist(array $entries): void
    {
        if (!isset($entries[0]) && !empty($entries)) {
            $entries = [$entries];
        }

        $coaIds = array_values(array_unique(array_filter(
            array_map(fn($e) => (int) ($e['coa_id'] ?? 0), $entries)
        )));

        if (empty($coaIds)) {
            return;
        }

        $existing = DB::table('chart_of_accounts')
            ->whereIn('id', $coaIds)
            ->pluck('id')
            ->map(fn($id) => (int) $id)
            ->toArray();

        $missing = array_values(array_diff($coaIds, $existing));

        if (!empty($missing)) {
            Log::error('JournalService: posting to non-existent COA(s).', ['missing_coa_ids' => $missing]);
            throw new \RuntimeException(
                'Journal blocked — GL account(s) do not exist in chart of accounts: ' . implode(', ', $missing)
            );
        }
    }

    private function assertBalanced(array $entries): void
    {
        if (!isset($entries[0]) && !empty($entries)) {
            $entries = [$entries];
        }

        $groups = [];
        foreach ($entries as $entry) {
            $batchRef = $entry['batch_ref'] ?? '__default__';
            $groups[$batchRef]['debit'] = ($groups[$batchRef]['debit'] ?? 0) + (float)($entry['debit_amount'] ?? 0);
            $groups[$batchRef]['credit'] = ($groups[$batchRef]['credit'] ?? 0) + (float)($entry['credit_amount'] ?? 0);
        }

        foreach ($groups as $batchRef => $totals) {
            $debit = round($totals['debit'], 2);
            $credit = round($totals['credit'], 2);
            $allowedVariance = 0.02;
            $difference = abs($debit - $credit);

            if ($difference > $allowedVariance) {
                $payload = array_values(array_filter($entries, function ($entry) use ($batchRef) {
                    return ($entry['batch_ref'] ?? '__default__') === $batchRef;
                }));

                Log::error("JournalService: Journal batch imbalance for {$batchRef}: debit {$debit} != credit {$credit} (diff {$difference}, tolerance {$allowedVariance}).", [
                    'batch_ref' => $batchRef,
                    'debit_total' => $debit,
                    'credit_total' => $credit,
                    'difference' => $difference,
                    'allowed_variance' => $allowedVariance,
                    'entries' => $payload,
                ]);
                throw new \RuntimeException("Journal batch imbalance for {$batchRef}: debit {$debit} != credit {$credit} (diff {$difference}, tolerance {$allowedVariance}).");
            }
        }
    }

    private function groupByBatchRef(array $entries): array
    {
        $grouped = [];
        foreach ($entries as $entry) {
            $batchRef = $entry['batch_ref'] ?? 'JR-UNKNOWN';
            $grouped[$batchRef][] = $entry;
        }

        return $grouped;
    }

    private function assertAllowedCaller(): string
    {
        $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 6);
        foreach ($trace as $frame) {
            $class = $frame['class'] ?? null;
            if ($class && in_array($class, self::ALLOWED_CALLERS, true)) {
                return $class;
            }
        }

        Log::error('JournalService: disallowed caller attempted to post journals.', [
            'caller' => $trace[2]['class'] ?? null,
        ]);
        throw new \RuntimeException('Direct JournalService access is not allowed. Use a ledger service.');
    }

    private function assertSavingsControlGlAccess(array $entries, string $caller): void
    {
        if (!isset($entries[0]) && !empty($entries)) {
            $entries = [$entries];
        }

        if (empty($entries)) {
            return;
        }

        // Explicit operational override for controlled exceptional maintenance.
        foreach ($entries as $entry) {
            if (!empty($entry['allow_savings_control_gl_post'])) {
                return;
            }
        }

        $coaIds = collect($entries)
            ->pluck('coa_id')
            ->filter()
            ->map(fn($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        if (empty($coaIds)) {
            return;
        }

        $companyIds = collect($entries)
            ->pluck('company_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $controlGlIds = AccountGlMapping::withoutGlobalScopes()
            ->where('product_type', 'savings')
            ->whereIn('control_gl', $coaIds)
            ->when(!empty($companyIds), fn($q) => $q->whereIn('company_id', $companyIds))
            ->pluck('control_gl')
            ->map(fn($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        if (empty($controlGlIds)) {
            return;
        }

        if ($caller !== SavingsLedgerService::class) {
            Log::error('JournalService: non-savings ledger attempted to post into savings control GL.', [
                'caller' => $caller,
                'control_gl_ids' => $controlGlIds,
            ]);
            throw new \RuntimeException('Posting to savings control GL is restricted to SavingsLedgerService.');
        }
    }
}
