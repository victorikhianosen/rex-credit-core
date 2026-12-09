<?php

namespace App\Jobs;

use App\Models\Loan;
use App\Models\Savings;
use App\Services\SavingsLedgerService;
use App\Models\LoanAccountTransaction;
use App\Models\AccountGlMapping;
use App\Models\LoanFee;
use App\Models\LoanFeesValue;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class DisburseBatchLoansJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 3600;
    public int $tries = 1;

    protected $loanIds;
    protected $companyId;
    protected array $skipFeeIds;

    public function __construct(array $loanIds, int $companyId, array $skipFeeIds = [])
    {
        $this->loanIds    = $loanIds;
        $this->companyId  = $companyId;
        $this->skipFeeIds = $skipFeeIds;
    }


    public function handle(): void
    {
        $now = now();
        $nowTs = $now->toDateTimeString();
        $companyId = $this->companyId; // provided to job
        $batchSize = 500; // tune: 200-1000 depending on memory & DB

        $today = business_date($companyId);

        Loan::withoutGlobalScopes()
            ->whereIn('id', $this->loanIds)
            ->orderBy('id')
            ->chunkById($batchSize, function ($loans) use ($companyId, $today, $nowTs) {

                // --- 1) Gather keys for bulk queries ---
                $loanIds = $loans->pluck('id')->all();
                $borrowerIds = $loans->pluck('borrower_id')->unique()->values()->all();
                $loanProductIds = $loans->pluck('loan_product_id')->unique()->values()->all();
                $referenceSeed = (int) (microtime(true) * 1000);
                // --- 2) Fetch related data in bulk ---
                $savingsRows = Savings::withoutGlobalScopes()
                    ->whereIn('borrower_id', $borrowerIds)
                    ->where('company_id', $companyId)
                    ->get(['id', 'borrower_id', 'available_balance', 'ledger_balance', 'savings_product_id', 'company_id', 'branch_id'])
                    ->keyBy('borrower_id');

                // Account GL mappings for loan products and savings products
                $loanGlMappings = AccountGlMapping::withoutGlobalScopes()
                    ->whereIn('product_id', $loanProductIds)
                    ->where('product_type', 'loan')
                    ->where('company_id', $companyId)
                    ->get()
                    ->keyBy('product_id');

                $savingsProductIds = $savingsRows->pluck('savings_product_id')->unique()->filter()->values()->all();
                $savingGlMappings = AccountGlMapping::withoutGlobalScopes()
                    ->whereIn('product_id', $savingsProductIds)
                    ->where('product_type', 'savings')
                    ->where('company_id', $companyId)
                    ->get()
                    ->keyBy('product_id');

                // Load all loan fee values for these loan products (single query)
                $loanFeesValues = LoanFeesValue::withoutGlobalScopes()
                    ->whereIn('loan_product_id', $loanProductIds)
                    ->get()
                    ->groupBy('loan_product_id');

                // Load loan fee definitions once (if needed for control_gl / name)
                $loanFeesIndex = LoanFee::withoutGlobalScopes()
                    ->whereIn('id', collect($loanFeesValues)->flatten()->pluck('loan_fees_id')->unique()->all())
                    ->get()
                    ->keyBy('id');

                $savingsEvents = [];

                foreach ($loans as $i=>$loan) {
                    try {
                        // find savings for borrower
                        $savings = $savingsRows->get($loan->borrower_id);
                        if (!$savings) {
                            Log::warning("No savings account for borrower {$loan->borrower_id} (Loan {$loan->id})");
                            continue;
                        }

                        // GL mappings
                        $loanGl = $loanGlMappings->get($loan->loan_product_id);
                        $savingGl = $savingGlMappings->get($savings->savings_product_id);

                        if (!$loanGl || !$savingGl || !$loanGl->control_gl || !$savingGl->control_gl) {
                            Log::error("Missing GL mapping for Loan {$loan->id} / {$loan->loan_account_no}");
                            continue;
                        }

                        $narration = "Loan Disbursement for loan #{$loan->loan_account_number}";
                        $principal = (float) $loan->loan_amount;
                        if ($principal <= 0) {
                            Log::warning("Zero principal for loan {$loan->id}, skipping");
                            continue;
                        }


                        $batchRef = 'REX' . ($referenceSeed + $i);

                        $savingsEvents[] = [
                            'borrower_id' => $loan->borrower_id,
                            'savings_id' => $savings->id,
                            'direction' => 'credit',
                            'amount' => $principal,
                            'second_leg_coa_id' => $loanGl->control_gl,
                            'transaction_date' => $today,
                            'description' => 'Disbursement',
                            'narration' => $narration,
                            'reference' => $batchRef,
                            'company_id' => $loan->company_id,
                            'branch_id' => $loan->branch_id,
                            'link_id' => $savings->id,
                            'link_type' => 'savings',
                        ];

                        // === 4) Handle loan fees for this product (if any)
                        // Skip entirely if this loan's CSV row had fees=No
                        $feesForProduct = $loanFeesValues->get($loan->loan_product_id);
                        if ($feesForProduct && $feesForProduct->count() && !in_array($loan->id, $this->skipFeeIds)) {
                            foreach ($feesForProduct as $feeValue) {
                                $feeDef = $loanFeesIndex->get($feeValue->loan_fees_id);
                                if (!$feeDef) continue;
                                $feeRate = (float) $feeValue->value;
                                if ($feeRate <= 0) continue;

                                $feeAmount = round(($feeRate / 100) * $principal, 2);
                                if ($feeAmount <= 0) continue;

                                $feeGlId = $feeDef->control_gl ?? $loanGl->fees_gl;
                                if (!$feeGlId) {
                                    continue;
                                }

                                $savingsEvents[] = [
                                    'borrower_id' => $loan->borrower_id,
                                    'savings_id' => $savings->id,
                                    'direction' => 'debit',
                                    'amount' => $feeAmount,
                                    'second_leg_coa_id' => $feeGlId,
                                    'transaction_date' => $today,
                                    'description' => "Loan Fee: {$feeDef->name} for loan #{$loan->loan_account_number}",
                                    'narration' => "Loan Fee: {$feeDef->name} for loan #{$loan->loan_account_number}",
                                    'reference' => $batchRef,
                                    'company_id' => $loan->company_id,
                                    'branch_id' => $loan->branch_id,
                                    'link_id' => $savings->id,
                                    'link_type' => 'savings',
                                ];
                            }
                        }


                        //if there is any pending hold transactions, handle that first

                    } catch (\Throwable $e) {
                        Log::error("Prepare failed for loan {$loan->id}: {$e->getMessage()}");
                        continue;
                    }
                } // end foreach loans in chunk

                // --- 5) Persist all prepared rows atomically ---
                DB::transaction(function () use (
                    $savingsEvents,
                    $nowTs
                ) {

                    if (!empty($savingsEvents)) {
                        app(SavingsLedgerService::class)->postBatch($savingsEvents, [
                            'now' => $nowTs,
                        ]);
                    }
                }); // end DB::transaction persist

                // optionally: free memory (php GC)
                unset($savingsEvents);
                gc_collect_cycles();
            }); // end chunkById
    }


    
}
