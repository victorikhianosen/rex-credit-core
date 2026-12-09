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

        if (!Schema::hasTable('journals')) {
            return;
        }

        $indexExists = static function (string $indexName): bool {
            $result = DB::selectOne(
                "SELECT COUNT(*) AS aggregate
                 FROM information_schema.statistics
                 WHERE table_schema = DATABASE()
                   AND table_name = 'journals'
                   AND index_name = ?",
                [$indexName]
            );

            return (int) ($result->aggregate ?? 0) > 0;
        };

        Schema::table('journals', function (Blueprint $table) use ($indexExists) {
            // $table->unsignedBigInteger('borrower_id')->nullable()->after('company_id');
            if (!Schema::hasColumn('journals', 'terminal_id')) {
                $table->unsignedBigInteger('terminal_id')->nullable();
            }

            if (
                Schema::hasColumn('journals', 'company_id')
                && Schema::hasColumn('journals', 'journal_date')
                && !$indexExists('journals_company_id_journal_date_index')
            ) {
                $table->index(['company_id', 'journal_date']);
            }
            if (
                Schema::hasColumn('journals', 'borrower_id')
                && Schema::hasColumn('journals', 'journal_date')
                && !$indexExists('journals_borrower_id_journal_date_index')
            ) {
                $table->index(['borrower_id', 'journal_date']);
            }
            if (
                Schema::hasColumn('journals', 'terminal_id')
                && Schema::hasColumn('journals', 'journal_date')
                && !$indexExists('journals_terminal_id_journal_date_index')
            ) {
                $table->index(['terminal_id', 'journal_date']);
            }
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        if (!Schema::hasTable('journals')) {
            return;
        }

        $indexExists = static function (string $indexName): bool {
            $result = DB::selectOne(
                "SELECT COUNT(*) AS aggregate
                 FROM information_schema.statistics
                 WHERE table_schema = DATABASE()
                   AND table_name = 'journals'
                   AND index_name = ?",
                [$indexName]
            );

            return (int) ($result->aggregate ?? 0) > 0;
        };

        Schema::table('journals', function (Blueprint $table) use ($indexExists) {
            if ($indexExists('journals_company_id_journal_date_index')) {
                $table->dropIndex(['company_id', 'journal_date']);
            }
            if ($indexExists('journals_borrower_id_journal_date_index')) {
                $table->dropIndex(['borrower_id', 'journal_date']);
            }
            if ($indexExists('journals_terminal_id_journal_date_index')) {
                $table->dropIndex(['terminal_id', 'journal_date']);
            }

            $dropColumns = [];
            if (Schema::hasColumn('journals', 'borrower_id')) {
                $dropColumns[] = 'borrower_id';
            }
            if (Schema::hasColumn('journals', 'terminal_id')) {
                $dropColumns[] = 'terminal_id';
            }
            if (!empty($dropColumns)) {
                $table->dropColumn($dropColumns);
            }
        });
    }
};
