<?php

namespace App\Support;

use Carbon\Carbon;

class SafeDate
{
    /** Format a date for display; null when the value is empty or not a parseable date (e.g. undecryptable ciphertext). */
    public static function format(mixed $value, string $format = 'd M Y'): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->format($format);
        } catch (\Throwable) {
            return null;
        }
    }
}
