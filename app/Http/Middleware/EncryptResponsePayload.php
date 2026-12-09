<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EncryptResponsePayload
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (!config('payload_encryption.enabled')) {
            return $response;
        }

        // Only encrypt JSON responses
        $contentType = $response->headers->get('Content-Type', '');
        if (!str_contains($contentType, 'application/json')) {
            return $response;
        }

        $plain = $response->getContent();
        if (empty($plain)) {
            return $response;
        }

        $enc = $this->encrypt($plain);

        if ($enc === null) {
            // Encryption failure — return original and log; don't expose internals
            return $response;
        }

        $response->setContent(json_encode(['enc' => $enc]));
        $response->headers->set('Content-Type', 'application/json');

        return $response;
    }

    private function encrypt(string $plain): ?string
    {
        $key = $this->key();
        $iv  = random_bytes(12);
        $tag = '';

        $ciphertext = openssl_encrypt(
            $plain,
            'aes-256-gcm',
            $key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            '',
            16
        );

        if ($ciphertext === false) {
            return null;
        }

        // Pack: IV (12B) + ciphertext + tag (16B)
        return base64_encode($iv . $ciphertext . $tag);
    }

    private function key(): string
    {
        $hex = config('payload_encryption.key');
        return strlen($hex) === 64 ? hex2bin($hex) : $hex;
    }
}
