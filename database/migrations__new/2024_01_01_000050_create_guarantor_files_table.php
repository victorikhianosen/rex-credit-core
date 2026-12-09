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
        if (!Schema::hasTable('guarantor_files')) {
            Schema::create('guarantor_files', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('guarantor_id');
            $table->string('filename');
            $table->string('url');
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('guarantor_files');
    }
};
