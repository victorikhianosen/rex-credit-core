<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('in_app_bot_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('borrower_id')->constrained()->onDelete('cascade');
            $table->string('session_id')->index();     // "app:{borrower_id}" — keyed into BotConversation
            $table->string('message_type')->index();   // text | image
            $table->text('text')->nullable();
            $table->string('media_url')->nullable();
            $table->string('status')->default('queued')->index(); // queued|processing|processed|failed
            $table->text('error_message')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('in_app_bot_messages');
    }
};
