<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Two ways to put money into a customer's wallet besides transferring to it: a card payment (portal_payments)
 * and an auto-debit mandate on their bank account (auto_debit_mandates, with each collection recorded in
 * auto_debit_collections). Either way the money lands in the wallet and the usual repayment takes it from there.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('portal_payments')) {
            Schema::create('portal_payments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable()->index();
                $table->unsignedBigInteger('borrower_id')->index();
                $table->unsignedBigInteger('savings_id')->index();
                $table->unsignedBigInteger('loan_id')->nullable()->index();
                $table->string('channel', 20)->default('card');
                $table->string('reference', 64)->unique();
                $table->decimal('amount', 15, 2);
                $table->string('status', 20)->default('pending')->index(); // pending | completed | failed | abandoned
                $table->string('provider_reference', 100)->nullable();
                $table->string('failure_reason')->nullable();
                $table->timestamp('wallet_credited_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('auto_debit_mandates')) {
            Schema::create('auto_debit_mandates', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable()->index();
                $table->unsignedBigInteger('borrower_id')->index();
                $table->unsignedBigInteger('savings_id')->index();
                $table->unsignedBigInteger('loan_id')->nullable()->index();
                $table->string('provider', 20);
                $table->string('provider_mandate_id', 100)->nullable()->index();
                $table->string('status', 24)->default('pending_authorization')->index(); // pending_authorization | active | cancelled | failed
                $table->string('bank_code', 10);
                $table->string('account_number', 20);
                $table->string('account_name');
                $table->decimal('max_amount', 15, 2);
                $table->date('starts_on');
                $table->date('ends_on')->nullable();
                $table->text('instructions')->nullable();
                $table->string('authorization_url', 500)->nullable();
                $table->string('failure_reason')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('auto_debit_collections')) {
            Schema::create('auto_debit_collections', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable()->index();
                $table->unsignedBigInteger('mandate_id')->index();
                $table->unsignedBigInteger('loan_id')->index();
                $table->unsignedBigInteger('schedule_id')->index();
                $table->unsignedTinyInteger('attempt')->default(1);
                $table->string('reference', 64)->unique();
                $table->decimal('amount', 15, 2);
                $table->string('status', 20)->default('pending')->index(); // pending | success | failed
                $table->string('provider_reference', 100)->nullable();
                $table->string('failure_reason')->nullable();
                $table->timestamp('wallet_credited_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('auto_debit_collections');
        Schema::dropIfExists('auto_debit_mandates');
        Schema::dropIfExists('portal_payments');
    }
};
