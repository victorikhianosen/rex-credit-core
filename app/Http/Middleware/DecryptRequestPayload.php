<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class DecryptRequestPayload
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!config('payload_encryption.enabled')) {
            return $next($request);
        }

        // Skip requests that have no body (GET, DELETE without body, etc.)
        $body = $request->getContent();
        if (empty($body)) {
            return $next($request);
        }

        $decoded = json_decode($body, true);

        // If no "enc" key, the client sent plain JSON while encryption is on — reject
        if (!isset($decoded['enc'])) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Request payload must be encrypted.',
            ], 400);
        }

        $plain = $this->decrypt($decoded['enc']);

        if ($plain === null) {
            Log::warning('DecryptRequestPayload: decryption failed', [
                'ip'  => $request->ip(),
                'uri' => $request->getRequestUri(),
            ]);
            return response()->json([
                'status'  => 'error',
                'message' => 'Invalid or tampered request payload.',
            ], 400);
        }

        $data = json_decode($plain, true);

        if (!is_array($data)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Decrypted payload is not valid JSON.',
            ], 400);
        }

        // Replace request input with the decrypted fields
        $request->merge($data);

        // Also replace the raw content so any middleware reading getContent() sees plain JSON
        $request->headers->set('Content-Type', 'application/json');

        return $next($request);
    }

    private function decrypt(string $enc): ?string
    {
        $raw = base64_decode($enc, true);
        if ($raw === false || strlen($raw) < 29) { // 12 IV + 1 cipher + 16 tag minimum
            return null;
        }

        $key        = $this->key();
        $iv         = substr($raw, 0, 12);
        $tag        = substr($raw, -16);
        $ciphertext = substr($raw, 12, -16);

        $plain = openssl_decrypt(
            $ciphertext,
            'aes-256-gcm',
            $key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );

        return $plain === false ? null : $plain;
    }

    private function key(): string
    {
        $hex = config('payload_encryption.key');
        return strlen($hex) === 64 ? hex2bin($hex) : $hex;
    }
}
