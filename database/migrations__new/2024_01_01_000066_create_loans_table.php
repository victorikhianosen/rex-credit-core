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
        if (!Schema::hasTable('loans')) {
            Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->string('loan_account_number');
            $table->unsignedBigInteger('application_id');
            $table->integer('borrower_id');
            $table->decimal('loan_amount', 20, 2);
            $table->date('disbursement_date')->nullable();
            $table->date('loan_release_date')->nullable();
            $table->string('interest_method')->nullable();
            $table->string('interest_type')->nullable();
            $table->date('maturity_date')->nullable();
            $table->decimal('interest_amount', 10, 2)->nullable();
            $table->decimal('daily_interest_amount', 15, 2)->nullable();
            $table->decimal('paid_interest', 15, 2)->nullable();
            $table->decimal('total_outstanding_amount', 20, 2)->nullable();
            $table->decimal('balloon_repayment_amount', 10, 2)->nullable();
            $table->decimal('fees_amount', 20, 2)->nullable();
            $table->decimal('accrued_interest', 10, 2)->nullable()->default(0.00);
            $table->decimal('principal_balance', 20, 2)->nullable();
            $table->decimal('paid_principal', 20, 2)->nullable();
            $table->decimal('loan_account_balance', 20, 2)->nullable();
            $table->decimal('penalty_amount', 20, 2)->nullable();
            $table->string('repayment_cycle')->nullable();
            $table->string('loan_interest_rate')->nullable();
            $table->string('loan_duration')->nullable();
            $table->string('number_of_repayments')->nullable();
            $table->string('amortization_due')->nullable();
            $table->string('loan_status')->nullable();
            $table->string('loan_product_id')->nullable();
            $table->string('decimal_places')->nullable();
            $table->string('interest_start_date')->nullable();
            $table->string('bank_account_type')->nullable();
            $table->string('non_deductible_fees')->nullable();
            $table->string('collateral_status')->nullable();
            $table->string('days_past_due')->nullable();
            $table->string('days_past_maturity')->nullable();
            $table->string('days_to_maturity')->nullable();
            $table->string('deductable_fees')->nullable();
            $table->string('disbursed_by')->nullable();
            $table->string('last_repayment')->nullable();
            $table->string('loan_officer_id')->nullable();
            $table->string('loan_status_name')->nullable();
            $table->string('provision_status')->nullable();
            $table->string('loan_title')->nullable();
            $table->string('past_due')->nullable();
            $table->decimal('past_due_principal', 20, 2)->nullable()->default(0.00);
            $table->decimal('past_due_interest', 20, 2)->nullable()->default(0.00);
            $table->decimal('due_interest', 20, 2)->nullable()->default(0.00);
            $table->decimal('due_principal', 15, 2)->nullable();
            $table->decimal('total_outstanding_principal', 20, 2)->nullable()->default(0.00);
            $table->decimal('loan_arrears', 20, 2)->nullable()->default(0.00);
            $table->date('past_due_date')->nullable();
            $table->decimal('last_payment_amount', 20, 2);
            $table->date('next_repayment_date')->nullable();
            $table->string('loan_interest_period')->default('Day');
            $table->string('loan_duration_period')->default('Days');
            $table->unsignedBigInteger('company_id')->default(1);
            $table->integer('branch_id')->nullable();
            $table->bigInteger('coa_id')->nullable();
            $table->text('description')->nullable();
            $table->string('borrower_name')->nullable();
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
        Schema::dropIfExists('loans');
    }
};
