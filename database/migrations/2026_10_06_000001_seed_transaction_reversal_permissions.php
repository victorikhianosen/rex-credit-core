<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Staff transaction reversal (Transaction Monitor + Fraud Review).
 *
 * Permission rows, same shape as the Fraud Review / Approvals ones (name = module,
 * description = label, value = the slug Staff::hasPermission() checks):
 *   transaction_monitor_reverse          — maker: request a reversal
 *   transaction_monitor_reverse_override — maker: reverse an outward transfer the
 *                                          provider could not confirm as failed
 *   transaction_reversal_approve         — checker: approve a reversal
 *
 * Plus the global approval_policies row for action_key transaction.reverse, so dual
 * control applies from deploy — ApprovalPolicyCatalog only syncs config defaults when
 * someone opens the approval queue, and until then guard() would let a reversal run
 * single-handed.
 *
 * Additive only: existing rows are skipped, never overwritten (an operator may have
 * tuned the policy or relabelled a permission). down() is a no-op — the rows may have
 * been granted to roles by then. Creating the permissions grants them to no one.
 */
return new class extends Migration
{
    private array $permissions = [
        ['name' => 'Transaction Monitor', 'description' => 'Transaction Monitor — Reverse Transaction', 'value' => 'transaction_monitor_reverse'],
        ['name' => 'Transaction Monitor', 'description' => 'Transaction Monitor — Reverse Unconfirmed Transfer (Override)', 'value' => 'transaction_monitor_reverse_override'],
        ['name' => 'Approvals', 'description' => 'Approvals — Approve Transaction Reversal', 'value' => 'transaction_reversal_approve'],
    ];

    public function up(): void
    {
        if (Schema::hasTable('permissions')) {
            foreach ($this->permissions as $row) {
                if (DB::table('permissions')->where('value', $row['value'])->exists()) {
                    continue;
                }
                DB::table('permissions')->insert($row + ['created_at' => now(), 'updated_at' => now()]);
            }
        }

        if (Schema::hasTable('approval_policies')
            && ! DB::table('approval_policies')->where('action_key', 'transaction.reverse')->whereNull('company_id')->exists()) {
            DB::table('approval_policies')->insert([
                'action_key' => 'transaction.reverse',
                'company_id' => null,
                'tier' => 'tier1',
                'enabled' => true,
                'min_amount' => 0,
                'approvals_required' => 1,
                'approver_permission' => 'transaction_reversal_approve',
                'ttl_hours' => 24,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Intentionally a no-op: see class docblock.
    }
};
