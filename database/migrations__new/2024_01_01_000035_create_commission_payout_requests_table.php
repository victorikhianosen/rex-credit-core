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
        if (!Schema::hasTable('commission_payout_requests')) {
            Schema::create('commission_payout_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('recipient_borrower_id');
            $table->unsignedBigInteger('savings_id')->nullable();
            $table->decimal('total_amount', 14, 2)->default(0.00);
            $table->string('status')->default('pending');
            $table->date('filter_start')->nullable();
            $table->date('filter_end')->nullable();
            $table->timestamp('requested_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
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
        Schema::dropIfExists('commission_payout_requests');
    }
};
