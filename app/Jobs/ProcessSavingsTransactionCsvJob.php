<?php

namespace App\Jobs;

use App\Models\CustomField;
use App\Models\Savings;
use App\Models\SavingsTransaction;
use App\Models\SavingsTransactionType;
use App\Models\Staff;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessSavingsTransactionCsvJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 3600;
    public int $tries = 1;

    protected $filePath, $branchId, $companyId;

    public function __construct($filePath, $branchId, $companyId)
    {
        $this->filePath = $filePath;
        $this->branchId = $branchId;
        $this->companyId = $companyId;
    }

    public function handle()
    {
        $handle = fopen(storage_path('app/' . $this->filePath), 'r');
        $headers = fgetcsv($handle, 1000, ',');

        // Preload lookups (avoid querying inside loop)
        $savingsMap = Savings::withoutGlobalScopes()
            ->where('company_id', $this->companyId)
            ->pluck('id', 'account_number')->toArray();
        $staffMap = Staff::withoutGlobalScopes()
            ->where('company_id', $this->companyId)
            ->pluck('id', 'email')->toArray();
        $typeMap = SavingsTransactionType::withoutGlobalScopes()
            ->pluck('id', 'name')->toArray();

        $transactions = [];
        $customValues = [];
        $errors = [];

        $customFields = CustomField::withoutGlobalScopes()
            ->where('table_name', 'savings_transactions')->get()->keyBy('field_name');

        while (($data = fgetcsv($handle, 1000, ',')) !== false) {
            $record = [];
            $customFieldValues = [];

            foreach ($headers as $index => $header) {
                $header = trim($header);

                switch ($header) {
                    case 'Savings Account Number':
                        $accNo = $data[$index];
                        if (!isset($savingsMap[$accNo])) {
                            $errors[] = "Savings account {$accNo} not found";
                            continue 3; // skip row
                        }
                        $record['savings_id'] = $savingsMap[$accNo];
                        $record['borrower_id'] = Savings::withoutGlobalScopes()->find($savingsMap[$accNo])->borrower_id;
                        break;

                    case 'Type':
                        if ($data[$index]!='debit' && $data[$index]!='credit') {
                            $errors[] = "Transaction type {$data[$index]} not recognized";
                            continue 3; // skip row
                        }
                        $record['transaction_type'] = $data[$index];
                        break;

                    case 'Date':
                        $record['transaction_date'] = $this->safeDate($data[$index], 'd/m/Y', 'Y-m-d') ?? null;
                        break;

                    case 'Time':
                        $time = $this->safeDate($data[$index], 'H:i', 'H:i:s');
                        $record['transaction_time'] = $time ?: now()->format('H:i:s');
                        break;

                    case 'Amount':
                        $amount = str_replace(',', '', $data[$index]);
                        $record['transaction_amount'] = $amount;

                        // also fill debit/credit fields based on transaction type
                        if (isset($record['transaction_type'])) {
                            if (strtolower($record['transaction_type']) === 'credit') {
                                $record['credit'] = $amount;
                                $record['debit'] = 0.00;
                            } elseif (strtolower($record['transaction_type']) === 'debit') {
                                $record['debit'] = $amount;
                                $record['credit'] = 0.00;
                            }
                        }
                        break;

                    case 'Staff Email':
                        $record['staff_id'] = $staffMap[$data[$index]] ?? null;
                        break;

                    case 'Description':
                        $record['transaction_description'] = $data[$index] ?? null;
                        break;
                    case 'Reference':
                        $record['reference'] = $data[$index] ?? null;
                        break;

                    default:
                        if ($customFields->has($header)) {
                            $customField = $customFields[$header];
                            $customFieldValues[] = [
                                'custom_fields_id' => $customField->id,
                                'value' => $data[$index] ?: $customField->default_value,
                            ];
                        } else {
                            $record[strtolower($header)] = $data[$index];
                        }
                }
            }

            // Add branch/company defaults
            $record['branch_id'] = $this->branchId;
            $record['company_id'] = $this->companyId;
            $record['created_at'] = now();
            
            $transactions[] = $record;

            foreach ($customFieldValues as $cf) {
                $cf['user_id'] = null; // will link after transaction insert
                $customValues[] = $cf;
            }
        }
        fclose($handle);

        // Bulk insert transactions
        SavingsTransaction::insert($transactions);

        // Reattach custom fields if needed
        // (You can backfill with transaction IDs if order preserved)

        \Log::info("Bulk CSV upload completed", [
            'total' => count($transactions),
            'errors' => $errors,
        ]);
    }

    private function safeDate($value, $from, $to)
    {

        if (empty($value)) {
            return null;
        }

        $formats = ['Y-m-d', 'd/m/Y', 'm/d/Y', 'Y/m/d', 'Y-m-d H:i:s', 'd-m-Y'];

        foreach ($formats as $format) {
            try {
                return Carbon::createFromFormat($format, trim($value));
            } catch (\Exception $e) {
                // Try next format
            }
        }

        // Last fallback — Carbon's smart parser
        try {
            return Carbon::parse($value);
        } catch (\Exception $e) {
            return null; // or throw custom error
        }
    }
}
