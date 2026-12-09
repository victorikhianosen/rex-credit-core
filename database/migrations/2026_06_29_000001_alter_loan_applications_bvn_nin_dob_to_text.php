<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('loan_applications')
            || !Schema::hasColumn('loan_applications', 'bvn')
            || !Schema::hasColumn('loan_applications', 'nin')
            || !Schema::hasColumn('loan_applications', 'dob')) {
            return;
        }

        DB::statement('ALTER TABLE `loan_applications`
            CHANGE `bvn` `bvn` TEXT NULL DEFAULT NULL,
            CHANGE `nin` `nin` TEXT NULL DEFAULT NULL,
            CHANGE `dob` `dob` TEXT NULL DEFAULT NULL
        ');
    }

    public function down(): void
    {
        if (!Schema::hasTable('loan_applications')
            || !Schema::hasColumn('loan_applications', 'bvn')
            || !Schema::hasColumn('loan_applications', 'nin')
            || !Schema::hasColumn('loan_applications', 'dob')) {
            return;
        }

        DB::statement('ALTER TABLE `loan_applications`
            CHANGE `bvn` `bvn` VARCHAR(11) NULL DEFAULT NULL,
            CHANGE `nin` `nin` VARCHAR(11) NULL DEFAULT NULL,
            CHANGE `dob` `dob` DATE NULL DEFAULT NULL
        ');
    }
};
