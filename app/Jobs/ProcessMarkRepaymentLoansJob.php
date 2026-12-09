<?php

namespace App\Jobs;

use App\Models\Loan;
use App\Models\Borrower;
use App\Models\LoanProduct;
use App\Models\Schedule;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Jobs\Concerns\NotifiesUserOnCompletion;

class ProcessMarkRepaymentLoansJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, NotifiesUserOnCompletion;

    protected string $notifyType = 'loans';

    protected $filePath;
    protected $generateSchedule;
    protected $userId;
    protected $companyId;
    protected $loan_interest_period;
    protected $loan_duration_period;
    protected $disburseLoan;

    /**
     * Create a new job instance.
     */
    public function __construct($filePath, int $userId, int $companyId)
    {
        $this->filePath = $filePath;
        $this->userId = $userId;
        $this->companyId = $companyId;
    }

    /**
     * Execute the job.
     */
    public function handle()
    {
        $path = storage_path("app/{$this->filePath}");
        if (!file_exists($path)) {
            $this->notifyUser("File not found: {$this->filePath}", 0, 0);
            return;
        }

        $handle = fopen($path, 'r');
        if (!$handle) {
            $this->notifyUser("Unable to open file: {$this->filePath}", 0, 0);
            return;
        }

        // Read headers and normalize to lower trim
        $rawHeaders = fgetcsv($handle, 0, ',');
        if (!$rawHeaders) {
            $this->notifyUser("Empty or invalid CSV header.", 0, 0);
            fclose($handle);
            return;
        }
        $headers = array_map(fn($h) => strtolower(trim($h)), $rawHeaders);

        DB::disableQueryLog();
        $companyId = (int) $this->companyId;
        if (empty($companyId)) {
            \Log::warning('ProcessMarkRepaymentLoansJob: missing company_id, falling back to today for business date.');
        }

        // Tune this batch size to your memory and DB capacity (500 is a good starting point)
        $batchSize = 500;

        $rowBuffer = [];
        $rowNumber = 1; // header was row 1
        $successCount = 0;
        $errors = [];

        $now = now()->toDateTimeString();

        // helper to map header names (case-insensitive)
        $get = function (array $row, string $key) use ($headers) {
            $idx = array_search(strtolower($key), $headers);
            return $idx === false ? null : (isset($row[$idx]) ? $row[$idx] : null);
        };

        // Read and buffer rows, process per batch
        while (($data = fgetcsv($handle, 0, ',')) !== false) {
            $rowNumber++;
            // Skip blank rows
            if ($data === null || count(array_filter($data, fn($v) => $v !== null && $v !== '')) === 0) {
                continue;
            }

            // dd($data);

            $rowBuffer[] = ['row' => $rowNumber, 'data' => $data];

            if (count($rowBuffer) >= $batchSize) {
                $this->processBatch($rowBuffer, $headers, $companyId, $now, $successCount, $errors);
                $rowBuffer = [];
            }
        }

        // process remaining
        if (!empty($rowBuffer)) {
            $this->processBatch($rowBuffer, $headers, $companyId, $now, $successCount, $errors);
        }

        fclose($handle);

        // notify results
        $this->notifyUser("Processed {$successCount} loans successfully", $successCount, count($errors));
    }

    /**
     * Process a batch of CSV rows
     *
     * @param array $rowBuffer  Array of ['row'=>int, 'data'=>array]
     * @param array $headers
     * @param int $companyId
     * @param string $now  datetime string
     * @param int &$successCount
     * @param array &$errors
     */
    protected function processBatch(array $rowBuffer, array $headers, int $companyId, string $now, int &$successCount, array &$errors)
    {
        // Build list of account numbers in this batch (normalized)
        $accountNums = [];
        foreach ($rowBuffer as $r) {
            $data = $r['data'];
            // find the Account Number column index
            $idx = array_search('account number', $headers);
            $acc = $idx !== false ? trim(($data[$idx] ?? '')) : '';
            if ($acc !== '') {
                $accountNums[] = strtolower($acc);
            }
        }
        $accountNums = array_unique($accountNums);
        if (empty($accountNums)) return;

        // Fetch loans for this batch (use query builder)
        $loansQuery = DB::table('loans')
            ->where('company_id', $companyId)
            ->whereIn(DB::raw('lower(loan_account_number)'), $accountNums)
            ->select('id', 'loan_account_number', 'paid_principal', 'paid_interest', 'past_due_principal', 'past_due_interest', 'loan_status','borrower_id','loan_amount','application_id','accrued_interest','due_interest','total_outstanding_principal','loan_arrears','last_payment_amount','past_due_date');

        $loanRows = $loansQuery->get();
        // create map loanAccountLower => loanRow
        $loanMap = [];
        foreach ($loanRows as $lr) {
            $loanMap[strtolower($lr->loan_account_number)] = (array) $lr;
        }
        if (empty($loanMap)) {
            // nothing to do in this batch
            return;
        }

        $loanIds = array_column($loanMap, 'id');

        // Load schedules for the loans in this batch (only what we need) using query builder (not Eloquent)
        // Order by due date (or id) so payment allocation goes oldest-first
        $schedulesRows = DB::table('schedules')
            ->whereIn('loan_id', $loanIds)
            ->select('id', 'loan_id', 'installment','loan_amount', 'interest_repayment', 'paid_principal', 'paid_interest', 'due_amount', 'status', 'repayment_date','company_id','branch_id', 'principal_balance')
            ->orderBy('loan_id')
            ->orderBy('repayment_date')
            ->get();
            
        // Group schedules by loan_id as arrays (simple arrays, not models)
        $schedulesByLoan = [];
        foreach ($schedulesRows as $s) {
            $loanId = $s->loan_id;
            $schedulesByLoan[$loanId][] = (array) $s;
        }

        // Prepare arrays to persist
        $scheduleUpdates = []; // rows for upsert
        $repaymentRows = [];   // insert many
        $loanUpdatesMap = [];  // by loan id accumulate paid amounts and new status

        // For each CSV row in batch allocate payments
        foreach ($rowBuffer as $r) {
            $rowNum = $r['row'];
            $data = $r['data'];

            // helper to retrieve column by header name (case-insensitive)
            $getCol = function (string $col) use ($headers, $data) {
                $idx = array_search(strtolower($col), $headers);
                return $idx === false ? null : ($data[$idx] ?? null);
            };

            $accRaw = trim($getCol('account number') ?? $getCol('account no') ?? $getCol('account no.') ?? '');
            $acc = strtolower($accRaw);
            if ($acc === '') {
                $errors[] = "Row {$rowNum}: missing Account Number";
                continue;
            }

            // parse numeric columns safely
            $toFloat = fn($v) => is_null($v) || $v === '' ? 0.0 : floatval(str_replace([',', ' '], '', $v));

            $paidPrincipal = $toFloat($getCol('paid principal') ?? $getCol('paid_principal') ?? $getCol('paidprincipal'));
            $paidInterest  = $toFloat($getCol('paid interest') ?? $getCol('paid_interest') ?? $getCol('paidinterest'));
            $pastDuePrincipal = $toFloat($getCol('past due principal') ?? $getCol('past_due_principal'));
            $pastDueInterest  = $toFloat($getCol('past due interest') ?? $getCol('past_due_interest'));
            $loan_arrears  = $toFloat($getCol('loan arrears') ?? $getCol('loan_arrears'));
            $past_due_date  = Carbon::parse($getCol('past due date'))->format('Y-m-d');

            

            if ($paidPrincipal <= 0 && $paidInterest <= 0 && $loan_arrears <= 0) {
                // nothing to allocate, these are new loans, nothing paid yet or owed
                continue;
            }

            $loan = $loanMap[$acc] ?? null;
            if (!$loan) {
                $errors[] = "Row {$rowNum}: loan {$accRaw} not found";
                continue;
            }
            $loanId = $loan['id'];

            $schedules = $schedulesByLoan[$loanId] ?? [];
            if (empty($schedules)) {
                $errors[] = "Row {$rowNum}: no schedules found for loan {$accRaw}";
                // still update loan totals though
                $loanUpdatesMap[$loanId]['paid_principal'] = ($loanUpdatesMap[$loanId]['paid_principal'] ?? $loan['paid_principal']) + $paidPrincipal;
                $loanUpdatesMap[$loanId]['paid_interest']  = ($loanUpdatesMap[$loanId]['paid_interest']  ?? $loan['paid_interest']) + $paidInterest;
                // status decision below
                $loanUpdatesMap[$loanId]['past_due_principal'] = $pastDuePrincipal;
                $loanUpdatesMap[$loanId]['past_due_interest'] = $pastDueInterest;
                continue;
            }

         
            $remainingPrincipal = $paidPrincipal;
            $remainingInterest  = $paidInterest;

            $count = 1;

            // allocate to schedule rows in order
            foreach ($schedules as $idx => $sched) {
               
                if ($remainingPrincipal <= 0 && $remainingInterest <= 0){
                    //  break;
                }

                $schedId = $sched['id'];
                $schedPaidPrincipal = (float)$sched['paid_principal'];
                $schedPaidInterest  = (float)$sched['paid_interest'];
                $schedPrincipalAmt  = (float)$sched['loan_amount'];
                $schedInterestAmt   = (float)$sched['interest_repayment'];

                $principalLeft = max(0, $schedPrincipalAmt - $schedPaidPrincipal);
                $interestLeft  = max(0, $schedInterestAmt - $schedPaidInterest);

                // Business allocation rule: pay interest first, then principal.
                $interestToApply = min($remainingInterest, $interestLeft);
                $remainingInterest -= $interestToApply;
                $interestApplied = $interestToApply;

                $principalToApply = min($remainingPrincipal, $principalLeft);
                $remainingPrincipal -= $principalToApply;
                $principalApplied = $principalToApply;

                // dd($interestApplied , $principalApplied);
                if ($interestApplied == 0 && $principalApplied == 0) {
                    // nothing applied to this schedule
                    // continue;
                }

                // compute new paid amounts
                $interestCount = floor($paidInterest / $schedInterestAmt);
                $PrincipalCount = floor($paidPrincipal / $schedPrincipalAmt);

                $totalPaid = $paidPrincipal + $paidInterest;
                $installmentAmount =  $schedPrincipalAmt + $schedInterestAmt;
                $paidInstallments = floor($totalPaid / $installmentAmount);
                // dd($paidInstallments, $installmentAmount, $totalPaid, $sched, $count);
                // $newStatus = $count <= $paidInstallments ? 'completed' : 'pending';
                $newStatus = $sched['repayment_date'] < business_date($companyId) ? 'completed' : 'pending';
                // if($sched['repayment_date'] > business_date($companyId)) dd($sched, $sched['repayment_date'] , business_date($companyId));
                //  dd($sched['repayment_date'], $past_due_date, $sched['repayment_date']== $past_due_date );
                
                $fullInstallmentsPaid = (int)floor($paidPrincipal / $schedPrincipalAmt);
                $principalFromFullInstallments = $fullInstallmentsPaid * $schedPrincipalAmt;
                $newPaidPrincipal = $paidPrincipal - $principalFromFullInstallments;
                
                $fullInstallmentsPaid = (int)floor($paidInterest / $schedInterestAmt);
                $interestFromFullInstallments = $fullInstallmentsPaid * $schedInterestAmt;
                $newPaidInterest = $paidInterest - $interestFromFullInstallments;

                
                if($interestCount==0 && $paidInterest > 0 && $count ==1){
                    $newPaidInterest = $paidInterest;
                }elseif($interestCount > 0 && $count <= $interestCount){
                     $newPaidInterest = $schedInterestAmt;
                }else{
                     $newPaidInterest = 0;
                }

                if($PrincipalCount==0 && $paidPrincipal > 0 && $count ==1){
                    $newPaidPrincipal = $paidPrincipal;
                }elseif($PrincipalCount > 0 && $count <= $PrincipalCount){
                     $newPaidPrincipal = $schedPrincipalAmt;
                }else{
                     $newPaidPrincipal = 0;
                }
                // if($sched['loan_id']==104730) dd($PrincipalCount,$schedPrincipalAmt, $newPaidPrincipal , $paidPrincipal);
                // Add schedule update (use id as unique key for upsert)
                $scheduleUpdates[$schedId] = [
                    'id' => $schedId,
                    'paid_principal' => $newPaidPrincipal,
                    'paid_interest' => $newPaidInterest,
                    'status' => $newStatus,
                    'loan_id' => $loanId,
                    'due_amount' => $sched['due_amount'],
                    'repayment_date' => $sched['repayment_date'],
                    'principal_balance'=> $sched['principal_balance'],
                    'interest_repayment' => $schedInterestAmt,
                    'loan_amount' => $schedPrincipalAmt,
                    'updated_at' => $now,
                ];

                // Add repayment row: each allocation becomes a repayment record (or combine per row if you prefer)
                // if($sched['repayment_date'] < $past_due_date && $count <= $paidInstallments){
                if($sched['repayment_date'] < business_date($companyId)){
                    $repaymentRows[] = [
                        'loan_id' => $loanId,
                        'total_amount_paid' => ($schedPrincipalAmt + $schedInterestAmt),
                        'schedule_id'=> $schedId,
                        'installment'=> $sched['installment'],
                        'paid_principal' => $schedPrincipalAmt,
                        'paid_interest' => $schedInterestAmt,
                        'company_id' => $sched['company_id'],
                        'branch_id' => $sched['branch_id'],
                        'status' => 'approved',
                        'repayment_method'=> 'online_transfer',
                        'collected_by'=>'migration_batch_upload',
                        'collection_date'=> $now,
                        'borrower_id'=> $loan['borrower_id'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                $count++;
            } // end schedules loop

            // Update loan cumulative paid fields (accumulate per loan in the batch)
            $loanUpdatesMap[$loanId]['paid_principal'] = ($loanUpdatesMap[$loanId]['paid_principal'] ?? $loan['paid_principal']) + $paidPrincipal;
            $loanUpdatesMap[$loanId]['paid_interest']  = ($loanUpdatesMap[$loanId]['paid_interest']  ?? $loan['paid_interest']) + $paidInterest;
            $loanUpdatesMap[$loanId]['past_due_principal'] = $pastDuePrincipal;
            $loanUpdatesMap[$loanId]['past_due_interest'] = $pastDueInterest;
        } // end rowBuffer loop

        // Decide loan status for each loan in loanUpdatesMap and prepare upsert rows
        $loanUpdates = [];
        foreach ($loanUpdatesMap as $loanId => $vals) {
            $pastDueP = $vals['past_due_principal'] ?? 0;
            $pastDueI = $vals['past_due_interest'] ?? 0;
            $status = ($pastDueP > 0 || $pastDueI > 0) ? 'missed repayment' : 'performing';

            $loanUpdates[] = [
                'id' => $loanId,
                'loan_account_number'=> $loan['loan_account_number'],
                'borrower_id'=> $loan['borrower_id'],
                'paid_principal' => round($vals['paid_principal'] ?? 0, 2),
                'paid_interest'  => round($vals['paid_interest'] ?? 0, 2),
                'past_due_principal' => round($vals['past_due_principal'] ?? 0, 2),
                'past_due_interest' => round($vals['past_due_interest'] ?? 0, 2),
                'loan_status' => $status,
                'loan_amount' => $loan['loan_amount'],
                'application_id' => $loan['application_id'],
                'accrued_interest' => $loan['accrued_interest'],
                'due_interest'=> $loan['due_interest'],
                'total_outstanding_principal' => $loan['total_outstanding_principal'],
                'loan_arrears' => $loan['loan_arrears'],
                'last_payment_amount' => $loan['last_payment_amount'],
            ];
        }

        // dd($scheduleUpdates, $repaymentRows, $loanUpdates);
        // Persist everything inside a transaction for this batch
        DB::transaction(function () use ($scheduleUpdates, $repaymentRows, $loanUpdates) {
            // schedules upsert: upsert by id

            if (!empty($scheduleUpdates)) {
                $chunks = array_chunk(array_values($scheduleUpdates), 500);
                foreach ($chunks as $c) {
                    DB::table('schedules')->upsert($c, ['id'], ['paid_principal', 'paid_interest', 'status', 'updated_at']);
                }
            }

            // insert repayments in chunks
            if (!empty($repaymentRows)) {
                $chunks = array_chunk($repaymentRows, 500);
                foreach ($chunks as $c) {
                    DB::table('repayments')->insert($c);
                }
            }

            // upsert loan totals
            if (!empty($loanUpdates)) {
                $chunks = array_chunk($loanUpdates, 200);
                \App\Models\Loan::withoutPastDueGuard(function () use ($chunks) {
                    foreach ($chunks as $c) {
                        DB::table('loans')->upsert($c, ['id'], ['paid_principal', 'paid_interest', 'past_due_principal', 'past_due_interest', 'loan_status', 'updated_at']);
                    }
                });
            }
        });

        // Update success count
        $successCount += count($loanUpdates);
    }


    private function parseDate($date)
    {
        if (!$date) return null;
        try {
            return \Carbon\Carbon::parse($date)->format('Y-m-d');
        } catch (\Exception $e) {
            return null;
        }
    }



    /**
     * Notify user via email about the result of the bulk loan upload.
     */

}
