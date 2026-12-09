<?php

namespace App\Console\Commands;

use App\Services\Pos\ReservedTransferAccountService;
use Illuminate\Console\Command;

class ExpireReservedTransferAccounts extends Command
{
    protected $signature = 'pos:expire-reserved-accounts';

    protected $description = 'Expire pay-with-transfer reserved accounts that have passed their reservation window';

    public function handle(ReservedTransferAccountService $service): int
    {
        $expiredCount = $service->expireStaleReservations();
        $this->info('Expired reservations: ' . $expiredCount);

        return self::SUCCESS;
    }
}

