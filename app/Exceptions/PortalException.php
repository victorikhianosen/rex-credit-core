<?php

namespace App\Exceptions;

use RuntimeException;

/** A portal action that cannot go ahead, with words the customer can read. */
class PortalException extends RuntimeException
{
    public function __construct(string $message, public readonly string $field = 'email')
    {
        parent::__construct($message);
    }
}
