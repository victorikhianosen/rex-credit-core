<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::create('action_gl_mappings', function (Blueprint $table) {
            $table->id();
            $table->string('action'); // Action name
            $table->unsignedBigInteger('debit_gl_id')->nullable(); // Debit GL account ID
            $table->unsignedBigInteger('credit_gl_id')->nullable(); // Credit GL account ID
            $table->timestamps();

         
        });
    }

    public function down()
    {
        Schema::dropIfExists('action_gl_mappings');
    }
};
