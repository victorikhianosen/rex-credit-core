<?php

namespace App\Jobs;

use App\Models\AccountGlMapping;
use App\Models\ChartOfAccount;
use App\Models\Loan;
use App\Models\Savings;
use App\Services\LoanLedgerService;
use App\Services\SavingsLedgerService;
use App\Models\Schedule;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class PostLoansJournalsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 3600;
    public int $tries = 1;

    protected $loanIds;
    protected $companyId;

    public function __construct(array $loanIds, int $companyId)
    {
        $this->loanIds = $loanIds;
        $this->companyId = $companyId;
    }


    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $now = now();
        $nowTs = $now->toDateTimeString();
        $companyId = $this->companyId; // provided to job
        $batchSize = 500; // tune: 200-1000 depending on memory & DB

        $today = business_date($companyId)
            ? Carbon::parse(business_date($companyId))->toDateString()
            : Carbon::today()->toDateString();

        $migrationGl = ChartOfAccount::withoutGlobalScopes()
            ->where('code', '99999999')
            ->where('company_id', $companyId)
            ->first();

        if (!$migrationGl) {
            Log::error("PostLoansJournalsJob: Migration GL (code 99999999) missing for company {$companyId}.");
            return;
        }

        Loan::withoutGlobalScopes()
            ->whereIn('id', $this->loanIds)
            ->orderBy('id')
            ->chunkById($batchSize, function ($loans) use ($companyId, $today, $nowTs, $migrationGl) {

                // --- 1) Gather keys for bulk queries ---
                $loanIds = $loans->pluck('id')->all();
                $borrowerIds = $loans->pluck('borrower_id')->unique()->values()->all();
                $loanProductIds = $loans->pluck('loan_product_id')->unique()->values()->all();

                $referenceSeed = round(microtime(true) * 1000);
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

                // Prepare bulk arrays
                $loanAccountTxRows = [];
                $journalRows = []; // non-savings journals only
                $savingsEvents = [];
                $glErrors = [];

                foreach ($loans as $i => $loan) {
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
                        $schedule = Schedule::withoutGlobalScopes()->where('loan_id', $loan->id)->first();
                        if (!$schedule) {
                            Log::error("Missing Schedule for Loan {$loan->id}");
                            continue;
                        }

                        if (!$loanGl || !$savingGl || !$loanGl->control_gl || !$savingGl->control_gl) {
                            $glErrors[] = "Loan {$loan->id} (account {$loan->loan_account_number}): "
                                . "missing GL mapping for loan_product_id={$loan->loan_product_id}"
                                . ", savings_product_id={$savings->savings_product_id}";
                            continue;
                        }

                        $narration = "Due Repayment Posting for loan #{$loan->loan_account_number}";
                        $principal_balance = $loan->principal_balance;
                        $past_due_principal = $loan->past_due_principal;
                        $past_due_interest = $loan->past_due_interest;
                        $paid_interest = $loan->paid_interest;
                        $customer_account_balance = $loan->loan_account_balance;


                        $principal = (float) $loan->loan_amount;
                        if ($principal <= 0) {
                            Log::warning("Zero principal for loan {$loan->id}, skipping");
                            continue;
                        }

                        // === 2) Prepare SavingsTransaction row (credit)
                        $debt = $past_due_principal + $past_due_interest;


                        $batchRef = 'REX' . ($referenceSeed + $i);

                        
                        if ($past_due_principal > 0) {
                            $principal_hold = uniqid();
                            $savingsEvents[] = [
                                'borrower_id' => $loan->borrower_id,
                                'savings_id' => $savings->id,
                                'direction' => 'debit',
                                'amount' => $past_due_principal,
                                'loan_related' => true,
                                'loan_id' => $loan->id,
                                'interest_due' => 0,
                                'principal_due' => $past_due_principal,
                                'second_leg_coa_id' => $migrationGl->id,
                                'transaction_date' => $today,
                                'description' => 'Migration Batch Posting (Principal)',
                                'narration' => $narration,
                                'reference' => $batchRef,
                                'company_id' => $loan->company_id,
                                'branch_id' => $loan->branch_id,
                                'link_id' =>  $savings->id,
                                'link_type' => 'savings',
                                // Migration already supplies authoritative past-due values on loan rows.
                                // Avoid re-mutating loan.past_due_* inside SavingsLedgerService for these events.
                                'skip_loan_past_due_update' => true,
                            ];

                            // pending hold repayment for principal
                            DB::table('repayments')->insert([
                                'schedule_id' => $schedule->id,
                                'loan_id' => $loan->id,
                                'collection_date' => $today,
                                'borrower_id' => $loan->borrower_id,
                                'collected_by' => 'system',
                                'description' => 'principal_amount',
                                'repayment_method' => 'automated',
                                'total_amount_paid' => 0,
                                'branch_id' => $loan->branch_id,
                                'company_id' => $loan->company_id,
                                'paid_interest' => 0,
                                'paid_principal' => $past_due_principal,
                                'status' => 'principal_hold',
                                'receipt' => $principal_hold,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }


                        if ($past_due_interest > 0) {
                            $interest_hold = uniqid();
                            $savingsEvents[] = [
                                'borrower_id' => $loan->borrower_id,
                                'savings_id' => $savings->id,
                                'direction' => 'debit',
                                'amount' => $past_due_interest,
                                'loan_related' => true,
                                'loan_id' => $loan->id,
                                'interest_due' => $past_due_interest,
                                'principal_due' => 0,
                                'second_leg_coa_id' => $migrationGl->id,
                                'transaction_date' => $today,
                                'description' => 'Migration Batch Posting (Interest)',
                                'narration' => $narration,
                                'reference' => $batchRef,
                                'company_id' => $loan->company_id,
                                'branch_id' => $loan->branch_id,
                                'link_id' => $savings->id,
                                'link_type' => 'savings',
                                // Migration already supplies authoritative past-due values on loan rows.
                                // Avoid re-mutating loan.past_due_* inside SavingsLedgerService for these events.
                                'skip_loan_past_due_update' => true,
                            ];


                            DB::table('repayments')->insert([
                                'schedule_id' => $schedule->id,
                                'loan_id' => $loan->id,
                                'collection_date' => $today,
                                'borrower_id' => $loan->borrower_id,
                                'collected_by' => 'system',
                                'description' => 'interest_amount',
                                'repayment_method' => 'automated',
                                'total_amount_paid' => 0,
                                'branch_id' => $loan->branch_id,
                                'company_id' => $loan->company_id,
                                'paid_interest' => $past_due_interest,
                                'paid_principal' => 0,
                                'status' => 'interest_hold',
                                'receipt' => $interest_hold,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }

                        // === 3) Journal entry (double entry) — prepare two rows (debit, credit)
                        // Debit Loan control GL
                        if ($principal_balance > 0) {
                            $journalRows[] = [
                                'coa_id' => $loanGl->control_gl,
                                'narration' => $narration,
                                'debit_amount' => $principal_balance,
                                'credit_amount' => 0,
                                'type' => 'debit',
                                'journal_date' => $today,
                                'description' => 'Migration Batch Posting (Principal)',
                                'link_id' => $loan->id,
                                'link_type' => 'loan',
                                'company_id' => $loan->company_id,
                                'branch_id' => $loan->branch_id,
                                'batch_ref' => $batchRef,
                                'status' => 'approved',
                                'created_at' => $nowTs,
                                'updated_at' => $nowTs,
                            ];

                            $journalRows[] = [
                                'coa_id' => $migrationGl->id,
                                'narration' => $narration,
                                'debit_amount' => 0,
                                'credit_amount' => $principal_balance,
                                'type' => 'credit',
                                'journal_date' => $today,
                                'description' => 'Migration Batch Posting (Principal)',
                                'link_id' => $loan->id,
                                'link_type' => 'loan',
                                'company_id' => $loan->company_id,
                                'branch_id' => $loan->branch_id,
                                'batch_ref' => $batchRef,
                                'status' => 'approved',
                                'created_at' => $nowTs,
                                'updated_at' => $nowTs,
                            ];
                        }
                    } catch (\Throwable $e) {
                        Log::error("Prepare failed for loan {$loan->id}: {$e->getMessage()}");
                        continue;
                    }
                } // end foreach loans in chunk

                // Fail the entire batch if any loan was missing a GL mapping.
                // Collecting first (rather than throwing inside the per-loan try/catch) ensures
                // ALL missing mappings are reported in one go, not just the first one.
                if (!empty($glErrors)) {
                    $msg = 'PostLoansJournalsJob: missing GL mappings — no journals posted. '
                        . implode(' | ', $glErrors);
                    Log::error($msg);
                    throw new \RuntimeException($msg);
                }

                // --- 5) Persist all prepared rows atomically ---
                try {
                    DB::transaction(function () use (
                    $savingsEvents,
                    $journalRows,
                    $today
                ) {
                   
                    if (!empty($savingsEvents)) {
                     
                        app(SavingsLedgerService::class)->postBatch($savingsEvents, [
                            'now' => $today,
                        ]);
                    }

                    if (!empty($journalRows)) {
                        app(LoanLedgerService::class)->post($journalRows);
                    }
                    });
                } catch (\Throwable $e) {
                    Log::error("PostLoansJournalsJob: Journal posting failed, aborting batch. {$e->getMessage()}");
                    throw $e;
                }


                // optionally: free memory (php GC)
                unset($loanAccountTxRows, $savingsEvents, $journalRows);
                gc_collect_cycles();
            }); // end chunkById
    }
}
