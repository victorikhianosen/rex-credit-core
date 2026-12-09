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
        if (!Schema::hasTable('terminals')) {
            Schema::create('terminals', function (Blueprint $table) {
            $table->id();
            $table->string('terminal_app_version', 191)->nullable();
            $table->string('base_app_version', 191)->nullable();
            $table->string('terminal_model', 191)->nullable();
            $table->string('serial_no', 191);
            $table->string('terminal_tag')->nullable();
            $table->unsignedBigInteger('borrower_id')->nullable();
            $table->string('terminal_id', 191)->nullable();
            $table->string('merchant_id', 191)->nullable();
            $table->integer('company_id')->nullable();
            $table->unsignedBigInteger('business_id')->nullable();
            $table->string('status', 191)->default('active');
            $table->string('geo_location', 191)->nullable();
            $table->string('state', 191)->nullable();
            $table->string('city', 191)->nullable();
            $table->unsignedBigInteger('savings_id')->nullable();
            $table->string('savings_account_number', 191)->nullable();
            $table->string('webhook_url', 191)->nullable();
            $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('terminals');
    }
};
