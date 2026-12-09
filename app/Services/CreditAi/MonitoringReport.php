<?php

namespace App\Services\CreditAi;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The monthly model report. For assessed applications that have matured:
 * bad rate by grade (should rise A → E), how well PD separates good from bad,
 * whether the incoming population has drifted, how often officers agree with
 * the AI — and, when they overrode it, who turned out to be right.
 */
final class MonitoringReport
{
    public function build(?int $companyId, int $months = 12): array
    {
        $since = now()->subMonths($months)->startOfMonth();

        // The AI assessment each application was decided on: its first AI version.
        $firstAi = DB::table('credit_assessments')
            ->where('kind', 'ai')
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->selectRaw('loan_application_id, MIN(id) AS id')
            ->groupBy('loan_application_id');

        $assessed = DB::table('credit_assessments as a')
            ->joinSub($firstAi, 'f', 'f.id', '=', 'a.id')
            ->leftJoin('credit_outcomes as o', 'o.loan_application_id', '=', 'a.loan_application_id')
            ->get(['a.loan_application_id', 'a.risk', 'a.created_at', 'a.cost_usd', 'o.label_status', 'o.bad']);

        $byGrade = [];
        $pds = $labels = [];
        foreach ($assessed as $row) {
            $risk = json_decode((string) $row->risk, true) ?: [];
            $grade = $risk['grade'] ?? '?';
            $byGrade[$grade] ??= ['assessed' => 0, 'matured' => 0, 'bad' => 0];
            $byGrade[$grade]['assessed']++;
            if ($row->label_status === 'mature' && $row->bad !== null) {
                $byGrade[$grade]['matured']++;
                $byGrade[$grade]['bad'] += (int) $row->bad;
                $pds[] = (float) ($risk['pd'] ?? 0);
                $labels[] = (int) $row->bad;
            }
        }
        ksort($byGrade);
        foreach ($byGrade as &$g) {
            $g['bad_rate'] = $g['matured'] ? round($g['bad'] / $g['matured'], 4) : null;
        }
        unset($g);

        $rates = array_values(array_filter(array_column($byGrade, 'bad_rate'), fn ($r) => $r !== null));
        $monotonic = count($rates) < 2 || $rates === array_values(collect($rates)->sort()->all());

        $auc = Metrics::auc($pds, $labels);

        // Drift: PD of recent assessments vs the champion's training sample.
        $champion = DB::table('credit_models')->where('status', 'champion')->where(fn ($q) => $q->where('company_id', $companyId)->orWhereNull('company_id'))->orderByDesc('id')->first();
        $baseline = $champion ? (json_decode((string) $champion->metrics, true)['train_pd_sample'] ?? []) : [];
        $recentPds = $assessed->filter(fn ($r) => Carbon::parse($r->created_at)->greaterThanOrEqualTo(now()->subMonths(3)))
            ->map(fn ($r) => (float) ((json_decode((string) $r->risk, true) ?: [])['pd'] ?? 0))->values()->all();

        $decisions = DB::table('credit_decisions as d')
            ->leftJoin('credit_outcomes as o', 'o.loan_application_id', '=', 'd.loan_application_id')
            ->when($companyId, fn ($q) => $q->where('d.company_id', $companyId))
            ->where('d.decided_at', '>=', $since)
            ->whereIn('d.decision', ['approve', 'decline'])
            ->get(['d.loan_application_id', 'd.decision', 'd.ai_recommendation', 'd.agrees_with_ai', 'd.override_reason', 'o.label_status', 'o.bad']);
        $final = $decisions->groupBy('loan_application_id')->map->last();

        $withAi = $final->filter(fn ($d) => $d->agrees_with_ai !== null);
        $overrideApproved = $final->filter(fn ($d) => $d->decision === 'approve' && $d->ai_recommendation === RiskEngine::DECLINE);
        $followedApproved = $final->filter(fn ($d) => $d->decision === 'approve' && $d->ai_recommendation !== null && $d->ai_recommendation !== RiskEngine::DECLINE);
        $badRate = function ($set) {
            $mature = $set->filter(fn ($d) => $d->label_status === 'mature' && $d->bad !== null);

            return ['loans' => $set->count(), 'matured' => $mature->count(), 'bad_rate' => $mature->count() ? round($mature->sum(fn ($d) => (int) $d->bad) / $mature->count(), 4) : null];
        };

        $feedback = DB::table('credit_feedback')->when($companyId, fn ($q) => $q->where('company_id', $companyId))->where('created_at', '>=', $since);

        return [
            'company_id' => $companyId,
            'period_from' => $since->toDateString(),
            'generated_at' => now()->toDateTimeString(),
            'model' => $champion ? ['id' => (int) $champion->id, 'version' => $champion->version, 'kind' => $champion->kind] : ['kind' => 'scorecard'],
            'by_grade' => $byGrade,
            'grades_rank_risk' => $monotonic,
            'matured_assessed' => count($labels),
            'auc' => $auc,
            'gini' => Metrics::gini($auc),
            'psi_recent_vs_training' => $baseline ? Metrics::psi($baseline, $recentPds) : null,
            'decisions' => $final->count(),
            'approval_rate' => $final->count() ? round($final->where('decision', 'approve')->count() / $final->count(), 4) : null,
            'agreement_rate' => $withAi->count() ? round($withAi->where('agrees_with_ai', true)->count() / $withAi->count(), 4) : null,
            'approved_against_ai' => $badRate($overrideApproved),
            'approved_with_ai' => $badRate($followedApproved),
            'override_reasons' => $final->whereNotNull('override_reason')->countBy('override_reason')->all(),
            'avg_cost_per_assessment_usd' => round((float) $assessed->avg('cost_usd'), 4),
            'avg_section_rating' => ($avg = (clone $feedback)->avg('rating')) === null ? null : round((float) $avg, 2),
            'low_rated_sections' => (clone $feedback)->where('rating', '<=', 2)->selectRaw('section, COUNT(*) AS n')->groupBy('section')->orderByDesc('n')->pluck('n', 'section')->all(),
        ];
    }
}
