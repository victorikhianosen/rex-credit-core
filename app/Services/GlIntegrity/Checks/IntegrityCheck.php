<?php

namespace App\Services\GlIntegrity\Checks;

use App\Services\GlIntegrity\IntegrityFinding;

/**
 * A rule that must always hold for a company's books. run() returns the rows
 * that break it; an empty result means the rule holds. Checks only read.
 */
interface IntegrityCheck
{
    public function code(): string;

    /** @return iterable<IntegrityFinding> */
    public function run(int $companyId, string $asOfDate): iterable;
}
