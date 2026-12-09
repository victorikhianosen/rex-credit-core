<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * "Skip documents for now" on the Add Business flow needs somewhere to park a business that
 * was started but not finished, without it looking like a real (pending/submitted) application
 * — hence a 'draft' status. status is a closed MySQL enum, so widening it needs recreating the
 * column, not a simple ->nullable() change. onboarding_step records which screen the customer
 * last reached, so "Continue setup" can send them back to exactly that step.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE business_applications MODIFY status ENUM('draft','pending','submitted','approved','rejected') NOT NULL DEFAULT 'pending'");

        if (! Schema::hasColumn('business_applications', 'onboarding_step')) {
            Schema::table('business_applications', function ($table) {
                $table->string('onboarding_step', 30)->nullable()->after('status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('business_applications', 'onboarding_step')) {
            Schema::table('business_applications', function ($table) {
                $table->dropColumn('onboarding_step');
            });
        }

        DB::statement("UPDATE business_applications SET status = 'pending' WHERE status = 'draft'");
        DB::statement("ALTER TABLE business_applications MODIFY status ENUM('pending','submitted','approved','rejected') NOT NULL DEFAULT 'pending'");
    }
};
