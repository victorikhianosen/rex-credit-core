<?php

namespace Tests\Feature\CreditAi;

use App\Models\LoanApplication;
use App\Services\CreditAi\MemoPipeline;
use App\Services\CreditAi\RiskEngine;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Group;

/**
 * One assessment end to end, against a fake OpenRouter: facts are extracted,
 * figures / policy / risk are computed in code, the memo is written around
 * them, and everything is stored as a version.
 */
#[Group('credit-ai')]
class MemoPipelineTest extends CreditAiTestCase
{
    public function test_an_assessment_is_stored_as_a_version_with_risk_computed_in_code(): void
    {
        $id = $this->application();
        $this->fakeOpenRouter([$this->factsReply($this->goodFacts()), $this->memoReply('Conditional Approval', ['Credit bureau report not available'])]);

        $result = app(MemoPipeline::class)->run(LoanApplication::find($id), $this->tenant->user->id);

        $assessment = DB::table('credit_assessments')->where('id', $result['assessment_id'])->first();
        $risk = json_decode($assessment->risk, true);
        $this->assertSame(1, (int) $assessment->version);
        $this->assertSame('ai', $assessment->kind);
        $this->assertSame('openai/gpt-4o', $assessment->model_used);
        $this->assertEqualsWithDelta(0.024, (float) $assessment->cost_usd, 1e-6, 'Cost of both calls is recorded');

        // No bureau report → policy condition → Conditional Approval, decided in code.
        $this->assertSame(RiskEngine::CONDITIONAL, $risk['recommendation']);
        $this->assertContains('Credit bureau report not available', $risk['conditions']);
        $this->assertEquals(140, $risk['calc']['collateral_coverage_pct']);   // 7m FSV / 5m loan
        $this->assertEquals(5_750_000, $risk['calc']['new_liability_pi']);   // 5m × (1 + 5% × 3)
        $this->assertSame('scorecard', $risk['model']['kind']);

        $set = DB::table('credit_feature_sets')->where('id', $result['feature_set_id'])->first();
        $features = json_decode($set->features, true);
        $this->assertEquals(1.2, $features['stmt_avg_monthly_inflow_to_loan']);  // 6m / 5m
        $this->assertSame(['lafarge africa'], $features['counterparties']);
        $this->assertNotNull($set->statement);

        $data = DB::table('loan_applications')->where('id', $id)->value('data');
        $this->assertSame((int) $result['assessment_id'], json_decode($data, true)['credit_assessment_memo']['assessment_id']);
        $this->assertStringNotContainsString('```json', json_decode($data, true)['credit_assessment_memo']['raw_memo']);
        $this->assertEqualsCanonicalizing(['recommendation', 'strengths', 'key_risks', 'conditions_precedent', 'data_gaps', 'analyst_disagrees'], array_keys(json_decode($assessment->structured, true)));

        $this->assertSame(2, DB::table('credit_ai_calls')->where('loan_application_id', $id)->where('status', 'ok')->count());
    }

    public function test_requests_go_to_openrouter_with_fallbacks_no_data_retention_and_no_raw_identifiers(): void
    {
        config(['credit_ai.tasks.memo.models' => ['openai/gpt-4o', 'anthropic/claude-sonnet-4']]);
        $id = $this->application(['data' => json_encode(['industry' => 'Construction', 'director_bvn' => '22412345650', 'contact_phone' => '08031234567'])]);
        $this->fakeOpenRouter([$this->factsReply($this->goodFacts()), $this->memoReply('Conditional Approval')]);

        app(MemoPipeline::class)->run(LoanApplication::find($id));

        $sent = [];
        Http::assertSent(function (Request $request) use (&$sent) {
            $sent[] = $request;

            return str_contains($request->url(), 'openrouter.ai/api/v1/chat/completions');
        });
        [$factsCall, $memoCall] = $sent;

        $this->assertSame(['type' => 'json_object'], $factsCall['response_format']);
        $this->assertSame('deny', $memoCall['provider']['data_collection']);
        $this->assertSame(['openai/gpt-4o', 'anthropic/claude-sonnet-4'], $memoCall['models']);
        $this->assertTrue($memoCall->hasHeader('Authorization', 'Bearer test-key'));

        foreach ($sent as $request) {
            $this->assertStringNotContainsString('22412345650', $request->body());
            $this->assertStringNotContainsString('08031234567', $request->body());
        }
        $prompt = $memoCall['messages'][1]['content'];
        $this->assertStringContainsString('COMPUTED FIGURES', $prompt);
        $this->assertStringContainsString('Recommendation: **Conditional Approval**', $prompt);
    }

