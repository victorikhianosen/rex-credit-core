<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ensure id has AUTO_INCREMENT (may be missing on production)
        DB::statement('ALTER TABLE interest_accruals MODIFY COLUMN id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT');

        // Convert from MyISAM to InnoDB if needed
        $engine = DB::selectOne("SELECT ENGINE FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'interest_accruals'")?->ENGINE;

        if ($engine === 'MyISAM') {
            DB::statement('ALTER TABLE interest_accruals ENGINE = InnoDB');
        }
    }

    public function down(): void
    {
        //
    }
};
