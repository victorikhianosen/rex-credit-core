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
            return;
        }

        Schema::table('savings', function (Blueprint $table) {

            // Limits / overdraft
            if (!Schema::hasColumn('savings', 'daily_withdrawal_limit')) {
                $table->decimal('daily_withdrawal_limit', 20, 2)->nullable();
            }
            if (!Schema::hasColumn('savings', 'overdraft_balance')) {
                $table->decimal('overdraft_balance', 15, 2)->nullable();
            }
            if (!Schema::hasColumn('savings', 'overdraft_fees')) {
                $table->decimal('overdraft_fees', 15, 2)->nullable();
            }

            // Account identifiers / metadata
            if (!Schema::hasColumn('savings', 'old_account_number')) {
                $table->string('old_account_number', 191)->nullable()->after('account_number');
            }
            if (!Schema::hasColumn('savings', 'nuban')) {
                $table->string('nuban', 255)->nullable();
            }
            if (!Schema::hasColumn('savings', 'account_tier')) {
                $table->string('account_tier', 255)->nullable();
            }
            if (!Schema::hasColumn('savings', 'account_type')) {
                $table->string('account_type', 255)->nullable();
            }
            if (!Schema::hasColumn('savings', 'business_id')) {
                $table->string('business_id', 255)->nullable();
            }

            if (!Schema::hasColumn('savings', 'currency')) {
                $table->string('currency', 255)->nullable();
            }
            if (!Schema::hasColumn('savings', 'routing_number')) {
                $table->string('routing_number', 255)->nullable();
            }
            if (!Schema::hasColumn('savings', 'sort_code')) {
                $table->string('sort_code', 255)->nullable();
            }
            if (!Schema::hasColumn('savings', 'customer_id')) {
                $table->string('customer_id', 255)->nullable();
            }

            // Bank routing / beneficiary details
            if (!Schema::hasColumn('savings', 'bank_address')) {
                $table->string('bank_address', 255)->nullable();
            }
            if (!Schema::hasColumn('savings', 'bank_routing_number')) {
                $table->string('bank_routing_number', 255)->nullable();
            }
            if (!Schema::hasColumn('savings', 'bank_account_number')) {
                $table->string('bank_account_number', 255)->nullable();
            }
            if (!Schema::hasColumn('savings', 'bank_beneficiary_name')) {
                $table->string('bank_beneficiary_name', 255)->nullable();
            }
            if (!Schema::hasColumn('savings', 'bank_beneficiary_address')) {
                $table->string('bank_beneficiary_address', 255)->nullable();
            }

            // Payment rails / destination
            if (!Schema::hasColumn('savings', 'payment_rail')) {
                $table->string('payment_rail', 255)->nullable();
            }
            if (!Schema::hasColumn('savings', 'payment_rails')) {
                $table->string('payment_rails', 255)->nullable();
            }
            if (!Schema::hasColumn('savings', 'wallet_destination')) {
                $table->string('wallet_destination', 255)->nullable();
            }
            if (!Schema::hasColumn('savings', 'destination_id')) {
                $table->string('destination_id', 255)->nullable();
            }
            if (!Schema::hasColumn('savings', 'destination_address')) {
                $table->string('destination_address', 255)->nullable();
            }
            if (!Schema::hasColumn('savings', 'destination_currency')) {
                $table->string('destination_currency', 255)->nullable();
            }
            if (!Schema::hasColumn('savings', 'destination_rail')) {
                $table->string('destination_rail', 255)->nullable();
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('savings')) {
            return;
        }

        $columns = array_filter([
            Schema::hasColumn('savings', 'daily_withdrawal_limit') ? 'daily_withdrawal_limit' : null,
            Schema::hasColumn('savings', 'old_account_number') ? 'old_account_number' : null,
            Schema::hasColumn('savings', 'nuban') ? 'nuban' : null,
            Schema::hasColumn('savings', 'account_tier') ? 'account_tier' : null,
            Schema::hasColumn('savings', 'account_type') ? 'account_type' : null,
            Schema::hasColumn('savings', 'business_id') ? 'business_id' : null,
            Schema::hasColumn('savings', 'currency') ? 'currency' : null,
            Schema::hasColumn('savings', 'routing_number') ? 'routing_number' : null,
            Schema::hasColumn('savings', 'sort_code') ? 'sort_code' : null,
            Schema::hasColumn('savings', 'customer_id') ? 'customer_id' : null,
            Schema::hasColumn('savings', 'overdraft_balance') ? 'overdraft_balance' : null,
            Schema::hasColumn('savings', 'overdraft_fees') ? 'overdraft_fees' : null,
            Schema::hasColumn('savings', 'bank_address') ? 'bank_address' : null,
            Schema::hasColumn('savings', 'bank_routing_number') ? 'bank_routing_number' : null,
            Schema::hasColumn('savings', 'bank_account_number') ? 'bank_account_number' : null,
            Schema::hasColumn('savings', 'bank_beneficiary_name') ? 'bank_beneficiary_name' : null,
            Schema::hasColumn('savings', 'bank_beneficiary_address') ? 'bank_beneficiary_address' : null,
            Schema::hasColumn('savings', 'payment_rail') ? 'payment_rail' : null,
            Schema::hasColumn('savings', 'payment_rails') ? 'payment_rails' : null,
            Schema::hasColumn('savings', 'wallet_destination') ? 'wallet_destination' : null,
            Schema::hasColumn('savings', 'destination_id') ? 'destination_id' : null,
            Schema::hasColumn('savings', 'destination_address') ? 'destination_address' : null,
            Schema::hasColumn('savings', 'destination_currency') ? 'destination_currency' : null,
            Schema::hasColumn('savings', 'destination_rail') ? 'destination_rail' : null,
        ]);

        if (empty($columns)) {
            return;
        }

        Schema::table('savings', function (Blueprint $table) use ($columns) {
            $table->dropColumn($columns);
        });
    }
};
