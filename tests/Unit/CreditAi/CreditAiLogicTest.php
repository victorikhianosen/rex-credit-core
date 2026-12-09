<?php

namespace Tests\Unit\CreditAi;

use App\Services\CreditAi\CreditCalculator;
use App\Services\CreditAi\FactExtractor;
use App\Services\CreditAi\LlmResult;
use App\Services\CreditAi\LogisticModel;
use App\Services\CreditAi\Metrics;
use App\Services\CreditAi\PiiMasker;
use App\Services\CreditAi\PolicyEngine;
use App\Services\CreditAi\Scorecard;
use Tests\TestCase;

/**
 * The deterministic core of the credit AI: the numbers the memo is no longer
 * allowed to invent, the rules that decide the recommendation, and the model
 * maths that lets it learn.
 */
class CreditAiLogicTest extends TestCase
{
    public function test_auc_gini_and_ks_measure_separation(): void
    {
        $this->assertSame(1.0, Metrics::auc([0.1, 0.2, 0.8, 0.9], [0, 0, 1, 1]));
        $this->assertSame(0.0, Metrics::auc([0.9, 0.8, 0.2, 0.1], [0, 0, 1, 1]));
        $this->assertSame(0.5, Metrics::auc([0.5, 0.5, 0.5, 0.5], [0, 1, 0, 1]));
        $this->assertNull(Metrics::auc([0.1, 0.2], [0, 0]));
        $this->assertSame(1.0, Metrics::gini(1.0));
        $this->assertSame(1.0, Metrics::ks([0.1, 0.2, 0.8, 0.9], [0, 0, 1, 1]));
    }

    public function test_psi_is_near_zero_for_the_same_population_and_large_for_a_shifted_one(): void
    {
        $base = array_map(fn ($i) => $i / 100, range(1, 100));
        $this->assertLessThan(0.01, Metrics::psi($base, $base));
        $this->assertGreaterThan(0.25, Metrics::psi($base, array_map(fn ($v) => $v + 0.5, $base)));
    }

    public function test_logistic_model_learns_the_risk_direction_from_data(): void
    {
        mt_srand(7);
        $rows = $labels = [];
        for ($i = 0; $i < 400; $i++) {
            $dpd = mt_rand(0, 120);
            $coverage = mt_rand(50, 250);
            $rows[] = ['rex_worst_dpd' => $dpd, 'collateral_coverage_pct' => $coverage, 'noise' => mt_rand(0, 100)];
            $labels[] = ($dpd / 120 - $coverage / 500 + mt_rand(-20, 20) / 100) > 0.3 ? 1 : 0;
        }

        $model = LogisticModel::train(['rex_worst_dpd', 'collateral_coverage_pct', 'noise'], $rows, $labels);
        $pds = array_map(fn ($r) => $model->predict($r), $rows);

        $this->assertGreaterThan(0.85, Metrics::auc($pds, $labels));
        $this->assertGreaterThan(0, $model->coefficients['rex_worst_dpd'], 'More days past due must mean more risk');
        $this->assertLessThan(0, $model->coefficients['collateral_coverage_pct'], 'More collateral must mean less risk');
        $this->assertSame('rex_worst_dpd', array_key_first($model->contributions(['rex_worst_dpd' => 120, 'collateral_coverage_pct' => 150, 'noise' => 50])));

        $restored = LogisticModel::fromArray($model->features, json_decode(json_encode($model->toArray()), true));
        $this->assertEqualsWithDelta($model->predict($rows[0]), $restored->predict($rows[0]), 1e-9);
    }

    public function test_scorecard_turns_points_into_a_pd_that_falls_as_quality_rises(): void
    {
        $card = new Scorecard();
        $weak = $card->score(['rex_worst_dpd' => 120, 'bureau_delinquent_facilities' => 3, 'collateral_coverage_pct' => 80, 'income_buffer_pct' => -5]);
        $strong = $card->score(['rex_worst_dpd' => 0, 'bureau_delinquent_facilities' => 0, 'collateral_coverage_pct' => 250, 'income_buffer_pct' => 40, 'rex_prior_loans' => 4]);

        $this->assertGreaterThan($strong['pd'], $weak['pd']);
        $this->assertSame('rex_worst_dpd', $weak['reasons'][0]);
        $this->assertContains('stmt_returned_cheques', $strong['missing']);
        // Base points at base odds 20:1 → PD 1/21.
        $this->assertEqualsWithDelta(1 / 21, $card->score([])['pd'], 1e-6);
    }

