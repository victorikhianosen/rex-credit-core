<?php

namespace App\Services\CreditAi;

use App\Models\LoanApplication;
use App\Services\BankStatementAnalyticsService;
use App\Services\CreditAssessmentService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * One credit assessment, end to end:
 *
 *   inputs → bank statement analytics → facts (LLM, from documents)
 *   → features + calculations (code) → policy (code) → PD, grade, recommendation (model)
 *   → comparable past cases + knowledge base (retrieval)
 *   → memo (LLM writes around the computed results) → stored as a new version
 *
 * Every run is a new credit_assessments row with what the model saw, what it
 * said and what it cost; nothing is overwritten. loan_applications.data keeps
 * a copy of the latest memo for the existing pages.
 */
class MemoPipeline
{
    private const SKIP_FOR_FACTS = ['passport photo', 'photo', 'id card', 'passport_photo', 'id_card'];

    public function __construct(
        private ApplicationInputs $inputs,
        private CreditAssessmentService $documents,
        private BankStatementAnalyticsService $analytics,
        private FactExtractor $facts,
        private FeatureBuilder $featureBuilder,
        private PolicyEngine $policy,
        private RiskEngine $risk,
        private ComparableCases $comparables,
        private KnowledgeRetriever $knowledge,
        private OpenRouterClient $client,
        private PiiMasker $masker,
    ) {
    }

    /**
     * @param  array  $options  models: [task => [model, …]] to override routing (evaluation)
     *                          facts: verified facts to use instead of extracting
     *                          persist: false to return the result without storing (evaluation)
     */
    public function run(LoanApplication $application, ?int $userId = null, array $options = []): array
    {
        if (! config('credit_ai.enabled')) {
            throw new \RuntimeException('Credit AI is switched off (CREDIT_AI_ENABLED=false).');
        }

        $persist = $options['persist'] ?? true;
        $models = (array) ($options['models'] ?? []);
        $startedAt = now();
        $context = [
            'loan_application_id' => $application->id,
            'company_id' => $application->company_id,
            'eval_run_id' => $options['eval_run_id'] ?? null,
        ];

        $data = $this->inputs->prepare($application);
        $documents = $data['document_images'] ?? [];
        unset($data['document_images']);

        // Evaluations replay the stored bureau report and statement instead of
        // calling the bureau (paid) or re-reading the statement.
        if (array_key_exists('bureau', $options)) {
            $bureau = $options['bureau'];
        } else {
            try {
                $bureau = $this->inputs->bureauReport($application);
            } catch (\Throwable $e) {
                Log::warning('Credit AI: bureau lookup failed', ['loan_application_id' => $application->id, 'error' => $e->getMessage()]);
                $bureau = null;
            }
        }

        if (array_key_exists('statement', $options)) {
            $statement = $options['statement'];
        } else {
            try {
                $statement = $this->statementAnalytics($data, $documents, $context);
            } catch (\Throwable $e) {
                Log::warning('Credit AI: bank statement analytics failed, continuing without it', ['loan_application_id' => $application->id, 'error' => $e->getMessage()]);
                $statement = null;
            }
        }
        $lean = $this->leanApplicationData($data);

        $aiDegraded = false;
        if (isset($options['facts'])) {
            $facts = $this->facts->normalise((array) $options['facts']);
            $factSources = ['_all' => ['source' => 'verified', 'confidence' => 'high']];
        } else {
            try {
                $extraction = $this->facts->extract(
                    $lean,
                    $bureau,
                    $this->documentsForFacts($documents, $statement !== null),
                    $context,
                    $models['fact_extraction'] ?? null
                );
                $facts = $extraction['facts'];
                $factSources = $extraction['sources'];
            } catch (\Throwable $e) {
                Log::warning('Credit AI: fact extraction unavailable, continuing without it', ['loan_application_id' => $application->id, 'error' => $e->getMessage()]);
                $facts = $this->facts->normalise([]);
                $factSources = [];
                $aiDegraded = true;
            }
        }

        if (! empty($options['facts_only'])) {
            return ['facts' => $facts, 'sources' => $factSources];
        }

        $asOf = $options['as_of'] ?? (business_date($application->company_id) ?: now()->toDateString());
        $built = $this->featureBuilder->build($application, $asOf, $statement, $facts, $bureau !== null);
        $features = $built['features'];
        $calc = $built['calc'];

        $policyResults = $this->policy->evaluate(['facts' => $facts, 'calc' => $calc, 'features' => $features]);
        $risk = $this->risk->assess($features, $policyResults, $application->company_id);
        $risk['policy'] = $policyResults;

        $comparables = $this->comparables->find((int) $application->id, $application->company_id, $features, $asOf);
        $knowledge = $this->knowledge->relevant(
            $application->company_id,
            $features,
            implode(' ', array_filter([(string) $application->purpose, json_encode($data['business_details'] ?? [])]))
        );

        $promptInputs = [
            'risk' => $risk,
            'pd_pct' => $risk['pd'] === null ? null : round($risk['pd'] * 100, 2),
            'calc' => $calc,
            'facts' => $this->masker->mask($facts),
            'features' => $features,
            'statement' => $statement,
            'application' => $this->masker->mask($lean),
            'comparables' => $comparables,
            'knowledge' => $knowledge,
        ];
        [$system, $user] = MemoPrompt::build($promptInputs);

        try {
            $result = $this->client->complete('memo', [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $user],
            ], $context, $models['memo'] ?? null);
            $structured = $result->json();
            $memo = MemoPrompt::stripJsonBlock($result->content);
        } catch (\Throwable $e) {
            Log::warning('Credit AI: memo writing unavailable, falling back to a computed-only memo', ['loan_application_id' => $application->id, 'error' => $e->getMessage()]);
            $aiDegraded = true;
            $structured = null;
            $pdText = $risk['pd'] === null ? 'unavailable' : round($risk['pd'] * 100, 2).'%';
            $memo = "AI narrative unavailable right now (credit AI service error). Figures below are computed directly from the application data.\n\n"
                ."Risk grade: {$risk['grade']}\nProbability of default: {$pdText}\n\n"
                .'Policy findings: '.(empty($policyResults) ? 'none' : implode('; ', array_map(fn ($p) => $p['text'] ?? $p['id'] ?? '', $policyResults)));
            $result = new LlmResult($memo, 'fallback/no-ai', null, null, 0.0, 0, null);
        }

