<?php

namespace App\Services\DirectDebit;

/**
 * Stands in for Remita until its client and credentials exist. It reports itself unavailable, so the portal
 * offers no auto-debit and the collection jobs have nothing to do; any call that gets through says why it failed.
 */
class UnconfiguredDirectDebitProvider implements DirectDebitProvider
{
    public function available(): bool
    {
        return false;
    }

    public function name(): string
    {
        return 'remita';
    }

    public function createMandate(array $mandate): array
    {
        $this->fail();
    }

    public function mandateStatus(string $mandateId): string
    {
        $this->fail();
    }

    public function cancelMandate(string $mandateId): void
    {
        $this->fail();
    }

    public function collect(string $mandateId, string $amount, string $reference): array
    {
        $this->fail();
    }

    public function collectionStatus(string $reference): array
    {
        $this->fail();
    }

    private function fail(): never
    {
        throw new \RuntimeException('Direct debit is not configured: the Remita client and credentials have not been added.');
    }
}
