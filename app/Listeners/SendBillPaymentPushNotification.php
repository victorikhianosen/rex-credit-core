<?php

namespace App\Listeners;

use App\Events\BillPaymentSucceeded;
use App\Services\Notifications\TransactionNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendBillPaymentPushNotification implements ShouldQueue
{
    public int $tries   = 2;
    public int $backoff = 10;

    public function handle(BillPaymentSucceeded $event): void
    {
        $amount = number_format($event->amount, 2);

        [$title, $body] = match ($event->billType) {
            'airtime'     => [
                'Airtime Purchase',
                "₦{$amount} airtime purchased for {$event->recipient}. Ref: {$event->reference}.",
            ],
            'data'        => [
                'Data Purchase',
                "₦{$amount} data purchased for {$event->recipient}. Ref: {$event->reference}.",
            ],
            'electricity' => [
                'Electricity Purchase',
                $event->token
                    ? "₦{$amount} electricity purchased for meter {$event->recipient}. Token: {$event->token}."
                    : "₦{$amount} electricity purchased for meter {$event->recipient}. Ref: {$event->reference}.",
            ],
            'cable'       => [
                'TV Subscription',
                "₦{$amount} TV subscription for smartcard {$event->recipient}. Ref: {$event->reference}.",
            ],
            default       => [
                'Bill Payment',
                "₦{$amount} bill payment successful. Ref: {$event->reference}.",
            ],
        };

        app(TransactionNotificationService::class)->notify(
            borrower:  $event->borrower,
            prefKey:   'debit',
            title:     $title,
            body:      $body,
            pushData:  ['type' => 'bill_payment', 'reference' => $event->reference, 'bill_type' => $event->billType],
        );
    }
}
