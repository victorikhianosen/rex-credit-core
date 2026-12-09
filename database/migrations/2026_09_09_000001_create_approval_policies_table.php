<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Maker–Checker (dual control) — see docs/maker-checker-plan.md.
 *
 * Per-action approval policy. One "global default" row per action_key
 * (company_id = null) seeded from config('approvals.defaults'), plus optional
 * per-tenant overrides (company_id set). Ops tune these without a deploy.
 *
 * Shared banker2 DB between rexcore and rexmobileapp — hasTable() guarded so
 * whichever app migrates second does not fail.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('approval_policies')) {
            Schema::create('approval_policies', function (Blueprint $table) {
                $table->id();
                $table->string('action_key', 120);
                $table->unsignedBigInteger('company_id')->nullable(); // null = global default
                $table->string('tier', 20)->default('tier1');        // tier0..tier3
                $table->boolean('enabled')->default(false);
                $table->decimal('min_amount', 20, 4)->default(0);     // below this: single-actor allowed (0 = always require)
                $table->unsignedTinyInteger('approvals_required')->default(1);
                $table->string('approver_permission', 120)->nullable(); // e.g. gl_manual_journal_approve
                $table->unsignedSmallInteger('ttl_hours')->default(72);
                $table->timestamps();

                $table->unique(['action_key', 'company_id']);
                $table->index('enabled');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_policies');
    }
};
