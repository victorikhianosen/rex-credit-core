<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Signup + referral reward program.
 *
 * reward_programs — one global row (no company scope). Operations edit the settings
 * columns from rexcore; this app owns the budget counters. Settings and counters
 * share a row so a payout can lock it and reserve budget atomically.
 *
 * reward_payouts — one row per reward. unique(type, qualifying_borrower_id) is the
 * hard guarantee of at most one signup and one referral reward per new user.
 *
 * reward_provisions — the accrual behind each reward (finance, 2026-10-17): at signup
 * Dr <type> Expense / Cr <type> Payable; on payment Dr Payable / Cr customer; if the
 * bonus period ends (or the program closes) unpaid, Dr Payable / Cr Expense. open_key
 * is "type:qualifying_borrower_id" while the provision is outstanding and NULL once
 * paid or reversed, so a user has at most one outstanding provision per reward type.
 *
 * borrowers.referred_by_borrower_id — the referral relationship, written once at
 * registration. Backfilled from the earliest legacy referral_commissions row so a
 * user who ended up with two referrers keeps only the first.
 *
 * Shared with rexcore under the same file name (same database, same migrations
 * table — whichever app migrates first runs it), hence the existence guards.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('reward_programs')) {
            Schema::create('reward_programs', function (Blueprint $table) {
                $table->id();
                $table->string('key', 64)->unique();
                $table->boolean('enabled')->default(false);
                // Only borrowers registered at/after this qualify.
                $table->timestamp('starts_at')->nullable();
                // Start of the current open window: funding that crossed the threshold
                // before it (i.e. while the program was closed) does not qualify.
                $table->timestamp('opened_at')->nullable();
                $table->decimal('signup_amount', 14, 2)->default(250);
                $table->decimal('referral_amount', 14, 2)->default(250);
                $table->decimal('min_funding_amount', 14, 2)->default(2000);
                $table->decimal('budget_total', 16, 2)->default(0);
                // committed = reserved for pending/held/failed rewards + already paid.
                $table->decimal('budget_committed', 16, 2)->default(0);
                $table->decimal('budget_paid', 16, 2)->default(0);
                // GL *codes* (finance's chart). The program is global but chart_of_accounts
                // rows are per company, so each posting resolves the code against the
                // recipient's own company. "signup" = App Download / Onboarding Incentive.
                $table->string('signup_expense_gl_code', 32)->nullable();
                $table->string('signup_payable_gl_code', 32)->nullable();
                $table->string('referral_expense_gl_code', 32)->nullable();
                $table->string('referral_payable_gl_code', 32)->nullable();
                // End of the bonus period: funding after it doesn't qualify, and every
                // provision still outstanding is reversed so the Payable GLs end at zero.
                $table->timestamp('ends_at')->nullable();
                $table->string('status', 16)->default('open'); // open | closed
                $table->timestamp('closed_at')->nullable();
                $table->json('alerts_sent')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('reward_payouts')) {
            Schema::create('reward_payouts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('reward_program_id');
                $table->unsignedBigInteger('company_id')->nullable();
                $table->string('type', 16); // signup | referral
                $table->unsignedBigInteger('recipient_borrower_id');
                $table->unsignedBigInteger('qualifying_borrower_id');
                $table->unsignedBigInteger('referrer_borrower_id')->nullable();
                $table->string('referral_code_used', 50)->nullable();
                $table->decimal('amount', 14, 2);
                $table->decimal('qualifying_amount', 14, 2)->nullable();
                $table->string('qualifying_txn_ref', 191)->nullable();
                $table->timestamp('qualified_at')->nullable();
                $table->string('ledger_reference', 64)->unique();
                $table->unsignedBigInteger('savings_id')->nullable();
                $table->unsignedBigInteger('reward_provision_id')->nullable();
                // pending | successful | failed | rejected
                $table->string('status', 16)->default('pending');
                $table->boolean('held_for_review')->default(false);
                $table->json('review_flags')->nullable();
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->string('review_note', 500)->nullable();
                // Set when a rejected reward's reservation is returned to the budget.
                $table->timestamp('budget_released_at')->nullable();
                $table->unsignedInteger('attempts')->default(0);
                $table->text('last_error')->nullable();
                $table->timestamp('last_attempt_at')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamp('notified_at')->nullable();
                $table->string('notification_id', 64)->nullable();
                $table->text('notification_error')->nullable();
                $table->timestamps();

                $table->unique(['type', 'qualifying_borrower_id']);
                $table->index('recipient_borrower_id');
                $table->index(['status', 'held_for_review']);
            });
        }

        if (! Schema::hasTable('reward_provisions')) {
            Schema::create('reward_provisions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('reward_program_id');
                $table->unsignedBigInteger('company_id');
                $table->unsignedBigInteger('branch_id')->nullable();
                $table->string('type', 16); // signup | referral
                $table->unsignedBigInteger('qualifying_borrower_id');
                $table->unsignedBigInteger('recipient_borrower_id');
                $table->decimal('amount', 14, 2);
                $table->unsignedBigInteger('expense_coa_id');
                $table->unsignedBigInteger('payable_coa_id');
                // provisioned | paid | reversed
                $table->string('status', 16)->default('provisioned');
                $table->string('open_key', 64)->nullable()->unique();
                $table->string('provision_ref', 64)->unique();
                $table->string('reversal_ref', 64)->nullable()->unique();
                $table->unsignedBigInteger('reward_payout_id')->nullable();
                $table->string('reversal_reason', 191)->nullable();
                $table->timestamp('provisioned_at')->nullable();
                $table->timestamp('settled_at')->nullable();
                $table->timestamps();

                $table->index(['status', 'reward_program_id']);
                $table->index(['type', 'qualifying_borrower_id']);
            });
        }

        if (! Schema::hasColumn('borrowers', 'referred_by_borrower_id')) {
            Schema::table('borrowers', function (Blueprint $table) {
                $table->unsignedBigInteger('referred_by_borrower_id')->nullable()->index();
                $table->string('referred_by_code', 50)->nullable();
                $table->timestamp('referred_at')->nullable();
            });
        }

        DB::statement(<<<'SQL'
            UPDATE borrowers b
            JOIN (
                SELECT rc.referred_id, rc.referrer_id, rc.referral_code_used, rc.created_at
                FROM referral_commissions rc
                JOIN (
                    SELECT referred_id, MIN(id) AS first_id
                    FROM referral_commissions
                    GROUP BY referred_id
                ) firsts ON firsts.first_id = rc.id
            ) r ON r.referred_id = b.id
            SET b.referred_by_borrower_id = r.referrer_id,
                b.referred_by_code        = r.referral_code_used,
                b.referred_at             = r.created_at
            WHERE b.referred_by_borrower_id IS NULL
              AND r.referrer_id <> b.id
        SQL);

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
        Schema::table('borrowers', function (Blueprint $table) {
            $table->dropIndex(['referred_by_borrower_id']);
            $table->dropColumn(['referred_by_borrower_id', 'referred_by_code', 'referred_at']);
        });

        Schema::dropIfExists('reward_provisions');
        Schema::dropIfExists('reward_payouts');
        Schema::dropIfExists('reward_programs');
    }
};
