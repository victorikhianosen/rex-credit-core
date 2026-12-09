<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('borrower_recovery_codes')) {
            return;
        }

        Schema::create('borrower_recovery_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('borrower_id')->constrained('borrowers')->cascadeOnDelete();
            $table->string('code');                         // hashed with bcrypt
            $table->timestamp('used_at')->nullable();
            $table->timestamps();

            $table->index('borrower_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('borrower_recovery_codes');
    }
};
