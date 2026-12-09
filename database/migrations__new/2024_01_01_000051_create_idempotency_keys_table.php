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
        if (!Schema::hasTable('idempotency_keys')) {
            Schema::create('idempotency_keys', function (Blueprint $table) {
            $table->id();
            $table->string('key', 191);
            $table->string('endpoint', 191);
            $table->unsignedBigInteger('company_id')->nullable();
            $table->string('type', 10);
            $table->string('id_number', 20);
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->string('status', 50)->nullable();
            $table->integer('verified')->default(0);
            $table->string('message')->nullable();
            $table->string('source', 50)->default('qoreid');
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('idempotency_keys');
    }
};
