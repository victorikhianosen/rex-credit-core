<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('savings_transactions', function (Blueprint $table) {
            $table->dateTime('effective_at')->nullable()->after('transaction_time');
            $table->dateTime('posted_at')->nullable()->after('effective_at');
            $table->decimal('amount_signed', 20, 2)->nullable()->after('posted_at');
            $table->decimal('balance_after', 20, 2)->nullable()->after('amount_signed');
            $table->unsignedBigInteger('reverses_transaction_id')->nullable()->after('balance_after');
            $table->index(['savings_id', 'effective_at']);
            $table->index(['reverses_transaction_id']);
        });
    }

    public function down(): void
    {
        Schema::table('savings_transactions', function (Blueprint $table) {
            $table->dropIndex(['savings_id', 'effective_at']);
            $table->dropIndex(['reverses_transaction_id']);
            $table->dropColumn([
                'effective_at',
                'posted_at',
                'amount_signed',
                'balance_after',
                'reverses_transaction_id',
            ]);
        });
    }
};
