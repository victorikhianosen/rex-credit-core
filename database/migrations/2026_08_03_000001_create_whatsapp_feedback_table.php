<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('whatsapp_feedback')) {
            return;
        }

        Schema::create('whatsapp_feedback', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('borrower_id')->nullable()->index();
            $table->unsignedBigInteger('bot_conversation_id')->nullable()->index();
            $table->string('phone', 20)->index();
            $table->text('message');
            $table->string('status', 30)->default('new')->index();
            $table->string('source', 30)->default('whatsapp');
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_feedback');
    }
};
