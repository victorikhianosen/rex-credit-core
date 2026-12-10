<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * LoanProductSeeder created per-company LoanProduct rows for working_capital,
 * invoice_discounting and contract_financing without setting loan_duration_period or
 * repayment_cycle, so Audit Department approval fails with "The loan duration period
 * field is required." when create_loan() validates. Backfill the affected rows with the
 * same defaults the (now fixed) seeder uses going forward.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('loan_products')
            ->whereNull('loan_duration_period')
            ->whereIn('loan_product_name', ['working_capital', 'invoice_discounting', 'contract_financing'])
            ->update([
                'interest_method' => 'flat_rate',
                'interest_type' => 'percentage',
                'loan_interest_period' => 'Month',
                'loan_duration_period' => 'Months',
                'minimum_loan_duration' => 1,
                'default_loan_duration' => 12,
                'maximum_loan_duration' => 60,
                'repayment_cycle' => 3,
                'default_number_of_repayments' => 12,
                'max_no_of_repayments' => 60,
                'decimal_places' => 'round_off_to_two_decimal',
                'repayment_order' => 'Interest,Principal,Fees,Penalty',
            ]);
    }

    public function down(): void
    {
        // Data backfill only; no safe reverse.
    }
};
