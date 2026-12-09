<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use App\Scopes\CompanyScope;
use App\Services\AuditLogService;
use App\Services\PermissionCatalogService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Grant every permission to a user, by email — the reusable version of the
 * 2026_09_10_000002_grant_all_permissions_to_super_admin migration.
 *
 *   php artisan permissions:grant-all someone@example.com            # dry run
 *   php artisan permissions:grant-all someone@example.com --apply
 *   php artisan permissions:grant-all someone@example.com --company=9 --apply
 *
 * Permissions in RexCore are held by a ROLE (the role_permissions pivot behind
 * Role::permissions() / Staff::hasPermission()). This attaches ALL permission
 * rows to whatever role(s) the user's active staff record(s) point at, via
 * syncWithoutDetaching() — the same relation the admin UI uses; nothing
 * existing is removed.
 *
 * ⚠️  If that role is shared with other staff, they are elevated too. Use a
 * dedicated role for the grantee if that matters.
 */
class GrantAllPermissions extends Command
{
    protected $signature = 'permissions:grant-all
        {email : The user account to grant every permission to}
        {--company= : Limit to the matching user in this company id}
        {--apply : Actually write (default: dry run)}';

    protected $description = "Grant every permission to a user (by email) via their staff role(s)";

    public function handle(PermissionCatalogService $catalog, AuditLogService $audit): int
    {
        $email = trim((string) $this->argument('email'));
        $apply = (bool) $this->option('apply');
        $companyOpt = $this->option('company');

        if ($email === '') {
            $this->error('An email is required.');

            return self::INVALID;
        }

        // Make sure every route-gated permission slug exists before granting.
        try {
            $catalog->reconcile();
        } catch (\Throwable $e) {
            $this->warn('Permission catalog reconcile skipped: ' . $e->getMessage());
        }

        $users = User::withoutGlobalScopes()
            ->where('email', $email)
            ->when($companyOpt, fn ($q) => $q->where('company_id', (int) $companyOpt))
            ->get();

        if ($users->isEmpty()) {
            $this->error("No user found with email {$email}" . ($companyOpt ? " in company {$companyOpt}" : '') . '.');

            return self::FAILURE;
        }

        $roleIds = DB::table('staffs')
            ->whereIn('user_id', $users->pluck('id'))
            ->whereNull('deleted_at')
            ->whereNotNull('role_id')
            ->pluck('role_id')
            ->unique()
            ->values();

        if ($roleIds->isEmpty()) {
            $this->error("{$email} has no active staff record with a role. Set up the staff + role first, then re-run.");

            return self::FAILURE;
        }

        $allPermissionIds = DB::table('permissions')->pluck('id');
        $this->info(($apply ? 'APPLY' : 'DRY RUN') . " — {$allPermissionIds->count()} permissions, user(s): {$users->pluck('id')->implode(', ')}");

        $rows = [];

        Role::withoutGlobalScope(CompanyScope::class)
            ->whereIn('id', $roleIds)
            ->get()
            ->each(function (Role $role) use ($allPermissionIds, $apply, $audit, $email, &$rows) {
                $before = $role->permissions()->count();
                $missing = $allPermissionIds->diff($role->permissions()->pluck('permissions.id'));

                if ($apply && $missing->isNotEmpty()) {
                    DB::transaction(function () use ($role, $allPermissionIds, $audit, $email, $missing) {
                        $role->permissions()->syncWithoutDetaching($allPermissionIds->all());

                        $audit->log([
                            'user_type'    => 'system',
                            'action'       => 'permissions_grant_all',
                            'category'     => 'staff',
                            'severity'     => 'critical',
                            'company_id'   => $role->company_id,
                            'message'      => "Granted all permissions to {$email} via role #{$role->id} ({$role->role_name}) — +{$missing->count()}",
                            'subject_type' => Role::class,
                            'subject_id'   => $role->id,
                            'meta'         => ['email' => $email, 'added_permission_ids' => $missing->values()->all(), 'origin' => 'console'],
                        ]);
                    });
                }

                $rows[] = [
                    $role->id,
                    $role->company_id,
                    $role->role_name,
                    $before,
                    $missing->isEmpty() ? 'already complete' : ($apply ? "granted (+{$missing->count()})" : "would grant (+{$missing->count()})"),
                    $before + ($apply ? $missing->count() : 0),
                ];
            });

        $this->table(['Role ID', 'Company', 'Role Name', 'Before', 'Action', 'After'], $rows);

        if (! $apply) {
            $this->comment('Dry run — nothing written. Re-run with --apply to grant.');
        }

        return self::SUCCESS;
    }
}
