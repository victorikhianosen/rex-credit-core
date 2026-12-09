<?php

namespace App\Console\Commands\CreditAi;

use App\Services\CreditAi\FineTuneExporter;
use Illuminate\Console\Command;

class ExportFineTuneCommand extends Command
{
    protected $signature = 'credit:export-finetune {path : Output .jsonl file} {--company=} {--min-rating=4}';

    protected $description = 'Export officer-approved memos as chat JSONL for fine-tuning the memo writer';

    public function handle(FineTuneExporter $exporter): int
    {
        $lines = $exporter->export((string) $this->argument('path'), $this->option('company') ? (int) $this->option('company') : null, (int) $this->option('min-rating'));
        $this->info("Wrote {$lines} example(s) to {$this->argument('path')}.");

        return self::SUCCESS;
    }
}
