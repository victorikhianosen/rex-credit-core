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
        Schema::table('interest_accruals', function (Blueprint $table) {
            // Create unique index if not already present
            $table->unique(['link_id', 'link_type'], 'interest_accrual_unique');
        });

        Schema::table('interest_accruals_details', function (Blueprint $table) {
            // Create unique index for per-day idempotency
            $table->unique(['link_id', 'link_type', 'accrual_date'], 'interest_accrual_details_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('interest_accruals', function (Blueprint $table) {
            $table->dropUnique('interest_accrual_unique');
        });

        Schema::table('interest_accruals_details', function (Blueprint $table) {
            $table->dropUnique('interest_accrual_details_unique');
        });
    }
};
