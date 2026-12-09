<?php

use App\Models\Role;
use App\Services\PermissionCatalogService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Grant every permission to the super-admin account (eopeyemi.tv@gmail.com)
 * so that account can then administer roles/permissions for everyone else
 * from the role-permissions screen (which itself needs
 * staff_roles_assign_permissions, staff_roles_edit, etc.).
 *
 * Permissions in RexCore are granted through a ROLE — the `role_permissions`
 * pivot behind Role::permissions() / Staff::hasPermission(). This migration
 * attaches ALL permission rows to whatever role(s) the super-admin's staff
 * record(s) already point at, using the same relation the admin UI uses
 * (syncWithoutDetaching), so nothing existing is disturbed.
 *
 * - Idempotent: re-running attaches only what's missing.
 * - Data-only; safe on the shared banker2 DB (rexcore + rexmobileapp both run
 *   the migration table). No hasTable() guard needed.
 * - Multi-tenant aware: acts on every `users` row with this email.
 * - Reconciles the permission catalog from routes first, so "all permissions"
 *   includes every route-gated slug, not just what's been seeded.
 *
 * down() is a deliberate no-op — stripping permissions from an admin's role on
 * a rollback is more dangerous than leaving the grant. Walk it back via the
 * role-permissions UI if ever needed.
 */
return new class extends Migration
{
    /** Literal super-admin email(s); config('app.dev_email') is folded in at run time. */
    private const SUPER_ADMIN_EMAILS = ['eopeyemi.tv@gmail.com'];

    public function up(): void
    {
        // RBAC plumbing must be present. If it isn't, this DB isn't ready for
        // a permission grant — skip rather than abort the whole migration run.
        foreach (['users', 'staffs', 'roles', 'role_permissions', 'permissions'] as $table) {
            if (! Schema::hasTable($table)) {
                Log::warning("grant_all_permissions_to_super_admin: table '{$table}' missing — skipped.");

                return;
            }
        }

        // 1. Make sure every permission slug gated in routes/web.php exists.
        try {
            app(PermissionCatalogService::class)->reconcile();
        } catch (\Throwable $e) {
            Log::warning('grant_all_permissions_to_super_admin: catalog reconcile skipped — ' . $e->getMessage());
        }

        $emails = array_values(array_unique(array_filter(array_merge(
            self::SUPER_ADMIN_EMAILS,
            [config('app.dev_email')],
        ))));

        // 2. Resolve the super-admin user(s).
        $userIds = DB::table('users')->whereIn('email', $emails)->pluck('id');
        if ($userIds->isEmpty()) {
            Log::warning('grant_all_permissions_to_super_admin: no users match ' . implode(', ', $emails) . ' — nothing granted.');

            return;
        }

        // 3. Their role(s) — permissions are attached to the role, not the user.
        $roleIds = DB::table('staffs')
            ->whereIn('user_id', $userIds)
            ->whereNull('deleted_at')
            ->whereNotNull('role_id')
            ->pluck('role_id')
            ->unique()
            ->values();

        if ($roleIds->isEmpty()) {
            Log::warning('grant_all_permissions_to_super_admin: super-admin has no active staff record with a role. Create the staff+role in the admin, then re-run this migration.');

            return;
        }

        // 4. Attach every permission to each of those roles.
        $allPermissionIds = DB::table('permissions')->pluck('id')->all();

        Role::withoutGlobalScopes()
            ->whereIn('id', $roleIds)
            ->get()
            ->each(function (Role $role) use ($allPermissionIds) {
                $role->permissions()->syncWithoutDetaching($allPermissionIds);
            });

        Log::info(sprintf(
            'grant_all_permissions_to_super_admin: granted all %d permissions to role(s) [%s] for %s',
            count($allPermissionIds),
            $roleIds->implode(', '),
            implode(', ', $emails),
        ));
    }

    public function down(): void
    {
        // Intentional no-op — see class docblock.
    }
};
