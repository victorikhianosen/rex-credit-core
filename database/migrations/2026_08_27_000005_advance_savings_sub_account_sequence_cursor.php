<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mirrors rexmobileapp's migration of the same name exactly. See that
 * file's docblock — this is a placeholder reservation (assumes every
 * already-issued legacy number falls at or below 9973000499), not a
 * verified full-dataset audit.
 *
 * account_number_sequences is owned by rexmobileapp; skip if it isn't
 * there yet.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('account_number_sequences')) {
            return;
        }

        DB::table('account_number_sequences')
            ->where('slug', 'savings_sub_account')
            ->whereNull('company_id')
            ->update([
                'last_minted' => 9973000499,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('account_number_sequences')) {
            return;
        }

        DB::table('account_number_sequences')
            ->where('slug', 'savings_sub_account')
            ->whereNull('company_id')
            ->update([
                'last_minted' => null,
                'updated_at' => now(),
            ]);
    }
};
