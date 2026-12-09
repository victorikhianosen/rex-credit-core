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
        if (!Schema::hasTable('schedules') || Schema::hasColumn('schedules', 'paid_principal')) {
            return;
        }

        Schema::table('schedules', function (Blueprint $table) {
            $table->decimal('paid_principal', 15, 2)->default(0)->after('repayment_date');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('schedules') || !Schema::hasColumn('schedules', 'paid_principal')) {
            return;
        }

        Schema::table('schedules', function (Blueprint $table) {
            $table->dropColumn('paid_principal');
        });
    }
};
