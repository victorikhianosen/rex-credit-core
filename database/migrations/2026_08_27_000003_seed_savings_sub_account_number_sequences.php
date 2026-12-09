<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mirrors rexmobileapp's data migration of the same name exactly — same
 * range (9620000001-9629999999), so a number minted from either app's
 * connection (against a genuinely shared DB) can never collide.
 *
 * The `account_number_sequences` table itself is owned by rexmobileapp. On a
 * DB where rexmobileapp hasn't migrated yet, skip quietly — rexmobileapp's
 * own copy of this migration will seed it.
 */
return new class extends Migration
{
    private array $sequences = [
        ['slug' => 'savings_sub_account', 'label' => 'Savings Sub-Account', 'range_start' => 9620000001, 'range_end' => 9629999999],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('account_number_sequences')) {
            return;
        }

        foreach ($this->sequences as $sequence) {
            $exists = DB::table('account_number_sequences')
                ->where('slug', $sequence['slug'])
                ->whereNull('company_id')
                ->exists();

            if ($exists) {
                continue;
            }

            DB::table('account_number_sequences')->insert([
                'slug' => $sequence['slug'],
                'label' => $sequence['label'],
                'range_start' => $sequence['range_start'],
                'range_end' => $sequence['range_end'],
                'last_minted' => null,
                'pad_to' => 10,
                'is_phone_based' => false,
                'is_active' => true,
                'company_id' => null,
                'description' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('account_number_sequences')) {
            return;
        }

        DB::table('account_number_sequences')
            ->whereIn('slug', array_column($this->sequences, 'slug'))
            ->whereNull('company_id')
            ->delete();
    }
};
