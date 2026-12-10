<?php

namespace App\Services\Baas;

use App\Models\BaasReconciliationRun;
use App\Models\BaasTransaction;
use App\Models\Savings;
use App\Services\Baas\Exceptions\BaasException;
use App\Services\Baas\Exceptions\BaasRejectedException;
use App\Services\Baas\Exceptions\BaasUnknownOutcomeException;
use App\Services\OutwardTransferService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Keeps RexCredit's books and BaaS from drifting apart, and says so when they do.
 *
 * reconcileMovements(): works through baas_transactions that are not finished
 *   - unknown / pending: ask BaaS what became of the reference, then finish or release
 *   - succeeded (BaaS did it, journal not written): write the journal
 *
 * checkParity(): per account, books vs the BaaS wallet; and the master balance.
 */
class BaasReconciler
{
    public function __construct(
        private BaasGateway $gateway,
        private BaasMovements $movements,
        private OutwardTransferService $outward,
        private InboundCreditPoster $inbound,
        private LoanCashMovements $loanCash,
    ) {}

    /** @return array{checked:int, problems:int, items:array<int, array<string,mixed>>} */
    public function reconcileMovements(?int $minAgeMinutes = null): array
    {
        $run = BaasReconciliationRun::create(['kind' => 'movements', 'started_at' => now()]);

        // Cash that should follow books already written: settled repayment holds, refused collections.
        $this->loanCash->sweepHoldSettlements();
        $this->loanCash->retryFailedCollections();

        $minAge = $minAgeMinutes ?? (int) config('baas.reconcile_min_age_minutes');

        $rows = BaasTransaction::whereIn('status', [BaasTransaction::UNKNOWN, BaasTransaction::PENDING, BaasTransaction::SUCCEEDED])
            ->where('updated_at', '<=', now()->subMinutes($minAge))
            ->orderBy('id')
            ->get();

        $items = [];
        foreach ($rows as $tx) {
            $items[] = ['reference' => $tx->reference, 'type' => $tx->type, 'was' => $tx->status] + $this->settle($tx);
        }

        $problems = count(array_filter($items, fn ($i) => in_array($i['result'], ['unresolved', 'needs_attention', 'error'], true)));
        $run->update([
            'finished_at' => now(),
            'checked' => count($items),
            'problems' => $problems,
            'report' => $items,
        ]);

        return ['checked' => count($items), 'problems' => $problems, 'items' => $items];
    }

    /** @return array{result:string, detail?:string} */
    private function settle(BaasTransaction $tx): array
    {
        try {
            if (in_array($tx->status, [BaasTransaction::UNKNOWN, BaasTransaction::PENDING], true)) {
                try {
                    $tx = $this->movements->resolve($tx);
                } catch (BaasRejectedException $e) {
                    return $this->release($tx, "BaaS recorded it as failed ({$e->errorCode}).");
                }

                if ($tx->status !== BaasTransaction::SUCCEEDED) {
                    // BaaS has no record. If it has had long enough, it never happened.
                    if ($tx->updated_at->lte(now()->subMinutes((int) config('baas.reconcile_not_found_after_minutes')))) {
                        $tx->forceFill([
                            'status' => BaasTransaction::FAILED,
                            'error_code' => 'NEVER_REACHED_BAAS',
                            'error_message' => 'BaaS has no record of this reference.',
                            'resolved_at' => now(),
                        ])->save();

                        return $this->release($tx, 'BaaS never received it.');
                    }

                    return ['result' => 'waiting', 'detail' => 'BaaS has no record yet.'];
                }
            }

            return $this->post($tx);
        } catch (BaasUnknownOutcomeException $e) {
            return ['result' => 'unresolved', 'detail' => $e->getMessage()];
        } catch (\Throwable $e) {
            Log::error('BaaS reconcile failed for a movement', ['reference' => $tx->reference, 'error' => $e->getMessage()]);

            return ['result' => 'error', 'detail' => $e->getMessage()];
        }
    }

