<?php

namespace Tests\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * A complete, ready-to-post tenant for regression tests: company (with a
 * business date), branch, a staff user, the chart of accounts the ledger posts
 * to, the savings / target-savings / fixed-deposit products, and a GL mapping
 * for each product.
 *
 *   $t = Tenant::create();
 *   $this->actingAs($t->user);
 *   $borrowerId = $t->borrower();
 *   $savingsId  = $t->savings($borrowerId, balance: 5000);
 *
 * Rows are inserted with the query builder, not Eloquent, so model events and
 * balance guards never fire while the fixture is being built — tests then
 * exercise the real code paths against it. Every id is unique per call, so two
 * tenants can coexist in one test (useful for multi-tenancy checks).
 */
final class Tenant
{
    public int $companyId;
    public int $branchId;
    public int $roleId;
    public int $staffId;
    public User $user;
    public string $businessDate;

    /** GL code => chart_of_accounts.id */
    public array $gl = [];

    /** product name => savings_products.id */
    public array $products = [];

    /** savings_products.id => account_gl_mappings.id */
    public array $glMappings = [];

    /** code => [name, group (6 Income, 7 Expense, 8 Asset, 9 Liability, 10 Capital), account_types.id] */
    public const GL = [
        '10100001' => ['Cash and Bank', 8, 14],
        '10200001' => ['Overdrafts and Advances', 8, 17],
        '20100001' => ['Savings Control — Rex Channels', 9, 49],
        '20100002' => ['Savings Control — RexBiz', 9, 49],
        '20100003' => ['Savings Control — Rex Merchants', 9, 49],
        '20100004' => ['Target Savings Control', 9, 49],
        '20100005' => ['Fixed Deposit Control', 9, 49],
        '20200001' => ['Interest Payable', 9, 57],
        '20300001' => ['Withholding Tax Payable', 9, 53],
        '20400001' => ['Internal Transfer Suspense', 9, 57],
        '20400002' => ['Outward Transfer Suspense', 9, 57],
        '99999999' => ['Migration GL', 9, 51],
        '40100001' => ['Fees Income', 6, 63],
        '40200001' => ['COT Income', 6, 62],
        '40300001' => ['Penalty Income', 6, 65],
        '50100001' => ['Interest Expense', 7, 40],
    ];

    /** product name => [account_type, mapping product_type, control GL code] */
    public const PRODUCTS = [
        'Rex Channels' => ['savings', 'savings', '20100001'],
        'RexBiz' => ['savings', 'savings', '20100002'],
        'Rex Merchants' => ['savings', 'savings', '20100003'],
        'Target Savings' => ['target_savings', 'target_savings', '20100004'],
        'Fixed Deposit' => ['fixed_deposit', 'fixed_deposit', '20100005'],
    ];

