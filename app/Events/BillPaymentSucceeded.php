<?php

namespace App\Events;

use App\Models\Borrower;
use App\Models\Savings;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class BillPaymentSucceeded
{
    use Dispatchable, SerializesModels;

    /**
     * @param string      $billType  'airtime' | 'data' | 'electricity' | 'cable'
     * @param string|null $token     Electricity token only
     */
    public function __construct(
        public readonly Borrower $borrower,
        public readonly Savings  $savings,
        public readonly string   $billType,
        public readonly float    $amount,
        public readonly string   $recipient,
        public readonly string   $reference,
        public readonly ?string  $token = null,
    ) {}
}
