<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

use App\Models\LedgerReport;
use App\Models\Journal;

class GenerateLedgerReport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $fromDate;
    protected $toDate;
    protected $coaId;

    /**
     * Create a new job instance.
     *
     * @param $fromDate
     * @param $toDate
     * @param $coaId
     */
    public function __construct($fromDate, $toDate, $coaId)
    {
        $this->fromDate = $fromDate;
        $this->toDate = $toDate;
        $this->coaId = $coaId;
    }

    /**
     * Execute the job to generate ledger report.
     *
     * @return void
     */
    public function handle()
    {
        // Fetch journals for the given date range and account id (coa_id)
        $journals = Journal::withoutGlobalScopes()
            ->whereBetween('journal_date', [$this->fromDate, $this->toDate])
            ->where('coa_id', $this->coaId)
            ->get();

        // Aggregate data (sum debit and credit amounts)
        $totalDebit = $journals->sum('debit_amount');
        $totalCredit = $journals->sum('credit_amount');

        Log::info("Total $totalCredit, $totalDebit");
        // dd($journals, $this->coaId,$this->fromDate, $this->toDate);
        // Save the generated report
        LedgerReport::create([
            'from_date' => $this->fromDate,
            'to_date' => $this->toDate,
            'coa_id' => $this->coaId,
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'status' => 'completed',  // Mark report as completed
        ]);
    }
}
