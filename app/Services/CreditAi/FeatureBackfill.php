<?php

namespace App\Services\CreditAi;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Builds feature sets for past applications so the model has history to
 * learn from on day one — without any LLM call. Uses what was stored on the
 * application (statement summary, amounts, tenor) and the relationship
 * history as it stood on the application date. Facts that only documents
 * hold (LPO values, FSV, pricing) stay empty for these rows.
 */
final class FeatureBackfill
{
    public function __construct(private FeatureBuilder $builder)
    {
    }

    /** @return array{built: int, skipped: int} */
    public function run(?int $companyId = null, bool $onlyWithLoans = true): array
    {
        $stats = ['built' => 0, 'skipped' => 0];

        DB::table('loan_applications as a')
            ->whereNull('a.deleted_at')
            ->when($companyId, fn ($q) => $q->where('a.company_id', $companyId))
            ->when($onlyWithLoans, fn ($q) => $q->where(fn ($w) => $w->whereNotNull('a.loan_id')
                ->orWhereExists(fn ($e) => $e->select(DB::raw(1))->from('loans')->whereColumn('loans.application_id', 'a.id'))))
            ->whereNotExists(fn ($e) => $e->select(DB::raw(1))->from('credit_feature_sets as s')->whereColumn('s.loan_application_id', 'a.id'))
            ->select('a.*')
            ->orderBy('a.id')
            ->chunkById(200, function ($applications) use (&$stats) {
                foreach ($applications as $application) {
                    if (! $application->created_at) {
                        $stats['skipped']++;
                        continue;
                    }
                    $asOf = Carbon::parse($application->created_at)->toDateString();
                    $statement = $application->bank_statement_summary ? json_decode($application->bank_statement_summary, true) : null;
                    $built = $this->builder->build($application, $asOf, is_array($statement) ? $statement : null, [], false);

                    DB::table('credit_feature_sets')->insert([
                        'company_id' => $application->company_id,
                        'loan_application_id' => $application->id,
                        'feature_version' => FeatureBuilder::FEATURE_VERSION,
                        'as_of_date' => $asOf,
                        'features' => json_encode($built['features']),
                        'facts' => null,
                        'fact_sources' => json_encode(['_all' => ['source' => 'backfill', 'confidence' => 'low']]),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $stats['built']++;
                }
            }, 'a.id', 'id');

        return $stats;
    }
}
