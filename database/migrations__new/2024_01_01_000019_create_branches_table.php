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
        if (!Schema::hasTable('branches')) {
            Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('home_branch_id')->nullable();
            $table->string('branch_name');
            $table->string('country')->nullable();
            $table->string('website')->nullable();
            $table->string('timezone')->nullable();
            $table->string('currency')->nullable();
            $table->string('date_format')->nullable();
            $table->string('decimal_separator')->nullable();
            $table->string('state')->nullable();
            $table->string('city')->nullable();
            $table->string('address')->nullable();
            $table->decimal('min_loan_amount', 20, 2)->nullable();
            $table->decimal('max_loan_amount', 20, 2)->nullable();
            $table->decimal('min_loan_interest_rate', 20, 2)->nullable();
            $table->decimal('max_loan_interest_rate', 20, 2)->nullable();
            $table->date('branch_open_date')->nullable();
            $table->string('currency_in_words')->nullable();
            $table->string('landline')->nullable();
            $table->string('phone')->nullable();
            $table->unsignedInteger('financial_year_start_day');
            $table->unsignedInteger('financial_year_start_month');
            $table->enum('accrual_or_cash_based_accounting', ['accrual','cash']);
            $table->string('status')->default('active');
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
        Schema::dropIfExists('branches');
    }
};
