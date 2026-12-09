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
        if (!Schema::hasTable('loans') || Schema::hasColumn('loans', 'daily_interest_amount')) {
            return;
        }

        Schema::table('loans', function (Blueprint $table) {
            $table->decimal('daily_interest_amount', 15, 2)->nullable()->after('interest_amount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('loans') || !Schema::hasColumn('loans', 'daily_interest_amount')) {
            return;
        }

        Schema::table('loans', function (Blueprint $table) {
            $table->dropColumn('daily_interest_amount');
        });
    }
};
