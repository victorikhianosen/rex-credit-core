<?php

namespace App\Listeners;

use App\Events\FixedDepositBooked;
use App\Services\Notifications\TransactionNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendFixedDepositBookedPushNotification implements ShouldQueue
{
    public int $tries   = 2;
    public int $backoff = 10;

    public function handle(FixedDepositBooked $event): void
    {
        $amount  = number_format($event->amount, 2);
        $months  = round($event->durationDays / 30);
        $rate    = number_format($event->interestRate, 2);
        $fdRef   = $event->fixedDeposit->fd_account_no ?? ('FD-' . $event->fixedDeposit->id);
        $label   = $event->fixedDeposit->productLabel();

        app(TransactionNotificationService::class)->notify(
            borrower:  $event->borrower,
            prefKey:   'debit',
            title:     "{$label} Booked",
            body:      "₦{$amount} {$label} plan ({$fdRef}) booked for {$months} month(s) at {$rate}% p.a.",
            pushData:  ['type' => 'fixed_deposit', 'fixed_deposit_id' => $event->fixedDeposit->id],
        );
    }
}
