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
        if (Schema::hasTable('assets')) {
            Schema::table('assets', function (Blueprint $table) {
                if (!Schema::hasColumn('assets', 'name')) {
                    $table->string('name')->after('id')->nullable();
                }
                if (!Schema::hasColumn('assets', 'gl_configuration')) {
                    $table->json('gl_configuration')->after('name')->nullable();
                }
            });
        }

        if (Schema::hasTable('asset_management_types')) {
            Schema::table('asset_management_types', function (Blueprint $table) {
                if (!Schema::hasColumn('asset_management_types', 'gl_configuration')) {
                    $table->json('gl_configuration')->after('name')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('assets') && Schema::hasColumn('assets', 'gl_configuration')) {
            Schema::table('assets', function (Blueprint $table) {
                $table->dropColumn('gl_configuration');
            });
        }

        if (Schema::hasTable('asset_management_types') && Schema::hasColumn('asset_management_types', 'gl_configuration')) {
            Schema::table('asset_management_types', function (Blueprint $table) {
                $table->dropColumn('gl_configuration');
            });
        }
    }
};
