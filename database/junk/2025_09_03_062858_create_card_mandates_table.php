<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::create('card_mandates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('borrower_id')->constrained()->cascadeOnDelete();

            $table->string('email');
            $table->string('reference')->unique(); // Paystack transaction ref
            $table->string('authorization_code')->nullable(); // Card auth code
            $table->string('card_type')->nullable();
            $table->string('last4')->nullable();
            $table->string('bank')->nullable();
            $table->string('status')->default('pending'); // pending | active | failed
            $table->json('payload')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('card_mandates');
    }
};
