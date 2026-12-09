<?php

namespace App\Exceptions;

use Illuminate\Support\Collection;
use RuntimeException;

class MultipleSavingsAccountsException extends RuntimeException
{
    /** @var Collection<int, \App\Models\Savings> */
    public readonly Collection $accounts;

    public function __construct(int $borrowerId, Collection $accounts)
    {
        $this->accounts = $accounts;
        parent::__construct(
            "Borrower #{$borrowerId} has {$accounts->count()} active savings accounts. " .
            "Provide account_number to specify which to use."
        );
    }
}
