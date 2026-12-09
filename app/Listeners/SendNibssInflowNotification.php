<?php

namespace App\Listeners;

use App\Events\NibssInflowSucceeded;
use App\Services\Notifications\TransactionNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendNibssInflowNotification implements ShouldQueue
{
    public int $tries   = 2;
    public int $backoff = 10;

    public function handle(NibssInflowSucceeded $event): void
    {
        $amount  = number_format($event->amount, 2);
        $acctNo  = $event->savings->account_number;

        $fromParts = array_filter([
            ($event->senderName !== '' && $event->senderName !== 'Unknown') ? $event->senderName : null,
            $event->senderBank !== '' ? $event->senderBank : null,
        ]);

        $fromStr = ! empty($fromParts)
            ? ' from ' . implode(' / ', $fromParts)
            : '';

        $body = "₦{$amount} credited to your account {$acctNo}{$fromStr}. Ref: {$event->txnRef}.";

        app(TransactionNotificationService::class)->notify(
            borrower:  $event->borrower,
            prefKey:   'credit',
            title:     'Credit Alert',
            body:      $body,
            pushData:  ['type' => 'credit_alert', 'reference' => $event->txnRef],
        );
    }
}
