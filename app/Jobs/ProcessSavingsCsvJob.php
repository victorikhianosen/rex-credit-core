<?php

namespace App\Jobs;

use App\Models\Savings;
use App\Models\SavingsProduct;
use App\Models\AccountGlMapping;
use App\Models\Borrower;
use App\Models\ChartOfAccount;
use App\Models\CustomField;
use App\Models\User;
use App\Services\SavingsLedgerService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use App\Jobs\Concerns\NotifiesUserOnCompletion;

class ProcessSavingsCsvJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, NotifiesUserOnCompletion;

    public int $timeout = 3600;
    public int $tries = 1;

    protected string $notifyType = 'savings_account';

    protected string $filePath;
    protected int $userId;
    protected int $chunkSize = 250;
    protected ?string $resultCacheKey;
    protected bool $suppressNotification;
    protected bool $isMigration;

    public function __construct(string $filePath, int $userId, ?string $resultCacheKey = null, bool $suppressNotification = false, bool $isMigration = false)
    {
        $this->filePath = $filePath;
        $this->userId = $userId;
        $this->resultCacheKey = $resultCacheKey;
        $this->suppressNotification = $suppressNotification;
        $this->isMigration = $isMigration;
    }

    public function handle()
    {
        // Force a fresh connection — queue workers reuse connections that may
        // have timed out while the job waited in the queue.
        DB::reconnect();

        $fullPath = storage_path('app/' . $this->filePath);

        if (!file_exists($fullPath)) {
            Log::error("ProcessSavingsCsvJob: File not found at {$fullPath}");
            $this->storeSummaryResult([
                'success' => false,
                'message' => "File not found at {$fullPath}",
                'processed_count' => 0,
                'account_numbers' => [],
                'errors' => ["File not found at {$fullPath}"],
            ]);
            return;
        }

        try {
        Log::info("ProcessSavingsCsvJob: Starting upload for {$this->filePath}");

        $user = User::find($this->userId);
        if (!$user) {
            Log::error("ProcessSavingsCsvJob: user {$this->userId} not found.");
            $this->storeSummaryResult([
                'success' => false,
                'message' => "User {$this->userId} not found.",
                'processed_count' => 0,
                'account_numbers' => [],
                'errors' => ["User {$this->userId} not found."],
            ]);
            return;
        }
        $branchId = $user->branch_id;
        $companyId = $user->company_id;

        // Queue workers do not have an authenticated user, so do not rely on CompanyScope here.
        $products = SavingsProduct::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->pluck('id', 'product_name')
            ->mapWithKeys(fn($id, $name) => [strtolower(trim($name)) => $id])
            ->toArray();

        $borrowers = Borrower::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->pluck('id', 'unique_number')
            ->toArray();

        $customFields = CustomField::where('table_name', 'savings')->get()->keyBy('field_name');

        $migrationGlId = null;
        if ($this->isMigration) {
            $migrationGl = ChartOfAccount::withoutGlobalScopes()
                ->where('code', '99999999')
                ->where('company_id', $companyId)
                ->first();

            if (!$migrationGl) {
                if (!$this->suppressNotification) {
                    $this->notifyUser('Migration GL (code 99999999) not found for company.', 0, 0);
                }
                $this->storeSummaryResult([
                    'success' => false,
                    'message' => 'Migration GL (code 99999999) not found for company.',
                    'processed_count' => 0,
                    'account_numbers' => [],
                    'errors' => ['Migration GL (code 99999999) not found for company.'],
                ]);
                return;
            }
            $migrationGlId = $migrationGl->id;
        }

        $glMappings = AccountGlMapping::withoutGlobalScopes()
            ->where('product_type', 'savings')
            ->where('company_id', $companyId)
            ->get()
            ->keyBy('product_id');

        $fieldMapping = [
            'Savings Product' => 'savings_product_id',
            'Account Number' => 'old_account_number',
            'NUBAN' => 'account_number',
            'Account Name' => 'account_name',
            'Ledger Balance' => 'ledger_balance',
            'Available Balance' => 'available_balance',
            'Account Tier Level' => 'account_tier',
            'Date Opened' => 'created_at',
            'Status' => 'status',
        ];

        $processed = $this->processFile(
            $fullPath,
            $fieldMapping,
            $products,
            $borrowers,
            $customFields,
            $migrationGlId,
            $glMappings,
            $branchId,
            $companyId,
            $this->isMigration
        );

        Log::info("ProcessSavingsCsvJob: Upload completed for {$this->filePath}");
        $fileName = basename($this->filePath);
        $completionMessage = "Batch upload completed! ({$fileName})";
        if (!$this->suppressNotification) {
            $this->notifyUser($completionMessage, $processed['processed_count'] ?? 0, 0);
        }
        $this->storeSummaryResult([
            'success' => true,
            'message' => $completionMessage,
            'processed_count' => $processed['processed_count'] ?? 0,
            'account_numbers' => $processed['account_numbers'] ?? [],
            'errors' => [],
        ]);
        } catch (\Throwable $e) {
            Log::error("ProcessSavingsCsvJob failed and rolled back: {$e->getMessage()}");
            if (!$this->suppressNotification) {
                $this->notifyUser('Batch upload failed and was rolled back: ' . $e->getMessage(), 0, 1);
            }
            $this->storeSummaryResult([
                'success' => false,
                'message' => 'Batch upload failed and was rolled back: ' . $e->getMessage(),
                'processed_count' => 0,
                'account_numbers' => [],
                'errors' => [$e->getMessage()],
            ]);
        }
          
    }

    protected function processFile(
        string $fullPath,
        array $fieldMapping,
        array $products,
        array $borrowers,
        $customFields,
        ?int $migrationGlId,
        $glMappings,
        int $branchId,
        int $companyId,
        bool $isMigration
    ): array {
        if (($handle = fopen($fullPath, 'r')) === false) {
            throw new \RuntimeException('Unable to open file for processing.');
        }

        $headers = fgetcsv($handle, 1000, ',');
        $batchSavings = [];
        $batchCustoms = [];
        $now = business_date($companyId);
        $rowCount = 0;
        $accountNumbers = [];
        $savingsLedger = app(SavingsLedgerService::class);
        $dateValue = Carbon::parse($now)->format('Y-m-d H:i:s');

        while (($data = fgetcsv($handle, 1000, ',')) !== false) {
            $record = [];
            $customFieldValues = [];

            foreach ($headers as $index => $header) {
                $header = trim($header);
                $value = $data[$index] ?? null;
                $value = trim($value ?? '');
                $value = iconv('UTF-8', 'UTF-8//IGNORE', $value);

                if (isset($fieldMapping[$header])) {
                    $fieldName = $fieldMapping[$header];

                    if ($fieldName === 'savings_product_id') {
                        $record[$fieldName] = $products[strtolower(trim($value))] ?? null;
                    } elseif ($fieldName === 'account_number') {
                        $record['borrower_id'] = $borrowers[$value] ?? null;
                        $record['account_number'] = $value;
                    } elseif ($fieldName === 'available_balance' || $fieldName === 'ledger_balance') {
                        if ($isMigration) {
                            $cleanValue = str_replace(',', '', $value);
                            if (is_numeric($cleanValue) && $cleanValue < 0) {
                                $record[$fieldName] = 0;
                            } else {
                                $record[$fieldName] = is_numeric($cleanValue) ? (float)$cleanValue : 0.0;
                            }
                        } else {
                            $record[$fieldName] = 0;
                        }
                    } else {
                        $record[$fieldName] = "$value";
                    }
                } elseif ($customFields->has($header)) {
                    $customField = $customFields[$header];
                    $customFieldValues[] = [
                        'custom_fields_id' => $customField->id,
                        'value' => $value ?? $customField->default_value,
                    ];
                }
            }

            if ($isMigration && array_key_exists('ledger_balance', $record) && !array_key_exists('available_balance', $record)) {
                $record['available_balance'] = $record['ledger_balance'];
            }
            if (!$isMigration) {
                $record['available_balance'] = 0;
                $record['ledger_balance'] = 0;
            }

            if (empty($record['borrower_id'])) {
                throw new \RuntimeException("Row {$rowCount}: borrower not found for account/NUBAN.");
            }
            if (empty($record['savings_product_id'])) {
                throw new \RuntimeException("Row {$rowCount}: savings product not found.");
            }
            if (empty($record['account_number'])) {
                throw new \RuntimeException("Row {$rowCount}: account number is required.");
            }
            $accountNumbers[] = (string) $record['account_number'];

            $batchSavings[] = array_merge($record, [
                'branch_id' => $branchId,
                'company_id' => $companyId,
                'created_at' => $dateValue,
                'updated_at' => $now,
                'account_type' => 'individual',
                'nuban' => $record['account_number'],
            ]);

            $batchCustoms[] = $customFieldValues;
            $rowCount++;

            if ($rowCount % $this->chunkSize === 0) {
                $batchRef = 'MIG-' . strtoupper(Str::random(8));
                $this->insertChunk($batchSavings, $batchCustoms, $migrationGlId, $batchRef, $glMappings, $savingsLedger, $isMigration);
                $batchSavings = [];
                $batchCustoms = [];
            }
        }

        if (!empty($batchSavings)) {
            $batchRef = 'MIG-' . strtoupper(Str::random(8));
            $this->insertChunk($batchSavings, $batchCustoms, $migrationGlId, $batchRef, $glMappings, $savingsLedger, $isMigration);
        }

        fclose($handle);

        return [
            'processed_count' => $rowCount,
            'account_numbers' => array_values(array_unique($accountNumbers)),
        ];
    }

    protected function insertChunk(
        array $savingsToInsert,
        array $customValuesGrouped,
        ?int $migrationGlId,
        string $batchRef,
        $glMappings,
        SavingsLedgerService $savingsLedger,
        bool $isMigration
    )
    {
        // Fresh connection for every chunk — managed DB proxies on Laravel Cloud
        // drop idle connections mid-job; reconnecting here prevents "server has gone away".
        DB::reconnect();

        // Log::info('ProcessSavingsCsvJob: inserting chunk', [
        //     'rows'      => count($savingsToInsert),
        //     'batch_ref' => $batchRef,
        //     'migration' => $isMigration,
        // ]);

        $insertRows = [];
        $savingsSnapshot = [];
        foreach ($savingsToInsert as $row) {
            $insertRows[] = array_merge($row, [
                'available_balance' => $isMigration ? (float)($row['available_balance'] ?? 0) : 0,
                'ledger_balance' => $isMigration ? (float)($row['ledger_balance'] ?? 0) : 0,
            ]);
        }

        Savings::insert($insertRows);

        // Retrieve the IDs of newly inserted accounts
        $companyId = $savingsToInsert[0]['company_id'] ?? null;
        $insertedAccounts = Savings::withoutGlobalScopes()
            ->when($companyId, fn($query) => $query->where('company_id', $companyId))
            ->whereIn('account_number', array_column($savingsToInsert, 'account_number'))
            ->pluck('id', 'account_number');

        $events = [];
        $nowTs = now()->toDateTimeString();
        $nowTime = now()->toTimeString();

        if ($isMigration) {
            if (!$migrationGlId) {
                throw new \RuntimeException('Migration GL (code 99999999) not found for company.');
            }
            foreach ($savingsToInsert as $savings) {
                $savingsId = $insertedAccounts[$savings['account_number']] ?? null;
                $transactionDate = business_date($savings['company_id']) ?? now()->toDateString();
                $transactionTime = $nowTime;
                $openingBalance = (float)($savings['ledger_balance'] ?? 0);

                if (!$savingsId || $openingBalance <= 0) {
                    continue;
                }

                $glMapping = $glMappings[$savings['savings_product_id']] ?? null;
                if (!$glMapping || empty($glMapping->control_gl)) {
                    Log::error('ProcessSavingsCsvJob: Missing savings control GL mapping.', [
                        'savings_product_id' => $savings['savings_product_id'] ?? null,
                        'account_number' => $savings['account_number'] ?? null,
                        'company_id' => $savings['company_id'] ?? null,
                        'available_mapping_product_ids' => collect($glMappings)->keys()->values()->all(),
                    ]);
                    throw new \RuntimeException('Missing savings GL mapping for migration.');
                }

                $reference = $batchRef . '-' . ($savingsId ?? Str::random(6));

                $savingsSnapshot[$savingsId] = [
                    'id' => $savingsId,
                    'borrower_id' => $savings['borrower_id'] ?? null,
                    'available_balance' => 0,
                    'ledger_balance' => 0,
                    'overdraft_balance' => $savings['overdraft_balance'] ?? 0,
                    'overdraft_fees' => $savings['overdraft_fees'] ?? 0,
                    'savings_product_id' => $savings['savings_product_id'] ?? null,
                    'company_id' => $savings['company_id'],
                    'branch_id' => $savings['branch_id'],
                ];

                $events[] = [
                    'company_id' => $savings['company_id'],
                    'branch_id' => $savings['branch_id'],
                    'borrower_id' => $savings['borrower_id'] ?? null,
                    'savings_id' => $savingsId,
                    'direction' => 'credit',
                    'amount' => $openingBalance,
                    'second_leg_coa_id' => $migrationGlId,
                    'transaction_date' => $transactionDate,
                    'transaction_time' => $transactionTime,
                    'description' => 'Savings opening balance migration',
                    'narration' => 'Savings migration opening balance - ' . ($savings['account_number'] ?? ''),
                    'reference' => $reference,
                    'status' => 'approved',
                    'link_id' => $savingsId,
                    'link_type' => 'savings',
                    'apply_holds' => false,
                    'skip_overdraft' => true,
                ];
            }
        }

        if (!empty($events)) {
            $savingsLedger->postBatch($events, [
                'batch_ref' => $batchRef,
                'now' => $nowTs,
                'skip_transaction' => false,
                'savings_snapshot' => $savingsSnapshot,
                'savings_gl_map' => $glMappings,
                'skip_holds' => true,
            ]);
        }
        // Diagnostic: enable temporarily for balance sequence checks per upload batch.
        // \App\Http\Helpers\JournalHelper::debugBalanceSequence($batchRef, null, $savingsToInsert[0]['company_id'] ?? null);
    }


    protected function storeSummaryResult(array $summary): void
    {
        if (!$this->resultCacheKey) {
            return;
        }

        Cache::put($this->resultCacheKey, $summary, now()->addMinutes(15));
    }
}
