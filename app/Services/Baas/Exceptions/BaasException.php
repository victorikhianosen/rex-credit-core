<?php

namespace App\Services\Baas\Exceptions;

use RuntimeException;

class BaasException extends RuntimeException
{
    public function __construct(string $message, public readonly ?string $errorCode = null, ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
