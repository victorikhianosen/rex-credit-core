<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ModifyLoanProductsTable extends Migration
{
    public function up()
    {
        Schema::table('loan_products', function (Blueprint $table) {
            // Change branch_id to VARCHAR and rename to branch_ids
            // $table->string('branch_ids', 255)->nullable()->change();

            // Modify columns in loan_products table
            // $table->bigIncrements('id')->change();
            // $table->date('set_release_date')->nullable()->change();
            // $table->string('disbursed_by', 255)->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->nullable()->change();
            // $table->decimal('minimum_principal_amount', 8, 2)->nullable()->change();
            // $table->decimal('default_principal_amount', 8, 2)->nullable()->change();
            // $table->decimal('maximum_principal_amount', 8, 2)->nullable()->change();
            // $table->string('interest_method', 255)->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->nullable()->change();
            // $table->string('interest_type', 255)->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->nullable()->change();
            // $table->string('loan_interest_period', 255)->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->nullable()->change();
            // $table->decimal('minimum_loan_interest', 8, 2)->nullable()->change();
            // $table->decimal('default_loan_interest', 8, 2)->nullable()->change();
            // $table->decimal('maximum_loan_interest', 8, 2)->nullable()->change();
            // $table->string('loan_duration_period', 255)->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->nullable()->change();
            // $table->integer('minimum_loan_duration')->nullable()->change();
            // $table->integer('default_loan_duration')->nullable()->change();
            // $table->integer('maximum_loan_duration')->nullable()->change();
            // $table->string('repayment_cycle', 255)->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->nullable()->change();
            // $table->integer('minimum_number_of_repayments')->nullable()->change();
            // $table->integer('default_number_of_repayments')->nullable()->change();
            // $table->integer('max_no_of_repayments')->nullable()->change();
            // $table->string('loan_status', 255)->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->nullable()->change();
            // $table->integer('decimal_places')->nullable()->change();
            // $table->tinyInteger('round_up_off_interest')->default(0)->change();
            // // $table->integer('repayment_order')->nullable()->change();
            // $table->tinyInteger('add_automatic_payments')->nullable()->change();
            // $table->tinyInteger('extend_loan_after_maturity')->nullable()->change();

            // // Additional changes
            // $table->string('repayment_order', 500)->nullable()->change();
            // $table->string('time_to_post_between', 500)->nullable()->change();
            // $table->string('calculate_interest_on', 255)->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->nullable()->change();
            // $table->decimal('loan_interest_rate_after_maturity', 8, 2)->nullable()->change();
            // $table->integer('recurring_period_after_maturity')->nullable()->change();
            // $table->tinyInteger('include_fees_after_maturity')->default(0)->change();
            // $table->tinyInteger('keep_loan_status_as_past_maturity')->default(0)->change();
            // $table->decimal('first_repayment_amount', 10, 2)->nullable()->change();
            // $table->decimal('last_repayment_amount', 10, 2)->nullable()->change();
            // $table->decimal('override_each_repayment_amount_to', 10, 2)->nullable()->change();
            // $table->tinyInteger('calculate_interest_pro_rata_basis')->nullable()->change();
            // $table->string('interest_charged_in_loan_schedule', 500)->nullable()->change();
            // $table->string('principal_charged_in_loan_schedule', 500)->nullable()->change();
            // $table->decimal('balloon_repayment_amount', 10, 2)->nullable()->change();
            // $table->tinyInteger('move_first_repayment_date')->nullable()->change();
            // $table->text('loan_schedule_description')->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->nullable()->change();
            // $table->string('source_of_fund_for_principal_amount', 255)->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->nullable()->change();
            // $table->tinyInteger('stop_duplicate_repayment')->nullable()->change();

            // Default values for existing columns
            // $table->string('set_release_date', 255)->nullable()->default(null)->change();
            // $table->string('decimal_places', 500)->nullable()->default(null)->change();
        });
    }

    public function down()
    {
        // Reverse the modifications if necessary
        Schema::table('loan_products', function (Blueprint $table) {
            // Change columns back to original state if necessary
        });
    }
}
