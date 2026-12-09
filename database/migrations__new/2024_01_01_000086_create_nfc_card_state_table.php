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
        if (!Schema::hasTable('nfc_card_state')) {
            Schema::create('nfc_card_state', function (Blueprint $table) {
            $table->id();
            $table->string('card_id', 32);
            $table->timestamp('last_seen_at')->nullable();
            $table->string('last_rrn', 191)->nullable();
            $table->string('last_stan', 191)->nullable();
            $table->json('replay_hashes')->nullable();
            $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('nfc_card_state');
    }
};
