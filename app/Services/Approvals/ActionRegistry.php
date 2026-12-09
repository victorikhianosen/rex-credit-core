<?php

namespace App\Services\Approvals;

use App\Services\Approvals\Contracts\ApprovalExecutor;

/**
 * Maps action_key => ApprovalExecutor. Populated at boot by
 * ApprovalServiceProvider from config('approvals.executors'). An action_key
 * with no registered executor is simply not under dual control.
 */
class ActionRegistry
{
    /** @var array<string, ApprovalExecutor> */
    private array $executors = [];

    public function register(ApprovalExecutor $executor): void
    {
        $this->executors[$executor->key()] = $executor;
    }

    public function get(string $key): ?ApprovalExecutor
    {
        return $this->executors[$key] ?? null;
    }

    public function has(string $key): bool
    {
        return isset($this->executors[$key]);
    }

    /** @return string[] */
    public function keys(): array
    {
        return array_keys($this->executors);
    }
}
