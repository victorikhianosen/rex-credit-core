<?php

// app/Jobs/ProcessBulkBorrower.php
namespace App\Jobs;

use App\Models\Borrower;
use App\Models\Staff;
use App\Models\CustomField;
use App\Models\CustomFieldValue;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;
use App\Jobs\Concerns\NotifiesUserOnCompletion;

class ProcessBulkBorrower implements ShouldQueue
{
    use InteractsWithQueue, Queueable, SerializesModels, Dispatchable, NotifiesUserOnCompletion;

    protected string $notifyType = 'borrowers';

    protected $filePath;
    protected $userId;
    protected $companyId;
    protected $branchId;
    protected $resultCacheKey;
    protected $suppressNotification;
    protected $isMigration;

    public function __construct($filePath, $userId, $companyId, $branchId, $resultCacheKey = null, $suppressNotification = false, $isMigration = false)
    {
        $this->filePath  = $filePath;
        $this->userId    = $userId;
        $this->companyId = $companyId;
        $this->branchId  = $branchId;
        $this->resultCacheKey = $resultCacheKey;
        $this->suppressNotification = (bool) $suppressNotification;
        $this->isMigration = (bool) $isMigration;
    }


    public function handle()
    {
        $path = storage_path("app/{$this->filePath}");
        $errors = [];   // fatal errors only — cause a full rollback
        $skipped = [];  // per-row skips (duplicates, bad rows) — do NOT cause a rollback
        $successCount = 0;
        $processedUniqueNumbers = [];
        $companyId = (int) $this->companyId;
        $branchId  = (int) $this->branchId;

        $fieldMapping = [
            'First Name' => 'first_name',
            'Last Name' => 'last_name',
            'Business Name' => 'business_name',
            'Gender' => 'gender',
            'Title (optional)' => 'title',
            'Phone No.' => 'phone',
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
            'NUBAN' => 'account_number'
        ];

        try {
            if (!file_exists($path)) {
                if (!$this->suppressNotification) {
                    $this->notifyUser("CSV file not found: {$this->filePath}", 0, 0);
                }
                $this->storeSummaryResult([
                    'success' => false,
                    'message' => "CSV file not found: {$this->filePath}",
                    'success_count' => 0,
                    'error_count' => 1,
                    'unique_numbers' => [],
                    'errors' => ["CSV file not found: {$this->filePath}"],
                ]);
                return;
            }

            $handle = fopen($path, 'r');
            if (!$handle) {
                if (!$this->suppressNotification) {
                    $this->notifyUser("Unable to open CSV file: {$this->filePath}", 0, 0);
                }
                $this->storeSummaryResult([
                    'success' => false,
                    'message' => "Unable to open CSV file: {$this->filePath}",
                    'success_count' => 0,
                    'error_count' => 1,
                    'unique_numbers' => [],
                    'errors' => ["Unable to open CSV file: {$this->filePath}"],
                ]);
                return;
            }

            // Read header row
            $headers = fgetcsv($handle, 0, ',');
            if (!$headers || !is_array($headers)) {
                fclose($handle);
                if (!$this->suppressNotification) {
                    $this->notifyUser("Invalid or missing header in CSV file.", 0, 0);
                }
                $this->storeSummaryResult([
                    'success' => false,
                    'message' => "Invalid or missing header in CSV file.",
                    'success_count' => 0,
                    'error_count' => 1,
                    'unique_numbers' => [],
                    'errors' => ["Invalid or missing header in CSV file."],
                ]);
                return;
            }

            if (count($headers) > 60) {
                fclose($handle);
                if (!$this->suppressNotification) {
                    $this->notifyUser("Too many columns: maximum allowed is 60.", 0, 0);
                }
                $this->storeSummaryResult([
                    'success' => false,
                    'message' => "Too many columns: maximum allowed is 60.",
                    'success_count' => 0,
                    'error_count' => 1,
                    'unique_numbers' => [],
                    'errors' => ["Too many columns: maximum allowed is 60."],
                ]);
                return;
            }

            // Preload lookups once
            DB::disableQueryLog();

            // Preload existing account numbers for this company (stored in unique_number column)
            $existingAccountNumbers = DB::table('borrowers')
                ->where('company_id', $companyId)
                ->pluck('unique_number')
                ->filter()
                ->values()
                ->toArray();
            $existingAccountNumbers = array_flip($existingAccountNumbers);

            $identityUniqueIndexes = $this->isMigration
                ? $this->borrowerIdentityColumnsWithUniqueIndexes()
                : ['bvn' => false, 'nin' => false];

            $existingIdentityValues = ['bvn' => [], 'nin' => []];
            $seenIdentityValues = ['bvn' => [], 'nin' => []];
            foreach ($identityUniqueIndexes as $column => $hasUniqueIndex) {
                if (!$hasUniqueIndex) {
                    continue;
                }

                $values = DB::table('borrowers')
                    ->whereNotNull($column)
                    ->pluck($column)
                    ->map(fn($value) => trim((string) $value))
                    ->filter()
                    ->values()
                    ->toArray();

                $existingIdentityValues[$column] = array_flip($values);
            }

            // Preload loan officers (map by first_name as earlier)
            $loanOfficers = Staff::whereHas('role', function ($q) use ($companyId, $branchId) {
                $q->where('role_name', 'Loan Officer')
                    ->where('company_id', $companyId)
                    ->where('branch_id', $branchId);
            })->pluck('id', 'first_name')->toArray();

            $defaultOfficerId = !empty($loanOfficers) ? reset($loanOfficers) : 1;

            // Precompute password hash once (same password for all)
            $defaultPasswordHash = Hash::make('123456#');

            // Lazy read remaining rows
            $lazy = \Illuminate\Support\LazyCollection::make(function () use ($handle) {
                while (($data = fgetcsv($handle, 0, ',')) !== false) {
                    yield $data;
                }
            });

            $batch = [];
            $batchSize = 500; // tune this up/down depending on memory; 5k is a good balance
            $rowNum = 1;

            DB::beginTransaction();

            foreach ($lazy as $row) {
                $rowNum++;
                $data = @array_combine($headers, $row);
                if (!$data) {
                    $skipped[] = "Row {$rowNum}: malformed or mismatched columns";
                    continue;
                }

                $record = [];
                $customFieldsData = [];

                // map fields (fast array ops)
                foreach ($headers as $idx => $header) {
                    $h = trim($header);
                    $value = isset($row[$idx]) ? trim($row[$idx]) : '';
                    if (isset($fieldMapping[$h])) {
                        $record[$fieldMapping[$h]] = $value;
                    } else {
                        $customFieldsData[$h] = $value;
                    }
                }

                // Split Account Name into names if missing
                if (
                    (empty($record['first_name']) || empty($record['last_name'])) &&
                    !empty($customFieldsData['Account Name'])
                ) {
                    $nameParts = preg_split('/\s+/', trim($customFieldsData['Account Name']));
                    if (count($nameParts) === 1) {
                        $record['first_name'] = ucfirst(strtolower($nameParts[0]));
                        $record['last_name']  = 'Unknown';
                    } elseif (count($nameParts) === 2) {
                        $record['last_name']  = ucfirst(strtolower($nameParts[0]));
                        $record['first_name'] = ucfirst(strtolower($nameParts[1]));
                    } else {
                        $record['first_name']  = ucfirst(strtolower($nameParts[0]));
                        $record['last_name']   = ucfirst(strtolower(array_pop($nameParts)));
                        $record['middle_name'] = ucwords(strtolower(implode(' ', array_slice($nameParts, 1))));
                    }
                }

                // account_number (NUBAN) is the true identity key — always use it as unique_number
                if (!empty($record['account_number'])) {
                    $record['unique_number'] = $record['account_number'];
                }

                // validate
                $required = ['first_name', 'last_name', 'account_number'];
                $missing = array_filter($required, fn($r) => empty($record[$r] ?? ''));
                if ($missing) {
                    $skipped[] = "Row {$rowNum}: Missing " . implode(', ', $missing);
                    continue;
                }

                // officer match
                $officerName = trim($record['loan_officer_id'] ?? '');
                $record['loan_officer_id'] = $loanOfficers[$officerName] ?? $defaultOfficerId;

                $accountNo = $record['account_number'];

                // skip duplicate account numbers — BVN duplicates are allowed (human data entry errors)
                if (isset($existingAccountNumbers[$accountNo])) {
                    \Log::info("Skipped duplicate account number {$accountNo} at row {$rowNum} for company {$companyId}");
                    $skipped[] = "Row {$rowNum}: duplicate account number {$accountNo}";
                    continue;
                }

                // track locally so subsequent rows in same batch don't duplicate
                $existingAccountNumbers[$accountNo] = true;

                if ($this->isMigration) {
                    $record['bvn'] = $this->migrationIdentityValue(
                        $record['bvn'] ?? null,
                        'bvn',
                        $identityUniqueIndexes,
                        $existingIdentityValues,
                        $seenIdentityValues
                    );
                    $record['nin'] = $this->migrationIdentityValue(
                        $record['nin'] ?? null,
                        'nin',
                        $identityUniqueIndexes,
                        $existingIdentityValues,
                        $seenIdentityValues
                    );
                }

                // prepare insert payload
                $processedUniqueNumbers[] = $accountNo;
                $batch[] = [
                    'first_name'       => $record['first_name'],
                    'last_name'        => $record['last_name'],
                    'business_name'    => $record['business_name'] ?? '',
                    'title'            => $record['title'] ?? '',
                    'gender'           => $record['gender'] ?? '',
                    'country'          => $record['country'] ?? '',
                    'phone'            => normalize_mifos_phone($record['phone'] ?? null),
                    'loan_officer_id'  => intval($record['loan_officer_id']),
                    'unique_number'    => $record['unique_number'],
                    'branch_id'        => $branchId,
                    'company_id'       => $companyId,
                    // null, not '': borrowers has a unique (company_id, email) index, and
                    // insertOrIgnore would silently drop every blank-email row after the first.
                    'email'            => trim((string) ($record['email'] ?? '')) !== '' ? trim($record['email']) : null,
                    'dob'              => $record['dob'] ?? '',
                    'address'          => $record['address'] ?? '',
                    'city'             => $record['city'] ?? '',
                    'state'            => $record['state'] ?? '',
                    'zipcode'          => $record['zipcode'] ?? '',
                    'landline'         => $record['landline'] ?? '',
                    'credit_score'     => $record['credit_score'] ?? '',
                    'working_status'   => $record['working_status'] ?? '',
                    'description'      => $record['description'] ?? '',
                    'bvn'              => (!empty($record['bvn']) ? $record['bvn'] : null),
                    'nin'              => (!empty($record['nin']) ? $record['nin'] : null),
                    'customer_type'    => 'individual',
                    'password'         => $defaultPasswordHash,
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ];

                // bulk insert when batch is large enough
                if (count($batch) >= $batchSize) {
                    $inserted = DB::table('borrowers')->insertOrIgnore($batch);
                    $successCount += is_int($inserted) ? $inserted : count($batch);
                    \Log::info("Inserted batch at row {$rowNum} size " . count($batch));
                    // clear batch memory
                    $batch = [];
                }
            } // end foreach lazy

            // insert any remaining rows
            if (!empty($batch)) {
                $inserted = DB::table('borrowers')->insertOrIgnore($batch);
                $successCount += is_int($inserted) ? $inserted : count($batch);
                \Log::info("Inserted final batch size " . count($batch));
                $batch = [];
            }

            DB::commit();
            fclose($handle);

            $skippedCount = count($skipped);
            $message = "Batch upload completed! Inserted: {$successCount}. Skipped: {$skippedCount}.";
            if (!$this->suppressNotification) {
                $this->notifyUser($message, $successCount, $skippedCount);
            }
            $this->storeSummaryResult([
                'success' => true,
                'message' => $message,
                'success_count' => $successCount,
                'error_count' => $skippedCount,
                'unique_numbers' => array_values(array_unique($processedUniqueNumbers)),
                'errors' => $skipped,
            ]);
        } catch (\Throwable $e) {
            if (isset($handle) && is_resource($handle)) fclose($handle);
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            if (!$this->suppressNotification) {
                $this->notifyUser("Error processing file: " . $e->getMessage(), 0, 0);
            }
            $this->storeSummaryResult([
                'success' => false,
                'message' => "Error processing file: " . $e->getMessage(),
                'success_count' => 0,
                'error_count' => count($errors) > 0 ? count($errors) : 1,
                'unique_numbers' => [],
                'errors' => !empty($errors) ? $errors : [$e->getMessage()],
            ]);
            \Log::error("Import error: " . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
        } finally {
            // re-enable query log if needed elsewhere (optional)
            // DB::enableQueryLog();
        }
    }

    protected function storeSummaryResult(array $summary): void
    {
        if (!$this->resultCacheKey) {
            return;
        }

        Cache::put($this->resultCacheKey, $summary, now()->addMinutes(15));
    }

    protected function borrowerIdentityColumnsWithUniqueIndexes(): array
    {
        $result = ['bvn' => false, 'nin' => false];

        try {
            foreach (DB::select('SHOW INDEX FROM borrowers') as $index) {
                if ((int) $index->Non_unique !== 0) {
                    continue;
                }

                $column = strtolower((string) $index->Column_name);
                if (array_key_exists($column, $result)) {
                    $result[$column] = true;
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Unable to inspect borrower identity unique indexes for migration import', [
                'error' => $e->getMessage(),
            ]);
        }

        return $result;
    }

    protected function migrationIdentityValue(
        $value,
        string $column,
        array $identityUniqueIndexes,
        array $existingIdentityValues,
        array &$seenIdentityValues
    ): ?string {
        $value = trim((string) $value);

        if ($value === '' || preg_match('/^0+$/', $value)) {
            return null;
        }

        if (empty($identityUniqueIndexes[$column])) {
            return $value;
        }

        if (isset($existingIdentityValues[$column][$value]) || isset($seenIdentityValues[$column][$value])) {
            return null;
        }

        $seenIdentityValues[$column][$value] = true;

        return $value;
    }




    /**
     * Helper to notify user via email (if file error, etc)
     */
}
