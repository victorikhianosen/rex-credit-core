<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('identity_verifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->string('type', 10);
            $table->string('id_number', 20);
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->string('status', 50)->nullable();
            $table->boolean('verified')->default(false);
            $table->string('message', 255)->nullable();
            $table->string('source', 50)->default('qoreid');
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'type', 'id_number'], 'identity_verifications_company_type_number_unique');
            $table->index(['type', 'id_number'], 'identity_verifications_type_number_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('identity_verifications');
    }
};
