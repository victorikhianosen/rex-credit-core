<?php

namespace App\Console\Commands;

use App\Models\Permission;
use App\Models\Role;
use App\Support\PermissionBlocks;
use Illuminate\Console\Command;

/**
 * Applies the PermissionBlocks starter templates to real Role rows, matched
 * by role_name (not id — ids differ per company/environment). This is the
 * "replicate on staging/production" mechanism for the permission system:
 * the templates are version-controlled code, and running this same command
 * against any environment's DB produces the same result there, without any
 * manual per-environment seeding.
 *
 * Non-destructive by default: a role with existing grants is left alone
 * unless --top-up is passed, in which case only *missing* template
 * permissions are added — nothing already granted is ever removed. A role
 * whose role_name isn't a known archetype (Role::$roles) is skipped and
 * reported, since there's no template to apply.
 */
class BackfillRolePermissions extends Command
{
    protected $signature = 'permissions:backfill-roles {--dry-run} {--top-up}';

    protected $description = 'Apply PermissionBlocks starter templates to roles with no (or incomplete) permission grants';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $topUp = (bool) $this->option('top-up');

        $slugToId = Permission::pluck('id', 'value');
        $rows = [];

        // Note: `roles` has its own real `permissions` column (legacy, unrelated
        // to the role_permissions pivot), which shadows the permissions()
        // relation on property access — so this must call ->permissions()
        // explicitly everywhere below rather than reading $role->permissions.
        Role::withoutGlobalScope(\App\Scopes\CompanyScope::class)
            ->get()
            ->each(function (Role $role) use ($slugToId, $dryRun, $topUp, &$rows) {
                $templateSlugs = PermissionBlocks::slugsFor($role->role_name ?? '');
                $currentIds = $role->permissions()->pluck('permissions.id');
                $before = $currentIds->count();

                if (empty($templateSlugs)) {
                    $rows[] = [$role->id, $role->company_id, $role->role_name, $before, 'skipped (no template)', $before];
                    return;
                }

                $templateIds = collect($templateSlugs)
                    ->map(fn ($slug) => $slugToId->get($slug))
                    ->filter()
                    ->values();

                if ($before > 0 && !$topUp) {
                    $rows[] = [$role->id, $role->company_id, $role->role_name, $before, 'skipped (has grants, use --top-up)', $before];
                    return;
                }

                $missingIds = $templateIds->diff($currentIds);

                if ($missingIds->isEmpty()) {
                    $rows[] = [$role->id, $role->company_id, $role->role_name, $before, 'already complete', $before];
                    return;
                }

                if (!$dryRun) {
                    $role->permissions()->syncWithoutDetaching($missingIds->all());
                }

                $action = $before === 0 ? 'applied template' : 'topped up';
                $rows[] = [$role->id, $role->company_id, $role->role_name, $before, "{$action} (+{$missingIds->count()})", $before + $missingIds->count()];
            });

        $this->table(['Role ID', 'Company ID', 'Role Name', 'Before', 'Action', 'After'], $rows);

        if ($dryRun) {
            $this->info('Dry run — no changes were persisted. Re-run without --dry-run to apply.');
        }

        return self::SUCCESS;
    }
}
