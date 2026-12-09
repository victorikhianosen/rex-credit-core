<?php

use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Renames the super-admin account's (eopeyemi.tv@gmail.com) role to
 * "Super Admin" so it picks up the new all-permissions bypass added to
 * Staff::hasPermission() (any role literally named "Super Admin" — see that
 * method's docblock for why: a route gaining a brand new `permission:` slug
 * silently locks every account, including the actual super-admin's, out
 * until someone revisits the role-permissions checkboxes).
 *
 * Companion to 2026_09_10_000002_grant_all_permissions_to_super_admin —
 * same email resolution, same "attach to whatever role their staff record
 * already points at" approach, except this renames rather than grants.
 *
 * Only renames if the role isn't shared with any other active staff member
 * — sharing means renaming it would silently hand the all-permissions
 * bypass to everyone else on that role too, which is a real access-control
 * change this migration has no business making unattended. Skipped (with a
 * log line) rather than renaming in that case; do it by hand via the
 * role-permissions UI (give the super-admin their own dedicated role first)
 * if that's what's actually wanted.
 *
 * - Idempotent: no-op if already named "Super Admin" (any casing) or if
 *   the role is shared.
 * - Multi-tenant aware: acts on every `roles` row reached via a matching
 *   `users` row, across companies.
 */
return new class extends Migration
{
    /** Literal super-admin email(s); config('app.dev_email') is folded in at run time. */
    private const SUPER_ADMIN_EMAILS = ['eopeyemi.tv@gmail.com'];

    public function up(): void
    {
        foreach (['users', 'staffs', 'roles'] as $table) {
            if (! Schema::hasTable($table)) {
                Log::warning("rename_super_admin_role: table '{$table}' missing — skipped.");

                return;
            }
        }

        $emails = array_values(array_unique(array_filter(array_merge(
            self::SUPER_ADMIN_EMAILS,
            [config('app.dev_email')],
        ))));

        $userIds = DB::table('users')->whereIn('email', $emails)->pluck('id');
        if ($userIds->isEmpty()) {
            Log::warning('rename_super_admin_role: no users match ' . implode(', ', $emails) . ' — nothing renamed.');

            return;
        }

        $superAdminStaff = DB::table('staffs')
            ->whereIn('user_id', $userIds)
            ->whereNull('deleted_at')
            ->whereNotNull('role_id')
            ->get(['id', 'role_id']);

        if ($superAdminStaff->isEmpty()) {
            Log::warning('rename_super_admin_role: super-admin has no active staff record with a role — nothing renamed.');

            return;
        }

        foreach ($superAdminStaff->pluck('role_id')->unique() as $roleId) {
            $ownStaffIds = $superAdminStaff->where('role_id', $roleId)->pluck('id');

            $sharedWithOthers = DB::table('staffs')
                ->where('role_id', $roleId)
                ->whereNull('deleted_at')
                ->whereNotIn('id', $ownStaffIds)
                ->exists();

            if ($sharedWithOthers) {
                Log::warning("rename_super_admin_role: role #{$roleId} is shared with other active staff — skipped, not renaming.");

                continue;
            }

            $role = Role::withoutGlobalScopes()->find($roleId);
            if (! $role) {
                continue;
            }

            if (strcasecmp(trim($role->role_name), 'Super Admin') === 0) {
                continue;
            }

            $previousName = $role->role_name;
            $role->role_name = 'Super Admin';
            $role->save();

            Log::info("rename_super_admin_role: role #{$roleId} renamed from '{$previousName}' to 'Super Admin'.");
        }
    }

    public function down(): void
    {
        // Intentional no-op — see class docblock. Rename back by hand via
        // the role-permissions UI if ever needed; this migration doesn't
        // track what the previous name was per-environment.
    }
};
