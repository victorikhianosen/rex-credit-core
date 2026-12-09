<?php

namespace App\Services\GlIntegrity;

/**
 * One offending row found by an integrity check: what is wrong (check), where
 * (subject + GL), and by how much. Amounts are naira with 2 decimals; the
 * fingerprint uses kobo so the same break always hashes the same way, and a
 * break whose amount changes counts as a new break.
 */
final class IntegrityFinding
{
    public function __construct(
        public readonly string $checkCode,
        public readonly string $subjectType,
        public readonly ?int $subjectId,
        public readonly ?string $subjectRef,
        public readonly ?int $coaId,
        public readonly ?float $expected,
        public readonly ?float $actual,
        public readonly float $difference,
        public readonly array $details = [],
    ) {
    }

    public function fingerprint(): string
    {
        return sha1(implode('|', [
            $this->checkCode,
            $this->subjectType,
            (string) $this->subjectId,
            (string) $this->subjectRef,
            (string) $this->coaId,
            (string) (int) round($this->difference * 100),
        ]));
    }
}
