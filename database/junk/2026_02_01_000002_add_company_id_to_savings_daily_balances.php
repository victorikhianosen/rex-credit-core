<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('savings_daily_balances', function (Blueprint $table) {
            $table->unsignedBigInteger('company_id')->nullable()->after('savings_id');
            $table->index(['company_id', 'balance_date']);
        });
    }

    public function down(): void
    {
        Schema::table('savings_daily_balances', function (Blueprint $table) {
            $table->dropIndex(['company_id', 'balance_date']);
            $table->dropColumn('company_id');
        });
    }
};
