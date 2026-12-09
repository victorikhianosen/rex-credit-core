<?php
// database/migrations/xxxx_xx_xx_xxxxxx_update_loans_and_loan_products_tables.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UpdateLoansAndLoanProductsTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Update `loan_products` table
        // Schema::table('loan_products', function (Blueprint $table) {
        //     $table->string('after_maturity_recurring_period_payment_scheme_id', 500)->nullable()->after('recurring_period_after_maturity');
        // });

        // Update `loans` table
        // Schema::table('loans', function (Blueprint $table) {
        //     $table->bigInteger('id', true, true)->unsigned()->change();
        //     $table->date('loan_release_date')->nullable()->change();
        //     $table->string('interest_method')->nullable()->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->change();
        //     $table->string('interest_type')->nullable()->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->change();
        //     $table->date('maturity_date')->nullable()->change();
        //     $table->decimal('interest_amount', 10, 2)->nullable()->change();
        //     $table->decimal('total_outstanding_amount', 10, 2)->nullable()->change();
        //     $table->decimal('balloon_repayment_amount', 10, 2)->nullable()->change();
        //     $table->decimal('fees_amount', 10, 2)->nullable()->change();
        //     $table->decimal('principal_balance', 10, 2)->nullable()->change();
        //     $table->decimal('paid_principal', 10, 2)->nullable()->change();
        //     $table->decimal('loan_account_balance', 10, 2)->nullable()->change();
        //     $table->decimal('penalty_amount', 10, 2)->nullable()->change();
        //     $table->string('repayment_cycle')->nullable()->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->change();
        //     $table->string('loan_interest_rate')->nullable()->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->change();
        //     $table->string('loan_duration')->nullable()->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->change();
        //     $table->string('number_of_repayments')->nullable()->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->change();
        //     $table->string('amortization_due')->nullable()->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->change();
        //     $table->string('loan_status')->nullable()->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->change();
        //     $table->string('loan_product_id')->nullable()->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->change();
        //     $table->string('decimal_places')->nullable()->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->change();
        //     $table->string('interest_start_date')->nullable()->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->change();
        //     $table->string('paid_interest')->nullable()->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->change();
        //     $table->string('non_deductible_fees')->nullable()->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->change();
        //     $table->string('collateral_status')->nullable()->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->change();
        //     $table->string('days_past_due')->nullable()->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->change();
        //     $table->string('days_past_maturity')->nullable()->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->change();
        //     $table->string('days_to_maturity')->nullable()->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->change();
        //     $table->string('deductable_fees')->nullable()->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->change();
        //     $table->string('disbursed_by')->nullable()->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->change();
        //     $table->string('last_repayment')->nullable()->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->change();
        //     $table->string('loan_officer_id')->nullable()->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->change();
        //     $table->string('loan_status_name')->nullable()->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->change();
        //     $table->string('loan_title')->nullable()->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->change();
        //     $table->string('past_due')->nullable()->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->change();

        //     // Add the new column `borrower_id`
        //     $table->integer('borrower_id')->after('application_id');
        // });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (
            Schema::hasTable('loan_products') &&
            Schema::hasColumn('loan_products', 'after_maturity_recurring_period_payment_scheme_id')
        ) {
            Schema::table('loan_products', function (Blueprint $table) {
                $table->dropColumn('after_maturity_recurring_period_payment_scheme_id');
            });
        }
    }
}
