<?php

namespace App\Events;

use App\Models\Borrower;
use App\Models\Loan;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LoanRepaymentSucceeded
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Borrower $borrower,
        public readonly Loan     $loan,
        public readonly float    $amountPaid,
        public readonly float    $outstandingBalance,
    ) {}
}
