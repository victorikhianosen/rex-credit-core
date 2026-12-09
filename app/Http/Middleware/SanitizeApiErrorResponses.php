<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class SanitizeApiErrorResponses
{
    private const PUBLIC_ERROR_MESSAGE = 'Something went wrong. Please try again or contact support.';

    public function handle(Request $request, Closure $next): Response
    {
        $requestId = $this->requestId($request);
        $request->attributes->set('request_id', $requestId);

        $response = $next($request);
        $response->headers->set('X-Request-ID', $requestId);

        if (!$this->isJsonResponse($response)) {
            return $response;
        }

        $payload = json_decode((string) $response->getContent(), true);
        if (!is_array($payload) || array_key_exists('enc', $payload)) {
            return $response;
        }

        $statusCode = $response->getStatusCode();
        $isError = $statusCode >= 400 || ($payload['status'] ?? null) === 'error';
        if (!$isError) {
            return $response;
        }

        $payload['request_id'] = $payload['request_id'] ?? $requestId;

        if ($statusCode >= 500) {
            $payload['message'] = self::PUBLIC_ERROR_MESSAGE;
            $payload['error_code'] = $payload['error_code'] ?? 'INTERNAL_ERROR';
            $payload['errors'] = [];
            $this->removeInternalKeys($payload);
        } elseif ($this->containsInternalDetails($payload)) {
            $payload['message'] = self::PUBLIC_ERROR_MESSAGE;
            $payload['error_code'] = $payload['error_code'] ?? 'REQUEST_ERROR';
            $payload['errors'] = [];
            $this->removeInternalKeys($payload);
        }

        $response->setContent(json_encode($payload));
        $response->headers->set('Content-Type', 'application/json');

        return $response;
    }

    private function requestId(Request $request): string
    {
        $existing = $request->headers->get('X-Request-ID');

        if (is_string($existing) && preg_match('/^[A-Za-z0-9._-]{8,100}$/', $existing)) {
            return $existing;
        }

        return (string) Str::uuid();
    }

    private function isJsonResponse(Response $response): bool
    {
        $contentType = (string) $response->headers->get('Content-Type', '');

        return str_contains($contentType, 'application/json');
    }

    private function removeInternalKeys(array &$payload): void
    {
        foreach (['exception', 'trace', 'file', 'line', 'sql', 'query', 'debug', 'debug_info'] as $key) {
            unset($payload[$key]);
        }
    }

    private function containsInternalDetails(array $payload): bool
    {
        foreach ($payload as $value) {
            if (is_array($value) && $this->containsInternalDetails($value)) {
                return true;
            }

            if (is_string($value) && preg_match($this->internalPattern(), $value)) {
                return true;
            }
        }

        return false;
    }

    private function internalPattern(): string
    {
        return '/SQLSTATE|insert\s+into|select\s+.+\s+from|update\s+.+\s+set|delete\s+from|Connection:\s*\w+|PDOException|QueryException|Stack trace|vendor\/laravel|\/var\/www|\/Applications\/MAMP/i';
    }
}
