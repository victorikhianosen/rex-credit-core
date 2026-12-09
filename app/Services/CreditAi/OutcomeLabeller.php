<?php

namespace App\Services\CreditAi;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Turns repayment history into the label the risk model learns from.
 *
 * For each application that became a loan, look at the loan's daily snapshots
 * from disbursement up to the horizon (config credit_ai.label):
 *   bad      — days past due reached bad_dpd, or the loan was written off /
 *              restructured, within the horizon
 *   good     — observed for the full horizon without that
 *   immature — neither yet; kept out of training until it is
 *
 * Loans with no snapshot history (older than the EOD snapshot job) fall back
 * to the loan row itself, marked source = loan_only.
 */
final class OutcomeLabeller
{
    /** @return array{labelled: int, mature: int, bad: int} */
    public function run(?int $companyId = null, ?string $today = null): array
    {
        $today = Carbon::parse($today ?? now()->toDateString());
        $stats = ['labelled' => 0, 'mature' => 0, 'bad' => 0];

        DB::table('loan_applications')
            ->whereNull('deleted_at')
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->select(['id', 'company_id', 'loan_id', 'status'])
            ->orderBy('id')
            ->chunkById(500, function ($applications) use ($today, &$stats) {
                $loansByApp = DB::table('loans')
                    ->whereNull('deleted_at')
                    ->where(fn ($q) => $q->whereIn('application_id', $applications->pluck('id'))
                        ->orWhereIn('id', $applications->pluck('loan_id')->filter()))
                    ->get(['id', 'application_id', 'disbursement_date', 'days_past_due', 'loan_status_name']);

                foreach ($applications as $application) {
                    $loan = $loansByApp->first(fn ($l) => (int) $l->application_id === (int) $application->id)
                        ?? ($application->loan_id ? $loansByApp->firstWhere('id', $application->loan_id) : null);

                    $row = $loan && $loan->disbursement_date
                        ? $this->label($loan, $today)
                        : ['loan_id' => $loan->id ?? null, 'label_status' => 'no_loan', 'bad' => null];

                    $this->save((int) $application->id, $application->company_id, $row);
                    $stats['labelled']++;
                    $stats['mature'] += $row['label_status'] === 'mature' ? 1 : 0;
                    $stats['bad'] += $row['bad'] === true ? 1 : 0;
                }
            });

        return $stats;
    }

    public function label(object $loan, Carbon $today): array
    {
        $cfg = (array) config('credit_ai.label');
        $disbursed = Carbon::parse($loan->disbursement_date)->startOfDay();
        $horizonEnd = $disbursed->copy()->addMonths((int) $cfg['horizon_months']);
        $observedThrough = $today->lessThan($horizonEnd) ? $today : $horizonEnd;
        $monthsOnBook = (int) $disbursed->diffInMonths($observedThrough, true);
        $alsoBad = (array) ($cfg['also_bad_statuses'] ?? []);

        $snapshots = DB::table('loan_daily_snapshots')
            ->where('loan_id', $loan->id)
            ->whereBetween('snapshot_date', [$disbursed->toDateString(), $observedThrough->toDateString()]);

        $source = 'snapshots';
        $maxDpd = (clone $snapshots)->max('days_past_due');
        if ($maxDpd === null) {
            $source = 'loan_only';
            $maxDpd = $loan->days_past_due;
            $badStatus = in_array($loan->loan_status_name, $alsoBad, true);
        } else {
            $badStatus = (clone $snapshots)->whereIn('loan_status_name', $alsoBad)->exists();
        }
        $maxDpd = $maxDpd === null ? null : (int) $maxDpd;

        $ever = [];
        foreach ((array) $cfg['tracked_dpd'] as $threshold) {
            $ever[(string) $threshold] = $maxDpd !== null && $maxDpd >= $threshold;
        }

        $isBad = $badStatus || ($maxDpd !== null && $maxDpd >= (int) $cfg['bad_dpd']);
        $mature = $isBad || $observedThrough->greaterThanOrEqualTo($horizonEnd);

        return [
            'loan_id' => (int) $loan->id,
            'disbursed_on' => $disbursed->toDateString(),
            'observed_through' => $observedThrough->toDateString(),
            'months_on_book' => $monthsOnBook,
            'max_dpd' => $maxDpd,
            'ever_dpd' => $ever,
            'bad' => $mature ? $isBad : null,
            'label_status' => $mature ? 'mature' : 'immature',
            'source' => $source,
        ];
    }

    private function save(int $applicationId, $companyId, array $row): void
    {
        $values = [
            'company_id' => $companyId,
            'loan_id' => $row['loan_id'] ?? null,
            'disbursed_on' => $row['disbursed_on'] ?? null,
            'observed_through' => $row['observed_through'] ?? null,
            'months_on_book' => $row['months_on_book'] ?? null,
            'max_dpd' => $row['max_dpd'] ?? null,
            'ever_dpd' => isset($row['ever_dpd']) ? json_encode($row['ever_dpd']) : null,
            'bad' => $row['bad'],
            'label_status' => $row['label_status'],
            'source' => $row['source'] ?? null,
            'label_definition' => json_encode(array_intersect_key((array) config('credit_ai.label'), array_flip(['bad_dpd', 'horizon_months', 'also_bad_statuses']))),
            'computed_at' => now(),
            'updated_at' => now(),
        ];

        $updated = DB::table('credit_outcomes')->where('loan_application_id', $applicationId)->update($values);
        if (! $updated && ! DB::table('credit_outcomes')->where('loan_application_id', $applicationId)->exists()) {
            DB::table('credit_outcomes')->insert($values + ['loan_application_id' => $applicationId, 'created_at' => now()]);
        }
    }
}
