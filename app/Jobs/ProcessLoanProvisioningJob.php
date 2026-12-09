<?php

namespace App\Jobs;

use App\Models\Company;
use App\Models\ChartOfAccount;
use App\Models\Journal;
use App\Models\Loan;
use App\Models\Repayment;
use App\Models\Schedule;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Services\GeneralLedgerService;
use App\Services\LoanProvisioningReportService;

class ProcessLoanProvisioningJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 3600;
    public int $tries = 1;


    protected array $loanIds;
    protected int $companyId;
    protected ?string $businessDateOverride;

    public function __construct(array $loanIds, int $companyId, ?string $businessDateOverride = null)
    {
        $this->loanIds = $loanIds;
        $this->companyId = $companyId;
        $this->businessDateOverride = $businessDateOverride;
    }

    public function handle(): void
    {
        if (method_exists(DB::class, 'disableQueryLog')) {
            DB::disableQueryLog();
        }
        Log::info("ProcessLoanProvisioningJob: started", ["company_id" => $this->companyId]);

        $company = Company::withoutGlobalScopes()->find($this->companyId);
        if (empty($this->companyId)) {
            Log::warning('ProcessLoanProvisioningJob: missing company_id, falling back to today for business date.');
        }
        $businessDate = $this->businessDateOverride ?? business_date($this->companyId);
        $now = Carbon::parse($businessDate) ?? Carbon::today();
        if (!$now->isSameDay($now->copy()->endOfMonth())) {
            Log::info("ProcessLoanProvisioningJob: skipped (not end of month) for company_id={$this->companyId} date={$now->toDateString()}");
            return;
        }
        // dd($now);
        try {
            // DPD, provision_status, and loan_status_name are already recalculated and
            // persisted to the loans table by CaptureLoanDailySnapshotJob which runs
            // before this job in the EOD chain. No recalculation needed here.
            Log::info("ProcessLoanProvisioningJob: DPD already accurate from CaptureLoanDailySnapshotJob. Proceeding with GL posting.");

            // --- End of month provisioning postings ---
            $batchMonth = $now->format('Y-m');
            $batchRef = "PROVISION-{$this->companyId}-{$batchMonth}";
            $prevMonth = $now->copy()->subMonthNoOverflow()->format('Y-m');
            $prevBatchRef = "PROVISION-{$this->companyId}-{$prevMonth}";

            $generalGlCode = (string) config('eod.provisioning.general_gl_code', '20230001');
            $specificGlCode = (string) config('eod.provisioning.specific_gl_code', '20220001');
            $expenseGlCode = (string) config('eod.provisioning.expense_gl_code', '50090001');

            $generalGl = ChartOfAccount::where('company_id', $this->companyId)->where('code', $generalGlCode)
                ->select(['id', 'debit_balance', 'credit_balance'])
                ->first();
            $specificGl = ChartOfAccount::where('company_id', $this->companyId)->where('code', $specificGlCode)
                ->select(['id', 'debit_balance', 'credit_balance'])
                ->first();
            $expenseGl = ChartOfAccount::where('company_id', $this->companyId)->where('code', $expenseGlCode)
                ->select(['id'])
                ->first();

            $generalGlId = $generalGl?->id;
            $specificGlId = $specificGl?->id;
            $expenseGlId = $expenseGl?->id;

            if (!$generalGlId || !$specificGlId || !$expenseGlId) {
                throw new \RuntimeException('Missing provisioning GL mapping. Ensure PROVISION_GENERAL_GL_CODE, PROVISION_SPECIFIC_GL_CODE, and PROVISION_EXPENSE_GL_CODE are configured.');
            }

            $currentBatchExists = Journal::where('batch_ref', $batchRef)->exists();
           
            if ($currentBatchExists) {
                app(GeneralLedgerService::class)->reverse($batchRef, "Re-run provisioning {$batchMonth}");
            } else {
                if (Journal::where('batch_ref', $prevBatchRef)->exists()) {
                    app(GeneralLedgerService::class)->reverse($prevBatchRef, "Reverse prior month provisioning {$prevMonth}");
                }else{
                    //do manual reversal
                    $journalDate = $now->toDateString();
                    $manualBatchRef = "{$batchRef}-OPENING-REV";
                    $narration = "Provision Balance Reversal {$batchMonth}";
                    $linkType = 'provisioning';
                    $linkId = 1;
                    $status = 'approved';

                    $generalBalance = (float) DB::table('journals')
                        ->where('link_type', 'GL')
                        ->where('link_id', $generalGlId)
                        ->sum(DB::raw('credit_amount - debit_amount'));
                    $specificBalance = (float) DB::table('journals')
                        ->where('link_type', 'GL')
                        ->where('link_id', $specificGlId)
                        ->sum(DB::raw('credit_amount - debit_amount'));

                    if ($generalBalance < 0) {
                        $generalBalance = 0;
                    }
                    if ($specificBalance < 0) {
                        $specificBalance = 0;
                    }

                    $manualEntries = [];
                    if ($generalBalance > 0) {
                        $manualEntries[] = [
                            'coa_id' => $generalGlId,
                            'debit_amount' => $generalBalance,
                            'credit_amount' => 0,
                            'narration' => $narration,
                            'journal_date' => $journalDate,
                            'description' => 'Reverse General Provision Balance',
                            'link_id' => $linkId,
                            'link_type' => $linkType,
                            'type' => 'debit',
                            'company_id' => $this->companyId,
                            'branch_id' => $company?->branch_id ?? null,
                            'batch_ref' => $manualBatchRef,
                            'status' => $status,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                        $manualEntries[] = [
                            'coa_id' => $expenseGlId,
                            'debit_amount' => 0,
                            'credit_amount' => $generalBalance,
                            'narration' => $narration,
                            'journal_date' => $journalDate,
                            'description' => 'Reverse General Provision Balance',
                            'link_id' => $linkId,
                            'link_type' => $linkType,
                            'type' => 'credit',
                            'company_id' => $this->companyId,
                            'branch_id' => $company?->branch_id ?? null,
                            'batch_ref' => $manualBatchRef,
                            'status' => $status,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }

                    if ($specificBalance > 0) {
                        $manualEntries[] = [
                            'coa_id' => $specificGlId,
                            'debit_amount' => $specificBalance,
                            'credit_amount' => 0,
                            'narration' => $narration,
                            'journal_date' => $journalDate,
                            'description' => 'Reverse Specific Provision Balance',
                            'link_id' => $linkId,
                            'link_type' => $linkType,
                            'type' => 'debit',
                            'company_id' => $this->companyId,
                            'branch_id' => $company?->branch_id ?? null,
                            'batch_ref' => $manualBatchRef,
                            'status' => $status,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                        $manualEntries[] = [
                            'coa_id' => $expenseGlId,
                            'debit_amount' => 0,
                            'credit_amount' => $specificBalance,
                            'narration' => $narration,
                            'journal_date' => $journalDate,
                            'description' => 'Reverse Specific Provision Balance',
                            'link_id' => $linkId,
                            'link_type' => $linkType,
                            'type' => 'credit',
                            'company_id' => $this->companyId,
                            'branch_id' => $company?->branch_id ?? null,
                            'batch_ref' => $manualBatchRef,
                            'status' => $status,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }

                    if (!empty($manualEntries)) {
                        app(GeneralLedgerService::class)->post($manualEntries);
                    }
                }
            }

            

            // Rebuild the computed map fresh against today's business date so the
            // DPD and provision_status reflect the actual schedule state as of EOD.
            $provService  = app(LoanProvisioningReportService::class);
            $computedMap  = $provService->getComputedMap($this->companyId, true);
            $totals       = $provService->computeProvisionTotals($computedMap, $this->companyId);

            $performing = $totals['general_provision'];
            $specific   = $totals['specific_provision'];


            $entries = [];
            $journalDate = $now->toDateString();
            $narration = "Loan Provisioning {$batchMonth}";
            $linkType = 'provisioning';
            $linkId = 1;
            $status = 'approved';

            if ($performing > 0) {
                $entries[] = [
                    'coa_id' => $expenseGlId,
                    'debit_amount' => $performing,
                    'credit_amount' => 0,
                    'narration' => $narration,
                    'journal_date' => $journalDate,
                    'description' => 'Provision Expense - Performing Loans',
                    'link_id' => $linkId,
                    'link_type' => $linkType,
                    'type' => 'debit',
                    'company_id' => $this->companyId,
                    'branch_id' => $company?->branch_id ?? null,
                    'batch_ref' => $batchRef,
                    'status' => $status,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                $entries[] = [
                    'coa_id' => $generalGlId,
                    'debit_amount' => 0,
                    'credit_amount' => $performing,
                    'narration' => $narration,
                    'journal_date' => $journalDate,
                    'description' => 'General Provision - Performing Loans',
                    'link_id' => $linkId,
                    'link_type' => $linkType,
                    'type' => 'credit',
                    'company_id' => $this->companyId,
                    'branch_id' => $company?->branch_id ?? null,
                    'batch_ref' => $batchRef,
                    'status' => $status,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            if ($specific > 0) {
                $entries[] = [
                    'coa_id' => $expenseGlId,
                    'debit_amount' => $specific,
                    'credit_amount' => 0,
                    'narration' => $narration,
                    'journal_date' => $journalDate,
                    'description' => 'Provision Expense - Non-Performing Loans',
                    'link_id' => $linkId,
                    'link_type' => $linkType,
                    'type' => 'debit',
                    'company_id' => $this->companyId,
                    'branch_id' => $company?->branch_id ?? null,
                    'batch_ref' => $batchRef,
                    'status' => $status,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                $entries[] = [
                    'coa_id' => $specificGlId,
                    'debit_amount' => 0,
                    'credit_amount' => $specific,
                    'narration' => $narration,
                    'journal_date' => $journalDate,
                    'description' => 'Specific Provision - Non-Performing Loans',
                    'link_id' => $linkId,
                    'link_type' => $linkType,
                    'type' => 'credit',
                    'company_id' => $this->companyId,
                    'branch_id' => $company?->branch_id ?? null,
                    'batch_ref' => $batchRef,
                    'status' => $status,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            if (!empty($entries)) {
                app(GeneralLedgerService::class)->post($entries);
            }

            Log::info('Loan provisioning posted', [
                'company_id' => $this->companyId,
                'business_date' => $journalDate,
                'performing_total' => $performing,
                'non_performing_total' => $specific,
                'batch_ref' => $batchRef,
            ]);
        } catch (\Throwable $e) {
            Log::error("ProcessLoanProvisioningJob failed: {$e->getMessage()} at {$e->getFile()}:{$e->getLine()}");
            throw $e;
        }
    }

}
