<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CRCService
{
    private string $baseUrl;
    private string $username;
    private string $password;
    private int $timeout;

    public function __construct()
    {
        $config = config('services.crc', []);
        $this->baseUrl = rtrim((string) ($config['base_url'] ?? ''), '/');
        $this->username = (string) ($config['username'] ?? '');
        $this->password = (string) ($config['password'] ?? '');
        $this->timeout = (int) ($config['timeout'] ?? 30);
    }

    /**
     * Search for a consumer by BVN.
     */
    public function searchByBvn(string $bvn, float $loanAmount = 15000, string $currency = 'NGN'): array
    {
        // $bvn = "12345678901";
        // \Log::info("Initiating CRC search for BVN: $bvn with loan amount: $loanAmount and currency: $currency");
        $requestBody = "{'@REQUEST_ID': '1','REQUEST_PARAMETERS': {'REPORT_PARAMETERS': {'@REPORT_ID': '6417','@SUBJECT_TYPE': '1','@RESPONSE_TYPE': '5'},'INQUIRY_REASON': {'@CODE': '1'},'APPLICATION': {'@PRODUCT': '017','@NUMBER': '232','@AMOUNT': '" . $loanAmount . "','@CURRENCY': '" . $currency . "'}},'SEARCH_PARAMETERS': {'@SEARCH-TYPE': '4','BVN_NO': '" . $bvn . "'}}";

        return $this->sendRequest($requestBody);
    }

    /**
     * Fetch a merged credit report for a consumer.
     */
    public function getMergedReport(string $referenceNo, string $primaryBureauId, array $bureauIds): array
    {
        $bureauIdList = "['" . implode("','", $bureauIds) . "']";

        $requestBody = "{'@REQUEST_ID': '1','REQUEST_PARAMETERS': {'APPLICATION': {'@AMOUNT': '1000','@CURRENCY': 'NGN','@NUMBER': '232','@PRODUCT': '001'},'INQUIRY_REASON': {'@CODE': '1'},'REPORT_PARAMETERS': {'@REPORT_ID': '6417','@RESPONSE_TYPE': '5','@SUBJECT_TYPE': '1'},'REQUEST_REFERENCE': {'@REFERENCE-NO': '" . $referenceNo . "','MERGE_REPORT': {'@PRIMARY-BUREAU-ID': '" . $primaryBureauId . "','BUREAU_ID': " . $bureauIdList . "}}}}";

        return $this->sendRequest($requestBody);
    }

    private function sendRequest(string $requestBody): array
    {
        $endpoint = $this->baseUrl . '/JsonLiveRequest/JsonService.svc/CIRRequest/ProcessRequestJson';

        $payload = [
            'Request' => $requestBody,
            'UserName' => $this->username,
            'Password' => $this->password,
        ];

        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders(['Content-Type' => 'application/json'])
                ->post($endpoint, $payload);

            if ($response->successful()) {


                \Log::info('CRC API request successful', [
                    'endpoint' => $endpoint,
                    'request_body' => $payload,
                    'response_status' => $response->status(),
                    'response_body' => $response->body(),
                ]);
                return [
                    'ok' => true,
                    'data' => $response->json(),
                ];
            }

            Log::error('CRC API error', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return [
                'ok' => false,
                'message' => 'CRC API returned status ' . $response->status(),
                'data' => null,
            ];
        } catch (\Exception $e) {
            Log::error('CRC API exception', [
                'message' => $e->getMessage(),
            ]);

            return [
                'ok' => false,
                'message' => 'CRC API request failed: ' . $e->getMessage(),
                'data' => null,
            ];
        }
    }
}
