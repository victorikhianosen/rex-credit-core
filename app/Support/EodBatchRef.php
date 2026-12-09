<?php

namespace App\Support;

final class EodBatchRef
{
    public static function make(int $companyId, string $businessDate, string $module, ?string $originalRef = null): string
    {
        $normalizedDate = self::normalizeDate($businessDate);
        $normalizedModule = strtoupper(trim($module)) ?: 'GEN';
        $original = trim((string) ($originalRef ?? 'AUTO'));
        if ($original === '') {
            $original = 'AUTO';
        }

        if (str_starts_with($original, 'EOD-')) {
            return $original;
        }

        return sprintf(
            'EOD-%d-%s-%s-%s',
            $companyId,
            $normalizedDate,
            $normalizedModule,
            $original
        );
    }

    public static function normalizeDate(?string $date): string
    {
        $value = trim((string) $date);
        if ($value === '') {
            return now()->toDateString();
        }

        if (strlen($value) > 10) {
            $value = substr($value, 0, 10);
        }

        return $value;
    }
}

