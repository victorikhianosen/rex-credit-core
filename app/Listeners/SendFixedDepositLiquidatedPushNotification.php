<?php

namespace App\Listeners;

use App\Events\FixedDepositLiquidated;
use App\Services\Notifications\TransactionNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendFixedDepositLiquidatedPushNotification implements ShouldQueue
{
    public int $tries   = 2;
    public int $backoff = 10;

    public function handle(FixedDepositLiquidated $event): void
    {
        $principal = number_format($event->principal, 2);
        $interest  = number_format($event->interestEarned, 2);
        $payout    = number_format($event->totalPayout, 2);
        $fdRef     = $event->fixedDeposit->fd_account_no ?? ('FD-' . $event->fixedDeposit->id);
        $label     = $event->fixedDeposit->productLabel();

        app(TransactionNotificationService::class)->notify(
            borrower:  $event->borrower,
            prefKey:   'credit',
            title:     "{$label} Paid Out",
            body:      "Your {$label} plan {$fdRef} has been liquidated. Principal: ₦{$principal}, Interest: ₦{$interest}. Total ₦{$payout} credited to your account.",
            pushData:  ['type' => 'fixed_deposit', 'fixed_deposit_id' => $event->fixedDeposit->id],
        );
    }
}
