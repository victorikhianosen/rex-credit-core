<?php

use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Permission for the "Reset Device" action on the borrower KYC review page.
 *
 * Clearing borrowers.device_id makes the customer's next mobile login go through a
 * fresh device-change OTP (rexmobileapp DeviceBindingService::check). It is the fix for
 * customers who get logged straight out because the device id their app reports no
 * longer matches the bound one (e.g. Android build id changed after an OS update).
 * It also drops the device-binding trust for the account, so it is its own slug rather
 * than riding on borrowers_view.
 *
 * Unlike the other seed_* permission migrations this one also grants the slug to the
 * existing Operations Department / Operations Manager roles, since Operations is who
 * handles these tickets. (New roles get it via the PermissionBlocks starter templates.)
 * Idempotent; down() removes the permission and its role grants.
 */
return new class extends Migration
{
    private const VALUE = 'borrowers_reset_device';

    private const ROLE_NAMES = ['Operations Department', 'Operations Manager'];

    public function up(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        DB::table('permissions')->updateOrInsert(
            ['value' => self::VALUE],
            [
                'name'        => 'Borrowers',
                'description' => 'Borrowers — Reset Device Binding (forces device OTP on next login)',
                'created_at'  => now(),
                'updated_at'  => now(),
            ]
        );

        if (! Schema::hasTable('roles') || ! Schema::hasTable('role_permissions')) {
            return;
        }

        $permissionId = DB::table('permissions')->where('value', self::VALUE)->value('id');

        Role::withoutGlobalScopes()
            ->whereIn('role_name', self::ROLE_NAMES)
            ->get()
            ->each(fn (Role $role) => $role->permissions()->syncWithoutDetaching([$permissionId]));
    }

    public function down(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        $ids = DB::table('permissions')->where('value', self::VALUE)->pluck('id');

        if (Schema::hasTable('role_permissions')) {
            DB::table('role_permissions')->whereIn('permission_id', $ids)->delete();
        }

        DB::table('permissions')->whereIn('id', $ids)->delete();
    }
};
