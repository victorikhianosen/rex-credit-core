<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $this->down();
        Schema::create('payment_gateways', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('name');
            $table->string('slug');
            $table->string('public_key')->nullable();
            $table->string('secret_key')->nullable();
            $table->string('webhook_url')->nullable();
            $table->boolean('is_active')->default(0);
            $table->longText('extra_config')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('terminals', function (Blueprint $table) {
            $table->id();
            $table->string('terminal_app_version', 191)->nullable();
            $table->string('base_app_version', 191)->nullable();
            $table->string('terminal_model', 191)->nullable();
            $table->string('serial_no', 191);
            $table->string('terminal_tag')->nullable();
            $table->unsignedBigInteger('borrower_id')->nullable();
            $table->string('terminal_id', 191)->nullable();
            $table->string('merchant_id', 191)->nullable();
            $table->integer('company_id')->nullable();
            $table->unsignedBigInteger('business_id')->nullable();
            $table->string('status', 191)->default('active');
            $table->string('geo_location', 191)->nullable();
            $table->string('state', 191)->nullable();
            $table->string('city', 191)->nullable();
            $table->unsignedBigInteger('savings_id')->nullable();
            $table->string('savings_account_number', 191)->nullable();
            $table->string('webhook_url', 191)->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('cards', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('borrower_id');
            $table->string('payment_method_id');
            $table->string('brand');
            $table->string('last4');
            $table->integer('exp_month');
            $table->integer('exp_year');
            $table->boolean('is_default')->default(0);
            $table->nullableTimestamps();
        });

        Schema::create('nfc_cards', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id');
            $table->string('card_id', 32);
            $table->string('status', 191)->default('active');
            $table->string('pin_hash', 191);
            $table->unsignedInteger('pin_threshold')->default(2000);
            $table->unsignedInteger('failed_pin_attempts')->default(0);
            $table->timestamp('locked_until')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('nfc_card_state', function (Blueprint $table) {
            $table->string('card_id', 32);
            $table->timestamp('last_seen_at')->nullable();
            $table->string('last_rrn', 191)->nullable();
            $table->string('last_stan', 191)->nullable();
            $table->json('replay_hashes')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('pos_disputes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->string('serial_no', 191);
            $table->string('trans_unique_ref', 191);
            $table->string('rrn', 191);
            $table->decimal('amount', 12, 2);
            $table->string('dispute_reason', 191);
            $table->text('description');
            $table->string('status', 191)->default('Pending');
            $table->json('data')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('pos_tokens', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->string('serial_no', 191);
            $table->string('token_hash', 64);
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('rates', function (Blueprint $table) {
            $table->id();
            $table->string('base_currency', 10);
            $table->string('target_currency', 10);
            $table->decimal('rate', 20, 8);
            $table->nullableTimestamps();
        });

        Schema::create('beneficiaries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('borrower_id');
            $table->string('external_account_id')->nullable();
            $table->string('account_number_last4');
            $table->string('routing_number');
            $table->string('bank_name');
            $table->string('account_owner_name');
            $table->string('currency', 6)->default('USD');
            $table->nullableTimestamps();
        });

        Schema::create('bill_providers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 191);
            $table->decimal('balance', 8, 2)->nullable()->default(0.00);
            $table->string('display_name', 191);
            $table->string('type', 191)->nullable();
            $table->text('configuration')->nullable();
            $table->string('status', 191)->default('inactive');
            $table->nullableTimestamps();
        });

        Schema::create('billings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('plan_id');
            $table->date('expiry_date');
            $table->decimal('amount_paid', 8, 2);
            $table->string('payment_status');
            $table->string('reference', 50)->nullable();
            $table->string('card_type', 10)->nullable();
            $table->string('payment_method')->nullable();
            $table->string('card_last4', 4)->nullable();
            $table->string('card_expiry_month', 2)->nullable();
            $table->string('card_expiry_year', 4)->nullable();
            $table->string('authorization_code')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('tellers', function (Blueprint $table) {
            $table->id();
            $table->nullableTimestamps();
        });

        Schema::create('direct_debit_mandates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('borrower_id');
            $table->string('email');
            $table->string('account_number');
            $table->string('bank_code');
            $table->string('reference');
            $table->string('status')->default('pending');
            $table->longText('payload')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('card_mandates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('borrower_id');
            $table->string('email');
            $table->string('reference');
            $table->string('authorization_code')->nullable();
            $table->string('card_type')->nullable();
            $table->string('last4')->nullable();
            $table->string('bank')->nullable();
            $table->string('status')->default('pending');
            $table->longText('payload')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('nfc_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('token', 128)->unique();
            $table->decimal('amount', 12, 2);
            $table->string('card_id')->index();
            $table->string('user_id')->nullable()->index();
            $table->enum('status', ['ACTIVE', 'BURNED', 'EXPIRED'])->default('ACTIVE')->index();
            $table->string('tx_id')->nullable()->index();
            $table->timestamp('burned_at')->nullable();
            $table->string('issuer')->nullable();
            $table->string('signature')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->string('issued_device_id')->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->timestamps();
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('nfc_tokens');
        Schema::dropIfExists('card_mandates');
        Schema::dropIfExists('direct_debit_mandates');
        Schema::dropIfExists('tellers');
        Schema::dropIfExists('billings');
        Schema::dropIfExists('bill_providers');
        Schema::dropIfExists('beneficiaries');
        Schema::dropIfExists('rates');
        Schema::dropIfExists('pos_tokens');
        Schema::dropIfExists('pos_disputes');
        Schema::dropIfExists('nfc_card_state');
        Schema::dropIfExists('nfc_cards');
        Schema::dropIfExists('cards');
        Schema::dropIfExists('terminals');
        Schema::dropIfExists('payment_gateways');
    }
};