    public static function create(array $company = [], ?string $businessDate = null, string $roleName = 'Super Admin'): self
    {
        $t = new self();
        $now = now();
        $t->businessDate = $businessDate ?? $now->toDateString();

        $t->companyId = DB::table('companies')->insertGetId(array_merge([
            'company_name' => 'Regression Co '.Str::random(6),
            'country' => 'NG',
            'timezone' => 'Africa/Lagos',
            'currency' => 'NGN',
            'date_format' => 'Y-m-d',
            'decimal_separator' => '.',
            'business_date' => $t->businessDate,
            'is_business_open' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ], $company));

        $t->branchId = DB::table('branches')->insertGetId([
            'branch_name' => 'Head Office',
            'financial_year_start_day' => 1,
            'financial_year_start_month' => 1,
            'accrual_or_cash_based_accounting' => 'accrual',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('companies')->where('id', $t->companyId)->update(['active_branch_id' => $t->branchId]);

        $t->roleId = DB::table('roles')->insertGetId([
            'company_id' => $t->companyId,
            'role_name' => $roleName,
            'permissions' => '',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $t->user = new User([
            'first_name' => 'Regression',
            'last_name' => 'Staff',
            'email' => 'regression+'.Str::random(10).'@example.test',
            'company_id' => $t->companyId,
        ]);
        $t->user->password = bcrypt('secret');
        $t->user->branch_id = $t->branchId;
        $t->user->save();

        $t->staffId = DB::table('staffs')->insertGetId([
            'company_id' => $t->companyId,
            'branch_id' => $t->branchId,
            'first_name' => 'Regression',
            'last_name' => 'Staff',
            'email' => $t->user->email,
            'role_id' => $t->roleId,
            'user_id' => $t->user->id,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach (self::GL as $code => [$name, $group, $type]) {
            $t->gl[$code] = DB::table('chart_of_accounts')->insertGetId([
                'company_id' => $t->companyId,
                'branch_id' => $t->branchId,
                'code' => $code,
                'name' => $name,
                'type' => $type,
                'group' => $group,
                'cash_flow_type' => 2,
                'status' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        foreach (self::PRODUCTS as $name => [$accountType, $mappingType, $controlCode]) {
            $productId = DB::table('savings_products')->insertGetId([
                'company_id' => $t->companyId,
                'branch_id' => $t->branchId,
                'product_name' => $name,
                'account_type' => $accountType,
                'interest_rate_per_annum' => 0,
                'withholding_tax_rate' => 10,
                'cot_rate' => 0,
                'penalty_rate' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $t->products[$name] = $productId;

            $t->glMappings[$productId] = DB::table('account_gl_mappings')->insertGetId([
                'company_id' => $t->companyId,
                'branch_id' => $t->branchId,
                'product_type' => $mappingType,
                'product_id' => $productId,
                'control_gl' => $t->gl[$controlCode],
                'bank_gl' => (string) $t->gl['10100001'],
                'internal_transfer_suspense_gl' => $t->gl['20400001'],
                'outward_transfer_suspense_gl' => $t->gl['20400002'],
                'fees_gl' => $t->gl['40100001'],
                'fees_income_gl' => $t->gl['40100001'],
                'interest_expense_gl' => $t->gl['50100001'],
                'interest_payable_gl' => $t->gl['20200001'],
                'overdraft_gl' => $t->gl['10200001'],
                'wht_gl' => $t->gl['20300001'],
                'cot_income_gl' => $t->gl['40200001'],
                'penalty_gl' => $t->gl['40300001'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return $t;
    }

    public function borrower(array $attributes = []): int
    {
        return DB::table('borrowers')->insertGetId(array_merge([
            'first_name' => 'Test',
            'last_name' => 'Customer',
            'unique_number' => (string) random_int(1_000_000_000, 1_999_999_999),
            'email' => 'customer+'.Str::random(10).'@example.test',
            'phone' => '080'.random_int(10_000_000, 99_999_999),
            'kyc_tier' => 3,
            'company_id' => $this->companyId,
            'branch_id' => $this->branchId,
            'created_at' => now(),
            'updated_at' => now(),
        ], $attributes));
    }

    /**
     * A savings account. The opening balance is written directly (no ledger
     * posting), so start tests that check GL parity from balance 0 and fund the
     * account through the ledger instead.
     */
    public function savings(int $borrowerId, string $product = 'Rex Channels', float $balance = 0, array $attributes = []): int
    {
        return DB::table('savings')->insertGetId(array_merge([
            'company_id' => $this->companyId,
            'branch_id' => $this->branchId,
            'borrower_id' => $borrowerId,
            'staff_id' => $this->staffId,
            'savings_product_id' => $this->products[$product],
            'account_number' => (string) random_int(2_000_000_000, 2_999_999_999),
            'account_name' => 'Test Customer',
            'account_type' => 'individual',
            'available_balance' => $balance,
            'ledger_balance' => $balance,
            'overdraft_balance' => 0,
            'overdraft_fees' => 0,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ], $attributes));
    }

    public function controlGlFor(string $product): int
    {
        return $this->gl[self::PRODUCTS[$product][2]];
    }

    /** code => [name, group, account_types.id] for a loan product's GLs. */
    public const LOAN_GL = [
        '10300001' => ['Loan Portfolio', 8, 17],
        '10300002' => ['Interest Receivable', 8, 17],
        '10300003' => ['Principal Overdue', 8, 17],
        '10300004' => ['Interest Overdue', 8, 17],
        '10300005' => ['Loan Loss Provision', 8, 17],
        '40400001' => ['Loan Interest Income', 6, 63],
        '40400002' => ['Loan Fee Income', 6, 63],
        '50200001' => ['Loan Provision Expense', 7, 40],
    ];

    /**
     * A loan product with the chart of accounts its journals post to, and the GL mapping
     * that points at them. Returns the loan product id.
     */
    public function loanProduct(string $name = 'Personal Loan'): int
    {
        $now = now();

        foreach (self::LOAN_GL as $code => [$glName, $group, $type]) {
            $this->gl[$code] ??= DB::table('chart_of_accounts')->insertGetId([
                'company_id' => $this->companyId,
                'branch_id' => $this->branchId,
                'code' => $code,
                'name' => $glName,
                'type' => $type,
                'group' => $group,
                'cash_flow_type' => 2,
                'status' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $productId = DB::table('loan_products')->insertGetId([
            'company_id' => $this->companyId,
            'branch_id' => $this->branchId,
            'loan_product_name' => $name,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('account_gl_mappings')->insert([
            'company_id' => $this->companyId,
            'branch_id' => $this->branchId,
            'product_type' => 'loan',
            'product_id' => $productId,
            'control_gl' => $this->gl['10300001'],
            'bank_gl' => (string) $this->gl['10100001'],
            'interest_receivable_gl' => $this->gl['10300002'],
            'principal_overdue_gl' => $this->gl['10300003'],
            'interest_overdue_gl' => $this->gl['10300004'],
            'provision_loan_loss_gl' => $this->gl['10300005'],
            'interest_income_gl' => $this->gl['40400001'],
            'fees_gl' => $this->gl['40400002'],
            'fees_income_gl' => $this->gl['40400002'],
            'provision_expense_gl' => $this->gl['50200001'],
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $productId;
    }

    /**
     * The GLs month-end loan provisioning posts to, under the codes config('eod.provisioning.*')
     * names. Returns code => chart_of_accounts.id.
     */
    public function provisioningGl(): array
    {
        $now = now();
        $codes = [
            config('eod.provisioning.general_gl_code') => ['General Loan Loss Provision', 9, 57],
            config('eod.provisioning.specific_gl_code') => ['Specific Loan Loss Provision', 9, 57],
            config('eod.provisioning.expense_gl_code') => ['Provision Expense', 7, 40],
        ];

        foreach ($codes as $code => [$name, $group, $type]) {
            $this->gl[$code] ??= DB::table('chart_of_accounts')->insertGetId([
                'company_id' => $this->companyId, 'branch_id' => $this->branchId, 'code' => $code, 'name' => $name,
                'type' => $type, 'group' => $group, 'cash_flow_type' => 2, 'status' => 1, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        return array_intersect_key($this->gl, $codes);
    }
}
