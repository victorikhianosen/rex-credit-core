<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pos_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('terminal_id');
            $table->string('rrn');
            $table->string('stan');
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->string('card_id', 32)->nullable();
            $table->integer('amount');
            $table->string('status_code');
            $table->string('message');
            $table->decimal('balance', 14, 2)->nullable();
            $table->string('correlation_id')->nullable();
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->unsignedBigInteger('ledger_transaction_id')->nullable();
            $table->timestamps();

            $table->unique(['terminal_id', 'rrn', 'stan']);
            $table->index(['customer_id', 'card_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_transactions');
    }
};
