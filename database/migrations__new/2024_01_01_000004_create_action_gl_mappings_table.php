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
        if (!Schema::hasTable('action_gl_mappings')) {
            Schema::create('action_gl_mappings', function (Blueprint $table) {
            $table->id();
            $table->string('action');
            $table->unsignedBigInteger('debit_gl_id')->nullable();
            $table->unsignedBigInteger('credit_gl_id')->nullable();
            $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('action_gl_mappings');
    }
};
