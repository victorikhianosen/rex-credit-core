<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql' || !Schema::hasTable('treasury_bills')) {
            return;
        }

        Schema::table('treasury_bills', function (Blueprint $table) {
            if (!Schema::hasColumn('treasury_bills', 'face_value')) {
                $table->decimal('face_value', 15, 2)->nullable();
            }
            if (!Schema::hasColumn('treasury_bills', 'discount_rate')) {
                $table->decimal('discount_rate', 5, 2)->nullable();
            }
            if (!Schema::hasColumn('treasury_bills', 'purchase_price')) {
                $table->decimal('purchase_price', 15, 2)->nullable();
            }
            if (Schema::hasColumn('treasury_bills', 'duration_months') && !Schema::hasColumn('treasury_bills', 'duration_days')) {
                $table->renameColumn('duration_months', 'duration_days');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql' || !Schema::hasTable('treasury_bills')) {
            return;
        }

        Schema::table('treasury_bills', function (Blueprint $table) {
            $columnsToDrop = array_values(array_filter(
                ['face_value', 'discount_rate', 'purchase_price'],
                fn ($c) => Schema::hasColumn('treasury_bills', $c)
            ));

            if (!empty($columnsToDrop)) {
                $table->dropColumn($columnsToDrop);
            }

            if (Schema::hasColumn('treasury_bills', 'duration_days') && !Schema::hasColumn('treasury_bills', 'duration_months')) {
                $table->renameColumn('duration_days', 'duration_months');
            }
        });
    }
};
