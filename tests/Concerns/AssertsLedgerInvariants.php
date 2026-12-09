<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\DB;
use Tests\Support\Tenant;

/**
 * The money rules every regression test should be able to state in one line.
 * Amounts are compared in kobo (integers) so float noise never hides a real
 * one-kobo imbalance.
 */
trait AssertsLedgerInvariants
{
    /** Debits equal credits within one journal batch. */
    protected function assertBatchBalanced(string $batchRef): void
    {
        [$debit, $credit, $rows] = $this->journalTotals(fn ($q) => $q->where('batch_ref', $batchRef));

        $this->assertGreaterThan(0, $rows, "No journal rows found for batch {$batchRef}");
        $this->assertSame($debit, $credit, sprintf(
            'Batch %s is unbalanced: debits %s, credits %s', $batchRef, $this->naira($debit), $this->naira($credit)
        ));
    }

    /** Every journal batch of the company balances, and so does the company as a whole. */
    protected function assertTrialBalanceZero(int $companyId): void
    {
        $unbalanced = DB::table('journals')
            ->where('company_id', $companyId)
            ->whereNull('deleted_at')
            ->groupBy('batch_ref')
            ->havingRaw('ROUND(SUM(COALESCE(debit_amount,0)) * 100) <> ROUND(SUM(COALESCE(credit_amount,0)) * 100)')
            ->pluck('batch_ref');

        $this->assertSame([], $unbalanced->all(), 'Unbalanced journal batches: '.$unbalanced->implode(', '));

        [$debit, $credit] = $this->journalTotals(fn ($q) => $q->where('company_id', $companyId));
        $this->assertSame($debit, $credit, sprintf(
            'Trial balance is off: debits %s, credits %s', $this->naira($debit), $this->naira($credit)
        ));
    }

    /**
     * The product's savings control GL (a liability: credits increase it)
     * equals the sum of its accounts' ledger balances. Only valid when the
     * accounts were funded through the ledger (Tenant::savings(balance: 0)).
     */
    protected function assertControlGlMatchesBalances(Tenant $tenant, string $product): void
    {
        [$debit, $credit] = $this->journalTotals(fn ($q) => $q->where('coa_id', $tenant->controlGlFor($product)));

        $balances = (int) round(100 * (float) DB::table('savings')
            ->where('company_id', $tenant->companyId)
            ->where('savings_product_id', $tenant->products[$product])
            ->sum('ledger_balance'));

        $this->assertSame($balances, $credit - $debit, sprintf(
            '%s control GL (%s) does not match the sum of its account balances (%s)',
            $product, $this->naira($credit - $debit), $this->naira($balances)
        ));
    }

    /**
     * The account's balance is explained by its statement: the latest
     * balance_after equals ledger_balance, and every row's balance_after follows
     * from the previous one. $opening is the balance before the first row.
     */
    protected function assertSavingsReconciles(int $savingsId, float $opening = 0): void
    {
        $savings = DB::table('savings')->where('id', $savingsId)->first();
        $this->assertNotNull($savings, "Savings #{$savingsId} not found");

        $rows = DB::table('savings_transactions')
            ->where('savings_id', $savingsId)
            ->orderBy('id')
            ->get(['id', 'reference', 'credit', 'debit', 'balance_after']);

        $running = (int) round($opening * 100);
        foreach ($rows as $row) {
            $running += (int) round(100 * (float) $row->credit) - (int) round(100 * (float) $row->debit);
            if ($row->balance_after !== null) {
                $this->assertSame($running, (int) round(100 * (float) $row->balance_after), sprintf(
                    'Savings #%d row #%d (%s): balance_after %s, expected %s',
                    $savingsId, $row->id, $row->reference, $row->balance_after, $this->naira($running)
                ));
            }
        }

        $this->assertSame($running, (int) round(100 * (float) $savings->ledger_balance), sprintf(
            'Savings #%d ledger_balance %s does not equal its statement total %s',
            $savingsId, $savings->ledger_balance, $this->naira($running)
        ));
    }

    /** An audit_logs row exists for the action (and, optionally, subject). */
    protected function assertAudited(string $action, ?string $subjectType = null, ?int $subjectId = null): void
    {
        $query = DB::table('audit_logs')->where('action', $action);
        if ($subjectType !== null) {
            $query->where('subject_type', $subjectType);
        }
        if ($subjectId !== null) {
            $query->where('subject_id', $subjectId);
        }

        $this->assertTrue($query->exists(), "No audit log for action \"{$action}\"".($subjectType ? " on {$subjectType} #{$subjectId}" : ''));
    }

    /** @return array{0:int,1:int,2:int} [debit kobo, credit kobo, row count] */
    private function journalTotals(callable $scope): array
    {
        $query = DB::table('journals')->whereNull('deleted_at');
        $scope($query);

        $row = $query->selectRaw(
            'ROUND(SUM(COALESCE(debit_amount,0)) * 100) AS d, ROUND(SUM(COALESCE(credit_amount,0)) * 100) AS c, COUNT(*) AS n'
        )->first();

        return [(int) $row->d, (int) $row->c, (int) $row->n];
    }

    private function naira(int $kobo): string
    {
        return '₦'.number_format($kobo / 100, 2);
    }
}
