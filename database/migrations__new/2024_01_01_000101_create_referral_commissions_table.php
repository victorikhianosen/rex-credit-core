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
        if (!Schema::hasTable('referral_commissions')) {
            Schema::create('referral_commissions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('referrer_id');
            $table->unsignedBigInteger('referred_id');
            $table->string('referral_code_used', 50)->nullable();
            $table->decimal('amount', 14, 2);
            $table->decimal('referrer_amount', 14, 2)->nullable();
            $table->decimal('referred_amount', 14, 2)->nullable();
            $table->string('status', 20)->default('pending');
            $table->string('referrer_status', 20)->default('pending');
            $table->string('referred_status', 20)->default('pending');
            $table->timestamp('referrer_cashed_out_at')->nullable();
            $table->timestamp('referred_cashed_out_at')->nullable();
            $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('referral_commissions');
    }
};
