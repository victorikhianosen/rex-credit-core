<?php

namespace App\Jobs;

use App\Models\AccountGlMapping;
use App\Models\Savings;
use App\Models\SavingsProduct;
use App\Services\SavingsLedgerService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessCOTJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 3600;
    public int $tries   = 1;

    protected $companyId;
    protected $businessDate;

    public function __construct($companyId, $businessDate = null)
    {
        $this->companyId    = $companyId;
        $this->businessDate = $businessDate ?? now()->toDateString();
    }

    public function handle()
    {
        DB::reconnect();

        $businessDate   = Carbon::parse($this->businessDate);
        $monthEnd       = $businessDate->copy()->endOfMonth();

        if (!$businessDate->isSameDay($monthEnd)) {
            Log::info("ProcessCOTJob: skipped — not end of month", [
                'company_id'    => $this->companyId,
                'business_date' => $businessDate->toDateString(),
            ]);
            return;
        }

        $monthStart   = $businessDate->copy()->startOfMonth()->toDateString();
        $monthEndDate = $monthEnd->toDateString();
        $now          = $this->businessDate;
        $chunkSize    = 500;

        Log::info("ProcessCOTJob: started", [
            'company_id' => $this->companyId,
            'month'      => $businessDate->format('Y-m'),
        ]);

        $glMappings = AccountGlMapping::withoutGlobalScopes()
            ->where('product_type', 'savings')
            ->where('company_id', $this->companyId)
            ->get()
            ->keyBy('product_id');

        $savingsProducts = SavingsProduct::withoutGlobalScopes()
            ->where('company_id', $this->companyId)
            ->get(['id', 'cot_rate'])
            ->keyBy('id');

        $cotEligibleProductIds = $savingsProducts->filter(fn($p) => (float) $p->cot_rate > 0)->keys()->all();

        Savings::withoutGlobalScopes()
            ->where('status', '!=', 'Closed')
            ->where('company_id', $this->companyId)
            ->where(function ($q) use ($cotEligibleProductIds) {
                // Account-level rate explicitly set and > 0
                $q->where('cot_rate', '>', 0)
                  // OR no account-level override but product has a rate
                  ->orWhere(function ($q2) use ($cotEligibleProductIds) {
                      $q2->whereNull('cot_rate')
                         ->whereIn('savings_product_id', $cotEligibleProductIds);
                  });
                // Accounts with cot_rate = 0 are excluded (explicitly disabled)
            })
            ->orderBy('id')
            ->chunkById($chunkSize, function ($accounts) use (
                $glMappings, $savingsProducts, $monthStart, $monthEndDate, $now
            ) {
                DB::reconnect();

                $savingsIds = $accounts->pluck('id')->all();
                $batchRef   = 'COT-' . $now . '-' . uniqid();

                // Sum total outward transfer debits per savings account for the month.
                // Outward transfers are identified by 'Transfer to' in transaction_description.
                $outwardTotals = DB::table('savings_transactions')
                    ->selectRaw('savings_id, SUM(transaction_amount) as total_transferred')
                    ->whereIn('savings_id', $savingsIds)
                    ->where('transaction_type', 'debit')
                    ->where(function ($q) {
                        $q->where('category', 'outward_transfer')
                          ->orWhereNull('category')
                          ->orWhere('category','fund_received');
                    })
                    ->whereBetween('transaction_date', [$monthStart, $monthEndDate])
                    ->groupBy('savings_id')
                    ->pluck('total_transferred', 'savings_id');
                
     

                // Idempotency: skip accounts that already have a COT posting this month.
                $alreadyPosted = DB::table('savings_transactions')
                    ->whereIn('savings_id', $savingsIds)
                    ->where('transaction_description', 'like', 'COT Posting%')
                    ->whereBetween('transaction_date', [$monthStart, $monthEndDate])
                    ->pluck('savings_id')
                    ->flip()
                    ->all();

                $savingsEvents = [];

                foreach ($accounts as $savings) {
                    $cotBase = (float) ($outwardTotals[$savings->id] ?? 0);
                    if ($cotBase <= 0) continue;

                    if (isset($alreadyPosted[$savings->id])) continue;

                    $gl = $glMappings->get($savings->savings_product_id);
                    if (!$gl || empty($gl->control_gl)) continue;

                    $product = $savingsProducts->get($savings->savings_product_id);
                    // Account-level cot_rate takes priority; NULL means inherit from product
                    $cotRate = ($savings->cot_rate !== null)
                        ? (float) $savings->cot_rate
                        : (float) ($product->cot_rate ?? 0);
                    if ($cotRate <= 0) continue;

                    $cotAmount = round($cotBase * ($cotRate / 100), 2);
                    if ($cotAmount <= 0) continue;

                    $narration  = 'COT Posting - ' . $savings->account_number;
                    $hasBalance = (float) $savings->available_balance >= $cotAmount;

                    // When balance covers the COT → credit cot_income_gl.
                    // When balance is insufficient → credit fees_in_suspense_gl.
                    $secondLegGl = $hasBalance
                        ? ($gl->cot_income_gl ?? $gl->fees_in_suspense_gl)
                        : $gl->fees_in_suspense_gl;

                    if (empty($secondLegGl)) continue;

                    // dd(['savings'=>$savings->account_name, 'cotAmount' => $cotAmount, 'cotBase' => $cotBase, 'cotRate' => $cotRate, 'secondLegGl' => $secondLegGl]);

                    $savingsEvents[] = [
                        'borrower_id'      => $savings->borrower_id,
                        'savings_id'       => $savings->id,
                        'direction'        => 'debit',
                        'amount'           => $cotAmount,
                        'second_leg_coa_id'=> (int) $secondLegGl,
                        'transaction_date' => $now,
                        'description'      => 'COT Posting',
                        'narration'        => $narration,
                        'reference'        => $batchRef,
                        'company_id'       => $savings->company_id,
                        'branch_id'        => $savings->branch_id,
                        'link_id'          => $savings->id,
                        'link_type'        => 'savings',
                        'category'         => 'cot',
                        'data'             => [
                            'source'      => 'system',
                            'source_job'  => self::class,
                            'reason'      => 'monthly_cot',
                            'cot_base'    => $cotBase,
                            'cot_rate'    => $cotRate,
                        ],
                    ];

                     //show the account name, cot amount, cot base, cot rate and second leg gl in the logs for debugging
                    Log::info("ProcessCOTJob: prepared COT entry", [
                        'savings_id' => $savings->id,
                        'account_name' => $savings->account_name,
                        'cot_amount' => $cotAmount,
                        'cot_base' => $cotBase,
                        'cot_rate' => $cotRate,
                        'second_leg_gl' => $secondLegGl,
                    ]);

                }

                if (!empty($savingsEvents)) {
                    app(SavingsLedgerService::class)->postBatch($savingsEvents, [
                        'now'       => now()->toDateTimeString(),
                        'batch_ref' => $batchRef,
                    ]);

                    Log::info("ProcessCOTJob: posted " . count($savingsEvents) . " COT entries", [
                        'company_id' => $this->companyId,
                        'batch_ref'  => $batchRef,
                    ]);
                }
            });

        Log::info("ProcessCOTJob: completed", ['company_id' => $this->companyId]);
    }
}
