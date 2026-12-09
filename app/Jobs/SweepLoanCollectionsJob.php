<?php

namespace App\Jobs;

use App\Services\Baas\LoanCashMovements;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * End-of-day step after loan repayments are booked: take the same money from the customers'
 * BaaS wallets. A wallet BaaS cannot debit does not stop end of day; it is logged critical,
 * recorded in baas_transactions and shows up as drift in the parity check.
 */
class SweepLoanCollectionsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 1800;

    public function __construct(private int $companyId, private string $businessDate) {}

    public function handle(LoanCashMovements $cash): void
    {
        $stats = $cash->sweepCollections($this->companyId, $this->businessDate);
        // End of day can also settle holds when the wallet has funds again.
        $holds = $cash->sweepHoldSettlements();
        $retried = $cash->retryFailedCollections();

        Log::info('SweepLoanCollectionsJob finished', [
            'company_id' => $this->companyId, 'business_date' => $this->businessDate,
            'collections' => $stats, 'hold_settlements' => $holds, 'retried' => $retried,
        ]);
    }
}
