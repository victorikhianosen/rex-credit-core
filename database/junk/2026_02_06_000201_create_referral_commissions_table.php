<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referral_commissions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('referrer_id');
            $table->unsignedBigInteger('referred_id');
            $table->decimal('amount', 14, 2);
            $table->string('type', 20); // referrer | referred
            $table->string('status', 20)->default('pending'); // pending | eligible | cashed_out
            $table->timestamps();

            $table->index(['referrer_id']);
            $table->index(['referred_id']);
            $table->index(['status']);

            $table->foreign('referrer_id')->references('id')->on('borrowers')->onDelete('cascade');
            $table->foreign('referred_id')->references('id')->on('borrowers')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_commissions');
    }
};
