<?php

namespace App\Console\Commands;

use App\Services\Approvals\ApprovalGate;
use Illuminate\Console\Command;

class ExpireStaleApprovals extends Command
{
    protected $signature = 'approvals:expire-stale';

    protected $description = 'Expire maker–checker pending actions whose TTL has elapsed without a decision';

    public function handle(ApprovalGate $gate): int
    {
        $count = $gate->expireStale();
        $this->info("Expired {$count} stale pending action(s).");

        return self::SUCCESS;
    }
}
