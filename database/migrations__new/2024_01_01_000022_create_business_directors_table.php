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
        if (!Schema::hasTable('business_directors')) {
            Schema::create('business_directors', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_application_id');
            $table->string('first_name');
            $table->string('last_name');
            $table->string('middle_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            $table->date('dob')->nullable();
            $table->string('gender')->nullable();
            $table->string('nationality')->nullable();
            $table->string('bvn')->nullable();
            $table->decimal('shares_held', 5, 2)->nullable();
            $table->string('valid_id_type')->nullable();
            $table->string('valid_id_file')->nullable();
            $table->string('utility_bill', 191)->nullable();
            $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('business_directors');
    }
};
