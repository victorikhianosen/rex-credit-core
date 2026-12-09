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
        if (!Schema::hasTable('bill_providers')) {
            Schema::create('bill_providers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 191);
            $table->decimal('balance', 8, 2)->nullable()->default(0.00);
            $table->string('display_name', 191);
            $table->string('type', 191)->nullable();
            $table->text('configuration')->nullable();
            $table->string('status', 191)->default('inactive');
            $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bill_providers');
    }
};
