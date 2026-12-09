<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
     public function up()
    {
        if (Schema::hasTable('account_gl_mappings')) {
            return;
        }

        Schema::create('account_gl_mappings', function (Blueprint $table) {
            $table->id();
            $table->string('product_type'); // e.g., 'loan', 'savings', 'fixed_deposit'
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('control_gl');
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
            $table->timestamps();

            // Foreign key constraints
        //    / $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('account_gl_mappings');
    }
};
