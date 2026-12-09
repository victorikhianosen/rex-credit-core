<?php

namespace Tests\Concerns;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;

/**
 * RefreshDatabase for this app: builds the test database once per run from
 * database/schema/mysql-schema.sql (+ any newer migrations), then wraps every
 * test in a transaction that is rolled back afterwards.
 *
 * One addition: the schema still carries a few MyISAM tables (interest
 * accruals, jobs, notifications, …). MyISAM ignores transactions, so a test
 * that writes to them would leak rows into every later test. They are switched
 * to InnoDB here, once, right after the schema loads — it cannot happen in
 * afterRefreshingDatabase(), which runs inside the per-test transaction, and an
 * ALTER TABLE would silently commit it.
 *
 * The schema dump only carries structure, and lists every migration as already
 * run — so rows that data-only migrations insert (permission catalog seeds,
 * the savings_sub_account number sequence) would never exist in the test
 * database. Those migrations are idempotent by convention, so they are
 * replayed once, in filename order, right after the schema loads.
 */
trait RefreshesTestDatabase
{
    use RefreshDatabase;

    protected function refreshTestDatabase()
    {
        if (! RefreshDatabaseState::$migrated) {
            $this->artisan('migrate:fresh', $this->migrateFreshUsing());

            $this->app[Kernel::class]->setArtisan(null);

            static::convertMyIsamTablesToInnoDb();
            static::replayDataMigrations();
            static::loadReferenceData();

            RefreshDatabaseState::$migrated = true;
        }

        $this->beginDatabaseTransaction();
    }

    /** Data-only migrations, matched against the file name (without .php). */
    private static array $dataMigrationPatterns = [
        '/_seed_/',
        '/_swap_savings_sub_account_and_baas_merchant_ranges$/',
        '/_advance_savings_sub_account_sequence_cursor$/',
    ];

    protected static function replayDataMigrations(): void
    {
        $files = glob(database_path('migrations/*.php'));
        sort($files);

        foreach ($files as $file) {
            $name = basename($file, '.php');
            foreach (self::$dataMigrationPatterns as $pattern) {
                if (preg_match($pattern, $name)) {
                    (require $file)->up();
                    break;
                }
            }
        }
    }

    /** Static lookup rows (account types, …) that prod has but no migration inserts. */
    protected static function loadReferenceData(): void
    {
        DB::unprepared((string) file_get_contents(base_path('tests/Fixtures/reference-data.sql')));
    }

    protected static function convertMyIsamTablesToInnoDb(): void
    {
        $tables = DB::select(
            "SELECT table_name AS name FROM information_schema.tables
             WHERE table_schema = DATABASE() AND engine = 'MyISAM'"
        );

        foreach ($tables as $table) {
            DB::statement("ALTER TABLE `{$table->name}` ENGINE=InnoDB");
        }
    }
}
