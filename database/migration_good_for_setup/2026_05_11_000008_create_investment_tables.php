<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $this->down();
        Schema::create('fixed_deposits', function (Blueprint $table) {
            $table->id();
            $table->enum('owner', ['bank','customer']);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->decimal('amount', 15, 2);
            $table->string('fd_account_no', 191)->nullable();
            $table->decimal('interest_rate', 5, 2);
            $table->integer('duration_days');
            $table->date('start_date');
            $table->text('deposit_description')->nullable();
            $table->string('savings_product_id')->nullable();
            $table->string('account_type')->nullable()->default('fixed_deposit');
            $table->longText('configuration')->nullable();
            $table->date('maturity_date')->nullable();
            $table->timestamp('terminated_at')->nullable();
            $table->decimal('penalty_amount', 15, 2)->nullable();
            $table->string('interest_payment_type', 191)->nullable();
            $table->decimal('total_interest_payable', 20, 2)->nullable();
            $table->decimal('total_interest_payable_to_date', 20, 2)->nullable();
            $table->decimal('total_interest_accrued', 20, 2)->nullable();
            $table->string('account_officer', 191)->nullable();
            $table->string('roll_over_option', 191)->nullable();
            $table->text('depreciation_value_over_time')->nullable();
            $table->enum('status', ['pending','active','terminated','matured','awaiting_approval','paid'])->default('active');
            $table->timestamp('paid_at')->nullable();
            $table->decimal('withholding_tax_rate', 8, 2)->nullable();
            $table->decimal('penalty_rate', 8, 2)->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('owner_id')->nullable();
            $table->nullableTimestamps();
            $table->softDeletes();
        });

        Schema::create('placements', function (Blueprint $table) {
            $table->id();
            $table->decimal('amount', 15, 2);
            $table->unsignedBigInteger('bank_gl');
            $table->unsignedBigInteger('placement_gl');
            $table->string('description');
            $table->enum('status', ['pending','placed','matured','cancelled'])->default('pending');
            $table->date('placement_date')->nullable();
            $table->date('maturity_date')->nullable();
            $table->decimal('interest_rate', 5, 2)->nullable();
            $table->string('placement_reference')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('treasury_bills', function (Blueprint $table) {
            $table->id();
            $table->string('owner');
            $table->unsignedBigInteger('owner_id')->nullable();
            $table->json('gl_configuration')->nullable();
            $table->decimal('amount', 15, 2);
            $table->decimal('interest_rate', 5, 2);
            $table->integer('duration_days');
            $table->date('start_date');
            $table->date('maturity_date')->nullable();
            $table->text('description')->nullable();
            $table->boolean('recurring')->default(0);
            $table->string('status')->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->decimal('face_value', 15, 2)->nullable();
            $table->decimal('discount_rate', 5, 2)->nullable();
            $table->decimal('purchase_price', 15, 2)->nullable();
            $table->nullableTimestamps();
            $table->softDeletes();
        });

        Schema::create('treasury', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('currency', 10);
            $table->decimal('rates_to_dollar', 15, 6)->default(0.000000);
            $table->enum('fee_type', ['percentage','fixed']);
            $table->decimal('fees_value', 15, 6)->default(0.000000);
            $table->decimal('fees_capped_at', 20, 6)->nullable();
            $table->decimal('balance', 20, 6)->default(0.000000);
            $table->decimal('low_threshold_limit', 20, 6)->default(0.000000);
            $table->longText('configuration')->nullable();
            $table->enum('status', ['active','inactive'])->default('active');
            $table->unsignedBigInteger('savings_id')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('investors', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('country');
            $table->string('first_name');
            $table->string('last_name');
            $table->string('business_name');
            $table->string('gender');
            $table->string('title');
            $table->string('mobile');
            $table->string('email');
            $table->date('dob');
            $table->string('address');
            $table->string('city');
            $table->string('state');
            $table->string('zipcode');
            $table->string('landline');
            $table->string('working_status');
            $table->string('photo');
            $table->text('description');
            $table->nullableTimestamps();
        });

        Schema::create('investor_files', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('investor_id');
            $table->string('filename');
            $table->string('url');
            $table->text('description');
            $table->nullableTimestamps();
        });

        Schema::create('investor_account_products', function (Blueprint $table) {
            $table->id();
            $table->string('product_name');
            $table->boolean('allow_duplicate_transactions');
            $table->decimal('interest_rate_per_annum', 8, 2);
            $table->string('interest_method');
            $table->string('interest_posting_frequency');
            $table->string('when_should_interest_be_added');
            $table->decimal('minimum_balance_for_interest_rate', 10, 2);
            $table->boolean('allow_savings_overdrawn');
            $table->decimal('minimum_balance_for_withdrawal', 10, 2);
            $table->longText('branch_id');
            $table->nullableTimestamps();
        });

        Schema::create('investor_account_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('account');
            $table->string('investor_id');
            $table->string('date');
            $table->string('credit');
            $table->string('debit');
            $table->string('balance');
            $table->string('bank_account_id');
            $table->nullableTimestamps();
        });

        Schema::create('investor_fees', function (Blueprint $table) {
            $table->id();
            $table->string('fee_name');
            $table->decimal('fee_amount', 8, 2);
            $table->string('posting_frequency');
            $table->string('when_to_add');
            $table->string('pro_rata_basis');
            $table->boolean('if_zero_negative_balance');
            $table->unsignedBigInteger('investor_product_id');
            $table->unsignedBigInteger('bank_account_id');
            $table->nullableTimestamps();
        });

        Schema::create('loan_investment_products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('product_name');
            $table->decimal('interest_rate', 8, 2);
            $table->string('interest_posting_frequency');
            $table->longText('branch_ids');
            $table->nullableTimestamps();
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('loan_investment_products');
        Schema::dropIfExists('investor_fees');
        Schema::dropIfExists('investor_account_transactions');
        Schema::dropIfExists('investor_account_products');
        Schema::dropIfExists('investor_files');
        Schema::dropIfExists('investors');
        Schema::dropIfExists('treasury');
        Schema::dropIfExists('treasury_bills');
        Schema::dropIfExists('placements');
        Schema::dropIfExists('fixed_deposits');
    }
};