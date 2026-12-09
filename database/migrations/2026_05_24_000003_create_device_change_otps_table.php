<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('device_change_otps')) {
            return;
        }

        Schema::create('device_change_otps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('borrower_id')->constrained('borrowers')->cascadeOnDelete();
            $table->string('otp');                          // hashed
            $table->string('pending_device_id');
            $table->string('pending_device_platform')->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();

            $table->index('borrower_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_change_otps');
    }
};
