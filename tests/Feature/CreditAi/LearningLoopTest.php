<?php

namespace Tests\Feature\CreditAi;

use App\Services\CreditAi\ModelTrainer;
use App\Services\CreditAi\MonitoringReport;
use App\Services\CreditAi\OutcomeLabeller;
use App\Services\CreditAi\RiskEngine;
use App\Services\CreditAi\Scorecard;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;

/**
 * The loop that makes it learn: repayments become labels, labels train a
 * model judged on later loans, the better model takes over, and the monthly
 * report shows whether it ranks risk — and whether overriding it paid off.
 */
#[Group('credit-ai')]
class LearningLoopTest extends CreditAiTestCase
{
    public function test_repayment_history_becomes_good_bad_immature_or_no_loan(): void
    {
        config(['credit_ai.label.bad_dpd' => 60, 'credit_ai.label.horizon_months' => 12]);
        $today = now()->toDateString();

        $bad = $this->application();
        $this->loan($bad, now()->subMonths(8)->toDateString(), [0, 15, 45, 75]);          // went bad inside horizon
        $good = $this->application();
        $this->loan($good, now()->subMonths(14)->toDateString(), array_fill(0, 12, 5));      // full horizon, never 60+
        $young = $this->application();
        $this->loan($young, now()->subMonths(4)->toDateString(), [0, 10]);                   // too early
        $late = $this->application();
        $this->loan($late, now()->subMonths(20)->toDateString(), array_merge(array_fill(0, 12, 0), [0, 90]));  // bad only after the horizon
        $writtenOff = $this->application();
        $this->loan($writtenOff, now()->subMonths(3)->toDateString(), [0, 20], 'Written Off');
        $declined = $this->application(['status' => 'rejected']);

        $stats = app(OutcomeLabeller::class)->run($this->tenant->companyId, $today);

        $o = DB::table('credit_outcomes')->get()->keyBy('loan_application_id');
        $this->assertSame(['mature', 1, 75], [$o[$bad]->label_status, (int) $o[$bad]->bad, (int) $o[$bad]->max_dpd]);
        $this->assertSame(['mature', 0], [$o[$good]->label_status, (int) $o[$good]->bad]);
        $this->assertSame(['immature', null], [$o[$young]->label_status, $o[$young]->bad]);
        $this->assertSame(0, (int) $o[$late]->bad, 'Arrears after the horizon do not count');
        $this->assertSame(1, (int) $o[$writtenOff]->bad, 'A write-off is bad whatever the days past due');
        $this->assertSame('no_loan', $o[$declined]->label_status);
        $this->assertTrue(json_decode($o[$bad]->ever_dpd, true)['30']);
        $this->assertSame(6, $stats['labelled']);

        // Re-running updates in place.
        app(OutcomeLabeller::class)->run($this->tenant->companyId, $today);
        $this->assertSame(6, DB::table('credit_outcomes')->count());
    }

    public function test_training_refuses_without_enough_matured_loans(): void
    {
        $result = app(ModelTrainer::class)->train($this->tenant->companyId);

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('Not enough matured loans', $result['message']);
        $this->assertSame(0, DB::table('credit_models')->count());
    }

