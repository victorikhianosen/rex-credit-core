<?php

namespace App\Jobs;

use App\Services\LoanClosureService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class BulkCloseLoansJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public $timeout = 3600; // 1 hour

    protected array $loansData;

    /**
     * Create a new job instance.
     *
     * @param array $loansData  // Array of mapped loans from CsvLoanClosureMapper
     */
    public function __construct(array $loansData)
    {
        $this->loansData = $loansData;
    }

    /**
     * Execute the job.
     */
    public function handle()
    {
        $service = app(LoanClosureService::class);

        foreach (array_chunk($this->loansData, 200) as $chunk) {
            foreach ($chunk as $loanRow) {
                try {
                    $service->closeLoanById((int)$loanRow['loan_id'], [
                        'principal' => (float)$loanRow['principal'],
                        'default_interest' => (float)$loanRow['default_interest'],
                        'require_outstanding' => true,
                    ]);

                    Log::info("BulkCloseLoansJob: Closed loan {$loanRow['loan_id']}");
                } catch (\Throwable $e) {
                    $nuban = $loanRow['nuban'] ?? 'N/A';
                    //add more context to the log default_interest, accrued_interest, principal, and the comparison
                    Log::error("BulkCloseLoansJob: Error closing loan {$loanRow['loan_id']} (NUBAN {$nuban}) - {$e->getMessage()}", [
                        'principal' => $loanRow['principal'],
                        'default_interest' => $loanRow['default_interest'],
                    ]);
                }
            }
        }
    }
}
