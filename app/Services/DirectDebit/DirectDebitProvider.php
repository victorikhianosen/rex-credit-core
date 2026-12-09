<?php

namespace App\Services\DirectDebit;

/**
 * A bank direct-debit scheme (Remita). The customer authorises a mandate on their bank account once; after
 * that RexCredit asks the scheme to collect amounts against it. Collections are not instant: they are
 * requested, then report success or failure later.
 */
interface DirectDebitProvider
{
    public const PENDING_AUTHORIZATION = 'pending_authorization';
    public const ACTIVE = 'active';
    public const CANCELLED = 'cancelled';
    public const FAILED = 'failed';

    public const COLLECTION_PENDING = 'pending';
    public const COLLECTION_SUCCESS = 'success';
    public const COLLECTION_FAILED = 'failed';

    /** Whether this provider can take real mandates. The portal hides auto-debit when it cannot. */
    public function available(): bool;

    public function name(): string;

    /**
     * @param array{reference:string,account_number:string,bank_code:string,account_name:string,email:?string,phone:?string,max_amount:string,starts_on:string,ends_on:?string} $mandate
     *
     * @return array{mandate_id:string,status:string,instructions:?string,authorization_url:?string}
     */
    public function createMandate(array $mandate): array;

    /** One of the status constants above. */
    public function mandateStatus(string $mandateId): string;

    public function cancelMandate(string $mandateId): void;

    /** @return array{status:string,provider_reference:?string,reason:?string} */
    public function collect(string $mandateId, string $amount, string $reference): array;

    /** @return array{status:string,provider_reference:?string,reason:?string} */
    public function collectionStatus(string $reference): array;
}
