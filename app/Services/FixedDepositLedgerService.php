<?php

namespace App\Services;

/**
 * Ledger entry facade for fixed-deposit journal activity.
 */
final class FixedDepositLedgerService
{
    public function post(array $entries): void
    {
        app(JournalService::class)->post($entries);
    }

    public function reverse(string $batchRef, string $reason = null): void
    {
        app(JournalService::class)->reverse($batchRef, $reason);
    }

    public function correct(string $batchRef, array $entries): void
    {
        app(JournalService::class)->correct($batchRef, $entries);
    }
}
