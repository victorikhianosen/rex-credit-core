<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AccountCreated
{
    use Dispatchable, SerializesModels;

    public array $accountData;

    public function __construct(array $accountData)
    {
        $this->accountData = $accountData;
    }
}
