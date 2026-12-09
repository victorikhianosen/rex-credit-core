<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Dedicated permission for the new "Business" tab on the borrower edit page
 * (linking a borrower to a business + propagating business_id onto their
 * terminals / savings sub-accounts). Deliberately separate from
 * borrowers_edit — it has a wider blast radius (reassigns business ownership,
 * savings/terminal linkage) than editing a borrower's own contact fields.
 *
 * Same shape/convention as 2026_09_10_000001_seed_destructive_action_permissions
 * — data-only, idempotent (updateOrInsert by value), hasTable-guarded so it's
 * safe on both the rexcore and rexmobileapp copies of this migration table.
 *
 * ⚠️  Creating this row does NOT grant it to any role — an admin must attach
 * it to whichever role(s) should be able to link borrowers to businesses.
 */
return new class extends Migration
{
    private array $row = [
        'name'        => 'Borrowers',
        'description' => 'Borrowers — Link to Business',
        'value'       => 'borrowers_link_business',
    ];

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
