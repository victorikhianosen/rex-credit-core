<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mirrors rexmobileapp's migration of the same name exactly (same shared
 * DB in a real deployment). See that file's docblock for the full
 * rationale: 9973000001-9973999999 is where legacy terminal/merchant
 * account numbers already live, so it's reassigned from baas_merchant to
 * savings_sub_account; baas_merchant takes savings_sub_account's old,
 * genuinely-unused 9620000001-9629999999 block instead.
 *
 * account_number_sequences is owned by rexmobileapp; if it isn't there yet
 * (rexcore migrating first on a fresh DB), skip — rexmobileapp's copy runs
 * the same update.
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
                'range_start' => 9973000001,
                'range_end' => 9973999999,
                'updated_at' => now(),
            ]);

        DB::table('account_number_sequences')
            ->where('slug', 'baas_merchant')
            ->whereNull('company_id')
            ->update([
                'range_start' => 9620000001,
                'range_end' => 9629999999,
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
                'range_start' => 9620000001,
                'range_end' => 9629999999,
                'updated_at' => now(),
            ]);

        DB::table('account_number_sequences')
            ->where('slug', 'baas_merchant')
            ->whereNull('company_id')
            ->update([
                'range_start' => 9973000001,
                'range_end' => 9973999999,
                'updated_at' => now(),
            ]);
    }
};
