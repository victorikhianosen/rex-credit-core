<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Dedicated permission for deleting a target savings plan
 * (TargetSavingsController::destroy). The route was previously only behind
 * savings_accounts_closed.
 *
 * Same shape as 2026_09_26_000001_seed_high_value_kyc_tier_permission.
 * Data-only, idempotent. Creating the row grants it to no role — until an admin
 * attaches it to one, only super admins can delete target savings plans.
 */
return new class extends Migration
{
    private array $row = [
        'name'        => 'Savings Accounts',
        'description' => 'Target Savings — Delete plan',
        'value'       => 'delete_target_savings',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        DB::table('permissions')->updateOrInsert(
            ['value' => $this->row['value']],
            $this->row + ['created_at' => now(), 'updated_at' => now()]
        );
    }

    public function down(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        $ids = DB::table('permissions')->where('value', $this->row['value'])->pluck('id');
        if (Schema::hasTable('role_permissions')) {
            DB::table('role_permissions')->whereIn('permission_id', $ids)->delete();
        }
        DB::table('permissions')->whereIn('id', $ids)->delete();
    }
};
