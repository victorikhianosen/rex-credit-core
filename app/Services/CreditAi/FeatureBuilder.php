<?php

namespace App\Services\CreditAi;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The fixed, versioned feature set the risk models learn from — computed in
 * code, each value as it was known on the decision date (as_of). Nothing that
 * happened after as_of may enter a feature, or the model learns from the
 * future and looks better than it is.
 *
 * Bump FEATURE_VERSION whenever a definition changes; models record the
 * version they were trained on.
 */
final class FeatureBuilder
{
    public const FEATURE_VERSION = 'f1';

    public function __construct(private CreditCalculator $calculator)
    {
    }

    /**
     * @param  object  $application  loan_applications row (or model)
     * @param  array|null  $statement  BankStatementAnalyticsService output (or an MBS summary)
     * @param  array  $facts  normalised facts (may be empty for backfills)
     * @return array{features: array, calc: array}
     */
    public function build(object $application, string $asOf, ?array $statement, array $facts, bool $bureauAvailable): array
    {
        $loanAmount = (float) ($facts['loan_amount_requested'] ?? null ?: ($application->loan_amount ?? 0));
        $tenor = $facts['tenor_months'] ?? null ?: ($application->tenor ?? null);

        $stmt = $this->statementFeatures($statement, $loanAmount);
        $rex = $this->relationshipFeatures($application, $asOf);

        $calc = $this->calculator->calculate($facts, [
            'loan_amount' => $loanAmount ?: null,
            'tenor_months' => $tenor === null ? null : (float) $tenor,
            'avg_monthly_inflow' => $stmt['stmt_avg_monthly_inflow'],
        ]);

        $features = array_merge([
            'loan_type' => strtolower((string) ($application->loan_type ?? '')) ?: null,
            'sector' => isset($facts['sector']) ? strtolower((string) $facts['sector']) : null,
            'loan_amount' => $loanAmount ?: null,
            'loan_amount_log' => $loanAmount > 0 ? round(log10($loanAmount), 4) : null,
            'tenor_months' => $tenor === null ? null : (float) $tenor,
            'years_in_business' => $facts['years_in_business'] ?? null,
            'bureau_available' => $bureauAvailable,
            'bureau_open_facilities' => $facts['bureau_open_facilities'] ?? null,
            'bureau_delinquent_facilities' => $facts['bureau_delinquent_facilities'] ?? null,
            'bureau_total_outstanding' => $facts['bureau_total_outstanding'] ?? null,
            'collateral_coverage_pct' => $calc['collateral_coverage_pct'],
            'income_buffer_pct' => $calc['income_buffer_pct'],
            'loan_to_contract_pct' => $calc['loan_to_contract_pct'],
            'cashflow_coverage_x' => $calc['cashflow_coverage_x'],
            'counterparties' => array_values(array_filter(array_map(
                fn ($c) => is_string($c) ? strtolower(trim($c)) : null,
                (array) ($facts['contract_counterparties'] ?? [])
            ))),
        ], $stmt, $rex);

        return ['features' => $features, 'calc' => $calc];
    }

    private function statementFeatures(?array $statement, float $loanAmount): array
    {
        $empty = [
            'stmt_available' => false, 'stmt_avg_monthly_inflow' => null, 'stmt_avg_monthly_inflow_to_loan' => null,
            'stmt_inflow_volatility' => null, 'stmt_returned_cheques' => null, 'stmt_other_lender_disbursements' => null,
            'stmt_max_sweep_pct' => null,
        ];
        if (empty($statement)) {
            return $empty;
        }

        $deposits = $statement['net_monthly_deposits'] ?? [];
        $avg = FactExtractor::number($deposits['average_monthly_turnover'] ?? $statement['average_monthly_turnover'] ?? null);
        $months = array_values(array_filter(array_map(
            fn ($m) => is_array($m) ? FactExtractor::number($m['total'] ?? null) : null,
            (array) ($deposits['months'] ?? [])
        ), fn ($v) => $v !== null));

        $volatility = null;
        if (count($months) >= 2) {
            $mean = array_sum($months) / count($months);
            if ($mean > 0) {
                $variance = array_sum(array_map(fn ($v) => ($v - $mean) ** 2, $months)) / count($months);
                $volatility = round(sqrt($variance) / $mean, 4);
            }
        }

        $lenders = 0.0;
        foreach ((array) ($statement['loan_disbursements'] ?? []) as $row) {
            $lenders += (float) (FactExtractor::number(is_array($row) ? ($row['total_loan_amount'] ?? null) : null) ?? 0);
        }

        $sweep = null;
        foreach ((array) ($statement['account_sweep_details'] ?? []) as $row) {
            $pct = FactExtractor::number(is_array($row) ? ($row['percent_of_outflows'] ?? null) : null);
            if ($pct !== null) {
                $sweep = max($sweep ?? 0, $pct);
            }
        }

        return [
            'stmt_available' => $avg !== null,
            'stmt_avg_monthly_inflow' => $avg,
            'stmt_avg_monthly_inflow_to_loan' => ($avg !== null && $loanAmount > 0) ? round($avg / $loanAmount, 4) : null,
            'stmt_inflow_volatility' => $volatility,
            'stmt_returned_cheques' => isset($statement['returned_cheques']['count']) ? (int) $statement['returned_cheques']['count'] : null,
            'stmt_other_lender_disbursements' => round($lenders, 2),
            'stmt_max_sweep_pct' => $sweep,
        ];
    }

    /** The obligor's own history with Rex, strictly before as_of. */
    private function relationshipFeatures(object $application, string $asOf): array
    {
        $out = ['rex_prior_loans' => 0, 'rex_worst_dpd' => null, 'rex_months_since_first_loan' => null, 'rex_exposure_at_decision' => null];
        $borrowerId = $application->borrower_id ?? null;
        if (! $borrowerId) {
            return $out;
        }

        $loans = DB::table('loans')
            ->where('borrower_id', $borrowerId)
            ->whereNull('deleted_at')
            ->where(fn ($q) => $q->whereNull('application_id')->orWhere('application_id', '<>', $application->id ?? 0))
            ->whereNotNull('disbursement_date')
            ->where('disbursement_date', '<', $asOf)
            ->get(['id', 'disbursement_date']);

        if ($loans->isEmpty()) {
            return $out;
        }

        $out['rex_prior_loans'] = $loans->count();
        $out['rex_months_since_first_loan'] = (int) Carbon::parse($loans->min('disbursement_date'))->diffInMonths(Carbon::parse($asOf), true);

        $ids = $loans->pluck('id')->all();
        $worst = DB::table('loan_daily_snapshots')->whereIn('loan_id', $ids)->where('snapshot_date', '<', $asOf)->max('days_past_due');
        $out['rex_worst_dpd'] = $worst === null ? null : (int) $worst;

        $latest = DB::table('loan_daily_snapshots')
            ->whereIn('loan_id', $ids)
            ->where('snapshot_date', '<', $asOf)
            ->selectRaw('loan_id, MAX(snapshot_date) AS d')
            ->groupBy('loan_id');
        $exposure = DB::table('loan_daily_snapshots as s')
            ->joinSub($latest, 'l', fn ($j) => $j->on('l.loan_id', '=', 's.loan_id')->on('l.d', '=', 's.snapshot_date'))
            ->sum('s.outstanding_balance');
        $out['rex_exposure_at_decision'] = $worst === null ? null : round((float) $exposure, 2);

        return $out;
    }
}
