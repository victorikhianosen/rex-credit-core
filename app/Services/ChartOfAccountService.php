<?php

namespace App\Services;

use App\Services\GeneralLedgerService;
use App\Models\AccountTypeMain;
use App\Models\AccountType;
use App\Models\CashFlowType;
use App\Models\BankAccount;
use App\Models\ChartOfAccount;
use App\Models\Journal;
use App\Models\Loan;
use App\Models\Savings;
use Illuminate\Support\Facades\DB;


class ChartOfAccountService
{
    public function createEntry($code, $name, $status, $groupName, $accountTypeName, $cashFlowTypeName, $branchIds, ?int $companyId = null, ?int $branchId = null)
    {
        $branchId = $branchId ?? (auth()->check() ? auth()->user()->branch_id : null);
        $companyId = $companyId ?? (auth()->check() ? auth()->user()->company_id : null);
        if (!$companyId || !$branchId) {
            \Log::warning('ChartOfAccountService:createEntry missing company_id or branch_id.');
            throw new \RuntimeException('company_id and branch_id are required to create chart of account entry.');
        }

        $group = AccountTypeMain::where('name', $groupName)->value('id');
        $accountType = AccountType::where('name', $accountTypeName)->value('id');
        $cashFlowType = CashFlowType::where('name', $cashFlowTypeName)->value('id');
        // dd($groupName, $accountTypeName, $cashFlowTypeName, $group, $accountType, $cashFlowType);

        if (!$group || !$accountType || !$cashFlowType) {
            throw new \Exception('Invalid group, account type, or cash flow type name provided.');
        }

        $data = [
            "code" => $code,
            "name" => $name,
            "type" => $accountType,
            "group" => $group,
            "cash_flow_type" => $cashFlowType,
            "branch_ids" => implode(',', $branchIds),
            "bring_forward" => 'yes',
            "status" => $status,
            "branch_id" => $branchId,
            "company_id" => $companyId,
        ];

        // dd($data);
        ChartOfAccount::create($data);
    }

    function getNextJournalId()
    {
        // Retrieve the last ID from the journals table
        $lastId = DB::table('journals')->max('id');

        // If no records exist, start with 1; otherwise, increment the last ID by 1
        $nextId = $lastId ? $lastId + 1 : 1;

        return $nextId;
    }

    function generateNextChartOfAccountCode($mainAccountPrefix)
    {
        // Validate that the main account prefix is valid
        $validPrefixes = ['1', '2', '3', '4', '5'];
        if (!in_array($mainAccountPrefix, $validPrefixes)) {
            throw new \Exception('Invalid main account prefix provided.');
        }

        // Fetch existing codes that match the prefix
        $existingCodes = ChartOfAccount::where('code', 'like', "{$mainAccountPrefix}%")
            ->orderBy('code', 'desc')
            ->pluck('code')
            ->map(function ($code) {
                return (int)$code; // Ensure codes are treated as integers
            })
            ->toArray();

        // Determine the base and maximum code for the prefix
        $baseCode = (int)($mainAccountPrefix . "0000000000"); // Example: For '2', start at 2000
        $maxCode = (int)($mainAccountPrefix . "9999999999"); // Example: For '2', end at 2999

        if (empty($existingCodes)) {
            // If no codes exist for this prefix, start with the base code + 10
            return $baseCode + 10;
        }

        $currentMaxCode = max($existingCodes);
        // dd($currentMaxCode, $maxCode);
        if ($currentMaxCode >= $maxCode) {
            throw new \Exception('No more codes available for the specified main account prefix.');
        }

        // Default increment by 10, reduce to 1 if fewer than 10 codes remain
        $increment = ($maxCode - $currentMaxCode < 10) ? 1 : 10;

        // Calculate next code
        $nextCode = $currentMaxCode + $increment;

        return $nextCode;
    }

    function addJournalEntry($amount, $debit_coa_id, $credit_coa_id, $narration, $date,  $category, $debit_link_id = null, $debit_link_type = null, $credit_link_id = null, $credit_link_type = null, $tax_rate = 0, ?int $companyId = null, ?int $branchId = null)
    {
        $grouping = $this->getNextJournalId();
        //get borrower_id
        $borrower_id = null;
        if ($debit_link_type = 'savings') {
            $savings = Savings::find($debit_link_id);
            if ($savings) {
                $borrower_id = $savings->borrower_id;
                $company_id = $savings->company_id;
                $branch_id = $savings->branch_id;
            }
        }
        if ($credit_link_type = 'savings') {
            $savings = Savings::find($debit_link_id);
            if ($savings) {
                $borrower_id = $savings->borrower_id;
                $company_id = $savings->company_id;
                $branch_id = $savings->branch_id;
            }
        }
        if ($debit_link_type = 'loan') {
            $loan = Loan::find($debit_link_id);
            if ($loan) {
                $borrower_id = $loan->borrower_id;
                $company_id = $loan->company_id;
                $branch_id = $loan->branch_id;
            }
        }
        if ($credit_link_type = 'loan') {
            $loan = Loan::find($debit_link_id);
            if ($loan) {
                $borrower_id = $loan->borrower_id;
                $company_id = $loan->company_id;
                $branch_id = $loan->branch_id;
            }
        }

        $company_id = $company_id ?? $companyId ?? (auth()->check() ? auth()->user()->company_id : null);
        $branch_id = $branch_id ?? $branchId ?? (auth()->check() ? auth()->user()->branch_id : null);
        if (!$company_id || !$branch_id) {
            \Log::warning('ChartOfAccountService:addJournalEntry missing company_id or branch_id.');
            throw new \RuntimeException('company_id and branch_id are required to add journal entry.');
        }

        //Debit Side
        $journals[] = [
            'company_id' => $company_id,
            'branch_id' => $branch_id,
            'coa_id' => $debit_coa_id,
            'narration' => $narration,
            'description' => $category, // Accrual or Cash basis
            'journal_date' => $date,
            'batch_ref' => $grouping, // Link the entry to the same group
            'tax_rate' => $tax_rate,
            'debit_amount' => (float)($amount),
            'credit_amount' => 0,
            'status' => 'approved',
            'type' => 'debit',
            'link_id' => $debit_link_id,
            'link_type' => $debit_link_type,
            'borrower_id' => $borrower_id,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        //credit Side
        $journals[] = [
            'company_id' => $company_id,
            'branch_id' => $branch_id,
            'coa_id' => $credit_coa_id,
            'narration' => $narration,
            'description' => $category, // Accrual or Cash basis
            'journal_date' => $date,
            'batch_ref' => $grouping, // Link the entry to the same group
            'tax_rate' => $tax_rate,
            'debit_amount' => 0,
            'credit_amount' => (float)($amount),
            'status' => 'approved',
            'type' => 'credit',
            'link_id' => $credit_link_id,
            'link_type' => $credit_link_type,
            'borrower_id' => $borrower_id,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        // dd($journals);
        try {
            app(GeneralLedgerService::class)->post($journals);

            return "Journals added successfully";
        } catch (\Exception $e) {
            return 'Failed to create Chart of Account: ' . $e->getMessage();
        }
    }
}
