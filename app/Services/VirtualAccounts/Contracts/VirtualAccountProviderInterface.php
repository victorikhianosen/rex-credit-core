<?php

namespace App\Services\VirtualAccounts\Contracts;

interface VirtualAccountProviderInterface
{
    public function createVirtualAccount(array $data): array;

    public function getAccountDetails(string $accountReference): array;

    public function deactivateAccount(string $accountReference): bool;

    public function sendMoney(array $data): array;

    public function createRecipient(array $data): array;

    public function getBanks(): array;

    public function getRexBanks(): array;

}
