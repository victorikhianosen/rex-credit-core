<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NgxOfferService
{
    private string $baseUrl;
    private string $gatewayUrl;
    private string $apiKey;

    public function __construct()
    {
        $this->baseUrl    = rtrim(config('ngx.base_url', 'https://api.ngxgroup.com/exchange/v1'), '/');
        $this->gatewayUrl = rtrim(config('ngx.gateway_url', 'https://api.ngxgroup.com'), '/');
        $this->apiKey     = config('ngx.api_key', '');
    }

    private function client()
    {
        return Http::withHeaders([
            'x-api-key'    => $this->apiKey,
            'Accept'       => 'application/json',
            'Content-Type' => 'application/json',
        ])->baseUrl($this->baseUrl)->timeout(30);
    }

    private function gatewayClient()
    {
        return Http::withHeaders([
            'x-api-key'    => $this->apiKey,
            'Accept'       => 'application/json',
            'Content-Type' => 'application/json',
        ])->baseUrl($this->gatewayUrl)->timeout(30);
    }

    private function handleError(Response $response, string $context): array
    {
        $body    = $response->json() ?? [];
        $message = $body['message'] ?? "NGX {$context} error {$response->status()}";
        $level   = $response->clientError() ? 'error' : 'warning';
        Log::{$level}("NGX {$context} non-2xx", ['http_status' => $response->status(), 'body' => $response->body()]);
        return ['status' => 'error', 'message' => $message, 'http_status' => $response->status()];
    }

    public function getOffers(?string $type = null): array
    {
        try {
            $params   = $type ? ['type' => $type] : [];
            $response = $this->client()->get('/offers', $params);

            Log::info('NGX getOffers', ['http_status' => $response->status(), 'type' => $type, 'body' => $response->body()]);

            if (!$response->successful()) {
                return $this->handleError($response, 'getOffers');
            }

            return $response->json() ?? [];
        } catch (\Throwable $e) {
            Log::error('NGX getOffers error: ' . $e->getMessage());
            return ['status' => 'error', 'message' => 'Unable to fetch offers.'];
        }
    }

    public function getBrokers(array $params = []): array
    {
        try {
            $query = array_filter([
                'page'       => $params['page']       ?? null,
                'size'       => $params['size']       ?? null,
                'brokerId'   => $params['brokerId']   ?? null,
                'brokerName' => $params['brokerName'] ?? null,
            ], fn($v) => $v !== null);

            $response = $this->client()->get('/brokers', $query);

            Log::info('NGX getBrokers', ['http_status' => $response->status(), 'params' => $query]);

            if (!$response->successful()) {
                return $this->handleError($response, 'getBrokers');
            }

            return $response->json() ?? [];
        } catch (\Throwable $e) {
            Log::error('NGX getBrokers error: ' . $e->getMessage());
            return ['status' => 'error', 'message' => 'Unable to fetch brokers.'];
        }
    }

    public function brokerageLookup(string $id, string $type = 'CHN'): array
    {

        if (!app()->environment('production') && $id === '123') {
            \Log::info('NGX brokerageLookup — returning mock (local env only)', ['id' => $id, 'type' => $type]);
            return ['status' => 'success', 'data' => ['id' => $id, 'type' => $type, 'name' => 'Test Brokerage']];
        }

        try {
            $response = $this->client()->get('/cscs', ['id' => $id, 'type' => $type]);

            Log::info('NGX brokerageLookup', ['http_status' => $response->status(), 'id' => $id, 'type' => $type]);

            if (!$response->successful()) {
                return $this->handleError($response, 'brokerageLookup');
            }

            return $response->json() ?? [];
        } catch (\Throwable $e) {
            Log::error('NGX brokerageLookup error: ' . $e->getMessage());
            return ['status' => 'error', 'message' => 'Unable to validate CHN/CSCS account.'];
        }
    }

    public function getRightsEligibility(string $chn, string $offerId): array
    {
        try {
            $response = $this->client()->get('/rights-eligibility', [
                'chn'      => $chn,
                'offer_id' => $offerId,
            ]);

            Log::info('NGX getRightsEligibility', ['http_status' => $response->status(), 'offer_id' => $offerId]);

            if (!$response->successful()) {
                return $this->handleError($response, 'getRightsEligibility');
            }

            return $response->json() ?? [];
        } catch (\Throwable $e) {
            Log::error('NGX getRightsEligibility error: ' . $e->getMessage());
            return ['status' => 'error', 'message' => 'Unable to check rights eligibility.'];
        }
    }

    public function subscribe(array $payload): array
    {
        $offerId  = $payload['subscribe']['offerId']              ?? null;
        $brokerId = $payload['brokerageInformation']['brokerId']  ?? null;

        $offerName  = $offerId  ? $this->lookupOfferName($offerId)   : null;
        $brokerName = $brokerId ? $this->lookupBrokerName($brokerId) : null;

        $ngxPayload = $payload;
        unset($ngxPayload['offerName'], $ngxPayload['brokerName']);

        $investor = $payload['investor'] ?? [];
        Log::info('NGX subscribe request', [
            'offer_id'            => $payload['subscribe']['offerId'] ?? null,
            'units'               => $payload['subscribe']['numberOfShares'] ?? null,
            'broker_id'           => $payload['brokerageInformation']['brokerId'] ?? null,
            'chn'                 => $payload['brokerageInformation']['chn'] ?? null,
            'is_existing'         => $payload['brokerageInformation']['isExisting'] ?? null,
            'payment_method'      => $payload['paymentMethod'] ?? null,
            'reference'           => $payload['reference'] ?? null,
            'bank_code'           => $investor['bankCode'] ?? null,
            'bank_account_number' => $investor['bankAccountNumber'] ?? null,
            'first_name'          => $investor['firstName'] ?? null,
            'last_name'           => $investor['lastName'] ?? null,
            'gender'              => $investor['gender'] ?? null,
            'dob'                 => $investor['dateOfBirth'] ?? null,
            'state'               => $investor['state'] ?? null,
            'lga'                 => $investor['lga'] ?? null,
            'address'             => $investor['address'] ?? null,
            'phone'               => $investor['phoneNumber'] ?? null,
            'email'               => $investor['email'] ?? null,
            'maiden_name'         => $investor['maidenName'] ?? null,
            'nok_name'            => $investor['nextOfKinName'] ?? null,
            'nok_phone'           => $investor['nextOfKinPhone'] ?? null,
        ]);

        try {
            $response = $this->client()->post('/subscriptions', $ngxPayload);

            Log::info('NGX subscribe response', [
                'http_status' => $response->status(),
                'response'    => $response->body(),
            ]);

            if (!$response->successful()) {
                $body    = $response->json() ?? [];
                $message = $body['message'] ?? "NGX subscription error {$response->status()}";

                Log::warning('NGX subscribe non-2xx', [
                    'http_status' => $response->status(),
                    'body'        => $response->body(),
                    'reference'   => $payload['reference'] ?? null,
                ]);

                if (app()->environment('local')) {
                    Log::info('NGX subscribe — returning mock (local env only)', ['reference' => $payload['reference'] ?? null]);
                    return $this->buildMockSubscriptionResponse($payload, $offerName, $brokerName);
                }

                return ['status' => 'error', 'message' => $message];
            }

            return $response->json() ?? [];
        } catch (\Throwable $e) {
            Log::error('NGX subscribe exception: ' . $e->getMessage(), [
                'reference' => $payload['reference'] ?? null,
            ]);

            if (app()->environment('local')) {
                Log::info('NGX subscribe — returning mock (local env only)', ['reference' => $payload['reference'] ?? null]);
                return $this->buildMockSubscriptionResponse($payload, $offerName, $brokerName);
            }

            return ['status' => 'error', 'message' => 'Unable to complete subscription. Please try again.'];
        }
    }

    public function lookupOfferName(string $offerId): ?string
    {
        $response = $this->getOffers();
        $data     = $response['data'] ?? $response;
        $offers   = isset($data[0]) ? $data : ($data['offers'] ?? []);

        Log::info('NGX lookupOfferName', ['offer_id' => $offerId, 'offers_count' => \count($offers)]);

        foreach ($offers as $offer) {
            if (($offer['id'] ?? $offer['offerId'] ?? null) === $offerId) {
                return $offer['offerName'] ?? $offer['name'] ?? null;
            }
        }
        return null;
    }

    public function lookupBrokerName(string $brokerId): ?string
    {
        $response = $this->getBrokers(['brokerId' => $brokerId]);
        $data     = $response['data'] ?? $response;
        $brokers  = isset($data[0]) ? $data : ($data['brokers'] ?? []);
        $broker   = $brokers[0] ?? null;

        Log::info('NGX lookupBrokerName', ['broker_id' => $brokerId, 'broker' => $broker]);

        return \is_array($broker) ? ($broker['brokerName'] ?? $broker['name'] ?? null) : null;
    }

    private function buildMockSubscriptionResponse(array $payload, ?string $offerName = null, ?string $brokerName = null): array
    {
        $investor  = $payload['investor'] ?? [];
        $subscribe = $payload['subscribe'] ?? [];
        $brokerage = $payload['brokerageInformation'] ?? [];

        Log::info(
            'subscribe',
            ['payload' => $payload]
        );

        return [
            'status' => true,
            'mock'   => true,
            'data'   => [
                'investor' => [
                    'id'          => (string) \Illuminate\Support\Str::uuid(),
                    'firstName'   => $investor['firstName'] ?? '',
                    'lastName'    => $investor['lastName'] ?? '',
                    'middleName'  => '',
                    'email'       => $investor['email'] ?? '',
                    'phoneNumber' => $investor['phoneNumber'] ?? '',
                    'status'      => 'ACTIVE',
                    'verified'    => false,
                    'type'        => 'INDIVIDUAL',
                ],
                'subscription' => [
                    'id'                   => (string) \Illuminate\Support\Str::uuid(),
                    'amount'               => ($subscribe['numberOfShares'] ?? 0) * 10,
                    'chn'                  => $brokerage['chn'] ?? null,
                    'cscs'                 => null,
                    'offerId'              => $subscribe['offerId'] ?? null,
                    'transactionReference' => $payload['reference'] ?? (string) \Illuminate\Support\Str::uuid(),
                    'subscriptionType'     => 'SUBSCRIPTION',
                    'brokerId'             => $brokerage['brokerId'] ?? null,
                    'offerName'            => $offerName,
                    'brokerName'           => $brokerName,
                    'numberOfShares'       => $subscribe['numberOfShares'] ?? 0,
                    'unitSharePrice'       => 10,
                ],
            ],
        ];
    }

    public function getSubscriptions(string $investorId, array $params = []): array
    {
        try {
            $query = array_filter([
                'investorId'           => $investorId,
                'page'                 => $params['page']                 ?? null,
                'size'                 => $params['size']                 ?? null,
                'offerId'              => $params['offerId']              ?? null,
                'subscriptionType'     => $params['subscriptionType']     ?? null,
                'transactionReference' => $params['transactionReference'] ?? null,
                'subscriptionId'       => $params['subscriptionId']       ?? null,
            ], fn($v) => $v !== null);

            $response = $this->client()->get('/subscriptions', $query);

            Log::info('NGX getSubscriptions', ['http_status' => $response->status(), 'investorId' => $investorId]);

            if (!$response->successful()) {
                return $this->handleError($response, 'getSubscriptions');
            }

            return $response->json() ?? [];
        } catch (\Throwable $e) {
            Log::error('NGX getSubscriptions error: ' . $e->getMessage());
            return ['status' => 'error', 'message' => 'Unable to fetch subscriptions.'];
        }
    }

    public function getSubscription(string $investorId, string $subscriptionId): array
    {
        $result = $this->getSubscriptions($investorId, ['subscriptionId' => $subscriptionId, 'size' => 1]);

        $subscription = data_get($result, 'data.subscriptions.0');

        if (!$subscription) {
            return ['status' => 'error', 'message' => 'Subscription not found.'];
        }

        return ['status' => 'success', 'data' => ['subscription' => $subscription]];
    }

    public function getCscsBanks(): array
    {
        try {
            $response = $this->gatewayClient()->get('/gateway/cscs/banks');

            Log::info('NGX getCscsBanks', ['http_status' => $response->status()]);

            if (!$response->successful()) {
                return $this->handleError($response, 'getCscsBanks');
            }

            return $response->json() ?? [];
        } catch (\Throwable $e) {
            Log::error('NGX getCscsBanks error: ' . $e->getMessage());
            return ['status' => 'error', 'message' => 'Unable to fetch CSCS supported banks.'];
        }
    }

    public function getTransactions(?string $transactionReference = null): array
    {
        try {
            $query    = array_filter(['transactionReference' => $transactionReference], fn($v) => $v !== null);
            $response = $this->client()->get('/transactions', $query);

            Log::info('NGX getTransactions', [
                'http_status'          => $response->status(),
                'transactionReference' => $transactionReference,
            ]);

            if (!$response->successful()) {
                return $this->handleError($response, 'getTransactions');
            }

            return $response->json() ?? [];
        } catch (\Throwable $e) {
            Log::error('NGX getTransactions error: ' . $e->getMessage());
            return ['status' => 'error', 'message' => 'Unable to fetch transactions.'];
        }
    }
}
