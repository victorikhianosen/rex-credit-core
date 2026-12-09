<?php

namespace App\Events;

use App\Models\Borrower;
use App\Models\Savings;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NibssInflowSucceeded
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Borrower $borrower,
        public readonly Savings  $savings,
        public readonly float    $amount,
        public readonly string   $txnRef,
        public readonly string   $senderName,
        public readonly string   $senderBank,
    ) {}
}
