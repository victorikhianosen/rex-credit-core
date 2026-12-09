<?php

namespace App\Services\Baas;

use App\Models\BaasTransaction;
use App\Models\Loan;
use App\Models\Savings;
use App\Services\Baas\Exceptions\BaasException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * The real-money half of loan servicing: what the customer's BaaS wallet has to do for
 * every loan posting RexCredit makes in its books.
 *
 *  disbursement  master -> wallet, BEFORE the loan is booked. The reference is
 *                LD-<loan account number>, so retrying the same form can never credit twice.
 *  collection    wallet -> master, right AFTER end of day has booked the repayment. End of
 *                day posts inside per-loan database transactions, where a BaaS call must not
 *                go, so this follows the books by minutes and is swept up by reconciliation.
 */
class LoanCashMovements
{
    public function __construct(private BaasMovements $movements) {}

    public function enabled(): bool
    {
        return (bool) config('baas.loans_via_baas');
    }

    public static function disbursementReference(string $loanAccountNumber): string
    {
        return 'LD-' . $loanAccountNumber;
    }

    /**
     * Credit the customer's wallet with what they receive (principal less upfront fees).
     * Must be called outside any database transaction.
     *
     * @throws \App\Services\Baas\Exceptions\BaasRejectedException       BaaS refused: no loan should be created
     * @throws \App\Services\Baas\Exceptions\BaasUnknownOutcomeException no answer: retry with the same loan account number
     */
    public function fundDisbursement(Savings $savings, string $loanAccountNumber, string $netAmount, ?int $companyId): ?BaasTransaction
    {
        if (! $this->enabled()) {
            return null;
        }

        $reference = self::disbursementReference($loanAccountNumber);

        return $this->movements->run(
            [
                'reference' => $reference,
                'type' => 'loan_disbursement',
                'account_number' => $savings->account_number,
                'amount' => $netAmount,
                'company_id' => $companyId,
                'savings_id' => $savings->id,
                'request' => ['loan_account_number' => $loanAccountNumber],
            ],
            fn (BaasGateway $g) => $g->credit($savings->account_number, $netAmount, $reference, 'Loan disbursement ' . $loanAccountNumber),
        );
    }

    /** The loan is about to be booked: refuse unless its disbursement was funded at BaaS. */
    public function assertFunded(string $loanAccountNumber): void
    {
        if (! $this->enabled()) {
            return;
        }

        $funded = BaasTransaction::where('reference', self::disbursementReference($loanAccountNumber))
            ->whereIn('status', [BaasTransaction::SUCCEEDED, BaasTransaction::POSTED])
            ->exists();

        if (! $funded) {
            throw new RuntimeException("Loan {$loanAccountNumber} cannot be disbursed: its funds have not been credited at BaaS.");
        }
    }

    public function markDisbursementPosted(Loan $loan): void
    {
        if (! $this->enabled()) {
            return;
        }

        $tx = BaasTransaction::where('reference', self::disbursementReference((string) $loan->loan_account_number))->first();
        if ($tx && $tx->status !== BaasTransaction::POSTED) {
            $this->movements->markPosted($tx->forceFill(['loan_id' => $loan->id]));
        }
    }

    /**
     * Debit the wallet for every loan repayment end of day booked on this business date and
     * has not yet taken from BaaS. Safe to run again: each repayment has one reference.
     *
     * @return array{debited:int, failed:int, already:int}
     */
    public function sweepCollections(int $companyId, string $businessDate): array
    {
        $stats = ['debited' => 0, 'failed' => 0, 'already' => 0];
        if (! $this->enabled()) {
            return $stats;
        }

        $rows = DB::table('savings_transactions as st')
            ->join('savings as s', 's.id', '=', 'st.savings_id')
            ->where('st.company_id', $companyId)
            ->where('st.transaction_type', 'debit')
            ->where('st.status_id', 'successful') // holds have not moved the ledger, so they have not moved cash
            ->where('st.reference', 'like', "EOD-{$companyId}-{$businessDate}-LOAN-%")
            ->whereNull('st.deleted_at')
            ->groupBy('st.reference', 'st.savings_id', 's.account_number')
            ->get(['st.reference', 'st.savings_id', 's.account_number', DB::raw('SUM(st.debit) AS total')]);

        foreach ($rows as $row) {
            $existing = BaasTransaction::where('reference', $row->reference)->first();
            if ($existing && in_array($existing->status, [BaasTransaction::SUCCEEDED, BaasTransaction::POSTED], true)) {
                $stats['already']++;

                continue;
            }

            $amount = number_format((float) $row->total, 2, '.', '');
            try {
                $tx = $this->movements->run(
                    [
                        'reference' => $row->reference,
                        'type' => 'loan_collection',
                        'account_number' => $row->account_number,
                        'amount' => $amount,
                        'company_id' => $companyId,
                        'savings_id' => $row->savings_id,
                    ],
                    fn (BaasGateway $g) => $g->debit($row->account_number, $amount, $row->reference, 'Loan repayment'),
                );
                // The books were written first; the cash has now followed.
                $this->movements->markPosted($tx);
                $stats['debited']++;
            } catch (BaasException $e) {
                $stats['failed']++;
                Log::critical('Loan collection booked but not collected at BaaS', [
                    'reference' => $row->reference, 'account' => $row->account_number, 'amount' => $amount, 'error' => $e->getMessage(),
                ]);
            }
        }

        return $stats;
    }

