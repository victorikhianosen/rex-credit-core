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
        if (!Schema::hasTable('commission_entries')) {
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
            $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('commission_entries');
    }
};
