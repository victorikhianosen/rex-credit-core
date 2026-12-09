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
                if (!Schema::hasColumn('assets', 'company_id')) {
                    $table->integer('company_id')->after('value')->nullable();
                }
                if (!Schema::hasColumn('assets', 'branch_id')) {
                    $table->integer('branch_id')->after('company_id')->nullable();
                }
            });
        }

        if (Schema::hasTable('asset_management_types')) {
            Schema::table('asset_management_types', function (Blueprint $table) {
                if (!Schema::hasColumn('asset_management_types', 'company_id')) {
                    $table->integer('company_id')->after('name')->nullable();
                }
                if (!Schema::hasColumn('asset_management_types', 'branch_id')) {
                    $table->integer('branch_id')->after('company_id')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('assets')) {
            Schema::table('assets', function (Blueprint $table) {
                $dropColumns = array_filter([
                    Schema::hasColumn('assets', 'company_id') ? 'company_id' : null,
                    Schema::hasColumn('assets', 'branch_id') ? 'branch_id' : null,
                ]);

                if (!empty($dropColumns)) {
                    $table->dropColumn($dropColumns);
                }
            });
        }

        if (Schema::hasTable('asset_management_types')) {
            Schema::table('asset_management_types', function (Blueprint $table) {
                $dropColumns = array_filter([
                    Schema::hasColumn('asset_management_types', 'company_id') ? 'company_id' : null,
                    Schema::hasColumn('asset_management_types', 'branch_id') ? 'branch_id' : null,
                ]);

                if (!empty($dropColumns)) {
                    $table->dropColumn($dropColumns);
                }
            });
        }
    }
};
