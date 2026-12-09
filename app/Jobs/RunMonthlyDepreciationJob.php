<?php

namespace App\Jobs;

use App\Models\FixedAsset;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RunMonthlyDepreciationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 3600;
    public int $tries   = 1;

    protected int $companyId;

    public function __construct(int $companyId)
    {
        $this->companyId = $companyId;
    }

    public function handle(): void
    {
        DB::reconnect();

        $today        = business_date($this->companyId) ?? Carbon::now()->format('Y-m-d');
        $businessDate = Carbon::parse($today);
        $isMonthEnd   = $businessDate->isSameDay($businessDate->copy()->endOfMonth());
        $isYearEnd    = $businessDate->month === 12 && $isMonthEnd;

        // Which frequencies are eligible to run today?
        $eligibleFrequencies = ['daily'];
        if ($isMonthEnd) {
            $eligibleFrequencies[] = 'monthly';
        }
        if ($isYearEnd) {
            $eligibleFrequencies[] = 'yearly';
        }

        Log::info("RunMonthlyDepreciationJob: started", [
            'company_id'           => $this->companyId,
            'business_date'        => $today,
            'eligible_frequencies' => $eligibleFrequencies,
        ]);

        // Period date: end-of-month for monthly/yearly, today for daily
        $periodDate = $isMonthEnd
            ? $businessDate->copy()->endOfMonth()->format('Y-m-d')
            : $today;

        $assets = FixedAsset::where('company_id', $this->companyId)
            ->where('asset_sold', 0)
            ->where('book_value', '>', 0)
            ->where(function ($q) use ($eligibleFrequencies) {
                $q->whereIn('depreciation_frequency', $eligibleFrequencies);
                // NULL or empty frequency defaults to monthly
                if (in_array('monthly', $eligibleFrequencies)) {
                    $q->orWhereNull('depreciation_frequency')
                      ->orWhere('depreciation_frequency', '');
                }
            })
            ->whereNotIn('status', ['liquidated', 'disposed', 'sold', 'fully_depreciated'])
            ->get();

        if ($assets->isEmpty()) {
            Log::info("RunMonthlyDepreciationJob: no eligible assets", ['company_id' => $this->companyId]);
            return;
        }

        // Load asset type GL configs as fallback (keyed by lowercase name)
        $assetTypeGlConfigs = \App\Models\AssetManagementType::where('company_id', $this->companyId)
            ->get(['name', 'gl_configuration'])
            ->mapWithKeys(function ($type) {
                $config = is_string($type->gl_configuration)
                    ? json_decode($type->gl_configuration, true)
                    : $type->gl_configuration;
                return [strtolower(trim($type->name)) => $config ?? []];
            });

        // Idempotency: already-posted asset IDs for this period
        $alreadyPosted = DB::table('journals')
            ->where('company_id', $this->companyId)
            ->where('link_type', 'FixedAsset')
            ->where('journal_date', $periodDate)
            ->where('type', 'debit')
            ->pluck('link_id')
            ->flip();

        $journalRows  = [];
        $assetsToSave = [];

        foreach ($assets as $asset) {
            try {
                // Idempotency check
                if (isset($alreadyPosted[$asset->id])) {
                    Log::info("RunMonthlyDepreciationJob: already posted for Asset #{$asset->id} on {$periodDate}. Skipping.");
                    continue;
                }

                // GL config: asset's own config first, fall back to type config
                $glConfig = !empty($asset->gl_configuration)
                    ? $asset->gl_configuration
                    : ($assetTypeGlConfigs->get(strtolower(trim($asset->asset_type))) ?? []);

                $depreciationExpenseGL = $glConfig['depreciation_expense_gl'] ?? null;
                $accumulatedDepGL      = $glConfig['accumulated_depreciation_gl'] ?? null;

                if (!$depreciationExpenseGL || !$accumulatedDepGL) {
                    Log::warning("RunMonthlyDepreciationJob: Asset #{$asset->id} missing GL config. Skipping.");
                    continue;
                }

                $bookValue        = (float) $asset->book_value;
                $scrapValue       = (float) ($asset->scrap_value ?? 0);
                $depreciableAmt   = $bookValue - $scrapValue;
                $prevAccumulated  = (float) ($asset->accumulated_depreciation ?? 0);

                // Cap: accumulated can never exceed depreciable amount (book_value - scrap_value)
                if ($prevAccumulated >= $depreciableAmt) {
                    Log::info("RunMonthlyDepreciationJob: Asset #{$asset->id} fully depreciated. Marking status.");
                    $asset->status = 'fully_depreciated';
                    $asset->save();
                    continue;
                }

                // Derive period depreciation amount
                $depreciationData = $asset->depreciation_value_over_time ?? [];
                $lastEntry        = !empty($depreciationData) ? end($depreciationData) : null;
                $periodAmount     = (float) ($lastEntry['amount'] ?? 0);

                if ($periodAmount <= 0) {
                    $periodAmount = $asset->lifespan > 0
                        ? round($depreciableAmt / $asset->lifespan, 2)
                        : round($bookValue * (((float) $asset->depreciate_rate) / 100), 2);
                }

                // Cap to remaining depreciable amount — never go below scrap_value
                $remaining        = $depreciableAmt - $prevAccumulated;
                $thisDepreciation = min($periodAmount, $remaining);

                if ($thisDepreciation <= 0) {
                    Log::info("RunMonthlyDepreciationJob: Asset #{$asset->id} has zero depreciation due.");
                    continue;
                }

                $newAccumulated = $prevAccumulated + $thisDepreciation;
                $newNbv         = max($bookValue - $newAccumulated, $scrapValue);

                // Append to depreciation_value_over_time
                $depreciationData[] = [
                    'date'   => $periodDate,
                    'value'  => round($newAccumulated, 2),
                    'amount' => round($thisDepreciation, 2),
                ];

                $asset->accumulated_depreciation     = round($newAccumulated, 2);
                $asset->net_book_value               = round($newNbv, 2);
                $asset->depreciation_value_over_time = $depreciationData;

                if ($newAccumulated >= $depreciableAmt) {
                    $asset->status = 'fully_depreciated';
                }

                $assetsToSave[] = $asset;

                $narration = "Depreciation for Asset #{$asset->id} ({$asset->name}) — {$periodDate}";

                $journalRows[] = [
                    'debit_amount'  => $thisDepreciation,
                    'credit_amount' => 0,
                    'coa_id'        => $depreciationExpenseGL,
                    'narration'     => $narration,
                    'journal_date'  => $periodDate,
                    'description'   => $narration,
                    'link_id'       => $asset->id,
                    'link_type'     => 'FixedAsset',
                    'company_id'    => $asset->company_id,
                    'branch_id'     => $asset->branch_id,
                    'status'        => 'approved',
                    'type'          => 'debit',
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ];

                $journalRows[] = [
                    'debit_amount'  => 0,
                    'credit_amount' => $thisDepreciation,
                    'coa_id'        => $accumulatedDepGL,
                    'narration'     => $narration,
                    'journal_date'  => $periodDate,
                    'description'   => $narration,
                    'link_id'       => $asset->id,
                    'link_type'     => 'FixedAsset',
                    'company_id'    => $asset->company_id,
                    'branch_id'     => $asset->branch_id,
                    'status'        => 'approved',
                    'type'          => 'credit',
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ];

                Log::info("RunMonthlyDepreciationJob: Asset #{$asset->id} queued", [
                    'amount'      => $thisDepreciation,
                    'accumulated' => $newAccumulated,
                    'nbv'         => $newNbv,
                    'status'      => $asset->status,
                ]);

            } catch (\Throwable $e) {
                Log::error("RunMonthlyDepreciationJob: Asset #{$asset->id} failed — " . $e->getMessage());
                continue;
            }
        }

        // Post journals first, then save assets
        if (!empty($journalRows)) {
            foreach (array_chunk($journalRows, 1000) as $chunk) {
                PostJournalEntriesJob::dispatchSync(
                    $chunk,
                    true,
                    (int) $this->companyId,
                    (string) $periodDate,
                    'FA'
                );
            }
            Log::info("RunMonthlyDepreciationJob: posted " . count($journalRows) . " journal rows.");
        }

        // Persist asset updates after journals are confirmed
        foreach ($assetsToSave as $asset) {
            $asset->save();
        }

        Log::info("RunMonthlyDepreciationJob: completed", [
            'company_id'     => $this->companyId,
            'assets_updated' => count($assetsToSave),
            'journal_rows'   => count($journalRows),
        ]);
    }

    public function failed(\Throwable $e): void
    {
        Log::error("RunMonthlyDepreciationJob: job failed", [
            'company_id' => $this->companyId,
            'error'      => $e->getMessage(),
        ]);
    }
}
