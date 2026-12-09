<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class CaptureDailyCustomerBalanceSnapshotJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 3600;
    public int $tries   = 1;

    protected $businessDate;
    protected $companyId;

    /**
     * Create a new job instance.
     */
    public function __construct($businessDate = null, $companyId = null)
    {
        $this->businessDate = $businessDate ?? Carbon::today()->toDateString();
        $this->companyId = $companyId;
    }

    /**
     * Execute the job.
     */
    public function handle()
    {
        Log::info("CaptureDailyCustomerBalanceSnapshotJob: started", ["company_id" => $this->companyId, "date" => $this->businessDate]);
        

        DB::disableQueryLog();

        $query = DB::table('borrowers')
            ->select(['id', 'company_id', 'branch_id', 'first_name', 'last_name', 'customer_type']);

        if ($this->companyId) {
            $query->where('company_id', $this->companyId);
        }

        $totalCustomers = $query->count();
        Log::info("Found {$totalCustomers} customers to snapshot");

        $query->orderBy('id')->chunkById(500, function ($customers) {

            DB::reconnect();

            $customerIds = $customers->pluck('id')->toArray();
            $companyIds  = $customers->pluck('company_id')->unique()->toArray();
            $now = now();

            //  Prefetch all balances in bulk
            $savingsBalances = DB::table('savings')
                ->whereIn('borrower_id', $customerIds)
                ->select('borrower_id')
                ->selectRaw('SUM(available_balance) as total_available')
                ->selectRaw('SUM(ledger_balance) as total_ledger')
                ->groupBy('borrower_id')
                ->get()
                ->keyBy('borrower_id');

            $primaryAccountNumbers = DB::table('savings')
                ->whereIn('borrower_id', $customerIds)
                ->orderBy('id', 'desc')
                ->get(['borrower_id', 'account_number'])
                ->reduce(function ($carry, $row) {
                    if (!isset($carry[$row->borrower_id]) && !empty($row->account_number)) {
                        $carry[$row->borrower_id] = $row->account_number;
                    }
                    return $carry;
                }, []);

            $loanBalances = DB::table('loans')
                ->whereIn('borrower_id', $customerIds)
                ->whereIn('company_id', $companyIds)
                ->select('borrower_id', DB::raw('SUM(principal_balance) as total'))
                ->groupBy('borrower_id')
                ->pluck('total', 'borrower_id');

            $fdBalances = DB::table('fixed_deposits')
                ->whereIn('owner_id', $customerIds)
                ->whereIn('company_id', $companyIds)
                ->where('account_type', 'fixed_deposit')
                ->select('owner_id', DB::raw('SUM(amount) as total'))
                ->groupBy('owner_id')
                ->pluck('total', 'owner_id');

            $snapshots = [];

            foreach ($customers as $customer) {
                $savingsAvailable = isset($savingsBalances[$customer->id])
                    ? (float)$savingsBalances[$customer->id]->total_available
                    : 0.0;
                $savingsLedger = isset($savingsBalances[$customer->id])
                    ? (float)$savingsBalances[$customer->id]->total_ledger
                    : 0.0;
                $loanBalance    = (float) ($loanBalances[$customer->id] ?? 0);
                $fdBalance      = (float) ($fdBalances[$customer->id] ?? 0);
                $accountNumber  = $primaryAccountNumbers[$customer->id] ?? null;

                $totalBalance = $savingsLedger + $loanBalance + $fdBalance;

                $snapshots[] = [
                    'borrower_id'          => $customer->id,
                    'company_id'           => $customer->company_id,
                    'branch_id'            => $customer->branch_id,
                    'customer_type'        => $customer->customer_type,
                    'account_name'        => trim($customer->first_name . ' ' . $customer->last_name),
                    'account_number'      => $accountNumber,
                    'available_balance'      => $savingsAvailable,
                    'ledger_balance'      => $savingsLedger,
                    'loan_balance'         => $loanBalance,
                    'fixed_deposit_balance' => $fdBalance,
                    'total_balance'        => $totalBalance,
                    'business_date'        => $this->businessDate,
                    'created_at'           => $now,
                    'updated_at'           => $now,
                ];
            }

            // DELETE + INSERT avoids the gap locks that upsert (INSERT ... ON DUPLICATE KEY UPDATE)
            // acquires on the unique index, which were causing lock wait timeouts.
            if (!empty($snapshots)) {
                DB::transaction(function () use ($snapshots, $customerIds) {
                    DB::table('customer_balance_snapshots')
                        ->whereIn('borrower_id', $customerIds)
                        ->where('business_date', $this->businessDate)
                        ->delete();

                    DB::table('customer_balance_snapshots')->insert($snapshots);
                });
            }

            Log::info(" Snapshot chunk of " . count($customers) . " customers processed");
        });

        Log::info("🏁 Completed Daily Customer Balance Snapshot for {$this->businessDate}");
    }
}
