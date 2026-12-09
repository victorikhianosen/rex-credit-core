<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('savings_daily_balances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('savings_id');
            $table->date('balance_date');
            $table->decimal('opening_balance', 20, 2)->default(0);
            $table->decimal('closing_balance', 20, 2)->default(0);
            $table->decimal('credits_total', 20, 2)->default(0);
            $table->decimal('debits_total', 20, 2)->default(0);
            $table->timestamps();

            $table->unique(['savings_id', 'balance_date']);
            $table->index(['balance_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('savings_daily_balances');
    }
};
