<?php

namespace App\Services\Approvals;

use App\Services\Approvals\Contracts\ApprovalExecutor;

/**
 * Convenience base — override key() and execute(); the rest have sane
 * defaults. See docs/maker-checker-plan.md §4.2.
 */
abstract class AbstractApprovalExecutor implements ApprovalExecutor
{
    public function title(array $payload): string
    {
        return ucwords(str_replace(['.', '_'], ' ', $this->key()));
    }

    public function summarize(array $payload): string
    {
        return $this->title($payload);
    }

    public function amount(array $payload): ?float
    {
        return null;
    }

    public function subject(array $payload): ?array
    {
        return null;
    }
}
