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
        if (!Schema::hasTable('loan_account_transactions')) {
            Schema::create('loan_account_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('loan_id');
            $table->string('transaction_type')->nullable();
            $table->decimal('amount', 15, 2);
            $table->date('transaction_date');
            $table->decimal('balance_after', 15, 2);
            $table->string('reference', 100);
            $table->unsignedBigInteger('gl_debit_coa_id');
            $table->unsignedBigInteger('gl_credit_coa_id');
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
        Schema::dropIfExists('loan_account_transactions');
    }
};
