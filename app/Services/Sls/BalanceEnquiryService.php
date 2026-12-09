<?php

namespace App\Services\Sls;

use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Reads live account balances from the SLS ESB balance-enquiry endpoint.
 *
 * Each call takes ~10–15s, so accounts are fetched through Http::pool() in
 * waves of `services.sls_esb.concurrency` (the ESB allows 10 in flight).
 * Laravel 10 ignores ->retry() on pooled (async) requests, so retryable
 * failures (connection errors, timeouts, 5xx) get exactly one follow-up wave
 * here instead.
 *
 * Callers must not hold a DB transaction open around fetchMany().
 *
 * Every result is one of:
 *   ['status' => 'ok',       'available_kobo' => int, 'current_kobo' => int]
 *   ['status' => 'mismatch', 'available_kobo' => int, 'current_kobo' => int]
 *   ['status' => 'error',    'error' => string]
 * available and current are 'ok' when they differ by less than one kobo (SLS reports
 * extra decimals on one side: 1337585.605226 vs 1337585.61, 387.255 vs 387.25). Callers
 * must open the account with current_kobo (a real 2dp ledger figure), not available_kobo.
 */
class BalanceEnquiryService
{
    private const PATH = '/accounting-service/v1/balance-enquiry';

    /**
     * @param  string[]  $accountNumbers
     * @return array<string, array>  keyed by account number
     */
    public function fetchMany(array $accountNumbers): array
    {
        $accountNumbers = array_values(array_unique(array_map('strval', $accountNumbers)));
        if (empty($accountNumbers)) {
            return [];
        }

        $token = config('services.sls_esb.token');
        if (empty($token)) {
            return array_fill_keys($accountNumbers, ['status' => 'error', 'error' => 'SLS_ESB_TOKEN is not configured']);
        }

        $concurrency = max(1, (int) config('services.sls_esb.concurrency', 10));
        $results = [];

        foreach (array_chunk($accountNumbers, $concurrency) as $wave) {
            $results += $this->runWave($wave);
        }

        $retry = array_keys(array_filter($results, fn ($r) => !empty($r['retryable'])));
        foreach (array_chunk($retry, $concurrency) as $wave) {
            $results = array_replace($results, $this->runWave($wave));
        }

        foreach ($results as &$result) {
            unset($result['retryable']);
        }

        return $results;
    }

    /**
     * @param  string[]  $wave
     * @return array<string, array>
     */
    private function runWave(array $wave): array
    {
        $url = rtrim((string) config('services.sls_esb.base_url'), '/') . self::PATH;
        $token = (string) config('services.sls_esb.token');
        $timeout = (int) config('services.sls_esb.timeout', 30);
        $connectTimeout = (int) config('services.sls_esb.connect_timeout', 5);

        try {
            $responses = Http::pool(function (Pool $pool) use ($wave, $url, $token, $timeout, $connectTimeout) {
                foreach ($wave as $i => $accountNumber) {
                    $pool->as((string) $i)
                        ->withToken($token)
                        ->acceptJson()
                        ->timeout($timeout)
                        ->connectTimeout($connectTimeout)
                        ->get($url, ['accountNumber' => $accountNumber]);
                }
            });
        } catch (\Throwable $e) {
            Log::warning('BalanceEnquiryService: pool failed', ['error' => $e->getMessage()]);
            return array_fill_keys($wave, ['status' => 'error', 'error' => 'Balance enquiry failed: ' . $e->getMessage(), 'retryable' => true]);
        }

        $results = [];
        foreach ($wave as $i => $accountNumber) {
            $results[$accountNumber] = $this->parse($responses[(string) $i] ?? null);
        }

        return $results;
    }

    private function parse($response): array
    {
        if ($response instanceof \Throwable) {
            return ['status' => 'error', 'error' => 'Balance enquiry failed: ' . $response->getMessage(), 'retryable' => true];
        }

        if (!$response instanceof Response) {
            return ['status' => 'error', 'error' => 'Balance enquiry returned no response', 'retryable' => true];
        }

        if (!$response->successful()) {
            return [
                'status' => 'error',
                'error' => 'Balance enquiry returned HTTP ' . $response->status(),
                'retryable' => $response->serverError(),
            ];
        }

        $json = $response->json();
        $balance = data_get($json, 'balance') ?? data_get($json, 'data.balance');
        $available = data_get($balance, 'availableBalance');
        $current = data_get($balance, 'currentBalance');

        if (!is_numeric($available) || !is_numeric($current)) {
            return ['status' => 'error', 'error' => 'Balance enquiry response is missing availableBalance/currentBalance'];
        }

        $availableKobo = $this->toKobo($available);
        $currentKobo = $this->toKobo($current);

        return [
            'status' => $this->withinOneKobo($available, $current) ? 'ok' : 'mismatch',
            'available_kobo' => $availableKobo,
            'current_kobo' => $currentKobo,
        ];
    }

    /**
     * True when the two balances differ by less than one kobo. Compared in whole micro-naira so
     * float subtraction noise can't tip a pair sitting on the 0.01 boundary either way: exactly
     * 0.01 apart is a real one-kobo difference (mismatch); 0.005 apart is rounding noise.
     */
    private function withinOneKobo($available, $current): bool
    {
        return (int) round(abs((float) $available - (float) $current) * 1_000_000) < 10_000;
    }

    /**
     * Whole kobo, sub-kobo precision dropped. SLS can report a third decimal
     * (availableBalance 387.255 vs currentBalance 387.25): rounding turned that
     * half kobo into a whole one, so an otherwise-equal pair read as a mismatch
     * and the account was never migrated — and would have opened a kobo the
     * customer doesn't have. The inner round() only absorbs float noise
     * (387.25 * 100 = 38724.999…); the (int) cast then truncates toward zero.
     */
    private function toKobo($amount): int
    {
        return (int) round(((float) $amount) * 100, 6);
    }
}
