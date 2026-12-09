<?php

namespace App\Http\Middleware;

use App\Support\SensitiveLogSanitizer;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Global request/response logging to the 'http' channel (storage/logs/http-*.log), kept apart from
 * the main app log so it doesn't crowd out application events. Registered last in the 'web' and 'api'
 * middleware groups (app/Http/Kernel.php) so it sees the request after DecryptRequestPayload and the
 * response before EncryptResponsePayload — otherwise it would only ever log ciphertext for the API.
 */
class LogHttpTraffic
{
    private const SKIP_PREFIXES = ['my-logs', 'log-viewer', '_debugbar'];

    private const MAX_BODY_CHARS = 4000;

    public function handle(Request $request, Closure $next)
    {
        $path = $request->path();
        foreach (self::SKIP_PREFIXES as $prefix) {
            if ($path === $prefix || str_starts_with($path, "{$prefix}/")) {
                return $next($request);
            }
        }

        $start = microtime(true);

        Log::channel('http')->info('--> ' . $request->method() . ' ' . $request->fullUrl(), [
            'ip' => $request->ip(),
            'user_id' => $request->user()?->id,
            'headers' => $this->safeHeaders($request),
            'input' => SensitiveLogSanitizer::sanitizeArray($request->all()),
        ]);

        $response = $next($request);

        Log::channel('http')->info('<-- ' . $response->getStatusCode() . ' ' . $request->method() . ' ' . $request->path(), [
            'duration_ms' => (int) round((microtime(true) - $start) * 1000),
            'body' => $this->safeBody($response),
        ]);

        return $response;
    }

    private function safeHeaders(Request $request): array
    {
        $hidden = ['authorization', 'cookie', 'x-api-key', 'x-signature', 'x-baas-signature'];
        $headers = [];
        foreach ($request->headers->all() as $key => $values) {
            $headers[$key] = in_array(strtolower($key), $hidden, true) ? '[REDACTED]' : implode(', ', $values);
        }

        return $headers;
    }

    private function safeBody($response): mixed
    {
        $contentType = (string) $response->headers->get('Content-Type');
        if (! str_contains($contentType, 'json') && ! str_contains($contentType, 'text')) {
            return "[{$contentType}, not logged]";
        }

        $content = (string) $response->getContent();
        if (strlen($content) > self::MAX_BODY_CHARS) {
            return substr($content, 0, self::MAX_BODY_CHARS) . '... [truncated]';
        }

        $decoded = json_decode($content, true);

        return is_array($decoded) ? SensitiveLogSanitizer::sanitizeArray($decoded) : $content;
    }
}
