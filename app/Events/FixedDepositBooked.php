<?php

namespace App\Events;

use App\Models\Borrower;
use App\Models\FixedDeposit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class FixedDepositBooked
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Borrower     $borrower,
        public readonly FixedDeposit $fixedDeposit,
        public readonly float        $amount,
        public readonly int          $durationDays,
        public readonly float        $interestRate,
    ) {}
}
