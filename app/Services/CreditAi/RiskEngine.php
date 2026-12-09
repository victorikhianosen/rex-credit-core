<?php

namespace App\Services\CreditAi;

use Illuminate\Support\Facades\DB;

/**
 * PD, grade and recommendation for one application.
 *
 * The PD comes from the champion statistical model when one has been trained
 * and promoted (credit:train-model), otherwise from the expert scorecard. The
 * recommendation is not the LLM's opinion: policy knockouts → Decline, then
 * the risk-appetite PD thresholds, then policy conditions cap it at
 * Conditional Approval. Officers still decide.
 */
final class RiskEngine
{
    public const APPROVE = 'Approve';
    public const CONDITIONAL = 'Conditional Approval';
    public const DECLINE = 'Decline';

    public function __construct(private Scorecard $scorecard)
    {
    }

    public function assess(array $features, array $policyResults, ?int $companyId): array
    {
        $model = $this->champion($companyId);

        try {
            if ($model) {
                $logistic = LogisticModel::fromArray(json_decode($model->feature_names, true), json_decode($model->params, true));
                $pd = $logistic->predict($features);
                $reasons = array_slice(array_keys(array_filter($logistic->contributions($features), fn ($c) => $c > 0)), 0, 3);
                $modelInfo = ['kind' => 'logistic', 'id' => (int) $model->id, 'version' => $model->version];
                $score = null;
            } else {
                $card = $this->scorecard->score($features);
                $pd = $card['pd'];
                $reasons = $card['reasons'];
                $score = $card['score'];
                $modelInfo = ['kind' => 'scorecard', 'id' => null, 'version' => 'config', 'missing' => $card['missing']];
            }

            $appetite = (array) config('credit_ai.risk_appetite');
            if (!isset($appetite['approve_max_pd'], $appetite['conditional_max_pd'])) {
                throw new \RuntimeException(
                    'credit_ai.risk_appetite is not configured (approve_max_pd/conditional_max_pd) — '
                    .'automated recommendation cannot run until the credit team supplies these values.'
                );
            }
        } catch (\Throwable $e) {
            // No scored PD without real business config (scorecard bands, risk-appetite
            // thresholds) — surface this plainly rather than fabricate a risk grade or
            // crash the whole memo. The officer is told explicitly to review by hand.
            return [
                'pd' => null,
                'grade' => 'Unrated',
                'score' => null,
                'model' => ['kind' => 'unavailable', 'id' => null, 'version' => null],
                'reasons' => [],
                'recommendation' => 'Manual Review Required',
                'basis' => ['Automated risk scoring unavailable: '.$e->getMessage()],
                'knockouts' => array_column(PolicyEngine::knockouts($policyResults), 'text'),
                'conditions' => array_column(PolicyEngine::conditions($policyResults), 'text'),
            ];
        }

        $knockouts = PolicyEngine::knockouts($policyResults);
        $conditions = PolicyEngine::conditions($policyResults);

        $basis = [];
        if ($knockouts) {
            $recommendation = self::DECLINE;
            $basis[] = 'Policy knockout: '.implode('; ', array_column($knockouts, 'text'));
        } elseif ($pd > $appetite['conditional_max_pd']) {
            $recommendation = self::DECLINE;
            $basis[] = sprintf('PD %.1f%% is above the %.1f%% risk appetite limit', $pd * 100, $appetite['conditional_max_pd'] * 100);
        } elseif ($pd > $appetite['approve_max_pd'] || $conditions) {
            $recommendation = self::CONDITIONAL;
            if ($pd > $appetite['approve_max_pd']) {
                $basis[] = sprintf('PD %.1f%% is above the %.1f%% outright-approval limit', $pd * 100, $appetite['approve_max_pd'] * 100);
            }
            if ($conditions) {
                $basis[] = count($conditions).' policy condition(s) outstanding';
            }
        } else {
            $recommendation = self::APPROVE;
            $basis[] = sprintf('PD %.1f%% within appetite and no policy conditions', $pd * 100);
        }

        return [
            'pd' => round($pd, 6),
            'grade' => self::grade($pd),
            'score' => $score,
            'model' => $modelInfo,
            'reasons' => $reasons,
            'recommendation' => $recommendation,
            'basis' => $basis,
            'knockouts' => array_column($knockouts, 'text'),
            'conditions' => array_column($conditions, 'text'),
        ];
    }

    public static function grade(float $pd): string
    {
        foreach ((array) config('credit_ai.risk_appetite.grades') as $grade => $maxPd) {
            if ($pd <= $maxPd) {
                return (string) $grade;
            }
        }

        return 'E';
    }

    /** The promoted statistical model: the company's own first, else a global one. */
    public function champion(?int $companyId): ?object
    {
        return DB::table('credit_models')
            ->where('status', 'champion')
            ->where('kind', 'logistic')
            ->where(fn ($q) => $q->where('company_id', $companyId)->orWhereNull('company_id'))
            ->orderByRaw('company_id IS NULL')
            ->orderByDesc('id')
            ->first();
    }
}
