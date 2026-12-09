<?php

namespace App\Services\Approvals\Contracts;

use App\Models\PendingAction;

/**
 * One implementation per privileged action brought under maker–checker.
 * The SAME code path a maker would hit must be reachable from execute(), so
 * the checker approves exactly what will run. See docs/maker-checker-plan.md §4.
 */
interface ApprovalExecutor
{
    /** Stable action_key, e.g. "gl.manual_journal.post". */
    public function key(): string;

    /** Short human title for the queue row. */
    public function title(array $payload): string;

    /** One-sentence description of the exact effect, rendered at capture time. */
    public function summarize(array $payload): string;

    /** Naira amount this action moves, or null. Drives thresholds. */
    public function amount(array $payload): ?float;

    /** ['type' => FQCN, 'id' => mixed] of the affected record, or null. */
    public function subject(array $payload): ?array;

    /**
     * Replay the captured action. Runs inside a DB transaction opened by
     * ApprovalGate. Return a small result summary (json-serialisable).
     * Throw to mark the pending action failed — nothing is committed.
     */
    public function execute(array $payload, PendingAction $action): array;
}
