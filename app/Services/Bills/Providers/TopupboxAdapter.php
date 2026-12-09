<?php

namespace App\Services\Bills\Providers;

use App\Services\Bills\BillsProviderInterface;

class TopupboxAdapter implements BillsProviderInterface
{
    private function request(string $endpoint, array $payload = [], string $method = 'POST', ?string $base_url = null, bool $sendJsonBody = true): array
    {
        $api_key = config('services.topupbox.api_key');
        $base_url = $base_url ?? config('services.topupbox.base_url');
        $url = $base_url . $endpoint;

        $headers = [
            'Content-Type: application/json',
            'Authorization: ' . $api_key,
        ];

        $curl = curl_init();

        $options = array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
        );

        if ($sendJsonBody && strtoupper($method) !== 'GET') {
            $options[CURLOPT_POSTFIELDS] = json_encode($payload);
        }

        curl_setopt_array($curl, $options);

        $response = curl_exec($curl);
        $errno = curl_errno($curl);
        $error = curl_error($curl);
        $statusCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);

        \Log::info("Topupbox API Request", [
            'url' => $url,
            'method' => $method,
            'payload' => $payload,
            'http_status' => $statusCode,
            'curl_errno' => $errno,
            'curl_error' => $error,
            'response' => $response,
        ]);

        curl_close($curl);

        if ($response === false) {
            return [
                'status' => 'error',
                'message' => 'Topupbox request failed: ' . $error,
            ];
        }

        return json_decode($response, true) ?? [
            'status' => 'error',
            'message' => 'Invalid Topupbox response',
            'raw' => $response,
        ];
    }

    private function get_curl_call($endpoint, $base_url=null)
    {
        return $this->request($endpoint, [], 'GET', $base_url, false);
    }

    private function post_curl_call($endpoint, $payload = [], $method = 'POST', $base_url=null)
    {
        return $this->request($endpoint, $payload, $method, $base_url, true);
    }

    private function normalizeNetwork(string $network): string
    {
        $network = strtolower(trim($network));

        return match ($network) {
            '9mobile', 'etisalat' => '9mobile',
            'mtn' => 'mtn',
            'airtel' => 'airtel',
            'glo' => 'glo',
            default => $network,
        };
    }

    private function normalizeRechargeType(string $rechargeType): string
    {
        $rechargeType = strtolower(trim($rechargeType));

        return match ($rechargeType) {
            'airtime', 'data' => $rechargeType,
            default => 'airtime',
        };
    }

    private function buildRechargeEndpoint(string $network, string $rechargeType): string
    {
        $network = $this->normalizeNetwork($network);
        $rechargeType = $this->normalizeRechargeType($rechargeType);

        return "/services/api/v2/w1/recharge/{$network}/{$rechargeType}";
    }


    
    public function get_data_plans(string $network): array
    {
        $network = $this->normalizeNetwork($network);
        $endpoint = "/services/api/v2/w1/data-price-point/{$network}";
        return $this->get_curl_call($endpoint);
    }


    public function requery(array $payload): array
    {
       
        $endpoint = "/services/api/v2/w1/query/{$payload['customer_reference']}";
        // dd($endpoint);
        return $this->get_curl_call($endpoint);

    }

    public function buy_airtime(array $payload): array
    {
        $network = $this->normalizeNetwork((string) ($payload['network'] ?? ''));
        $requestBody = [
            'amount' => (string) ($payload['amount'] ?? ''),
            'beneficiary' => (string) ($payload['phone'] ?? $payload['beneficiary'] ?? ''),
            'customer_reference' => (string) ($payload['customer_reference'] ?? ('rex' . time())),
        ];

        // Example mock response, replace with real Topupbox API call
        $endpoint = $this->buildRechargeEndpoint($network, (string) ($payload['rechargeType'] ?? 'airtime'));

        //mock it for test
        if (config('app.env') === 'local') {
            return [
                "status" => "2000",
                "response" => "Success",
                "message" => "Success",
                "amount" => "100",
                "discountAmount" => "100.00",
                "balance" => "9600.00",
                "statusCode" => null,
                "customer_reference" => "rex001",
                "referenceNumber" => "2025092715530937910267937",
                "correlationId" => "c18a08ee-a140-497e-86ed-80d6476549c2",
                "messageFromNetwork" => "Success",
                "confirmationCode" => "2025092715530937910267937"
            ];
        }

        return $this->post_curl_call($endpoint, $requestBody);

    }

    public function data(array $payload): array
    {
        $network = $this->normalizeNetwork((string) ($payload['network'] ?? ''));
        $requestBody = [
            'amount' => (string) ($payload['amount'] ?? ''),
            'beneficiary' => (string) ($payload['phone'] ?? $payload['beneficiary'] ?? ''),
            'customer_reference' => (string) ($payload['customer_reference'] ?? ('rex' . time())),
            'tariffTypeId' => (string) ($payload['tariffTypeId'] ?? $payload['tariff_type_id'] ?? $payload['tarrifTypeId'] ?? $payload['data_plan'] ?? ''),
        ];

        // Example mock response, replace with real Topupbox API call
        $endpoint = $this->buildRechargeEndpoint($network, (string) ($payload['rechargeType'] ?? 'data'));

        //mock it for test
        if (config('app.env') === 'local') {
            return [
                "status" => "2000",
                "response" => "Success",
                "message" => "Success",
                "amount" => "100",
                "discountAmount" => "100.00",
                "balance" => "9600.00",
                "statusCode" => null,
                "customer_reference" => "rex001",
                "referenceNumber" => "2025092715530937910267937",
                "correlationId" => "c18a08ee-a140-497e-86ed-80d6476549c2",
                "messageFromNetwork" => "Success",
                "confirmationCode" => "2025092715530937910267937"
            ];
        }

        return $this->post_curl_call($endpoint, $requestBody);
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
        $base_url = "https://sandbox.vasapi.topupbox.com";
        $endpoint = "/services/bills/all-billers";
        return $this->get_curl_call($endpoint, $base_url);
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

  
    public function cable(array $payload): array
    {
        // Shago cable API call here
    }


    public function buy_electricity(array $payload): array
    {
        // === MOCK MODE ===
        // You can remove this section later when the real API is back online.
        if (config('app.env') !== 'production') {
            return [
                'status' => 'success',
                'message' => 'Electricity purchase successful (mocked response)',
                'data' => [
                    'transaction_reference' => 'TXN-' . uniqid(),
                    'meter_number' => $payload['meter_number'] ?? '12345678901',
                    'disco' => $payload['disco'] ?? 'IKEJA-ELECTRIC',
                    'amount' => $payload['amount'] ?? 5000,
                    'token' => str_pad(strval(mt_rand(0, 9999999999999999)), 16, '0', STR_PAD_LEFT),
                    'units' => round(($payload['amount'] ?? 5000) / 80, 2), // mock calculation
                    'customer_name' => $payload['customer_name'] ?? 'John Doe',
                    'customer_address' => '123 Example Street, Lagos',
                    'payment_method' => 'wallet',
                    'response_time' => now()->toDateTimeString(),
                ],
            ];
        }

        // === REAL API CALL ===
        $base_url = "https://sandbox.vasapi.topupbox.com";
        $endpoint = "/services/bills/electricity-request";

        try {
            return $this->post_curl_call($endpoint, $payload, 'POST', $base_url);
        } catch (\Exception $e) {
            // fallback if endpoint fails
            return [
                'status' => 'error',
                'message' => 'Failed to connect to electricity API: ' . $e->getMessage(),
            ];
        }
    }

    public function name_lookup(array $payload): array
    {

        $base_url = "https://sandbox.vasapi.topupbox.com";
        $endpoint = "/services/bills/verify-name-elec"; // Adjust endpoint as needed
        return $this->post_curl_call($endpoint, $payload, 'POST', $base_url);

    }

    public function balance(): array
    {
        return ['status' => 'unsupported', 'message' => 'Topupbox does not expose a balance endpoint'];
    }

    public function customer_transactions(array $payload): array
    {
        return ['status' => 'unsupported', 'message' => 'Topupbox does not expose a customer transactions endpoint', 'data' => []];
    }
}
