<?php

namespace App\Services\CreditAi;

use Carbon\Carbon;

/**
 * Strips identifiers from data before it is sent to an external model.
 *
 * Keys that are identifiers (BVN, NIN, phone, email, account number, date of
 * birth) are replaced outright — dates of birth become an age. Free-text
 * strings are scanned for the same patterns. Names and company names are kept:
 * the memo is about the obligor. Numbers are left alone so amounts survive.
 *
 * Uploaded documents (PDFs, images) are sent as files and cannot be masked;
 * OpenRouter is told not to retain them (credit_ai.openrouter.data_collection).
 */
final class PiiMasker
{
    private const KEY_PATTERNS = [
        'bvn' => '/(^|_)bvn($|_)/i',
        'nin' => '/(^|_)nin($|_)/i',
        'phone' => '/phone|mobile|msisdn/i',
        'email' => '/e-?mail/i',
        'account' => '/account_?(no|number|num)|nuban|acct/i',
        'dob' => '/(^|_)dob($|_)|date_of_birth|birth_?date/i',
    ];

    public function mask(mixed $data, ?string $key = null): mixed
    {
        if (! config('credit_ai.pii.mask', true)) {
            return $data;
        }

        if (is_array($data)) {
            $out = [];
            foreach ($data as $k => $v) {
                $out[$k] = $this->mask($v, is_string($k) ? $k : $key);
            }

            return $out;
        }

        if ($key !== null && ($kind = $this->identifierKind($key)) !== null && $data !== null && $data !== '') {
            return $this->replacement($kind, (string) $data);
        }

        return is_string($data) ? $this->scrub($data) : $data;
    }

    private function identifierKind(string $key): ?string
    {
        foreach (self::KEY_PATTERNS as $kind => $pattern) {
            if (preg_match($pattern, $key)) {
                return $kind;
            }
        }

        return null;
    }

    private function replacement(string $kind, string $value): string
    {
        if ($kind === 'dob') {
            try {
                return '[age '.Carbon::parse($value)->age.']';
            } catch (\Throwable) {
                return '[date of birth removed]';
            }
        }

        $digits = preg_replace('/\D/', '', $value);
        $tail = strlen($digits) >= 4 ? ' ****'.substr($digits, -4) : '';

        return match ($kind) {
            'bvn' => '[BVN'.$tail.']',
            'nin' => '[NIN'.$tail.']',
            'phone' => '[phone'.$tail.']',
            'account' => '[account'.$tail.']',
            default => '[email removed]',
        };
    }

    private function scrub(string $text): string
    {
        $text = preg_replace('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', '[email removed]', $text);
        // Nigerian mobile numbers: 0803…, +234803…, 234803…
        $text = preg_replace('/(?<!\d)(?:\+?234|0)[789][01]\d{8}(?!\d)/', '[phone removed]', $text);
        // 11-digit identifiers (BVN / NIN) not part of a longer number or an amount.
        $text = preg_replace('/(?<![\d,.])\d{11}(?![\d,.])/', '[11-digit ID removed]', $text);

        return $text;
    }
}
