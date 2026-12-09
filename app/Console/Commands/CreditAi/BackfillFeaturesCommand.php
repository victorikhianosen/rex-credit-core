<?php

namespace App\Console\Commands\CreditAi;

use App\Services\CreditAi\FeatureBackfill;
use Illuminate\Console\Command;

class BackfillFeaturesCommand extends Command
{
    protected $signature = 'credit:backfill-features
                            {--company= : Only this company}
                            {--all-applications : Include applications that never became loans}';

    protected $description = 'Build feature sets for past applications (no LLM calls) so the model can learn from history';

    public function handle(FeatureBackfill $backfill): int
    {
        $stats = $backfill->run($this->option('company') ? (int) $this->option('company') : null, ! $this->option('all-applications'));
        $this->info("Built {$stats['built']} feature set(s); skipped {$stats['skipped']}.");

        return self::SUCCESS;
    }
}
