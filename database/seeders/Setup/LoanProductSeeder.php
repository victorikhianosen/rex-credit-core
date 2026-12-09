<?php

namespace Database\Seeders\Setup;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LoanProductSeeder extends Seeder
{
    public function run(int $companyId, int $branchId): void
    {
        if (DB::table('loan_products')->where('company_id', $companyId)->exists()) {
            return;
        }

        $now = now();

        $products = [
            [
                'loan_product_name'           => 'sls stress free loan',
                'minimum_principal_amount'    => 0.00,
                'maximum_principal_amount'    => 0.00,
                'interest_method'             => null,
                'interest_type'               => null,
                'loan_interest_period'        => 'Month',
                'minimum_loan_interest'       => 4.50,
                'default_loan_interest'       => 4.50,
                'maximum_loan_interest'       => 4.50,
                'loan_duration_period'        => 'Months',
                'minimum_loan_duration'       => 0,
                'default_loan_duration'       => 12,
                'maximum_loan_duration'       => 0,
                'repayment_cycle'             => 'Monthly',
                'minimum_number_of_repayments'=> 0,
                'default_number_of_repayments'=> 120,
                'max_no_of_repayments'        => 0,
                'loan_status'                 => '1',
                'decimal_places'              => null,
                'round_up_off_interest'       => 0,
                'repayment_order'             => 'Fees,Principal,Interest,Penalty',
                'calculate_interest_on'       => null,
                'loan_interest_rate_after_maturity' => 0.00,
                'extend_loan_after_maturity'  => 0,
            ],
            [
                'loan_product_name'           => 'sls xpress loans',
                'minimum_principal_amount'    => 0.00,
                'maximum_principal_amount'    => 0.00,
                'interest_method'             => null,
                'interest_type'               => null,
                'loan_interest_period'        => null,
                'minimum_loan_interest'       => 5.00,
                'default_loan_interest'       => 5.00,
                'maximum_loan_interest'       => 5.00,
                'loan_duration_period'        => 'Months',
                'minimum_loan_duration'       => 0,
                'default_loan_duration'       => 0,
                'maximum_loan_duration'       => 0,
                'repayment_cycle'             => 'Monthly',
                'minimum_number_of_repayments'=> 0,
                'default_number_of_repayments'=> 0,
                'max_no_of_repayments'        => 0,
                'loan_status'                 => '1',
                'decimal_places'              => 'round_off_to_two_decimal',
                'round_up_off_interest'       => 0,
                'repayment_order'             => 'Fees,Principal,Interest,Penalty',
                'calculate_interest_on'       => null,
                'loan_interest_rate_after_maturity' => 0.00,
                'extend_loan_after_maturity'  => 0,
            ],
            [
                'loan_product_name'           => 'sls sme loan',
                'minimum_principal_amount'    => 0.00,
                'maximum_principal_amount'    => 0.00,
                'interest_method'             => null,
                'interest_type'               => null,
                'loan_interest_period'        => 'Month',
                'minimum_loan_interest'       => 6.00,
                'default_loan_interest'       => 6.00,
                'maximum_loan_interest'       => 6.00,
                'loan_duration_period'        => 'Months',
                'minimum_loan_duration'       => 0,
                'default_loan_duration'       => 0,
                'maximum_loan_duration'       => 0,
                'repayment_cycle'             => 'Monthly',
                'minimum_number_of_repayments'=> 0,
                'default_number_of_repayments'=> 0,
                'max_no_of_repayments'        => 0,
                'loan_status'                 => '1',
                'decimal_places'              => 'round_off_to_two_decimal',
                'round_up_off_interest'       => 0,
                'repayment_order'             => 'Fees,Principal,Interest,Penalty',
                'calculate_interest_on'       => null,
                'loan_interest_rate_after_maturity' => 0.00,
                'extend_loan_after_maturity'  => 0,
            ],
            [
                'loan_product_name'           => 'sls direct cash loan',
                'minimum_principal_amount'    => 0.00,
                'maximum_principal_amount'    => 0.00,
                'interest_method'             => 'flat_rate',
                'interest_type'               => 'percentage',
                'loan_interest_period'        => 'Month',
                'minimum_loan_interest'       => 0.00,
                'default_loan_interest'       => 0.00,
                'maximum_loan_interest'       => 0.00,
                'loan_duration_period'        => 'Months',
                'minimum_loan_duration'       => 0,
                'default_loan_duration'       => 0,
                'maximum_loan_duration'       => 0,
                'repayment_cycle'             => 'Monthly',
                'minimum_number_of_repayments'=> 0,
                'default_number_of_repayments'=> 0,
                'max_no_of_repayments'        => 0,
                'loan_status'                 => '1',
                'decimal_places'              => null,
                'round_up_off_interest'       => 0,
                'repayment_order'             => 'Fees,Principal,Interest,Penalty',
                'calculate_interest_on'       => null,
                'loan_interest_rate_after_maturity' => 0.00,
                'extend_loan_after_maturity'  => 0,
            ],
        ];

        foreach ($products as $product) {
            DB::table('loan_products')->insert(array_merge($product, [
                'company_id' => $companyId,
                'branch_id'  => $branchId,
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }
    }
}
