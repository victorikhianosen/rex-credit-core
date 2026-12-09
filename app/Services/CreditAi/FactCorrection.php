<?php

namespace App\Services\CreditAi;

use App\Models\LoanApplication;
use Illuminate\Support\Facades\DB;

/**
 * An officer corrects / confirms the extracted facts. Figures, policy and risk
 * are recomputed in code from the verified facts (no LLM call), stored as a
 * new feature set and assessment version, and the application joins the
 * evaluation set with these facts as ground truth for future extraction runs.
 */
final class FactCorrection
{
    public function __construct(
        private FactExtractor $extractor,
        private FeatureBuilder $features,
        private PolicyEngine $policy,
        private RiskEngine $risk,
        private MemoPipeline $pipeline,
    ) {
    }

    public function apply(LoanApplication $application, array $submitted, ?int $userId): array
    {
        $previousSet = DB::table('credit_feature_sets')->where('loan_application_id', $application->id)->orderByDesc('id')->first();
        $previousFacts = $previousSet ? (json_decode((string) $previousSet->facts, true) ?: []) : [];
        $previousFeatures = $previousSet ? (json_decode((string) $previousSet->features, true) ?: []) : [];
        $statement = $previousSet && $previousSet->statement ? json_decode($previousSet->statement, true) : null;

        $facts = $this->extractor->normalise(array_merge($previousFacts, $this->fromForm($submitted)));
        $asOf = $previousSet->as_of_date ?? (business_date($application->company_id) ?: now()->toDateString());
        $built = $this->features->build($application, $asOf, $statement, $facts, (bool) ($previousFeatures['bureau_available'] ?? false));

        $policyResults = $this->policy->evaluate(['facts' => $facts, 'calc' => $built['calc'], 'features' => $built['features']]);
        $risk = $this->risk->assess($built['features'], $policyResults, $application->company_id);
        $risk['policy'] = $policyResults;

        return DB::transaction(function () use ($application, $userId, $asOf, $facts, $built, $risk, $statement) {
            $setId = DB::table('credit_feature_sets')->insertGetId([
                'company_id' => $application->company_id,
                'loan_application_id' => $application->id,
                'feature_version' => FeatureBuilder::FEATURE_VERSION,
                'as_of_date' => $asOf,
                'features' => json_encode($built['features']),
                'facts' => json_encode($facts),
                'fact_sources' => json_encode(['_all' => ['source' => 'officer', 'confidence' => 'high']]),
                'statement' => $statement === null ? null : json_encode($statement),
                'facts_verified' => true,
                'verified_by' => $userId,
                'verified_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $parent = DB::table('credit_assessments')->where('loan_application_id', $application->id)->orderByDesc('version')->first();
            $banner = '> **Facts verified by an officer on '.now()->format('d M Y H:i').'.** The risk grade, figures and policy results shown alongside this memo reflect the verified facts; regenerate the memo to rewrite the narrative.';
            $memo = trim($banner."\n\n".preg_replace('/^> \*\*Facts verified by an officer.*?\n\n/s', '', (string) ($parent->raw_memo ?? '')));

            $this->pipeline->storeVersion($application, [
                'kind' => 'officer_edit',
                'parent_id' => $parent->id ?? null,
                'feature_set_id' => $setId,
                'prompt_version' => $parent->prompt_version ?? null,
                'model_used' => $parent->model_used ?? null,
                'raw_memo' => $memo,
                'structured' => $parent->structured ?? null,
                'risk' => json_encode($risk + ['calc' => $built['calc']]),
                'comparables' => $parent->comparables ?? null,
                'knowledge_ids' => $parent->knowledge_ids ?? null,
                'edited_section' => 'facts',
                'created_by' => $userId,
            ]);

            $existing = DB::table('credit_eval_cases')->where('loan_application_id', $application->id)->exists();
            $values = ['company_id' => $application->company_id, 'expected_facts' => json_encode($facts), 'active' => true, 'updated_at' => now()];
            $existing
                ? DB::table('credit_eval_cases')->where('loan_application_id', $application->id)->update($values)
                : DB::table('credit_eval_cases')->insert($values + ['loan_application_id' => $application->id, 'created_at' => now()]);

            return ['risk' => $risk, 'calc' => $built['calc'], 'facts' => $facts];
        });
    }

    /** Form fields arrive as strings; lists are entered one per line. */
    private function fromForm(array $submitted): array
    {
        $out = [];
        foreach (FactExtractor::FACTS as $key => [$type]) {
            if (! array_key_exists($key, $submitted)) {
                continue;
            }
            $value = $submitted[$key];
            if ($type === 'list' && is_string($value)) {
                $value = array_values(array_filter(array_map('trim', preg_split('/\R/', $value))));
                if ($key === 'contract_items' || $key === 'collateral_items') {
                    $value = array_map(fn ($line) => json_decode($line, true) ?: ['description' => $line], $value);
                }
            }
            $out[$key] = $value === '' ? null : $value;
        }

        return $out;
    }
}
