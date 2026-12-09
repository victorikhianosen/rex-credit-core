<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $table = 'borrowers';

        $indexes = [
            'borrowers_company_bvn_unique',
            'borrowers_company_nin_unique',
            'borrowers_bvn_unique',
            'borrowers_nin_unique',
        ];

        foreach ($indexes as $index) {
            // Works for MySQL/MariaDB
            $exists = DB::select(
                "SHOW INDEX FROM `{$table}` WHERE Key_name = ?",
                [$index]
            );

            if (!empty($exists)) {
                DB::statement("ALTER TABLE `{$table}` DROP INDEX `{$index}`");
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        if (!Schema::hasTable('borrowers')) {
            return;
        }

        Schema::table('borrowers', function (Blueprint $table) {
            $hasCompanyId = Schema::hasColumn('borrowers', 'company_id');
            $hasBvn = Schema::hasColumn('borrowers', 'bvn');
            $hasNin = Schema::hasColumn('borrowers', 'nin');

            if ($hasCompanyId && $hasBvn && !$this->indexExists('borrowers', 'borrowers_company_bvn_unique')) {
                $table->unique(['company_id', 'bvn'], 'borrowers_company_bvn_unique');
            }

            if ($hasCompanyId && $hasNin && !$this->indexExists('borrowers', 'borrowers_company_nin_unique')) {
                $table->unique(['company_id', 'nin'], 'borrowers_company_nin_unique');
            }
        });
    }

    private function indexExists(string $table, string $index): bool
    {
        if (DB::getDriverName() !== 'mysql') {
            return false;
        }

        $rows = DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$index]);

        return !empty($rows);
    }
};
