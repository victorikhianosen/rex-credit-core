<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class PaystackService
{
    protected $baseUrl;
    protected $secretKey;

    public function __construct()
    {
        $this->baseUrl = 'https://api.paystack.co';
        $this->secretKey = config('services.paystack.secret_key');
    }

    /**
     * Create a new Paystack customer.
     */
    public function createCustomer(array $data)
    {
        $response = Http::withToken($this->secretKey)
            ->post($this->baseUrl . '/customer', $data);

        if ($response->successful()) {
            return $response->json()['data'];
        }

        throw new \Exception('Failed to create customer: ' . $response->body());
    }


    public function createDedicatedVirtualAccount(array $data)
    {
        $response = Http::withToken($this->secretKey)
            ->post($this->baseUrl . '/dedicated_account', $data);

        if ($response->successful()) {
            return $response->json()['data'];
        }

        throw new \Exception('Failed to create virtual account: ' . $response->body());
    }

    /**
     * Initialize a payment transaction.
     */
    public function initializeTransaction(array $data)
    {
        $response = Http::withToken($this->secretKey)
            ->post($this->baseUrl . '/transaction/initialize', $data);

        if ($response->successful()) {
            return $response->json()['data'];
        }

        throw new \Exception('Failed to initialize transaction: ' . $response->body());
    }

    /**
     * Verify a transaction using reference
     */
    public function verifyTransaction(string $reference)
    {
        $response = Http::withToken($this->secretKey)
            ->get($this->baseUrl . '/transaction/verify/' . $reference);

        if ($response->successful()) {
            return $response->json()['data'];
        }

        throw new \Exception('Failed to verify transaction: ' . $response->body());
    }

    /**
     * Refund a transaction. Amount is in kobo; omit to refund the full amount.
     */
    public function refundTransaction(string $reference, ?int $amountKobo = null): array
    {
        $payload = ['transaction' => $reference];
        if ($amountKobo !== null) {
            $payload['amount'] = $amountKobo;
        }

        $response = Http::withToken($this->secretKey)
            ->post($this->baseUrl . '/refund', $payload);

        return $response->json() ?? [];
    }
}
