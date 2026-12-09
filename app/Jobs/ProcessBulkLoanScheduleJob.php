<?php

namespace App\Jobs;

use App\Models\Loan;
use App\Models\Borrower;
use App\Models\LoanProduct;
use App\Models\Schedule;
use App\Models\CustomField;
use App\Models\CustomFieldValue;
use App\Models\LoanStatusHistory;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use DateTime;
use Illuminate\Support\Facades\DB;

class ProcessBulkLoanScheduleJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $filePath;
    protected $generateSchedule;
    protected $user;

    /**
     * Create a new job instance.
     */
    public function __construct($filePath, $user)
    {
        $this->filePath = $filePath;
        $this->user = $user;
    }

    /**
     * Execute the job.
     */
    public function handle()
    {
        $path = storage_path("app/{$this->filePath}");

        if (!file_exists($path)) {
            Log::error("CSV file not found: {$this->filePath}");
            return;
        }

        if (($handle = fopen($path, 'r')) === false) {
            Log::error("Unable to open CSV file: {$this->filePath}");
            return;
        }

        $headers = fgetcsv($handle, 1000, ',');
        $rowCount = 0;

        DB::beginTransaction();

       

            while (($data = fgetcsv($handle, 1000, ',')) !== false) {
                $rowCount++;
                try {
                    $record = [];
                    $customFieldValues = [];

                    foreach ($headers as $index => $header) {
                        $header = trim($header);

                        switch ($header) {
                            case 'Borrower #':
                                $record['unique_number'] = $data[$index] ?? null;
                                break;
                            case 'Loan #':
                                $record['loan_number'] = $data[$index] ?? null;
                                break;
                            case 'Installment':
                                $record['installment'] = $data[$index] ?? null;
                                break;
                            case 'Due Date':
                                $record['repayment_date'] = $data[$index] ?? null;
                                break;
                            case 'Due Amount':
                                $record['due_amount'] = str_replace(',', '', $data[$index] ?? null);
                                break;
                            case 'Due Principal':
                                $record['loan_amount'] =  str_replace(',', '', $data[$index] ?? null);
                                break;
                            case 'Due Interest':
                                $record['interest_repayment'] = str_replace(',', '', $data[$index] ?? null);
                                break;
                            case 'Principal Balance':
                                $record['principal_balance'] =  str_replace(',', '', $data[$index] ?? null);
                                break;
                            case 'Status':
                                $record['status'] = $data[$index] ?? null;
                                break;
                            
                            default:
                                $customFieldValues[] = [
                                    'field_name' => $header,
                                    'value' => $data[$index] ?? null,
                                ];
                                break;
                        }
                    }

                    // Skip invalid rows
                    if (empty($record['unique_number']) || empty($record['loan_amount']) || empty($record['loan_number'])) {
                        Log::warning("Row {$rowCount}: Missing borrower or principal amount or loan account number");
                        continue;
                    }

                    // Convert release date
                    $repayment_date = $record['repayment_date'];
                    $dateTime = DateTime::createFromFormat('d/m/Y', $repayment_date);
                    if (!$dateTime) {
                        Log::warning("Row {$rowCount}: Invalid date format '{$repayment_date}'");
                        continue;
                    }
                    $formattedRepaymentDate = $dateTime->format('Y-m-d');

                    // Validate loan product
                    $loan = Loan::where('loan_account_number', $record['loan_number'])->orWhere('application_id', $record['loan_number'])->value('id');
                    if (!$loan) {
                        Log::warning("Row {$rowCount}: Loan with no: '{$record['loan_number']}' not found");
                        continue;
                    }

                    // Validate borrower
                    $borrower = Borrower::where('unique_number', $record['unique_number'])->value('id');
                    if (!$borrower) {
                        Log::warning("Row {$rowCount}: Borrower '{$record['unique_number']}' not found");
                        continue;
                    }

                  
                    // Save Loan
                    $schedule = new Schedule();
                    $schedule->loan_id = $loan;
                    $schedule->installment = $record['installment'] ?? null;
                    $schedule->interest_repayment =  $record['interest_repayment'];
                    $schedule->repayment_date = $formattedRepaymentDate;
                    $schedule->due_amount = $record['due_amount'];
                    $schedule->principal_balance = $record['principal_balance'];
                    $schedule->loan_amount = $record['loan_amount'];
                    $schedule->status = $record['status'] ?? 'pending';
                    $schedule->branch_id = $this->user->branch_id;
                    $schedule->company_id = $this->user->company_id;
                    $schedule->save();

                    // Save custom fields
                    foreach ($customFieldValues as $fieldValue) {
                        $customFieldId = CustomField::where('field_name', $fieldValue['field_name'])->value('id');
                        if ($customFieldId) {
                            CustomFieldValue::create([
                                'custom_fields_id' => $customFieldId,
                                'user_id' => $loan->borrower_id,
                                'value' => $fieldValue['value']
                            ]);
                        }
                    }

                    DB::commit();

                } catch (\Exception $e) {
                    DB::rollBack();

                    Log::error("Row {$rowCount}: " . $e->getMessage());
                    continue;
                }
            }

            
       
        fclose($handle);

        Log::info("Bulk loan schedule upload completed. Processed {$rowCount} rows.");
    }
}
