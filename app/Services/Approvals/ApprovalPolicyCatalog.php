<?php

namespace App\Services\Approvals;

use App\Models\ApprovalPolicy;

/**
 * Keeps the approval_policies table's global-default rows (company_id = null)
 * in sync with config('approvals.defaults'). Same philosophy as
 * PermissionCatalogService: only ever ADD a missing default row, never touch
 * one an operator has tuned. Call from the approval queue screen so no seeder
 * has to be remembered.
 */
class ApprovalPolicyCatalog
{
    /** @return string[] action_keys that were newly created */
    public function sync(): array
    {
        $created = [];

        foreach ((array) config('approvals.defaults', []) as $actionKey => $default) {
            $exists = ApprovalPolicy::where('action_key', $actionKey)
                ->whereNull('company_id')
                ->exists();

            if ($exists) {
                continue;
            }

            ApprovalPolicy::create([
                'action_key' => $actionKey,
                'company_id' => null,
                'tier' => $default['tier'] ?? 'tier1',
                'enabled' => (bool) ($default['enabled'] ?? false),
                'min_amount' => $default['min_amount'] ?? 0,
                'approvals_required' => $default['approvals_required'] ?? 1,
                'approver_permission' => $default['approver_permission'] ?? null,
                'ttl_hours' => $default['ttl_hours'] ?? 72,
            ]);

            $created[] = $actionKey;
        }

        return $created;
    }
}
