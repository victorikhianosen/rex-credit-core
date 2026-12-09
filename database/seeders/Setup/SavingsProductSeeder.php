<?php

namespace Database\Seeders\Setup;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SavingsProductSeeder extends Seeder
{
    public function run(int $companyId, int $branchId): void
    {
        if (DB::table('savings_products')->where('company_id', $companyId)->exists()) {
            return;
        }

        $now = now();

        $products = [
            ['product_name' => 'current - individual',    'account_type' => 'savings',       'interest_rate_per_annum' => 0.00,  'withholding_tax_rate' => null, 'penalty_rate' => null, 'interest_method' => 'last_balance', 'interest_posting_frequency' => '1', 'when_should_interest_be_added' => '1', 'minimum_balance_for_interest_rate' => 1.00,  'allow_savings_overdrawn' => 1, 'minimum_balance_for_withdrawal' => 0.00,    'developer_fee_percent' => 0.00, 'allow_duplicate_transactions' => 1],
            ['product_name' => 'current - corporate',     'account_type' => 'savings',       'interest_rate_per_annum' => 0.00,  'withholding_tax_rate' => null, 'penalty_rate' => null, 'interest_method' => 'last_balance', 'interest_posting_frequency' => '1', 'when_should_interest_be_added' => '1', 'minimum_balance_for_interest_rate' => 1.00,  'allow_savings_overdrawn' => 1, 'minimum_balance_for_withdrawal' => 1000.00, 'developer_fee_percent' => 0.00, 'allow_duplicate_transactions' => 1],
            ['product_name' => 'savings',                 'account_type' => 'savings',       'interest_rate_per_annum' => 0.00,  'withholding_tax_rate' => null, 'penalty_rate' => null, 'interest_method' => 'last_balance', 'interest_posting_frequency' => '1', 'when_should_interest_be_added' => '1', 'minimum_balance_for_interest_rate' => 1.00,  'allow_savings_overdrawn' => 1, 'minimum_balance_for_withdrawal' => 1.00,    'developer_fee_percent' => 0.00, 'allow_duplicate_transactions' => 1],
            ['product_name' => 'sls staff current',       'account_type' => 'savings',       'interest_rate_per_annum' => 4.50,  'withholding_tax_rate' => null, 'penalty_rate' => null, 'interest_method' => 'last_balance', 'interest_posting_frequency' => '1', 'when_should_interest_be_added' => '1', 'minimum_balance_for_interest_rate' => 1.00,  'allow_savings_overdrawn' => 1, 'minimum_balance_for_withdrawal' => 1.00,    'developer_fee_percent' => 0.00, 'allow_duplicate_transactions' => 1],
            ['product_name' => 'sls - stress free savings','account_type' => 'savings',       'interest_rate_per_annum' => 0.00,  'withholding_tax_rate' => null, 'penalty_rate' => null, 'interest_method' => 'pro_rata',     'interest_posting_frequency' => '1', 'when_should_interest_be_added' => '1', 'minimum_balance_for_interest_rate' => 1.00,  'allow_savings_overdrawn' => 1, 'minimum_balance_for_withdrawal' => 1.00,    'developer_fee_percent' => 0.00, 'allow_duplicate_transactions' => 1],
            ['product_name' => 'sls savings',             'account_type' => 'savings',       'interest_rate_per_annum' => 4.20,  'withholding_tax_rate' => null, 'penalty_rate' => null, 'interest_method' => 'last_balance', 'interest_posting_frequency' => '1', 'when_should_interest_be_added' => '1', 'minimum_balance_for_interest_rate' => 0.00,  'allow_savings_overdrawn' => 1, 'minimum_balance_for_withdrawal' => 1.00,    'developer_fee_percent' => 0.00, 'allow_duplicate_transactions' => 1],
            ['product_name' => 'sls current',             'account_type' => 'savings',       'interest_rate_per_annum' => 0.00,  'withholding_tax_rate' => null, 'penalty_rate' => null, 'interest_method' => 'last_balance', 'interest_posting_frequency' => '1', 'when_should_interest_be_added' => '1', 'minimum_balance_for_interest_rate' => 0.00,  'allow_savings_overdrawn' => 1, 'minimum_balance_for_withdrawal' => 1.00,    'developer_fee_percent' => 0.00, 'allow_duplicate_transactions' => 1],
            ['product_name' => 'sls corporate current',   'account_type' => 'savings',       'interest_rate_per_annum' => 0.00,  'withholding_tax_rate' => null, 'penalty_rate' => null, 'interest_method' => 'last_balance', 'interest_posting_frequency' => '1', 'when_should_interest_be_added' => '1', 'minimum_balance_for_interest_rate' => 0.00,  'allow_savings_overdrawn' => 1, 'minimum_balance_for_withdrawal' => 1.00,    'developer_fee_percent' => 0.00, 'allow_duplicate_transactions' => 1],
            ['product_name' => 'sls save',                'account_type' => 'savings',       'interest_rate_per_annum' => 6.20,  'withholding_tax_rate' => null, 'penalty_rate' => null, 'interest_method' => 'last_balance', 'interest_posting_frequency' => '1', 'when_should_interest_be_added' => '1', 'minimum_balance_for_interest_rate' => 0.00,  'allow_savings_overdrawn' => 1, 'minimum_balance_for_withdrawal' => 1.00,    'developer_fee_percent' => 0.00, 'allow_duplicate_transactions' => 1],
            ['product_name' => 'sls savyt',               'account_type' => 'savings',       'interest_rate_per_annum' => 0.00,  'withholding_tax_rate' => null, 'penalty_rate' => null, 'interest_method' => 'last_balance', 'interest_posting_frequency' => '1', 'when_should_interest_be_added' => '1', 'minimum_balance_for_interest_rate' => 0.00,  'allow_savings_overdrawn' => 1, 'minimum_balance_for_withdrawal' => 1.00,    'developer_fee_percent' => 0.00, 'allow_duplicate_transactions' => 1],
            ['product_name' => 'sls gold',                'account_type' => 'savings',       'interest_rate_per_annum' => 0.00,  'withholding_tax_rate' => null, 'penalty_rate' => null, 'interest_method' => 'last_balance', 'interest_posting_frequency' => '1', 'when_should_interest_be_added' => '1', 'minimum_balance_for_interest_rate' => 0.00,  'allow_savings_overdrawn' => 1, 'minimum_balance_for_withdrawal' => 1.00,    'developer_fee_percent' => 0.00, 'allow_duplicate_transactions' => 1],
            ['product_name' => 'sls kiddies',             'account_type' => 'savings',       'interest_rate_per_annum' => 0.00,  'withholding_tax_rate' => null, 'penalty_rate' => null, 'interest_method' => 'last_balance', 'interest_posting_frequency' => '1', 'when_should_interest_be_added' => '1', 'minimum_balance_for_interest_rate' => 0.00,  'allow_savings_overdrawn' => 1, 'minimum_balance_for_withdrawal' => 1.00,    'developer_fee_percent' => 0.00, 'allow_duplicate_transactions' => 1],
            ['product_name' => 'FIXED DEPOSIT',           'account_type' => 'savings',       'interest_rate_per_annum' => 18.00, 'withholding_tax_rate' => null, 'penalty_rate' => null, 'interest_method' => 'last_balance', 'interest_posting_frequency' => '1', 'when_should_interest_be_added' => '1', 'minimum_balance_for_interest_rate' => 0.00,  'allow_savings_overdrawn' => 1, 'minimum_balance_for_withdrawal' => 1.00,    'developer_fee_percent' => 0.00, 'allow_duplicate_transactions' => 1],
            ['product_name' => 'FIXED DEPOSIT',           'account_type' => 'fixed_deposit', 'interest_rate_per_annum' => 18.00, 'withholding_tax_rate' => 10.00, 'penalty_rate' => 10.00, 'interest_method' => null,          'interest_posting_frequency' => null, 'when_should_interest_be_added' => null, 'minimum_balance_for_interest_rate' => null, 'allow_savings_overdrawn' => null, 'minimum_balance_for_withdrawal' => null, 'developer_fee_percent' => 0.00, 'allow_duplicate_transactions' => null],
            ['product_name' => 'business',                'account_type' => 'savings',       'interest_rate_per_annum' => 2.00,  'withholding_tax_rate' => null, 'penalty_rate' => null, 'interest_method' => 'last_balance', 'interest_posting_frequency' => '1', 'when_should_interest_be_added' => '1', 'minimum_balance_for_interest_rate' => 1.00,  'allow_savings_overdrawn' => 1, 'minimum_balance_for_withdrawal' => 1.00,    'developer_fee_percent' => 0.00, 'allow_duplicate_transactions' => 1],
        ];

        foreach ($products as $product) {
            DB::table('savings_products')->insert(array_merge($product, [
                'company_id' => $companyId,
                'branch_id'  => $branchId,
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }
    }
}
