<?php

namespace App\Jobs;

use App\Models\AccountGlMapping;
use App\Models\ChartOfAccount;
use App\Models\Loan;
use App\Models\Borrower;
use App\Models\LoanProduct;
use App\Models\Schedule;
use App\Models\CustomField;
use App\Models\CustomFieldValue;
use App\Models\FixedDeposit;
use App\Models\LoanStatusHistory;
use App\Models\Savings;
use App\Models\SavingsProduct;
use App\Services\FixedDepositLedgerService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use DateTime;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Unique;
use App\Jobs\Concerns\NotifiesUserOnCompletion;

class ProcessBulkFixedDepositJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, NotifiesUserOnCompletion;

    public int $timeout = 3600;
    public int $tries = 1;

    protected string $notifyType = 'fixed_deposits';

    protected $filePath;
    protected $generateSchedule;
    protected $user;
    protected $post_journal;
    protected $migration;
    protected $resultCacheKey;
    protected $suppressNotification;

    /**
     * Create a new job instance.
     */
    public function __construct($filePath, $user, $post_journal = null, $migration = null, $resultCacheKey = null, $suppressNotification = false)
    {
        $this->filePath = $filePath;
        $this->user = $user;
        $this->post_journal = $post_journal;
        $this->migration  = $migration;
        $this->resultCacheKey = $resultCacheKey;
        $this->suppressNotification = (bool) $suppressNotification;
    }

    /**
     * Execute the job.
     */
    public function handle()
    {
        DB::reconnect();

        $path = storage_path("app/{$this->filePath}");
        $errors = [];
        $successCount = 0;
        $chunkSize = 500; // flush every 500 rows

        if (!file_exists($path)) {
            $errors[] = "CSV file not found: {$this->filePath}";
            if (!$this->suppressNotification) {
                $this->notifyUser("CSV file not found: {$this->filePath}", $successCount, count($errors));
            }
            $this->storeSummaryResult([
                'success' => false,
                'message' => "CSV file not found: {$this->filePath}",
                'success_count' => 0,
                'error_count' => 1,
                'fd_account_numbers' => [],
                'errors' => $errors,
            ]);
            return;
        }

        if (($handle = fopen($path, 'r')) === false) {
            $errors[] = "Unable to open CSV file: {$this->filePath}";
            if (!$this->suppressNotification) {
                $this->notifyUser("Unable to open CSV file: {$this->filePath}", $successCount, count($errors));
            }
            $this->storeSummaryResult([
                'success' => false,
                'message' => "Unable to open CSV file: {$this->filePath}",
                'success_count' => 0,
                'error_count' => 1,
                'fd_account_numbers' => [],
                'errors' => $errors,
            ]);
            return;
        }

        $headers = fgetcsv($handle, 1000, ',');
        $rowCount = 0;
        $today = business_date($this->user->company_id);
        $nowTs = now()->toDateTimeString();
        $savingsEvents = [];
        $journalRows = [];
        $migrationGl = ChartOfAccount::withoutGlobalScopes()
            ->where('code', '99999999')
            ->where('company_id', $this->user->company_id)
            ->first();
        $processedFdAccountNumbers = [];

        $borrowerCache = [];
        $productCache = [];
        $glCache = [];

        $formats = [
            //  numeric dates (MOST IMPORTANT)
            'm-d-Y',
            'd-m-Y',
            'd/m/Y',
            'd-m-y',
            'd/m/y',
            'd-M-y',
            'd-M-Y',
            'd/M/y',
            'd/M/Y',
            'j-M-y',
            'j-M-Y',
            'd M y',
            'd M Y'
        ];

        try {
        DB::beginTransaction();
        while (($data = fgetcsv($handle, 1000, ',')) !== false) {
            $rowCount++;
            $record = [];
            foreach ($headers as $index => $header) {
                $record[trim($header)] = $data[$index] ?? null;
            }

            // dd($record);
            if (empty($record['Amount']) || empty($record['Savings Product']) || empty($record['NUBAN'])) {
                $errors[] = "Row {$rowCount}: Missing required fields";
                continue;
            }

            $amount = floatval(str_replace(',', '', $record['Amount']));
            if ($amount <= 0) {
                $errors[] = "Row {$rowCount}: Invalid amount";
                continue;
            }

            $acctNo = trim($record['NUBAN']);
            if (!isset($borrowerCache[$acctNo])) {
                $borrowerCache[$acctNo] = Savings::withoutGlobalScopes()->with('borrower')->where('account_number', $acctNo)->where('company_id', $this->user->company_id)->first();
            }
            $saving = $borrowerCache[$acctNo];

           
            if (!$saving) {
                $errors[] = "Row {$rowCount}: Borrower not found for account number '{$acctNo}'";
                continue;
            }

            $startDt = $this->parseDate($record['Start Date'], $formats);
            $maturityDt = $this->parseDate($record['Maturation Date'], $formats);
            if (!$startDt || !$maturityDt) {
                $errors[] = "Row {$rowCount}: Invalid start or maturity date";
                continue;
            }

            
            $startDate = $startDt->format('Y-m-d');
            $maturityDate = $maturityDt->format('Y-m-d');

            $prodKey = $record['Savings Product'];
            if (!isset($productCache[$prodKey])) {
                $productCache[$prodKey] = SavingsProduct::withoutGlobalScopes()
                    ->where('product_name', 'LIKE', "{$prodKey}")
                    ->where('account_type', 'fixed_deposit')
                    ->where('company_id', $this->user->company_id)
                    ->first();
            }
            $fdProduct = $productCache[$prodKey];

            if (!$fdProduct) {
                $errors[] = "Row {$rowCount}: Savings product '{$prodKey}' not found";
                continue;
            }

            if (!isset($balanceFinal[$saving->id])) {
                $balanceFinal[$saving->id] = floatval($saving->available_balance);
            }


            if ($this->migration == 'yes') {
                //don't check for custom balances, just post to FD Journal only.

            } elseif ($this->post_journal === 'yes' && floatval($balanceFinal[$saving->id]) < floatval($amount)) {
                // dd($amount, $balanceFinal[$saving->id]);
                $errors[] = "Row {$rowCount}: Insufficient funds for savings_id {$saving->id}";
                \Log::info("Row {$rowCount}: Insufficient funds for savings_id {$saving->id}");
                continue;
            }



            // dd($record);

            try {
                $res = mapRolloverAndInterest($record['Roll Over Option'], $record['Interest Payment Type']);
            } catch (\InvalidArgumentException $e) {
                $errors[] = "Row {$rowCount}: " . $e->getMessage();
                continue;
            }

            // dd($record);
            try {
                $deposit = new FixedDeposit();
                $deposit->fd_account_no = $record['Account Number'];
                $deposit->amount = $amount;
                $deposit->interest_rate = $record['Interest Rate (%)'] ?? null;
                $deposit->duration_days = $record['Duration'] ?? null;
                $deposit->start_date = $startDate;
                $deposit->maturity_date = $maturityDate;
                $deposit->interest_payment_type = $res['interest_type'];
                $deposit->total_interest_payable = str_replace(',', '', $record['Total Interest Payable'] ?? 0);
                $deposit->total_interest_payable_to_date = str_replace(',', '', $record['Total Interest Payable To Date'] ?? 0);
                $deposit->total_interest_accrued = str_replace(',', '', $record['Total Interest Accrued'] ?? 0);
                $deposit->account_officer = $record['Account Officer'] ?? null;
                $deposit->roll_over_option = $res['roll_over_option'];
                $deposit->savings_product_id = $fdProduct->id;
                $deposit->account_type = 'fixed_deposit';
                $deposit->status = 'active';
                $deposit->owner_id = $saving->borrower_id;
                $deposit->owner = 'customer';
                $deposit->user_id = $this->user->id;
                $deposit->branch_id = $this->user->branch_id;
                $deposit->company_id = $this->user->company_id;
                $deposit->deposit_description = 'Uploaded Batch  - ' . now();
                $deposit->save();
                if (!empty($deposit->fd_account_no)) {
                    $processedFdAccountNumbers[] = (string) $deposit->fd_account_no;
                }
            } catch (\Throwable $e) {
                $errors[] = "Row {$rowCount}: Failed to create FixedDeposit: " . $e->getMessage();
                continue;
            }

            $name = $saving->account_name ?? $saving->borrower->first_name . ' ' .$saving->borrower->last_name ?? 'N/A';
            $narration = "Fixed Deposit Booking {$deposit->fd_account_no} / $name";


            // this is FD migration, first time.
            if ($this->migration == 'yes') {
                //just post only FD entries, ignore the customer side.
                $fdMapKey = $fdProduct->id . '|fixed_deposit';
                if (!isset($glCache[$fdMapKey])) {
                    $glCache[$fdMapKey] = AccountGlMapping::withoutGlobalScopes()
                        ->where('product_id', $fdProduct->id)
                        ->where('product_type', 'fixed_deposit')
                        ->where('company_id', $this->user->company_id)
                        ->first();
                }
                $fdMap = $glCache[$fdMapKey];

                if ($fdMap) {
                    $batchRef = 'FD-MIG-' . $deposit->id . '-' . bin2hex(random_bytes(3));
                    $journalRows[] = [
                        'credit_amount' => $amount,
                        'debit_amount' => 0,
                        'coa_id' => $fdMap->control_gl,
                        'narration' => $narration,
                        'journal_date' => $today,
                        'description' => $narration,
                        'link_id' => $deposit->id,
                        'link_type' => 'FixedDeposit',
                        'company_id' => $deposit->company_id,
                        'branch_id' => $deposit->branch_id,
                        'batch_ref' => $batchRef,
                        'created_at' => $nowTs,
                        'updated_at' => $nowTs,
                        'status' => 'approved',
                        'type' => 'credit',
                        // Migration-only: initialises FD GL balance against a migration offset GL.
                        // No savings account is involved — SavingsLedgerService is not applicable here.
                        'allow_savings_control_gl_post' => true,
                    ];

                    if ($migrationGl) {
                        $journalRows[] = [
                            'credit_amount' => 0,
                            'debit_amount' => $amount,
                            'coa_id' => $migrationGl->id,
                            'narration' => $narration,
                            'journal_date' => $today,
                            'description' => $narration,
                            'link_id' => $deposit->id,
                            'link_type' => 'FixedDeposit',
                            'company_id' => $deposit->company_id,
                            'branch_id' => $deposit->branch_id,
                            'batch_ref' => $batchRef,
                            'created_at' => $nowTs,
                            'updated_at' => $nowTs,
                            'status' => 'approved',
                            'type' => 'debit',
                        ];
                    }
                }
            } elseif ($this->post_journal === 'yes') {
                // Normal FD booking: debit savings account, credit FD control GL.
                // Route through SavingsLedgerService so all savings account activity
                // (tx row, savings control GL, balance update) is handled correctly.
                $fdMapKey = $fdProduct->id . '|fixed_deposit';
                if (!isset($glCache[$fdMapKey])) {
                    $glCache[$fdMapKey] = AccountGlMapping::withoutGlobalScopes()
                        ->where('product_id', $fdProduct->id)
                        ->where('product_type', 'fixed_deposit')
                        ->where('company_id', $this->user->company_id)
                        ->first();
                }
                $fdMap = $glCache[$fdMapKey];

                if ($fdMap) {
                    $savingsEvents[] = [
                        'savings_id'        => $saving->id,
                        'direction'         => 'debit',
                        'amount'            => $amount,
                        'second_leg_coa_id' => $fdMap->control_gl,
                        'narration'         => $narration,
                        'description'       => $narration,
                        'transaction_date'  => $today,
                        'reference'         => 'FD-' . $deposit->id . '-' . bin2hex(random_bytes(3)),
                        'company_id'        => $deposit->company_id,
                        'branch_id'         => $deposit->branch_id,
                    ];
                }
            }

            $successCount++;

            // Flush savings events every $chunkSize rows
            if ($this->post_journal === 'yes' && $rowCount % $chunkSize === 0 && !empty($savingsEvents)) {
                app(\App\Services\SavingsLedgerService::class)->postBatch($savingsEvents);
                $savingsEvents = [];
            }
        }

        fclose($handle);

        if ($this->migration == 'yes' && !empty($journalRows)) {
            foreach (array_chunk($journalRows, 200) as $chunk) {
                app(FixedDepositLedgerService::class)->post($chunk);
            }
        } elseif ($this->post_journal === 'yes' && !empty($savingsEvents)) {
            app(\App\Services\SavingsLedgerService::class)->postBatch($savingsEvents);
        }

        if (!empty($errors)) {
            Log::warning('ProcessBulkFixedDepositJob: validation errors caused rollback', [
                'error_count' => count($errors),
                'errors' => $errors,
            ]);
            throw new \RuntimeException('Bulk fixed deposit upload failed validation. ' . count($errors) . ' row(s) had errors. No records were committed.');
        }

        DB::commit();
        if (!$this->suppressNotification) {
            $this->notifyUser('Batch upload completed!', $successCount, count($errors));
        }

        $this->storeSummaryResult([
            'success' => count($errors) === 0,
            'message' => "Batch upload completed. Success: {$successCount}, Errors: " . count($errors) . '.',
            'success_count' => $successCount,
            'error_count' => count($errors),
            'fd_account_numbers' => array_values(array_unique($processedFdAccountNumbers)),
            'errors' => $errors,
        ]);
        } catch (\Throwable $e) {
            if (isset($handle) && is_resource($handle)) {
                fclose($handle);
            }
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            $errorList = !empty($errors) ? $errors : [$e->getMessage()];
            if (!$this->suppressNotification) {
                $this->notifyUser('Bulk fixed deposit upload failed and was rolled back: ' . $e->getMessage(), 0, count($errorList));
            }
            $this->storeSummaryResult([
                'success' => false,
                'message' => 'Bulk fixed deposit upload failed and was rolled back: ' . $e->getMessage(),
                'success_count' => 0,
                'error_count' => count($errorList),
                'fd_account_numbers' => [],
                'errors' => $errorList,
            ]);
            Log::error('ProcessBulkFixedDepositJob failed and rolled back.', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            return;
        }
    }


    /**
     * Try parsing date with multiple formats
     */
    protected function parseDate($date, $formats)
    {
        foreach ($formats as $format) {
            $parsed = DateTime::createFromFormat($format, $date);
            if ($parsed) {
                return $parsed;
            }
        }
        return null;
    }

    /**
     * Notify user via email about result of upload
     */

    protected function storeSummaryResult(array $summary): void
    {
        if (!$this->resultCacheKey) {
            return;
        }

        Cache::put($this->resultCacheKey, $summary, now()->addMinutes(15));
    }
}
