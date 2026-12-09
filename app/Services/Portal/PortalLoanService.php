<?php

namespace App\Services\Portal;

use App\Exceptions\PortalException;
use App\Jobs\ProcessLoanRepaymentJob;
use App\Models\AccountGlMapping;
use App\Models\Borrower;
use App\Models\Loan;
use App\Models\LoanApplication;
use App\Models\Repayment;
use App\Models\Savings;
use App\Models\Schedule;
use App\Scopes\CompanyScope;
use App\Services\Baas\LoanCashMovements;
use App\Services\SavingsLedgerService;
use Illuminate\Support\Facades\DB;

/**
 * A customer's disbursed loans: the loan, its schedule and repayments, the account it is repaid from, and
 * paying the next installment early.
 *
 * Money is never moved here. "Pay now" runs the same collection end of day runs for one installment
 * (ProcessLoanRepaymentJob, then the BaaS sweeps), and only when the wallet already holds the amount, so a
 * customer cannot put their own installment on hold.
 */
class PortalLoanService
{
    public function __construct(private SavingsLedgerService $ledger) {}

    public function mine(Borrower $borrower, int $id): Loan
    {
        $loan = Loan::where('id', $id)->where('borrower_id', $borrower->id)->first();
        if (! $loan) {
            throw new PortalException('We could not find that loan.', 'loan');
        }

        return $loan;
    }

    /** The account this loan is paid into and repaid from. */
    public function wallet(Loan $loan): ?Savings
    {
        $savingsId = LoanApplication::withoutGlobalScope(CompanyScope::class)->where('loan_id', $loan->id)->value('savings_id');

        $query = Savings::withoutGlobalScope(CompanyScope::class)->where('borrower_id', $loan->borrower_id)->whereNotNull('account_number');

        return $savingsId ? (clone $query)->find($savingsId) : $query->orderBy('id')->first();
    }

    public function nextInstallment(Loan $loan): ?Schedule
    {
        return Schedule::where('loan_id', $loan->id)->where('status', 'pending')->orderBy('repayment_date')->first();
    }

    /** What is still owed on an installment after repayments already booked against it. */
    public function outstanding(Schedule $schedule): float
    {
        $paid = (float) Repayment::where('schedule_id', $schedule->id)->where('status', 'approved')->sum('total_amount_paid');

        return max(0.0, round((float) $schedule->due_amount - $paid, 2));
    }

    public function isOnHold(Schedule $schedule): bool
    {
        return Repayment::where('schedule_id', $schedule->id)->whereIn('status', ['principal_hold', 'interest_hold'])->exists();
    }

    /** Pay the next installment in full (unchanged behaviour, kept for callers that still use it). */
    public function payNext(Borrower $borrower, Loan $loan): array
    {
        return $this->pay($borrower, $loan, null);
    }

    /**
     * Pay the next installment — in full when $amount is null or matches what's outstanding
     * (the proven end-of-day engine), or a part payment for a smaller $amount (posted directly:
     * debit the wallet, credit the loan's control GL, and reduce what the schedule still owes).
     *
     * @return array{ok:bool,message:string}
     */
    public function pay(Borrower $borrower, Loan $loan, ?float $amount): array
    {
        $schedule = $this->nextInstallment($loan);
        if (! $schedule) {
            return ['ok' => false, 'message' => 'This loan has no installment waiting to be paid.'];
        }
        if ($this->isOnHold($schedule)) {
            return ['ok' => false, 'message' => 'This installment is already waiting for funds. It is taken automatically when money reaches your account.'];
        }

        $outstanding = $this->outstanding($schedule);
        if ($outstanding <= 0) {
            return ['ok' => false, 'message' => 'This installment has already been paid.'];
        }

        $amount = $amount === null ? $outstanding : round($amount, 2);
        if ($amount <= 0 || $amount > $outstanding + 0.01) {
            return ['ok' => false, 'message' => 'Enter an amount between ₦1.00 and ₦' . number_format($outstanding, 2) . '.'];
        }

        $wallet = $this->wallet($loan);
        if (! $wallet || (float) $wallet->available_balance < $amount) {
            return ['ok' => false, 'message' => 'Your account needs at least ₦' . number_format($amount, 2) . ' to make this payment. Fund it and try again.'];
        }

        // ProcessLoanRepaymentJob (payInFull) always collects the schedule's full,
        // original due_amount — it has no idea a part payment already reduced what's
        // left, so running it after one double-collects. Once anything has been paid
        // against this schedule, every further payment — even "the rest of it" — must
        // go through payPart() instead, which is aware of what's already been paid.
        $alreadyPaid = Repayment::where('schedule_id', $schedule->id)->where('status', 'approved')->exists();
        if (! $alreadyPaid && abs($amount - $outstanding) <= 0.01) {
            return $this->payInFull($loan, $schedule);
        }

        return $this->payPart($loan, $schedule, $wallet, $amount);
    }

