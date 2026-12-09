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
        Schema::create('nfc_offline_transactions', function (Blueprint $table) {
            $table->bigIncrements('id');

            // Multi-tenant
            $table->unsignedBigInteger('company_id')->nullable();

            // Core identifiers
            $table->string('tx_id', 64)->unique();          // device-generated tx id
            $table->string('card_id', 64);                  // NFC card UID / public ID
            $table->string('user_id', 64)->nullable();      // optional mapped user

            // Transaction data
            $table->decimal('amount', 15, 2);
            $table->unsignedBigInteger('pos_sequence');     // anti-replay counter
            $table->unsignedBigInteger('timestamp');        // device epoch ms

            // Security / proof
            $table->string('merkle_proof', 255)->nullable();

            // Device info
            $table->string('device_id', 128);
            $table->string('app_version', 32)->nullable();

            // Sync state
            $table->enum('status', [
                'PENDING',
                'VERIFIED',
                'POSTED',
                'REJECTED',
                'DUPLICATE',
                'FRAUD'
            ])->default('PENDING');

            $table->timestamp('synced_at')->nullable();

            // Raw payload for audit/debug
            $table->json('raw_payload');

            $table->timestamps();

            // ------------------------
            // Indexes
            // ------------------------
            $table->index('card_id');
            $table->index(['card_id', 'pos_sequence']);
            $table->index('device_id');
            $table->index('status');
            $table->index('synced_at');
            $table->index('company_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('nfc_offline_transactions');
    }
};
