<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;
use Psr\Http\Message\MessageInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Logs every outgoing Http::client() call (QoreID, BaaS, Paystack, CoralPay, bills, …) to the
 * 'external' channel (storage/logs/external-api-*.log), registered as global Http client middleware
 * in AppServiceProvider::boot(). Viewable at /my-logs without server access.
 */
class ExternalApiLogger
{
    private const MAX_BODY_CHARS = 4000;

    /**
     * A Guzzle-style middleware (not Laravel's Http::globalRequestMiddleware()/
     * globalResponseMiddleware(), which only ever see one side — the response middleware has no
     * access to the request it answers, so its log line couldn't carry the URL). This wraps the
     * whole send so both request and response are logged together, the response line included.
     */
    public static function middleware(): callable
    {
        return function (callable $handler) {
            return function (RequestInterface $request, array $options) use ($handler) {
                $label = $request->getMethod() . ' ' . $request->getUri();

                Log::channel('external')->info('--> ' . $label, [
                    'headers' => self::safeHeaders($request),
                    'body' => self::safeBody($request),
                ]);

                return $handler($request, $options)->then(function (ResponseInterface $response) use ($label) {
                    Log::channel('external')->info('<-- ' . $response->getStatusCode() . ' ' . $label, [
                        'headers' => self::safeHeaders($response),
                        'body' => self::safeBody($response),
                    ]);

                    return $response;
                }, function ($reason) use ($label) {
                    Log::channel('external')->info('<-- FAILED ' . $label, [
                        'error' => $reason instanceof \Throwable ? $reason->getMessage() : (string) $reason,
                    ]);

                    throw $reason;
                });
            };
        };
    }

    private static function safeHeaders(MessageInterface $message): array
    {
        $hidden = ['authorization', 'x-api-key', 'apikey', 'api-key', 'x-signature', 'x-baas-signature', 'cookie', 'set-cookie'];
        $headers = [];
        foreach ($message->getHeaders() as $name => $values) {
            $headers[$name] = in_array(strtolower($name), $hidden, true) ? '[REDACTED]' : implode(', ', $values);
        }

        return $headers;
    }

    /** Reads the body without consuming it for the real request/response. */
    private static function safeBody(MessageInterface $message): mixed
    {
        $body = $message->getBody();
        if (! $body->isSeekable()) {
            return '[unseekable body, not logged]';
        }

        $content = (string) $body;
        $body->rewind();

        if ($content === '') {
            return null;
        }

        if (strlen($content) > self::MAX_BODY_CHARS) {
            return substr($content, 0, self::MAX_BODY_CHARS) . '... [truncated]';
        }

        $decoded = json_decode($content, true);

        return is_array($decoded) ? SensitiveLogSanitizer::sanitizeArray($decoded) : $content;
    }
}