    public function test_calculator_reproduces_the_memo_rules_and_names_what_is_missing(): void
    {
        $calc = (new CreditCalculator())->calculate([
            'loan_amount_requested' => 8_000_000, 'tenor_months' => 3, 'monthly_rate_pct' => 5,
            'contract_total' => 10_000_000, 'collateral_fsv' => 12_000_000, 'running_liabilities_rex' => 1_000_000,
        ], ['avg_monthly_inflow' => 6_000_000]);

        $this->assertSame(80.0, $calc['loan_to_contract_pct']);
        $this->assertSame(9_200_000.0, $calc['new_liability_pi']);          // 8m × (1 + 5% × 3)
        $this->assertSame(10_200_000.0, $calc['total_rex_liability']);
        $this->assertSame(-200_000.0, $calc['income_buffer']);
        $this->assertSame(150.0, $calc['collateral_coverage_pct']);
        $this->assertEqualsWithDelta(1.96, $calc['cashflow_coverage_x'], 0.01); // 6m ÷ (9.2m ÷ 3)
        $this->assertSame([], $calc['missing']);

        $gaps = (new CreditCalculator())->calculate(['loan_amount_requested' => 5_000_000], []);
        $this->assertNull($gaps['new_liability_pi']);
        $this->assertContains('pricing', $gaps['missing']);
        $this->assertContains('collateral FSV', $gaps['missing']);
    }

    public function test_policy_rules_trigger_skip_and_classify(): void
    {
        $rules = [
            ['id' => 'fsv', 'field' => 'facts.collateral_fsv', 'op' => 'missing', 'type' => 'condition', 'text' => 'FSV missing'],
            ['id' => 'ccr', 'field' => 'calc.collateral_coverage_pct', 'op' => '<', 'value' => 125, 'type' => 'condition', 'text' => 'CCR low'],
            ['id' => 'buf', 'field' => 'calc.income_buffer', 'op' => '<', 'value' => 0, 'type' => 'knockout', 'text' => 'Negative buffer'],
        ];

        $results = (new PolicyEngine())->evaluate(['facts' => [], 'calc' => ['collateral_coverage_pct' => null, 'income_buffer' => -5]], $rules);
        $byId = collect($results)->keyBy('id');

        $this->assertTrue($byId['fsv']['triggered']);
        $this->assertFalse($byId['ccr']['evaluated'], 'Unknown values are not evaluated, not passed');
        $this->assertTrue($byId['buf']['triggered']);
        $this->assertSame(['Negative buffer'], array_column(PolicyEngine::knockouts($results), 'text'));
        $this->assertSame(['FSV missing'], array_column(PolicyEngine::conditions($results), 'text'));
    }

    public function test_pii_masker_removes_identifiers_but_keeps_names_and_amounts(): void
    {
        $masked = (new PiiMasker())->mask([
            'applicant' => ['first_name' => 'Ada', 'bvn' => '22412345650', 'phone' => '08031234567', 'email' => 'ada@example.com', 'dob' => '1990-01-01'],
            'note' => 'Call 08031234567 or ada@example.com; BVN 22412345650; LPO ₦12,500,000',
            'loan_amount' => 12500000,
        ]);

        $this->assertSame('Ada', $masked['applicant']['first_name']);
        $this->assertSame('[BVN ****5650]', $masked['applicant']['bvn']);
        $this->assertStringStartsWith('[age ', $masked['applicant']['dob']);
        $this->assertStringNotContainsString('08031234567', $masked['note']);
        $this->assertStringNotContainsString('ada@example.com', $masked['note']);
        $this->assertStringNotContainsString('22412345650', $masked['note']);
        $this->assertStringContainsString('₦12,500,000', $masked['note']);
        $this->assertSame(12500000, $masked['loan_amount']);
    }

    public function test_facts_are_coerced_to_their_types_and_json_is_found_in_replies(): void
    {
        $facts = (new FactExtractor(app(\App\Services\CreditAi\OpenRouterClient::class), new PiiMasker()))->normalise([
            'contract_total' => '₦12,500,000.50', 'bureau_open_facilities' => '3', 'domiciliation_confirmed' => 'yes',
            'contract_counterparties' => 'Lafarge', 'rc_number' => '  ', 'unknown_key' => 1,
        ]);

        $this->assertSame(12500000.5, $facts['contract_total']);
        $this->assertSame(3, $facts['bureau_open_facilities']);
        $this->assertTrue($facts['domiciliation_confirmed']);
        $this->assertSame(['Lafarge'], $facts['contract_counterparties']);
        $this->assertNull($facts['rc_number']);
        $this->assertArrayNotHasKey('unknown_key', $facts);

        $this->assertSame(['a' => 1], LlmResult::extractJson("Memo text\n```json\n{\"a\": 1}\n```"));
        $this->assertSame(['a' => 1], LlmResult::extractJson('{"a": 1}'));
        $this->assertNull(LlmResult::extractJson('no json here'));
    }
}
