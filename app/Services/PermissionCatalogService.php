<?php

namespace App\Services;

use App\Models\Permission;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Keeps the `permissions` catalog table in sync with what's actually gated
 * in routes/web.php, so staging/production/local can never drift out of
 * sync with each other or with the real route definitions — no seeder to
 * remember to run. Only ever ADDS rows for slugs discovered in route
 * middleware that aren't in the table yet; never touches or removes an
 * existing row, so hand-curated name/description values are preserved.
 */
class PermissionCatalogService
{
    /**
     * Known action-verb vocabulary used to split "module" from "action" when
     * auto-deriving a label for a newly-discovered permission slug. Longer
     * (multi-segment) phrases are listed so they're preferred over a
     * shorter partial match at the same position (e.g. "view_all" over "view").
     */
    private const ACTION_WORDS = [
        'view_audit_logs', 'reset_password', 'export_data', 'view_status',
        'view_profile', 'view_logs', 'view_all',
        'create', 'edit', 'delete', 'view', 'approve', 'reject', 'retire',
        'manage', 'configure', 'initiate', 'post', 'mature', 'generate',
        'assign', 'register', 'upload', 'print', 'reconcile', 'export',
        'active', 'closed',
    ];

    /**
     * Scans every registered route's middleware for `permission:a|b|c`
     * declarations and returns the full, current, deduplicated set of
     * permission slugs actually gating something in the app right now.
     */
    public function slugsFromRoutes(): array
    {
        $slugs = [];

        foreach (Route::getRoutes() as $route) {
            foreach ($route->gatherMiddleware() as $middleware) {
                if (!str_starts_with($middleware, 'permission:')) {
                    continue;
                }

                foreach (explode('|', substr($middleware, strlen('permission:'))) as $slug) {
                    $slug = trim($slug);
                    if ($slug !== '') {
                        $slugs[$slug] = true;
                    }
                }
            }
        }

        return array_keys($slugs);
    }

    /**
     * Inserts a Permission row for any route-declared slug missing from the
     * table. Never updates or deletes an existing row — only fills gaps.
     * Returns the slugs that were newly created (empty if nothing was missing).
     */
    public function reconcile(): array
    {
        $routeSlugs = $this->slugsFromRoutes();
        $existingSlugs = Permission::pluck('value')->all();
        $missing = array_values(array_diff($routeSlugs, $existingSlugs));

        if (empty($missing)) {
            return [];
        }

        $now = now();
        $rows = [];
        foreach ($missing as $slug) {
            [$name, $description] = $this->deriveLabel($slug);
            $rows[] = [
                'name' => $name,
                'description' => $description,
                'value' => $slug,
                'company_id' => null,
                'branch_id' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        // Bulk insert (bypasses fillable/mass-assignment — 'value' isn't in
        // Permission::$fillable, and this is simple flat data with no need
        // for model events).
        Permission::insert($rows);

        return $missing;
    }

    /**
     * Best-effort "Module" / "Module Action Words" label for a slug with no
     * hand-curated row yet — splits at the first recognized action verb,
     * matching the convention already used by existing rows (e.g.
     * "account_settings_edit_branches" -> "Account Settings" / "Account
     * Settings Edit Branches"). Falls back to just the first segment as the
     * module when no known verb is found anywhere in the slug.
     */
    private function deriveLabel(string $slug): array
    {
        $segments = explode('_', $slug);
        $segmentCount = count($segments);
        $moduleEnd = null;

        for ($i = 0; $i < $segmentCount; $i++) {
            $maxLen = min(4, $segmentCount - $i);
            for ($len = $maxLen; $len >= 1; $len--) {
                $candidate = implode('_', array_slice($segments, $i, $len));
                if (in_array($candidate, self::ACTION_WORDS, true)) {
                    $moduleEnd = $i;
                    break 2;
                }
            }
        }

        $moduleSegments = ($moduleEnd !== null && $moduleEnd > 0)
            ? array_slice($segments, 0, $moduleEnd)
            : [$segments[0]];

        $name = Str::title(str_replace('_', ' ', implode(' ', $moduleSegments)));
        $description = Str::title(str_replace('_', ' ', $slug));

        return [$name, $description];
    }
}