    /** BaaS did the movement; write the books side. */
    private function post(BaasTransaction $tx): array
    {
        switch ($tx->type) {
            case 'interbank_transfer':
            case 'internal_transfer':
                if ($this->outward->settleFromBaas($tx)) {
                    return ['result' => 'posted'];
                }

                // Journal may already exist (settled elsewhere): just close the row.
                if (DB::table('savings_transactions')->where('reference', $tx->reference)->where('status_id', 'successful')->exists()) {
                    $this->movements->markPosted($tx);

                    return ['result' => 'posted', 'detail' => 'Already booked; row closed.'];
                }

                return ['result' => 'needs_attention', 'detail' => 'BaaS succeeded but there is no held transfer to complete.'];

            case 'inbound_credit':
            case 'wallet_funding':
                $r = $this->inbound->post([
                    'channel' => $tx->request['channel'] ?? null,
                    'reference' => $tx->reference,
                    'account_number' => $tx->account_number,
                    'amount' => (string) $tx->amount,
                    'originator_name' => $tx->request['originator_name'] ?? null,
                    'originator_account' => $tx->counterparty_account,
                    'originator_bank' => $tx->request['originator_bank'] ?? null,
                    'narration' => $tx->request['narration'] ?? null,
                ]);

                return in_array($r['outcome'], [InboundCreditPoster::POSTED, InboundCreditPoster::DUPLICATE], true)
                    ? ['result' => 'posted']
                    : ['result' => 'needs_attention', 'detail' => $r['message'] ?? $r['outcome']];

            case 'loan_collection':
                // End of day booked this repayment before the cash followed: nothing left to book.
                $this->movements->markPosted($tx);

                return ['result' => 'posted'];

            case 'loan_disbursement_debit':
                // Parent account was debited. Finish the job: credit the customer and book
                // the loan — the same completion the webhook path triggers, in case that
                // webhook never arrived.
                return $this->loanCash->completeDisbursement((string) ($tx->request['loan_account_number'] ?? ''));

            case 'loan_disbursement':
                // BaaS funded the wallet. The loan is booked only if the staff form was completed.
                $loan = \App\Models\Loan::withoutGlobalScopes()->where('loan_account_number', $tx->request['loan_account_number'] ?? null)->first();
                if ($loan) {
                    $this->movements->markPosted($tx->forceFill(['loan_id' => $loan->id]));

                    return ['result' => 'posted', 'detail' => 'Loan exists; row closed.'];
                }

                return [
                    'result' => 'needs_attention',
                    'detail' => 'Wallet was funded but no loan was booked. Submit the loan form again with the same loan account number (it will not fund twice), or return the funds.',
                ];

            default:
                // Fees and other movement types: their own posting handlers arrive with those flows.
                return ['result' => 'needs_attention', 'detail' => "No posting handler for {$tx->type} yet."];
        }
    }

    private function release(BaasTransaction $tx, string $reason): array
    {
        if (in_array($tx->type, ['interbank_transfer', 'internal_transfer'], true)) {
            $this->outward->releaseHold($tx->reference, $reason);
        }

        if ($tx->status !== BaasTransaction::FAILED) {
            $tx->forceFill(['status' => BaasTransaction::FAILED, 'error_message' => $reason, 'resolved_at' => now()])->save();
        }

        return ['result' => 'released', 'detail' => $reason];
    }

    // ── parity ───────────────────────────────────────────────────────────────

