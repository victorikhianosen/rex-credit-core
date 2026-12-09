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
        Schema::create('guarantors', function (Blueprint $table) {
            $table->id();
            $table->string('country');
            $table->string('first_name');
            $table->string('last_name');
            $table->string('business_name');
            $table->string('unique_number');
            $table->string('gender');
            $table->string('title');
            $table->string('mobile');
            $table->string('email');
            $table->date('dob');
            $table->string('address');
            $table->string('city');
            $table->string('state');
            $table->string('zipcode');
            $table->string('landline');
            $table->string('working_status');
            $table->string('photo');
            $table->text('description');
            $table->boolean('loan_office_access');
            $table->timestamps();
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('guarantors');
    }
};
