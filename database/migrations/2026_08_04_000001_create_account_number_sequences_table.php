<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ported verbatim from rexmobileapp's migration of the same name so a
 * rexcore-only deployment can stand this table up itself. On a genuinely
 * shared DB, whichever app migrates second finds this filename already in
 * `migrations` and skips it; the hasTable() guard covers the edge case where
 * the table exists but the migration row doesn't.
 *
 * Downstream rexcore migrations that assume this table:
 *   2026_08_20_000002_fix_account_number_sequences_column_widths
 *   2026_08_27_000003_seed_savings_sub_account_number_sequences
 *   2026_08_27_000004_swap_savings_sub_account_and_baas_merchant_ranges
 *   2026_08_27_000005_advance_savings_sub_account_sequence_cursor
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('account_number_sequences')) {
            return;
        }

        Schema::create('account_number_sequences', function (Blueprint $table) {
            $table->id();

            // Machine-readable identifier used by callers: 'individual', 'corporate', 'business', 'virtual', 'pwt', 'phone'
            $table->string('slug', 64);

            // Human-readable name for admin UIs
            $table->string('label', 191);

            // Full 10-digit range boundaries (ignored when is_phone_based = true)
            $table->unsignedBigInteger('range_start')->default(0);
            $table->unsignedBigInteger('range_end')->default(0);

            // Last issued number; NULL means nothing minted yet — next mint starts at range_start
            $table->unsignedBigInteger('last_minted')->nullable();

            // Total digit width for zero-padding output (e.g. 10 → "1100000001")
            $table->unsignedTinyInteger('pad_to')->default(10);

            // When true this is a phone-number sequence; range columns are ignored
            $table->boolean('is_phone_based')->default(false);

            $table->boolean('is_active')->default(true);

            // NULL = global (shared across all tenants); set = per-company override
            $table->unsignedBigInteger('company_id')->nullable();

            $table->text('description')->nullable();

            $table->timestamps();

            // Each slug is unique globally; a company override is a second row with same slug + company_id
            $table->unique(['slug', 'company_id'], 'uq_account_number_sequences_slug_company');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_number_sequences');
    }
};
