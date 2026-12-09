<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $this->down();
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->text('webhook_url')->nullable();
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
            $table->boolean('is_business_open')->default(1);
            $table->date('business_date')->nullable();
            $table->longText('account_number_range')->nullable();
            $table->timestamp('setup_seeded_at')->nullable();
            $table->nullableTimestamps();
            $table->softDeletes();
        });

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
            $table->unsignedTinyInteger('financial_year_start_day');
            $table->unsignedTinyInteger('financial_year_start_month');
            $table->enum('accrual_or_cash_based_accounting', ['accrual','cash']);
            $table->string('status')->default('active');
            $table->nullableTimestamps();
            $table->softDeletes();
        });

        Schema::create('branch_equity', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('branch_id');
            $table->date('transaction_date');
            $table->decimal('equity_amount', 10, 2);
            $table->string('description');
            $table->unsignedBigInteger('bank_account_id');
            $table->integer('coa_id')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('opening_balances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('branch_id');
            $table->string('code');
            $table->string('name');
            $table->decimal('debit', 10, 2);
            $table->decimal('credit', 10, 2);
            $table->nullableTimestamps();
        });

        Schema::create('bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('code');
            $table->string('bank_account_name');
            $table->string('currency');
            $table->text('set_defaults');
            $table->unsignedBigInteger('branches_id');
            $table->string('status');
            $table->nullableTimestamps();
        });

        Schema::create('states', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('country_id');
            $table->string('country_code');
            $table->string('country_name');
            $table->string('name');
            $table->string('latitude');
            $table->string('longitude');
            $table->nullableTimestamps();
        });

        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone_code');
            $table->string('currency');
            $table->string('currency_name');
            $table->string('nationality');
            $table->string('code');
            $table->string('codex');
            $table->string('flag');
            $table->string('latitude');
            $table->string('longitude');
            $table->unsignedBigInteger('continent_id');
            $table->nullableTimestamps();
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('countries');
        Schema::dropIfExists('states');
        Schema::dropIfExists('bank_accounts');
        Schema::dropIfExists('opening_balances');
        Schema::dropIfExists('branch_equity');
        Schema::dropIfExists('branches');
        Schema::dropIfExists('companies');
    }
};