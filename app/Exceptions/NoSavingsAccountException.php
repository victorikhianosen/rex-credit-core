<?php

namespace App\Exceptions;

use RuntimeException;

class NoSavingsAccountException extends RuntimeException
{
    public function __construct(int $borrowerId)
    {
        parent::__construct("No active savings account found for borrower #{$borrowerId}.");
    }
}
