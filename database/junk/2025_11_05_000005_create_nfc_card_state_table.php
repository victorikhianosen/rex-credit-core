<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nfc_card_state', function (Blueprint $table) {
            $table->string('card_id', 32)->primary();
            $table->timestamp('last_seen_at')->nullable();
            $table->string('last_rrn')->nullable();
            $table->string('last_stan')->nullable();
            $table->json('replay_hashes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nfc_card_state');
    }
};
