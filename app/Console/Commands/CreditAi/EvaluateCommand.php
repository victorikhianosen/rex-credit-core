<?php

namespace App\Console\Commands\CreditAi;

use App\Services\CreditAi\EvaluationService;
use App\Services\CreditAi\ModelRouter;
use Illuminate\Console\Command;

class EvaluateCommand extends Command
{
    protected $signature = 'credit:evaluate
                            {task : fact_extraction or memo}
                            {--model=* : OpenRouter model id(s) to evaluate, e.g. --model=openai/gpt-4o --model=anthropic/claude-sonnet-4}
                            {--limit= : Evaluate on at most this many cases}';

    protected $description = 'Score candidate models on the verified evaluation set; routing then favours the best outcome for the cost';

    public function handle(EvaluationService $evaluation, ModelRouter $router): int
    {
        $task = (string) $this->argument('task');
        $models = (array) $this->option('model') ?: (array) config("credit_ai.tasks.{$task}.models");

        $rows = [];
        foreach ($models as $model) {
            $this->line("Evaluating {$model} on {$task}…");
            $r = $evaluation->evaluate($task, $model, $this->option('limit') ? (int) $this->option('limit') : null);
            $rows[] = [$model, $r['cases'], $r['score'], $r['avg_cost_usd'] === null ? '-' : '$'.number_format($r['avg_cost_usd'], 4)];
        }
        $this->table(['Model', 'Cases', 'Score (0–100)', 'Avg cost / call'], $rows);

        $this->info('Routing order for '.$task.' is now: '.implode(' → ', $router->modelsFor($task)));

        return self::SUCCESS;
    }
}
