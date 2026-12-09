<?php

namespace App\Services\Baas\Exceptions;

use RuntimeException;

/**
 * The transfer was handed to BaaS but its outcome is not known yet. The customer's
 * balance stays held and the reference stays reserved until the reconciler (or a
 * retry with the same reference) settles it.
 */
class TransferInProgressException extends RuntimeException
{
    public function __construct(public readonly string $reference, ?\Throwable $previous = null)
    {
        parent::__construct(
            "Transfer {$reference} is being confirmed with the bank. Your balance is on hold; check again shortly and do not start a new transfer.",
            0,
            $previous
        );
    }
}
