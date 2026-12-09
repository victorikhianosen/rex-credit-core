<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Dedicated permission slugs for privileged writes that were previously gated
 * by a *read* / *list* permission (pre-VAPT review). routes/web.php now points
 * the affected routes at these slugs instead.
 *
 * Same shape/convention as the Watchlist / Fraud Review permission rows
 * (name = module — must match the grouping already on the role-permissions
 * page — description = human label, value = the slug Staff::hasPermission()
 * checks). Data-only, idempotent (updateOrInsert by value) — safe on both the
 * rexcore and rexmobileapp copies of this migration table.
 *
 * ⚠️  Creating these rows does NOT grant them to any role. Staff who currently
 * perform these actions (via borrowers_view / loans_processing_loans /
 * savings_transactions_active / fixed_deposits_* / treasury_bills_view_all /
 * account_settings_edit_company_info) will LOSE access until an admin attaches
 * the new permission to the appropriate role(s). That re-grant is the point —
 * e.g. "can view a borrower" should no longer imply "can override their KYC
 * tier".
 */
return new class extends Migration
{
    private array $rows = [
        // ── Borrowers / KYC review ──────────────────────────────────────────
        ['name' => 'Borrowers', 'description' => 'Borrowers — KYC Review Manage (status / role)', 'value' => 'borrowers_kyc_review_manage'],
        ['name' => 'Borrowers', 'description' => 'Borrowers — Override KYC Tier',                  'value' => 'borrowers_kyc_tier_override'],
        ['name' => 'Borrowers', 'description' => 'Borrowers — Manage PND (post-no-debit)',         'value' => 'borrowers_pnd_manage'],
        ['name' => 'Borrowers', 'description' => 'Borrowers — Reveal BVN / NIN',                   'value' => 'borrowers_reveal_identity'],
        ['name' => 'Borrowers', 'description' => 'Borrowers — Send Password Reset Link',           'value' => 'borrowers_send_password_reset'],

        // ── Loans ──────────────────────────────────────────────────────────
        ['name' => 'Loans', 'description' => 'Loans — Delete Loan',          'value' => 'loans_delete'],
        ['name' => 'Loans', 'description' => 'Loans — Delete Loan Files',    'value' => 'loans_delete_files'],
        ['name' => 'Loans', 'description' => 'Loans — Delete Loan Comments', 'value' => 'loans_delete_comments'],

        // ── Savings transactions ───────────────────────────────────────────
        ['name' => 'Savings Transactions', 'description' => 'Savings Transactions — Bulk Delete', 'value' => 'savings_transactions_bulk_delete'],

        // ── Term products — early liquidation ──────────────────────────────
        ['name' => 'Fixed Deposits', 'description' => 'Fixed Deposits — Liquidate (early exit)', 'value' => 'fixed_deposits_liquidate'],
        ['name' => 'Treasury Bills', 'description' => 'Treasury Bills — Liquidate (early exit)',  'value' => 'treasury_bills_liquidate'],

        // ── System ─────────────────────────────────────────────────────────
        ['name' => 'System', 'description' => 'System — Factory Reset', 'value' => 'system_factory_reset'],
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
