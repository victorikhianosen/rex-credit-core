<?php

namespace App\Jobs;

use App\Models\Loan;
use App\Models\Borrower;
use App\Models\LoanProduct;
use App\Models\Schedule;
use App\Models\CustomField;
use App\Models\CustomFieldValue;
use App\Models\LoanStatusHistory;
use App\Models\Repayment;
use App\Models\RepaymentMethod;
use App\Models\Staff;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use DateTime;
use Illuminate\Support\Facades\DB;

class ProcessBulkRepaymentJob implements ShouldQueue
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
                            case 'Loan #':
                                $record['loan_number'] = $data[$index] ?? null;
                                break;
                            case 'Installment':
                                $record['installment'] = $data[$index] ?? null;
                                break;
                            case 'Amount':
                                $record['total_amount_paid'] = str_replace(',', '', $data[$index] ?? null);
                                break;
                            case 'Method':
                                $record['repayment_method'] =   $data[$index] ?? null;
                                break;
                            case 'Collection Date':
                                $record['collection_date'] =  $data[$index] ?? null;
                                break;
                            case 'Collected By (Email)':
                                $record['collected_by'] =  $data[$index] ?? null;
                                break;
                            case 'Description':
                                $record['description'] = $data[$index] ?? null;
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
                    if (empty($record['total_amount_paid']) || empty($record['loan_number'])) {
                        Log::warning("Row {$rowCount}: Missing amount or loan account number");
                        continue;
                    }

                    // Convert release date
                    $repayment_date = $record['collection_date'];
                    $dateTime = DateTime::createFromFormat('d/m/Y', $repayment_date);
                    if (!$dateTime) {
                        Log::warning("Row {$rowCount}: Invalid date format '{$repayment_date}'");
                        continue;
                    }
                    $formattedRepaymentDate = $dateTime->format('Y-m-d');

                    // Validate loan product
                    $loan = Loan::where('loan_account_number', $record['loan_number'])->orWhere('application_id', $record['loan_number'])->first();
                    if (!$loan) {
                        Log::warning("Row {$rowCount}: Loan with no: '{$record['loan_number']}' not found");
                        continue;
                    }

                    //let find the id of collected_by staff
                    $collected_by = null;
                    if (!empty($record['collected_by'])) {
                        $staff = Staff::where('email', $record['collected_by'])->first();
                        if ($staff) {
                            $collected_by = $staff->id;
                        } else {
                            Log::warning("Row {$rowCount}: Staff with email '{$record['collected_by']}' not found");
                            continue;
                        }
                    }

                    //lets find the repayment method id
                    $repayment_method = null;
                    if (!empty($record['repayment_method'])) {
                        $repayment_method = RepaymentMethod::where('name',$record['repayment_method'])->first();
                        if ($repayment_method) {
                            $repayment_method = $repayment_method->id;
                        } else {
                            Log::warning("Row {$rowCount}: Repayment method '{$record['repayment_method']}' not found");
                            continue;
                        }
                    }

                    //get the schedule for this installment
                    $schedule = Schedule::where("loan_id", $loan->id)
                        ->where("installment", $record['installment'])
                        ->first();
                  
                    // Save the repayment
                    $repayment = Repayment::create([
                        'loan_id' => $loan->id,
                        'borrower_id' => $loan->borrower_id,
                        'total_amount_paid' => $record['total_amount_paid'],
                        'repayment_method' => $repayment_method,
                        'collection_date' => $formattedRepaymentDate,
                        'collected_by' => $collected_by,
                        'description' => $record['description'] ?? null,
                        'installment' => $record['installment'] ?? null,
                        'branch_id' => Auth::user()->branch_id,
                        'company_id' => Auth::user()->company_id,
                        'schedule_id' => $schedule ? $schedule->id : null,
                        'status' => 'pending',
                    ]); 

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

        Log::info("Bulk loan repayment upload completed. Processed {$rowCount} rows.");
    }
}
