<?php

namespace App\Providers;

use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use App\Events\AccountCreated;
use App\Events\BillPaymentSucceeded;
use App\Events\CardPurchaseSucceeded;
use App\Events\FixedDepositBooked;
use App\Events\FixedDepositLiquidated;
use App\Events\LoanRepaymentSucceeded;
use App\Events\NibssInflowSucceeded;
use App\Events\TargetSavingsTopUpSucceeded;
use App\Events\TransferSucceeded;
use App\Listeners\CreateAccountListener;
use App\Listeners\DeductCardPurchaseFees;
use App\Listeners\DeductInwardFees;
use App\Listeners\DeductTransactionFees;
use App\Listeners\SendBillPaymentPushNotification;
use App\Listeners\SendFixedDepositBookedPushNotification;
use App\Listeners\SendFixedDepositLiquidatedPushNotification;
use App\Listeners\SendLoanRepaymentPushNotification;
use App\Listeners\SendNibssInflowNotification;
use App\Listeners\SendTargetSavingsTopUpPushNotification;
use App\Listeners\SendTransferPushNotification;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
        AccountCreated::class => [
            CreateAccountListener::class,
        ],
        CardPurchaseSucceeded::class => [
            DeductCardPurchaseFees::class,
        ],
        TransferSucceeded::class => [
            DeductTransactionFees::class,
            SendTransferPushNotification::class,
        ],
        BillPaymentSucceeded::class => [
            SendBillPaymentPushNotification::class,
        ],
        LoanRepaymentSucceeded::class => [
            SendLoanRepaymentPushNotification::class,
        ],
        TargetSavingsTopUpSucceeded::class => [
            SendTargetSavingsTopUpPushNotification::class,
        ],
        FixedDepositBooked::class => [
            SendFixedDepositBookedPushNotification::class,
        ],
        FixedDepositLiquidated::class => [
            SendFixedDepositLiquidatedPushNotification::class,
        ],
        NibssInflowSucceeded::class => [
            SendNibssInflowNotification::class,
            DeductInwardFees::class,
        ],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        //
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
