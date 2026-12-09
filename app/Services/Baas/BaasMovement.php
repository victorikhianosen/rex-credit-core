<?php

namespace App\Services\Baas;

/** What BaaS says happened to one reference. */
final class BaasMovement
{
    public const SUCCEEDED = 'succeeded';
    public const PENDING = 'pending';
    public const FAILED = 'failed';

    public function __construct(
        public readonly string $reference,
        public readonly string $status,
        public readonly ?string $balanceAfter = null,
        public readonly ?string $providerReference = null,
        public readonly array $raw = [],
    ) {}

    public static function normaliseStatus(?string $status): string
    {
        return match (strtolower((string) $status)) {
            'successful', 'success', 'succeeded', 'completed', 'posted' => self::SUCCEEDED,
            'failed', 'declined', 'rejected', 'reversed', 'cancelled' => self::FAILED,
            default => self::PENDING,
        };
    }
}
