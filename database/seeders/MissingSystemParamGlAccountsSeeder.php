<?php

namespace Database\Seeders;

use App\Models\ChartOfAccount;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Creates the Chart of Accounts entries needed to link up the outward-transfer,
 * inward-transfer, and card-purchase keys added to SystemParamSeeder — these GLs
 * didn't exist yet under company 7, so the corresponding system_params rows had
 * nothing to point at.
 *
 * Note: commission_expense_support_staff_gl and commission_expense_business_development_gl
 * intentionally share the same GL code (50050072) — a single COA row is created for it.
 *
 * Run for all companies : php artisan db:seed --class=MissingSystemParamGlAccountsSeeder
 * Run for one company   : MissingSystemParamGlAccountsSeeder::seedForCompany($companyId, $branchId)
 *
 * Safe to re-run — only creates a code that's missing for that company; never
 * touches an existing account's balance or attributes.
 */
class MissingSystemParamGlAccountsSeeder extends Seeder
{
    private static array $accounts = [
        // ── Income (type=10 Current Asset bucket used by this chart, group=6 Income) ──
        ['code' => '40060042', 'name' => 'Card Purchase Fee Income - NIBSS'],
        ['code' => '40060043', 'name' => 'Card Purchase Fee Income - Interswitch'],
        ['code' => '40060044', 'name' => 'Fee Income - Inward NIP (Rex POS)'],
        ['code' => '40060045', 'name' => 'Fee Income - Inward NIP (Rex App)'],
        ['code' => '40060046', 'name' => 'Fee Income - Outward NIP (Rex App)'],
        ['code' => '40060047', 'name' => 'Fee Income - Outward NIP (Rex POS)'],
        ['code' => '40060048', 'name' => 'Fee Income - Outward CIP (Rex App)'],
        ['code' => '40060049', 'name' => 'Fee Income - Outward CIP (Rex POS)'],

        // ── Expense (group=7) ───────────────────────────────────────────────────
        ['code' => '50050072', 'name' => 'E-TRXN Commission Expense'],

        // ── Liability (group=9) ─────────────────────────────────────────────────
        ['code' => '20070028', 'name' => 'Commission Payable - Business Development'],
        ['code' => '20070029', 'name' => 'Commission Payable - Support Staff'],
        ['code' => '20070030', 'name' => 'Card Purchase - Interswitch Payable'],

        // ── Asset (group=8) ─────────────────────────────────────────────────────
        ['code' => '10120038', 'name' => 'Card Purchase - NIBSS Fee Income Receivable'],
    ];

    private const GROUP_BY_PREFIX = [
        '4006' => ['type' => '10', 'group' => '6'], // Income
        '5005' => ['type' => '10', 'group' => '7'], // Expense
        '2007' => ['type' => '10', 'group' => '9'], // Liability
        '1012' => ['type' => '10', 'group' => '8'], // Asset
    ];

    public function run(): void
    {
        $companies = DB::table('companies')->pluck('id');

        foreach ($companies as $companyId) {
            static::seedForCompany((int) $companyId, 1);
        }
    }

    public static function seedForCompany(int $companyId, int $branchId = 1): void
    {
        foreach (static::$accounts as $account) {
            $exists = ChartOfAccount::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->where('code', $account['code'])
                ->exists();

            if ($exists) {
                continue;
            }

            $classification = self::GROUP_BY_PREFIX[substr($account['code'], 0, 4)];

            ChartOfAccount::withoutGlobalScopes()->create([
                'company_id'     => $companyId,
                'branch_id'      => $branchId,
                'branch_ids'     => (string) $branchId,
                'code'           => $account['code'],
                'name'           => $account['name'],
                'type'           => $classification['type'],
                'group'          => $classification['group'],
                'cash_flow_type' => '2',
                'status'         => 'editable',
                'bring_forward'  => 'yes',
                'debit_balance'  => 0.00,
                'credit_balance' => 0.00,
            ]);
        }
    }
}
