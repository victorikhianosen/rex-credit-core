<?php

namespace App\Traits;

trait ApiResponse
{
    private const PUBLIC_API_ERROR_MESSAGE = 'Something went wrong. Please try again or contact support.';

    protected function success($data, $message = 'Success', $code = 200)
    {
        return response()->json([
            'status' => 'success',
            'message' => $message,
            'data' => $data
        ], $code);
    }

    protected function error($message, $code = 400, $errorCode = null)
    {
        $message = (string) $message;
        if ($code >= 500 || $this->containsInternalApiDetails($message)) {
            $message = self::PUBLIC_API_ERROR_MESSAGE;
        }

        $payload = [
            'status' => 'error',
            'message' => $message,
        ];

        $requestId = request()?->attributes->get('request_id');
        if ($requestId) {
            $payload['request_id'] = $requestId;
        }

        if (is_string($errorCode) && preg_match('/^[A-Z0-9_]+$/', $errorCode)) {
            $payload['error_code'] = $errorCode;
        } elseif ($code >= 500) {
            $payload['error_code'] = 'INTERNAL_ERROR';
        }

        return response()->json([
            ...$payload,
        ], $code);
    }

    private function containsInternalApiDetails(string $message): bool
    {
        return preg_match('/SQLSTATE|insert\s+into|select\s+.+\s+from|update\s+.+\s+set|delete\s+from|Connection:\s*\w+|PDOException|QueryException|Stack trace|vendor\/laravel|\/var\/www|\/Applications\/MAMP/i', $message) === 1;
    }
}
