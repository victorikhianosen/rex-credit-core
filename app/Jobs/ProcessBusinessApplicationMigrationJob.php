<?php

namespace App\Jobs;

use App\Models\BusinessApplication;
use App\Models\NextOfKin;
use App\Models\Savings;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Jobs\Concerns\NotifiesUserOnCompletion;

/**
 * Attaches business details to an ALREADY-EXISTING Savings account (matched
 * by Primary_Account_No == Savings.account_number) — this job never creates
 * a Borrower or Savings account, only a business_applications row and,
 * optionally, a next_of_kins row.
 *
 * Resolving via the Savings row (not directly via Borrower.unique_number)
 * matters: it's how borrower_id gets exposed to link the business to the
 * right borrower, AND it's the same row that gets stamped with the new
 * business_id and account_type='business' (the business's parent account), which ProcessTerminalSubAccountMigrationJob later reads
 * straight off the parent Savings row to link terminals to the right
 * business — without this, that chain has nothing to read.
 *
 * business_code from the CSV is stored in business_applications.serial_number
 * — this is the join key a separate, future business-directors upload will
 * use to attach directors to the right business_applications row.
 *
 * A business_code that already exists is NOT skipped: it is re-linked to the
 * borrower who owns primary_account_no (fixing businesses imported against
 * the wrong borrower), its non-blank CSV fields are updated, a 'pending' status
 * becomes 'approved', and the account becomes its parent account. This is a deliberate exception to additive-only
 * imports. Rows where the account already belongs to another business, or the
 * business already has a different parent account, are skipped and reported.
 * Deleted businesses/accounts never match; a business_code repeated in the
 * file or shared by several businesses is rejected rather than guessed.
 */
class ProcessBusinessApplicationMigrationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, NotifiesUserOnCompletion;

    public int $timeout = 3600;
    public int $tries = 1;

    protected string $notifyType = 'business_application_migration';

    protected string $filePath;
    protected int $userId;
    protected ?string $resultCacheKey;
    protected bool $suppressNotification;

    /** business_type CSV value (lowercased, trimmed) => enum value */
    private const BUSINESS_TYPE_MAP = [
        'not registered' => 'not registered',
        'business name' => 'business name',
        'limited liability' => 'limited liability',
        'llc' => 'limited liability',
        'ltd' => 'limited liability',
        'cooperative' => 'cooperative',
        'co-operative' => 'cooperative',
    ];

    /**
     * Candidate header names for next-of-kin columns, tried in order.
     * The real CSV's exact headers weren't fully readable when this was
     * built — adjust these if the actual file uses different names.
     */
    private const NEXT_OF_KIN_HEADER_ALIASES = [
        'first_name' => ['next_of_kin_first_name', 'nok_first_name', 'business_next_of_kin_first_name'],
        'last_name' => ['next_of_kin_last_name', 'nok_last_name', 'business_next_of_kin_last_name'],
        'relationship' => ['next_of_kin_relationship', 'nok_relationship', 'business_next_of_kin_relationship'],
        'phone' => ['next_of_kin_phone', 'nok_phone', 'business_next_of_kin_phone'],
        'email' => ['next_of_kin_email', 'nok_email', 'business_next_of_kin_email'],
        'address' => ['next_of_kin_address', 'nok_address', 'business_next_of_kin_address'],
    ];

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
        $updatedCount = 0;
        $unchangedCount = 0;
        $updated = [];
        $skipped = [];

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
        $branchId = $user->branch_id;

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

        // withoutGlobalScopes() also drops SoftDeletes, so deleted rows are
        // excluded explicitly — a deleted account or business must never match.
        $savingsByAccountNo = Savings::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereNull('deleted_at')
            ->get(['id', 'account_number', 'borrower_id', 'business_id', 'account_type'])
            ->keyBy('account_number');

        // business_code => [business ids]; more than one id means the code is
        // ambiguous and the row is rejected rather than guessed.
        $existingByCode = BusinessApplication::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereNull('deleted_at')
            ->whereNotNull('serial_number')
            ->get(['id', 'serial_number'])
            ->groupBy('serial_number')
            ->map(fn ($group) => $group->pluck('id')->all())
            ->toArray();

        // business id => account numbers currently acting as its parent account.
        $parentAccountsByBusiness = $savingsByAccountNo
            ->filter(fn ($s) => $s->account_type === 'business' && $s->business_id !== null && $s->business_id !== '')
            ->groupBy(fn ($s) => (string) $s->business_id)
            ->map(fn ($group) => $group->pluck('account_number')->map(fn ($n) => (string) $n)->all())
            ->toArray();

        $borrowersWithNextOfKin = NextOfKin::where('company_id', $companyId)
            ->pluck('borrower_id')
            ->flip()
            ->toArray();

        $codesSeenInFile = [];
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

                $primaryAccountNo = $get('primary_account_no');
                $businessName = $get('business_name');
                $businessCode = $get('business_code');

                if (!$primaryAccountNo || !$businessName) {
                    $errors[] = "Row {$rowNum}: missing primary_account_no or business_name";
                    continue;
                }

                if ($businessCode !== null) {
                    if (isset($codesSeenInFile[$businessCode])) {
                        $errors[] = "Row {$rowNum}: duplicate business_code {$businessCode} in file (first seen on row {$codesSeenInFile[$businessCode]})";
                        continue;
                    }
                    $codesSeenInFile[$businessCode] = $rowNum;
                }

                $savings = $savingsByAccountNo[$primaryAccountNo] ?? null;
                if (!$savings) {
                    $errors[] = "Row {$rowNum}: no savings account found with account number {$primaryAccountNo} — savings account must already exist";
                    continue;
                }
                $borrowerId = (int) $savings->borrower_id;

                $fields = $this->businessFieldsFromCsv($get);

                if ($businessCode !== null && isset($existingByCode[$businessCode])) {
                    $ids = $existingByCode[$businessCode];
                    if (count($ids) > 1) {
                        $errors[] = "Row {$rowNum}: business_code {$businessCode} matches " . count($ids) . ' businesses (#' . implode(', #', $ids) . ') — resolve the duplicates first';
                        continue;
                    }

                    $outcome = $this->relinkExistingBusiness(
                        (int) $ids[0], $savings, $borrowerId, $fields, $parentAccountsByBusiness, $rowNum, $businessCode, $primaryAccountNo
                    );

                    if ($outcome['status'] === 'skipped') {
                        $skipped[] = $outcome['message'];
                        continue;
                    }
                    if ($outcome['status'] === 'error') {
                        $errors[] = $outcome['message'];
                        continue;
                    }
                    if ($outcome['status'] === 'updated') {
                        $updated[] = $outcome['message'];
                        $updatedCount++;
                    } else {
                        $unchangedCount++;
                    }
                } else {
                    try {
                        $business = BusinessApplication::create(array_merge($fields, [
                            'borrower_id' => $borrowerId,
                            'company_id' => $companyId,
                            'branch_id' => $branchId,
                            'serial_number' => $businessCode,
                            // Migrated businesses were already approved on Mifos.
                            'status' => 'approved',
                        ]));
                    } catch (\Throwable $e) {
                        $errors[] = "Row {$rowNum}: failed to create business application for {$primaryAccountNo}: " . $e->getMessage();
                        continue;
                    }

                    if ($businessCode !== null) {
                        $existingByCode[$businessCode] = [$business->id];
                    }

                    try {
                        // business_id + account_type='business' is what makes this savings the
                        // business's parent account everywhere (admin terminal/sub-account pages,
                        // rexmobileapp login + sub-account endpoints, BRM provisioning) — the same
                        // pair BusinessController's "Set as business account" writes. business_id
                        // alone leaves the business looking unprovisioned.
                        $this->linkParentAccount($savings, $business->id, $parentAccountsByBusiness);
                    } catch (\Throwable $e) {
                        $errors[] = "Row {$rowNum}: business application created, but failed to link business_id onto savings account {$primaryAccountNo}: " . $e->getMessage();
                    }

                    $successCount++;
                }

                if (!isset($borrowersWithNextOfKin[$borrowerId])) {
                    $nextOfKinData = $this->extractNextOfKin($get, $companyId, $branchId, $borrowerId);
                    if ($nextOfKinData) {
                        try {
                            NextOfKin::create($nextOfKinData);
                            $borrowersWithNextOfKin[$borrowerId] = true;
                        } catch (\Throwable $e) {
                            $errors[] = "Row {$rowNum}: business application saved, but next of kin failed for {$primaryAccountNo}: " . $e->getMessage();
                        }
                    }
                }
            }

            fclose($handle);
            DB::commit();

            $message = "Business application migration completed. Created: {$successCount}. Updated: {$updatedCount}. Unchanged: {$unchangedCount}. Skipped (conflicts): " . count($skipped) . '. Errors: ' . count($errors) . '.';

            if (!empty($updated)) {
                Log::info('ProcessBusinessApplicationMigrationJob: existing businesses re-linked', [
                    'company_id' => $companyId,
                    'file_path' => $this->filePath,
                    'updated_count' => $updatedCount,
                    'updated' => $updated,
                ]);
            }

            if (!empty($errors) || !empty($skipped)) {
                Log::warning('ProcessBusinessApplicationMigrationJob: row-level errors/skips', [
                    'company_id' => $companyId,
                    'file_path' => $this->filePath,
                    'error_count' => count($errors),
                    'errors' => $errors,
                    'skipped_count' => count($skipped),
                    'skipped' => $skipped,
                ]);
            }

            if (!$this->suppressNotification) {
                $this->notifyUser($message, $successCount + $updatedCount, count($errors), $errors, $skipped);
            }
            $this->storeSummaryResult([
                'success' => true,
                'message' => $message,
                'success_count' => $successCount,
                'updated_count' => $updatedCount,
                'unchanged_count' => $unchangedCount,
                'skipped_count' => count($skipped),
                'error_count' => count($errors),
                'errors' => $errors,
                'updated' => $updated,
                'skipped' => $skipped,
            ]);
        } catch (\Throwable $e) {
            if (isset($handle) && is_resource($handle)) {
                fclose($handle);
            }
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            Log::error('ProcessBusinessApplicationMigrationJob failed and rolled back.', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            if (!$this->suppressNotification) {
                $this->notifyUser('Business application migration failed and was rolled back: ' . $e->getMessage(), 0, count($errors), $errors, $skipped);
            }
            $this->storeSummaryResult([
                'success' => false,
                'message' => 'Business application migration failed and was rolled back: ' . $e->getMessage(),
                'success_count' => 0,
                'updated_count' => 0,
                'unchanged_count' => 0,
                'skipped_count' => count($skipped),
                'error_count' => count($errors) ?: 1,
                'errors' => $errors ?: [$e->getMessage()],
                'updated' => [],
                'skipped' => $skipped,
            ]);
        }
    }

    /**
     * Business fields read from the CSV; a blank cell comes back null.
     */
    private function businessFieldsFromCsv(callable $get): array
    {
        return [
            'business_name' => $get('business_name'),
            'business_type' => $this->normalizeBusinessType($get('business_type')),
            'industry' => $get('business_sector'),
            'business_address' => $get('business_address'),
            'state' => $get('state'),
            'lga' => $get('lga') ?? $get('lag'),
            'country' => $get('country'),
            'cac_regno' => $get('business_reg_no'),
            'tax_id' => $get('business_tax_id'),
            'business_email' => $get('business_email'),
            'business_phone' => $get('business_mobile_no'),
            'website' => $get('business_website'),
        ];
    }

    /**
     * A business_code that already exists is re-linked rather than skipped:
     * borrower_id is corrected to the borrower who owns primary_account_no,
     * non-blank CSV values overwrite the stored ones (blank cells never wipe
     * a value), and the account becomes the business's parent account.
     *
     * Skipped (nothing written) when the account already belongs to another
     * business, or the business already has a different parent account —
     * both need a human decision.
     *
     * @return array{status: string, message: string}
     */
    private function relinkExistingBusiness(
        int $businessId,
        Savings $savings,
        int $borrowerId,
        array $fields,
        array &$parentAccountsByBusiness,
        int $rowNum,
        string $businessCode,
        string $primaryAccountNo
    ): array {
        $linkedBusinessId = $savings->business_id;
        if ($linkedBusinessId !== null && $linkedBusinessId !== '' && (string) $linkedBusinessId !== (string) $businessId) {
            return ['status' => 'skipped', 'message' => "Row {$rowNum}: business_code {$businessCode} — account {$primaryAccountNo} is already linked to another business (#{$linkedBusinessId}); not changed"];
        }

        $otherParents = array_values(array_diff($parentAccountsByBusiness[(string) $businessId] ?? [], [(string) $primaryAccountNo]));
        if (!empty($otherParents)) {
            return ['status' => 'skipped', 'message' => "Row {$rowNum}: business_code {$businessCode} — BusinessApplication #{$businessId} already has parent account " . implode(', ', $otherParents) . ", not {$primaryAccountNo}; not changed"];
        }

        $business = BusinessApplication::withoutGlobalScopes()->find($businessId);
        if (!$business) {
            return ['status' => 'error', 'message' => "Row {$rowNum}: business_code {$businessCode} — BusinessApplication #{$businessId} could not be loaded"];
        }

        $oldBorrowerId = $business->borrower_id;
        $business->fill(array_merge(
            array_filter($fields, fn ($value) => $value !== null),
            ['borrower_id' => $borrowerId]
        ));
        // Migrated businesses were already approved on Mifos; only a 'pending' one is promoted
        // (a submitted/rejected decision made in rexcore is left alone).
        if (strtolower((string) $business->status) === 'pending') {
            $business->status = 'approved';
        }
        $changedFields = array_keys($business->getDirty());
        $needsLink = (string) $savings->business_id !== (string) $businessId || $savings->account_type !== 'business';

        if (empty($changedFields) && !$needsLink) {
            return ['status' => 'unchanged', 'message' => ''];
        }

        try {
            if (!empty($changedFields)) {
                $business->save();
            }
            if ($needsLink) {
                $this->linkParentAccount($savings, $businessId, $parentAccountsByBusiness);
            }
        } catch (\Throwable $e) {
            return ['status' => 'error', 'message' => "Row {$rowNum}: failed to update BusinessApplication #{$businessId} for {$primaryAccountNo}: " . $e->getMessage()];
        }

        $parts = [];
        if (in_array('borrower_id', $changedFields, true)) {
            $parts[] = 'borrower ' . ($oldBorrowerId ?? 'none') . " → {$borrowerId}";
        }
        $otherFields = array_diff($changedFields, ['borrower_id']);
        if (!empty($otherFields)) {
            $parts[] = 'fields: ' . implode(', ', $otherFields);
        }
        if ($needsLink) {
            $parts[] = "linked as parent account {$primaryAccountNo}";
        }

        return ['status' => 'updated', 'message' => "Row {$rowNum}: business_code {$businessCode} (BusinessApplication #{$businessId}) — " . implode('; ', $parts)];
    }

    /**
     * Makes $savings the business's parent account and keeps the in-memory
     * lookups in step so later rows in the same file see the link.
     */
    private function linkParentAccount(Savings $savings, int $businessId, array &$parentAccountsByBusiness): void
    {
        Savings::withoutGlobalScopes()->where('id', $savings->id)->update(['business_id' => $businessId, 'account_type' => 'business']);

        $savings->business_id = $businessId;
        $savings->account_type = 'business';
        $parentAccountsByBusiness[(string) $businessId][] = (string) $savings->account_number;
    }

    /**
     * Best-effort match against the four known enum values — an unrecognized
     * value is left null rather than rejecting the row.
     */
    private function normalizeBusinessType(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return self::BUSINESS_TYPE_MAP[strtolower(trim($value))] ?? null;
    }

    /**
     * Only returns a payload if the next_of_kins NOT NULL columns
     * (first_name, last_name, relationship, phone) are all present.
     */
    private function extractNextOfKin(callable $get, int $companyId, ?int $branchId, int $borrowerId): ?array
    {
        // next_of_kins.branch_id is NOT NULL; an uploader without a branch
        // simply gets no next of kin rather than failing the whole file.
        if ($branchId === null) {
            return null;
        }

        $values = [];
        foreach (self::NEXT_OF_KIN_HEADER_ALIASES as $field => $aliases) {
            $value = null;
            foreach ($aliases as $alias) {
                $value = $get($alias);
                if ($value !== null) {
                    break;
                }
            }
            $values[$field] = $value;
        }

        if (!$values['first_name'] || !$values['last_name'] || !$values['relationship'] || !$values['phone']) {
            return null;
        }

        return [
            'company_id' => $companyId,
            'branch_id' => $branchId,
            'borrower_id' => $borrowerId,
            'first_name' => $values['first_name'],
            'last_name' => $values['last_name'],
            'relationship' => $values['relationship'],
            'phone' => $values['phone'],
            'email' => $values['email'],
            'address' => $values['address'],
        ];
    }

    private function failEarly(string $message): void
    {
        Log::error('ProcessBusinessApplicationMigrationJob: ' . $message);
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
            'skipped' => [],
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
