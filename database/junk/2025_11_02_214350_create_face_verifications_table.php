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
        Schema::create('face_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('borrower_id')->nullable()->constrained()->onDelete('cascade');
            $table->string('bvn')->nullable();
            $table->float('similarity_score')->default(0);
            $table->boolean('is_match')->default(false);
            $table->string('status')->default('pending'); // pending | success | failed
            $table->string('bvn_image_path')->nullable();
            $table->string('selfie_image_path')->nullable();
            $table->json('rekognition_raw')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('face_verifications');
    }
};
