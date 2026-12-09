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
        if (!Schema::hasTable('companies')) {
            Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_company_id')->nullable();
            $table->string('company_type', 191)->nullable();
            $table->integer('user_id');
            $table->string('company_name');
            $table->enum('accounting_type', ['accrual','cash'])->default('accrual');
            $table->string('country');
            $table->string('website')->nullable();
            $table->string('timezone');
            $table->string('currency');
            $table->string('currency_in_words')->nullable();
            $table->string('date_format');
            $table->string('decimal_separator');
            $table->string('thousand_separator')->nullable();
            $table->integer('show_result_per_page')->nullable();
            $table->string('monthly_repayment_cycle')->nullable();
            $table->string('yearly_loans_repayment_cycle')->nullable();
            $table->string('days_in_month_interest_calculation')->nullable();
            $table->string('days_in_year_interest_calculation')->nullable();
            $table->string('business_reg_number')->nullable();
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('zipcode')->nullable();
            $table->string('company_logo')->nullable();
            $table->string('public_key')->nullable();
            $table->string('secret_key')->nullable();
            $table->unsignedBigInteger('active_branch_id')->nullable();
            $table->integer('is_business_open')->default(1);
            $table->date('business_date')->nullable();
            $table->longText('account_number_range')->nullable();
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
        Schema::dropIfExists('companies');
    }
};
