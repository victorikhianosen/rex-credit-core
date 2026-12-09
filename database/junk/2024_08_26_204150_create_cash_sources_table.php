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
        Schema::create('cash_sources', function (Blueprint $table) {
            $table->id();
            $table->string("name");
            $table->string("opening_balance_notes");
            $table->string("balance_notes");
            $table->string("opening_balance_coins");
            $table->string("balance_coins");
            $table->string("description")->nullable();
            $table->string("added_by");
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cash_sources');
    }
};
