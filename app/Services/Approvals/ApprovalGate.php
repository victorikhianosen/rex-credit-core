<?php

namespace App\Services\Approvals;

use App\Models\ApprovalPolicy;
use App\Models\PendingAction;
use App\Models\PendingActionApproval;
use App\Models\PendingActionEvent;
use App\Models\User;
use App\Notifications\ApprovalDecided;
use App\Notifications\ApprovalRequested;
use App\Scopes\CompanyScope;
use App\Services\Approvals\Exceptions\ApprovalException;
use App\Services\Approvals\Exceptions\PayloadIntegrityException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Central maker–checker orchestrator. See docs/maker-checker-plan.md §4.
 *
 * Entry points:
 *   guard()   — capture-or-proceed, called from the dual.control middleware
 *               and the RequiresApproval trait.
 *   approve() / reject() — checker decisions, called from ApprovalQueueController.
 *   execute() — replay an approved action (also used for retry of a failed one).
 *   expireStale() — housekeeping, called from the approvals:expire-stale command.
 */
class ApprovalGate
{
    /** True while replaying an approved action, so nested guard() calls pass through. */
    private bool $replaying = false;

    public function __construct(
        private readonly ActionRegistry $registry,
        private readonly SeparationOfDuty $sod,
        private readonly PayloadHasher $hasher,
    ) {}

    /* ===================================================================== */
    /*  Capture */
    /* ===================================================================== */

    public function guard(string $actionKey, array $payload, array $context = []): GateResult
    {
        if ($this->replaying || ! config('approvals.enabled')) {
            return GateResult::proceed();
        }

        $executor = $this->registry->get($actionKey);
        if (! $executor) {
            return GateResult::proceed(); // action not enrolled
        }

        $companyId = $context['company_id'] ?? auth()->user()?->company_id;
        $policy = ApprovalPolicy::resolve($actionKey, $companyId ? (int) $companyId : null);
        if (! $policy) {
            return GateResult::proceed(); // no enabled policy applies
        }

        $amount = $executor->amount($payload);
        if ($policy->min_amount > 0 && $amount !== null && $amount < (float) $policy->min_amount) {
            return GateResult::proceed(); // below threshold — single actor allowed
        }

        return GateResult::pending($this->capture($executor, $payload, $policy, $context));
    }

    private function capture($executor, array $payload, ApprovalPolicy $policy, array $context): PendingAction
    {
        $user = auth()->user();
        $subject = $executor->subject($payload);
        $ttlHours = $policy->ttl_hours ?: (int) config("approvals.ttl_hours.{$policy->tier}", 72);

        $action = new PendingAction([
            'company_id' => $context['company_id'] ?? $user?->company_id,
            'branch_id' => $context['branch_id'] ?? optional($user?->staff)->branch_id,
            'action_key' => $executor->key(),
            'title' => Str::limit($executor->title($payload), 180),
            'summary' => $executor->summarize($payload),
            'payload' => $payload,
            'payload_hash' => $this->hasher->hash($payload),
            'amount' => $executor->amount($payload),
            'currency' => $context['currency'] ?? 'NGN',
            'status' => PendingAction::STATUS_PENDING,
            'approvals_required' => max(1, (int) $policy->approvals_required),
            'maker_id' => $user?->id,
            'maker_name' => trim(($user->first_name ?? '').' '.($user->last_name ?? '')) ?: ($user->email ?? 'system'),
            'made_at' => now(),
            'ttl_expires_at' => now()->addHours($ttlHours),
            'idempotency_key' => (string) Str::uuid(),
            'subject_type' => $subject['type'] ?? null,
            'subject_id' => $subject['id'] ?? null,
            'origin' => $context['origin'] ?? 'web',
        ]);
        $action->save();

        $this->event($action, 'created', $user, [
            'policy_id' => $policy->id,
            'tier' => $policy->tier,
            'approvals_required' => $action->approvals_required,
        ]);

        $this->notifyCheckers($action, $policy);

        return $action;
    }

