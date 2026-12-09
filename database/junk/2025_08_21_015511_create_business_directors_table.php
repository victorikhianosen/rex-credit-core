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
        Schema::create('business_directors', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_application_id');

            // Director info
            $table->string('first_name');
            $table->string('last_name');
            $table->string('middle_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('bvn')->nullable();
            $table->decimal('share_percentage', 5, 2)->nullable(); // e.g. 33.33%

            // Valid ID details
            $table->string('valid_id_type')->nullable();
            $table->string('valid_id_file')->nullable(); // path to uploaded file

            $table->timestamps();

            // Foreign key
            $table->foreign('business_application_id')
                ->references('id')->on('business_applications')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('business_directors');
    }
};
