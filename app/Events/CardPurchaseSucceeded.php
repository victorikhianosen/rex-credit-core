<?php

namespace App\Events;

use App\Models\Borrower;
use App\Models\Savings;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CardPurchaseSucceeded
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Savings  $savings,
        public readonly Borrower $borrower,
        public readonly float    $amount,
        public readonly string   $reference,
        public readonly int      $savingsTransactionId,
        public readonly int      $companyId,
    ) {}
}
