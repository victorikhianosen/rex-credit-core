<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CreditRegistryService
{
    private string $baseUrl;
    private string $email;
    private string $subscriberId;
    private string $password;
    private int $timeout;

    public function __construct()
    {
        $config = config('services.credit_registry', []);
        $this->baseUrl = rtrim((string) ($config['base_url'] ?? ''), '/');
        $this->email = (string) ($config['email'] ?? '');
        $this->subscriberId = (string) ($config['subscriber_id'] ?? '');
        $this->password = (string) ($config['password'] ?? '');
        $this->timeout = (int) ($config['timeout'] ?? 30);
    }

    public function login(): array
    {
        return $this->sendRequest('/api/Login', [
            'EmailAddress' => $this->email,
            'SubscriberID' => $this->subscriberId,
            'Password' => $this->password,
        ]);
    }

    public function findSummary(string $sessionCode, string $bvn): array
    {
        return $this->sendRequest('/api/FindSummary', [
            'argRequest' => [
                'SessionCode' => $sessionCode,
                'SearchFieldList' => [
                    ['Key' => 'BVN', 'Value' => $bvn],
                ],
            ],
        ]);
    }

    public function getReport204(string $sessionCode, string $customerRegistryId, string $enquiryReason = 'KYCCheck', int $historyLengthInMonths = 36): array
    {
        return $this->sendRequest('/api/GetReport204', [
            'argRequest' => [
                'SessionCode' => $sessionCode,
                'CustomerRegistryIDList' => [$customerRegistryId],
                'EnquiryReason' => $enquiryReason,
                'HistoryLengthInMonths' => $historyLengthInMonths,
            ],
        ]);
    }

    private function sendRequest(string $endpoint, array $payload): array
    {
        $url = $this->baseUrl . $endpoint;

        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders(['Content-Type' => 'application/json'])
                ->post($url, $payload);

            Log::info('CreditRegistry API request', [
                'endpoint' => $endpoint,
                'status' => $response->status(),
                'request_payload' => $payload,
                'response_body' => $response->json(),
            ]);

            if ($response->successful()) {
                $data = $response->json();

                if (isset($data['Success']) && $data['Success'] === false) {
                    return [
                        'ok' => false,
                        'message' => implode(', ', $data['Errors'] ?? ['Unknown error from CreditRegistry']),
                        'data' => $data,
                    ];
                }

                return [
                    'ok' => true,
                    'data' => $data,
                ];
            }

            Log::error('CreditRegistry API error', [
                'endpoint' => $endpoint,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return [
                'ok' => false,
                'message' => 'CreditRegistry API returned status ' . $response->status(),
                'data' => null,
            ];
        } catch (\Exception $e) {
            Log::error('CreditRegistry API exception', [
                'endpoint' => $endpoint,
                'message' => $e->getMessage(),
            ]);

            return [
                'ok' => false,
                'message' => 'CreditRegistry request failed: ' . $e->getMessage(),
                'data' => null,
            ];
        }
    }
}
