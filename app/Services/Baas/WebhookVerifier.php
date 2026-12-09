<?php

namespace App\Services\Baas;

use Carbon\Carbon;

/**
 * BaaS signs the raw JSON body: `X-Baas-Signature: sha256=<hmac_sha256(body, secret)>`.
 * The body carries an ISO-8601 `timestamp`, used here as the replay window.
 */
class WebhookVerifier
{
    public const OK = 'ok';
    public const NOT_CONFIGURED = 'not_configured';
    public const BAD_SIGNATURE = 'bad_signature';
    public const STALE = 'stale';
    public const MALFORMED = 'malformed';

    public function check(string $rawBody, ?string $signatureHeader): string
    {
        $secret = (string) config('baas.webhook_secret');
        if ($secret === '') {
            return self::NOT_CONFIGURED; // fail closed: never accept unsigned money events
        }

        $expected = 'sha256=' . hash_hmac('sha256', $rawBody, $secret);
        if (! hash_equals($expected, (string) $signatureHeader)) {
            return self::BAD_SIGNATURE;
        }

        $body = json_decode($rawBody, true);
        if (! is_array($body)) {
            return self::MALFORMED;
        }

        try {
            $sent = Carbon::parse($body['timestamp'] ?? '');
        } catch (\Throwable) {
            return self::STALE;
        }

        if (abs(now()->diffInSeconds($sent, false)) > (int) config('baas.webhook_tolerance_seconds')) {
            return self::STALE;
        }

        return self::OK;
    }

    /** Test helper and documentation of the exact scheme. */
    public static function sign(string $rawBody, string $secret): string
    {
        return 'sha256=' . hash_hmac('sha256', $rawBody, $secret);
    }
}
