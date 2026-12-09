<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Storage for the GL integrity checks (App\Services\GlIntegrity):
 *  - gl_integrity_runs:     one row per company per run (EOD stage or on demand)
 *  - gl_integrity_findings: the offending rows a run found
 *  - gl_integrity_baseline: findings that were reviewed and accepted, so a run
 *                           only reports breaks that are new since then
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('gl_integrity_runs')) {
            Schema::create('gl_integrity_runs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id');
                $table->date('business_date');
                $table->string('trigger', 20);
                $table->string('mode', 10);
                $table->string('status', 20);
                $table->json('checks')->nullable();
                $table->unsignedInteger('findings_count')->default(0);
                $table->unsignedInteger('new_findings_count')->default(0);
                $table->text('error')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('finished_at')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'business_date']);
            });
        }

        if (! Schema::hasTable('gl_integrity_findings')) {
            Schema::create('gl_integrity_findings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('run_id');
                $table->unsignedBigInteger('company_id');
                $table->string('check_code', 50);
                $table->string('subject_type', 40);
                $table->unsignedBigInteger('subject_id')->nullable();
                $table->string('subject_ref', 191)->nullable();
                $table->unsignedBigInteger('coa_id')->nullable();
                $table->decimal('expected', 20, 2)->nullable();
                $table->decimal('actual', 20, 2)->nullable();
                $table->decimal('difference', 20, 2);
                $table->json('details')->nullable();
                $table->char('fingerprint', 40);
                $table->boolean('is_new')->default(true);
                $table->timestamp('created_at')->nullable();

                $table->index('run_id');
                $table->index(['company_id', 'fingerprint']);
            });
        }

        if (! Schema::hasTable('gl_integrity_baseline')) {
            Schema::create('gl_integrity_baseline', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id');
                $table->char('fingerprint', 40);
                $table->string('check_code', 50);
                $table->string('accepted_by', 191)->nullable();
                $table->string('reason', 500)->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'fingerprint']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('gl_integrity_baseline');
        Schema::dropIfExists('gl_integrity_findings');
        Schema::dropIfExists('gl_integrity_runs');
    }
};
