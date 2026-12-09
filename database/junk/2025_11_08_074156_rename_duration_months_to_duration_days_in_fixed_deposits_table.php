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
        if (!Schema::hasTable('fixed_deposits')) {
            return;
        }

        if (!Schema::hasColumn('fixed_deposits', 'duration_months') || Schema::hasColumn('fixed_deposits', 'duration_days')) {
            return;
        }

        Schema::table('fixed_deposits', function (Blueprint $table) {
            $table->renameColumn('duration_months', 'duration_days');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('fixed_deposits')) {
            return;
        }

        if (!Schema::hasColumn('fixed_deposits', 'duration_days') || Schema::hasColumn('fixed_deposits', 'duration_months')) {
            return;
        }

        Schema::table('fixed_deposits', function (Blueprint $table) {
            $table->renameColumn('duration_days', 'duration_months');
        });
    }
};
