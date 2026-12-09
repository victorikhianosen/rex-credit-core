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
        if (!Schema::hasTable('savings_transactions')) {
            Schema::create('savings_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 191);
            $table->longText('data')->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('borrower_id');
            $table->unsignedBigInteger('savings_id');
            $table->decimal('transaction_amount', 20, 2);
            $table->decimal('balance', 20, 2)->default(0.00);
            $table->date('transaction_date');
            $table->string('transaction_time');
            $table->dateTime('effective_at')->nullable();
            $table->dateTime('posted_at')->nullable();
            $table->decimal('amount_signed', 20, 2)->nullable();
            $table->decimal('balance_after', 20, 2)->nullable();
            $table->unsignedBigInteger('reverses_transaction_id')->nullable();
            $table->string('transaction_type');
            $table->text('transaction_description');
            $table->decimal('debit', 20, 2)->nullable();
            $table->decimal('credit', 20, 2)->nullable();
            $table->string('status_id')->nullable();
            $table->string('coa')->nullable();
            $table->string('receipt')->nullable();
            $table->decimal('rates', 15, 6)->nullable();
            $table->string('currency', 10)->nullable();
            $table->string('external_tx_id')->nullable();
            $table->longText('external_response')->nullable();
            $table->text('comment')->nullable();
            $table->string('staff_id')->nullable();
            $table->string('provider')->nullable();
            $table->string('category')->nullable()->default('fund_received');
            $table->text('details')->nullable();
            $table->string('treasury_transfer_details')->nullable();
            $table->string('currency_pair')->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->enum('category', ['debit','credit']);
            $table->string('name');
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
        Schema::dropIfExists('savings_transactions');
    }
};
