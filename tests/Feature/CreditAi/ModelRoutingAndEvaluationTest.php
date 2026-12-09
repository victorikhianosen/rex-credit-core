<?php

namespace Tests\Feature\CreditAi;

use App\Jobs\GenerateCreditAssessmentJob;
use App\Models\LoanApplication;
use App\Services\CreditAi\EvaluationService;
use App\Services\CreditAi\MemoPipeline;
use App\Services\CreditAi\ModelRouter;
use App\Services\CreditAi\OpenRouterClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Group;

/**
 * Picking the model by cost and outcome: models are scored on the verified
 * evaluation set, routing follows the best score for the money, and the
 * OpenRouter client retries, falls back and logs what everything cost.
 */
#[Group('credit-ai')]
class ModelRoutingAndEvaluationTest extends CreditAiTestCase
{
    private function evalRun(string $model, float $score, ?float $cost, int $cases = 10, string $task = 'memo'): void
    {
        DB::table('credit_eval_runs')->insert(['task' => $task, 'model' => $model, 'cases' => $cases, 'score' => $score, 'avg_cost_usd' => $cost, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_routing_prefers_the_best_outcome_for_the_cost(): void
    {
        config(['credit_ai.tasks.memo.models' => ['openai/gpt-4o'], 'credit_ai.routing.cost_penalty_per_usd' => 100, 'credit_ai.routing.min_score' => 70]);
        $this->evalRun('premium/model', 92, 0.20);   // 92 − 20 = 72
        $this->evalRun('value/model', 88, 0.02);     // 88 − 2  = 86
        $this->evalRun('cheap/bad', 60, 0.001);      // under min score
        $this->evalRun('thin/evidence', 99, 0.001, cases: 2);

        $router = app(ModelRouter::class);
        $this->assertSame(['value/model', 'premium/model', 'openai/gpt-4o'], $router->modelsFor('memo'));

        config(['credit_ai.routing.strategy' => 'fixed']);
        $this->assertSame(['openai/gpt-4o'], $router->modelsFor('memo'));
    }

    public function test_the_client_retries_server_errors_and_logs_cost_and_model(): void
    {
        $this->fakeOpenRouter([503, $this->reply('{"ok": true}', 'anthropic/claude-sonnet-4', 0.0123)]);

        $result = app(OpenRouterClient::class)->complete('memo', [['role' => 'user', 'content' => 'hi']], ['loan_application_id' => 42], ['openai/gpt-4o']);

        $this->assertSame('anthropic/claude-sonnet-4', $result->model, 'The model that actually answered is recorded');
        $this->assertSame(['ok' => true], $result->json());
        $call = DB::table('credit_ai_calls')->find($result->callId);
        $this->assertSame('ok', $call->status);
        $this->assertEqualsWithDelta(0.0123, (float) $call->cost_usd, 1e-6);
        $this->assertSame(42, (int) $call->loan_application_id);
        Http::assertSentCount(2);
    }

    public function test_client_errors_are_not_retried(): void
    {
        $this->fakeOpenRouter([401]);

        try {
            app(OpenRouterClient::class)->complete('memo', [['role' => 'user', 'content' => 'hi']]);
            $this->fail('Expected the call to fail');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('HTTP 401', $e->getMessage());
        }
        Http::assertSentCount(1);
        $this->assertSame('error', DB::table('credit_ai_calls')->value('status'));
    }

    public function test_evaluating_models_scores_extraction_against_verified_facts_and_reroutes(): void
    {
        config(['credit_ai.routing.min_eval_cases' => 1, 'credit_ai.tasks.fact_extraction.models' => ['configured/model']]);
        $facts = $this->goodFacts();
        foreach ([1, 2] as $_) {
            $id = $this->application();
            DB::table('credit_eval_cases')->insert(['company_id' => $this->tenant->companyId, 'loan_application_id' => $id, 'expected_facts' => json_encode($facts), 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
        }

        $wrong = $this->goodFacts(['contract_total' => 1, 'collateral_fsv' => 1, 'rc_number' => 'RC999', 'monthly_rate_pct' => 9]);
        $this->fakeOpenRouter([$this->factsReply($facts), $this->factsReply($facts), $this->factsReply($wrong), $this->factsReply($wrong)]);

        $evaluation = app(EvaluationService::class);
        $good = $evaluation->evaluate('fact_extraction', 'accurate/model');
        $poor = $evaluation->evaluate('fact_extraction', 'sloppy/model');

        $this->assertSame(100.0, $good['score']);
        $this->assertLessThan(80, $poor['score']);
        $this->assertSame(2, $good['cases']);
        $this->assertEqualsWithDelta(0.004, $good['avg_cost_usd'], 1e-6);
        Http::assertSent(fn (Request $r) => $r['model'] === 'sloppy/model' && ! isset($r['models']));

        $this->assertSame(['accurate/model', 'sloppy/model', 'configured/model'], app(ModelRouter::class)->modelsFor('fact_extraction'));

        config(['credit_ai.routing.min_score' => 90]);
        $this->assertSame(['accurate/model', 'configured/model'], app(ModelRouter::class)->modelsFor('fact_extraction'), 'Below the minimum score a model is never routed to');
        $this->assertSame(0, DB::table('credit_assessments')->count(), 'Evaluation never writes assessments');
    }

    public function test_memo_evaluation_rewards_following_the_system_recommendation_and_conditions(): void
    {
        $evaluation = app(EvaluationService::class);
        $risk = ['recommendation' => 'Conditional Approval', 'conditions' => ['FSV of collateral not provided']];

        $faithful = $evaluation->memoScore([
            'raw_memo' => "Loan of ₦5,000,000.\n**Conditional Approval**", 'risk' => $risk, 'calc' => ['loan_amount' => 5_000_000],
            'structured' => ['recommendation' => 'Conditional Approval', 'conditions_precedent' => ['Provide FSV of collateral']],
        ]);
        $unfaithful = $evaluation->memoScore([
            'raw_memo' => 'We recommend **Approve**.', 'risk' => $risk, 'calc' => ['loan_amount' => 5_000_000],
            'structured' => ['recommendation' => 'Approve', 'conditions_precedent' => []],
        ]);

        $this->assertSame(100.0, $faithful);
        $this->assertLessThan(30, $unfaithful);
    }

    public function test_history_is_backfilled_without_any_ai_call(): void
    {
        Http::fake();
        $withLoan = $this->application();
        $this->loan($withLoan, now()->subMonths(6)->toDateString(), [0]);
        $this->application(['status' => 'rejected']);

        $this->artisan('credit:backfill-features', ['--company' => $this->tenant->companyId])->expectsOutputToContain('Built 1 feature set')->assertExitCode(0);
        $this->artisan('credit:backfill-features', ['--company' => $this->tenant->companyId])->expectsOutputToContain('Built 0 feature set')->assertExitCode(0);

        Http::assertNothingSent();
        $features = json_decode(DB::table('credit_feature_sets')->where('loan_application_id', $withLoan)->value('features'), true);
        $this->assertTrue($features['stmt_available']);
        $this->assertSame('f1', DB::table('credit_feature_sets')->value('feature_version'));
    }

    public function test_officer_approved_memos_export_as_fine_tuning_data(): void
    {
        $id = $this->application();
        $this->fakeOpenRouter([$this->factsReply($this->goodFacts()), $this->memoReply('Conditional Approval')]);
        app(MemoPipeline::class)->run(LoanApplication::find($id));
        $this->postJson("/credit-assessment-memo/{$id}/update-section", ['section' => 'description_of_obligor', 'content' => 'Officer wording.'])->assertOk();

        $path = tempnam(sys_get_temp_dir(), 'ft').'.jsonl';
        $this->artisan('credit:export-finetune', ['path' => $path])->expectsOutputToContain('Wrote 1 example')->assertExitCode(0);

        $line = json_decode(trim(file_get_contents($path)), true);
        @unlink($path);
        $this->assertSame(['system', 'user', 'assistant'], array_column($line['messages'], 'role'));
        $this->assertStringContainsString('COMPUTED FIGURES', $line['messages'][1]['content']);
        $this->assertStringContainsString('Officer wording.', $line['messages'][2]['content']);
    }

    public function test_the_background_job_generates_an_assessment(): void
    {
        $id = $this->application();
        $this->fakeOpenRouter([$this->factsReply($this->goodFacts()), $this->memoReply('Conditional Approval')]);

        app()->call([new GenerateCreditAssessmentJob($id), 'handle']);

        $this->assertSame(1, DB::table('credit_assessments')->where('loan_application_id', $id)->count());
    }
}