    /** Synthetic history where repayment depends on past arrears and collateral cover. */
    private function seedHistory(int $n): void
    {
        mt_srand(11);
        $rows = [];
        for ($i = 0; $i < $n; $i++) {
            $id = DB::table('loan_applications')->insertGetId([
                'first_name' => 'H', 'last_name' => (string) $i, 'company_id' => $this->tenant->companyId, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $dpd = mt_rand(0, 120);
            $cover = mt_rand(60, 260);
            $bad = ($dpd / 120 - $cover / 520 + mt_rand(-25, 25) / 100) > 0.25;
            $asOf = now()->subDays(900 - $i)->toDateString();
            DB::table('credit_feature_sets')->insert([
                'company_id' => $this->tenant->companyId, 'loan_application_id' => $id, 'feature_version' => 'f1', 'as_of_date' => $asOf,
                'features' => json_encode(['rex_worst_dpd' => $dpd, 'collateral_coverage_pct' => $cover, 'rex_prior_loans' => mt_rand(0, 4)]),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $rows[] = [
                'company_id' => $this->tenant->companyId, 'loan_application_id' => $id, 'label_status' => 'mature', 'bad' => $bad,
                'disbursed_on' => $asOf, 'created_at' => now(), 'updated_at' => now(),
            ];
        }
        DB::table('credit_outcomes')->insert($rows);
    }

    public function test_a_trained_model_is_judged_out_of_time_and_takes_over_only_when_promoted(): void
    {
        config(['credit_ai.training.min_rows' => 200, 'credit_ai.training.min_bads' => 30]);
        $this->seedHistory(400);
        $trainer = app(ModelTrainer::class);

        $result = $trainer->train($this->tenant->companyId);

        $this->assertTrue($result['ok'], $result['message']);
        $this->assertFalse($result['promoted']);
        $this->assertSame(100, $result['metrics']['test_rows'], 'Newest 25% held out');
        $this->assertGreaterThan(0.6, $result['metrics']['oot_gini']);
        $this->assertSame('candidate', DB::table('credit_models')->where('id', $result['model_id'])->value('status'));

        // The scorecard still decides until a model is promoted.
        $engine = app(RiskEngine::class);
        $this->assertSame('scorecard', $engine->assess(['rex_worst_dpd' => 110], [], $this->tenant->companyId)['model']['kind']);

        $this->assertTrue($trainer->promoteIfBetter($result['model_id'], $this->tenant->companyId));
        $risky = $engine->assess(['rex_worst_dpd' => 115, 'collateral_coverage_pct' => 70], [], $this->tenant->companyId);
        $safe = $engine->assess(['rex_worst_dpd' => 0, 'collateral_coverage_pct' => 250], [], $this->tenant->companyId);
        $this->assertSame('logistic', $risky['model']['kind']);
        $this->assertGreaterThan($safe['pd'], $risky['pd']);
        $this->assertContains('rex_worst_dpd', $risky['reasons']);

        // A challenger that is no better does not replace the champion.
        $again = $trainer->train($this->tenant->companyId, promote: true);
        $this->assertFalse($again['promoted']);
        $this->assertSame($result['model_id'], (int) DB::table('credit_models')->where('status', 'champion')->value('id'));
    }

    public function test_recommendation_follows_knockouts_then_risk_appetite_then_conditions(): void
    {
        config(['credit_ai.risk_appetite.approve_max_pd' => 0.05, 'credit_ai.risk_appetite.conditional_max_pd' => 0.15]);
        // With no factors the scorecard PD is 1 / (1 + base_odds).
        $pd = fn (float $target) => config(['credit_ai.scorecard.factors' => [], 'credit_ai.scorecard.base_odds' => 1 / $target - 1]);
        $engine = new RiskEngine(new Scorecard());
        $knockout = [['id' => 'k', 'type' => 'knockout', 'text' => 'Bad history', 'triggered' => true, 'evaluated' => true, 'value' => 1]];
        $condition = [['id' => 'c', 'type' => 'condition', 'text' => 'FSV missing', 'triggered' => true, 'evaluated' => true, 'value' => null]];

        $pd(0.02);
        $this->assertSame(RiskEngine::APPROVE, $engine->assess([], [], null)['recommendation']);
        $this->assertSame('A', $engine->assess([], [], null)['grade']);
        $this->assertSame(RiskEngine::CONDITIONAL, $engine->assess([], $condition, null)['recommendation']);
        $this->assertSame(RiskEngine::DECLINE, $engine->assess([], $knockout, null)['recommendation'], 'A knockout declines even at low PD');

        $pd(0.10);
        $this->assertSame(RiskEngine::CONDITIONAL, $engine->assess([], [], null)['recommendation'], 'Above outright-approval PD');

        $pd(0.25);
        $result = $engine->assess([], [], null);
        $this->assertSame(RiskEngine::DECLINE, $result['recommendation'], 'Above risk appetite');
        $this->assertSame('E', $result['grade']);
    }

    public function test_monthly_report_shows_bad_rate_by_grade_and_who_was_right_on_overrides(): void
    {
        $assess = function (string $grade, float $pd, string $aiRec, string $decision, ?bool $bad) {
            $id = $this->application();
            DB::table('credit_assessments')->insert([
                'company_id' => $this->tenant->companyId, 'loan_application_id' => $id, 'version' => 1, 'kind' => 'ai',
                'raw_memo' => 'memo', 'risk' => json_encode(['grade' => $grade, 'pd' => $pd, 'recommendation' => $aiRec]),
                'cost_usd' => 0.03, 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('credit_decisions')->insert([
                'company_id' => $this->tenant->companyId, 'loan_application_id' => $id, 'decision' => $decision, 'ai_recommendation' => $aiRec,
                'agrees_with_ai' => \App\Services\CreditAi\DecisionRecorder::agrees($decision, $aiRec), 'override_reason' => $aiRec === 'Decline' && $decision === 'approve' ? 'relationship' : null,
                'decided_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            if ($bad !== null) {
                DB::table('credit_outcomes')->insert(['company_id' => $this->tenant->companyId, 'loan_application_id' => $id, 'label_status' => 'mature', 'bad' => $bad, 'created_at' => now(), 'updated_at' => now()]);
            }
        };
        $assess('A', 0.02, 'Approve', 'approve', false);
        $assess('A', 0.02, 'Approve', 'approve', false);
        $assess('C', 0.08, 'Conditional Approval', 'approve', false);
        $assess('E', 0.30, 'Decline', 'approve', true);   // overridden, went bad
        $assess('E', 0.40, 'Decline', 'approve', true);   // overridden, went bad
        $assess('E', 0.35, 'Decline', 'decline', null);

        $r = app(MonitoringReport::class)->build($this->tenant->companyId);

        $this->assertSame(0.0, $r['by_grade']['A']['bad_rate']);
        $this->assertSame(1.0, $r['by_grade']['E']['bad_rate']);
        $this->assertTrue($r['grades_rank_risk']);
        $this->assertSame(1.0, $r['auc']);
        $this->assertSame(['loans' => 2, 'matured' => 2, 'bad_rate' => 1.0], $r['approved_against_ai']);
        $this->assertSame(0.0, $r['approved_with_ai']['bad_rate']);
        $this->assertEqualsWithDelta(4 / 6, $r['agreement_rate'], 0.001);
        $this->assertSame(['relationship' => 2], $r['override_reasons']);

        $this->artisan('credit:report', ['--company' => $this->tenant->companyId])->expectsOutputToContain('Approved against AI advice: 2 loans, bad rate 100%')->assertExitCode(0);
    }

    public function test_dashboard_and_knowledge_base_pages(): void
    {
        $this->get('/admin/credit-ai')->assertOk()->assertSee('Bad rate by risk grade')->assertSee('Model routing');

        $this->post('/admin/credit-ai/knowledge', [
            'kind' => 'counterparty', 'title' => 'Dangote pays in 45 days', 'body' => 'Reliable payer.', 'counterparty' => 'Dangote', 'tags' => 'cement, fmcg',
        ])->assertRedirect('/admin/credit-ai/knowledge');
        $entry = DB::table('credit_knowledge')->where('title', 'Dangote pays in 45 days')->first();
        $this->assertSame(['cement', 'fmcg'], json_decode($entry->tags, true));
        $this->assertSame($this->tenant->companyId, (int) $entry->company_id);

        $this->post("/admin/credit-ai/knowledge/{$entry->id}/toggle")->assertRedirect();
        $this->assertSame(0, (int) DB::table('credit_knowledge')->where('id', $entry->id)->value('active'));
        $this->get('/admin/credit-ai/knowledge')->assertOk()->assertSee('Dangote pays in 45 days');

        // Another company cannot touch it.
        $other = \Tests\Support\Tenant::create();
        $this->actingAs($other->user)->post("/admin/credit-ai/knowledge/{$entry->id}/toggle")->assertNotFound();
    }
}
