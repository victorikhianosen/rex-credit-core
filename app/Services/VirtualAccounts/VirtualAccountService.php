<?php

namespace App\Services\VirtualAccounts;

use App\Services\VirtualAccounts\Contracts\VirtualAccountProviderInterface;

class VirtualAccountService
{
    protected VirtualAccountProviderInterface $provider;

    public function __construct(VirtualAccountProviderInterface $provider)
    {
        $this->provider = $provider;
    }

    public function createAccount(array $data): array
    {
        return $this->provider->createVirtualAccount($data);
    }

    public function getDetails(string $reference): array
    {
        return $this->provider->getAccountDetails($reference);
    }

    public function deactivate(string $reference): bool
    {
        return $this->provider->deactivateAccount($reference);
    }

    public function sendMoney(array $data): array
    {
        return $this->provider->sendMoney($data);
    }

    public function createRecipient(array $data): array
    {
        return $this->provider->createRecipient($data);
    }

    public function getBanks(): array
    {
        return $this->provider->getBanks();
    }

    public function getRexBanks(): array
    {
        return $this->provider->getRexBanks();
    }

}
