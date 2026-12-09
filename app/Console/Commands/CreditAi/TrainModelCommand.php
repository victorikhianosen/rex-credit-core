<?php

namespace App\Console\Commands\CreditAi;

use App\Services\CreditAi\ModelTrainer;
use Illuminate\Console\Command;

class TrainModelCommand extends Command
{
    protected $signature = 'credit:train-model
                            {--company= : Train on one company (default: all companies, global model)}
                            {--promote : Make it champion if it beats the current one out of time}';

    protected $description = 'Train the statistical risk model on matured loans and report out-of-time performance';

    public function handle(ModelTrainer $trainer): int
    {
        $result = $trainer->train($this->option('company') ? (int) $this->option('company') : null, (bool) $this->option('promote'));
        if (! $result['ok']) {
            $this->warn($result['message']);

            return self::FAILURE;
        }

        $m = $result['metrics'];
        $this->info("Model #{$result['model_id']}: {$result['message']}");
        $this->table(['Rows', 'Bads', 'Test rows', 'OOT Gini', 'Scorecard OOT Gini', 'KS', 'Brier'], [[
            $m['rows'], $m['bads'], $m['test_rows'], $m['oot_gini'], $m['scorecard_oot_gini'], $m['oot_ks'], $m['oot_brier'],
        ]]);
        foreach ($result['warnings'] as $warning) {
            $this->warn($warning);
        }

        return self::SUCCESS;
    }
}
