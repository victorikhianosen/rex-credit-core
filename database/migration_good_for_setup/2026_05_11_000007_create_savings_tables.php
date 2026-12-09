<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $this->down();
        Schema::create('savings_products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('product_name')->nullable();
            $table->decimal('developer_fee_percent', 5, 2)->default(0.00);
            $table->string('account_type')->nullable()->default('savings');
            $table->longText('configuration')->nullable();
            $table->boolean('allow_duplicate_transactions')->nullable();
            $table->decimal('interest_rate_per_annum', 8, 2)->nullable();
            $table->decimal('withholding_tax_rate', 8, 2)->nullable();
            $table->decimal('penalty_rate', 8, 2)->nullable();
            $table->string('interest_method')->nullable();
            $table->string('interest_posting_frequency')->nullable();
            $table->string('when_should_interest_be_added')->nullable();
            $table->decimal('minimum_balance_for_interest_rate', 10, 2)->nullable();
            $table->boolean('allow_savings_overdrawn')->nullable();
            $table->decimal('minimum_balance_for_withdrawal', 10, 2)->nullable();
            $table->string('branch_ids')->nullable();
            $table->nullableTimestamps();
            $table->softDeletes();
        });

        Schema::create('savings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('borrower_id');
            $table->bigInteger('staff_id')->nullable();
            $table->unsignedBigInteger('savings_product_id');
            $table->decimal('deposits', 20, 2)->nullable();
            $table->decimal('transfer_in', 20, 2)->nullable();
            $table->decimal('withdrawal', 20, 2)->nullable();
            $table->decimal('fees', 15, 2)->nullable();
            $table->decimal('interest', 15, 2)->nullable();
            $table->decimal('dividends', 15, 2)->nullable();
            $table->decimal('transfer_out', 20, 2)->nullable();
            $table->decimal('daily_withdrawal_limit', 20, 2)->nullable();
            $table->decimal('whatsapp_no_otp_limit', 19, 4)->nullable();
            $table->decimal('commissions', 20, 2)->nullable();
            $table->decimal('available_balance', 20, 2)->nullable();
            $table->decimal('ledger_balance', 20, 2)->nullable();
            $table->string('account_number')->nullable();
            $table->text('webhook_url')->nullable();
            $table->string('old_account_number', 191)->nullable();
            $table->string('nuban')->nullable();
            $table->string('account_name')->nullable();
            $table->string('account_tier')->nullable();
            $table->string('account_type')->nullable();
            $table->string('business_id')->nullable();
            $table->string('bank_name')->nullable();
            $table->string('currency')->nullable();
            $table->string('routing_number')->nullable();
            $table->string('sort_code')->nullable();
            $table->string('customer_id')->nullable();
            $table->decimal('overdraft_balance', 15, 2)->nullable();
            $table->decimal('overdraft_fees', 15, 2)->nullable();
            $table->text('status')->nullable();
            $table->text('savings_description')->nullable();
            $table->decimal('minimum_balance_for_interest', 15, 2)->nullable();
            $table->decimal('interest_rate_per_annum', 15, 2)->nullable();
            $table->decimal('minimum_balance_for_withdrawal', 15, 2)->nullable();
            $table->string('interest_posting_frequency')->nullable();
            $table->longText('paystack_response')->nullable();
            $table->string('paystack_code')->nullable();
            $table->string('bridge_id')->nullable();
            $table->string('bank_address')->nullable();
            $table->string('bank_routing_number')->nullable();
            $table->string('bank_account_number')->nullable();
            $table->string('bank_beneficiary_name')->nullable();
            $table->string('bank_beneficiary_address')->nullable();
            $table->string('payment_rail')->nullable();
            $table->string('payment_rails')->nullable();
            $table->string('wallet_destination')->nullable();
            $table->string('destination_id')->nullable();
            $table->string('destination_address')->nullable();
            $table->string('destination_currency')->nullable();
            $table->string('destination_rail')->nullable();
            $table->nullableTimestamps();
            $table->softDeletes();
        });

        Schema::create('savings_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 191);
            $table->longText('data')->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('borrower_id');
            $table->unsignedBigInteger('savings_id');
            $table->decimal('transaction_amount', 20, 2);
            $table->decimal('balance', 20, 2)->default(0.00);
            $table->date('transaction_date');
            $table->time('transaction_time');
            $table->dateTime('effective_at')->nullable();
            $table->dateTime('posted_at')->nullable();
            $table->decimal('amount_signed', 20, 2)->nullable();
            $table->decimal('balance_after', 20, 2)->nullable();
            $table->unsignedBigInteger('reverses_transaction_id')->nullable();
            $table->string('transaction_type');
            $table->text('transaction_description');
            $table->decimal('debit', 20, 2)->nullable();
            $table->decimal('credit', 20, 2)->nullable();
            $table->string('status_id')->nullable();
            $table->string('coa')->nullable();
            $table->string('receipt')->nullable();
            $table->decimal('rates', 15, 6)->nullable();
            $table->string('currency', 10)->nullable();
            $table->string('external_tx_id')->nullable();
            $table->longText('external_response')->nullable();
            $table->text('comment')->nullable();
            $table->string('staff_id')->nullable();
            $table->string('provider')->nullable();
            $table->string('category')->nullable()->default('fund_received');
            $table->text('details')->nullable();
            $table->string('treasury_transfer_details')->nullable();
            $table->string('currency_pair')->nullable();
            $table->nullableTimestamps();
            $table->softDeletes();
        });

        Schema::create('saving_fees', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('fee_name');
            $table->decimal('fee_amount', 8, 2);
            $table->string('posting_frequency');
            $table->string('when_to_add');
            $table->boolean('pro_rata_basis');
            $table->boolean('if_zero_negative_balance');
            $table->unsignedBigInteger('saving_product_id');
            $table->unsignedBigInteger('bank_account_id');
            $table->nullableTimestamps();
        });

        Schema::create('saving_withdrawal_fees', function (Blueprint $table) {
            $table->id();
            $table->string('fee_name');
            $table->string('fee_calculation');
            $table->decimal('fee_amount', 8, 2);
            $table->string('apply_to_withdrawal_types');
            $table->decimal('min_withdrawal_amount', 8, 2);
            $table->decimal('max_withdrawal_amount', 8, 2);
            $table->unsignedBigInteger('saving_product_id');
            $table->unsignedBigInteger('bank_account_id');
            $table->nullableTimestamps();
        });

        Schema::create('saving_transaction_types', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('category');
            $table->string('name');
            $table->nullableTimestamps();
        });

        Schema::create('savings_transaction_types', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->enum('category', ['debit','credit']);
            $table->string('name');
            $table->nullableTimestamps();
        });

        Schema::create('savings_statuses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('status');
            $table->nullableTimestamps();
        });

        Schema::create('savings_daily_balances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('savings_id');
            $table->unsignedBigInteger('company_id')->nullable();
            $table->date('balance_date');
            $table->decimal('opening_balance', 20, 2)->default(0.00);
            $table->decimal('closing_balance', 20, 2)->default(0.00);
            $table->decimal('available_balance', 20, 2)->default(0.00);
            $table->decimal('ledger_balance', 20, 2)->default(0.00);
            $table->decimal('credits_total', 20, 2)->default(0.00);
            $table->decimal('debits_total', 20, 2)->default(0.00);
            $table->nullableTimestamps();
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('savings_daily_balances');
        Schema::dropIfExists('savings_statuses');
        Schema::dropIfExists('savings_transaction_types');
        Schema::dropIfExists('saving_transaction_types');
        Schema::dropIfExists('saving_withdrawal_fees');
        Schema::dropIfExists('saving_fees');
        Schema::dropIfExists('savings_transactions');
        Schema::dropIfExists('savings');
        Schema::dropIfExists('savings_products');
    }
};