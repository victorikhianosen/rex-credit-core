<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Permission to approve a business account without the document / KYC completeness check
 * (BusinessAccountService::validateChecklist), with a mandatory reason, audited as critical.
 *
 * Seeded and attached to the Operations Manager and Operations Department roles (matched by
 * role name, in every company). Other roles get it only if an admin attaches it. Data-only,
 * idempotent, hasTable-guarded.
 */
return new class extends Migration
{
    private const SLUG = 'businesses_approve_override';

    private const ROLES = ['operations manager', 'operations department'];

    public function up(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        DB::table('permissions')->updateOrInsert(
            ['value' => self::SLUG],
            [
                'name' => 'Borrowers',
                'description' => 'Businesses — Approve Without Document / KYC Check',
                'value' => self::SLUG,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        if (! Schema::hasTable('roles') || ! Schema::hasTable('role_permissions')) {
            return;
        }

        $permissionId = DB::table('permissions')->where('value', self::SLUG)->value('id');

        $roleIds = DB::table('roles')
            ->whereIn(DB::raw('LOWER(TRIM(role_name))'), self::ROLES)
            ->pluck('id');

        foreach ($roleIds as $roleId) {
            $exists = DB::table('role_permissions')
                ->where('role_id', $roleId)
                ->where('permission_id', $permissionId)
                ->exists();

            if (! $exists) {
                DB::table('role_permissions')->insert(['role_id' => $roleId, 'permission_id' => $permissionId]);
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        if (Schema::hasTable('role_permissions')) {
            DB::table('role_permissions')
                ->whereIn('permission_id', DB::table('permissions')->where('value', self::SLUG)->pluck('id'))
                ->delete();
        }

        DB::table('permissions')->where('value', self::SLUG)->delete();
    }
};
