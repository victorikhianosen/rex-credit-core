<?php

namespace App\Services\Baas;

final class BaasAccount
{
    public function __construct(
        public readonly string $accountNumber,
        public readonly string $accountName,
        public readonly ?string $bankName = null,
        public readonly string $status = 'active',
        public readonly array $raw = [],
    ) {}
}
