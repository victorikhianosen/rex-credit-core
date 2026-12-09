<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FactoryResetClearJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 1800;
    public int $tries   = 1;

    protected array $tables;
    protected int $companyId;
    protected string $businessDate;

    public function __construct(array $tables, int $companyId, string $businessDate)
    {
        $this->tables       = $tables;
        $this->companyId    = $companyId;
        $this->businessDate = $businessDate;
    }

    public function handle(): void
    {
        DB::reconnect();

        Log::info("FactoryResetClearJob: started for company_id={$this->companyId}", [
            'tables'        => count($this->tables),
            'business_date' => $this->businessDate,
        ]);

        DB::table('savings')->where('company_id', $this->companyId)->update([
            'available_balance' => 0,
            'ledger_balance'    => 0,
        ]);

        DB::table('companies')->where('id', $this->companyId)->update([
            'business_date' => $this->businessDate,
        ]);

        foreach ($this->tables as $table) {
            $deleted = DB::table($table)->where('company_id', $this->companyId)->delete();
            Log::info("FactoryResetClearJob: cleared {$deleted} rows from {$table} for company_id={$this->companyId}");
        }

        Log::info("FactoryResetClearJob: completed for company_id={$this->companyId}");
    }

    public function failed(\Throwable $e): void
    {
        Log::error("FactoryResetClearJob: failed for company_id={$this->companyId}", [
            'error' => $e->getMessage(),
            'file'  => $e->getFile(),
            'line'  => $e->getLine(),
        ]);
    }
}
