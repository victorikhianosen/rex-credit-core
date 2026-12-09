<?php

namespace App\Jobs;

use App\Models\FixedDeposit;
use App\Models\Savings;
use App\Models\SavingsTransaction;
use App\Models\InterestAccrual;
use App\Models\AccountGlMapping;
use App\Services\ChartOfAccountService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessFixedDepositMaturityJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $timeout = 0; // Let it run as long as needed

    public function handle()
    {
        Log::info('🏦 Starting Fixed Deposit Maturity Posting...');

        $chartService = new ChartOfAccountService();

        FixedDeposit::where('status', 'active')
            ->whereDate('maturity_date', Carbon::today())
            ->chunkById(1000, function ($fixedDeposits) use ($chartService) {
                foreach ($fixedDeposits as $fd) {
                    DB::beginTransaction();
                    try {
                        $glMapping = AccountGlMapping::where('product_id', $fd->id)
                            ->where('product_type', 'FixedDeposit')
                            ->first();

                        if (!$glMapping) {
                            DB::rollBack();
                            continue;
                        }

                        // Get pending accrued interest
                        $accruedRecords = InterestAccrual::where('link_id', $fd->id)
                            ->where('link_type', 'FixedDeposit')
                            ->where('status', 'pending')
                            ->get();

                        $totalInterest = $accruedRecords->sum('daily_accrued_interest');

                        if ($totalInterest <= 0 || $fd->owner !== 'customer') {
                            DB::commit();
                            continue;
                        }

                        // Get linked savings account
                        $savings = Savings::where('borrower_id', $fd->owner_id)->first();
                        if (!$savings) {
                            DB::rollBack();
                            continue;
                        }

                        $savingsGl = AccountGlMapping::where('product_id', $savings->savings_product_id)
                            ->where('product_type', 'savings')
                            ->first();

                        if (!$savingsGl) {
                            DB::rollBack();
                            continue;
                        }

                        // Post Interest
                        $this->postToSavings($fd, $savings, $totalInterest, 'Fixed Deposit Interest Posting', $glMapping, $savingsGl, $chartService);

                        // Post Principal
                        $this->postToSavings($fd, $savings, $fd->amount, 'Fixed Deposit Principal Release', $glMapping, $savingsGl, $chartService);

                        // Mark accrued interests as processed
                        $accruedRecords->each(fn($r) => $r->update(['status' => 'processed']));

                        // Mark fixed deposit as completed
                        $fd->update(['status' => 'closed', 'maturity_processed_at' => now()]);

                        DB::commit();
                    } catch (\Throwable $e) {
                        DB::rollBack();
                        Log::error("❌ FD Maturity failed for ID {$fd->id}: " . $e->getMessage());
                    }
                }
            });

        Log::info(' Fixed Deposit Maturity Posting completed successfully.');
    }

    /**
     * Handle posting to customer savings + journal entries
     */
    protected function postToSavings($fd, $savings, $amount, $description, $fdGl, $savingsGl, $chartService)
    {
        $newBalance = $savings->available_balance + $amount;

        // Record transaction
        SavingsTransaction::create([
            'savings_id' => $savings->id,
            'borrower_id' => $savings->borrower_id,
            'transaction_type' => 'credit',
            'transaction_amount' => $amount,
            'transaction_date' => now(),
            'transaction_time' => now(),
            'transaction_description' => $description,
            'credit' => $amount,
            'balance' => $newBalance,
            'company_id' => $savings->company_id,
            'branch_id' => $savings->branch_id,
            'status_id' => 1,
            'category' => 'fd_maturity',
        ]);

        // Journal entry
        $narration = "$description - FD#{$fd->id}";
        $chartService->addJournalEntry(
            $amount,
            $fdGl->interest_payable_gl,
            $savingsGl->control_gl,
            $narration,
            now(),
            'FixedDeposit',
            $fd->id,
            'FixedDeposit',
            $savings->id,
            'savings'
        );

        // Update savings balance
        $savings->increment('available_balance', $amount);
        $savings->increment('ledger_balance', $amount);
    }
}
