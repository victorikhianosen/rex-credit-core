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
        if (!Schema::hasTable('cash_source_transfers')) {
            Schema::create('cash_source_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('cash_source_from_id');
            $table->string('cash_source_to_id');
            $table->string('transaction_date');
            $table->string('transaction_time');
            $table->string('transferred_notes');
            $table->string('transferred_coins');
            $table->string('description')->nullable();
            $table->string('staff_id')->nullable();
            $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cash_source_transfers');
    }
};
