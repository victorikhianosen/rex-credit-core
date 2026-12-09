<?php

namespace App\Jobs;

use App\Models\AssetManagementType;
use App\Models\FixedAsset;
use App\Models\Branch;


use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Jobs\Concerns\NotifiesUserOnCompletion;

class ProcessFixedAssetsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, NotifiesUserOnCompletion;

    protected string $notifyType = 'fixed_assets';

    protected $rows;
    protected $companyId;
    protected $userId;

    public function __construct($rows, $companyId, $userId)
    {
        $this->rows = $rows;
        $this->companyId = $companyId;
        $this->userId = $userId;
    }

    public function handle()
    {
        $chunks = array_chunk($this->rows, 1000);

        $today    = business_date($this->companyId) ?? now()->format('Y-m-d');
        $branchId = Branch::where('home_branch_id', $this->companyId)->value('id');

        // Collect all unique asset type names from CSV
        $allAssetTypeNames = collect($this->rows)
            ->filter(fn($row) => count($row) >= 10)
            ->pluck(2)
            ->map(fn($name) => trim($name))
            ->filter(fn($name) => $name !== '')
            ->unique();

        // Auto-create any asset type that does not already exist in the DB
        foreach ($allAssetTypeNames as $typeName) {
            AssetManagementType::firstOrCreate(
                ['name' => $typeName, 'company_id' => $this->companyId],
                ['category' => $typeName, 'branch_id' => $branchId, 'gl_configuration' => null]
            );
        }

        // Reload asset type map (now guaranteed to have all types)
        $assetTypeConfigs = AssetManagementType::where('company_id', $this->companyId)
            ->get(['name', 'gl_configuration'])
            ->mapWithKeys(function ($type) {
                $config = is_string($type->gl_configuration)
                    ? json_decode($type->gl_configuration, true)
                    : $type->gl_configuration;
                return [strtolower(trim($type->name)) => $config ?? []];
            });

        Log::info('ProcessFixedAssetsJob: asset types loaded', ['types' => $assetTypeConfigs->keys()->all()]);

        if (!empty($chunks)) {
            foreach ($chunks as $chunk) {

                $insertBatch = [];

                foreach ($chunk as $row) {

                    if (count($row) < 10) {
                        continue;
                    }

                    // CSV columns (header removed by controller):
                    // 0: Date Acquired | 1: Name | 2: Asset Type | 3: Book Value (unused)
                    // 4: Original Book Value | 5: Depreciation Rate (ignored, calculated from lifespan) | 6: Depreciation Frequency
                    // 7: Accumulated Depreciation | 8: Net Book Value | 9: Status | 10: Serial | 11: Branch | 12: Lifespan (years)
                    $dateAcquiredStr  = $row[0];
                    $name             = trim($row[1] ?? '');
                    $assetType        = trim($row[2] ?? '');

                    if ($name === '' || $assetType === '') {
                        continue;
                    }

                    $originalValueStr = $row[4];
                    $rateStr          = $row[5];
                    $frequency        = $row[6];
                    $accDepStr        = $row[7];
                    $netBookValueStr  = $row[8];
                    $status           = $row[9];
                    $serial           = $row[10] ?? null;
                    $branchName       = $row[11] ?? null;
                    $lifeSpan         = $row[12] ?? null;

                    // Lifespan is required — abort the entire import if any row is missing it
                    $lifeSpanInt = (int) trim($lifeSpan ?? '');
                    // dd($lifeSpanInt);
                    if ($lifeSpanInt <= 0) {
                        throw new \RuntimeException("Import aborted: row '{$name}' (asset type: {$assetType}) is missing a valid lifespan. Please fix the CSV and re-upload.");
                    }

                    // Clean numeric fields
                    $originalValue = floatval(str_replace(',', '', $originalValueStr));
                    $accDep        = floatval(str_replace(',', '', $accDepStr));
                    $netBookValue  = floatval(str_replace(',', '', $netBookValueStr));

                    // Calculate monthly rate from lifespan in years (3 decimal places) — ignore CSV rate column
                    // Formula: (1 / (lifeSpanYears * 12)) * 100
                    // $bookValue cancels algebraically when scrapValue=0, so avoid the division to prevent div-by-zero
                    $rate = round(100 / ($lifeSpanInt * 12), 3);
                    // dd($rate);

                    // Parse date from CSV (e.g. "Tuesday, July 30, 2024")
                    try {
                        $dateAcquired = Carbon::parse($dateAcquiredStr)->format('Y-m-d');
                    } catch (\Exception $e) {
                        $dateAcquired = business_date($this->companyId) ?? now()->format('Y-m-d');
                    }


                    $glConfig = $assetTypeConfigs->get(strtolower(trim($assetType))) ?? [];

                    // Use the accumulated depreciation from the CSV as-is.
                    // The opening entry is dated at $today (the EOD/business date of import)
                    // so the monthly depreciation job knows to start counting from this date,
                    // not from the original acquisition date.
                    $importedAccDep   = $accDep;
                    $importedNBV      = $originalValue - $accDep;

                    // Stamp opening_balance at end of previous month so the depreciation
                    // job sees a full elapsed period and runs for the current month.
                    $openingBalanceDate = Carbon::parse($today)->subMonthNoOverflow()->endOfMonth()->format('Y-m-d');
                    $monthlyDepreciationAmount = round($originalValue * ($rate / 100), 3);


                    $deprJson = json_encode([]);
                    if ($importedAccDep > 0) {
                        $deprJson = json_encode([
                            [
                                'date'   => $openingBalanceDate,
                                'value'  => $importedAccDep,
                                'amount' => $monthlyDepreciationAmount,
                                'type'   => 'opening_balance',
                                'note'   => 'Historical depreciation from CSV import',
                            ]
                        ]);
                    }

                    // Prepare row for bulk insert
                    $insertBatch[] = [
                        'company_id' => $this->companyId,
                        'branch_id'  => $branchId,
                        'bank_account_id' => $glConfig['asset_gl'] ?? null,
                        'name'       => $name,
                        'asset_type' => $assetType,

                        'date'       => $dateAcquired,
                        'book_value' => $originalValue,   // original cost — base for rate-based depreciation
                        'original_value' => $originalValue,
                        'depreciate_rate' => $rate,
                        'lifespan' => $lifeSpanInt,
                        'depreciation_frequency' => strtolower($frequency),

                        'accumulated_depreciation' => $importedAccDep,
                        'net_book_value'           => $importedNBV,
                        'status'                   => strtolower($status) ?: 'active',

                        'serial_number' => $serial,

                        'gl_configuration' => json_encode($glConfig),

                        'depreciation_value_over_time' => $deprJson,

                        'is_purchased_or_opening_value' => 1,
                        'asset_sold' => 0,

                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                // BULK INSERT + JOURNAL POSTING
                if (!empty($insertBatch)) {
                    // Record the max ID before insert so we can reliably find our new rows
                    $maxIdBefore = DB::table('assets')->max('id') ?? 0;

                    DB::table('assets')->insert($insertBatch);
                    Log::info("Batch Import of Fixed Asset Completed # " . count($insertBatch));

                    // No journal entries posted for CSV imports — purchases were already posted before.
                    // Only depreciation going forward will be handled by the depreciation job.

                    $this->notifyUser("Batch posting completed successfully!", count($insertBatch), 0);
                }
            }
        }
    }

}
