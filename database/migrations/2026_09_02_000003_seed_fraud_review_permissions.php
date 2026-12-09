<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * New permission rows for the Fraud Review screen (docs plan lives in rexmobileapp:
 * docs/fraud-review-screen-plan.md). Matches the exact shape/convention of the
 * existing Watchlist permissions (name = category, description = human label,
 * value = the slug PermissionMiddleware / Staff::hasPermission() actually checks).
 * Data-only migration — inserting rows, not creating a table — so it's safe to run
 * on both rexcore and rexmobileapp's copies of this migration table without a
 * hasTable() guard; updateOrInsert() makes it idempotent either way.
 *
 * Note: creating these rows does NOT grant them to any role. An admin still needs to
 * attach "Fraud Review View" / "Fraud Review Manage" to the relevant role(s) via the
 * existing role-permissions screen before staff can use the new pages.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        $rows = [
            [
                'name'        => 'Fraud Review',
                'description' => 'Fraud Review View',
                'value'       => 'fraud_review_view',
            ],
            [
                'name'        => 'Fraud Review',
                'description' => 'Fraud Review Manage',
                'value'       => 'fraud_review_manage',
            ],
        ];

        foreach ($rows as $row) {
            DB::table('permissions')->updateOrInsert(
                ['value' => $row['value']],
                $row + ['created_at' => now(), 'updated_at' => now()]
            );
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        DB::table('permissions')->whereIn('value', ['fraud_review_view', 'fraud_review_manage'])->delete();
    }
};