    /* ===================================================================== */
    /*  Checker decisions */
    /* ===================================================================== */

    public function approve(PendingAction $action, User $checker, string $comment): PendingAction
    {
        $this->assertActionable($action);
        $policy = ApprovalPolicy::resolve($action->action_key, $action->company_id);
        $this->sod->assert($action, $policy, $checker);

        $action->approvals()->create([
            'checker_id' => $checker->id,
            'checker_name' => $this->name($checker),
            'decision' => PendingActionApproval::DECISION_APPROVED,
            'comment' => $comment,
            'checker_role_snapshot' => optional(optional($checker->staff)->role)->role_name,
            'decided_at' => now(),
        ]);
        $this->event($action, 'approved', $checker, ['comment' => $comment]);

        if ($action->approvalCount() >= $action->approvals_required) {
            $action->update(['status' => PendingAction::STATUS_APPROVED]);
            $this->execute($action->fresh());
            $this->notifyMaker($action->fresh(), 'approved');
        }

        return $action->fresh();
    }

    public function reject(PendingAction $action, User $checker, string $comment): PendingAction
    {
        $this->assertActionable($action);
        $policy = ApprovalPolicy::resolve($action->action_key, $action->company_id);
        $this->sod->assert($action, $policy, $checker);

        $action->approvals()->create([
            'checker_id' => $checker->id,
            'checker_name' => $this->name($checker),
            'decision' => PendingActionApproval::DECISION_REJECTED,
            'comment' => $comment,
            'checker_role_snapshot' => optional(optional($checker->staff)->role)->role_name,
            'decided_at' => now(),
        ]);
        $action->update(['status' => PendingAction::STATUS_REJECTED]);
        $this->event($action, 'rejected', $checker, ['comment' => $comment]);
        $this->notifyMaker($action->fresh(), 'rejected');

        return $action->fresh();
    }

    /* ===================================================================== */
    /*  Execution (replay) */
    /* ===================================================================== */

    public function execute(PendingAction $action): PendingAction
    {
        $lockSeconds = (int) config('approvals.execution.lock_seconds', 120);

        // Claim the action for execution under a row lock, exactly once.
        $claimed = DB::transaction(function () use ($action, $lockSeconds) {
            /** @var PendingAction $fresh */
            $fresh = PendingAction::withoutGlobalScope(CompanyScope::class)
                ->lockForUpdate()
                ->find($action->id);

            if (! $fresh || $fresh->status === PendingAction::STATUS_EXECUTED) {
                return null;
            }
            // Runnable states: freshly APPROVED, a FAILED action being retried,
            // or an EXECUTING action whose lock has gone stale (crashed worker).
            $runnable = in_array($fresh->status, [PendingAction::STATUS_APPROVED, PendingAction::STATUS_FAILED], true)
                || ($fresh->status === PendingAction::STATUS_EXECUTING
                    && $fresh->updated_at && $fresh->updated_at->lte(now()->subSeconds($lockSeconds)));

            if (! $runnable) {
                return null;
            }

            $fresh->update(['status' => PendingAction::STATUS_EXECUTING]);

            return $fresh;
        });

        if (! $claimed) {
            return $action->fresh();
        }

        // Integrity gate.
        if ($this->hasher->hash($claimed->payload) !== $claimed->payload_hash) {
            $claimed->update(['status' => PendingAction::STATUS_FAILED, 'execution_error' => 'Payload hash mismatch — rejected.']);
            $this->event($claimed, 'failed', null, ['reason' => 'payload_hash_mismatch']);
            throw new PayloadIntegrityException("Payload integrity check failed for pending action {$claimed->id}.");
        }

        $executor = $this->registry->get($claimed->action_key);
        if (! $executor) {
            $claimed->update(['status' => PendingAction::STATUS_FAILED, 'execution_error' => "No executor registered for {$claimed->action_key}."]);
            $this->event($claimed, 'failed', null, ['reason' => 'no_executor']);

            return $claimed->fresh();
        }

        try {
            $this->replaying = true;
            $result = DB::transaction(fn () => $executor->execute($claimed->payload, $claimed));
            $claimed->update([
                'status' => PendingAction::STATUS_EXECUTED,
                'executed_at' => now(),
                'execution_result' => is_array($result) ? $result : ['result' => $result],
                'execution_error' => null,
            ]);
            $this->event($claimed, 'executed', null, ['result' => $result]);
        } catch (\Throwable $e) {
            $claimed->update([
                'status' => PendingAction::STATUS_FAILED,
                'execution_error' => Str::limit($e->getMessage(), 1000),
            ]);
            $this->event($claimed, 'failed', null, ['error' => $e->getMessage()]);
            Log::error('Maker-checker execution failed', [
                'pending_action_id' => $claimed->id,
                'action_key' => $claimed->action_key,
                'error' => $e->getMessage(),
            ]);
        } finally {
            $this->replaying = false;
        }

        return $claimed->fresh();
    }

