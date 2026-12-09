<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $this->down();
        Schema::create('commission_roles', function (Blueprint $table) {
            $table->id();
            $table->string('role_key');
            $table->string('label');
            $table->decimal('percent', 6, 2)->default(0.00);
            $table->boolean('is_active')->default(1);
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('commission_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key');
            $table->json('value')->nullable();
            $table->boolean('is_active')->default(1);
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('commission_entries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('savings_transaction_id');
            $table->unsignedBigInteger('merchant_borrower_id')->nullable();
            $table->unsignedBigInteger('recipient_borrower_id');
            $table->string('role_key');
            $table->string('transaction_type')->nullable();
            $table->decimal('transaction_amount', 14, 2)->default(0.00);
            $table->decimal('msc_amount', 14, 2)->default(0.00);
            $table->decimal('rex_share_amount', 14, 2)->default(0.00);
            $table->decimal('commission_amount', 14, 2)->default(0.00);
            $table->string('status')->default('pending');
            $table->unsignedBigInteger('payout_request_id')->nullable();
            $table->json('meta')->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('commission_payout_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('recipient_borrower_id');
            $table->unsignedBigInteger('savings_id')->nullable();
            $table->decimal('total_amount', 14, 2)->default(0.00);
            $table->string('status')->default('pending');
            $table->date('filter_start')->nullable();
            $table->date('filter_end')->nullable();
            $table->timestamp('requested_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->json('meta')->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('commission_role_assignments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('borrower_id');
            $table->string('role_key');
            $table->unsignedBigInteger('merchant_borrower_id')->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('referral_commissions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('referrer_id');
            $table->unsignedBigInteger('referred_id');
            $table->string('referral_code_used', 50)->nullable();
            $table->decimal('amount', 14, 2);
            $table->decimal('referrer_amount', 14, 2)->nullable();
            $table->decimal('referred_amount', 14, 2)->nullable();
            $table->string('status', 20)->default('pending');
            $table->string('referrer_status', 20)->default('pending');
            $table->string('referred_status', 20)->default('pending');
            $table->timestamp('referrer_cashed_out_at')->nullable();
            $table->timestamp('referred_cashed_out_at')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('usd_wallet_queues', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('borrower_id');
            $table->string('bridge_customer_id');
            $table->string('status')->default('pending');
            $table->unsignedSmallInteger('retries')->default(0);
            $table->nullableTimestamps();
        });

        Schema::create('liquidation_addresses', function (Blueprint $table) {
            $table->id();
            $table->string('bridge_liquidation_id');
            $table->string('chain');
            $table->unsignedBigInteger('savings_id');
            $table->string('address');
            $table->string('currency');
            $table->string('customer_id');
            $table->string('destination_payment_rail');
            $table->string('destination_currency');
            $table->string('destination_address');
            $table->string('state');
            $table->nullableTimestamps();
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('liquidation_addresses');
        Schema::dropIfExists('usd_wallet_queues');
        Schema::dropIfExists('referral_commissions');
        Schema::dropIfExists('commission_role_assignments');
        Schema::dropIfExists('commission_payout_requests');
        Schema::dropIfExists('commission_entries');
        Schema::dropIfExists('commission_settings');
        Schema::dropIfExists('commission_roles');
    }
};