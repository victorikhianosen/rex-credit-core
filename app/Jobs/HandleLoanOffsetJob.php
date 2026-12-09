<?php

namespace App\Jobs;

use App\Models\Loan;
use App\Models\Repayment;
use App\Models\Savings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class HandleLoanOffsetJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $loanIds;

    public function __construct($loanIds)
    {
        $this->loanIds = $loanIds;
    }

    public function handle()
    {
        $loans = Loan::whereIn('id', $this->loanIds)
            ->with('borrower')
            ->get();

        $nowTs = now();
        $today = now()->format('Y-m-d');
        if ($loans->isNotEmpty()) {
            $firstLoan = $loans->first(); // get the first loan
            $companyId = $firstLoan->company_id;
            $today = business_date($companyId) ?? now()->format('Y-m-d');
         }
       

        foreach ($loans as $loan) {
            try {
                // Get borrower's savings account
                $savings = Savings::where('borrower_id', $loan->borrower_id)->first();

                if (!$savings) {
                    \Log::warning("No savings account found for borrower {$loan->borrower_id} (Loan: {$loan->loan_account_number})");
                    continue;
                }

                $pendingHolds = Repayment::where('borrower_id', $savings->borrower_id)
                    ->whereIn('status', ['principal_hold', 'interest_hold'])
                    ->orderBy('created_at', 'asc') // Oldest records first
                    ->orderByRaw("CASE WHEN status = 'interest_hold' THEN 1 ELSE 2 END") // Break ties with interest first
                    ->get();

                // dd($pendingHolds);
                if ($pendingHolds->isEmpty()) {
                    continue;
                }

                // Get current savings balance
                $savingsBalance = $savings->available_balance ?? 0;

                if ($savingsBalance <= 0) {
                    \Log::info("No balance to offset for Loan {$loan->loan_account_number}");
                    continue;
                }

                $narration = "Loan OFFSET for loan #{$loan->loan_account_number}";
                $amount = $savingsBalance;

                // Call handlePendingHolds function
                handlePendingHolds($savings, $narration, $today, $nowTs, $amount);


            } catch (\Exception $e) {
                \Log::error("Error handling loan offset for Loan {$loan->loan_account_number}: " . $e->getMessage());
            }
        }
    }
}
