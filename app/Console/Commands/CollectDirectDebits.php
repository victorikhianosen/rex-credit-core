<?php

namespace App\Console\Commands;

use App\Services\DirectDebit\CollectionService;
use Illuminate\Console\Command;

/** Asks the direct-debit scheme for what customers' wallets are short of, and picks up the answers. */
class CollectDirectDebits extends Command
{
    protected $signature = 'directdebit:collect {--sweep-only : only check collections already requested}';

    protected $description = 'Request direct-debit collections for due installments and settle the ones that have answered';

    public function handle(CollectionService $collections): int
    {
        $requested = $this->option('sweep-only') ? 0 : $collections->requestDue();
        $checked = $collections->sweepPending();

        $this->info("Requested {$requested}, checked {$checked}.");

        return self::SUCCESS;
    }
}
