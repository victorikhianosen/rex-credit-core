<?php

namespace App\Services\Bills;

class BillsService
{
    protected BillsProviderInterface $provider;

    public function __construct(?string $provider = null)
    {
        $provider = $provider ?? config('bills.default');
        $this->provider = BillsProviderFactory::make($provider);
    }

    public function get_data_plans(string $network): array
    {
        return $this->provider->get_data_plans($network);
    }

    public function requery(array $payload): array
    {
        return $this->provider->requery($payload);
    }

   
    public function buy_airtime(array $payload): array
    {
        return $this->provider->buy_airtime($payload);
    }

    public function data(array $payload): array
    {
        return $this->provider->data($payload);
    }

    public function cable(array $payload): array
    {
        return $this->provider->cable($payload);
    }

    public function electricity_plans(): array
    {
        return $this->provider->electricity_plans();
    }

    public function cable_plans(?string $provider = null): array
    {
        return $this->provider->cable_plans($provider);
    }

    public function buy_electricity(array $payload): array
    {
        return $this->provider->buy_electricity($payload);
    }

    public function name_lookup(array $payload): array
    {
        return $this->provider->name_lookup($payload);
    }

    public function customer_transactions(array $payload): array
    {
        return $this->provider->customer_transactions($payload);
    }

    public function balance(): array
    {
        return $this->provider->balance();
    }
}
