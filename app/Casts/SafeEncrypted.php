<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Encryption\Encrypter;
use Illuminate\Database\Eloquent\Model;

class SafeEncrypted implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }
        try {
            $plain = $this->decryptWithFallback($value);
        } catch (DecryptException) {
            return $value;
        }

        // A value encrypted twice (e.g. an already-encrypted string written through this cast)
        // decrypts to another payload; unwrap it so callers never see ciphertext.
        for ($i = 0; $i < 3 && is_string($plain) && str_starts_with($plain, 'eyJpdiI6'); $i++) {
            try {
                $plain = $this->decryptWithFallback($plain);
            } catch (DecryptException) {
                break;
            }
        }

        return $plain;
    }

    /** APP_KEY first, then each APP_PREVIOUS_KEYS entry; throws DecryptException if none work. */
    private function decryptWithFallback(string $value): mixed
    {
        try {
            return decrypt($value);
        } catch (DecryptException $e) {
            foreach (self::previousEncrypters() as $encrypter) {
                try {
                    return $encrypter->decrypt($value);
                } catch (DecryptException) {
                    // try the next key
                }
            }

            throw $e;
        }
    }

    /** @return Encrypter[] */
    private static function previousEncrypters(): array
    {
        $keys = (array) config('app.previous_keys', []);
        $cacheKey = md5(implode(',', $keys));

        static $cache = [];

        return $cache[$cacheKey] ??= array_values(array_filter(array_map(function (string $key) {
            $raw = str_starts_with($key, 'base64:') ? base64_decode(substr($key, 7)) : $key;

            try {
                return new Encrypter($raw, config('app.cipher'));
            } catch (\RuntimeException) {
                return null; // malformed key — ignore rather than break every read
            }
        }, $keys)));
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value !== null ? encrypt($value) : null;
    }
}
