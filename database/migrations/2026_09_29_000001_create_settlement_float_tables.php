<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Internal running balance of our prefunded settlement float at an outward
 * transfer provider (CIP/CoralPay first). The provider exposes no balance
 * API, so SettlementFloatService derives the number from savings_transactions
 * and ops re-anchor it on funding / statement reconciliation.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('settlement_floats')) {
            Schema::create('settlement_floats', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id');
                $table->string('provider', 20);
                $table->decimal('balance', 18, 2)->default(0);
                $table->decimal('low_threshold', 18, 2)->default(0);
                $table->decimal('critical_threshold', 18, 2)->default(0);
                $table->decimal('fee_per_transfer', 18, 2)->default(0);
                $table->text('alert_emails')->nullable();
                // savings_transactions.id high-water mark — the sync only ever reads by primary key.
                $table->unsignedBigInteger('last_synced_tx_id')->default(0);
                $table->timestamp('last_synced_at')->nullable();
                $table->string('last_alert_level', 10)->nullable();
                $table->timestamp('last_alerted_at')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'provider']);
            });
        }

        if (!Schema::hasTable('settlement_float_movements')) {
            Schema::create('settlement_float_movements', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('settlement_float_id');
                // funding | adjustment | transfer | transfer_return
                $table->string('type', 20);
                // Signed: negative reduces the float.
                $table->decimal('amount', 18, 2);
                $table->decimal('fee', 18, 2)->default(0);
                $table->decimal('balance_after', 18, 2);
                $table->unsignedBigInteger('savings_transaction_id')->nullable();
                $table->string('reference', 191)->nullable();
                // Transfer counted while still pending — re-checked each sync until final.
                $table->boolean('is_open')->default(false);
                $table->string('note', 1000)->nullable();
                $table->string('created_by', 191)->nullable();
                $table->timestamp('created_at')->nullable();

                // A transfer is counted (and returned) at most once.
                $table->unique(['settlement_float_id', 'type', 'savings_transaction_id'], 'sfm_float_type_tx_unique');
                $table->index(['settlement_float_id', 'is_open']);
                $table->index(['settlement_float_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        // Additive-only: the movement history is an audit trail.
    }
};
