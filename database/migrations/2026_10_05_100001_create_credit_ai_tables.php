<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Storage for the credit underwriting learning system (App\Services\CreditAi).
 * Additive only — no existing table changes.
 *
 *  credit_feature_sets  point-in-time features + extracted facts per application
 *  credit_assessments   every memo version (AI draft and officer edits), never overwritten
 *  credit_decisions     each approval step, linked to the AI recommendation it agreed or disagreed with
 *  credit_outcomes      repayment label per application (the thing the model learns)
 *  credit_models        trained / expert risk models, champion and challengers
 *  credit_knowledge     credit policy, sector and counterparty notes, default post-mortems
 *  credit_feedback      officers' section ratings and comments
 *  credit_ai_calls      every LLM call: model, tokens, cost, latency
 *  credit_eval_cases    applications with verified facts and known decisions/outcomes
 *  credit_eval_runs     scored model runs over the evaluation set (feeds model routing)
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('credit_feature_sets')) {
            Schema::create('credit_feature_sets', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable();
                $table->unsignedBigInteger('loan_application_id');
                $table->string('feature_version', 20);
                $table->date('as_of_date');
                $table->json('features');
                $table->json('facts')->nullable();
                $table->json('fact_sources')->nullable();
                $table->json('statement')->nullable();
                $table->longText('bureau')->nullable(); // masked report, for replaying evaluations
                $table->boolean('facts_verified')->default(false);
                $table->unsignedBigInteger('verified_by')->nullable();
                $table->timestamp('verified_at')->nullable();
                $table->timestamps();

                $table->index(['loan_application_id', 'id']);
                $table->index(['company_id', 'as_of_date']);
            });
        }

        if (! Schema::hasTable('credit_assessments')) {
            Schema::create('credit_assessments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable();
                $table->unsignedBigInteger('loan_application_id');
                $table->unsignedInteger('version');
                $table->string('kind', 20); // ai | officer_edit
                $table->unsignedBigInteger('parent_id')->nullable();
                $table->unsignedBigInteger('feature_set_id')->nullable();
                $table->string('prompt_version', 30)->nullable();
                $table->string('model_used', 120)->nullable();
                $table->char('input_hash', 64)->nullable();
                $table->longText('input_snapshot')->nullable();
                $table->longText('raw_memo')->nullable();
                $table->json('structured')->nullable();
                $table->json('risk')->nullable();
                $table->json('comparables')->nullable();
                $table->json('knowledge_ids')->nullable();
                $table->unsignedInteger('tokens_in')->nullable();
                $table->unsignedInteger('tokens_out')->nullable();
                $table->decimal('cost_usd', 10, 5)->nullable();
                $table->unsignedInteger('latency_ms')->nullable();
                $table->string('edited_section', 60)->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->unique(['loan_application_id', 'version']);
                $table->index('company_id');
            });
        }

        if (! Schema::hasTable('credit_decisions')) {
            Schema::create('credit_decisions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable();
                $table->unsignedBigInteger('loan_application_id');
                $table->unsignedBigInteger('approval_id')->nullable();
                $table->unsignedBigInteger('assessment_id')->nullable();
                $table->string('stage', 60)->nullable();
                $table->string('decision', 30);
                $table->decimal('amount', 15, 2)->nullable();
                $table->unsignedInteger('tenor')->nullable();
                $table->string('ai_recommendation', 30)->nullable();
                $table->string('ai_grade', 5)->nullable();
                $table->boolean('agrees_with_ai')->nullable();
                $table->string('override_reason', 40)->nullable();
                $table->text('override_note')->nullable();
                $table->unsignedBigInteger('decided_by')->nullable();
                $table->timestamp('decided_at')->nullable();
                $table->timestamps();

                $table->index(['loan_application_id', 'id']);
                $table->index(['company_id', 'decided_at']);
            });
        }

        if (! Schema::hasTable('credit_outcomes')) {
            Schema::create('credit_outcomes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable();
                $table->unsignedBigInteger('loan_application_id')->unique();
                $table->unsignedBigInteger('loan_id')->nullable();
                $table->date('disbursed_on')->nullable();
                $table->date('observed_through')->nullable();
                $table->unsignedInteger('months_on_book')->nullable();
                $table->unsignedInteger('max_dpd')->nullable();
                $table->json('ever_dpd')->nullable();
                $table->boolean('bad')->nullable();
                $table->string('label_status', 20); // mature | immature | no_loan
                $table->string('source', 20)->nullable(); // snapshots | loan_only
                $table->json('label_definition')->nullable();
                $table->timestamp('computed_at')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'label_status']);
            });
        }

        if (! Schema::hasTable('credit_models')) {
            Schema::create('credit_models', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable();
                $table->string('kind', 20); // scorecard | logistic
                $table->string('version', 40);
                $table->string('status', 20); // candidate | champion | retired
                $table->json('feature_names');
                $table->json('params');
                $table->json('metrics')->nullable();
                $table->json('training_window')->nullable();
                $table->json('label_definition')->nullable();
                $table->json('warnings')->nullable();
                $table->unsignedBigInteger('trained_by')->nullable();
                $table->timestamp('promoted_at')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'status']);
            });
        }

        if (! Schema::hasTable('credit_knowledge')) {
            Schema::create('credit_knowledge', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable();
                $table->string('kind', 30); // policy | sector | counterparty | lesson | committee
                $table->string('title', 200);
                $table->text('body');
                $table->json('tags')->nullable();
                $table->string('sector', 120)->nullable();
                $table->string('counterparty', 120)->nullable();
                $table->boolean('active')->default(true);
                $table->unsignedBigInteger('source_application_id')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'active']);
            });
        }

        if (! Schema::hasTable('credit_feedback')) {
            Schema::create('credit_feedback', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable();
                $table->unsignedBigInteger('assessment_id');
                $table->unsignedBigInteger('loan_application_id');
                $table->string('section', 60);
                $table->unsignedTinyInteger('rating');
                $table->text('comment')->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->timestamps();

                $table->index('assessment_id');
            });
        }

        if (! Schema::hasTable('credit_ai_calls')) {
            Schema::create('credit_ai_calls', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable();
                $table->string('task', 40);
                $table->json('models_requested');
                $table->string('model_used', 120)->nullable();
                $table->string('status', 20); // ok | error
                $table->unsignedInteger('tokens_in')->nullable();
                $table->unsignedInteger('tokens_out')->nullable();
                $table->decimal('cost_usd', 10, 5)->nullable();
                $table->unsignedInteger('latency_ms')->nullable();
                $table->unsignedBigInteger('loan_application_id')->nullable();
                $table->unsignedBigInteger('eval_run_id')->nullable();
                $table->text('error')->nullable();
                $table->timestamps();

                $table->index(['task', 'model_used']);
            });
        }

        if (! Schema::hasTable('credit_eval_cases')) {
            Schema::create('credit_eval_cases', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable();
                $table->unsignedBigInteger('loan_application_id')->unique();
                $table->json('expected_facts');
                $table->string('expected_decision', 30)->nullable();
                $table->boolean('active')->default(true);
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('credit_eval_runs')) {
            Schema::create('credit_eval_runs', function (Blueprint $table) {
                $table->id();
                $table->string('task', 40);
                $table->string('model', 120);
                $table->string('prompt_version', 30)->nullable();
                $table->unsignedInteger('cases');
                $table->decimal('score', 6, 2);
                $table->decimal('avg_cost_usd', 10, 5)->nullable();
                $table->json('details')->nullable();
                $table->timestamps();

                $table->index(['task', 'model', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        foreach ([
            'credit_eval_runs', 'credit_eval_cases', 'credit_ai_calls', 'credit_feedback', 'credit_knowledge',
            'credit_models', 'credit_outcomes', 'credit_decisions', 'credit_assessments', 'credit_feature_sets',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
