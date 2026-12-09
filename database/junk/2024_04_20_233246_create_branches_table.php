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
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('home_branch_id')->nullable();
            $table->string('branch_name');
            $table->string('country');
            $table->string('timezone');
            $table->string('currency');
            $table->string('date_format');
            $table->string('decimal_separator');
            $table->string('state');
            $table->string('city');
            $table->string('address');
            $table->decimal('min_loan_amount');
            $table->decimal('max_loan_amount');
            $table->decimal('min_loan_interest_rate');
            $table->decimal('max_loan_interest_rate');
            $table->date('branch_open_date')->nullable();
            $table->string('currency_in_words');
            $table->string('landline');
            $table->string('phone');
            $table->unsignedTinyInteger('financial_year_start_day');
            $table->unsignedTinyInteger('financial_year_start_month');
            $table->enum('accrual_or_cash_based_accounting', ['accrual', 'cash']);
            $table->timestamps();
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('branches');
    }
};