        $calls = DB::table('credit_ai_calls')
            ->where('loan_application_id', $application->id)
            ->where('created_at', '>=', $startedAt)
            ->when($options['eval_run_id'] ?? null, fn ($q, $id) => $q->where('eval_run_id', $id))
            ->selectRaw('SUM(tokens_in) AS tin, SUM(tokens_out) AS tout, SUM(cost_usd) AS cost, SUM(latency_ms) AS ms')
            ->first();

        $output = [
            'raw_memo' => $memo,
            'structured' => $structured,
            'risk' => $risk,
            'calc' => $calc,
            'facts' => $facts,
            'features' => $features,
            'comparables' => $comparables,
            'knowledge_ids' => array_map(fn ($k) => (int) $k->id, $knowledge),
            'model_used' => $result->model,
            'cost_usd' => $calls->cost !== null ? (float) $calls->cost : $result->costUsd,
            'tokens_in' => $calls->tin !== null ? (int) $calls->tin : $result->tokensIn,
            'tokens_out' => $calls->tout !== null ? (int) $calls->tout : $result->tokensOut,
            'latency_ms' => $calls->ms !== null ? (int) $calls->ms : $result->latencyMs,
            'input_hash' => hash('sha256', $user),
            'prompt' => $user,
        ];

        if (! $persist) {
            return $output;
        }

