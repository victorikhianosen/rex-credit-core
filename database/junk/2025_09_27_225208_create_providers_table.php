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
        if (Schema::hasTable('bill_providers')) {
            return;
        }

        Schema::create('bill_providers', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g. shago, quickteller
            $table->string('display_name');   // e.g. Shago, Quickteller
            $table->string('type')->nullable(); // if you want to store credentials
            $table->text('configuration')->nullable(); // if you want to store credentials
            $table->string('status')->default('inactive'); // active or not
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bill_providers');
    }
};
