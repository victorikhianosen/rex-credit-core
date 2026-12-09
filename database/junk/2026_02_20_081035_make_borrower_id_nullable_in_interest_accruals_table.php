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
        if (DB::getDriverName() !== 'mysql' || !Schema::hasTable('interest_accruals') || !Schema::hasColumn('interest_accruals', 'borrower_id')) {
            return;
        }

        Schema::table('interest_accruals', function (Blueprint $table) {
            $table->unsignedBigInteger('borrower_id')->nullable()->default(null)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql' || !Schema::hasTable('interest_accruals') || !Schema::hasColumn('interest_accruals', 'borrower_id')) {
            return;
        }

        Schema::table('interest_accruals', function (Blueprint $table) {
            $table->unsignedBigInteger('borrower_id')->nullable(false)->default(0)->change();
        });
    }
};
