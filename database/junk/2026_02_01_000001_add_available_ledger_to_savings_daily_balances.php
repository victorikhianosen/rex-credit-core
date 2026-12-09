<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('savings_daily_balances', function (Blueprint $table) {
            $table->decimal('available_balance', 20, 2)->default(0)->after('closing_balance');
            $table->decimal('ledger_balance', 20, 2)->default(0)->after('available_balance');
        });
    }

    public function down(): void
    {
        Schema::table('savings_daily_balances', function (Blueprint $table) {
            $table->dropColumn(['available_balance', 'ledger_balance']);
        });
    }
};
