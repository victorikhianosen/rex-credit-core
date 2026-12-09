<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('loan_products')) {
            Schema::create('loan_products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('loan_product_name');
            $table->string('set_release_date')->nullable();
            $table->string('disbursed_by')->nullable();
            $table->decimal('minimum_principal_amount', 20, 2)->nullable();
            $table->decimal('default_principal_amount', 20, 2)->nullable();
            $table->decimal('maximum_principal_amount', 20, 2)->nullable();
            $table->string('interest_method')->nullable();
            $table->string('interest_type')->nullable();
            $table->string('loan_interest_period')->nullable();
            $table->decimal('minimum_loan_interest', 8, 2)->nullable();
            $table->decimal('default_loan_interest', 8, 2)->nullable();
            $table->decimal('maximum_loan_interest', 8, 2)->nullable();
            $table->string('loan_duration_period')->nullable();
            $table->integer('minimum_loan_duration')->nullable();
            $table->integer('default_loan_duration')->nullable();
            $table->integer('maximum_loan_duration')->nullable();
            $table->string('repayment_cycle')->nullable();
            $table->integer('minimum_number_of_repayments')->nullable();
            $table->integer('default_number_of_repayments')->nullable();
            $table->integer('max_no_of_repayments')->nullable();
            $table->string('loan_status')->nullable();
            $table->string('branch_ids')->nullable();
            $table->string('decimal_places', 500)->nullable();
            $table->integer('round_up_off_interest')->nullable()->default(0);
            $table->string('repayment_order', 500)->nullable();
            $table->integer('add_automatic_payments')->nullable();
            $table->string('time_to_post_between', 500)->nullable();
            $table->string('cashorbank')->nullable();
            $table->integer('extend_loan_after_maturity')->nullable();
            $table->string('extend_loan_maturity_interest_type')->nullable();
            $table->string('calculate_interest_on')->nullable();
            $table->decimal('loan_interest_rate_after_maturity', 8, 2)->nullable();
            $table->integer('recurring_period_after_maturity')->nullable();
            $table->string('after_maturity_recurring_period_payment_scheme_id', 500)->nullable();
            $table->integer('include_fees_after_maturity')->nullable()->default(0);
            $table->integer('keep_loan_status_as_past_maturity')->nullable()->default(0);
            $table->decimal('first_repayment_amount', 10, 2)->nullable();
            $table->decimal('last_repayment_amount', 10, 2)->nullable();
            $table->decimal('override_each_repayment_amount_to', 10, 2)->nullable();
            $table->integer('calculate_interest_pro_rata_basis')->nullable();
            $table->string('interest_charged_in_loan_schedule', 500)->nullable();
            $table->string('principal_charged_in_loan_schedule', 500)->nullable();
            $table->decimal('balloon_repayment_amount', 10, 2)->nullable();
            $table->integer('move_first_repayment_date')->nullable();
            $table->text('loan_schedule_description')->nullable();
            $table->string('source_of_fund_for_principal_amount')->nullable();
            $table->integer('stop_duplicate_repayment')->nullable();
            $table->timestamps();
            $table->softDeletes();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loan_products');
    }
};
