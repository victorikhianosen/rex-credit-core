<?php

namespace App\Services\CreditAi;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * "Memory": the past applications most like this one, with what was decided
 * and how the loan actually performed. Nearest neighbours on standardised
 * numeric features, with penalties for a different facility type or sector
 * and a bonus for a shared contract counterparty.
 *
 * Only applications assessed before this one are eligible, so nothing from
 * the future leaks in.
 */
final class ComparableCases
{
    private const NUMERIC = [
        'loan_amount_log', 'tenor_months', 'stmt_avg_monthly_inflow_to_loan', 'collateral_coverage_pct',
        'years_in_business', 'rex_prior_loans', 'income_buffer_pct',
    ];

    /** @return list<array> */
    public function find(int $applicationId, ?int $companyId, array $features, string $asOf, ?int $k = null): array
    {
        $k ??= (int) config('credit_ai.comparables.k', 5);
        $since = Carbon::parse($asOf)->subMonths((int) config('credit_ai.comparables.lookback_months', 36))->toDateString();

        $latestIds = DB::table('credit_feature_sets')
            ->where('loan_application_id', '<>', $applicationId)
            ->where('company_id', $companyId)
            ->whereBetween('as_of_date', [$since, $asOf])
            ->selectRaw('MAX(id) AS id')
            ->groupBy('loan_application_id');

        $candidates = DB::table('credit_feature_sets')->whereIn('id', $latestIds)->get(['loan_application_id', 'features', 'as_of_date']);
        if ($candidates->isEmpty()) {
            return [];
        }

        $rows = $candidates->map(fn ($c) => ['id' => (int) $c->loan_application_id, 'as_of' => $c->as_of_date, 'f' => json_decode($c->features, true) ?: []]);

        // Scale each feature by its spread across the candidates.
        $scale = [];
        foreach (self::NUMERIC as $name) {
            $values = $rows->pluck("f.{$name}")->filter(fn ($v) => is_numeric($v))->map(fn ($v) => (float) $v);
            $scale[$name] = $values->count() > 1 ? max($values->max() - $values->min(), 1e-9) : null;
        }

        $mine = $features;
        $scored = $rows->map(function ($row) use ($mine, $scale) {
            $sum = 0.0;
            $used = 0;
            foreach ($scale as $name => $range) {
                $a = $mine[$name] ?? null;
                $b = $row['f'][$name] ?? null;
                if ($range === null || ! is_numeric($a) || ! is_numeric($b)) {
                    continue;
                }
                $sum += (($a - $b) / $range) ** 2;
                $used++;
            }
            $distance = $used ? sqrt($sum / $used) : 1.0;
            if (($mine['loan_type'] ?? null) !== ($row['f']['loan_type'] ?? null)) {
                $distance += 0.5;
            }
            if (! empty($mine['sector']) && ($mine['sector'] !== ($row['f']['sector'] ?? null))) {
                $distance += 0.25;
            }
            if (array_intersect((array) ($mine['counterparties'] ?? []), (array) ($row['f']['counterparties'] ?? []))) {
                $distance -= 0.3;
            }
            $row['distance'] = round($distance, 4);

            return $row;
        })->sortBy('distance')->take($k)->values();

        $ids = $scored->pluck('id')->all();
        $apps = DB::table('loan_applications')->whereIn('id', $ids)->get(['id', 'first_name', 'last_name', 'loan_type', 'loan_amount', 'approved_amount', 'status'])->keyBy('id');
        $decisions = DB::table('credit_decisions')->whereIn('loan_application_id', $ids)->orderBy('id')->get()->groupBy('loan_application_id');
        $outcomes = DB::table('credit_outcomes')->whereIn('loan_application_id', $ids)->get()->keyBy('loan_application_id');

        return $scored->map(function ($row) use ($apps, $decisions, $outcomes) {
            $app = $apps->get($row['id']);
            $outcome = $outcomes->get($row['id']);
            $last = $decisions->get($row['id'])?->last();

            return [
                'loan_application_id' => $row['id'],
                'name' => trim(($app->first_name ?? '').' '.($app->last_name ?? '')),
                'loan_type' => $app->loan_type ?? null,
                'amount' => (float) ($app->approved_amount ?: ($app->loan_amount ?? 0)),
                'sector' => $row['f']['sector'] ?? null,
                'decided' => $last->decision ?? ($app->status ?? null),
                'outcome' => $outcome ? self::describeOutcome($outcome) : 'no loan / not yet labelled',
                'bad' => $outcome && $outcome->label_status === 'mature' ? (int) $outcome->bad === 1 : null,
                'distance' => $row['distance'],
            ];
        })->all();
    }

    public static function describeOutcome(object $outcome): string
    {
        if ($outcome->label_status === 'no_loan') {
            return 'not disbursed';
        }
        $worst = $outcome->max_dpd === null ? 'unknown' : "worst {$outcome->max_dpd} days past due";

        return match (true) {
            $outcome->bad !== null && (int) $outcome->bad === 1 => "went bad ({$worst})",
            $outcome->label_status === 'mature' => "performed ({$worst} over {$outcome->months_on_book} months)",
            default => "too early to tell ({$outcome->months_on_book} months, {$worst})",
        };
    }
}
