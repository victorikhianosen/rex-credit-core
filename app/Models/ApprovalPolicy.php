<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Per-action maker–checker policy. See docs/maker-checker-plan.md §4.5.
 *
 * Resolution order for a given action + tenant:
 *   1. enabled per-tenant row  (company_id = X)
 *   2. global default row      (company_id = null)
 *   3. null  => action is not under dual control
 */
class ApprovalPolicy extends Model
{
    protected $fillable = [
        'action_key', 'company_id', 'tier', 'enabled', 'min_amount',
        'approvals_required', 'approver_permission', 'ttl_hours',
    ];

    protected $casts = [
        'company_id' => 'integer',
        'enabled' => 'boolean',
        'min_amount' => 'decimal:4',
        'approvals_required' => 'integer',
        'ttl_hours' => 'integer',
    ];

    /**
     * Effective policy for an action in a company context, or null if the
     * action is not enrolled / not enabled anywhere that applies.
     */
    public static function resolve(string $actionKey, ?int $companyId): ?self
    {
        $rows = static::where('action_key', $actionKey)
            ->where(function ($q) use ($companyId) {
                $q->whereNull('company_id');
                if ($companyId !== null) {
                    $q->orWhere('company_id', $companyId);
                }
            })
            ->get();

        // Prefer the tenant-specific row when present.
        $tenant = $rows->firstWhere('company_id', $companyId);
        $global = $rows->firstWhere('company_id', null);

        $policy = $tenant ?: $global;

        return ($policy && $policy->enabled) ? $policy : null;
    }
}
