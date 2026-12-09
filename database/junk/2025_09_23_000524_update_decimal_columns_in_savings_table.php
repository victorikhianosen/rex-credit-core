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
        Schema::table('savings', function (Blueprint $table) {
            $table->decimal('transfer_in', 15, 2)->nullable()->default(null)->change();
            $table->decimal('withdrawal', 15, 2)->nullable()->default(null)->change();
            $table->decimal('fees', 15, 2)->nullable()->default(null)->change();
            $table->decimal('interest', 15, 2)->nullable()->default(null)->change();
            $table->decimal('dividends', 15, 2)->nullable()->default(null)->change();
            $table->decimal('transfer_out', 15, 2)->nullable()->default(null)->change();
            $table->decimal('commissions', 15, 2)->nullable()->default(null)->change();
            $table->decimal('available_balance', 15, 2)->nullable()->default(null)->change();
            $table->decimal('ledger_balance', 15, 2)->nullable()->default(null)->change();
            $table->decimal('minimum_balance_for_interest', 15, 2)->nullable()->default(null)->change();
            $table->decimal('interest_rate_per_annum', 15, 2)->nullable()->default(null)->change();
            $table->decimal('minimum_balance_for_withdrawal', 15, 2)->nullable()->default(null)->change();
        });

        Schema::table(
            'schedules',
            function (Blueprint $table) {
                $table->integer('installment')->nullable()->default(null)->after('loan_id');
            }
        );

        Schema::table(
            'repayments',
            function (Blueprint $table) {
                $table->integer('installment')->nullable()->default(null)->after('loan_id');
            }
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('savings', function (Blueprint $table) {
            //
        });
    }
};
