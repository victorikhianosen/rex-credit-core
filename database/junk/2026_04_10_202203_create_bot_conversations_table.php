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
        Schema::create('bot_conversations', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 20)->index();                   // WhatsApp number E.164 (no +)
            $table->unsignedBigInteger('borrower_id')->nullable();  // set once customer is identified
            $table->string('state', 50)->default('idle');           // idle | registering | opening_account | sending_money | buying_airtime | buying_data | awaiting_otp
            $table->json('history')->nullable();                    // last 10 message pairs sent to OpenAI
            $table->json('pending_data')->nullable();               // fields collected mid-flow
            $table->string('pending_action', 50)->nullable();       // action waiting for OTP confirmation
            $table->timestamp('expires_at')->nullable();            // session TTL (30 min inactivity)
            $table->timestamps();

            $table->foreign('borrower_id')->references('id')->on('borrowers')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bot_conversations');
    }
};