    /* ===================================================================== */
    /*  Housekeeping */
    /* ===================================================================== */

    public function expireStale(): int
    {
        $stale = PendingAction::withoutGlobalScope(CompanyScope::class)
            ->where('status', PendingAction::STATUS_PENDING)
            ->whereNotNull('ttl_expires_at')
            ->where('ttl_expires_at', '<', now())
            ->get();

        foreach ($stale as $action) {
            $action->update(['status' => PendingAction::STATUS_EXPIRED]);
            $this->event($action, 'expired', null, ['ttl_expires_at' => (string) $action->ttl_expires_at]);
            $this->notifyMaker($action->fresh(), 'expired');
        }

        return $stale->count();
    }

    /* ===================================================================== */
    /*  Internals */
    /* ===================================================================== */

    private function assertActionable(PendingAction $action): void
    {
        if ($action->isTerminal() || $action->status === PendingAction::STATUS_EXECUTING) {
            throw new ApprovalException("This action can no longer be acted on (status: {$action->status}).");
        }
    }

    private function event(PendingAction $action, string $event, ?User $actor, array $context = []): void
    {
        PendingActionEvent::create([
            'pending_action_id' => $action->id,
            'event' => $event,
            'actor_id' => $actor?->id,
            'actor_name' => $actor ? $this->name($actor) : null,
            'context' => $context ?: null,
            'created_at' => now(),
        ]);
    }

    private function name(User $user): string
    {
        return trim(($user->first_name ?? '').' '.($user->last_name ?? '')) ?: ($user->email ?? 'user#'.$user->id);
    }

    /** Users in the same company who hold the checker permission, minus the maker. */
    private function eligibleCheckers(PendingAction $action, ?string $permission)
    {
        $query = User::query()
            ->where('company_id', $action->company_id)
            ->where('id', '!=', $action->maker_id);

        if ($permission) {
            $query->whereHas('staff.role.permissions', function ($q) use ($permission) {
                $q->where('permissions.value', $permission)->orWhere('permissions.name', $permission);
            });
        }

        return $query->get();
    }

    private function notifyCheckers(PendingAction $action, ApprovalPolicy $policy): void
    {
        try {
            $checkers = $this->eligibleCheckers($action, $policy->approver_permission);
            if ($checkers->isNotEmpty()) {
                Notification::send($checkers, new ApprovalRequested($action));
            }
        } catch (\Throwable $e) {
            Log::warning('ApprovalRequested notification failed: '.$e->getMessage());
        }
    }

    private function notifyMaker(PendingAction $action, string $outcome): void
    {
        try {
            $maker = $action->maker;
            if ($maker) {
                $maker->notify(new ApprovalDecided($action, $outcome));
            }
        } catch (\Throwable $e) {
            Log::warning('ApprovalDecided notification failed: '.$e->getMessage());
        }
    }
}