    private function payInFull(Loan $loan, Schedule $schedule): array
    {
        $before = (int) Repayment::max('id');

        ProcessLoanRepaymentJob::dispatchSync([$loan->id], (int) $loan->company_id, [$schedule->id]);

        $created = Repayment::where('id', '>', $before)->where('schedule_id', $schedule->id)->get();
        if ($created->isEmpty()) {
            return ['ok' => false, 'message' => 'We could not collect the installment. Please contact support.'];
        }

        // The books are written; now the cash follows, as after end of day.
        $cash = app(LoanCashMovements::class);
        $cash->sweepCollections((int) $loan->company_id, (string) business_date($loan->company_id));
        $cash->sweepHoldSettlements();

        return ['ok' => true, 'message' => 'Installment paid. Thank you.'];
    }

    /** A payment smaller than what the installment still owes: book it directly, don't close the schedule. */
    private function payPart(Loan $loan, Schedule $schedule, Savings $wallet, float $amount): array
    {
        $loanGl = AccountGlMapping::where('product_id', $loan->loan_product_id)->where('product_type', 'loan')->first();
        if (! $loanGl || ! $loanGl->control_gl) {
            return ['ok' => false, 'message' => 'Payments are not yet configured for this loan product. Please contact support.'];
        }

        DB::transaction(function () use ($loan, $schedule, $wallet, $amount, $loanGl) {
            $locked = Savings::withoutGlobalScopes()->whereKey($wallet->id)->lockForUpdate()->firstOrFail();
            if ((float) $locked->available_balance < $amount) {
                throw new PortalException('Your account needs at least ₦' . number_format($amount, 2) . ' to make this payment.', 'loan');
            }

            $now = now();
            $reference = 'LOANPAY-' . $loan->id . '-' . (int) ($now->valueOf());

            $this->ledger->postBatch([[
                'company_id' => $loan->company_id,
                'branch_id' => $loan->branch_id,
                'borrower_id' => $loan->borrower_id,
                'savings_id' => $locked->id,
                'direction' => 'debit',
                'amount' => $amount,
                'second_leg_coa_id' => $loanGl->control_gl,
                'transaction_date' => $now->toDateString(),
                'transaction_time' => $now->toTimeString(),
                'reference' => $reference,
                'description' => 'Part payment for loan #' . $loan->loan_account_number,
                'narration' => 'Part payment for loan #' . $loan->loan_account_number,
                'category' => 'loan_repayment',
                'channel' => 'web',
                'status_id' => 'successful',
                'link_id' => $loan->id,
                'link_type' => 'loan',
            ]], [
                'batch_ref' => $reference,
                'now' => $now->toDateTimeString(),
            ]);

            Repayment::create([
                'collection_date' => $now->toDateString(),
                'borrower_id' => $loan->borrower_id,
                'loan_id' => $loan->id,
                'schedule_id' => $schedule->id,
                'repayment_method' => 'wallet',
                'collected_by' => 'Self-service (Portal)',
                'total_amount_paid' => $amount,
                'description' => 'Part payment',
                'status' => 'approved',
                'company_id' => $loan->company_id,
                'branch_id' => $loan->branch_id,
            ]);

            $schedule->amount_paid = (float) $schedule->amount_paid + $amount;
            if ($this->outstanding($schedule) <= 0.01) {
                $schedule->status = 'completed';
            }
            $schedule->save();

            // total_outstanding_amount is the loan's fixed total repayment obligation
            // (principal + interest at disbursement) — the real collection engine
            // (ProcessLoanRepaymentJob) never changes it either; what's actually still
            // owed is tracked per schedule row, not here.
        });

        return ['ok' => true, 'message' => 'Part payment of ₦' . number_format($amount, 2) . ' received. Thank you.'];
    }
}
