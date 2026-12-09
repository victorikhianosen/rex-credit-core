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
        if (!Schema::hasTable('deposit_uploads')) {
            Schema::create('deposit_uploads', function (Blueprint $table) {
            $table->id();
            $table->string('filename');
            $table->string('file_hash');
            $table->text('row_preview');
            $table->integer('record_count');
            $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deposit_uploads');
    }
};
