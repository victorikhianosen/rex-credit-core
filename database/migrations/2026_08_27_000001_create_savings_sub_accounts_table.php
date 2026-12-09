<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ported verbatim from rexmobileapp's migration of the same name so a
 * rexcore-only deployment can stand this table up itself. Shared-DB dedupe
 * is by filename via the `migrations` table; the hasTable() guard is the
 * belt-and-braces. No real FK constraints — company_id / business_id /
 * parent_savings_id / borrower_id / terminal_id are FK-by-convention, so
 * this create has no ordering dependency on other tables.
 *
 * Downstream rexcore migrations that assume this table:
 *   2026_08_28_000001_make_savings_sub_accounts_terminal_id_nullable
 *   2026_08_28_000002_make_savings_sub_accounts_business_id_nullable
 *
 * ── original docblock ──────────────────────────────────────────────────────
 * Tier-1 "Savings Sub-Accounts" — see docs/baas/MIGRATION_PLAN.md's
 * two-tier resolution of the legacy business_applications/terminals model
 * vs. the BaaS partner/tenant model.
 *
 * Inward-only by construction: no method resolves this table as an
 * outward-transfer source, and there is no internal parent->child allocation
 * path — total_received only moves on a direct external inbound credit
 * landing on the sub-account's own NUBAN.
 *
 * total_received (not "balance"): once mirrored onto parent_savings_id it IS
 * part of the parent's real GL balance — never sum the two in any UI.
 *
 * terminal_id is unique — one sub-account per terminal.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('savings_sub_accounts')) {
            Schema::create('savings_sub_accounts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id');
                $table->unsignedBigInteger('business_id');
                $table->unsignedBigInteger('parent_savings_id');
                $table->unsignedBigInteger('borrower_id');
                $table->unsignedBigInteger('terminal_id')->unique();
                $table->string('account_number')->unique();
                $table->string('account_name');
                $table->string('label')->nullable();
                $table->string('status')->default('active');
                $table->decimal('total_received', 20, 2)->default(0);

                $table->timestamps();

                $table->index('company_id');
                $table->index('parent_savings_id');
                $table->index('business_id');
                $table->index('borrower_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('savings_sub_accounts');
    }
};
