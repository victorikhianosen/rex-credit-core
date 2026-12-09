<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * SavingsController::view_savings_account() has checked these 6 slugs via
 * $staff->hasPermission() directly in controller code (to show/hide the
 * Edit/Delete/Close/Add Transaction/Regenerate/View Statement controls on
 * the savings account detail page) since before this migration — but never
 * via `permission:` route middleware, which is the only thing
 * PermissionCatalogService::reconcile() scans to auto-populate this table.
 * So these were never in `permissions` at all: not just "hard to find on
 * the role-assignment page" — hasPermission() can never match a slug with
 * no row to begin with, so every one of these controls has been invisible
 * to every role, including admin roles with every other savings permission.
 *
 * delete_savings_account is new: the Delete link has been in the blade
 * (view_savings_account.blade.php) since it was written, but the
 * controller never computed $canDeleteSavings at all until this same
 * change — completing what was clearly the original intent, parity with
 * the other 5.
 *
 * The underlying routes (/savings/delete_savings,
 * /savings/add_savings_account_branch, /savings/close_savings,
 * /savings_transactions/add_transaction,
 * /savings/{id}/regenerate-account-number,
 * /savings/generate_savings_statement) are separately gated by
 * savings_accounts_active / savings_accounts_closed /
 * savings_transactions_active — unaffected by this migration. These 6 are
 * strictly an extra, page-level layer on top of that; grant them alongside
 * the matching route permission for a role to see the button at all.
 *
 * Same shape/convention as the other seed-permission migrations this repo
 * uses (2026_09_10_000001, 2026_09_11_000001) — data-only, idempotent
 * (updateOrInsert by value), hasTable-guarded.
 */
return new class extends Migration
{
    private array $rows = [
        ['name' => 'Savings Accounts', 'description' => 'Savings Accounts — Edit (account detail page)',              'value' => 'edit_savings_account'],
        ['name' => 'Savings Accounts', 'description' => 'Savings Accounts — Delete (account detail page)',            'value' => 'delete_savings_account'],
        ['name' => 'Savings Accounts', 'description' => 'Savings Accounts — Close (account detail page)',             'value' => 'close_savings_account'],
        ['name' => 'Savings Accounts', 'description' => 'Savings Accounts — Regenerate Account Number',               'value' => 'regenerate_savings_account_number'],
        ['name' => 'Savings Accounts', 'description' => 'Savings Accounts — View Statement (account detail page)',    'value' => 'view_savings_statement'],
        ['name' => 'Savings Transactions', 'description' => 'Savings Transactions — Add (account detail page)',       'value' => 'add_savings_transaction'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        foreach ($this->rows as $row) {
            DB::table('permissions')->updateOrInsert(
                ['value' => $row['value']],
                $row + ['created_at' => now(), 'updated_at' => now()]
            );
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        $values = array_column($this->rows, 'value');

        if (Schema::hasTable('role_permissions')) {
            DB::table('role_permissions')
                ->whereIn('permission_id', DB::table('permissions')->whereIn('value', $values)->pluck('id'))
                ->delete();
        }

        DB::table('permissions')->whereIn('value', $values)->delete();
    }
};
