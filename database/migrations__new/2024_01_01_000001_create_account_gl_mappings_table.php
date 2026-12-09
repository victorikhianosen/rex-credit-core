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
        if (!Schema::hasTable('account_gl_mappings')) {
            Schema::create('account_gl_mappings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('product_type');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('control_gl');
            $table->string('bank_gl')->nullable();
            $table->unsignedBigInteger('fees_gl')->nullable();
            $table->unsignedBigInteger('principal_overdue_gl')->nullable();
            $table->unsignedBigInteger('interest_overdue_gl')->nullable();
            $table->unsignedBigInteger('interest_receivable_gl')->nullable();
            $table->unsignedBigInteger('fees_in_suspense_gl')->nullable();
            $table->unsignedBigInteger('interest_in_suspense_gl')->nullable();
            $table->unsignedBigInteger('interest_income_gl')->nullable();
            $table->unsignedBigInteger('fees_income_gl')->nullable();
            $table->unsignedBigInteger('provision_expense_gl')->nullable();
            $table->unsignedBigInteger('provision_loan_loss_gl')->nullable();
            $table->unsignedBigInteger('interest_expense_gl')->nullable();
            $table->unsignedBigInteger('interest_payable_gl')->nullable();
            $table->unsignedBigInteger('overdraft_gl')->nullable();
            $table->decimal('wht_gl', 8, 2)->nullable();
            $table->decimal('penalty_gl', 8, 2)->nullable();
            $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('account_gl_mappings');
    }
};
