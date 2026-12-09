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
        // Schema::create('custom_fields_value', function (Blueprint $table) {
        //     $table->id();
        //     $table->unsignedBigInteger('custom_fields_id');
        //     $table->unsignedBigInteger('user_id');
        //     $table->string('value');
        //     $table->timestamps();

        //     // $table->foreign('custom_fields_id')->references('id')->on('custom_fields');
        //     // $table->foreign('user_id')->references('id')->on('users');
        // });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('custom_fields_value');
    }
};
