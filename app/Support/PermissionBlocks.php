<?php

namespace App\Support;

use App\Models\Permission;

/**
 * Curated "starter pack" permission bundles, one per role archetype in
 * Role::$roles. This is the single, version-controlled source of truth for
 * "what should a fresh Loan Officer/Teller/etc. role be granted" — it ships
 * with the code (git push -> staging/production deploy) so every environment
 * gets the exact same defaults with no manual seeding step.
 *
 * A template is expressed as whole permission "modules" (the Permission
 * `name` column — matches the grouping already shown on the role-permissions
 * page) plus a handful of individual cross-module `extra` slugs. Resolution
 * to permission IDs happens at read time against the live `permissions`
 * table, so it automatically picks up any new permissions
 * PermissionCatalogService adds to a module later — no need to edit this
 * file every time a new route gate is added.
 *
 * These are sensible defaults, not gospel — tune the arrays below to match
 * how a given company actually wants each role scoped. Applying a template
 * on the role-permissions page only pre-checks boxes; nothing is saved until
 * the admin reviews and hits Submit.
 */
class PermissionBlocks
{
    /**
     * role_name => ['modules' => [...whole modules...], 'extra' => [...individual slugs...]]
     */
    private const TEMPLATES = [
        'Admin' => [
            'modules' => '*', // every module, in full
            'extra' => [],
        ],
        'Loan Officer' => [
            'modules' => ['Loans', 'Loan Products', 'Repayments', 'Borrowers', 'Borrower Groups', 'Collections', 'Collateral', 'Calendar', 'Files'],
            'extra' => ['savings_accounts_active', 'reports_generate_loan_report', 'approvals_view_all'],
        ],
        'Sales Department' => [
            'modules' => ['Borrowers', 'Borrower Groups', 'Loans', 'Calendar', 'Files'],
            'extra' => ['reports_generate_loan_report'],
        ],
        'Sales Department Manager' => [
            'modules' => ['Borrowers', 'Borrower Groups', 'Loans', 'Calendar', 'Files', 'Approvals', 'Reports'],
            'extra' => ['staff_view_all'],
        ],
        'Credit Department' => [
            'modules' => ['Loans', 'Loan Products', 'Collateral', 'Borrowers', 'Approvals', 'Reports'],
            'extra' => ['chart_of_accounts_view_all'],
        ],
        'Credit Manager' => [
            'modules' => ['Loans', 'Loan Products', 'Collateral', 'Borrowers', 'Approvals', 'Reports', 'Staff Roles'],
            'extra' => ['staff_view_all'],
        ],
        'Operations Department' => [
            'modules' => ['Savings Accounts', 'Savings Products', 'Savings Transactions', 'Fixed Deposits', 'Treasury Bills', 'Inter Bank Transfers', 'Expenses', 'Files'],
            'extra' => ['borrowers_reset_device', 'borrowers_view_otp', 'businesses_approve_override'],
        ],
        'Operations Manager' => [
            'modules' => ['Savings Accounts', 'Savings Products', 'Savings Transactions', 'Fixed Deposits', 'Treasury Bills', 'Inter Bank Transfers', 'Expenses', 'Files', 'Approvals', 'Reports', 'Journals', 'Chart Of Accounts', 'Trial Balance'],
            'extra' => ['borrowers_reset_device', 'borrowers_view_otp', 'businesses_approve_override'],
        ],
        'Audit Department' => [
            'modules' => ['Reports', 'Trial Balance', 'Transaction Monitor'],
            'extra' => ['staff_view_audit_logs', 'journals_view_all', 'journals_view', 'chart_of_accounts_view_all'],
        ],
        'Branch Manager' => [
            'modules' => ['Borrowers', 'Loans', 'Savings Accounts', 'Savings Transactions', 'Staff', 'Approvals', 'Reports', 'Branches', 'Collections', 'Calendar', 'Files', 'Expenses'],
            'extra' => [],
        ],
        'Teller' => [
            'modules' => ['Savings Transactions', 'Savings Accounts', 'Files', 'Calendar'],
            'extra' => ['borrowers_view', 'borrowers_view_profile', 'loans_view_all'],
        ],
        'Collector' => [
            'modules' => ['Collections', 'Calendar', 'Files'],
            'extra' => ['borrowers_view', 'loans_view_all', 'repayments_current_loans', 'repayments_open_loans'],
        ],
    ];

    /**
     * @return array<string> The permission `value` slugs for a given role's starter template.
     *                       Empty array if the role name isn't a known archetype.
     */
    public static function slugsFor(string $roleName): array
    {
        $template = self::TEMPLATES[$roleName] ?? null;
        if ($template === null) {
            return [];
        }

        if ($template['modules'] === '*') {
            $moduleSlugs = Permission::where('value', '!=', 'records_delete')->pluck('value')->all();
        } else {
            $moduleSlugs = Permission::whereIn('name', $template['modules'])->pluck('value')->all();
        }

        return array_values(array_unique(array_merge($moduleSlugs, $template['extra'])));
    }

    /**
     * @return array<string, array<string>> role_name => slugs, for every known archetype.
     */
    public static function all(): array
    {
        $result = [];
        foreach (array_keys(self::TEMPLATES) as $roleName) {
            $result[$roleName] = self::slugsFor($roleName);
        }
        return $result;
    }

    public static function knownRoleNames(): array
    {
        return array_keys(self::TEMPLATES);
    }
}
