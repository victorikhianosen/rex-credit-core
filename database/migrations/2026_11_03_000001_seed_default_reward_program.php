<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The default reward_programs row, split out of 2026_10_17_000001_create_reward_program_tables
 * so it replays on a schema-dump-built test database: RefreshesTestDatabase only replays
 * migrations matched by the "_seed_" naming convention (see its class doc), and the original
 * migration's filename predates that convention. insertOrIgnore keeps this a no-op where the
 * row already exists (every environment that has already run the original migration).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('reward_programs')->insertOrIgnore([
            'key'                => config('rewards.program_key', 'signup_referral'),
            'enabled'            => false,
            'signup_amount'      => config('rewards.defaults.signup_amount', 250),
            'referral_amount'    => config('rewards.defaults.referral_amount', 250),
            'min_funding_amount' => config('rewards.defaults.min_funding_amount', 2000),
            // Codes from finance's GL sheet; editable in rexcore.
            'signup_expense_gl_code'   => '50050074',
            'signup_payable_gl_code'   => '20070034',
            'referral_expense_gl_code' => '50050073',
            'referral_payable_gl_code' => '20070033',
            'status'             => 'open',
            'created_at'         => now(),
            'updated_at'         => now(),
        ]);
    }

    public function down(): void
    {
        //
    }
};
