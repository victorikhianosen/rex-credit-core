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
        if (!Schema::hasTable('investor_account_products')) {
            Schema::create('investor_account_products', function (Blueprint $table) {
            $table->id();
            $table->string('product_name');
            $table->integer('allow_duplicate_transactions');
            $table->decimal('interest_rate_per_annum', 8, 2);
            $table->string('interest_method');
            $table->string('interest_posting_frequency');
            $table->string('when_should_interest_be_added');
            $table->decimal('minimum_balance_for_interest_rate', 10, 2);
            $table->integer('allow_savings_overdrawn');
            $table->decimal('minimum_balance_for_withdrawal', 10, 2);
            $table->longText('branch_id');
            $table->string('name');
            $table->string('account');
            $table->string('investor_id');
            $table->string('date');
            $table->string('credit');
            $table->string('debit');
            $table->string('balance');
            $table->string('bank_account_id');
            $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('investor_account_products');
    }
};
