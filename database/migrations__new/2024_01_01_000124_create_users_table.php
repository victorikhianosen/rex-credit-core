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
        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('user_id')->default(0);
            $table->string('business_name')->nullable();
            $table->string('email')->nullable();
            $table->string('onesignal_id')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('remember_token', 100)->nullable();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('reset_token')->nullable();
            $table->integer('terms')->nullable();
            $table->integer('verified')->nullable();
            $table->string('verification_token')->nullable();
            $table->integer('two_factors_auth')->default(0);
            $table->string('status')->default('active');
            $table->timestamps();
            $table->softDeletes();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
