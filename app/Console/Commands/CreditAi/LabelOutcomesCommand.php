<?php

namespace App\Console\Commands\CreditAi;

use App\Services\CreditAi\OutcomeLabeller;
use Illuminate\Console\Command;

class LabelOutcomesCommand extends Command
{
    protected $signature = 'credit:label-outcomes {--company= : Only this company}';

    protected $description = 'Label each loan application good / bad / immature from repayment history (runs nightly)';

    public function handle(OutcomeLabeller $labeller): int
    {
        $stats = $labeller->run($this->option('company') ? (int) $this->option('company') : null);
        $this->info("Labelled {$stats['labelled']} application(s): {$stats['mature']} mature, {$stats['bad']} bad.");

        return self::SUCCESS;
    }
}
