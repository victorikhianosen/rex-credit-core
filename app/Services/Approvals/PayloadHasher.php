<?php

namespace App\Services\Approvals;

/**
 * Deterministic sha256 of a captured payload. Recursively key-sorts arrays so
 * key order can't change the hash, then hashes the canonical JSON.
 */
class PayloadHasher
{
    public function hash(array $payload): string
    {
        return hash('sha256', $this->canonical($payload));
    }

    public function canonical(array $payload): string
    {
        $normalised = $this->normalise($payload);

        return json_encode($normalised, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    private function normalise(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        // Sort associative arrays by key; leave list arrays in order.
        $isList = array_keys($value) === range(0, count($value) - 1);
        if (! $isList) {
            ksort($value);
        }

        return array_map(fn ($v) => $this->normalise($v), $value);
    }
}
