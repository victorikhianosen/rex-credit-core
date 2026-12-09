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
        if (!Schema::hasTable('directors')) {
            Schema::create('directors', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_application_id');
            $table->string('first_name');
            $table->string('last_name');
            $table->date('dob');
            $table->text('address');
            $table->string('bvn');
            $table->enum('gender', ['Male','Female','Other']);
            $table->string('nationality');
            $table->string('phone');
            $table->string('shares_held');
            $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('directors');
    }
};