    /**
     * A repayment hold is a debit the books could not yet make (the wallet was short). When a
     * later inflow, or end of day, settles it, the ledger finally drops by that amount and the
     * wallet must follow. Each settled hold is collected exactly once under HS-REP-<id>.
     *
     * Holds are recognised by the receipt marker they were created with. Nothing settled before
     * config('baas.loans_enabled_since') is touched.
     *
     * @return array{debited:int, failed:int, already:int}
     */
    public function sweepHoldSettlements(): array
    {
        $stats = ['debited' => 0, 'failed' => 0, 'already' => 0];
        $since = config('baas.loans_enabled_since');
        if (! $this->enabled() || ! $since) {
            return $stats;
        }

        $rows = DB::table('repayments as r')
            ->join('loans as l', 'l.id', '=', 'r.loan_id')
            ->where('r.status', 'approved')
            ->whereNotNull('r.receipt')
            ->where('r.updated_at', '>=', $since)
            ->whereNull('r.deleted_at')
            ->get(['r.id', 'r.total_amount_paid', 'l.borrower_id', 'l.company_id']);

        foreach ($rows as $row) {
            $reference = 'HS-REP-' . $row->id;
            $existing = BaasTransaction::where('reference', $reference)->first();
            if ($existing && in_array($existing->status, [BaasTransaction::SUCCEEDED, BaasTransaction::POSTED], true)) {
                $stats['already']++;

                continue;
            }

            $savings = Savings::withoutGlobalScopes()->where('borrower_id', $row->borrower_id)->orderBy('id')->first();
            if (! $savings) {
                $stats['failed']++;

                continue;
            }

            if ($this->collect($reference, $savings->account_number, (string) $row->total_amount_paid, (int) $row->company_id, $savings->id)) {
                $stats['debited']++;
            } else {
                $stats['failed']++;
            }
        }

        return $stats;
    }

    /** Collections BaaS refused earlier (usually an empty wallet) are tried again. */
    public function retryFailedCollections(): array
    {
        $stats = ['debited' => 0, 'failed' => 0];
        if (! $this->enabled()) {
            return $stats;
        }

        foreach (BaasTransaction::where('type', 'loan_collection')->where('status', BaasTransaction::FAILED)->get() as $tx) {
            if ($this->collect($tx->reference, $tx->account_number, (string) $tx->amount, $tx->company_id, $tx->savings_id)) {
                $stats['debited']++;
            } else {
                $stats['failed']++;
            }
        }

        return $stats;
    }

    /**
     * BaaS-first repayment collection (Phase 2 of ProcessLoanRepaymentJob's three-phase
     * flow): debit the real wallet for one already-planned, already-referenced repayment,
     * BEFORE anything is booked locally. Unlike sweepCollections() (which debits AFTER the
     * GL entry already exists), the caller here must not have written anything yet — on a
     * BaasRejectedException/BaasUnknownOutcomeException, nothing local needs undoing because
     * nothing local was written.
     *
     * @throws \App\Services\Baas\Exceptions\BaasRejectedException       BaaS refused: do not book
     * @throws \App\Services\Baas\Exceptions\BaasUnknownOutcomeException no answer: do not book; a reconciler resolves it later
     */
    public function collectRepayment(string $reference, string $accountNumber, string $amount, int $companyId, int $savingsId, int $loanId): ?BaasTransaction
    {
        if (! $this->enabled()) {
            return null;
        }

        return $this->movements->run(
            [
                'reference' => $reference,
                'type' => 'loan_collection',
                'account_number' => $accountNumber,
                'amount' => $amount,
                'company_id' => $companyId,
                'savings_id' => $savingsId,
                'loan_id' => $loanId,
            ],
            fn (BaasGateway $g) => $g->debit($accountNumber, $amount, $reference, 'Loan repayment'),
        );
    }

    private function collect(string $reference, string $account, string $amount, ?int $companyId, ?int $savingsId): bool
    {
        try {
            $tx = $this->movements->run(
                [
                    'reference' => $reference,
                    'type' => 'loan_collection',
                    'account_number' => $account,
                    'amount' => $amount,
                    'company_id' => $companyId,
                    'savings_id' => $savingsId,
                ],
                fn (BaasGateway $g) => $g->debit($account, $amount, $reference, 'Loan repayment'),
            );
            $this->movements->markPosted($tx);

            return true;
        } catch (BaasException $e) {
            Log::critical('Loan collection booked but not collected at BaaS', [
                'reference' => $reference, 'account' => $account, 'amount' => $amount, 'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
