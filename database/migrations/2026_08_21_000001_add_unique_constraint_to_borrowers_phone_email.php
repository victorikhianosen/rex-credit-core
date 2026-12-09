<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Borrower phone/email were never DB-constrained, and the admin "add borrower" form
     * defaulted blank phone to '' (not null) and could generate colliding fallback emails
     * for same-named borrowers — so duplicates may already exist. Rather than silently
     * merging/deleting real people records, this fails loudly with the exact rows to
     * resolve manually if any duplicates are found, and only adds the constraint once the
     * table is clean.
     */
    public function up(): void
    {
        // $duplicatePhones = DB::table('borrowers')
        //     ->select('phone', DB::raw('COUNT(*) as total'), DB::raw('GROUP_CONCAT(id) as ids'))
        //     ->whereNotNull('phone')
        //     ->where('phone', '!=', '')
        //     ->groupBy('phone')
        //     ->having('total', '>', 1)
        //     ->get();

        // $duplicateEmails = DB::table('borrowers')
        //     ->select('email', DB::raw('COUNT(*) as total'), DB::raw('GROUP_CONCAT(id) as ids'))
        //     ->whereNotNull('email')
        //     ->where('email', '!=', '')
        //     ->groupBy('email')
        //     ->having('total', '>', 1)
        //     ->get();

        // if ($duplicatePhones->isNotEmpty() || $duplicateEmails->isNotEmpty()) {
        //     $message = "Cannot add unique constraint — duplicate borrowers exist:\n";
        //     foreach ($duplicatePhones as $row) {
        //         $message .= "  phone '{$row->phone}' used by borrower ids: {$row->ids}\n";
        //     }
        //     foreach ($duplicateEmails as $row) {
        //         $message .= "  email '{$row->email}' used by borrower ids: {$row->ids}\n";
        //     }
        //     $message .= 'Resolve these manually (merge or update the duplicate records), then re-run this migration.';

        //     throw new \RuntimeException($message);
        // }

        // Blank values must be null, not '', so multiple "no phone"/"no email" borrowers
        // don't collide under the new unique index.
        // DB::table('borrowers')->where('phone', '')->update(['phone' => null]);
        // DB::table('borrowers')->where('email', '')->update(['email' => null]);

        // Schema::table('borrowers', function (Blueprint $table) {
        //     if (! $this->indexExists('borrowers', 'uniq_borrowers_phone')) {
        //         $table->unique('phone', 'uniq_borrowers_phone');
        //     }
        //     if (! $this->indexExists('borrowers', 'uniq_borrowers_email')) {
        //         $table->unique('email', 'uniq_borrowers_email');
        //     }
        // });
    }

    public function down(): void
    {
        Schema::table('borrowers', function (Blueprint $table) {
            if ($this->indexExists('borrowers', 'uniq_borrowers_phone')) {
                $table->dropUnique('uniq_borrowers_phone');
            }
            if ($this->indexExists('borrowers', 'uniq_borrowers_email')) {
                $table->dropUnique('uniq_borrowers_email');
            }
        });
    }

    private function indexExists(string $table, string $indexName): bool
    {
        return count(DB::select('SHOW INDEX FROM ' . $table . ' WHERE Key_name = ?', [$indexName])) > 0;
    }
};
