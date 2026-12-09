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
        if (!Schema::hasTable('schedules')) {
            return;
        }

        Schema::table('schedules', function (Blueprint $table) {
            if (!Schema::hasColumn('schedules', 'paid_principal')) {
                $table->integer('paid_principal')->nullable();
            }

            if (!Schema::hasColumn('schedules', 'paid_interest')) {
                $table->integer('paid_interest')->nullable()->after('paid_principal');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('schedules')) {
            return;
        }

        Schema::table('schedules', function (Blueprint $table) {
            if (Schema::hasColumn('schedules', 'paid_interest')) {
                $table->dropColumn('paid_interest');
            }

            if (Schema::hasColumn('schedules', 'paid_principal')) {
                $table->dropColumn('paid_principal');
            }
        });
    }
};
