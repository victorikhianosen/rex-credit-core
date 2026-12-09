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
        if (Schema::hasTable('loan_products')) {
            return;
        }

        Schema::create('loan_products', function (Blueprint $table) {
            $table->id();
            $table->string('loan_product_name');
            $table->date('set_release_date');
            $table->string('disbursed_by');
            $table->decimal('minimum_principal_amount');
            $table->decimal('default_principal_amount');
            $table->decimal('maximum_principal_amount');
            $table->string('interest_method');
            $table->string('interest_type');
            $table->string('loan_interest_period');
            $table->decimal('minimum_loan_interest');
            $table->decimal('default_loan_interest');
            $table->decimal('maximum_loan_interest');
            $table->string('loan_duration_period');
            $table->integer('minimum_loan_duration');
            $table->integer('default_loan_duration');
            $table->integer('maximum_loan_duration');
            $table->string('repayment_cycle');
            $table->integer('minimum_number_of_repayments');
            $table->integer('default_number_of_repayments');
            $table->integer('max_no_of_repayments');
            $table->string('loan_status');
            $table->integer('branch_id');
            $table->integer('decimal_places');
            $table->integer('repayment_order');
            $table->boolean('add_automatic_payments');
            $table->boolean('extend_loan_after_maturity');
           
            $table->string('calculate_interest_on');
            $table->decimal('loan_interest_rate_after_maturity', 8, 2);
            $table->integer('recurring_period_after_maturity');
            $table->decimal('first_repayment_amount', 10, 2);
            $table->decimal('last_repayment_amount', 10, 2);
            $table->decimal('override_each_repayment_amount_to', 10, 2);
            $table->boolean('calculate_interest_pro_rata_basis');
            $table->boolean('interest_charged_in_loan_schedule');
            $table->boolean('principal_charged_in_loan_schedule');
            $table->decimal('balloon_repayment_amount', 10, 2);
            $table->boolean('move_first_repayment_date');
            $table->text('loan_schedule_description');
            $table->string('source_of_fund_for_principal_amount');
            $table->boolean('stop_duplicate_repayment');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loan_products');
    }
};
