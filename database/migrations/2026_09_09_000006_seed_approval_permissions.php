<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Maker–Checker (dual control) — see docs/maker-checker-plan.md.
 *
 * Permission rows for the approval queue itself, under their own "Maker
 * Checker" module. Deliberately NOT the existing approvals_view_all slug /
 * "Approvals" module: that belongs to the loan-approval screens and is in the
 * Loan Officer starter template (PermissionBlocks), so reusing it would hand
 * every Loan Officer the dual-control queue.
 *
 * Per-action checker permissions (e.g. gl_manual_journal_approve) are NOT
 * seeded here — they are created per action_key when that action is enrolled
 * (Phase 1+), and are also picked up automatically by
 * PermissionCatalogService from the route middleware.
 *
 * Additive-only: a row whose slug already exists is left untouched (never
 * overwritten), so hand-edited names and existing grants survive.
 *
 * Creating these rows does NOT grant them to any role. An admin must attach
 * them to the relevant role(s) via the role-permissions screen.
 */
return new class extends Migration
{
    private array $rows = [
        ['name' => 'Maker Checker', 'description' => 'Maker Checker — View Approval Queue', 'value' => 'maker_checker_view_all'],
        ['name' => 'Maker Checker', 'description' => 'Maker Checker — Approve / Reject', 'value' => 'maker_checker_approve'],
    ];

    public function up(): void
    {
        foreach ($this->rows as $row) {
            if (DB::table('permissions')->where('value', $row['value'])->exists()) {
                continue;
            }

            DB::table('permissions')->insert($row + ['created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        // Additive-only: rows may already be granted to roles via role_permissions.
    }
};
