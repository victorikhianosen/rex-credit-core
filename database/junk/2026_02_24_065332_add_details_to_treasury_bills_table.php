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
            $table->decimal('face_value', 15, 2)->nullable();
            $table->decimal('discount_rate', 5, 2)->nullable();
            $table->decimal('purchase_price', 15, 2)->nullable();
            $table->renameColumn('duration_months', 'duration_days');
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
            $table->dropColumn(['face_value', 'discount_rate', 'purchase_price']);
            $table->renameColumn('duration_days', 'duration_months');
        });
    }
};
