<?php

namespace App\Services\CreditAi;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Which models to try for a task, in order.
 *
 * "fixed" uses the configured list. "best_value" ranks every model that has a
 * recent evaluation run for the task (credit_eval_runs, written by
 * credit:evaluate) by   score − cost_penalty_per_usd × average cost per call,
 * drops those under min_score, and puts them first; configured models without
 * enough evaluation follow in their configured order as fallbacks.
 *
 * So as evaluation data accumulates, each task drifts to the model that gives
 * the best outcome for its cost — without a code change.
 */
final class ModelRouter
{
    /** @return list<string> */
    public function modelsFor(string $task): array
    {
        $configured = array_values(array_filter((array) config("credit_ai.tasks.{$task}.models", [])));

        if (config('credit_ai.routing.strategy') !== 'best_value') {
            return $configured;
        }

        $ranked = array_keys($this->ranking($task));

        return array_values(array_unique(array_merge($ranked, $configured)));
    }

    /**
     * Ranked models for a task with their adjusted score, best first.
     *
     * @return array<string, array{score: float, avg_cost_usd: float|null, adjusted: float, cases: int, run_id: int}>
     */
    public function ranking(string $task): array
    {
        if (! Schema::hasTable('credit_eval_runs')) {
            return [];
        }

        $minCases = (int) config('credit_ai.routing.min_eval_cases', 5);
        $minScore = (float) config('credit_ai.routing.min_score', 70);
        $penalty = (float) config('credit_ai.routing.cost_penalty_per_usd', 20);
        $since = now()->subDays((int) config('credit_ai.routing.eval_max_age_days', 90));

        $latest = DB::table('credit_eval_runs')
            ->where('task', $task)
            ->where('created_at', '>=', $since)
            ->where('cases', '>=', $minCases)
            ->orderByDesc('id')
            ->get()
            ->unique('model');

        $ranking = [];
        foreach ($latest as $run) {
            if ((float) $run->score < $minScore) {
                continue;
            }
            $cost = $run->avg_cost_usd === null ? null : (float) $run->avg_cost_usd;
            $ranking[$run->model] = [
                'score' => (float) $run->score,
                'avg_cost_usd' => $cost,
                'adjusted' => round((float) $run->score - $penalty * ($cost ?? 0), 4),
                'cases' => (int) $run->cases,
                'run_id' => (int) $run->id,
            ];
        }

        uasort($ranking, fn ($a, $b) => $b['adjusted'] <=> $a['adjusted']);

        return $ranking;
    }
}
