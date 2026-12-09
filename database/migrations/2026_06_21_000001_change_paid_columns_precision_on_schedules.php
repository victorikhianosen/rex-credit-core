<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('schedules')
            || !Schema::hasColumn('schedules', 'paid_principal')
            || !Schema::hasColumn('schedules', 'paid_interest')) {
            return;
        }

        DB::statement('ALTER TABLE `schedules`
            CHANGE `paid_principal` `paid_principal` DECIMAL(15,2) NULL DEFAULT NULL,
            CHANGE `paid_interest`  `paid_interest`  DECIMAL(15,2) NULL DEFAULT NULL
        ');
    }

    public function down(): void
    {
        if (!Schema::hasTable('schedules')
            || !Schema::hasColumn('schedules', 'paid_principal')
            || !Schema::hasColumn('schedules', 'paid_interest')) {
            return;
        }

        DB::statement('ALTER TABLE `schedules`
            CHANGE `paid_principal` `paid_principal` INT NULL DEFAULT NULL,
            CHANGE `paid_interest`  `paid_interest`  INT NULL DEFAULT NULL
        ');
    }
};
