<?php

namespace Database\Seeders\Setup;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class CompanySetupSeeder
{
    public function run(int $companyId, int $branchId): bool
    {
        $already = DB::table('companies')
            ->where('id', $companyId)
            ->whereNotNull('setup_seeded_at')
            ->exists();

        if ($already) {
            return true;
        }

        try {
            DB::transaction(function () use ($companyId, $branchId) {
                (new CashFlowTypeSeeder())->run();
                (new AccountTypeMainSeeder())->run();
                (new AccountTypeSeeder())->run();
                (new ChartOfAccountsSeeder())->run($companyId, $branchId);
                (new AccountTierChecklistSeeder())->run($companyId);
                (new SavingsProductSeeder())->run($companyId, $branchId);
                (new LoanProductSeeder())->run($companyId, $branchId);
                (new AccountGlMappingSeeder())->run($companyId, $branchId);
            });

            DB::table('companies')
                ->where('id', $companyId)
                ->update(['setup_seeded_at' => now()]);

            return true;
        } catch (Throwable $e) {
            Log::error('CompanySetupSeeder failed', [
                'company_id' => $companyId,
                'branch_id'  => $branchId,
                'error'      => $e->getMessage(),
                'trace'      => $e->getTraceAsString(),
            ]);

            return false;
        }
    }
}
