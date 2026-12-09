<?php

namespace App\Support;

class Phone
{
    /** Nigerian numbers as stored on borrowers: eleven digits starting 0 (+234 and 234 prefixes are folded). */
    public static function local(?string $phone): string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);

        if (str_starts_with($digits, '234') && strlen($digits) === 13) {
            return '0' . substr($digits, 3);
        }

        return $digits;
    }
}
