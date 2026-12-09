<?php

namespace App\Services\Bills\Providers;

use App\Services\Bills\BillsProviderInterface;

class ShagoAdapter implements BillsProviderInterface
{

    public function airtime_plans(): array
    {
        // Shago airtime plans API call here
    }

    public function data_plans(): array
    {
        // Shago data plans API call here
    }

    public function cable_plans(?string $provider = null): array
    {
        // Shago cable plans API call here
    }

    public function electricity_plans(): array
    {
        // Shago electricity plans API call here
    }
    
    public function airtime(array $payload): array
    {
        // Example mock response, replace with real Shago API call
        return [
            'status'   => 'success',
            'provider' => 'shago',
            'message'  => 'Airtime purchase successful',
        ];
    }

    public function data(array $payload): array
    {
        // Shago data API call here
        return [
            'status'   => 'success',
            'provider' => 'shago',
            'message'  => 'Data purchase successful',
        ];
    }

    public function cable(array $payload): array
    {
        // Shago cable API call here
    }

    public function electricity(array $payload): array
    {
        // Shago electricity API call here
    }

    public function balance(): array
    {
        return ['status' => 'unsupported', 'message' => 'Shago does not expose a balance endpoint'];
    }

    public function customer_transactions(array $payload): array
    {
        return ['status' => 'unsupported', 'message' => 'Shago does not expose a customer transactions endpoint', 'data' => []];
    }
}
