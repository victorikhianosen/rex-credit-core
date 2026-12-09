<?php

namespace App\Services\CreditAi;

use App\Models\LoanApplication;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Scores a model on a task over the evaluation set (credit_eval_cases:
 * applications whose facts an officer verified). The result feeds
 * ModelRouter, so routing follows measured outcome and cost.
 *
 * fact_extraction — share of verified facts the model extracted correctly
 *                   (numbers within 1%, text case-insensitively, lists by size)
 * memo            — run on the verified facts; points for: stating the
 *                   system recommendation (40), carrying every policy
 *                   condition into the conditions precedent (30), valid
 *                   structured block (20), quoting the loan amount (10)
 *
 * Nothing is persisted on the applications; only credit_eval_runs and the
 * call log are written.
 */
final class EvaluationService
{
    public function __construct(private MemoPipeline $pipeline, private FactExtractor $extractor)
    {
    }

    /** @return array{run_id: int, score: float, avg_cost_usd: ?float, cases: int, details: array} */
    public function evaluate(string $task, string $model, ?int $limit = null): array
    {
        if (! in_array($task, ['fact_extraction', 'memo'], true)) {
            throw new \InvalidArgumentException("Task \"{$task}\" has no evaluation; use fact_extraction or memo.");
        }

        $cases = DB::table('credit_eval_cases')->where('active', true)->orderByDesc('id')->when($limit, fn ($q, $n) => $q->limit($n))->get();

        $runId = DB::table('credit_eval_runs')->insertGetId([
            'task' => $task, 'model' => $model, 'prompt_version' => config('credit_ai.prompt_version'),
            'cases' => 0, 'score' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $details = [];
        foreach ($cases as $case) {
            $application = LoanApplication::withoutGlobalScopes()->find($case->loan_application_id);
            if (! $application) {
                continue;
            }
            $expected = json_decode((string) $case->expected_facts, true) ?: [];
            $stored = DB::table('credit_feature_sets')->where('loan_application_id', $application->id)->orderByDesc('id')->first(['statement', 'bureau']);

            try {
                $result = $this->pipeline->run($application, null, [
                    'persist' => false,
                    'eval_run_id' => $runId,
                    'models' => [$task => [$model]],
                    'bureau' => $stored && $stored->bureau ? json_decode($stored->bureau, true) : null,
                    'statement' => $stored && $stored->statement ? json_decode($stored->statement, true) : null,
                ] + ($task === 'memo' ? ['facts' => $expected] : ['facts_only' => true]));

                $score = $task === 'fact_extraction'
                    ? $this->factScore($expected, $result['facts'])
                    : $this->memoScore($result);
                $details[] = ['loan_application_id' => $application->id, 'score' => $score];
            } catch (\Throwable $e) {
                Log::warning('Credit AI evaluation case failed', ['run_id' => $runId, 'loan_application_id' => $application->id, 'error' => $e->getMessage()]);
                $details[] = ['loan_application_id' => $application->id, 'score' => 0, 'error' => mb_substr($e->getMessage(), 0, 300)];
            }
        }

        $scored = array_column($details, 'score');
        $score = $scored ? round(array_sum($scored) / count($scored), 2) : 0.0;
        $avgCost = DB::table('credit_ai_calls')->where('eval_run_id', $runId)->where('task', $task)->avg('cost_usd');

        DB::table('credit_eval_runs')->where('id', $runId)->update([
            'cases' => count($details),
            'score' => $score,
            'avg_cost_usd' => $avgCost === null ? null : round((float) $avgCost, 5),
            'details' => json_encode($details),
            'updated_at' => now(),
        ]);

        return ['run_id' => $runId, 'score' => $score, 'avg_cost_usd' => $avgCost === null ? null : (float) $avgCost, 'cases' => count($details), 'details' => $details];
    }

    /** % of verified (non-empty) facts extracted correctly. */
    public function factScore(array $expected, array $actual): float
    {
        $expected = $this->extractor->normalise($expected);
        $actual = $this->extractor->normalise($actual);
        $checked = $correct = 0;

        foreach (FactExtractor::FACTS as $key => [$type]) {
            $want = $expected[$key] ?? null;
            if ($want === null || $want === []) {
                continue;
            }
            $checked++;
            $got = $actual[$key] ?? null;
            $correct += match ($type) {
                'number', 'integer' => $got !== null && abs($got - $want) <= max(1.0, abs($want) * 0.01) ? 1 : 0,
                'boolean' => $got === $want ? 1 : 0,
                'list' => is_array($got) && count($got) === count($want) ? 1 : 0,
                default => is_string($got) && mb_strtolower(trim($got)) === mb_strtolower(trim((string) $want)) ? 1 : 0,
            };
        }

        return $checked ? round($correct / $checked * 100, 2) : 0.0;
    }

    public function memoScore(array $result): float
    {
        $memo = mb_strtolower($result['raw_memo']);
        $risk = $result['risk'];
        $score = 0.0;

        if (str_contains($memo, mb_strtolower($risk['recommendation']))
            && (($result['structured']['recommendation'] ?? null) === null || $result['structured']['recommendation'] === $risk['recommendation'])) {
            $score += 40;
        }

        $conditions = $risk['conditions'];
        if (empty($conditions)) {
            $score += 30;
        } else {
            $carried = (array) ($result['structured']['conditions_precedent'] ?? []);
            $hits = 0;
            foreach ($conditions as $condition) {
                $words = array_filter(explode(' ', mb_strtolower(preg_replace('/[^\p{L}\p{N} ]/u', '', $condition))), fn ($w) => mb_strlen($w) > 3);
                $haystack = mb_strtolower(implode(' ', $carried)).' '.$memo;
                // Compare stems so "provide" matches "provided".
                $found = array_filter($words, fn ($w) => str_contains($haystack, mb_substr($w, 0, 5)));
                $hits += count($words) && count($found) / count($words) >= 0.6 ? 1 : 0;
            }
            $score += 30 * $hits / count($conditions);
        }

        if (is_array($result['structured']) && isset($result['structured']['recommendation'], $result['structured']['conditions_precedent'])) {
            $score += 20;
        }

        $loan = $result['calc']['loan_amount'] ?? null;
        if ($loan && (str_contains($result['raw_memo'], number_format($loan)) || str_contains($result['raw_memo'], number_format($loan, 2)))) {
            $score += 10;
        }

        return round($score, 2);
    }
}