    public function test_a_policy_knockout_declines_whatever_the_pd(): void
    {
        $id = $this->application();
        // Expected revenue 4m cannot cover 5.75m of liability → negative buffer knockout.
        $facts = $this->goodFacts(['contract_total' => 4_000_000, 'expected_revenue' => 4_000_000]);
        $this->fakeOpenRouter([$this->factsReply($facts), $this->memoReply('Decline')]);

        $result = app(MemoPipeline::class)->run(LoanApplication::find($id));

        $this->assertSame(RiskEngine::DECLINE, $result['risk']['recommendation']);
        $this->assertContains('Expected revenue does not cover total RexCredit liability', $result['risk']['knockouts']);
    }

    public function test_comparable_cases_and_knowledge_reach_the_memo_prompt(): void
    {
        // A past, similar application that went bad.
        $pastId = $this->application(['first_name' => 'BETA', 'last_name' => 'SUPPLIES']);
        DB::table('credit_feature_sets')->insert([
            'company_id' => $this->tenant->companyId, 'loan_application_id' => $pastId, 'feature_version' => 'f1',
            'as_of_date' => now()->subMonths(14)->toDateString(),
            'features' => json_encode(['loan_type' => 'lpo financing', 'sector' => 'construction', 'loan_amount_log' => 6.7, 'tenor_months' => 3, 'counterparties' => ['lafarge africa']]),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('credit_outcomes')->insert([
            'company_id' => $this->tenant->companyId, 'loan_application_id' => $pastId, 'label_status' => 'mature', 'bad' => true,
            'max_dpd' => 95, 'months_on_book' => 12, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('credit_knowledge')->insert([
            'company_id' => $this->tenant->companyId, 'kind' => 'counterparty', 'title' => 'Lafarge pays LPOs in 60–90 days',
            'body' => 'Size tenor to at least 90 days.', 'counterparty' => 'Lafarge', 'active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $id = $this->application();
        $this->fakeOpenRouter([$this->factsReply($this->goodFacts()), $this->memoReply('Conditional Approval')]);
        $result = app(MemoPipeline::class)->run(LoanApplication::find($id));

        $this->assertSame($pastId, $result['comparables'][0]['loan_application_id']);
        $this->assertTrue($result['comparables'][0]['bad']);
        $this->assertStringContainsString('went bad (worst 95 days past due)', $result['prompt']);
        $this->assertStringContainsString('Lafarge pays LPOs in 60–90 days', $result['prompt']);
        $this->assertCount(1, $result['knowledge_ids']);
    }

    public function test_regenerating_adds_a_version_and_keeps_the_first(): void
    {
        $id = $this->application();
        $this->fakeOpenRouter([
            $this->factsReply($this->goodFacts()), $this->memoReply('Conditional Approval'),
            $this->factsReply($this->goodFacts()), $this->memoReply('Conditional Approval'),
        ]);

        $this->postJson("/borrowers/loan_application/{$id}/process-memo?type=generate")->assertOk()->assertJson(['redirect' => "/credit-assessment-memo/{$id}"]);
        $this->postJson("/borrowers/loan_application/{$id}/process-memo?type=generate")->assertOk();
        $this->assertSame(1, DB::table('credit_assessments')->where('loan_application_id', $id)->count(), 'An existing memo is not regenerated unless asked');

        $this->postJson("/borrowers/loan_application/{$id}/process-memo?type=regenerate")->assertOk();
        $this->assertSame([1, 2], DB::table('credit_assessments')->where('loan_application_id', $id)->orderBy('version')->pluck('version')->all());
    }

    public function test_a_failed_model_call_is_logged_and_reported_without_saving_a_version(): void
    {
        $id = $this->application();
        $this->fakeOpenRouter([500, 500, 500]);

        $this->postJson("/borrowers/loan_application/{$id}/process-memo?type=regenerate")->assertStatus(500);

        $this->assertSame(0, DB::table('credit_assessments')->where('loan_application_id', $id)->count());
        $this->assertSame('error', DB::table('credit_ai_calls')->where('loan_application_id', $id)->value('status'));
    }

    public function test_the_kill_switch_stops_generation(): void
    {
        config(['credit_ai.enabled' => false]);
        Http::fake();
        $id = $this->application();

        $this->postJson("/borrowers/loan_application/{$id}/process-memo?type=regenerate")->assertStatus(500);
        Http::assertNothingSent();
    }
}
