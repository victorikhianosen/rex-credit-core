<?php

namespace App\Listeners;

use App\Events\LoanRepaymentSucceeded;
use App\Services\Notifications\TransactionNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendLoanRepaymentPushNotification implements ShouldQueue
{
    public int $tries   = 2;
    public int $backoff = 10;

    public function handle(LoanRepaymentSucceeded $event): void
    {
        $paid        = number_format($event->amountPaid, 2);
        $outstanding = number_format($event->outstandingBalance, 2);
        $loanRef     = $event->loan->loan_account_number ?? ('LOAN-' . $event->loan->id);

        app(TransactionNotificationService::class)->notify(
            borrower:  $event->borrower,
            prefKey:   'debit',
            title:     'Loan Repayment Received',
            body:      "₦{$paid} repayment received on {$loanRef}. Outstanding balance: ₦{$outstanding}.",
            pushData:  ['type' => 'loan_repayment', 'loan_id' => $event->loan->id],
        );
    }
}
