<?php

namespace App\Listeners;

use App\Events\TargetSavingsTopUpSucceeded;
use App\Services\Notifications\TransactionNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendTargetSavingsTopUpPushNotification implements ShouldQueue
{
    public int $tries   = 2;
    public int $backoff = 10;

    public function handle(TargetSavingsTopUpSucceeded $event): void
    {
        $amount   = number_format($event->amount, 2);
        $balance  = number_format($event->newBalance, 2);
        $label    = $event->fixedDeposit->productLabel();
        $planName = $event->fixedDeposit->deposit_description ?: $label;

        app(TransactionNotificationService::class)->notify(
            borrower:  $event->borrower,
            prefKey:   'debit',
            title:     "{$label} Plan Created",
            body:      "You created a new {$label} plan: \"{$planName}\". ",
            pushData:  ['type' => 'target_savings', 'fixed_deposit_id' => $event->fixedDeposit->id],
        );
    }
}
