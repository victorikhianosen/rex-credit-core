<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class EncryptionToolController extends Controller
{
    public function encrypt(Request $request)
    {
        $body  = $request->all();
        $plain = json_encode($body);
        $enc   = $this->doEncrypt($plain);

        if ($enc === null) {
            return response()->json(['status' => 'error', 'message' => 'Encryption failed. Check PAYLOAD_ENCRYPTION_KEY.'], 500);
        }

        return response()->json(['enc' => $enc]);
    }

    public function decrypt(Request $request)
    {
        $enc = $request->input('enc');

        if (empty($enc)) {
            return response()->json(['status' => 'error', 'message' => 'enc field is required.'], 422);
        }

        $plain = $this->doDecrypt($enc);

        if ($plain === null) {
            return response()->json(['status' => 'error', 'message' => 'Decryption failed. Wrong key or corrupted value.'], 400);
        }

        return response($plain, 200)->header('Content-Type', 'application/json');
    }

    private function doEncrypt(string $plain): ?string
    {
        $key        = $this->key();
        $iv         = random_bytes(12);
        $tag        = '';
        $ciphertext = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '', 16);

        return $ciphertext === false ? null : base64_encode($iv . $ciphertext . $tag);
    }

    private function doDecrypt(string $enc): ?string
    {
        $raw = base64_decode($enc, true);
        if ($raw === false || strlen($raw) < 29) {
            return null;
        }

        $key        = $this->key();
        $iv         = substr($raw, 0, 12);
        $tag        = substr($raw, -16);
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
