<?php

namespace App\Console\Commands\CreditAi;

use App\Services\CreditAi\ModelTrainer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PromoteModelCommand extends Command
{
    protected $signature = 'credit:promote-model {id : credit_models id} {--force : Promote even if it does not beat the champion}';

    protected $description = 'Make a candidate risk model the champion';

    public function handle(ModelTrainer $trainer): int
    {
        $model = DB::table('credit_models')->where('id', (int) $this->argument('id'))->first();
        if (! $model || $model->kind !== 'logistic') {
            $this->error('No trained model with that id.');

            return self::FAILURE;
        }

        if (! $trainer->promoteIfBetter((int) $model->id, $model->company_id, (bool) $this->option('force'))) {
            $this->warn('Not promoted: it does not beat the champion by the required Gini margin (use --force to override).');

            return self::FAILURE;
        }
        $this->info("Model #{$model->id} is now champion.");

        return self::SUCCESS;
    }
}
