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
        if (!Schema::hasTable('card_mandates')) {
            Schema::create('card_mandates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('borrower_id');
            $table->string('email');
            $table->string('reference');
            $table->string('authorization_code')->nullable();
            $table->string('card_type')->nullable();
            $table->string('last4')->nullable();
            $table->string('bank')->nullable();
            $table->string('status')->default('pending');
            $table->longText('payload')->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('name');
            $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('card_mandates');
    }
};
