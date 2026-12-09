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
        Schema::create('savings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('borrower_id')->nullable();
            $table->foreignId('staff_id')->nullable();
            $table->foreignId('savings_product_id');
            $table->decimal('deposits')->default(0);
            $table->decimal('transfer_in')->default(0);
            $table->decimal('withdrawal')->default(0);
            $table->decimal('fees')->default(0);
            $table->decimal('interest')->default(0);
            $table->decimal('dividends')->default(0);
            $table->decimal('transfer_out')->default(0);
            $table->decimal('commissions')->default(0);
            $table->decimal('available_balance')->default(0);
            $table->decimal('ledger_balance')->default(0);
            $table->string('account_number');
            $table->decimal('minimum_balance_for_interest');
            $table->decimal('interest_rate_per_annum');
            $table->decimal('minimum_balance_for_withdrawal');
            $table->string('interest_posting_frequency');
            $table->string('status')->default('pending');
            $table->longText('description')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('savings');
    }
};
