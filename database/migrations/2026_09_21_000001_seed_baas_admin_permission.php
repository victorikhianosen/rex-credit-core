<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the first BAAS role permission. The permission is intentionally not
 * granted to any role; an administrator assigns it from the role-permissions
 * screen when a staff role needs BAAS admin access.
 */
return new class extends Migration
{
    private const VALUE = 'baas_admin';

    public function up(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        DB::table('permissions')->updateOrInsert(
            ['value' => self::VALUE],
            [
                'name' => 'BAAS',
                'description' => 'Admin',
                'value' => self::VALUE,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        if (Schema::hasTable('role_permissions')) {
            DB::table('role_permissions')
                ->whereIn('permission_id', DB::table('permissions')->where('value', self::VALUE)->pluck('id'))
                ->delete();
        }

        DB::table('permissions')->where('value', self::VALUE)->delete();
    }
};
