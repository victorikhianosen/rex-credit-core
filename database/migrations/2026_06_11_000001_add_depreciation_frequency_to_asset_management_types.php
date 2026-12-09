<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asset_management_types', function (Blueprint $table) {
            if (!Schema::hasColumn('asset_management_types', 'depreciation_frequency')) {
                $table->string('depreciation_frequency', 20)->default('monthly')->after('category');
            }
        });
    }

    public function down(): void
    {
        Schema::table('asset_management_types', function (Blueprint $table) {
            $table->dropColumn('depreciation_frequency');
        });
    }
};
