<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Permissions for the Inward Suspense screen — inward NIP credits to POS reserved
 * accounts that rexmobileapp held on the suspense GL instead of crediting
 * (wrong amount / no live reservation). See InwardSuspenseResolutionService.
 *
 *   inward_suspense_view     — see the queue and item details, export
 *   inward_suspense_resolve  — maker: request a refund or a merchant credit
 *   inward_suspense_approve  — checker: approve or reject a request (never their own)
 *
 * Data-only, idempotent. Creating the rows grants them to no role.
 */
return new class extends Migration
{
    private array $rows = [
        ['name' => 'Inward Suspense', 'description' => 'Inward Suspense — View', 'value' => 'inward_suspense_view'],
        ['name' => 'Inward Suspense', 'description' => 'Inward Suspense — Request Refund / Merchant Credit', 'value' => 'inward_suspense_resolve'],
        ['name' => 'Inward Suspense', 'description' => 'Inward Suspense — Approve Refund / Merchant Credit', 'value' => 'inward_suspense_approve'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        foreach ($this->rows as $row) {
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

        $ids = DB::table('permissions')->whereIn('value', array_column($this->rows, 'value'))->pluck('id');

        if (Schema::hasTable('role_permissions')) {
            DB::table('role_permissions')->whereIn('permission_id', $ids)->delete();
        }

        DB::table('permissions')->whereIn('id', $ids)->delete();
    }
};
