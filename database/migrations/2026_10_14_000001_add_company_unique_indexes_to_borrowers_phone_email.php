<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Supersedes 2026_08_21_000001 (whose body was commented out). Uniqueness is per tenant,
     * matching registration validation and the other borrowers unique keys, so the same
     * person can bank with two companies.
     *
     * Existing duplicates are real people records, so this never merges or deletes them: it
     * fails with the offending rows (soft-deleted ones included, since the index covers them)
     * and must be re-run once they are resolved, e.g. via the duplicate-phones admin tool.
     */
    public function up(): void
    {
        // '' collides under a unique index while NULLs never do.
        DB::table('borrowers')->whereRaw("TRIM(phone) = ''")->update(['phone' => null]);
        DB::table('borrowers')->whereRaw("TRIM(email) = ''")->update(['email' => null]);

        $problems = array_merge($this->duplicates('phone'), $this->duplicates('email'));

        if ($problems) {
            throw new \RuntimeException(
                "Cannot add unique borrower phone/email indexes, duplicates exist within a company:\n"
                . implode("\n", array_slice($problems, 0, 50))
                . (count($problems) > 50 ? "\n  ...and " . (count($problems) - 50) . ' more' : '')
                . "\nResolve them (merge or correct the duplicate records), then re-run this migration."
            );
        }

        Schema::table('borrowers', function (Blueprint $table) {
            if (! $this->indexExists('borrowers', 'borrowers_company_phone_unique')) {
                $table->unique(['company_id', 'phone'], 'borrowers_company_phone_unique');
            }
            if (! $this->indexExists('borrowers', 'borrowers_company_email_unique')) {
                $table->unique(['company_id', 'email'], 'borrowers_company_email_unique');
            }
        });
    }

    public function down(): void
    {
        Schema::table('borrowers', function (Blueprint $table) {
            if ($this->indexExists('borrowers', 'borrowers_company_phone_unique')) {
                $table->dropUnique('borrowers_company_phone_unique');
            }
            if ($this->indexExists('borrowers', 'borrowers_company_email_unique')) {
                $table->dropUnique('borrowers_company_email_unique');
            }
        });
    }

    /** @return string[] one line per duplicate group */
    private function duplicates(string $column): array
    {
        return DB::table('borrowers')
            ->select('company_id', $column, DB::raw('GROUP_CONCAT(id ORDER BY id) as ids'))
            ->whereNotNull($column)
            ->groupBy('company_id', $column)
            ->havingRaw('COUNT(*) > 1')
            ->get()
            ->map(fn ($row) => "  company {$row->company_id}: {$column} '{$row->$column}' used by borrower ids {$row->ids}")
            ->all();
    }

    private function indexExists(string $table, string $indexName): bool
    {
        return count(DB::select('SHOW INDEX FROM ' . $table . ' WHERE Key_name = ?', [$indexName])) > 0;
    }
};
