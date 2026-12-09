<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('watchlist_transaction_reviews')) {
            return;
        }

        Schema::create('watchlist_transaction_reviews', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('borrower_id');
            $table->string('transaction_type', 20); // 'savings' | 'outward_transfer' | 'repayment'
            $table->unsignedBigInteger('transaction_id');
            $table->string('status', 20)->default('approved'); // 'approved' | 'rejected'
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['transaction_type', 'transaction_id'], 'watchlist_review_transaction_unique');
            $table->index(['company_id', 'borrower_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('watchlist_transaction_reviews');
    }
};
