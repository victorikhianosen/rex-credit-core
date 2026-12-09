<?php

namespace App\Console\Commands;

use App\Services\Pos\ReservedTransferAccountService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncReservedTransferAccounts extends Command
{
    protected $signature = 'pos:sync-reserved-accounts {--company_id=}';

    protected $description = 'Initialize or sync the dedicated 1000 pay-with-transfer reserved accounts per company';

    public function handle(ReservedTransferAccountService $service): int
    {
        $companyIdOption = $this->option('company_id');

        $companyIds = $companyIdOption
            ? [(int) $companyIdOption]
            : DB::table('companies')->orderBy('id')->pluck('id')->map(fn($id) => (int) $id)->all();

        if (empty($companyIds)) {
            $this->warn('No companies found.');
            return self::SUCCESS;
        }

        foreach ($companyIds as $companyId) {
            $summary = $service->syncCompanyPool($companyId);

            $this->line(sprintf(
                'company=%d range=%d-%d created=%d updated=%d total=%d',
                $summary['company_id'],
                $summary['range_start'],
                $summary['range_end'],
                $summary['created'],
                $summary['updated'],
                $summary['total']
            ));
        }

        return self::SUCCESS;
    }
}

