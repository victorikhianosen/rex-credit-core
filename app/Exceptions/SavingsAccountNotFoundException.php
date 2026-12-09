<?php

namespace App\Exceptions;

use RuntimeException;

class SavingsAccountNotFoundException extends RuntimeException
{
    public function __construct(int $borrowerId, string $accountNumber)
    {
        parent::__construct(
            "Savings account '{$accountNumber}' not found or inactive for borrower #{$borrowerId}."
        );
    }
}
