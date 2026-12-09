<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bot_usage_logs', function (Blueprint $table) {
            $table->id();
            $table->string('identifier')->unique()->index(); // phone or app:borrower_id
            $table->unsignedBigInteger('borrower_id')->nullable()->index();
            $table->timestamp('window_start');
            $table->unsignedInteger('message_count')->default(0);
            $table->unsignedInteger('drift_count')->default(0);
            $table->unsignedInteger('tokens_used')->default(0);
            $table->timestamp('cooled_until')->nullable();
            $table->unsignedTinyInteger('cooldown_level')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bot_usage_logs');
    }
};
