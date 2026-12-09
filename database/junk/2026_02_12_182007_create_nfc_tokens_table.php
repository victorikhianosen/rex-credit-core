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
        Schema::create('nfc_tokens', function (Blueprint $table) {
            $table->id();

            // Token identity
            $table->string('token', 128)->unique(); // cryptographic token string / hash

            // Value system
            $table->decimal('amount', 12, 2); // token price/value (e.g ₦500, ₦1000)

            // Ownership
            $table->string('card_id')->index();   // NFC card UID / secure element ID
            $table->string('user_id')->nullable()->index(); // wallet owner (optional)

            // Lifecycle
            $table->enum('status', ['ACTIVE', 'BURNED', 'EXPIRED'])->default('ACTIVE')->index();

            // Burn tracking
            $table->string('tx_id')->nullable()->index(); // transaction that burned it
            $table->timestamp('burned_at')->nullable();

            // Security / audit
            $table->string('issuer')->nullable(); // issuing authority / key id
            $table->string('signature')->nullable(); // cryptographic signature
            $table->timestamp('expires_at')->nullable();

            // Device provenance
            $table->string('issued_device_id')->nullable();
            $table->timestamp('issued_at')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('nfc_tokens');
    }
};
