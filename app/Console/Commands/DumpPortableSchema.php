<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * schema:dump, then rewrites the output so it loads on MySQL 5.7 (production
 * and CI) as well as MySQL 8 (local MAMP). MySQL 8 stamps tables created with
 * its default collation as utf8mb4_0900_ai_ci, which 5.7 does not know; the
 * rest of the schema already uses utf8mb4_unicode_ci, so those are aligned.
 *
 * The test suite builds its database from this file (migrations alone cannot
 * rebuild the schema), so re-run this after adding migrations:
 *
 *   DB_DATABASE=<fully migrated db> php artisan schema:dump-portable
 */
class DumpPortableSchema extends Command
{
    protected $signature = 'schema:dump-portable';

    protected $description = 'Dump the database schema (structure only) in a form MySQL 5.7 and 8 can both load';

    private const REPLACEMENTS = [
        'utf8mb4_0900_ai_ci' => 'utf8mb4_unicode_ci',
    ];

    public function handle(): int
    {
        $status = $this->call('schema:dump');
        if ($status !== self::SUCCESS) {
            return $status;
        }

        $path = database_path('schema/mysql-schema.sql');
        $sql = (string) file_get_contents($path);
        $rewritten = strtr($sql, self::REPLACEMENTS);
        file_put_contents($path, $rewritten);

        $this->info('Rewrote MySQL 8-only collations for MySQL 5.7 compatibility: '.$path);

        return self::SUCCESS;
    }
}
