<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (['countries', 'states'] as $table) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($table) {
                if (!Schema::hasColumn($table, 'created_at')) {
                    $blueprint->timestamp('created_at')->nullable();
                }
                if (!Schema::hasColumn($table, 'updated_at')) {
                    $blueprint->timestamp('updated_at')->nullable();
                }
            });

            $this->ensureAutoIncrementId($table);
            $this->ensureUtf8mb4($table);
        }
    }

    /**
     * Pre-existing `countries`/`states` tables may use a charset (utf8/latin1)
     * that can't store 4-byte characters like the emoji flag, causing inserts
     * to fail with "Incorrect string value" errors.
     */
    private function ensureUtf8mb4(string $table): void
    {
        $database = Schema::getConnection()->getDatabaseName();

        $collation = DB::selectOne(
            'select TABLE_COLLATION from information_schema.TABLES where TABLE_SCHEMA = ? and TABLE_NAME = ?',
            [$database, $table]
        );

        if ($collation && str_starts_with($collation->TABLE_COLLATION, 'utf8mb4')) {
            return;
        }

        DB::statement("ALTER TABLE `{$table}` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }

    /**
     * Some environments have pre-existing `countries`/`states` tables whose
     * `id` column is a plain (non-auto-increment) primary key, causing
     * inserts to fail with "Field 'id' doesn't have a default value".
     */
    private function ensureAutoIncrementId(string $table): void
    {
        $database = Schema::getConnection()->getDatabaseName();

        $column = DB::selectOne(
            'select EXTRA, COLUMN_TYPE from information_schema.COLUMNS where TABLE_SCHEMA = ? and TABLE_NAME = ? and COLUMN_NAME = ?',
            [$database, $table, 'id']
        );

        if (!$column || str_contains(strtolower($column->EXTRA), 'auto_increment')) {
            return;
        }

        $hasPrimaryKey = DB::selectOne(
            "select 1 from information_schema.STATISTICS where TABLE_SCHEMA = ? and TABLE_NAME = ? and INDEX_NAME = 'PRIMARY'",
            [$database, $table]
        );

        $modify = "ALTER TABLE `{$table}` MODIFY `id` {$column->COLUMN_TYPE} NOT NULL AUTO_INCREMENT";

        DB::statement($hasPrimaryKey ? $modify : "{$modify}, ADD PRIMARY KEY (`id`)");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
