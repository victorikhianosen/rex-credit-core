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
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('application_id');
            $table->decimal('loan_amount', 10, 2);
            $table->date('loan_release_date');
            $table->string('interest_method');
            $table->string('interest_type');
            $table->date('maturity_date');
            // Add the rest of the fields here
            $table->decimal('interest_amount', 10, 2);
            $table->decimal('total_outstanding_amount', 10, 2);
            $table->decimal('balloon_repayment_amount', 10, 2);
            $table->decimal('fees_amount', 10, 2);
            $table->decimal('principal_balance', 10, 2);
            $table->decimal('paid_principal', 10, 2);
            $table->decimal('loan_account_balance', 10, 2);
            $table->decimal('penalty_amount', 10, 2);
            $table->string('repayment_cycle');
            $table->string('loan_interest_rate');
            $table->string('loan_duration');
            $table->string('number_of_repayments');
            $table->string('amortization_due');
            $table->string('loan_status');
            $table->string('loan_product_id');
            $table->string('decimal_places');
            $table->string('interest_start_date');
            $table->string('paid_interest');
            $table->string('non_deductible_fees');
            $table->string('collateral_status');
            $table->string('days_past_due');
            $table->string('days_past_maturity');
            $table->string('days_to_maturity');
            $table->string('deductable_fees');
            $table->string('disbursed_by');
            $table->string('last_repayment');
            $table->string('loan_officer_id');
            $table->string('loan_status_name');
            $table->string('loan_title');
            $table->string('past_due');
            $table->unsignedBigInteger('bank_account_id');
            $table->integer('coa_id')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('loans');
    }
};