<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A caution fee held in the merchant's own account instead of being
     * debited. While a lock is active, customer-initiated debits may not take
     * the account's available balance below `amount`; it is released once the
     * account has `release_txn_count` qualifying transactions after locked_at,
     * and the money simply stays with the merchant.
     *
     * The amount and count are copied from the fee at lock time, so editing
     * the fee later never moves an existing lock. One lock per business
     * application, matching the charge-once rule of the debit mode.
     */
    public function up(): void
    {
        if (Schema::hasTable('caution_fee_locks')) {
            return;
        }

        Schema::create('caution_fee_locks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('borrower_id')->index();
            $table->unsignedBigInteger('savings_id');
            $table->unsignedBigInteger('business_application_id')->unique();
            $table->unsignedBigInteger('savings_product_fee_id')->nullable();
            $table->unsignedBigInteger('waiver_id')->nullable();
            $table->decimal('amount', 15, 2);
            $table->unsignedInteger('release_txn_count');
            $table->unsignedInteger('txn_count')->default(0); // last counted progress, for display
            $table->string('reference', 100)->unique();
            $table->string('terminal_tag', 100)->nullable();
            $table->string('status', 10)->default('active'); // active | released
            $table->timestamp('locked_at');
            $table->timestamp('released_at')->nullable();
            $table->timestamps();

            $table->index(['savings_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('caution_fee_locks');
    }
};
