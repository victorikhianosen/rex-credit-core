<?php

namespace App\Support;

class SensitiveLogSanitizer
{
    private const SENSITIVE_KEYS = [
        'bvn', 'nin', 'id_value', 'unique_number',
        'password', 'pin', 'otp', 'token', 'secret',
        'account_number', 'recipient_account', 'bank_account_number',
        'recipient_code',
        'phone', 'phone_number',
        'email',
        'card_number', 'cvv',
        'pending_data', 'history',
        'customer_name', 'customer_address', 'account_name',
        'smartcard_number', 'meter_number',
        'photo', 'selfie_image', 'selfie_url', 'id_image_url',
        'bvn_image_path', 'id_image_path', 'selfie_image_path',
        'rekognition_raw', 'request_payload', 'response_payload',
    ];

    public static function maskPhone(string $phone): string
    {
        $len = strlen($phone);
        if ($len < 7) {
            return str_repeat('*', $len);
        }
        return substr($phone, 0, 3) . str_repeat('*', $len - 6) . substr($phone, -3);
    }

    public static function maskEmail(string $email): string
    {
        if (! str_contains($email, '@')) {
            return '***@***.***';
        }
        [$local, $domain] = explode('@', $email, 2);
        $masked = strlen($local) <= 2
            ? str_repeat('*', strlen($local))
            : substr($local, 0, 1) . str_repeat('*', max(strlen($local) - 2, 1)) . substr($local, -1);
        return $masked . '@' . $domain;
    }

    public static function maskAccountNumber(string $account): string
    {
        if (strlen($account) <= 4) {
            return str_repeat('*', strlen($account));
        }
        return str_repeat('*', strlen($account) - 4) . substr($account, -4);
    }

    /**
     * Recursively sanitize an array by redacting known sensitive keys.
     * Pass $extraKeys to redact additional fields per call-site.
     */
    public static function sanitizeArray(array $data, array $extraKeys = []): array
    {
        $sensitive = array_merge(self::SENSITIVE_KEYS, array_map('strtolower', $extraKeys));

        $result = [];
        foreach ($data as $key => $value) {
            if (in_array(strtolower((string) $key), $sensitive, true)) {
                $result[$key] = '[REDACTED]';
            } elseif (is_array($value)) {
                $result[$key] = self::sanitizeArray($value, $extraKeys);
            } else {
                $result[$key] = self::sanitizeValue($value);
            }
        }
        return $result;
    }

    private static function sanitizeValue(mixed $value): mixed
    {
        if (is_string($value)) {
            return self::sanitizeText($value);
        }

        if ((is_int($value) || is_float($value)) && preg_match('/^\d{10,11}$/', (string) $value)) {
            return '[REDACTED]';
        }

        return $value;
    }

    /**
     * Redact 6-digit OTP codes and common sensitive patterns from free text.
     */
    public static function sanitizeText(string $text): string
    {
        // Standalone 6-digit numbers (OTP codes)
        $text = preg_replace('/\b\d{6}\b/', '[CODE]', $text) ?? $text;
        // 10-digit account numbers
        $text = preg_replace('/\b\d{10}\b/', '[ACCT]', $text) ?? $text;
        // 11-digit BVN/NIN-like identifiers
        $text = preg_replace('/\b\d{11}\b/', '[ID]', $text) ?? $text;
        return $text;
    }

    /**
     * Build a safe log context array for webhook payloads — keys only, no bodies.
     */
    public static function webhookSummary(array $payload): array
    {
        return [
            'keys_present' => array_keys($payload),
            'entry_count'  => count($payload['entry'] ?? []),
        ];
    }
}