        return DB::transaction(function () use ($application, $userId, $asOf, $features, $facts, $factSources, $statement, $bureau, $options, $output) {
            $featureSetId = DB::table('credit_feature_sets')->insertGetId([
                'company_id' => $application->company_id,
                'loan_application_id' => $application->id,
                'feature_version' => FeatureBuilder::FEATURE_VERSION,
                'as_of_date' => $asOf,
                'features' => json_encode($features),
                'facts' => json_encode($facts),
                'fact_sources' => json_encode($factSources),
                'statement' => $statement === null ? null : json_encode($statement),
                'bureau' => $bureau === null ? null : json_encode($this->masker->mask($bureau)),
                'facts_verified' => isset($options['facts']),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $assessmentId = $this->storeVersion($application, [
                'kind' => 'ai',
                'feature_set_id' => $featureSetId,
                'prompt_version' => config('credit_ai.prompt_version'),
                'model_used' => $output['model_used'],
                'input_hash' => $output['input_hash'],
                'input_snapshot' => $output['prompt'],
                'raw_memo' => $output['raw_memo'],
                'structured' => json_encode($output['structured']),
                'risk' => json_encode($output['risk'] + ['calc' => $output['calc']]),
                'comparables' => json_encode($output['comparables']),
                'knowledge_ids' => json_encode($output['knowledge_ids']),
                'tokens_in' => $output['tokens_in'],
                'tokens_out' => $output['tokens_out'],
                'cost_usd' => $output['cost_usd'],
                'latency_ms' => $output['latency_ms'],
                'created_by' => $userId,
            ]);

            return $output + ['assessment_id' => $assessmentId, 'feature_set_id' => $featureSetId];
        });
    }

    /**
     * Store a new version and mirror it onto loan_applications.data for the
     * existing memo pages. Returns the new credit_assessments id.
     */
    public function storeVersion(LoanApplication $application, array $values): int
    {
        $version = (int) DB::table('credit_assessments')->where('loan_application_id', $application->id)->lockForUpdate()->max('version') + 1;

        $id = DB::table('credit_assessments')->insertGetId($values + [
            'company_id' => $application->company_id,
            'loan_application_id' => $application->id,
            'version' => $version,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $data = $application->data ?? [];
        $data['credit_assessment_memo'] = [
            'raw_memo' => $values['raw_memo'],
            'assessment_id' => $id,
            'version' => $version,
            'generated_at' => now()->toDateTimeString(),
        ];
        $application->forceFill(['data' => $data])->save();

        return $id;
    }

    private function statementAnalytics(array $data, array $documents, array $context): ?array
    {
        $exclude = (array) ($data['director_names'] ?? []);

        if (! empty($data['bank_statement_transactions'])) {
            return $this->analytics->analyze($data['bank_statement_transactions'], $exclude);
        }
        if (! empty($data['bank_statement_summary'])) {
            $summary = $data['bank_statement_summary'];

            return is_array($summary) ? $summary : (json_decode((string) $summary, true) ?: null);
        }

        $transactions = $this->documents->extractBankStatementTransactions($documents, $context);

        return empty($transactions) ? null : $this->analytics->analyze($transactions, $exclude);
    }

    /** Application data without the bulky parts the prompt does not need. */
    private function leanApplicationData(array $data): array
    {
        unset($data['bank_statement_transactions'], $data['bank_statement_summary']);
        foreach ($data['documents'] ?? [] as $i => $doc) {
            unset($data['documents'][$i]['extracted_text']);
        }
        $data['loan_files'] = array_map(fn ($f) => [
            'field_key' => $f['field_key'] ?? null,
            'description' => $f['description'] ?? null,
        ], (array) ($data['loan_files'] ?? []));

        return $data;
    }

    /** Documents worth reading for facts: not photos/IDs, not a statement already analysed. */
    private function documentsForFacts(array $documents, bool $statementDone): array
    {
        return array_values(array_filter($documents, function ($doc) use ($statementDone) {
            $label = strtolower((string) ($doc['label'] ?? ''));
            if (in_array($label, self::SKIP_FOR_FACTS, true)) {
                return false;
            }

            return ! ($statementDone && str_contains(str_replace('_', ' ', $label), 'bank statement'));
        }));
    }
}
