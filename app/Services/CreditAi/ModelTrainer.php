<?php

namespace App\Services\CreditAi;

use Illuminate\Support\Facades\DB;

/**
 * Trains the statistical risk model on matured outcomes.
 *
 *  1. Dataset: every application with a mature label, joined to the feature
 *     set it was assessed on (the latest one at or before disbursement).
 *  2. Out-of-time split: the newest share of applications is held out, so the
 *     model is judged on loans from after the period it learned from.
 *  3. Fit, then measure on the hold-out: AUC/Gini, KS, Brier, calibration.
 *  4. Save as candidate; it becomes champion only if there is none or it beats
 *     the champion's out-of-time Gini by min_gini_improvement — and only when
 *     promotion is asked for.
 */
final class ModelTrainer
{
    public function __construct(private Scorecard $scorecard)
    {
    }

    /** @return array{ok: bool, message: string, model_id?: int, metrics?: array, promoted?: bool} */
    public function train(?int $companyId, bool $promote = false, ?int $userId = null): array
    {
        $cfg = (array) config('credit_ai.training');
        $features = (array) $cfg['features'];
        [$rows, $labels, $dates] = $this->dataset($companyId);

        $bads = array_sum($labels);
        if (count($rows) < $cfg['min_rows'] || $bads < $cfg['min_bads']) {
            return ['ok' => false, 'message' => sprintf(
                'Not enough matured loans to train: %d rows and %d bad (need %d and %d). Keep using the scorecard; it improves as loans mature.',
                count($rows), $bads, $cfg['min_rows'], $cfg['min_bads']
            )];
        }

        // Out-of-time split on the assessment date.
        $order = array_keys($dates);
        usort($order, fn ($a, $b) => strcmp($dates[$a], $dates[$b]));
        $cut = (int) floor(count($order) * (1 - (float) $cfg['out_of_time_fraction']));
        $trainIdx = array_slice($order, 0, $cut);
        $testIdx = array_slice($order, $cut);

        $pick = fn (array $idx, array $from) => array_values(array_map(fn ($i) => $from[$i], $idx));
        $model = LogisticModel::train($features, $pick($trainIdx, $rows), $pick($trainIdx, $labels), (float) $cfg['l2'], (int) $cfg['max_iterations']);

        $testRows = $pick($testIdx, $rows);
        $testLabels = $pick($testIdx, $labels);
        $pds = array_map(fn ($r) => $model->predict($r), $testRows);
        $trainPds = array_map(fn ($r) => $model->predict($r), $pick($trainIdx, $rows));
        $scorecardPds = array_map(fn ($r) => $this->scorecard->score($r)['pd'], $testRows);

        $auc = Metrics::auc($pds, $testLabels);
        $metrics = [
            'rows' => count($rows),
            'bads' => $bads,
            'train_rows' => count($trainIdx),
            'test_rows' => count($testIdx),
            'test_bads' => array_sum($testLabels),
            'oot_auc' => $auc,
            'oot_gini' => Metrics::gini($auc),
            'oot_ks' => Metrics::ks($pds, $testLabels),
            'oot_brier' => Metrics::brier($pds, $testLabels),
            'oot_calibration' => Metrics::calibration($pds, $testLabels, 5),
            'scorecard_oot_gini' => Metrics::gini(Metrics::auc($scorecardPds, $testLabels)),
            // Baseline PD distribution for drift monitoring (PSI).
            'train_pd_sample' => array_map(fn ($p) => round($p, 5), array_slice($trainPds, 0, 2000)),
        ];

        $warnings = [];
        foreach ((array) $cfg['expected_direction'] as $feature => $direction) {
            $coef = $model->coefficients[$feature] ?? 0;
            if ($coef !== 0.0 && ($coef > 0 ? 1 : -1) !== $direction) {
                $warnings[] = "{$feature}: learned direction is the opposite of what credit expects — check the data before promoting";
            }
        }

        $modelId = DB::table('credit_models')->insertGetId([
            'company_id' => $companyId,
            'kind' => 'logistic',
            'version' => 'lr-'.now()->format('YmdHis'),
            'status' => 'candidate',
            'feature_names' => json_encode($features),
            'params' => json_encode($model->toArray()),
            'metrics' => json_encode($metrics),
            'training_window' => json_encode(['from' => $dates[$order[0]], 'to' => $dates[end($order)], 'oot_from' => $dates[$testIdx[0]] ?? null, 'feature_version' => FeatureBuilder::FEATURE_VERSION]),
            'label_definition' => json_encode(config('credit_ai.label')),
            'warnings' => json_encode($warnings),
            'trained_by' => $userId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $promoted = $promote ? $this->promoteIfBetter($modelId, $companyId) : false;

        return [
            'ok' => true,
            'message' => $promoted ? 'Trained and promoted to champion.' : 'Trained as candidate.',
            'model_id' => $modelId,
            'metrics' => $metrics,
            'warnings' => $warnings,
            'promoted' => $promoted,
        ];
    }

    public function promoteIfBetter(int $modelId, ?int $companyId, bool $force = false): bool
    {
        $candidate = DB::table('credit_models')->where('id', $modelId)->first();
        $champion = DB::table('credit_models')->where('status', 'champion')->where('kind', 'logistic')->where('company_id', $companyId)->first();

        $candidateGini = (float) (json_decode((string) $candidate->metrics, true)['oot_gini'] ?? 0);
        $championGini = $champion ? (float) (json_decode((string) $champion->metrics, true)['oot_gini'] ?? 0) : null;

        if (! $force && $championGini !== null && $candidateGini < $championGini + (float) config('credit_ai.training.min_gini_improvement')) {
            return false;
        }

        DB::transaction(function () use ($champion, $modelId) {
            if ($champion) {
                DB::table('credit_models')->where('id', $champion->id)->update(['status' => 'retired', 'updated_at' => now()]);
            }
            DB::table('credit_models')->where('id', $modelId)->update(['status' => 'champion', 'promoted_at' => now(), 'updated_at' => now()]);
        });

        return true;
    }

    /** @return array{0: list<array>, 1: list<int>, 2: list<string>} rows, labels (1 = bad), assessment dates */
    public function dataset(?int $companyId): array
    {
        $outcomes = DB::table('credit_outcomes')
            ->where('label_status', 'mature')
            ->whereNotNull('bad')
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->get(['loan_application_id', 'bad', 'disbursed_on']);

        $rows = $labels = $dates = [];
        foreach ($outcomes as $outcome) {
            $set = DB::table('credit_feature_sets')
                ->where('loan_application_id', $outcome->loan_application_id)
                ->when($outcome->disbursed_on, fn ($q) => $q->where('as_of_date', '<=', $outcome->disbursed_on))
                ->orderByDesc('id')
                ->first(['features', 'as_of_date']);
            if (! $set) {
                continue;
            }
            $rows[] = json_decode($set->features, true) ?: [];
            $labels[] = (int) $outcome->bad;
            $dates[] = (string) $set->as_of_date;
        }

        return [$rows, $labels, $dates];
    }
}
