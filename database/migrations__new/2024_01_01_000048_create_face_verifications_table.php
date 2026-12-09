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
        if (!Schema::hasTable('face_verifications')) {
            Schema::create('face_verifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('borrower_id')->nullable();
            $table->string('bvn', 191)->nullable();
            $table->double('similarity_score')->default(0.00);
            $table->integer('is_match')->default(0);
            $table->string('status', 191)->default('pending');
            $table->string('bvn_image_path', 191)->nullable();
            $table->string('selfie_image_path', 191)->nullable();
            $table->longText('rekognition_raw')->nullable();
            $table->string('uuid');
            $table->text('connection');
            $table->text('queue');
            $table->longText('payload');
            $table->longText('exception');
            $table->timestamp('failed_at')->useCurrent();
            $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('face_verifications');
    }
};