    /**
     * @param array<int,string>|null $accounts limit to these account numbers
     *
     * @return array{checked:int, problems:int, accounts:array<int,array<string,mixed>>, master:array<string,mixed>}
     */
    public function checkParity(?array $accounts = null): array
    {
        $run = BaasReconciliationRun::create(['kind' => 'parity', 'started_at' => now()]);

        $numbers = $accounts ?? $this->accountsInScope();
        $rows = [];

        foreach (array_chunk($numbers, 200) as $chunk) {
            $savings = Savings::withoutGlobalScopes()->whereIn('account_number', $chunk)->get()->keyBy('account_number');
            $busy = BaasTransaction::whereIn('account_number', $chunk)
                ->whereIn('status', [BaasTransaction::PENDING, BaasTransaction::UNKNOWN, BaasTransaction::SUCCEEDED])
                ->pluck('account_number')->flip();

            foreach ($chunk as $number) {
                $rows[] = $this->compareAccount($number, $savings->get($number), isset($busy[$number]));
            }
        }

        $master = $this->checkMaster($rows);
        $problems = count(array_filter($rows, fn ($r) => in_array($r['status'], ['drift', 'error', 'missing'], true)))
            + (in_array($master['status'], ['drift'], true) ? 1 : 0);

        $run->update([
            'finished_at' => now(),
            'checked' => count($rows),
            'problems' => $problems,
            'report' => ['accounts' => array_values(array_filter($rows, fn ($r) => $r['status'] !== 'match')), 'master' => $master],
        ]);

        return ['checked' => count($rows), 'problems' => $problems, 'accounts' => $rows, 'master' => $master];
    }

    private function compareAccount(string $number, ?Savings $savings, bool $inFlight): array
    {
        if (! $savings) {
            return ['account' => $number, 'status' => 'missing', 'detail' => 'In BaaS history but not in savings.'];
        }

        try {
            $baas = $this->gateway->balance($number);
        } catch (BaasException $e) {
            return ['account' => $number, 'status' => 'error', 'detail' => $e->getMessage()];
        }

        $books = number_format((float) $savings->ledger_balance, 2, '.', '');
        $held = bccomp((string) $savings->available_balance, (string) $savings->ledger_balance, 2) !== 0;
        $diff = bcsub($books, $baas, 2);

        $status = match (true) {
            bccomp($diff, '0', 2) === 0 => 'match',
            $inFlight || $held => 'in_flight',
            default => 'drift',
        };

        return ['account' => $number, 'books' => $books, 'baas' => $baas, 'difference' => $diff, 'status' => $status];
    }

    /**
     * RexCredit's money at rexbank is the master account plus the customer wallets, so
     * cash GL - (master + wallets) should be zero once every customer account is in scope.
     */
    private function checkMaster(array $accountRows): array
    {
        $coa = config('baas.cash_gl_coa_id');
        if (! $coa) {
            return ['status' => 'skipped', 'detail' => 'baas.cash_gl_coa_id is not set.'];
        }

        try {
            $master = $this->gateway->masterBalance();
        } catch (BaasException $e) {
            return ['status' => 'skipped', 'detail' => $e->getMessage()];
        }

        $gl = DB::table('journals')->where('coa_id', $coa)->whereNull('deleted_at')
            ->selectRaw('COALESCE(SUM(debit_amount),0) - COALESCE(SUM(credit_amount),0) AS net')->value('net');
        $wallets = '0.00';
        foreach ($accountRows as $r) {
            if (isset($r['baas'])) {
                $wallets = bcadd($wallets, $r['baas'], 2);
            }
        }

        $difference = bcsub(number_format((float) $gl, 2, '.', ''), bcadd($master, $wallets, 2), 2);

        return [
            'status' => bccomp($difference, '0', 2) === 0 ? 'match' : 'drift',
            'cash_gl' => number_format((float) $gl, 2, '.', ''),
            'master' => $master,
            'wallets' => $wallets,
            'difference' => $difference,
            'scope' => config('baas.parity_scope'),
        ];
    }

    /** @return array<int,string> */
    private function accountsInScope(): array
    {
        if (config('baas.parity_scope') === 'all') {
            return Savings::withoutGlobalScopes()->where('status', 'active')->pluck('account_number')->filter()->values()->all();
        }

        return BaasTransaction::query()->distinct()->pluck('account_number')->filter()->values()->all();
    }
}
