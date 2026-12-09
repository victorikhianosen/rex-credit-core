<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('bot_workflows', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('bot_conversation_id');
            $table->string('action', 64);
            $table->string('step', 32)->default('collecting');
            $table->json('payload')->nullable();
            $table->string('execution_ref', 128)->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->unique('bot_conversation_id');
            $table->foreign('bot_conversation_id')
                  ->references('id')
                  ->on('bot_conversations')
                  ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bot_workflows');
    }
};
