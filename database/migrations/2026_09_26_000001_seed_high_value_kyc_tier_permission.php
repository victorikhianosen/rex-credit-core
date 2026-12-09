<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Dedicated permission for granting a high-value KYC tier (4–7).
 *
 * Those tiers are only ever set by hand, and rexmobileapp's
 * fraud.high_value_tier_exemption lets them skip the amount-based fraud limits
 * (night caps, balance-vs-history). Moving an account into that range is
 * therefore a fraud-control decision, not routine KYC work, so
 * BorrowerController::update_tier requires this slug for it on top of the
 * route's ordinary access. Tiers 1–3 stay ungated.
 *
 * Same shape as 2026_09_10_000001_seed_destructive_action_permissions.
 * Data-only, idempotent. Creating the row grants it to no role — until an admin
 * attaches it to one, only super admins can grant tiers 4–7.
 */
return new class extends Migration
{
    private array $row = [
        'name'        => 'Borrowers',
        'description' => 'Borrowers — Grant High-Value KYC Tier (4–7, lifts fraud amount limits)',
        'value'       => 'borrowers_kyc_tier_high_value_grant',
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
