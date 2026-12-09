<?php

namespace App\Services\Approvals;

use App\Models\ApprovalPolicy;
use App\Models\PendingAction;
use App\Models\User;
use App\Services\Approvals\Exceptions\SeparationOfDutyException;

/**
 * The non-negotiable checks before a checker may approve/reject a pending
 * action. See docs/maker-checker-plan.md §4.4.
 */
class SeparationOfDuty
{
    public function assert(PendingAction $action, ?ApprovalPolicy $policy, User $checker): void
    {
        // 1. Maker may never check their own action.
        if ((int) $checker->id === (int) $action->maker_id) {
            throw new SeparationOfDutyException('You cannot approve or reject an action you submitted.');
        }

        // 2. Same tenant.
        if ($action->company_id !== null && (int) $checker->company_id !== (int) $action->company_id) {
            throw new SeparationOfDutyException('This action belongs to a different company.');
        }

        // 3. One vote per checker (belt-and-braces; DB unique also enforces).
        if ($action->approvals()->where('checker_id', $checker->id)->exists()) {
            throw new SeparationOfDutyException('You have already recorded a decision on this action.');
        }

        // 4. Checker must hold the action's checker permission.
        $permission = $policy?->approver_permission;
        if ($permission) {
            $staff = $checker->staff;
            if (! $staff || ! $staff->hasPermission($permission)) {
                throw new SeparationOfDutyException('You do not hold the permission required to approve this action.');
            }
        }
    }
}
