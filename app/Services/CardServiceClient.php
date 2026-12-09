<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * REST client for cardservice's existing client-facing API — the same one Baascore already
 * calls in production via its CardServiceHelper (POST tpaCard/get-token for a bearer token,
 * then Authorization: Bearer + x-source-code on every subsequent call). rexmobileapp does not
 * own or duplicate cardservice's data/crypto — it just calls the same API Baascore already does.
 */
class CardServiceClient
{
    private const TOKEN_CACHE_KEY   = 'cardservice:bearer_token';
    private const TOKEN_TTL_SECONDS = 2700; // refetched well before typical token expiry

    public function __construct(private ApiLoggerService $logger) {}

    /**
     * @return array cardservice's decoded JSON response, plus a private __http_status key.
     */
    public function call(string $path, array $payload = [], string $method = 'POST'): array
    {
        if ($this->isMocked()) {
            return $this->mock($path, $payload, $method);
        }

        $result = $this->send($path, $payload, $method, $this->token());

        if (($result['__http_status'] ?? null) === 401) {
            Cache::forget(self::TOKEN_CACHE_KEY);
            $result = $this->send($path, $payload, $method, $this->token());
        }

        return $result;
    }

    private function isMocked(): bool
    {
        return (bool) config('services.cardservice.mock', false);
    }

    /**
     * Canned success responses so staging/QA can exercise the full card-issuance flow
     * without depending on cardservice's dev sandbox being reachable and correctly seeded.
     * Enabled via CARDSERVICE_MOCK=true.
     */
    private function mock(string $path, array $payload, string $method): array
    {
        $path = ltrim($path, '/');

        $data = match (true) {
            $path === 'providus/card/supply'          => $this->mockSupply($payload),
            str_starts_with($path, 'providus/card/supply/') => ['responseCode' => '00', 'responseMessage' => 'Mocked status check', 'status' => 'COMPLETED'],
            $path === 'providus/card/link'             => ['responseCode' => '00', 'responseMessage' => 'Mocked card link successful', 'cardTokenRef' => 'MOCK-TOKEN-' . strtoupper(Str::random(12))],
            $path === 'providus/card/pin'              => ['responseCode' => '00', 'responseMessage' => 'Mocked pin set'],
            default                                     => ['responseCode' => '00', 'responseMessage' => 'Mocked response'],
        };

        $url = $this->baseUrl() . '/' . $path;
        $this->logger->log($url, $payload, $data, $method, 200);

        Log::info('CardServiceClient: returning mocked response', ['path' => $path]);

        $data['__http_status'] = 200;

        return $data;
    }

    private function mockSupply(array $payload): array
    {
        $quantity = max(1, (int) ($payload['quantity'] ?? 1));
        $cards    = [];

        for ($i = 1; $i <= $quantity; $i++) {
            $suffix   = str_pad((string) $i, 4, '0', STR_PAD_LEFT);
            $cards[] = [
                'cardId'     => 'MOCK-CARD-' . $suffix . '-' . strtoupper(Str::random(8)),
                'maskedPan'  => '5399********' . $suffix,
                'pan'        => '5399' . str_pad($suffix, 12, '0', STR_PAD_LEFT),
                'expiryDate' => now()->addYears(4)->format('Y-m-d'),
            ];
        }

        return [
            'responseCode'    => '00',
            'responseMessage' => 'Mocked supply fetch successful',
            'batchRef'        => 'MOCK-SUPPLY-' . strtoupper(Str::random(8)),
            'cards'           => $cards,
        ];
    }

    private function send(string $path, array $payload, string $method, string $token): array
    {
        $url = $this->baseUrl() . '/' . ltrim($path, '/');

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $token,
            'x-source-code' => config('services.cardservice.source_code'),
            'Content-Type'  => 'application/json',
        ])
            ->timeout((int) config('services.cardservice.timeout', 30))
            ->{strtolower($method)}($url, $payload);

        $data = $response->json() ?? [];

        $this->logger->log($url, $payload, $data, $method, $response->status());

        if (! $response->successful()) {
            Log::warning('CardServiceClient: non-2xx response from cardservice', [
                'url'         => $url,
                'method'      => $method,
                'http_status' => $response->status(),
                'payload'     => $payload,
                'response'    => $data,
            ]);
        }

        if (! is_array($data)) {
            $data = [];
        }
        $data['__http_status'] = $response->status();

        return $data;
    }

    private function token(): string
    {
        if ($this->isMocked()) {
            return 'mock-token';
        }

        return Cache::remember(self::TOKEN_CACHE_KEY, self::TOKEN_TTL_SECONDS, function () {
            $url = $this->baseUrl() . '/providus/oauth/token';

            $response = Http::withHeaders([
                'Content-Type'    => 'application/x-www-form-urlencoded',
                'x-source-code'   => config('services.cardservice.source_code'),
                'x-client-id'     => config('services.cardservice.client_id'),
                'x-client-secret' => config('services.cardservice.client_secret'),
            ])
                ->timeout((int) config('services.cardservice.timeout', 30))
                ->asForm()
                ->post($url, [
                    'client_id'     => config('services.cardservice.client_id'),
                    'client_secret' => config('services.cardservice.client_secret'),
                    'x-source-code' => config('services.cardservice.source_code'),
                ]);

            $body = $response->json() ?? [];

            if (! $response->successful() || empty($body['access_token'])) {
                Log::error('CardServiceClient: token fetch failed', [
                    'status' => $response->status(),
                    'body'   => $body,
                ]);
                throw new \RuntimeException('Unable to authenticate with card service.');
            }

            return $body['access_token'];
        });
    }

    private function baseUrl(): string
    {
        return rtrim(config('services.cardservice.base_url', ''), '/');
    }
}
