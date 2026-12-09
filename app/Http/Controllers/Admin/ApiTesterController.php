<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Ad-hoc HTTP request tester for staff, built to exercise rexmobileapp's
 * AES-256-GCM encrypted API envelope (see DecryptRequestPayload /
 * EncryptResponsePayload there) without needing Postman + the shared key on
 * a laptop. Encrypts the outgoing payload and decrypts the response the
 * same way those two middleware do — this app's PAYLOAD_ENCRYPTION_KEY must
 * match rexmobileapp's for round-tripping to work.
 */
class ApiTesterController extends Controller
{
    public function index(Request $request)
    {
        $result = null;
        $formInput = null;

        if ($request->isMethod('post')) {
            $validated = $request->validate([
                'url' => 'required|string',
                'method' => 'required|in:GET,POST,PUT,PATCH,DELETE',
                'bearer_token' => 'nullable|string',
                'payload' => 'nullable|string',
                'encrypt' => 'nullable|boolean',
            ]);

            $formInput = $validated;
            $result = $this->send($validated);
        }

        return view('tools.api_tester', [
            'result' => $result,
            'formInput' => $formInput,
        ]);
    }

    private function send(array $input): array
    {
        $encrypt = (bool) ($input['encrypt'] ?? false);

        $payloadArray = [];
        if (!empty($input['payload'])) {
            $payloadArray = json_decode($input['payload'], true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return ['error' => 'Payload is not valid JSON: ' . json_last_error_msg()];
            }
        }

        if ($encrypt) {
            $enc = $this->encrypt(json_encode($payloadArray ?: new \stdClass()));
            if ($enc === null) {
                return ['error' => "Encryption failed. Check this app's PAYLOAD_ENCRYPTION_KEY."];
            }
            $sentBody = ['enc' => $enc];
        } else {
            $sentBody = $payloadArray;
        }

        $client = Http::timeout(20)->withHeaders(['Content-Type' => 'application/json']);
        if (!empty($input['bearer_token'])) {
            $client = $client->withToken($input['bearer_token']);
        }

        try {
            $response = $client->send($input['method'], $input['url'], ['json' => $sentBody]);
        } catch (\Throwable $e) {
            Log::warning('ApiTesterController: request failed', [
                'url' => $input['url'],
                'error' => $e->getMessage(),
            ]);

            return [
                'error' => 'Request failed: ' . $e->getMessage(),
                'sent_body' => json_encode($sentBody, JSON_PRETTY_PRINT),
            ];
        }

        $rawBody = $response->body();
        $decoded = json_decode($rawBody, true);
        $decryptedBody = null;

        if (is_array($decoded) && isset($decoded['enc'])) {
            $plain = $this->decrypt($decoded['enc']);
            if ($plain !== null) {
                $prettyDecoded = json_decode($plain, true);
                $decryptedBody = $prettyDecoded !== null
                    ? json_encode($prettyDecoded, JSON_PRETTY_PRINT)
                    : $plain;
            }
        }

        return [
            'status' => $response->status(),
            'sent_body' => json_encode($sentBody, JSON_PRETTY_PRINT),
            'raw_body' => $rawBody,
            'decrypted_body' => $decryptedBody,
        ];
    }

    private function encrypt(string $plain): ?string
    {
        $key = $this->key();
        $iv = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '', 16);

        return $ciphertext === false ? null : base64_encode($iv . $ciphertext . $tag);
    }

    private function decrypt(string $enc): ?string
    {
        $raw = base64_decode($enc, true);
        if ($raw === false || strlen($raw) < 29) {
            return null;
        }

        $key = $this->key();
        $iv = substr($raw, 0, 12);
        $tag = substr($raw, -16);
        $ciphertext = substr($raw, 12, -16);

        $plain = openssl_decrypt($ciphertext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);

        return $plain === false ? null : $plain;
    }

    private function key(): string
    {
        $hex = config('payload_encryption.key');

        return strlen($hex) === 64 ? hex2bin($hex) : $hex;
    }
}
