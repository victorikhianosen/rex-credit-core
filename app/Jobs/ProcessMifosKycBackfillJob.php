<?php

namespace App\Jobs;

use App\Models\Borrower;
use App\Models\Savings;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Jobs\Concerns\NotifiesUserOnCompletion;

/**
 * Backfills KYC fields (dob, bvn, nin, id_type/id_value, address, city,
 * state, lga, gender, photo, name parts) on Borrower rows that
 * ProcessMifosMigrationJob already created from a "ba_staff"-shaped CSV but
 * left those fields empty on.
 * Never creates a Borrower or Savings account, and never overwrites a field
 * that already has a value — this only fills gaps.
 *
 * Takes TWO files because the profile export carries no account number:
 *
 * - $ownerAccountsFilePath: the same "ba_staff" shape ProcessMifosMigrationJob
 *   consumes. Read here only to rebuild the account_owner_id -> account_no
 *   map, keeping every account number an owner has — any of them resolves
 *   to the right borrower through its Savings row.
 * - $profileFilePath: the "staff_profile" shape carrying the actual KYC
 *   data, keyed by `username` — which is the same value as
 *   ba_staff.account_owner_id (confirmed by hand against real export rows).
 *
 * Matching a profile row to a Borrower, in order, first hit wins:
 *   1. profile.username == ba_staff.account_owner_id (from this run's own
 *      file) -> that row's account_no -> Savings.account_number -> borrower.
 *   2. profile.customer_id == ba_staff.customer_id -> account_no ->
 *      Savings.account_number -> borrower. (Secondary: customer_id is blank on a
 *      meaningful chunk of rows in both files.)
 *   3. profile.email == Borrower.email, case-insensitive, exact, and
 *      unambiguous (skip if it matches more than one Borrower).
 *   4. Last-10-digits of profile.mobile_no == last-10-digits of
 *      Borrower.phone, unambiguous. Never compared as raw strings — the two
 *      exports don't agree on 234-prefix vs leading-0 formatting for the
 *      same real number.
 *
 * A match is only ever acted on when the Borrower's kyc_status is still
 * 'is_migrated_user' (the marker ProcessMifosMigrationJob itself sets) —
 * this never touches a borrower who has since gone through real KYC or
 * was never part of this migration to begin with, even if their email or
 * phone happens to coincide.
 *
 * dob/bvn/nin are SafeEncrypted on Borrower — per-column filtering isn't
 * possible in SQL, so every one of the matching tiers above resolves via
 * unique_number/email/phone and only reads dob/bvn/nin off the already-
 * loaded Eloquent model, never in a where().
 *
 * $dryRun computes and reports every field that WOULD change, per row,
 * without writing anything — the recommended way to run this the first
 * time given the row count and how much of this is PII.
 */
class ProcessMifosKycBackfillJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, NotifiesUserOnCompletion;

    public int $timeout = 3600;
    public int $tries = 1;

    protected string $notifyType = 'mifos_kyc_backfill';

    protected string $ownerAccountsFilePath;
    protected string $profileFilePath;
    protected int $userId;
    protected bool $dryRun;
    protected ?string $resultCacheKey;
    protected bool $suppressNotification;

    /** profile CSV column => [Borrower column, validator method name] for the simple 1:1 fields. */
    private const SIMPLE_FIELD_MAP = [
        'firstname' => 'first_name',
        'lastname' => 'last_name',
        'middlename' => 'middle_name',
        'city' => 'city',
        'state' => 'state',
        'lga' => 'lga',
    ];

    public function __construct(
        string $ownerAccountsFilePath,
        string $profileFilePath,
        int $userId,
        bool $dryRun = true,
        ?string $resultCacheKey = null,
        bool $suppressNotification = false
    ) {
        $this->onQueue(config('queue.migration_queue'));
        $this->ownerAccountsFilePath = $ownerAccountsFilePath;
        $this->profileFilePath = $profileFilePath;
        $this->userId = $userId;
        $this->dryRun = $dryRun;
        $this->resultCacheKey = $resultCacheKey;
        $this->suppressNotification = $suppressNotification;
    }

    public function handle(AuditLogService $audit): void
    {
        DB::reconnect();

        $ownerFullPath = storage_path('app/' . $this->ownerAccountsFilePath);
        $profileFullPath = storage_path('app/' . $this->profileFilePath);
        $errors = [];
        $flagged = [];
        $skipped = [];
        $successCount = 0;
        $noChangeCount = 0;

        if (!file_exists($ownerFullPath)) {
            $this->failEarly("Account-owner CSV file not found: {$this->ownerAccountsFilePath}");
            return;
        }
        if (!file_exists($profileFullPath)) {
            $this->failEarly("Staff-profile CSV file not found: {$this->profileFilePath}");
            return;
        }

        $user = User::find($this->userId);
        if (!$user) {
            $this->failEarly("User {$this->userId} not found.");
            return;
        }

        $companyId = $user->company_id;

        // --- Step 1: rebuild the account_owner_id/customer_id -> account_no maps from the ba_staff file ---
        [$ownerToAccountNo, $customerIdToAccountNo, $ownerFileError] = $this->buildAccountNoMaps($ownerFullPath);
        if ($ownerFileError) {
            $this->failEarly($ownerFileError);
            return;
        }

        // --- Step 2: preload eligible borrowers for this company, keyed 3 ways ---
        $eligibleBorrowers = Borrower::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('kyc_status', 'is_migrated_user')
            ->get();

        // account_no -> Borrower through the Savings row, not Borrower.unique_number:
        // a customer's second account is attached to the borrower created for the
        // first, so only the first account number is that borrower's unique_number.
        $eligibleById = $eligibleBorrowers->keyBy('id');
        $byAccountNo = Savings::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereIn('borrower_id', $eligibleById->keys())
            ->pluck('borrower_id', 'account_number')
            ->map(fn ($borrowerId) => $eligibleById->get($borrowerId));

        $byEmail = [];
        foreach ($eligibleBorrowers as $b) {
            if (!$b->email) {
                continue;
            }
            $key = strtolower(trim($b->email));
            $byEmail[$key] = ($byEmail[$key] ?? null) === null
                ? $b
                : false; // false marks "ambiguous — more than one borrower shares this email"
        }

        $byPhone = [];
        foreach ($eligibleBorrowers as $b) {
            $key = $this->normalizePhone($b->phone);
            if ($key === null) {
                continue;
            }
            $byPhone[$key] = ($byPhone[$key] ?? null) === null
                ? $b
                : false;
        }

        // --- Step 3: open and validate the profile file ---
        if (($handle = fopen($profileFullPath, 'r')) === false) {
            $this->failEarly("Unable to open staff-profile CSV file: {$this->profileFilePath}");
            return;
        }

        $headers = fgetcsv($handle, 0, ',');
        if (!$headers) {
            fclose($handle);
            $this->failEarly('Invalid or missing header row in the staff-profile CSV file.');
            return;
        }

        $headerMap = [];
        foreach ($headers as $i => $header) {
            $headerMap[strtolower(trim($header))] = $i;
        }

        $required = ['username', 'email', 'mobile_no'];
        $missingColumns = array_diff($required, array_keys($headerMap));
        if (!empty($missingColumns)) {
            fclose($handle);
            $this->failEarly('Missing required column(s) in the staff-profile CSV: ' . implode(', ', $missingColumns));
            return;
        }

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

                $username = $get('username');
                $customerId = $get('customer_id');
                $email = $get('email');
                $mobileNo = $get('mobile_no');

                // --- Resolve the target Borrower, tier by tier ---
                $borrower = null;
                $matchedVia = null;

                $accountNos = array_merge(
                    $username !== null ? ($ownerToAccountNo[$username] ?? []) : [],
                    $customerId !== null ? ($customerIdToAccountNo[$customerId] ?? []) : []
                );

                foreach ($accountNos as $accountNo) {
                    if ($byAccountNo->has($accountNo)) {
                        $borrower = $byAccountNo->get($accountNo);
                        $matchedVia = 'account_no';
                        break;
                    }
                }

                if (!$borrower && $email !== null) {
                    $candidate = $byEmail[strtolower(trim($email))] ?? null;
                    if ($candidate === false) {
                        $errors[] = "Row {$rowNum}: email {$email} matches more than one migrated borrower — skipped, ambiguous";
                        continue;
                    }
                    if ($candidate) {
                        $borrower = $candidate;
                        $matchedVia = 'email';
                    }
                }

                if (!$borrower && $mobileNo !== null) {
                    $phoneKey = $this->normalizePhone($mobileNo);
                    $candidate = $phoneKey !== null ? ($byPhone[$phoneKey] ?? null) : null;
                    if ($candidate === false) {
                        $errors[] = "Row {$rowNum}: phone {$mobileNo} matches more than one migrated borrower — skipped, ambiguous";
                        continue;
                    }
                    if ($candidate) {
                        $borrower = $candidate;
                        $matchedVia = 'phone';
                    }
                }

                if (!$borrower) {
                    $skipped[] = "Row {$rowNum}: no matching migrated borrower found (username={$username}, customer_id={$customerId}, email={$email}, mobile_no={$mobileNo})";
                    continue;
                }

                // --- Build the fill-missing-only update set, one validated field at a time ---
                $updates = [];
                $rowFlags = [];

                foreach (self::SIMPLE_FIELD_MAP as $csvCol => $borrowerCol) {
                    if (!$borrower->{$borrowerCol}) {
                        $value = $get($csvCol);
                        if ($value !== null) {
                            $updates[$borrowerCol] = $value;
                        }
                    }
                }

                if (!$borrower->gender) {
                    $gender = $get('gender');
                    if ($gender !== null) {
                        $updates['gender'] = ucfirst(strtolower($gender));
                    }
                }

                if (!$borrower->address) {
                    $address = $get('address') ?? $get('residential_address');
                    if ($address !== null) {
                        $updates['address'] = $address;
                    }
                }

                if (!$borrower->dob) {
                    $dobRaw = $get('dob');
                    if ($dobRaw !== null) {
                        $age = $this->plausibleAge($dobRaw);
                        if ($age !== null) {
                            $updates['dob'] = $dobRaw;
                        } else {
                            $rowFlags[] = "implausible dob '{$dobRaw}'";
                        }
                    }
                }

                if (!$borrower->bvn) {
                    $bvn = $get('bvn');
                    if ($bvn !== null) {
                        if (preg_match('/^\d{11}$/', $bvn)) {
                            $updates['bvn'] = $bvn;
                        } else {
                            $rowFlags[] = "invalid bvn '{$bvn}'";
                        }
                    }
                }

                if (!$borrower->nin) {
                    $identityType = $get('identity_type');
                    $identityNo = $get('identity_no');
                    if ($identityType !== null && strcasecmp($identityType, 'nin') === 0 && $identityNo !== null) {
                        if (preg_match('/^\d{11}$/', $identityNo)) {
                            $updates['nin'] = $identityNo;
                        } else {
                            $rowFlags[] = "invalid nin '{$identityNo}'";
                        }
                    }
                }

                if (!$borrower->id_type) {
                    $idIdentityType = $get('identity_type');
                    $idIdentityNo = $get('identity_no');
                    $idBvn = $get('bvn');

                    if ($idIdentityType !== null && strcasecmp($idIdentityType, 'nin') === 0 && $idIdentityNo !== null && preg_match('/^\d{11}$/', $idIdentityNo)) {
                        $updates['id_type'] = 'nin';
                        $updates['id_value'] = $idIdentityNo;
                    } elseif ($idBvn !== null && preg_match('/^\d{11}$/', $idBvn)) {
                        $updates['id_type'] = 'bvn';
                        $updates['id_value'] = $idBvn;
                    }
                }

                if (!$borrower->photo) {
                    $photoLink = $get('photo_link');
                    if ($photoLink !== null && preg_match('#^https?://#i', $photoLink)) {
                        $updates['photo'] = $photoLink;
                    }
                }

                if (!empty($rowFlags)) {
                    $flagged[] = "Row {$rowNum} (borrower #{$borrower->id}, matched via {$matchedVia}): " . implode('; ', $rowFlags);
                }

                if (empty($updates)) {
                    $noChangeCount++;
                    continue;
                }

                if ($this->dryRun) {
                    $successCount++;
                    Log::info('ProcessMifosKycBackfillJob (dry run): would update borrower', [
                        'borrower_id' => $borrower->id,
                        'matched_via' => $matchedVia,
                        'fields' => array_keys($updates),
                    ]);
                    continue;
                }

                try {
                    $borrower->update($updates);
                } catch (\Throwable $e) {
                    $errors[] = "Row {$rowNum}: failed to update borrower #{$borrower->id}: " . $e->getMessage();
                    continue;
                }

                Log::info('ProcessMifosKycBackfillJob: updated borrower', [
                    'borrower_id' => $borrower->id,
                    'matched_via' => $matchedVia,
                    'fields' => array_keys($updates),
                ]);

                $successCount++;
            }

            fclose($handle);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            fclose($handle);
            Log::error('ProcessMifosKycBackfillJob: import failed, rolled back', [
                'owner_file' => $this->ownerAccountsFilePath,
                'profile_file' => $this->profileFilePath,
                'error' => $e->getMessage(),
            ]);
            $this->failEarly('KYC backfill failed: ' . $e->getMessage());
            return;
        }

        $verb = $this->dryRun ? 'would be updated' : 'updated';
        $message = ($this->dryRun ? 'DRY RUN — nothing was changed. ' : '')
            . "Mifos KYC backfill complete: {$successCount} borrower(s) {$verb}, {$noChangeCount} already complete, "
            . count($skipped) . ' skipped (no match), ' . count($flagged) . ' flagged (bad data, field left blank), '
            . count($errors) . ' error(s).';

        if (!empty($errors) || !empty($skipped) || !empty($flagged)) {
            Log::warning('ProcessMifosKycBackfillJob: row-level errors/skips/flags', [
                'company_id' => $companyId,
                'dry_run' => $this->dryRun,
                'owner_file' => $this->ownerAccountsFilePath,
                'profile_file' => $this->profileFilePath,
                'error_count' => count($errors),
                'skipped_count' => count($skipped),
                'flagged_count' => count($flagged),
            ]);
        }

        $audit->log([
            'user_id' => $this->userId,
            'user_type' => 'staff',
            'company_id' => $companyId,
            'category' => 'borrower',
            'action' => 'mifos_kyc_backfill',
            'severity' => $this->dryRun ? 'low' : 'high',
            'message' => $message,
            'meta' => [
                'dry_run' => $this->dryRun,
                'success_count' => $successCount,
                'no_change_count' => $noChangeCount,
                'skipped_count' => count($skipped),
                'flagged_count' => count($flagged),
                'error_count' => count($errors),
            ],
        ]);

        if (!$this->suppressNotification) {
            // Flagged rows ride along with skipped rows in the notification body —
            // both are "nothing was written for this row", just for different reasons.
            $this->notifyUser($message, $successCount, count($skipped) + count($flagged), $errors, array_merge($skipped, $flagged));
        }

        $this->storeSummaryResult($successCount, array_merge($skipped, $flagged), $errors);
    }

    /**
     * Replays the ba_staff CSV top-to-bottom building account_owner_id ->
     * account_no[] and customer_id -> account_no[] maps. Every account number
     * is kept: if one of an owner's accounts was skipped by the migration, the
     * profile still resolves through another one that was created.
     *
     * @return array{0: array<string,string[]>, 1: array<string,string[]>, 2: ?string} [ownerMap, customerIdMap, errorMessage]
     */
    private function buildAccountNoMaps(string $path): array
    {
        if (($handle = fopen($path, 'r')) === false) {
            return [[], [], "Unable to open account-owner CSV file."];
        }

        $headers = fgetcsv($handle, 0, ',');
        if (!$headers) {
            fclose($handle);
            return [[], [], 'Invalid or missing header row in the account-owner CSV file.'];
        }

        $headerMap = [];
        foreach ($headers as $i => $header) {
            $headerMap[strtolower(trim($header))] = $i;
        }

        $required = ['account_owner_id', 'account_no'];
        $missingColumns = array_diff($required, array_keys($headerMap));
        if (!empty($missingColumns)) {
            fclose($handle);
            return [[], [], 'Missing required column(s) in the account-owner CSV: ' . implode(', ', $missingColumns)];
        }

        $ownerToAccountNo = [];
        $customerIdToAccountNo = [];

        while (($data = fgetcsv($handle, 0, ',')) !== false) {
            $get = function (string $column) use ($headerMap, $data): ?string {
                $idx = $headerMap[$column] ?? null;
                if ($idx === null || !isset($data[$idx])) {
                    return null;
                }
                $value = trim((string) $data[$idx]);
                return $value === '' ? null : $value;
            };

            $accountNo = $get('account_no');
            if ($accountNo === null) {
                continue;
            }

            $owner = $get('account_owner_id');
            if ($owner !== null) {
                $ownerToAccountNo[$owner][] = $accountNo;
            }

            $customerId = $get('customer_id');
            if ($customerId !== null) {
                $customerIdToAccountNo[$customerId][] = $accountNo;
            }
        }

        fclose($handle);

        return [$ownerToAccountNo, $customerIdToAccountNo, null];
    }

    /** Last 10 digits only — the two exports don't agree on 234-prefix vs leading-0 formatting. */
    private function normalizePhone(?string $phone): ?string
    {
        if (!$phone) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $phone);
        if (strlen($digits) < 10) {
            return null;
        }

        return substr($digits, -10);
    }

    /** Returns the age in years if dob parses and falls in a plausible adult range (16-100), else null. */
    private function plausibleAge(string $dobRaw): ?int
    {
        try {
            $dob = Carbon::parse($dobRaw);
        } catch (\Throwable) {
            return null;
        }

        if ($dob->isFuture()) {
            return null;
        }

        $age = (int) $dob->diffInYears(now(), true);

        return ($age >= 16 && $age <= 100) ? $age : null;
    }

    private function failEarly(string $message): void
    {
        if (!$this->suppressNotification) {
            $this->notifyUser($message, 0, 0, [$message], []);
        }

        $this->storeSummaryResult(0, [], [$message]);
    }

    private function storeSummaryResult(int $successCount, array $skipped, array $errors): void
    {
        if (!$this->resultCacheKey) {
            return;
        }

        Cache::put($this->resultCacheKey, [
            'success_count' => $successCount,
            'skipped' => $skipped,
            'errors' => $errors,
        ], now()->addHours(6));
    }
}
