<?php

namespace App\Services\DirectDebit;

/**
 * In-memory direct debit for local work and tests. A mandate waits for authorize(); a collection waits for
 * settle() unless instant collection is on; failNext() makes the next collection fail.
 */
class FakeDirectDebitProvider implements DirectDebitProvider
{
    /** @var array<string, array{status:string, cancelled:bool}> */
    public array $mandates = [];

    /** @var array<string, array{mandate:string, amount:string, status:string, reason:?string}> */
    public array $collections = [];

    public bool $instant = false;

    private ?string $failReason = null;

    private int $next = 1;

    public function available(): bool
    {
        return true;
    }

    public function name(): string
    {
        return 'fake';
    }

    public function createMandate(array $mandate): array
    {
        $id = 'FM-' . $this->next++;
        $this->mandates[$id] = ['status' => self::PENDING_AUTHORIZATION, 'cancelled' => false] + $mandate;

        return [
            'mandate_id' => $id,
            'status' => self::PENDING_AUTHORIZATION,
            'instructions' => 'Your bank will send a code to the phone number on the account. Enter it to approve the mandate.',
            'authorization_url' => null,
        ];
    }

    public function authorize(string $mandateId): void
    {
        $this->mandates[$mandateId]['status'] = self::ACTIVE;
    }

    public function mandateStatus(string $mandateId): string
    {
        return $this->mandates[$mandateId]['status'] ?? self::FAILED;
    }

    public function cancelMandate(string $mandateId): void
    {
        $this->mandates[$mandateId]['status'] = self::CANCELLED;
    }

    public function failNext(string $reason = 'Insufficient funds'): void
    {
        $this->failReason = $reason;
    }

    public function collect(string $mandateId, string $amount, string $reference): array
    {
        if (isset($this->collections[$reference])) {
            return $this->collectionStatus($reference); // a repeated reference is the same collection
        }

        $status = self::COLLECTION_PENDING;
        $reason = null;
        if ($this->failReason !== null) {
            [$status, $reason, $this->failReason] = [self::COLLECTION_FAILED, $this->failReason, null];
        } elseif ($this->instant) {
            $status = self::COLLECTION_SUCCESS;
        }

        $this->collections[$reference] = ['mandate' => $mandateId, 'amount' => $amount, 'status' => $status, 'reason' => $reason];

        return $this->collectionStatus($reference);
    }

    public function settle(string $reference, bool $success = true, ?string $reason = null): void
    {
        $this->collections[$reference]['status'] = $success ? self::COLLECTION_SUCCESS : self::COLLECTION_FAILED;
        $this->collections[$reference]['reason'] = $success ? null : ($reason ?? 'Insufficient funds');
    }

    public function collectionStatus(string $reference): array
    {
        $c = $this->collections[$reference] ?? null;

        return $c
            ? ['status' => $c['status'], 'provider_reference' => 'FP-' . $reference, 'reason' => $c['reason']]
            : ['status' => self::COLLECTION_FAILED, 'provider_reference' => null, 'reason' => 'Unknown reference'];
    }
}
