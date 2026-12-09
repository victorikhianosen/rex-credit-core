<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('terminals', function (Blueprint $table) {
            $table->id();
            $table->string('terminal_app_version')->nullable();
            $table->string('base_app_version')->nullable();
            $table->string('terminal_model')->nullable();
            $table->string('serial_no')->unique();
            $table->unsignedBigInteger('borrower_id')->nullable();
            $table->string('terminal_id')->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('business_id')->nullable();
            $table->string('status')->default('active');
            $table->string('geo_location')->nullable();
            $table->string('state')->nullable();
            $table->string('city')->nullable();
            $table->unsignedBigInteger('savings_id')->nullable();
            $table->string('savings_account_number')->nullable();
            $table->timestamps();

            $table->index(['business_id', 'serial_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('terminals');
    }
};
