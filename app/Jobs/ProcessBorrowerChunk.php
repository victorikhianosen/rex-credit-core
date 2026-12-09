<?php

namespace App\Jobs;

use App\Models\Borrower;
use App\Models\CustomField;
use App\Models\CustomFieldValue;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Hash;

class ProcessBorrowerChunk implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected array $fieldMapping = [
        'First Name' => 'first_name',
        'Last Name' => 'last_name',
        'Business Name' => 'business_name',
        'Gender' => 'gender',
        'Title (optional)' => 'title',
        'Mobile' => 'phone',
        'Email' => 'email',
        'Borrower Unique Number' => 'unique_number',
        'Date of Birth' => 'dob',
        'Address' => 'address',
        'City' => 'city',
        'Province / State' => 'state',
        'Zipcode' => 'zipcode',
        'Landline Phone' => 'landline',
        'Credit Score' => 'credit_score',
        'Working Status' => 'working_status',
        'Description' => 'description',
        'Account Officer' => 'loan_officer_id',
        'Country' => 'country',
        'BVN' => 'bvn',
        'NIN' => 'nin',
    ];

    public function __construct(
        protected array $headers,
        protected array $rows,
        protected int $userId,
        protected int $companyId,
        protected int $branchId,
        protected int $batchIndex
    ) {}

    public function handle()
    {
        $borrowers = [];
        $customFieldValues = [];
        $skipped = [];

        $loanOfficers = Staff::withoutGlobalScopes()
            ->whereHas('role', function ($q) {
                $q->where('role_name', 'Loan Officer')
                    ->where('company_id', $this->companyId)
                    ->where('branch_id', $this->branchId);
            })->pluck('id', 'first_name')->toArray();

        $defaultOfficerId = $loanOfficers ? reset($loanOfficers) : 1;
        $customFieldMap = CustomField::withoutGlobalScopes()->pluck('id', 'field_name')->toArray();

        $existingUniqueNumbers = Borrower::withoutGlobalScopes()
            ->where('company_id', $this->companyId)
            ->pluck('unique_number')
            ->toArray();
        $existingMap = array_flip($existingUniqueNumbers);

        foreach ($this->rows as $i => $row) {
            $record = [];
            $customData = [];

            foreach ($this->headers as $idx => $header) {
                $header = trim($header);
                $value = trim($row[$idx] ?? '');

                if (isset($this->fieldMapping[$header])) {
                    $record[$this->fieldMapping[$header]] = $value;
                } else {
                    $customData[$header] = $value;
                }
            }

            // Handle derived fields
            if (empty($record['unique_number']) && !empty($record['bvn'])) {
                $record['unique_number'] = $record['bvn'];
            }
            if (isset($existingMap[$record['unique_number'] ?? ''])) {
                $skipped[] = ['row' => $i, 'reason' => 'Duplicate unique_number'];
                continue;
            }

            // Required fields
            $required = ['first_name', 'last_name', 'unique_number', 'phone'];
            $missing = array_filter($required, fn($f) => empty($record[$f] ?? ''));
            if ($missing) {
                $skipped[] = ['row' => $i, 'reason' => 'Missing fields: ' . implode(', ', $missing)];
                continue;
            }

            // Loan officer
            $officerName = trim($record['loan_officer_id'] ?? '');
            $record['loan_officer_id'] = $loanOfficers[$officerName] ?? $defaultOfficerId;

            $borrowers[] = [
                ...$record,
                'company_id' => $this->companyId,
                'branch_id' => $this->branchId,
                'password' => Hash::make('123456'),
                'customer_type' => 'individual',
                'created_at' => now(),
                'updated_at' => now(),
            ];

            foreach ($customData as $field => $val) {
                if (isset($customFieldMap[$field]) && $val !== '') {
                    $customFieldValues[] = [
                        'custom_fields_id' => $customFieldMap[$field],
                        'user_id' => $this->userId,
                        'value' => $val,
                    ];
                }
            }

            $existingMap[$record['unique_number']] = true;
        }

        // Bulk insert for speed
        if (!empty($borrowers)) {
            Borrower::insert($borrowers);
        }
        if (!empty($customFieldValues)) {
            CustomFieldValue::insert($customFieldValues);
        }

        \Log::info("Processed chunk {$this->batchIndex} ({$this->companyId}) — inserted " . count($borrowers));
    }
}
