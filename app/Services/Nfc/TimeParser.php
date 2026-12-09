<?php

namespace App\Services\Nfc;

use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class TimeParser
{
    public function parse(string $value): Carbon
    {
        foreach (['Y-m-d H:i:s', 'Y-m-d H:i'] as $format) {
            $parsed = Carbon::createFromFormat($format, $value);
            if ($parsed !== false) {
                return $parsed;
            }
        }

        throw ValidationException::withMessages([
            'datetime' => ['Invalid datetime format.'],
        ]);
    }
}
