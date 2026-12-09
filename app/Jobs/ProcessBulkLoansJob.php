<?php

namespace App\Jobs;

use App\Models\Loan;
use App\Models\Borrower;
use App\Models\LoanProduct;
use App\Models\Schedule;
use App\Models\CustomField;
use App\Models\CustomFieldValue;
use App\Models\LoanStatusHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Jobs\Concerns\NotifiesUserOnCompletion;
use App\Services\LoanProvisioningReportService;

class ProcessBulkLoansJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, NotifiesUserOnCompletion;

    public int $timeout = 3600;
    public int $tries = 1;

    protected string $notifyType = 'loans';

    protected $filePath;
    protected $generateSchedule;
    protected $user;
    protected $loan_interest_period;
    protected $loan_duration_period;
    protected $disburseLoan;
    protected $postJournals;
    protected $resultCacheKey;
    protected $suppressNotification;

    /**
     * Create a new job instance.
     */
    public function __construct($filePath, $generateSchedule, $user, $loan_interest_period, $loan_duration_period, $disburseLoan, $postJournals, $resultCacheKey = null, $suppressNotification = false)
    {
        $this->filePath = $filePath;
        $this->generateSchedule = $generateSchedule ?? true;
        $this->disburseLoan = $disburseLoan ?? true;
        $this->postJournals = $postJournals ?? true;
        $this->user = $user;
        $this->loan_interest_period = $loan_interest_period;
        $this->loan_duration_period = $loan_duration_period;
        $this->resultCacheKey = $resultCacheKey;
        $this->suppressNotification = (bool) $suppressNotification;
    }

    /**
     * Execute the job.
     */
    public function handle()
    {
        Log::info('ProcessBulkLoansJob: handle() started', ['file' => $this->filePath, 'connection' => DB::getDefaultConnection()]);

        DB::reconnect();

        Log::info('ProcessBulkLoansJob: reconnected', ['transaction_level' => DB::transactionLevel()]);

        $path = storage_path("app/{$this->filePath}");

        $errors = [];
        $successCount = 0;
        $handle = null; //  define upfront to avoid undefined variable

        // try {
        if (!file_exists($path)) {
            $errors[] = "CSV file not found: {$this->filePath}";
            if (!$this->suppressNotification) {
                $this->notifyUser("CSV file not found: {$this->filePath}", $successCount, count($errors));
            }
            $this->storeSummaryResult([
                'success' => false,
                'message' => "CSV file not found: {$this->filePath}",
                'processed_count' => 0,
                'inserted_count' => 0,
                'loan_account_numbers' => [],
                'errors' => $errors,
            ]);
            return;
        }

        $handle = fopen($path, 'r');
        if (!$handle) {
            $errors[] = "Unable to open CSV file: {$this->filePath}";
            if (!$this->suppressNotification) {
                $this->notifyUser("Unable to open CSV file: {$this->filePath}", $successCount, count($errors));
            }
            $this->storeSummaryResult([
                'success' => false,
                'message' => "Unable to open CSV file: {$this->filePath}",
                'processed_count' => 0,
                'inserted_count' => 0,
                'loan_account_numbers' => [],
                'errors' => $errors,
            ]);
            return;
        }

        $headers = fgetcsv($handle, 0, ',');
        if (!$headers) {
            $errors[] = "Invalid or empty CSV header in file: {$this->filePath}";
            if (!$this->suppressNotification) {
                $this->notifyUser("Invalid or empty CSV header in file: {$this->filePath}", $successCount, count($errors));
            }
            $this->storeSummaryResult([
                'success' => false,
                'message' => "Invalid or empty CSV header in file: {$this->filePath}",
                'processed_count' => 0,
                'inserted_count' => 0,
                'loan_account_numbers' => [],
                'errors' => $errors,
            ]);
            return;
        }

        $rowCount = 0;


        // Preload lookups once
        DB::disableQueryLog();

        $companyId = (int) $this->user->company_id;
        $today = business_date($companyId);
        // Preload existing BVNs for this company (flip for O(1) checks)
        $existingBvns = DB::table('borrowers')
            ->where('company_id', $companyId)
            ->pluck('id', 'unique_number')
            ->filter() // remove empty
            ->toArray();
        // $existingBvns = array_flip($existingBvns); // keys => true for fast isset

        $loanProducts = LoanProduct::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->pluck('id', 'loan_product_name')
            ->mapWithKeys(fn($id, $name) => [strtolower(trim($name)) => $id])
            ->toArray();

        // Preload existing loan numbers for fast lookup
        $existingLoanNumbers = Loan::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->pluck('loan_account_number')
            ->filter()
            ->toArray();
        $existingLoanNumbers = array_map('strtolower', $existingLoanNumbers); // normalize
        $existingLoanNumbers = array_flip($existingLoanNumbers);

        // Generate new application ID
        $latestApplication = Loan::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->latest('application_id')->first();
        $newApplicationId = $latestApplication ? $latestApplication->application_id + 1 : 10001;
        $batchSize = 1000;
        $seenLoanNumbers = [];
        $insertedCount = 0;
        $processedLoanAccountNumbers = [];
        $batchLoans = [];
        $batchHistories = [];
        $skipFeeAccountNumbers = [];
        $batchRepaymentStartDates = []; // [loan_account_number => repayment_start_date]

        Log::info('ProcessBulkLoansJob: preloads done', [
            'company_id'    => $companyId,
            'borrowers'     => count($existingBvns),
            'loan_products' => count($loanProducts),
        ]);

        DB::beginTransaction();
        Log::info('ProcessBulkLoansJob: transaction opened', ['transaction_level' => DB::transactionLevel()]);

        try {

            while (($data = fgetcsv($handle, 1000, ',')) !== false) {
                $rowCount++;

                try {
                    $record = [];
                    $record['accrued_interest'] = 0;
                    $customFieldValues = [];

                    foreach ($headers as $index => $header) {
                        $header = trim($header);

                        switch (strtolower($header)) {
                            case 'bvn':  //BVN
                                $record['bvn'] = $data[$index] ?? null;
                                break;
                            case 'nuban':  //BVN
                                $record['nuban'] = $data[$index] ?? null;
                                break;
                            case 'account number':
                            case 'account no':
                            case 'account no.':
                                $record['account_number'] = $data[$index] ?? null;
                                break;

                            case 'loan product':
                            case 'product':
                                $record['loan_product'] = $data[$index] ?? null;
                                break;
                            case 'account officer':
                                $record['disbursed_by'] = $data[$index] ?? null;
                                break;
                            case 'loan amount':
                                $record['loan_amount'] = str_replace(',', '', $data[$index] ?? null);
                                break;
                            case 'disbursement date':
                                $record['disbursement_date'] = parseDate($data[$index]) ?? null;
                                $record['loan_release_date'] = parseDate($data[$index]) ?? null;
                                break;
                            case 'repayment start date':
                                $record['repayment_start_date'] = parseDate($data[$index]) ?? null;
                                break;
                            case 'maturation date':
                                $record['maturity_date'] = parseDate($data[$index]) ?? null;
                                break;
                            case 'loan interest rate':
                            case 'interest rate':
                                if ($this->loan_interest_period == 'day') {
                                    // Convert daily rate to monthly (approx)
                                    $record['loan_interest'] = (floatval($data[$index]) * 30) ?? null;
                                } elseif ($this->loan_interest_period == 'month') {
                                    // Already monthly
                                    $record['loan_interest'] = $data[$index] ?? null;
                                } elseif ($this->loan_interest_period == 'year') {
                                    // Convert annual rate to monthly
                                    $record['loan_interest'] = (floatval($data[$index]) / 12) ?? null;
                                }
                                // $record['loan_interest_period'] = ucfirst($this->loan_interest_period);
                                $record['loan_interest_period'] = 'Month'; 
                                $record['yearly_interest_rate'] = $data[$index] ?? null;
                                break;

                            case 'duration':
                            case 'tenure':
                            case 'loan duration':
                                if ($this->loan_duration_period == 'days') {
                                    // Convert days to months (approximate)
                                    $record['loan_duration'] = round((floatval($data[$index]) / 30), 2) ?? null;
                                    $record['number_of_repayments'] = ceil((floatval($data[$index]) ?? 0) / 30);
                                } elseif ($this->loan_duration_period == 'months') {
                                    // Already in months
                                    $record['loan_duration'] = $data[$index] ?? null;
                                    $record['number_of_repayments'] = (int) ($data[$index] ?? 0);
                                } elseif ($this->loan_duration_period == 'years') {
                                    // Convert years to months
                                    $record['loan_duration'] = (floatval($data[$index]) * 12) ?? null;
                                    $record['number_of_repayments'] = (floatval($data[$index]) ?? 0) * 12;
                                }

                                $record['tenure'] = str_replace(',', '', $data[$index] ?? null);

                                // $record['loan_duration_period'] = ucfirst($this->loan_duration_period);
                                $record['loan_duration_period'] = 'Months'; //default
                                break;

                            case 'repayment mode':
                                $record['repayment_cycle'] = $data[$index] ?? 'Monthly';
                                break;

                            case 'customer name':
                                $record['borrower_name'] = json_encode($data[$index]) ?? null;
                                break;
                            case 'loan arrears': // past_due
                                $record['loan_arrears'] = (float)str_replace(',', '', trim($data[$index] ?? ''));
                                break;
                            case 'principal balance': // principal_balance
                                $record['principal_balance'] = (float)str_replace(',', '', trim($data[$index] ?? ''));
                                break;
                            case 'days overdue':
                                $record['days_past_due'] = $data[$index] ?? null;
                                break;
                            case 'paid principal':
                                $record['paid_principal'] = (float)str_replace(',', '', trim($data[$index] ?? ''));
                                break;
                            case 'paid interest':
                                $record['paid_interest'] = (float)str_replace(',', '', trim($data[$index] ?? ''));
                                break;
                            case 'interest receivable':
                                $record['accrued_interest'] = (float)str_replace(',', '', trim($data[$index] ?? ''));
                                break;
                            case 'total outstanding amount':
                                $record['total_outstanding_amount'] = (float)str_replace(',', '', trim($data[$index] ?? ''));
                                break;
                            case 'total outstanding principal':
                                $record['total_outstanding_principal'] = (float)str_replace(',', '', trim($data[$index] ?? ''));
                                break;
                            case 'last repayment date':
                                $record['last_repayment'] = $data[$index] ?? null;
                                break;
                            case 'past due principal':
                                $record['past_due_principal'] = (float)str_replace(',', '', trim($data[$index] ?? ''));
                                break;
                            case 'past due interest':
                                $record['past_due_interest'] = (float)str_replace(',', '', trim($data[$index] ?? ''));
                                break;
                            case 'due interest':
                                $record['due_interest'] = (float)str_replace(',', '', trim($data[$index] ?? ''));
                                break;
                            case 'past due date':
                                $record['past_due_date'] = $data[$index] ?? null;
                                break;
                            case 'last payment amount':
                                $record['last_payment_amount'] = (float)str_replace(',', '', trim($data[$index] ?? ''));
                                break;
                            case 'effective date':
                                $record['interest_start_date'] = parseDate($data[$index] ?? null);
                                break;
                            case 'status':
                                $record['status'] = $data[$index] ?? null;
                                break;
                            case 'customer account balance':
                                $record['loan_account_balance'] = str_replace(',', '', $data[$index] ?? null);
                                break;
                            case 'last repayment amount':
                                $record['last_repayment_amount'] = $data[$index] ?? null;
                                break;
                            case 'fees':
                                $record['fees'] = $data[$index] ?? null;
                                break;
                            default:
                                $customFieldValues[] = [
                                    'field_name' => $header,
                                    'value' => $data[$index] ?? null,
                                ];
                                break;
                        }
                    }

                    // Correct number_of_repayments based on repayment cycle.
                    // The column loop sets it from duration alone (monthly assumption).
                    // Quarterly needs ÷3; end-of-contract is always 1.
                    $cycleNorm = strtolower(trim($record['repayment_cycle'] ?? ''));
                    if (str_contains($cycleNorm, 'quarterly')) {
                        $durationMonths = floatval($record['loan_duration'] ?? 0);
                        $record['number_of_repayments'] = max(1, (int) ceil($durationMonths / 3));
                    } elseif (str_contains($cycleNorm, 'end of contract') || str_contains($cycleNorm, 'end_of_contract') || str_contains($cycleNorm, 'lump')) {
                        $record['number_of_repayments'] = 1;
                    }

                    //if postJournals is true, then
                    //calculate interest receivable if not provided by checking if the today is greater than interest start date, get the no of days difference and mulply by daily interest to get interest receivable

                    if (($this->postJournals == 1 || $this->postJournals == '1') && empty($record['accrued_interest'])) {
                        $interestStartDate = isset($record['interest_start_date']) ? Carbon::parse($record['interest_start_date']) : null;
                        $businessToday = Carbon::parse($today);

                        if ($interestStartDate && $businessToday->greaterThan($interestStartDate)) {
                            $daysDifference = (int) $businessToday->diffInDays($interestStartDate, true);
                            $dailyInterestRate = (floatval($record['loan_interest'] ?? 0) / 30) / 100; // Assuming monthly interest rate
                            $principalAmount = floatval($record['loan_amount'] ?? 0);

                            $accruedInterest = $principalAmount * $dailyInterestRate * $daysDifference;
                            $record['accrued_interest'] = round($accruedInterest, 2);
                        } else {
                            $record['accrued_interest'] = 0;
                        }
                    }




                    // Skip invalid rows
                    if (empty($record['loan_amount'])) {
                        $errors[] = "Row {$rowCount}: Missing principal or loan amount";
                        continue;
                    }

                    // Retrieve borrower by unique_number or account_number
                    $borrowerId = $existingBvns[$record['nuban']] ?? null;
                    if (!$borrowerId) {
                        $errors[] = "Batch posting failed: Borrower $borrowerId not found !";
                        continue; // skip row if borrower missing
                    }

                    // Extract and trim values
                    $loanReleaseDate = trim($record['loan_release_date'] ?? '');
                    $nextRepaymentDate = trim($record['interest_start_date'] ?? '');

                    // repayment start date is the date to generate schedule
                    $chosenDate = $nextRepaymentDate ?: $loanReleaseDate;
                    if (empty($chosenDate)) {
                        $errors[] = "Row {$rowCount}: Missing loan_release_date/interest_start_date";
                        Log::warning('ProcessBulkLoansJob: missing dates for schedule start', [
                            'row' => $rowCount,
                            'account_number' => $record['account_number'] ?? null,
                            'loan_release_date' => $loanReleaseDate,
                            'interest_start_date' => $nextRepaymentDate,
                        ]);
                        continue;
                    }

                    $chosenDate = Carbon::parse($chosenDate);
                    $formattedLoanReleaseDate = $chosenDate->format('Y-m-d');
                    // dd($formattedLoanReleaseDate);
                    // Interest calculation
                    $interestRateDecimal = floatval(str_replace('%', '', $record['loan_interest'])) / 100;
                    //principal * annual rate / 100 * duration days / 365

                    if($record['number_of_repayments']==1){
                        //means its lump sum, one schedule, interest amount should be in days not months
                        $interestAmount = floatval($record['loan_amount']) * ($interestRateDecimal / 30) * floatval($record['tenure']);
                   

                    }else{
                        $interestAmount = floatval($record['loan_amount']) * $interestRateDecimal * floatval($record['loan_duration']);
                    }


                    // Validate loan product
                    $loanProductName = strtolower(trim($record['loan_product'] ?? ''));
                    $loan_product = $loanProducts[$loanProductName] ?? null;

                    if (!$loan_product) {
                        $errors[] = "Row {$rowCount}: Loan Product '{$record['loan_product']}' not found";
                        continue;
                    }

                    // Check duplicate loan number
                    if (!empty($record['account_number'])) {
                        $normalizedLoanNumber = strtolower($record['account_number']);

                        if (isset($existingLoanNumbers[$normalizedLoanNumber])) {
                            $errors[] = "Row {$rowCount}: Loan number '{$record['account_number']}' already exists";
                            continue;
                        }

                        if (isset($seenLoanNumbers[$normalizedLoanNumber])) {
                            $errors[] = "Row {$rowCount}: Duplicate loan number in file '{$record['account_number']}'";
                            continue;
                        }

                        $seenLoanNumbers[$normalizedLoanNumber] = true;
                    }


                    // Prepare loan record
                    $loan = [
                        'application_id' => $newApplicationId++,
                        'borrower_id' => $borrowerId,
                        'loan_amount' => $record['loan_amount'] ?? null,
                        'disbursement_date' => $record['disbursement_date'] ?? null,
                        'loan_release_date' => $formattedLoanReleaseDate,
                        'maturity_date' => $record['maturity_date'] ?? null,
                        'disbursed_by' => $record['disbursed_by'] ?? null,
                        'interest_amount' => $interestAmount,
                        'loan_interest_rate' => $record['loan_interest'] ?? null,
                        'loan_interest_period' => $record['loan_interest_period'] ?? null,
                        'interest_type' => 'percentage',
                        'interest_method' => 'flat_rate',
                        'loan_duration' => $record['loan_duration'] ?? null,
                        'loan_duration_period' => $record['loan_duration_period'] ?? null,
                        'repayment_cycle' => $record['repayment_cycle'] ?? null,
                        'number_of_repayments' => $record['number_of_repayments'] ?? null,
                        'provision_status' => $record['status'] ?? 'Performing',
                        'loan_product_id' => $loan_product,
                        'loan_account_number' => $record['account_number'] ?? $newApplicationId,
                        'branch_id' => $this->user->branch_id,
                        'company_id' => $this->user->company_id,
                        'loan_status' => isset($record['status']) && strtolower($record['status']) != 'performing' ? "missed repayment" : "open",
                        'loan_status_name' => 'Open',
                        'interest_start_date' => $record['interest_start_date'] ?? null,
                        'principal_balance' => $record['principal_balance'] ?? null,
                        'paid_principal' => $record['paid_principal'] ?? null,
                        'paid_interest' => $record['paid_interest'] ?? null,
                        'total_outstanding_amount' => $record['total_outstanding_amount'] ?? null,
                        'loan_account_balance' =>  $record['loan_account_balance'] ?? null,
                        'past_due_principal' => $record['past_due_principal'] ?? null,
                        'past_due_interest' => $record['past_due_interest'] ?? null,
                        'due_interest' => $record['due_interest'] ?? null,
                        'due_principal' => ($record['loan_amount'] - $record['principal_balance']) ?? null,
                        'last_payment_amount' => $record['last_payment_amount'] ?? null,
                        'total_outstanding_principal' => $record['total_outstanding_principal'] ?? null,
                        'loan_arrears' => $record['loan_arrears'] ?? null,
                        'borrower_name' => $record['borrower_name'] ?? null,
                        'past_due_date' => parseDate($record['past_due_date']) ?? null,
                        'accrued_interest' => $record['accrued_interest'],
                        'days_past_due' => $record['days_past_due'] ?? null,
                        'created_at' => $today,
                        'updated_at' => $today,
                    ];

                    // dd($loan,  $record['past_due_date'] );
                    //build the customer savings transaction and update the customer balance

                    $batchLoans[] = $loan;
                    if (!empty($loan['loan_account_number'])) {
                        $processedLoanAccountNumbers[] = (string) $loan['loan_account_number'];
                        // Track repayment_start_date for the merge step (not stored on the loan record)
                        $batchRepaymentStartDates[$loan['loan_account_number']] = $record['repayment_start_date'] ?? null;
                        if (strtolower(trim($record['fees'] ?? '')) === 'no') {
                            $skipFeeAccountNumbers[$loan['loan_account_number']] = true;
                        }
                    }
                    $successCount++;

                    // Loan status history entry
                    $batchHistories[] = [
                        'company_id' => $this->user->company_id,
                        'account_number' => $record['account_number'],
                        'status' => 'imported',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];

                    // dd(count($batchLoans),  $batchSize, count($batchLoans) >= $batchSize, $batchLoans);
                    // When batch size is reached, insert and generate schedules
                    if (count($batchLoans) >= $batchSize) {

                        Log::info('ProcessBulkLoansJob: upserting batch', ['count' => count($batchLoans), 'tx_level' => DB::transactionLevel()]);

                        try {

                            // DB::table('loans')->insertOrIgnore($batchLoans);
                            DB::table('loans')->upsert(
                                $batchLoans,
                                ['loan_account_number', 'company_id'], // Unique identifier
                                [
                                    'loan_amount',
                                    'disbursement_date',
                                    'loan_release_date',
                                    'maturity_date',
                                    'disbursed_by',
                                    'interest_amount',
                                    'loan_interest_rate',
                                    'loan_interest_period',
                                    'interest_type',
                                    'interest_method',
                                    'loan_duration',
                                    'loan_duration_period',
                                    'repayment_cycle',
                                    'number_of_repayments',
                                    'provision_status',
                                    'loan_product_id',
                                    'loan_account_number',
                                    'branch_id',
                                    'company_id',
                                    'loan_status',
                                    'loan_status_name',
                                    'interest_start_date',
                                    'principal_balance',
                                    'paid_principal',
                                    'paid_interest',
                                    'total_outstanding_amount',
                                    'loan_account_balance',
                                    'past_due_principal',
                                    'past_due_interest',
                                    'due_interest',
                                    'due_principal',
                                    'last_payment_amount',
                                    'total_outstanding_principal',
                                    'loan_arrears',
                                    'borrower_name',
                                    'past_due_date',
                                    'next_repayment_date', // Make sure this is included!
                                    'accrued_interest',
                                    'days_past_due'

                                ]
                            );
                        } catch (\Exception $e) {
                            Log::error('ProcessBulkLoansJob: batch upsert failed', ['message' => $e->getMessage(), 'file' => $e->getFile(), 'line' => $e->getLine()]);
                            $errors[] = "Batch insert failed: database error — see server logs for details.";
                            throw new \RuntimeException("Batch insert failed: database error.", 0, $e);
                        }

                        Log::info('ProcessBulkLoansJob: upsert done', ['tx_level' => DB::transactionLevel()]);

                        // Fetch the inserted loan IDs (keyed by account number to resolve skip list)
                        $loanIdMap = Loan::withoutGlobalScopes()
                            ->where('company_id', $companyId)
                            ->whereIn('loan_account_number', array_column($batchLoans, 'loan_account_number'))
                            ->pluck('id', 'loan_account_number')
                            ->toArray();
                        $loanIds = array_values($loanIdMap);

                        $skipFeeIds = array_values(array_filter(
                            array_map(fn($acct) => $loanIdMap[$acct] ?? null, array_keys($skipFeeAccountNumbers))
                        ));

                        $insertedCount += count($loanIds);

                        // Dispatch background jobs
                        \Log::info("Dispatching background jobs for batch of " . count($loanIds) . " loans.");

                        // dd($loanIds, $this->postJournals, $this->postJournals==1);

                        if ($this->disburseLoan == 1 || $this->disburseLoan == "1") {
                            Log::info('ProcessBulkLoansJob: before DisburseBatchLoansJob', ['tx_level' => DB::transactionLevel()]);
                            \App\Jobs\DisburseBatchLoansJob::dispatchSync($loanIds, $this->user->company_id, $skipFeeIds);
                            Log::info('ProcessBulkLoansJob: after DisburseBatchLoansJob', ['tx_level' => DB::transactionLevel()]);
                            HandleLoanOffsetJob::dispatchSync($loanIds);
                            Log::info('ProcessBulkLoansJob: after HandleLoanOffsetJob', ['tx_level' => DB::transactionLevel()]);
                        }

                        if ($this->generateSchedule == 1 || $this->generateSchedule == "1") {
                            Log::info('ProcessBulkLoansJob: before GenerateBatchLoanSchedulesJob', ['tx_level' => DB::transactionLevel()]);
                            \App\Jobs\GenerateBatchLoanSchedulesJob::dispatchSync($loanIds, $this->user->company_id);
                            Log::info('ProcessBulkLoansJob: after GenerateBatchLoanSchedulesJob', ['tx_level' => DB::transactionLevel()]);
                            $this->mergeBatchSchedules($loanIds, $loanIdMap, $batchRepaymentStartDates, $companyId);
                            Log::info('ProcessBulkLoansJob: after mergeBatchSchedules', ['tx_level' => DB::transactionLevel()]);
                        }

                        if ($this->postJournals == 1 || $this->postJournals == '1') {
                            Log::info('ProcessBulkLoansJob: before PostLoansJournalsJob', ['tx_level' => DB::transactionLevel()]);
                            \App\Jobs\PostLoansJournalsJob::dispatchSync($loanIds, $this->user->company_id);
                            Log::info('ProcessBulkLoansJob: after PostLoansJournalsJob', ['tx_level' => DB::transactionLevel()]);
                        }


                        foreach ($batchLoans as $loanRow) {
                            $normalizedLoanNumber = strtolower($loanRow['loan_account_number'] ?? '');
                            if ($normalizedLoanNumber !== '') {
                                $existingLoanNumbers[$normalizedLoanNumber] = true;
                            }
                        }

                        $batchLoans = [];
                        $batchHistories = [];
                        $skipFeeAccountNumbers = [];
                        $batchRepaymentStartDates = [];
                        DB::select('SELECT 1');
                    }
                } catch (\Exception $e) {
                    Log::error('ProcessBulkLoansJob: row failed', [
                        'row'                  => $rowCount,
                        'account_number'       => $record['account_number'] ?? null,
                        'nuban'                => $record['nuban'] ?? null,
                        'loan_product'         => $record['loan_product'] ?? null,
                        'disbursement_date'    => $record['disbursement_date'] ?? null,
                        'loan_release_date'    => $record['loan_release_date'] ?? null,
                        'repayment_start_date' => $record['repayment_start_date'] ?? null,
                        'interest_start_date'  => $record['interest_start_date'] ?? null,
                        'maturity_date'        => $record['maturity_date'] ?? null,
                        'past_due_date'        => $record['past_due_date'] ?? null,
                        'raw_data'             => $data ?? null,
                        'message'              => $e->getMessage(),
                        'trace'                => $e->getFile() . ':' . $e->getLine(),
                    ]);
                    $errors[] = "Row {$rowCount}: " . $e->getMessage();
                    continue;
                }
            }

            fclose($handle);

            // Insert any remaining loans
            if (!empty($batchLoans)) {
                // Insert final batch
                Log::debug('ProcessBulkLoansJob: final batch insert', [
                    'batch_count' => count($batchLoans),
                ]);

                try {

                    // DB::table('loans')->insertOrIgnore($batchLoans);
                    DB::table('loans')->upsert(
                        $batchLoans,
                        ['loan_account_number', 'company_id'], // Unique identifier
                        [
                            'loan_amount',
                            'disbursement_date',
                            'loan_release_date',
                            'maturity_date',
                            'disbursed_by',
                            'interest_amount',
                            'disbursement_date',
                            'loan_interest_rate',
                            'loan_interest_period',
                            'interest_type',
                            'interest_method',
                            'loan_duration',
                            'loan_duration_period',
                            'repayment_cycle',
                            'number_of_repayments',
                            'provision_status',
                            'loan_product_id',
                            'loan_account_number',
                            'branch_id',
                            'company_id',
                            'loan_status',
                            'loan_status_name',
                            'interest_start_date',
                            'principal_balance',
                            'paid_principal',
                            'paid_interest',
                            'total_outstanding_amount',
                            'loan_account_balance',
                            'past_due_principal',
                            'past_due_interest',
                            'due_interest',
                            'due_principal',
                            'last_payment_amount',
                            'total_outstanding_principal',
                            'loan_arrears',
                            'borrower_name',
                            'past_due_date',
                            'next_repayment_date', // Make sure this is included!
                            'accrued_interest',
                            'days_past_due'
                        ]
                    );
                } catch (\Exception $e) {
                    Log::error('ProcessBulkLoansJob: final batch upsert failed', ['message' => $e->getMessage(), 'file' => $e->getFile(), 'line' => $e->getLine()]);
                    $errors[] = "Final batch insert failed: database error — see server logs for details.";
                    throw new \RuntimeException("Final batch insert failed: database error.", 0, $e);
                }

                $loanIdMap = Loan::withoutGlobalScopes()
                    ->where('company_id', $companyId)
                    ->whereIn('loan_account_number', array_column($batchLoans, 'loan_account_number'))
                    ->pluck('id', 'loan_account_number')
                    ->toArray();
                $loanIds = array_values($loanIdMap);

                $skipFeeIds = array_values(array_filter(
                    array_map(fn($acct) => $loanIdMap[$acct] ?? null, array_keys($skipFeeAccountNumbers))
                ));

                $insertedCount += count($loanIds);

                foreach ($batchLoans as $loanRow) {
                    $normalizedLoanNumber = strtolower($loanRow['loan_account_number'] ?? '');
                    if ($normalizedLoanNumber !== '') {
                        $existingLoanNumbers[$normalizedLoanNumber] = true;
                    }
                }

                \Log::info("Final batch of " . count($batchLoans) . " loans inserted. Total inserted so far: {$successCount}");

                // Dispatch background jobs
                \Log::info("Dispatching background jobs for batch of " . count($loanIds) . " loans.");

                if ($this->disburseLoan == 1 || $this->disburseLoan == "1") {
                    \App\Jobs\DisburseBatchLoansJob::dispatchSync($loanIds, $this->user->company_id, $skipFeeIds);
                    HandleLoanOffsetJob::dispatchSync($loanIds);
                }

                if ($this->generateSchedule == 1 || $this->generateSchedule == "1") {
                    \App\Jobs\GenerateBatchLoanSchedulesJob::dispatchSync($loanIds, $this->user->company_id);
                    $this->mergeBatchSchedules($loanIds, $loanIdMap, $batchRepaymentStartDates, $companyId);
                }

                if ($this->postJournals == 1 || $this->postJournals == '1') {
                    \App\Jobs\PostLoansJournalsJob::dispatchSync($loanIds, $this->user->company_id);
                }

            }

            if (!empty($errors)) {
                \Log::warning('ProcessBulkLoansJob: rows failed validation — rolling back', [
                    'total_processed' => $successCount,
                    'errors' => $errors,
                ]);
                throw new \RuntimeException('Bulk loan import failed: ' . count($errors) . ' row(s) had errors. No records were committed. Check logs for details.');
            }

            Log::info('ProcessBulkLoansJob: about to commit', ['tx_level' => DB::transactionLevel(), 'inserted' => $insertedCount]);
            DB::commit();
            Log::info('ProcessBulkLoansJob: committed successfully');

            if ($this->user && !$this->suppressNotification) {
                $this->notifyUser(
                    "Import completed. {$successCount} loans processed. Inserted: {$insertedCount}.",
                    $successCount,
                    count($errors)
                );
            }

            $this->storeSummaryResult([
                'success' => true,
                'message' => "Import completed. {$successCount} loans processed. Inserted: {$insertedCount}.",
                'processed_count' => $successCount,
                'inserted_count' => $insertedCount,
                'loan_account_numbers' => array_values(array_unique($processedLoanAccountNumbers)),
                'errors' => [],
            ]);

            return true;
        } catch (\Throwable $e) {
            
            Log::error('ProcessBulkLoansJob failed and rolled back.', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            
            if (!$this->suppressNotification) {
                $this->notifyUser('Bulk loan migration failed and was rolled back. See server logs for details.', 0, 1);
            }
            $this->storeSummaryResult([
                'success' => false,
                'message' => 'Bulk loan migration failed and was rolled back. See server logs for details.',
                'processed_count' => 0,
                'inserted_count' => 0,
                'loan_account_numbers' => [],
                'errors' => !empty($errors) ? $errors : ['A database error occurred. See server logs for details.'],
            ]);
            return false;
        }
    }



    /**
     * Notify user via email about the result of the bulk loan upload.
     */

    protected function storeSummaryResult(array $summary): void
    {
        if (!$this->resultCacheKey) {
            return;
        }

        Cache::put($this->resultCacheKey, $summary, now()->addMinutes(15));
    }

    /**
     * Step 2+3+4 after GenerateBatchLoanSchedulesJob:
     *  - Zero pre-start schedules and absorb their amounts into the last schedule
     *  - Run scoped provisioning to mark completed schedules and write DPD fields
     *
     * @param  array  $loanIds              IDs of the current batch
     * @param  array  $loanIdMap            [loan_account_number => loan_id]
     * @param  array  $batchRepaymentStartDates  [loan_account_number => repayment_start_date|null]
     * @param  int    $companyId
     */
    private function mergeBatchSchedules(
        array $loanIds,
        array $loanIdMap,
        array $batchRepaymentStartDates,
        int   $companyId
    ): void {
        // Build merge map: [loan_id => repayment_start_date] for loans that have one
        $mergeMap = [];
        foreach ($batchRepaymentStartDates as $accountNumber => $startDate) {
            if (empty($startDate)) {
                continue;
            }
            $loanId = $loanIdMap[$accountNumber] ?? null;
            if ($loanId !== null) {
                $mergeMap[(int) $loanId] = $startDate;
            }
        }

        if (!empty($mergeMap)) {
            // Load loans (need loan_amount + interest_amount for integrity checks)
            $loans = DB::table('loans')
                ->whereIn('id', array_keys($mergeMap))
                ->select(['id', 'loan_amount', 'interest_amount'])
                ->get()
                ->keyBy('id');

            // Load all schedules for these loans in one query (already ordered)
            $allSchedulesByLoan = DB::table('schedules')
                ->whereIn('loan_id', array_keys($mergeMap))
                ->orderBy('repayment_date')
                ->orderBy('id')
                ->get()
                ->groupBy('loan_id');

            // Collect bulk writes so we issue as few queries as possible
            $allSourceIds          = [];
            $targetUpdates         = []; // [[id, principal, interest, due_amount], ...]
            $principalBalanceMap   = []; // [schedule_id => new principal_balance]

            foreach ($mergeMap as $loanId => $rawStartDate) {
                $startDate    = Carbon::parse($rawStartDate)->startOfDay();
                $loan         = $loans->get($loanId);
                if (!$loan) {
                    continue;
                }

                $allSchedules = $allSchedulesByLoan->get($loanId, collect());
                if ($allSchedules->isEmpty()) {
                    continue;
                }

                // Target = last schedule by repayment_date
                $target = $allSchedules->sortByDesc('repayment_date')->first();

                // Sources = before start_date, excluding target
                $sources = $allSchedules->filter(
                    fn($s) => Carbon::parse($s->repayment_date)->lt($startDate) && $s->id !== $target->id
                )->values();

                if ($sources->isEmpty()) {
                    continue;
                }

                // Live = on/after start_date, excluding target
                $live = $allSchedules->filter(
                    fn($s) => !Carbon::parse($s->repayment_date)->lt($startDate) && $s->id !== $target->id
                )->values();

                $loanPrincipal          = round((float) $loan->loan_amount, 2);
                $canonicalTotalInterest = round((float) $allSchedules->sum('interest_repayment'), 2);
                $livePrincipalSum       = round((float) $live->sum('loan_amount'), 2);
                $liveInterestSum        = round((float) $live->sum('interest_repayment'), 2);

                // Subtractive — immune to any prior per-schedule rounding drift
                $correctTargetPrincipal = round($loanPrincipal - $livePrincipalSum, 2);
                $correctTargetInterest  = round($canonicalTotalInterest - $liveInterestSum, 2);
                $correctTargetDueAmount = round($correctTargetPrincipal + $correctTargetInterest, 2);

                // Integrity check 11: principal sum after merge must equal loan.loan_amount
                $projectedPrincipalSum = round($livePrincipalSum + $correctTargetPrincipal, 2);
                if ($projectedPrincipalSum !== $loanPrincipal) {
                    throw new \RuntimeException(
                        "Merge integrity check (principal) failed for loan {$loanId}: " .
                        "projected sum {$projectedPrincipalSum} ≠ loan_amount {$loanPrincipal}"
                    );
                }

                // Integrity check 12: total schedule interest ≈ loan.interest_amount (±1 tolerance)
                $expectedInterest = round((float) $loan->interest_amount, 2);
                if ($expectedInterest > 0 && abs($canonicalTotalInterest - $expectedInterest) > 1.0) {
                    throw new \RuntimeException(
                        "Merge integrity check (interest) failed for loan {$loanId}: " .
                        "schedule total {$canonicalTotalInterest} ≠ interest_amount {$expectedInterest} (diff > 1)"
                    );
                }

                // Collect source IDs to zero
                foreach ($sources as $s) {
                    $allSourceIds[] = $s->id;
                }

                $targetUpdates[] = [
                    'id'        => $target->id,
                    'principal' => $correctTargetPrincipal,
                    'interest'  => $correctTargetInterest,
                    'due'       => $correctTargetDueAmount,
                ];

                // Compute new principal_balance for every schedule on this loan
                $sourceIdSet = array_flip($sources->pluck('id')->all());
                $updatedAmounts = [];
                foreach ($allSchedules as $s) {
                    if (isset($sourceIdSet[$s->id])) {
                        $updatedAmounts[$s->id] = 0.0;
                    } elseif ($s->id === $target->id) {
                        $updatedAmounts[$s->id] = $correctTargetPrincipal;
                    } else {
                        $updatedAmounts[$s->id] = (float) $s->loan_amount;
                    }
                }

                $totalPrincipal = (float) array_sum($updatedAmounts);
                $running        = 0.0;
                foreach ($allSchedules as $s) {
                    $running                        = round($running + ($updatedAmounts[$s->id] ?? 0.0), 2);
                    $principalBalanceMap[$s->id]    = round(max(0.0, $totalPrincipal - $running), 2);
                }

                Log::info("ProcessBulkLoansJob merge: loan {$loanId} — zeroing {$sources->count()} source(s), " .
                    "target principal={$correctTargetPrincipal}, interest={$correctTargetInterest}");
            }

            // ── Apply source zeros in one UPDATE ────────────────────────────────────
            if (!empty($allSourceIds)) {
                foreach (array_chunk($allSourceIds, 1000) as $chunk) {
                    DB::table('schedules')
                        ->whereIn('id', $chunk)
                        ->update([
                            'loan_amount'        => 0,
                            'interest_repayment' => 0,
                            'due_amount'         => 0,
                            'status'             => 'completed',
                            'updated_at'         => now(),
                        ]);
                }
            }

            // ── Apply target updates via CASE WHEN ──────────────────────────────────
            if (!empty($targetUpdates)) {
                $whenPrincipal    = '';
                $whenInterest     = '';
                $whenDue          = '';
                $bindPrincipal    = [];
                $bindInterest     = [];
                $bindDue          = [];
                $targetIds        = [];

                foreach ($targetUpdates as $row) {
                    $id             = (int) $row['id'];
                    $whenPrincipal .= " WHEN {$id} THEN ?";
                    $whenInterest  .= " WHEN {$id} THEN ?";
                    $whenDue       .= " WHEN {$id} THEN ?";
                    $bindPrincipal[]  = $row['principal'];
                    $bindInterest[]   = $row['interest'];
                    $bindDue[]        = $row['due'];
                    $targetIds[]      = $id;
                }

                $inList   = implode(',', $targetIds);
                $bindings = array_merge($bindPrincipal, $bindInterest, $bindDue);

                DB::update("
                    UPDATE schedules SET
                        loan_amount        = CASE id {$whenPrincipal} END,
                        interest_repayment = CASE id {$whenInterest} END,
                        due_amount         = CASE id {$whenDue} END,
                        updated_at         = NOW()
                    WHERE id IN ({$inList})
                ", $bindings);
            }

            // ── Recompute principal_balance chain in chunks of 500 ──────────────────
            foreach (array_chunk($principalBalanceMap, 500, true) as $chunk) {
                $when     = '';
                $bindings = [];
                $ids      = [];
                foreach ($chunk as $schedId => $balance) {
                    $when     .= " WHEN {$schedId} THEN ?";
                    $bindings[] = $balance;
                    $ids[]      = $schedId;
                }
                DB::update(
                    "UPDATE schedules SET principal_balance = CASE id {$when} END, updated_at = NOW()
                     WHERE id IN (" . implode(',', $ids) . ")",
                    $bindings
                );
            }

            Log::info('ProcessBulkLoansJob: merge complete', [
                'loans_merged'   => count($targetUpdates),
                'sources_zeroed' => count($allSourceIds),
            ]);
        }

        // ── Scoped provisioning: mark completed schedules + write DPD ───────────────
        // Runs for all loans in the batch (merge or not) so paid_principal/interest
        // is used to infer completed status and days_past_due is written back.
        if (!empty($loanIds)) {
            try {
                app(LoanProvisioningReportService::class)
                    ->getComputedMap($companyId, true, true, $loanIds);
                Log::info('ProcessBulkLoansJob: provisioning pass complete', ['loan_count' => count($loanIds)]);
            } catch (\Throwable $e) {
                // Non-fatal: schedules are correct, DPD fields can be refreshed by next EOD
                Log::warning('ProcessBulkLoansJob: provisioning pass failed', ['message' => $e->getMessage()]);
            }
        }
    }
}
