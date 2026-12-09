<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per money movement requested of the BaaS API. The reference is the
 * idempotency key (BaaS rejects a repeated one), so it is unique here too.
 *
 * Status: pending -> succeeded | failed | unknown, then succeeded -> posted once
 * the journal has been written. `unknown` and `succeeded` rows older than a few
 * minutes are what the reconciler works through.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('baas_transactions')) {
            return;
        }

        Schema::create('baas_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 191)->unique();
            $table->string('type', 32);              // credit | debit | internal_transfer | interbank_transfer | inbound_credit
            $table->string('account_number', 32);
            $table->string('counterparty_account', 32)->nullable();
            $table->string('counterparty_bank_code', 16)->nullable();
            $table->decimal('amount', 20, 2);
            $table->string('status', 24)->default('pending');
            $table->string('error_code', 64)->nullable();
            $table->string('error_message', 500)->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('savings_id')->nullable();
            $table->unsignedBigInteger('savings_transaction_id')->nullable();
            $table->unsignedBigInteger('loan_id')->nullable();
            $table->json('request')->nullable();
            $table->json('response')->nullable();
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('last_attempt_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'type']);
            $table->index('account_number');
            $table->index('savings_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('baas_transactions');
    }
};
