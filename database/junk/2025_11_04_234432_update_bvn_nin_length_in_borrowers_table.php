<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        if (
            !Schema::hasTable('borrowers') ||
            !Schema::hasColumn('borrowers', 'bvn') ||
            !Schema::hasColumn('borrowers', 'nin')
        ) {
            return;
        }

        DB::statement("
            ALTER TABLE `borrowers` 
            CHANGE `bvn` `bvn` VARCHAR(15) 
                CHARACTER SET utf8mb4 
                COLLATE utf8mb4_unicode_ci 
                NULL DEFAULT NULL,
            CHANGE `nin` `nin` VARCHAR(15) 
                CHARACTER SET utf8mb4 
                COLLATE utf8mb4_unicode_ci 
                NULL DEFAULT NULL;
        ");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        if (
            !Schema::hasTable('borrowers') ||
            !Schema::hasColumn('borrowers', 'bvn') ||
            !Schema::hasColumn('borrowers', 'nin')
        ) {
            return;
        }

        DB::statement("
            ALTER TABLE `borrowers` 
            CHANGE `bvn` `bvn` VARCHAR(11) 
                CHARACTER SET utf8mb4 
                COLLATE utf8mb4_unicode_ci 
                NULL DEFAULT NULL,
            CHANGE `nin` `nin` VARCHAR(11) 
                CHARACTER SET utf8mb4 
                COLLATE utf8mb4_unicode_ci 
                NULL DEFAULT NULL;
        ");
    }
};
