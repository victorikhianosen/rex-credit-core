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
        Schema::create('companies', function (Blueprint $table) {
                    $table->id();
                    $table->string('company_name');
                    $table->string('country');
                    $table->string('timezone');
                    $table->string('currency');
                    $table->string('currency_in_words');
                    $table->string('date_format');
                    $table->string('decimal_separator');
                    $table->string('thousand_separator');
                    $table->integer('show_result_per_page');
                    $table->string('monthly_repayment_cycle');
                    $table->string('yearly_loans_repayment_cycle');
                    $table->string('days_in_month_interest_calculation');
                    $table->string('days_in_year_interest_calculation');
                    $table->string('business_reg_number');
                    $table->string('address');
                    $table->string('city');
                    $table->string('state');
                    $table->string('zipcode');
                    $table->string('company_logo');
                    $table->timestamps();
                });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
