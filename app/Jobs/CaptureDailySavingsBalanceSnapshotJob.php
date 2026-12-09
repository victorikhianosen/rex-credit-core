<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CaptureDailySavingsBalanceSnapshotJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 3600;
    public int $tries   = 3;

    protected string $businessDate;
    protected ?int $companyId;

    public function __construct(string $businessDate, ?int $companyId = null)
    {
        $this->businessDate = $businessDate;
        $this->companyId = $companyId;
    }

    public function handle(): void
    {
        DB::disableQueryLog();
        Log::info("CaptureDailySavingsBalanceSnapshotJob: started", ["company_id" => $this->companyId, "date" => $this->businessDate]);

        $query = DB::table('savings')->select('id');
        if ($this->companyId) {
            $query->where('company_id', $this->companyId);
        }

        $query->orderBy('id')->chunkById(2000, function ($savings) {

            $ids = $savings->pluck('id')->values()->all();
            if (empty($ids)) {
                return;
            }

            $balanceMap = DB::table('savings')
                ->whereIn('id', $ids)
                ->select(['id', 'company_id', 'available_balance', 'ledger_balance'])
                ->get()
                ->keyBy('id');

            $maxEffective = DB::table('savings_transactions')
                ->select('savings_id', DB::raw('MAX(effective_at) as max_eff'))
                ->whereIn('savings_id', $ids)
                ->whereDate('effective_at', '<=', $this->businessDate)
                ->groupBy('savings_id');

            $maxRows = DB::table('savings_transactions as st2')
                ->joinSub($maxEffective, 'me', function ($join) {
                    $join->on('st2.savings_id', '=', 'me.savings_id')
                        ->on('st2.effective_at', '=', 'me.max_eff');
                })
                ->whereIn('st2.savings_id', $ids)
                ->select('st2.savings_id', DB::raw('MAX(st2.id) as max_id'))
                ->groupBy('st2.savings_id');

            $closingRows = DB::table('savings_transactions as st')
                ->joinSub($maxRows, 'mx', function ($join) {
                    $join->on('st.savings_id', '=', 'mx.savings_id')
                        ->on('st.id', '=', 'mx.max_id');
                })
                ->whereIn('st.savings_id', $ids)
                ->select('st.savings_id', 'st.balance_after')
                ->get()
                ->keyBy('savings_id');

            $dailySums = DB::table('savings_transactions')
                ->select('savings_id')
                ->selectRaw('SUM(CASE WHEN amount_signed >= 0 THEN amount_signed ELSE 0 END) as credits_total')
                ->selectRaw('SUM(CASE WHEN amount_signed < 0 THEN ABS(amount_signed) ELSE 0 END) as debits_total')
                ->whereIn('savings_id', $ids)
                ->whereDate('effective_at', '=', $this->businessDate)
                ->groupBy('savings_id')
                ->get()
                ->keyBy('savings_id');

            $now = now();
            $rows = [];
            foreach ($ids as $sid) {
                $closing = isset($closingRows[$sid]) ? (float)$closingRows[$sid]->balance_after : 0.0;
                $credits = isset($dailySums[$sid]) ? (float)$dailySums[$sid]->credits_total : 0.0;
                $debits = isset($dailySums[$sid]) ? (float)$dailySums[$sid]->debits_total : 0.0;
                $opening = $closing - $credits + $debits;
                $available = isset($balanceMap[$sid]) ? (float)$balanceMap[$sid]->available_balance : 0.0;
                $ledger = isset($balanceMap[$sid]) ? (float)$balanceMap[$sid]->ledger_balance : 0.0;
                $companyId = isset($balanceMap[$sid]) ? (int)$balanceMap[$sid]->company_id : null;

                $rows[] = [
                    'savings_id' => $sid,
                    'company_id' => $companyId,
                    'balance_date' => $this->businessDate,
                    'opening_balance' => $opening,
                    'closing_balance' => $closing,
                    'available_balance' => $available,
                    'ledger_balance' => $ledger,
                    'credits_total' => $credits,
                    'debits_total' => $debits,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if (!empty($rows)) {
                DB::table('savings_daily_balances')->upsert(
                    $rows,
                    ['savings_id', 'balance_date'],
                    ['opening_balance', 'closing_balance', 'available_balance', 'ledger_balance', 'credits_total', 'debits_total', 'updated_at']
                );
            }
        });

        Log::info('Captured daily savings balances', [
            'business_date' => $this->businessDate,
            'company_id' => $this->companyId,
        ]);
    }
}
