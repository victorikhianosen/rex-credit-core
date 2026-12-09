<?php

namespace App\Services\Bills;

interface BillsProviderInterface
{
    public function data_plans(): array;
    public function cable_plans(?string $provider = null): array;
    public function electricity_plans(): array;
    public function requery(array $payload): array;
    public function get_data_plans(string $endpoint): array;
    public function buy_airtime(array $payload): array;
    public function airtime(array $payload): array;
    public function data(array $payload): array;
    public function cable(array $payload): array;
    public function buy_electricity(array $payload): array;
    public function name_lookup(array $payload): array;
    public function customer_transactions(array $payload): array;

    /**
     * Return the provider's wallet/B2B balance.
     * Providers that don't support this should return an 'unsupported' status.
     */
    public function balance(): array;
}
