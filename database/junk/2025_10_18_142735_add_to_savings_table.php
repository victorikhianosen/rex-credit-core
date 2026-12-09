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
        Schema::table('savings_transactions', function (Blueprint $table) {
            $table->decimal('transaction_amount', 20, 2)->change();
            $table->decimal('balance', 20, 2)->change();
            $table->decimal('debit', 20, 2)->change();
            $table->decimal('credit', 20, 2)->change();
        });

        Schema::table('savings', function (Blueprint $table) {
            $table->decimal('available_balance', 20, 2)->change();
            $table->decimal('ledger_balance', 20, 2)->change();
            $table->decimal('transfer_in', 20, 2)->change();
            $table->decimal('transfer_out', 20, 2)->change();
            $table->decimal('commissions', 20, 2)->change();
        });

        Schema::table('loans', function (Blueprint $table) {
            $table->decimal('loan_amount', 20, 2)->change();
            $table->decimal('principal_balance', 20, 2)->change();
            $table->decimal('paid_principal', 20, 2)->change();
            $table->decimal('penalty_amount', 20, 2)->change();
            $table->decimal('fees_amount', 20, 2)->change();
            $table->decimal('total_outstanding_amount', 20, 2)->change();
            $table->decimal('interest_amount', 20, 2)->change();
            $table->decimal('accrued_interest', 20, 2)->change();
        });

        Schema::table('repayments', function (Blueprint $table) {
            $table->decimal('total_amount_paid', 20, 2)->change();
        });
        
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
