<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_inbound_messages', function (Blueprint $table) {
            $table->id();
            $table->string('message_id', 191)->unique();
            $table->string('phone', 20)->index();
            $table->string('message_type', 30)->index();
            $table->text('text')->nullable();
            $table->string('media_id', 191)->nullable()->index();
            $table->json('payload')->nullable();
            $table->string('status', 30)->default('queued')->index();
            $table->text('error_message')->nullable();
            $table->longText('transcript')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_inbound_messages');
    }
};
