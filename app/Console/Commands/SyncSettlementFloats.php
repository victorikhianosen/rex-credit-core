<?php

namespace App\Console\Commands;

use App\Models\SettlementFloat;
use App\Services\SettlementFloatService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SyncSettlementFloats extends Command
{
    protected $signature = 'settlement-float:sync';
    protected $description = 'Lower tracked provider float balances by new outward transfers and send low-balance alerts.';

    public function handle(SettlementFloatService $service): int
    {
        foreach (SettlementFloat::all() as $float) {
            try {
                $stats = $service->sync($float);
                if (array_sum($stats) > 0) {
                    $this->line("{$float->provider} (company {$float->company_id}): " . json_encode($stats));
                }
            } catch (\Throwable $e) {
                Log::error('SyncSettlementFloats: sync failed', [
                    'settlement_float_id' => $float->id,
                    'error'               => $e->getMessage(),
                ]);
                $this->error("Float {$float->id}: {$e->getMessage()}");
            }
        }

        return self::SUCCESS;
    }
}
