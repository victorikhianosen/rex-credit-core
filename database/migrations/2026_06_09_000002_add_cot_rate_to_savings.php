<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('savings', function (Blueprint $table) {
            // NULL = inherit product rate, 0 = disabled, >0 = explicit override
            if (!Schema::hasColumn('savings', 'cot_rate')) {
                $table->decimal('cot_rate', 8, 4)->nullable()->default(null)->after('interest_rate_per_annum');
            }
        });
    }

    public function down(): void
    {
        Schema::table('savings', function (Blueprint $table) {
            $table->dropColumn('cot_rate');
        });
    }
};
