<?php

namespace App\Services\Approvals;

use App\Models\PendingAction;

/**
 * Outcome of ApprovalGate::guard(). Either the caller may proceed to execute
 * the action now, or it was captured and is awaiting approval.
 */
final class GateResult
{
    private function __construct(
        public readonly bool $proceed,
        public readonly ?PendingAction $pendingAction,
    ) {}

    public static function proceed(): self
    {
        return new self(true, null);
    }

    public static function pending(PendingAction $action): self
    {
        return new self(false, $action);
    }
}
