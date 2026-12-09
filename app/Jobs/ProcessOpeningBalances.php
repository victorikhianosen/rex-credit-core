<?php

namespace App\Jobs;

use App\Models\AccountGlMapping;
use App\Models\ChartOfAccount;
use App\Http\Helpers\JournalHelper;
use App\Services\GeneralLedgerService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Jobs\Concerns\NotifiesUserOnCompletion;
use Illuminate\Support\Facades\Log;

class ProcessOpeningBalances implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, NotifiesUserOnCompletion;

    protected string $notifyType = 'trial_balance';

    protected $filePath;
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
    public function handle(): void
    {

        $path = storage_path('app/' . $this->filePath);

        if (!file_exists($path)) {
            $this->notifyUser('File not found for borrower bulk upload: ' . $path, 0, 0);
            return;
        }

        if (($handle = fopen($path, 'r')) === false) {
            $this->notifyUser('Could not open file for borrower bulk upload: ' . $path, 0, 0);
            return;
        }

        $data = array_map('str_getcsv', file($path));
        $header = array_map('trim', $data[0]);
        unset($data[0]);

        $accounts = $skipped = [];
        $journalRows = [];
        $companyId = $this->user->company_id ?? null;
        $branchId = $this->user->branch_id ?? null;
        $today = business_date($companyId);
        $batchRef = JournalHelper::generateBatchRef('OB');

        $migrationGl = ChartOfAccount::withoutGlobalScopes()
            ->where('code', '99999999')
            ->when($companyId, function ($query, $companyId) {
                return $query->where('company_id', $companyId);
            })
            ->first();

        if (!$migrationGl) {
            $message = "Opening balances upload failed. Migration GL (code 99999999) not found.";
            Log::error($message);
            $this->notifyUser($message, 0, 0);
            return;
        }

        // Savings control GLs must not be posted to directly — their balance is
        // derived from individual savings account balances via SavingsLedgerService.
        // Mirror the exact query JournalService uses so we catch the same IDs it blocks.
        $savingsControlGlIds = array_flip(
            AccountGlMapping::withoutGlobalScopes()
                ->where('product_type', 'savings')
                ->where('company_id', $companyId)
                ->whereNotNull('control_gl')
                ->pluck('control_gl')
                ->map(fn($id) => (int) $id)
                ->unique()
                ->toArray()
        );

        foreach ($data as $row) {
            // Skip incomplete rows
            if (count($row) < count($header)) {
                continue;
            }

            // Map row to headers
            $row = array_combine($header, array_map('trim', $row));

            // --- Skip empty or subtitle rows ---
            $isEmptyRow = empty(array_filter($row));
            $isSubtitleRow = (
                empty($row['Code']) && !empty($row['GL'])
            );

            if ($isEmptyRow || $isSubtitleRow) {
                continue;
            }

            $requiredHeaders = ['Code', 'GL', 'Debit', 'Credit'];
            $missing = array_diff($requiredHeaders, array_keys($row));

            if (!empty($missing)) {
                $message = "Opening balances upload failed. Missing required columns: " . implode(', ', $missing);
                Log::error($message);
                $this->notifyUser($message, count($accounts), count($skipped));
                return;
            }

            $exist = ChartOfAccount::withoutGlobalScopes()
                ->where('code', trim($row['Code']))
                ->when($companyId, fn($q) => $q->where('company_id', $companyId))
                ->first();

            if (!$exist) {
                Log::info("OpeningBalances: SKIPPED (not found in COA) code={$row['Code']}");
                $skipped[] = $row['Code'];
                continue;
            }

            if (strtolower((string) $exist->bring_forward) == 'no') {
                Log::info("OpeningBalances: SKIPPED (bring_forward=no) code={$exist->code} name={$exist->name} bring_forward=" . json_encode($exist->bring_forward));
                $skipped[] = $row['Code'];
                continue;
            }

            Log::info("OpeningBalances: IMPORTING code={$exist->code} name={$exist->name} bring_forward=" . json_encode($exist->bring_forward) . " debit={$row['Debit']} credit={$row['Credit']}");

            if (isset($savingsControlGlIds[(int) $exist->id])) {
                $skipped[] = $row['Code'] . ' (savings control GL — import via savings upload)';
                continue;
            }

            $debit = floatval(str_replace(',', '', $row['Debit']));
            $credit = floatval(str_replace(',', '', $row['Credit']));

            if ($debit <= 0 && $credit <= 0) {
                continue;
            }

            $entryCompanyId = $exist->company_id ?? $companyId;
            $entryBranchId = $exist->branch_id ?? $branchId;
            $narration = 'Opening balance migration - ' . $exist->code . ' ' . $exist->name;

            if ($debit > 0) {
                $journalRows[] = [
                    'coa_id' => $exist->id,
                    'company_id' => $entryCompanyId,
                    'branch_id' => $entryBranchId,
                    'journal_date' => $today,
                    'narration' => $narration,
                    'description' => 'Opening balance upload',
                    'debit_amount' => $debit,
                    'credit_amount' => 0,
                    'status' => 'approved',
                    'batch_ref' => $batchRef,
                    'link_id' => $exist->id,
                    'link_type' => 'GL',
                ];

                $journalRows[] = [
                    'coa_id' => $migrationGl->id,
                    'company_id' => $entryCompanyId,
                    'branch_id' => $entryBranchId,
                    'journal_date' => $today,
                    'narration' => $narration . ' (Migration GL)',
                    'description' => 'Showing offset for opening balance',
                    'debit_amount' => 0,
                    'credit_amount' => $debit,
                    'status' => 'approved',
                    'batch_ref' => $batchRef,
                    'link_id' => $migrationGl->id,
                    'link_type' => 'GL',
                ];
            }

            if ($credit > 0) {
                $journalRows[] = [
                    'coa_id' => $exist->id,
                    'company_id' => $entryCompanyId,
                    'branch_id' => $entryBranchId,
                    'journal_date' => $today,
                    'narration' => $narration,
                    'description' => 'Opening balance upload',
                    'debit_amount' => 0,
                    'credit_amount' => $credit,
                    'status' => 'approved',
                    'batch_ref' => $batchRef,
                    'link_id' => $exist->id,
                    'link_type' => 'GL',
                ];

                $journalRows[] = [
                    'coa_id' => $migrationGl->id,
                    'company_id' => $entryCompanyId,
                    'branch_id' => $entryBranchId,
                    'journal_date' => $today,
                    'narration' => $narration . ' (Migration GL)',
                    'description' => 'Showing offset for opening balance',
                    'debit_amount' => $credit,
                    'credit_amount' => 0,
                    'status' => 'approved',
                    'batch_ref' => $batchRef,
                    'link_id' => $migrationGl->id,
                    'link_type' => 'GL',
                ];
            }

            $accounts[] = $exist->code;
        }


        try {
            if (!empty($journalRows)) {
                app(GeneralLedgerService::class)->post($journalRows);

                $message = "Opening balances posted successfully. Skipped: " . implode(', ', $skipped);
                $this->notifyUser($message, count($accounts), count($skipped));
            } else {
                $message = "No valid balances found in upload. Skipped: " . implode(', ', $skipped);
                $this->notifyUser($message, 0, count($skipped));
            }
        } catch (\Exception $e) {

            $message = "Opening balances upload error: " . $e->getMessage();
            $this->notifyUser($message, count($accounts), count($skipped));
        }
    }


}
