<?php

namespace App\Jobs;

use App\Jobs\Concerns\NotifiesUserOnCompletion;
use App\Models\BusinessApplication;
use App\Models\Director;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Attaches directors to an ALREADY-EXISTING business_applications row,
 * matched by business_code == business_applications.serial_number (the join
 * key ProcessBusinessApplicationMigrationJob writes). Never creates a
 * business_applications row itself.
 *
 * business_directors.bvn and .dob are SafeEncrypted — they cannot be
 * filtered with a raw where() clause, so re-run dedup loads each target
 * business's existing directors via Eloquent (decrypted in PHP) instead of
 * querying by bvn directly.
 */
class ProcessBusinessDirectorsMigrationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, NotifiesUserOnCompletion;

    public int $timeout = 3600;
    public int $tries = 1;

    protected string $notifyType = 'business_directors_migration';

    protected string $filePath;
    protected int $userId;
    protected ?string $resultCacheKey;
    protected bool $suppressNotification;

    public function __construct(string $filePath, int $userId, ?string $resultCacheKey = null, bool $suppressNotification = false)
    {
        $this->onQueue(config('queue.migration_queue'));
        $this->filePath = $filePath;
        $this->userId = $userId;
        $this->resultCacheKey = $resultCacheKey;
        $this->suppressNotification = $suppressNotification;
    }

    public function handle(): void
    {
        DB::reconnect();

        $fullPath = storage_path('app/' . $this->filePath);
        $errors = [];
        $successCount = 0;
        $skippedDuplicateCount = 0;

        if (!file_exists($fullPath)) {
            $this->failEarly("CSV file not found: {$this->filePath}");
            return;
        }

        $user = User::find($this->userId);
        if (!$user) {
            $this->failEarly("User {$this->userId} not found.");
            return;
        }

        $companyId = $user->company_id;

        if (($handle = fopen($fullPath, 'r')) === false) {
            $this->failEarly("Unable to open CSV file: {$this->filePath}");
            return;
        }

        $headers = fgetcsv($handle, 0, ',');
        if (!$headers) {
            fclose($handle);
            $this->failEarly('Invalid or missing header row in CSV file.');
            return;
        }

        $headerMap = [];
        foreach ($headers as $i => $header) {
            $headerMap[strtolower(trim($header))] = $i;
        }

        $businessIdsBySerial = BusinessApplication::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->pluck('id', 'serial_number')
            ->toArray();

        // business_application_id => Collection of that business's existing Director rows.
        // Populated lazily, once per business, so bvn (encrypted) can be compared in PHP
        // instead of filtered in SQL.
        $existingDirectorsCache = [];

        $rowNum = 1;

        try {
            DB::beginTransaction();

            while (($data = fgetcsv($handle, 0, ',')) !== false) {
                $rowNum++;

                $get = function (string $column) use ($headerMap, $data): ?string {
                    $idx = $headerMap[$column] ?? null;
                    if ($idx === null || !isset($data[$idx])) {
                        return null;
                    }
                    $value = trim((string) $data[$idx]);
                    return $value === '' ? null : $value;
                };

                $businessCode = $get('business_code');
                $firstName = $get('firstname');
                $lastName = $get('lastname');

                if (!$businessCode || !$firstName || !$lastName) {
                    $errors[] = "Row {$rowNum}: missing business_code, firstname, or lastname";
                    continue;
                }

                $businessApplicationId = $businessIdsBySerial[$businessCode] ?? null;
                if (!$businessApplicationId) {
                    $errors[] = "Row {$rowNum}: no business application found with business_code {$businessCode}";
                    continue;
                }

                if (!array_key_exists($businessApplicationId, $existingDirectorsCache)) {
                    $existingDirectorsCache[$businessApplicationId] = Director::where('business_application_id', $businessApplicationId)->get();
                }

                $middleName = $get('middlename');
                $email = $get('email');
                $phone = $get('mobile_no');
                $sharesHeld = $get('share_percent');
                $dob = $get('dateofbirth');
                $gender = $get('gender');
                $bvn = $get('bvn');
                $address = $get('address');

                $isDuplicate = $existingDirectorsCache[$businessApplicationId]->contains(function (Director $existing) use ($firstName, $lastName, $dob, $bvn) {
                    if ($bvn && $existing->bvn) {
                        return $existing->bvn === $bvn;
                    }

                    return strcasecmp($existing->first_name, $firstName) === 0
                        && strcasecmp($existing->last_name, $lastName) === 0
                        && $existing->dob === $dob;
                });

                if ($isDuplicate) {
                    $skippedDuplicateCount++;
                    continue;
                }

                try {
                    $director = Director::create([
                        'business_application_id' => $businessApplicationId,
                        'first_name' => $firstName,
                        'last_name' => $lastName,
                        'middle_name' => $middleName,
                        'email' => $email,
                        'phone' => $phone,
                        'address' => $address,
                        'dob' => $dob,
                        'gender' => $gender,
                        'bvn' => $bvn,
                        'shares_held' => $sharesHeld,
                    ]);
                } catch (\Throwable $e) {
                    $errors[] = "Row {$rowNum}: failed to create director for business_code {$businessCode}: " . $e->getMessage();
                    continue;
                }

                $existingDirectorsCache[$businessApplicationId]->push($director);
                $successCount++;
            }

            fclose($handle);
            DB::commit();

            $message = "Business directors migration completed. Created: {$successCount}. Already migrated (skipped): {$skippedDuplicateCount}. Errors: " . count($errors) . '.';

            if (!empty($errors)) {
                Log::warning('ProcessBusinessDirectorsMigrationJob: row-level errors', [
                    'company_id' => $companyId,
                    'file_path' => $this->filePath,
                    'error_count' => count($errors),
                    'errors' => $errors,
                ]);
            }

            if (!$this->suppressNotification) {
                $this->notifyUser($message, $successCount, count($errors), $errors);
            }
            $this->storeSummaryResult([
                'success' => true,
                'message' => $message,
                'success_count' => $successCount,
                'skipped_count' => $skippedDuplicateCount,
                'error_count' => count($errors),
                'errors' => $errors,
            ]);
        } catch (\Throwable $e) {
            if (isset($handle) && is_resource($handle)) {
                fclose($handle);
            }
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            Log::error('ProcessBusinessDirectorsMigrationJob failed and rolled back.', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            if (!$this->suppressNotification) {
                $this->notifyUser('Business directors migration failed and was rolled back: ' . $e->getMessage(), 0, count($errors), $errors);
            }
            $this->storeSummaryResult([
                'success' => false,
                'message' => 'Business directors migration failed and was rolled back: ' . $e->getMessage(),
                'success_count' => 0,
                'skipped_count' => $skippedDuplicateCount,
                'error_count' => count($errors) ?: 1,
                'errors' => $errors ?: [$e->getMessage()],
            ]);
        }
    }

    private function failEarly(string $message): void
    {
        Log::error('ProcessBusinessDirectorsMigrationJob: ' . $message);
        if (!$this->suppressNotification) {
            $this->notifyUser($message, 0, 0, [$message]);
        }
        $this->storeSummaryResult([
            'success' => false,
            'message' => $message,
            'success_count' => 0,
            'skipped_count' => 0,
            'error_count' => 1,
            'errors' => [$message],
        ]);
    }

    protected function storeSummaryResult(array $summary): void
    {
        if (!$this->resultCacheKey) {
            return;
        }

        Cache::put($this->resultCacheKey, $summary, now()->addMinutes(15));
    }
}
