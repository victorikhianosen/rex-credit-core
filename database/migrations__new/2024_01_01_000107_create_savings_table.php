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
        if (!Schema::hasTable('savings')) {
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
            $table->decimal('commissions', 20, 2)->nullable();
            $table->decimal('available_balance', 20, 2)->nullable();
            $table->decimal('ledger_balance', 20, 2)->nullable();
            $table->string('account_number')->nullable();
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
            $table->unsignedBigInteger('savings_id');
            $table->unsignedBigInteger('company_id')->nullable();
            $table->date('balance_date');
            $table->decimal('opening_balance', 20, 2)->default(0.00);
            $table->decimal('closing_balance', 20, 2)->default(0.00);
            $table->decimal('available_balance', 20, 2)->default(0.00);
            $table->decimal('ledger_balance', 20, 2)->default(0.00);
            $table->decimal('credits_total', 20, 2)->default(0.00);
            $table->decimal('debits_total', 20, 2)->default(0.00);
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
        Schema::dropIfExists('savings');
    }
};
