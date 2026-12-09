<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MyBankStatementService
{
    private string $baseUrl;
    private string $clientId;
    private string $clientSecret;
    private int $destinationId;
    private string $username;
    private int $timeout;

    public function __construct()
    {
        $config = config('services.mybankstatement', []);
        $this->baseUrl = rtrim((string) ($config['base_url'] ?? 'https://mybankstatement.net/TP/api'), '/');
        $this->clientId = (string) ($config['client_id'] ?? '');
        $this->clientSecret = (string) ($config['client_secret'] ?? '');
        $this->destinationId = (int) ($config['destination_id'] ?? 0);
        $this->username = (string) ($config['username'] ?? '');
        $this->timeout = (int) ($config['timeout'] ?? 60);
    }

    public function requestStatement(
        string $accountNo,
        int $bankId,
        string $startDate,
        string $endDate,
        string $phone,
        string $applicantName,
        string $applicationNo = ''
    ): array {
        // API expects dd/MM/yyyy; form sends dd-MMM-yyyy (e.g. 01-Jan-2026 → 01/01/2026)
        $startDate = \Carbon\Carbon::createFromFormat('d-M-Y', $startDate)->format('d/m/Y');
        $endDate   = \Carbon\Carbon::createFromFormat('d-M-Y', $endDate)->format('d/m/Y');

        return $this->sendRequest('/RequestStatement', [
            'accountNo' => $accountNo,
            'bankId' => $bankId,
            'destinationId' => $this->destinationId,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'role' => 'Applicant',
            'username' => $this->username,
            'country' => 'NG',
            'phone' => $phone,
            'applicants' => [
                [
                    'name' => $applicantName,
                    'applicationNo' => $applicationNo,
                ],
            ],
        ]);
    }

    public function confirmStatement(string $ticketNo, string $password): array
    {
        return $this->sendRequest('/ConfirmStatement', [
            'ticketNo' => $ticketNo,
            'password' => $password,
        ]);
    }

    public function reconfirmStatement(int $requestId): array
    {
        return $this->sendRequest('/ReconfirmStatement', [
            'requestId' => $requestId,
        ]);
    }

    public function getFeedbackByRequestID(int $requestId): array
    {
        return $this->sendRequest('/GetFeedbackByRequestID', [
            'requestId' => $requestId,
        ]);
    }

    public function getFeedback(string $id): array
    {
        return $this->sendRequest('/GetFeedback', [
            'ID' => $id,
        ]);
    }

    public function getFeedbackByTicketNo(string $ticketNo): array
    {
        return $this->sendRequest('/GetFeedbackByTicketNo', [
            'ticketNo' => $ticketNo,
        ]);
    }

    public function getActiveBanks(): array
    {
        return $this->sendRequest('/SelectActiveRequestBanks');
    }

    public function getPDFStatement(string $ticketNo): array
    {
        return $this->sendRequest('/GetPDFStatement', [
            'ticketNo' => $ticketNo,
        ]);
    }

    public function getCSVStatement(string $ticketNo): array
    {
        return $this->sendRequest('/GetCSVStatement', [
            'ticketNo' => $ticketNo,
        ]);
    }

    public function getJSONStatement(string $ticketNo): array
    {
        return $this->sendRequest('/GetJSONStatement', [
            'ticketNo' => $ticketNo,
        ]);
    }

    public function getStatementJSONObject(string $ticketNo, string $password): array
    {
        return $this->sendRequest('/GetStatementJSONObject', [
            'ticketNo' => $ticketNo,
            'password' => $password,
        ]);
    }


    private function sendRequest(string $endpoint, array $data = []): array
    {
        $url = $this->baseUrl . $endpoint;

        try {
            Log::info('MyBankStatement API request', [
                'endpoint' => $endpoint,
                'payload' => $data,
            ]);

            $response = Http::timeout($this->timeout)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'Client-ID' => $this->clientId,
                    'Client-Secret' => $this->clientSecret,
                ])
                ->post($url, $data);

            $body = $response->json();

            Log::info('MyBankStatement API response', [
                'endpoint' => $endpoint,
                'status_code' => $response->status(),
                'api_status' => $body['status'] ?? null,
                'api_message' => $body['message'] ?? null,
                'api_body' => $body,
            ]);

            if ($response->successful() && isset($body['status']) && $body['status'] === '00') {
                return [
                    'ok' => true,
                    'data' => $body,
                ];
            }

            $errorDetail = $body['result'] ?? null;
            if (is_array($errorDetail)) {
                $errorDetail = implode('; ', $errorDetail);
            }

            return [
                'ok' => false,
                'message' => $errorDetail ?: ($body['message'] ?? 'API returned status ' . $response->status()),
                'data' => $body,
            ];
        } catch (\Exception $e) {
            Log::error('MyBankStatement API exception', [
                'endpoint' => $endpoint,
                'message' => $e->getMessage(),
            ]);

            return [
                'ok' => false,
                'message' => 'MyBankStatement API request failed: ' . $e->getMessage(),
                'data' => null,
            ];
        }
    }
}
