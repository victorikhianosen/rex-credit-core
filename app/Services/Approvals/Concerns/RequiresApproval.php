<?php

namespace App\Services\Approvals\Concerns;

use App\Services\Approvals\ApprovalGate;
use App\Services\Approvals\Exceptions\PendingApprovalException;

/**
 * Service-layer maker–checker hook, for privileged writes not reachable
 * through a single guarded route (jobs, console commands, multi-step
 * wizards). See docs/maker-checker-plan.md §4.2.
 *
 *   $this->requireApproval('gl.manual_journal.post', $payload);
 *   // ...falls through here only when execution is allowed now
 *
 * The caller must let PendingApprovalException bubble to its controller,
 * which renders a "submitted for approval" response.
 */
trait RequiresApproval
{
    protected function requireApproval(string $actionKey, array $payload, array $context = []): void
    {
        $result = app(ApprovalGate::class)->guard($actionKey, $payload, $context);

        if (! $result->proceed) {
            throw new PendingApprovalException($result->pendingAction);
        }
    }
}
