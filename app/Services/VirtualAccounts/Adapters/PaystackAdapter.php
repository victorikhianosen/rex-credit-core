<?php

namespace App\Services\VirtualAccounts\Adapters;

use App\Services\VirtualAccounts\Contracts\VirtualAccountProviderInterface;
use Illuminate\Support\Facades\Http;
use App\Services\ApiLoggerService;

class PaystackAdapter implements VirtualAccountProviderInterface
{
    protected $logger;

    public function __construct(ApiLoggerService $logger)
    {
        $this->logger = $logger;
    }


    public function createVirtualAccount(array $data): array
    {
        $missing = [];
        foreach (['email', 'phone'] as $field) {
            if (empty($data[$field])) {
                $missing[] = $field;
            }
        }
        if (empty($data['account_name']) && (empty($data['first_name']) || empty($data['last_name']))) {
            $missing[] = 'account_name or first_name/last_name';
        }
        if (!empty($missing)) {
            return ['error' => 'Missing required fields: ' . implode(', ', $missing)];
        }

        $data['preferred_bank'] = 'titan-paystack';
        $data['country'] = 'NG';

        // Create the customer first
        $customerResponse = Http::withToken(config('services.paystack.secret_key'))
            ->post('https://api.paystack.co/customer', [
                'email' => $data['email'],
                'first_name' => $data['first_name'] ?? 'First',
                'last_name' => $data['last_name'] ?? 'Last',
                'phone' => $data['phone'],
            ]);

        $this->logger->log(
            'https://api.paystack.co/customer',
            [
                'email' => $data['email'],
                'first_name' => $data['first_name'] ?? 'First',
                'last_name' => $data['last_name'] ?? 'Last',
                'phone' => $data['phone'],
            ],
            $customerResponse->json(),
            'POST',
            $customerResponse->status(),
            $data['borrower_id'] ?? null,
            $data['id'] ?? null,
        );
        
        if (!$customerResponse->successful()) {
            return ['error' => 'Failed to create customer', 'details' => $customerResponse->json()];
        }

        // Then create the dedicated virtual account
        $d['customer'] = $customerResponse->json()['data']['id'];
        $d['preferred_bank'] = $data['preferred_bank'];

        $response = Http::withToken(config('services.paystack.secret_key'))
            ->post('https://api.paystack.co/dedicated_account', $d);
            
       
        $this->logger->log(
            'https://api.paystack.co/dedicated_account',
            $d,
            $response->json(),
            'POST',
            $response->status(),
            $data['borrower_id'] ?? null
        );

        if ($response->successful()) {
            $resData = $response->json()['data'];
            return [
                'account_name'     => $resData['account_name'],
                'account_number'   => $resData['account_number'],
                'bank_name'        => $resData['bank']['name'] ?? null,
                'bank_code'        => $resData['bank']['id'] ?? null,
                'account_reference' => $resData['account_reference'] ?? null,
                'status'           => $resData['status'] ?? 'active',
                'customer_id'      => $customerResponse->json()['data']['id'],
            ];
        }

        return ['error' => 'Failed to create dedicated account', 'details' => $response->json()];
    }

    public function getAccountDetails(string $accountReference): array
    {
        $response = Http::withToken(config('services.paystack.secret_key'))
            ->get("https://api.paystack.co/dedicated_account/{$accountReference}");

        return $response->json();
    }

    public function deactivateAccount(string $accountReference): bool
    {
        $response = Http::withToken(config('services.paystack.secret_key'))
            ->delete("https://api.paystack.co/dedicated_account/{$accountReference}");

        return $response->successful();
    }

    public function sendMoney(array $data): array
    {
        /// using paystack transfer api

        $transferPayload = [
            'source'    => 'balance',
            'amount'    => $data['amount'] * 100,
            'recipient' => $data['recipient_code'],
            'reason'    => $data['reason'] ?? 'Transfer',
        ];
        if (! empty($data['reference'])) {
            $transferPayload['reference'] = $data['reference'];
        }

        $response = Http::withToken(config('services.paystack.secret_key'))
            ->post('https://api.paystack.co/transfer', $transferPayload);

        $this->logger->log(
            'https://api.paystack.co/transfer',
            [
                'source' => 'balance',
                'amount' => $data['amount'],
                'recipient' => $data['recipient_code'],
                'reason' => $data['reason'] ?? 'Transfer',
            ],
            $response->json(),
            'POST',
            $response->status(),
            $data['borrower_id'] ?? null
        );

        return $response->json();
    }

    public function createRecipient(array $data): array
    {
        $response = Http::withToken(config('services.paystack.secret_key'))
            ->post('https://api.paystack.co/transferrecipient', [
                'type' => 'nuban',
                'name' => $data['name'],
                'account_number' => $data['account_number'],
                'bank_code' => $data['bank_code'],
                'currency' => 'NGN',
            ]); 

         
        $this->logger->log(
            'https://api.paystack.co/transferrecipient',
            [
                'type' => 'nuban',          
                'name' => $data['name'],
                'account_number' => $data['account_number'],
                'bank_code' => $data['bank_code'],
                'currency' => 'NGN',
            ],
            $response->json(),
            'POST',
            $response->status(),
            $data['borrower_id'] ?? null
        );  

          
            
        return $response->json();
            
    }

    public function getBanks(): array
    {
        $response = Http::withToken(config('services.paystack.secret_key'))
            ->get('https://api.paystack.co/bank');      

        return $response->json();

    }

    public function getRexBanks(): array
    {
        return $this->getBanks();
    }
        
}
