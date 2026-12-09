<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            if (!Schema::hasColumn('assets', 'lifespan')) {
                $table->integer('lifespan')->nullable()->after('depreciate_rate');
            }
            if (!Schema::hasColumn('assets', 'scrap_value')) {
                $table->decimal('scrap_value', 15, 2)->nullable()->default(0)->after('lifespan');
            }
        });
    }

    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->dropColumn(array_filter(['lifespan', 'scrap_value'], fn($col) => Schema::hasColumn('assets', $col)));
        });
    }
};
