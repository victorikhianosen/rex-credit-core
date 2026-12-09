<?php

namespace Database\Seeders\Setup;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AccountTypeSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('account_types')->count() > 0) {
            return;
        }

        $main = fn(string $name) => DB::table('account_type_mains')->where('name', $name)->value('id');

        $income    = $main('Income');
        $expense   = $main('Expense');
        $asset     = $main('Asset');
        $liability = $main('Liability');
        $capital   = $main('Capital');

        $rows = [
            // Asset subtypes
            ['name' => 'Cash Balances',               'parent_id' => $asset],
            ['name' => 'Investments(Long & Short Term)', 'parent_id' => $asset],
            ['name' => 'Due From',                    'parent_id' => $asset],
            ['name' => 'Loans and Advances',          'parent_id' => $asset],
            ['name' => 'Fixed Assets',                'parent_id' => $asset],
            ['name' => 'Other Assets',                'parent_id' => $asset],
            ['name' => 'Non-operating activities',    'parent_id' => $asset],
            ['name' => 'Operating activities',        'parent_id' => $asset],
            ['name' => 'Loan',                        'parent_id' => $asset],
            ['name' => 'Current Asset',               'parent_id' => $asset],
            ['name' => 'No-Current Asset',            'parent_id' => $asset],
            ['name' => 'Non-Current Asset',           'parent_id' => $asset],
            ['name' => 'Fixed Deposit',               'parent_id' => $asset],
            ['name' => 'Lender Investment',           'parent_id' => $asset],
            ['name' => 'Receivable',                  'parent_id' => $asset],

            // Expense subtypes
            ['name' => 'Interest Expense',            'parent_id' => $expense],
            ['name' => 'Staff Costs',                 'parent_id' => $expense],
            ['name' => 'Directors Expense',           'parent_id' => $expense],
            ['name' => 'Operating Expense & Overhead','parent_id' => $expense],
            ['name' => 'Other Expenses',              'parent_id' => $expense],
            ['name' => 'Asset Disposal',              'parent_id' => $expense],
            ['name' => 'Default Loan',                'parent_id' => $expense],
            ['name' => 'Depreciation',                'parent_id' => $expense],
            ['name' => 'Staff Cost',                  'parent_id' => $expense],
            ['name' => 'Operating Expense and Overhead', 'parent_id' => $expense],
            ['name' => 'Director Expense',            'parent_id' => $expense],
            ['name' => 'Miscellaneous Expense',       'parent_id' => $expense],
            ['name' => 'Non-operating Expense',       'parent_id' => $expense],
            ['name' => 'Provision for Loan Impairment', 'parent_id' => $expense],
            ['name' => 'Restructured Loan',           'parent_id' => $expense],
            ['name' => 'Expenses on Deposit',         'parent_id' => $expense],
            ['name' => 'Expenses on Borrowing',       'parent_id' => $expense],
            ['name' => 'Tax',                         'parent_id' => $expense],

            // Liability subtypes
            ['name' => 'Accounts Payable',            'parent_id' => $liability],
            ['name' => 'Accumulated Depreciation',    'parent_id' => $liability],
            ['name' => 'Loan Loss Provision',         'parent_id' => $liability],
            ['name' => 'Deposit & Other Accounts',    'parent_id' => $liability],
            ['name' => 'Other Liabilities',           'parent_id' => $liability],
            ['name' => 'Accumulated Loan Impairment', 'parent_id' => $liability],
            ['name' => 'Borrower Saving Deposit',     'parent_id' => $liability],
            ['name' => 'Investor Deposit',            'parent_id' => $liability],
            ['name' => 'Liability',                   'parent_id' => $liability],
            ['name' => 'Merchant Borrowing',          'parent_id' => $liability],
            ['name' => 'Payable',                     'parent_id' => $liability],
            ['name' => 'Taxes Received on Sale',      'parent_id' => $liability],
            ['name' => 'Deposit and Other Accounts',  'parent_id' => $liability],
            ['name' => 'Deposit and Other Accounts',  'parent_id' => $liability],

            // Capital subtypes
            ['name' => 'Retained Earning',            'parent_id' => $capital],
            ['name' => 'Capital & Reserves',          'parent_id' => $capital],
            ['name' => 'Equity',                      'parent_id' => $capital],
            ['name' => 'Capital and Reserve',         'parent_id' => $capital],

            // Income subtypes
            ['name' => 'Interest Income',             'parent_id' => $income],
            ['name' => 'Commission On Turnover Income', 'parent_id' => $income],
            ['name' => 'Fees Income',                 'parent_id' => $income],
            ['name' => 'Investment Income',           'parent_id' => $income],
            ['name' => 'Other Income',                'parent_id' => $income],
            ['name' => 'Non-operating Revenue',       'parent_id' => $income],
            ['name' => 'Revenue from Deposit',        'parent_id' => $income],
            ['name' => 'Revenue from Lender Investment', 'parent_id' => $income],
            ['name' => 'Commission on Turn over Income', 'parent_id' => $income],
            ['name' => 'Revenue from Loan',           'parent_id' => $income],
            ['name' => 'Subsidy',                     'parent_id' => $income],
        ];

        // Deduplicate by name (some entries appear with slight variants above)
        $seen = [];
        $unique = [];
        foreach ($rows as $row) {
            $key = $row['name'] . '_' . $row['parent_id'];
            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $unique[] = $row;
            }
        }

        DB::table('account_types')->insert($unique);
    }
}
