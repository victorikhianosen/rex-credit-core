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
        if (!Schema::hasTable('credit_scores')) {
            Schema::create('credit_scores', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('loan_application_id');
            $table->decimal('credit_score', 5, 2);
            $table->string('risk_level');
            $table->longText('rule_breakdown');
            $table->text('recommendation');
            $table->longText('metadata');
            $table->bigInteger('borrower_id');
            $table->bigInteger('company_id')->nullable();
            $table->bigInteger('branch_id')->nullable();
            $table->string('account_name', 191)->nullable();
            $table->string('account_number', 191)->nullable();
            $table->string('customer_type', 191)->nullable();
            $table->decimal('available_balance', 20, 2)->default(0.00);
            $table->decimal('ledger_balance', 20, 2)->default(0.00);
            $table->decimal('loan_balance', 20, 2)->default(0.00);
            $table->decimal('fixed_deposit_balance', 20, 2)->default(0.00);
            $table->decimal('total_balance', 20, 2)->default(0.00);
            $table->date('business_date');
            $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('credit_scores');
    }
};
