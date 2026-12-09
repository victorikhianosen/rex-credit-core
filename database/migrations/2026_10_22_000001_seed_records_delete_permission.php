<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Single gate for every delete action in the admin UI. Data-only and
 * idempotent. Deliberately NOT granted to any role: Staff::hasPermission()
 * already passes for Super Admin, so only Super Admin can delete until a role
 * is explicitly given this permission.
 */
return new class extends Migration
{
    private array $row = ['name' => 'Records', 'description' => 'Records — Delete (Super Admin only by default)', 'value' => 'records_delete'];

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

        if (Schema::hasTable('role_permissions')) {
            DB::table('role_permissions')
                ->whereIn('permission_id', DB::table('permissions')->where('value', $this->row['value'])->pluck('id'))
                ->delete();
        }

        DB::table('permissions')->where('value', $this->row['value'])->delete();
    }
};
