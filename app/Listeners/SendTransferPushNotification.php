<?php

namespace App\Listeners;

use App\Events\TransferSucceeded;
use App\Services\Notifications\TransactionNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendTransferPushNotification implements ShouldQueue
{
    public int $tries   = 2;
    public int $backoff = 10;

    public function handle(TransferSucceeded $event): void
    {
        $amount   = number_format($event->amount, 2);
        $acctNo   = $event->savings->account_number;

        $toLabel  = $event->receiverName !== '' ? " to {$event->receiverName}" : '';
        $bankLabel = $event->receiverBank !== '' ? " ({$event->receiverBank})" : '';

        $body = "₦{$amount} sent{$toLabel}{$bankLabel}. Acct: {$acctNo}. Ref: {$event->finalRef}.";

        app(TransactionNotificationService::class)->notify(
            borrower: $event->borrower,
            prefKey:  'debit',
            title:    'Debit Alert',
            body:     $body,
            pushData: ['type' => 'transfer', 'reference' => $event->finalRef],
        );
    }
}
