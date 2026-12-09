<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('savings_products', function (Blueprint $table) {
            if (!Schema::hasColumn('savings_products', 'max_withdrawal_count')) {
                $table->unsignedTinyInteger('max_withdrawal_count')->nullable()->after('minimum_balance_for_interest_rate');
            }
        });
    }

    public function down(): void
    {
        Schema::table('savings_products', function (Blueprint $table) {
            if (Schema::hasColumn('savings_products', 'max_withdrawal_count')) {
                $table->dropColumn('max_withdrawal_count');
            }
        });
    }
};
