<?php

namespace App\Http\Controllers;


use App\Services\GeneralLedgerService;
use App\Models\AccountType;
use App\Models\AccountTypeMain;
use App\Models\BankAccount;
use App\Models\Branch;
use App\Models\BranchEquity;
use App\Models\CashFlowType;
use App\Models\ChartOfAccount;
use App\Models\Expense;
use App\Models\Income;
use App\Models\InterBankTransfer;
use App\Models\InvestorAccountTransaction;
use App\Models\Journal;
use App\Models\Loan;
use App\Models\Payroll;
use App\Models\Repayment;
use App\Models\SavingsTransaction;
use App\Models\Tax;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use App\Jobs\GenerateLedgerReport;
use App\Jobs\ProcessOpeningBalances;
use App\Models\AccountGlMapping;
use App\Models\Batch;
use App\Models\Borrower;
use App\Models\Company;
use App\Models\LedgerReport;
use App\Models\Savings;
use App\Services\ChartOfAccountService;
use App\Services\SavingsLedgerService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Collection;

class AccountController extends Controller
{
    private function tryParseDateFormats(string $value, array $formats): ?string
    {
        foreach ($formats as $format) {
            try {
                return Carbon::createFromFormat($format, $value)->format('Y-m-d');
            } catch (\Throwable $e) {
                // Try next format
            }
        }

        return null;
    }

    public function lookup()
    {
        $discrepancies = [];
        return view('action_gl_mapping.discrepancies', ['discrepancies' => $discrepancies]);
    }

    public function searchAccount(Request $request)
    {
        $type = $request->query('type');
        $q = $request->query('q');

        if ($type === 'customer') {
            $companyId = auth()->user()->company_id;
            $results = Borrower::withoutGlobalScopes() // Remove booted/global scopes
                ->leftJoin('savings', 'borrowers.id', '=', 'savings.borrower_id')
                ->where(function ($query) use ($q) {
                    $query->where('borrowers.first_name', 'like', "%$q%")
                        ->orWhere('borrowers.last_name', 'like', "%$q%")
                        ->orWhere('savings.account_number', 'like', "%$q%");
                })
                ->where('savings.company_id', $companyId)
                ->where('borrowers.company_id', $companyId)
                ->select('savings.account_number', 'savings.available_balance', 'borrowers.first_name', 'borrowers.last_name')
                ->limit(10)
                ->get()
                ->map(fn($b) => [
                    'ref' => $b->account_number,
                    'name' => $b->first_name . ' ' . $b->last_name,
                    'display' => $b->account_number . ' - ' . $b->first_name . ' ' . $b->last_name,
                    'available_balance' => $b->available_balance,
                ]);
        } else {
            $results = ChartOfAccount::where('code', 'like', "%$q%")
                ->orWhere('name', 'like', "%$q%")
                ->limit(10)
                ->get()
                ->map(fn($gl) => [
                    'ref' => $gl->code,
                    'name' => $gl->name,
                    'display' => $gl->code . ' - ' . $gl->name
                ]);
        }

        return response()->json($results);
    }


    public function compareExcelFiles(Request $request)
    {

        // dd($request->file('file1'));

        // Validate uploaded files
        // $request->validate([
        //     'file1' => 'required|file|mimes:xlsx',
        //     'file2' => 'required|file|mimes:xlsx',
        // ]);

        // Load the Excel files
        $file1Data = Excel::toCollection(null, $request->file('file1'))->first();
        $file2Data = Excel::toCollection(null, $request->file('file2'))->first();

        // Normalize data: Convert each row to an associative array with column names as keys
        $file1Data = $this->normalizeExcelData($file1Data);
        $file2Data = $this->normalizeExcelData($file2Data);

        // dd($file1Data, $file2Data);
        // Find records present in file1 but not in file2
        $file1Unique = $file1Data->diff($file2Data);

        // Find records present in file2 but not in file1
        $file2Unique = $file2Data->diff($file1Data);

        // Prepare combined discrepancies
        $discrepancies = $file1Unique->merge($file2Unique);

        // Return the discrepancies as a table
        return view('action_gl_mapping.discrepancies', ['discrepancies' => $discrepancies]);
    }

    /**
     * Normalize Excel data: Convert rows to associative arrays with keys.
     */
    private function normalizeExcelData($data)
    {
        $keys = $data->first()->toArray(); // First row contains column names
        return $data->skip(1)->map(function ($row) use ($keys) {
            return array_combine($keys, $row->toArray());
        });
    }


    function importTransactions($filePath = null)
    {
        DB::beginTransaction();

        try {
            $file = Batch::where('status', 'pending')->first();

            // If no pending file, handle the error
            if (!$file) {
                return 'No pending file found';
            }

            // Get the file path (make sure this is relative to the 'public' disk)
            $filePath = $file->file_path;
            $fullPath = public_path($filePath);  // Assuming your files are in the 'public' folder

            $file_handle = fopen($fullPath, 'r');

            // Read the header row
            $headers = fgetcsv($file_handle, 1000, ',');

            // Clean up headers: remove unwanted characters
            $headers = array_map(function ($header) {
                // Remove unwanted characters (non-breaking spaces, leading 'b"' or any special characters)
                return trim(preg_replace('/[^\x20-\x7E]/', '', $header)); // Removes non-ASCII characters
            }, $headers);

            // Debug: Print the cleaned headers
            // dd($headers);

            // Normalize header values (lowercase, replace spaces with underscores)
            $headers = array_map(function ($header) {
                return strtolower(str_replace(' ', '_', $header));
            }, $headers);

            // Batch reference
            $batchRef = pathinfo($filePath, PATHINFO_FILENAME);

            $transactions = [];
            $totalDebit = 0;
            $totalCredit = 0;

            // Read the file row by row
            while ($csvRow = fgetcsv($file_handle, 1000, ',')) {

                // Map the row to an associative array using the normalized header values
                $data = array_combine($headers, $csvRow);

                // Ensure the data is valid
                if (!$data) {
                    continue; // Skip invalid rows
                }

                // Debug: Print the first row of data to check the mapping
                // dd($data['debit_amount']);

                // Determine transaction type (debit or credit)
                $type = null;
                if ((trim($data['debit_amount']) == '' || floatval(trim($data['debit_amount'])) == 0) && floatval(trim($data['credit_amount'])) > 0) {
                    $type = 'credit';
                } elseif ((trim($data['credit_amount']) == '' || floatval(trim($data['credit_amount'])) == 0) && floatval(trim($data['debit_amount'])) > 0) {
                    $type = 'debit';
                } else {
                    throw new Exception("Transaction type unknown in row: " . implode(', ', $csvRow));
                }

                // Ensure amounts are valid
                if (empty($data['debit_amount']) && empty($data['credit_amount'])) {
                    throw new Exception("Amount is empty for transaction row.");
                }

                // Compute totals for validation
                $totalDebit += floatval($data['debit_amount']);
                $totalCredit += floatval($data['credit_amount']);

                // Determine account type (NUBAN or GL)
                $accountType = strlen($data['account_number']) == 10 ? 'A' : 'G';

                // Process account based on type (A = Customer, G = GL Account)
                if ($accountType == 'A') {
                    $savingsAccount = DB::table('savings')->where('account_number', $data['account_number'])->first();

                    if (!$savingsAccount) {
                        throw new Exception("Savings account not found for account_number: {$data['account_number']}");
                    }

                    $assetGL = DB::table('chart_of_accounts')->where('code', '10010001')->first();

                    if (!$assetGL) {
                        throw new Exception("Asset GL not found.");
                    }

                    // Check sufficient balance for debit transactions
                    if (!empty($data['debit_amount']) && $savingsAccount->balance < floatval($data['debit_amount'])) {
                        if (!$savingsAccount->allow_overdraft) {
                            throw new Exception("Insufficient balance for account: {$data['account_number']}");
                        }
                    }
                } else {
                    // Process GL account
                    $glAccount = DB::table('chart_of_accounts')->where('code', $data['account_number'])->first();

                    if (!$glAccount) {
                        throw new Exception("GL account not found for code: {$data['account_number']}");
                    }
                }

                // Format transaction date
                $formattedDate = \Carbon\Carbon::createFromFormat('d/m/Y', $data['trns_date'])->format('Y-m-d');

                // Construct transaction narration
                $narration = "{$data['posting_entry_code']} " . ($data['debit_amount'] ? "Debit" : "Credit") . " K " .
                    substr($data['narration'], 0, 50) . " " . $formattedDate . " " .
                    $data['account_number'] . " " .
                    ($data['debit_amount'] ?: $data['credit_amount']) . " Batch: $batchRef";

                // Prepare transaction for insertion
                $transactions[] = [
                    'company_id' => auth()->user()->company_id ?? null,
                    'branch_id' => auth()->user()->branch_id ?? null,
                    'coa_id' => $glAccount->id ?? null,
                    'description' => '',
                    'type' => $type,
                    'tax_rate' => 0,
                    'status' => 'pending',
                    'account_number' => $data['account_number'],
                    'debit_amount' => floatval($data['debit_amount']),
                    'credit_amount' => floatval($data['credit_amount']),
                    'narration' => $narration,
                    'journal_date' => $formattedDate,
                    'batch_ref' => $batchRef,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            // Debug the transactions array before inserting
            // dd($transactions);

            // Check totals
            if ($totalDebit !== $totalCredit) {
                DB::table('batches')->insert([
                    'batch_ref' => $batchRef,
                    'status' => 'incomplete records',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                throw new Exception("Total debit does not match total credit for batch: $batchRef");
            }

            // Insert transactions into the database
            DB::table('transactions')->insert($transactions);

            // Commit the transaction
            DB::commit();
            echo "Transactions imported successfully.";
        } catch (Exception $e) {
            DB::rollBack();
            echo "Error: " . $e->getMessage();
        }
    }





    function branch_equity()
    {
        $banks = BankAccount::all();
        $records = BranchEquity::latest()->paginate(10);
        $data = [
            'banks' => $banks,
            'records' => $records,
            'filterMode' => false
        ];

        return view('accounting.branch_equity', $data);
    }


    function add_branch_equity()
    {
        $branches = Branch::all();
        $banks = BankAccount::all();

        $data = [
            'branches' => $branches,
            'banks' => $banks
        ];

        return view('accounting.add_branch_equity', $data);
    }

    function view_bank_accounts()
    {
        $banks = BankAccount::all();
        $data = [
            'banks' => $banks
        ];
        return view('accounting.view_bank_account', $data);
    }

    function inter_bank_transfers_csv()
    {
        $banks = BankAccount::all();
        $data = [
            'banks' => $banks
        ];
        return view('accounting.inter_bank_csv_upload', $data);
    }

    function inter_bank_transfers()
    {

        $records = InterBankTransfer::latest()->paginate(10);
        $banks = BankAccount::all();
        $data = [
            'banks' => $banks,
            "filterMode" => false,
            'records' => $records,
        ];
        return view('accounting.view_inter_bank_transfers', $data);
    }

    function inter_bank_transfers_add()
    {
        $branches = Branch::all();
        $banks = BankAccount::all();

        $data = [
            "branches" => $branches,
            "banks" => $banks
        ];

        return view('accounting.add_inter_bank_transfers', $data);
    }

    function inter_bank_transfers_post(Request $request)
    {

        try {
            // dd($request->all());

            $validator = Validator::make(
                $request->all(),
                [
                    'branch_id' => 'required',
                    'from_bank' => 'required',
                    'to_bank' => 'required',
                    'transfer_date' => 'required',
                    'transfer_amount' => 'required',
                ],
                [
                    'branch_id.required' => 'Branch field is required',
                    'from_bank.required' => 'From Bank field is required',
                    'to_bank.required' => 'To Bank field is required',
                    'transfer_date.required' => 'Transfer Date field is required',
                    'transfer_amount.required' => 'Amount field is required',
                ]
            );


            if ($validator->fails()) {
                return redirect()->back()->withErrors($validator)->withInput();
            }

            $data = [
                "branch_id" => $request->branch_id,
                "from_bank_account_id" => $request->from_bank,
                "to_bank_account_id" => $request->to_bank,
                "transfer_date" => $request->transfer_date,
                "transfer_amount" => $request->transfer_amount,
                "description" => $request->description,
            ];

            // Create the Chart of Account entry
            InterBankTransfer::create($data);

            return back()->with("success", "Inter Bank record added successfully");
        } catch (Exception $e) {
            // Log the error for debugging
            \Log::error('Failed to inter bank transfer : ' . $e->getMessage());

            // Return back with an error message
            return back()->with('error', 'An error occurred while adding inter bank record. Please try again later.')->withInput();
        }
        // return view('accounting.add_inter_bank_transfers');
    }


    public function inter_bank_transfers_filter(Request $request)
    {

        // dd($request->all());
        $query = InterBankTransfer::query();


        if ($request->filled('from_bank')) {
            $from_bank = $request->from_bank;
            $query->whereIn('from_bank_account_id', $from_bank);
        }
        if ($request->filled('to_bank')) {
            $to_bank = $request->to_bank;
            $query->whereIn('to_bank_account_id', $to_bank);
        }

        if ($request->filled('from_date')) {
            $from_date = $request->from_date;
            if ($request->filled('to_date')) {
                $to_date = $request->to_date;
                $query->whereBetween('transfer_date', [$from_date, $to_date]);
            } else {
                $query->where('transfer_date', '>=', $from_date);
            }
        }
        if ($request->filled('from_amount')) {
            $from_amount = $request->from_amount;
            if ($request->filled('to_amount')) {
                $to_amount = $request->to_amount;
                $query->whereBetween('transfer_amount', [$from_amount, $to_amount]);
            } else {
                $query->where('transfer_amount', '>=', $from_amount);
            }
        }


        $records = $query->latest()->paginate(10);
        $banks = BankAccount::all();


        $data = [
            'banks' => $banks,
            'records' => $records,
            "filterMode" => true,
        ];

        return view('accounting.view_inter_bank_transfers', $data);
    }

    public function filter_branch_equity(Request $request)
    {
        $query = BranchEquity::query();

        $from_date = $request->from_date;
        $to_date = $request->to_date;
        $from_amount = $request->from_amount;
        $to_amount = $request->to_amount;

        if ($request->filled('from_date')) {
            if ($request->filled('to_date')) {
                $query->whereBetween('transaction_date', [$from_date, $to_date]);
            } else {
                $query->where('transaction_date', '>=', $from_date);
            }
        }

        if ($request->filled('from_amount')) {
            if ($request->filled('to_amount')) {
                $query->whereBetween('equity_amount', [$from_amount, $to_amount]);
            } else {
                $query->where('equity_amount', '>=', $from_amount);
            }
        }


        $records = $query->latest()->paginate(10);

        $data = [
            'from_date' => $from_date,
            'to_date' => $to_date,
            'from_amount' => $from_amount,
            'to_amount' => $to_amount,
            'records' => $records,
            "filterMode" => true,
        ];

        return view('accounting.branch_equity', $data);
    }

    function view_cash_flow_branch()
    {

        return view('accounting.view_cash_flow_branch');
    }



    function add_chart_of_account()
    {
        $groups = AccountTypeMain::with(['account_types'])->get();
        $cash_flow_types = CashFlowType::get();
        // dd($groups);
        $branches = Branch::get();

        $data = [
            'groups' => $groups,
            'cash_flow_types' => $cash_flow_types,
            'branches' => $branches,

        ];
        return view('accounting.add_chart_of_account', $data);
    }

    function add_bank_acount($id = null)
    {
        $groups = AccountTypeMain::with(['account_types'])->get();
        $cash_flow_types = CashFlowType::get();
        $branches = Branch::get();

        $data = [
            'groups' => $groups,
            'cash_flow_types' => $cash_flow_types,
            'branches' => $branches,
        ];

        if ($id) {
            $bank = BankAccount::find($id);
            $data['bank'] = $bank;
            return view('accounting.edit_bank_account', $data);
        }
        return view('accounting.add_bank_account', $data);
    }



    function add_tax()
    {
        $groups = AccountTypeMain::with(['account_types'])->get();
        $cash_flow_types = CashFlowType::get();
        $branches = Branch::get();

        $data = [
            'groups' => $groups,
            'cash_flow_types' => $cash_flow_types,
            'branches' => $branches,

        ];
        return view('accounting.add_tax', $data);
    }


    function insertAccountTypes()
    {
        // Define the data for account_type_mains and account_types
        $data = [
            'Assets' => [
                'Account Receivable',
                'Cash and Bank',
                'Current Asset',
                'Lender Investment',
                'Loan',
                'Non-Current Asset',
                'Receivable',
                'Taxes Paid on Purchase',
                'Cash Balances',
                'Investments(Long & Short Term)',
                'Due From',
                'Loans and Advances',
                'Fixed Assets',
                'Other Assets'
            ],
            'Liabilities' => [
                'Accounts Payable',
                'Accumulated Depreciation',
                'Accumulated Loan Impairment',
                'Borrower Saving Deposit',
                'Investor Deposit',
                'Liability',
                'Merchant Borrowing',
                'Payable',
                'Taxes Received on Sale',
                'Deposit & Other Accounts',
                'Other Liabilities',
                'Loan Loss Provision',
            ],
            'Equity' => [
                'Equity',
                'Retained Earning',
                'Capital & Reserves',
            ],

            'Revenue' => [
                'Non-operating Revenue',
                'Revenue from Deposit',
                'Revenue from Lender Investment',
                'Revenue from Loan',
                'Subsidy',
                'Interest Income',
                'Commission On Turnover Income',
                'Fees Income',
                'Investment Income',
                'Other Income'
            ],

            'Expenses' => [
                'Asset Disposal',
                'Default Loan',
                'Depreciation',
                'Exchange Rate Loss',
                'Expenses on Borrowing',
                'Expenses on Deposit',
                'Miscellaneous Expense',
                'Non-operating Expense',
                'Provision for Loan Impairment',
                'Restructured Loan',
                'Tax',
                'Interest Expense',
                'Staff Costs',
                'Directors Expense',
                'Operating Expense & Overhead',
                'Other Expenses',
            ],

        ];



        DB::beginTransaction();

        try {

            // Truncate the account_type_mains and account_types tables

            foreach ($data as $mainGroup => $types) {
                // Insert into account_type_mains table
                $mainId = DB::table('account_type_mains')->insertGetId([
                    'name' => $mainGroup,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                // Insert the related account types
                foreach ($types as $typeName) {
                    DB::table('account_types')->insert([
                        'name' => $typeName,
                        'parent_id' => $mainId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            DB::commit();

            return "Account types and main groups inserted successfully!";
        } catch (\Exception $e) {
            DB::rollBack();

            return "Error: " . $e->getMessage();
        }
    }

    //function upload_opening_balances
    public function upload_opening_balances(Request $request)
    {
        if ($request->isMethod('post')) {
            $request->validate([
                'opening_balances_file' => 'required|file|mimes:csv,txt|max:20480',
            ]);

            $file = $request->file('opening_balances_file');
            $filePath = app(\App\Services\FileUploadService::class)->tempStore($file, 'uploads/opening_balances');

            // Re-open file for validation
            if (($handle = fopen(storage_path("app/{$filePath}"), 'r')) === false) {
                return back()->with('error', 'Could not read uploaded file.');
            }

            // Grab headers
            $headers = fgetcsv($handle, 1000, ',');
            $headers = array_map('trim', $headers);

            $required = ['Code', 'GL', 'Debit', 'Credit'];
            $missingHeaders = array_diff($required, $headers);

            if (!empty($missingHeaders)) {
                fclose($handle);
                return view('partials.validation_result', [
                    'title' => 'Opening Balances File Validation Result',
                    'missingRecords' => [],
                    'otherIssues' => ["Missing required columns: " . implode(', ', $missingHeaders)],
                ]);
            }

            // Map header positions
            $headerMap = [];
            foreach ($headers as $i => $h) {
                $headerMap[$h] = $i;
            }

            $glCodesInFile = [];
            $missingRecords = [];
            $rowNum = 1;
            $totalDebit = 0;
            $totalCredit = 0;

            while (($data = fgetcsv($handle, 1000, ',')) !== false) {
                $rowNum++;

                // Trim all values
                $data = array_map('trim', $data);

                // --- Skip empty or subtitle rows ---
                $isEmptyRow = empty(array_filter($data));
                $isTotalRow = (empty($data[$headerMap['Code']]) && empty($data[$headerMap['GL']]));
                $isSubtitleRow = (
                    empty($data[$headerMap['Code']]) && !empty($data[$headerMap['GL']])
                );

                if ($isEmptyRow || $isSubtitleRow ||  $isTotalRow) {
                    continue; // skip blank/subtitle lines
                }

                // Collect GL Code
                $codeIdx = $headerMap['Code'];
                $glCode = trim($data[$codeIdx] ?? '');
                if ($glCode) {
                    $glCodesInFile[] = $glCode;
                }

                // Validate numeric debit/credit
                $debitIdx = $headerMap['Debit'];
                $creditIdx = $headerMap['Credit'];
                $debit = isset($data[$debitIdx]) ? floatval(str_replace(',', '', $data[$debitIdx])) : 0;
                $credit = isset($data[$creditIdx]) ? floatval(str_replace(',', '', $data[$creditIdx])) : 0;

                $totalDebit += $debit;
                $totalCredit += $credit;

                // Check missing required fields
                $missing = [];
                foreach ($required as $field) {
                    $idx = $headerMap[$field] ?? null;
                    if ($idx === null || !isset($data[$idx]) || $data[$idx] === '') {
                        $missing[] = $field;
                    }
                }
                if (!empty($missing)) {
                    $missingRecords[] = [
                        'row' => $rowNum,
                        'missing_fields' => $missing
                    ];
                }
            }
            fclose($handle);

            //  Check GL codes all exist
            $existingGLs = \App\Models\ChartOfAccount::pluck('code')->toArray();
            $invalidGLs = array_diff($glCodesInFile, $existingGLs);

            $otherIssues = [];
            if (!empty($invalidGLs)) {
                $otherIssues[] = "Invalid GL codes in file: " . implode(', ', $invalidGLs);
            }

            $tolerance = 0.15; // 5 kobo margin

            if (abs(round($totalDebit, 2) - round($totalCredit, 2)) > $tolerance) {
                $otherIssues[] = "Total debit (" . number_format($totalDebit, 2) .
                    ") does not match total credit (" . number_format($totalCredit, 2) . ")";
            }

            //  If any issues, stop here and show validation result
            if (!empty($missingRecords) || !empty($otherIssues)) {
                return view('partials.validation_result', [
                    'title' => 'Opening Balances File Validation Result',
                    'missingRecords' => $missingRecords,
                    'otherIssues' => $otherIssues,
                ]);
            }

            //  If all good, dispatch job
            ProcessOpeningBalances::dispatch($filePath, $request->user());

            return back()->with('success', 'Opening balances upload started. You will be notified when it is complete.');
        }

        return view('admin.opening_balances');
    }


    public function bulk_add_chart_of_account(Request $request)
    {
        if ($request->isMethod('post')) {

            $request->validate([
                'csv_file' => 'required|file|mimes:csv,txt',
            ]);

            $file = $request->file('csv_file');
            $data = array_map('str_getcsv', file($file->getRealPath()));
            $header = array_map('trim', $data[0]);
            unset($data[0]);

            $accounts = [];
            foreach ($data as $row) {
                $row = array_combine($header, $row);
                $requiredHeaders = ['Code', 'Name', 'Type', 'Group', 'CashFlowType', 'Action', 'BringForward'];
                $missing = array_diff($requiredHeaders, array_keys($row));
                if (!empty($missing)) {
                    return back()->with('error', 'Missing required columns: ' . implode(', ', $missing));
                }

                if (empty(trim($row['Code'])) || empty(trim($row['Name']))) {
                    continue;
                }

                // === Get related IDs ===
                $groupId = AccountTypeMain::where('name', trim($row['Group']))->value('id');
                if (!$groupId) {
                    $map = [
                        'asset' => 'Asset',
                        'assets' => 'Asset',
                        'liability' => 'Liability',
                        'liabilities' => 'Liability',
                        'equity' => 'Capital',
                        'capital' => 'Capital',
                        'income' => 'Income',
                        'revenue' => 'Income',
                        'expense' => 'Expense',
                        'expenses' => 'Expense'
                    ];
                    $groupId = isset($map[strtolower(trim($row['Group']))])
                        ? AccountTypeMain::where('name', $map[strtolower(trim($row['Group']))])->value('id')
                        : null;
                }

                if (!$groupId) {
                    if ($row['Group'] == '') continue;
                    return back()->with('error', 'Account Group not found: "' . $row['Group'] . '". Please create it first.');
                }

                $cashFlowTypeId = CashFlowType::where('name', trim($row['CashFlowType']))->value('id')
                    ?? CashFlowType::where('name', 'like', '%' . trim($row['CashFlowType']) . '%')->value('id');
                if (!$cashFlowTypeId) {
                    return back()->with('error', 'Cash Flow Type not found: "' . $row['CashFlowType'] . '".');
                }

                $typeId = AccountType::where('name', trim($row['Type']))->value('id')
                    ?? AccountType::where('name', 'like', '%' . trim($row['Type']) . '%')->value('id');
                if (!$typeId) {
                    $account_type = new AccountType;
                    $account_type->name = $row['Type'];
                    $account_type->parent_id = $groupId;
                    $account_type->save();
                    $typeId  = $account_type->id;
                }

                $status = strtolower(trim($row['Action'])) === 'locked' ? 'locked' : 'editable';

                $accounts[] = [
                    'company_id'     => auth()->user()->company_id ?? null,
                    'branch_id'      => auth()->user()->branch_id ?? null,
                    'code'           => trim($row['Code']),
                    'name'           => trim($row['Name']),
                    'type'           => $typeId,
                    'group'          => $groupId,
                    'cash_flow_type' => $cashFlowTypeId ?? 6,
                    'branch_ids'     => auth()->user()->branch_id,
                    'status'         => $status,
                    'bring_forward'  => strtolower(trim($row['BringForward'])) ?? 'no',
                    'updated_at'     => now(),
                    'created_at'     => now(),
                ];
            }

            try {
                DB::beginTransaction();

                foreach ($accounts as $account) {
                    ChartOfAccount::updateOrCreate(
                        ['code' => $account['code']],
                        [
                            'name'           => $account['name'],
                            'type'           => $account['type'],
                            'group'          => $account['group'],
                            'cash_flow_type' => $account['cash_flow_type'],
                            'status'         => $account['status'],
                            'bring_forward'  => $account['bring_forward'],
                            'branch_ids'     => $account['branch_ids'],
                            'branch_id'      => $account['branch_id'],
                            'company_id'     => $account['company_id'],
                        ]
                    );
                }

                DB::commit();
                return redirect('/accounting/dea/chart_of_account/view_chart_of_accounts')
                    ->with('success', count($accounts) . ' account(s) processed successfully (created/updated).');
            } catch (\Exception $e) {
                DB::rollBack();
                return back()->with('error', 'Error: ' . $e->getMessage());
            }
        } else {
            return view('accounting.bulk_add_chart_of_account');
        }
    }



    public function add_chart_of_account_post(Request $request)
    {
        try {
            // dd($request->all());

            // Validate the request data

            $validator = Validator::make(
                $request->all(),
                [
                    'coa_code' => 'required',
                    'coa_name' => 'required',
                    'coa_account_type_id' => 'required',
                    'coa_cash_flow_type_id' => 'required',
                    'access_branches' => 'required',
                ],
                [
                    'coa_code.required' => 'Code field is required',
                    'coa_name.required' => 'Name field is required',
                    'coa_account_type_id.required' => 'Type field is required',
                    'coa_cash_flow_type_id.required' => 'Cash Flow Type field is required',
                    'access_branches.required' => 'Kindly select at least 1 branch',
                ]
            );

            // Check if validation fails
            if ($validator->fails()) {
                return redirect()->back()->withErrors($validator)->withInput();
            }

            // Prepare data for insertion
            $account_type = AccountType::find($request->coa_account_type_id);
            $data = [
                "code" => $request->coa_code,
                "name" => $request->coa_name,
                "type" => $request->coa_account_type_id,
                "group" => $account_type->parent_id,
                "cash_flow_type" => $request->coa_cash_flow_type_id,
                "branch_ids" => implode(',', $request->access_branches),
                "bring_forward" => $request->bring_forward,
                "status" => "editable", // Assuming you will set status later or have a default value
                "branch_id" => auth()->user()->branch_id,
                "company_id" => auth()->user()->company_id,
            ];

            // Create the Chart of Account entry
            ChartOfAccount::create($data);

            return back()->with("success", "COA added successfully");
        } catch (Exception $e) {
            // Log the error for debugging
            \Log::error('Failed to add chart of account: ' . $e->getMessage());

            // Return back with an error message
            return back()->with('error', 'An error occurred while adding the chart of account. Please try again later.')->withInput();
        }
    }

    public function add_bank_acount_post(Request $request)
    {
        // try {
        // dd($request->all());

        $validator = Validator::make(
            $request->all(),
            [
                'code' => 'required',
                'bank_account_name' => 'required',
                'access_branches' => 'required',
            ],
            [
                'code.required' => 'Code field is required',
                'bank_account_name.required' => 'Bank Name field is required',
                'access_branches.required' => 'Kindly select at least 1 branch',
            ]
        );

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        // dd($request->coa_default_categories);
        $data = [
            "code" => $request->code,
            "bank_account_name" => $request->bank_account_name,
            "currency" => "NGN",
            "set_defaults" => $request->coa_default_categories ? implode(',', $request->coa_default_categories) : 1,
            "branches_id" => implode(',', $request->access_branches),
            "status" => "Active", // Assuming you will set status later or have a default value
            'company_id' => auth()->user()->company_id ?? null,
            'branch_id' => auth()->user()->branch_id ?? null,
        ];

        if (isset($request->isUpdate)) {
            BankAccount::find($request->bank_id)->update($data);
        } else {


            // Create the Chart of Account entry
            $group = AccountTypeMain::where('name', 'Assets')->value('id');
            $account_type = AccountType::where('name', 'Cash and Bank')->value('id');
            $cash_flow_type = CashFlowType::where('name', 'Investing activities')->value('id');


            $datad = [
                "code" => $request->code,
                "name" => $request->bank_account_name,
                "type" => $account_type,
                "group" => $group ?? 1,
                "cash_flow_type" => $cash_flow_type ?? 6,
                "branch_ids" => implode(',', $request->access_branches),
                "bring_forward" => 'yes',
                "status" => "bank", // Assuming you will set status later or have a default value
                "branch_id" => auth()->user()->branch_id,
                "company_id" => auth()->user()->company_id,
            ];
            // dd($data, $datad);

            // Create the Chart of Account entry
            BankAccount::create($data);
            ChartOfAccount::create($datad);
        }

        return back()->with("success", "Bank Account added successfully");
        // } catch (Exception $e) {

        //     // Return back with an error message
        //     return back()->with('error', 'An error occurred while adding the bank account. Please try again later.')->withInput();
        // }
    }
    public function add_branch_equity_post(Request $request)
    {
        try {
            // dd($request->all());

            $validator = Validator::make(
                $request->all(),
                [
                    'transaction_date' => 'required',
                    'equity_amount' => 'required',
                ],
                [
                    'transaction_date.required' => 'Transaction Date field is required',
                    'equity_amount.required' => 'Equity Amount field is required',
                ]
            );

            if ($validator->fails()) {
                return redirect()->back()->withErrors($validator)->withInput();
            }

            $data = [
                "branch_id" => $request->branch_id,
                "transaction_date" => $request->transaction_date,
                "equity_amount" => $request->equity_amount,
                "description" => $request->description,
                "bank_account_id" => $request->bank_account_id,
            ];

            if (isset($request->isUpdate)) {
                BranchEquity::find($request->bank_id)->update($data);
            } else {
                // Create the Chart of Account entry
                BranchEquity::create($data);
            }

            return back()->with("success", "Bank Account added successfully");
        } catch (Exception $e) {
            // Log the error for debugging
            \Log::error('Failed to add chart of account: ' . $e->getMessage());

            // Return back with an error message
            return back()->with('error', 'An error occurred while adding the branch equity. Please try again later.')->withInput();
        }
    }
    public function add_tax_post(Request $request)
    {
        try {
            // dd($request->all());

            // Validate the request data

            $validator = Validator::make(
                $request->all(),
                [
                    'tax_name' => 'required',
                    'tax_type' => 'required',
                    'tax_amount_type' => 'required',
                    'tax_amount' => 'required',
                ],
                [
                    'tax_name.required' => 'Tax name field is required',
                    'tax_type.required' => 'Tax type field is required',
                    'tax_amount_type.required' => 'Tax amount type is required',
                    'tax_amount.required' => 'Tax amount is required',
                ]
            );

            if ($validator->fails()) {
                return redirect()->back()->withErrors($validator)->withInput();
            }

            $data = [
                "tax_name" => $request->tax_name,
                "tax_type" => $request->tax_type,
                "tax_amount_type" => $request->tax_amount_type,
                "tax_amount" => $request->tax_amount,
                "calculation_of_tax" => $request->tax_decimal_places,
                "branch_ids" => implode(',', $request->access_branches),
            ];

            // Create the Chart of Account entry
            Tax::create($data);

            return back()->with("success", "Tax added successfully");
        } catch (Exception $e) {
            // Log the error for debugging
            \Log::error('Failed to add chart of account: ' . $e->getMessage());

            // Return back with an error message
            return back()->with('error', 'An error occurred while adding the bank account. Please try again later.')->withInput();
        }
    }

    function view_profit_loss_branch(Request $request)
    {

        $companyId = auth()->user()->company_id;

        $fromDate = $request->input('start_date')
            ? Carbon::createFromFormat('d/m/Y', $request->input('start_date'))->format('Y-m-d')
            : Carbon::now()->startOfYear()->format('Y-m-d'); // Default to start of the year

        $toDate = $request->input('end_date')
            ? Carbon::createFromFormat('d/m/Y', $request->input('end_date'))->format('Y-m-d')
            : Carbon::now()->format('Y-m-d');
        $toDate = '2026-02-20';
        // $plData = DB::table('journals as j')
        //     ->join('chart_of_accounts as coa', 'coa.id', '=', 'j.coa_id')
        //     ->join('account_types as at', 'at.id', '=', 'coa.type') //  FIXED HERE
        //     ->join('account_type_mains as atm', 'atm.id', '=', 'at.parent_id')
        //     ->select(
        //         'atm.name as main_type',      // Income or Expense
        //         'at.name as category',        // e.g. Interest Income
        //         'coa.name as ledger',         // e.g. Interest on Loan
        //         'coa.id as coa_id',
        //         DB::raw("SUM(CASE WHEN j.type = 'credit' THEN j.credit_amount ELSE 0 END) as total_credit"),
        //         DB::raw("SUM(CASE WHEN j.type = 'debit' THEN j.debit_amount ELSE 0 END) as total_debit"),
        //         DB::raw("
        //             SUM(
        //                 CASE
        //                     WHEN j.type = 'credit' THEN j.credit_amount
        //                     ELSE -j.debit_amount
        //                 END
        //             ) as net_amount
        //         ")
        //     )
        //     ->whereIn('atm.name', ['Income', 'Expense'])
        //     ->where('j.company_id', $companyId)
        //     ->whereBetween('j.journal_date', [$fromDate, $toDate])
        //     ->groupBy('atm.name', 'at.name', 'coa.name', 'coa.id')
        //     ->orderBy('atm.name')
        //     ->orderBy('at.name')
        //     ->get();
        // //also bring in the opening balances of the income and expense accounts from chart_of_accounts table
        // $openingBalances = DB::table('chart_of_accounts as coa')
        //     ->join('account_types as at', 'at.id', '=', 'coa.type')
        //     ->join('account_type_mains as atm', 'atm.id', '=', 'at.parent_id')
        //     ->whereIn('atm.name', ['Income', 'Expense'])
        //     ->where('coa.company_id', $companyId)
        //     ->select(
        //         'coa.id',
        //         'coa.code',
        //         'coa.name',
        //         'coa.debit_balance',
        //         'coa.credit_balance'
        //     )
        //     ->get();


        // $plData = DB::table('chart_of_accounts as coa')
        //     ->leftJoin('journals as j', function ($join) use ($companyId, $fromDate, $toDate) {
        //         $join->on('coa.id', '=', 'j.coa_id')
        //             ->where('j.company_id', $companyId)
        //             ->whereBetween('j.journal_date', [$fromDate, $toDate]);
        //     })
        //     ->join('account_types as at', 'at.id', '=', 'coa.type')
        //     ->join('account_type_mains as atm', 'atm.id', '=', 'at.parent_id')
        //     ->select(
        //         'atm.name as main_type',
        //         'at.name as category',
        //         'coa.name as ledger',
        //         'coa.id as coa_id',
        //         'coa.code as gl_code',
        //         'coa.debit_balance',
        //         'coa.credit_balance',
        //         DB::raw("COALESCE(SUM(j.debit_amount), 0) as journal_debit_total"),
        //         DB::raw("COALESCE(SUM(j.credit_amount), 0) as journal_credit_total"),
        //         DB::raw("
        //     CASE
        //         WHEN LEFT(coa.code, 1) IN ('4') THEN
        //             (COALESCE(SUM(j.credit_amount), 0) - COALESCE(SUM(j.debit_amount), 0))
        //             + (coa.credit_balance - coa.debit_balance)
        //         WHEN LEFT(coa.code, 1) IN ('5') THEN
        //             (COALESCE(SUM(j.debit_amount), 0) - COALESCE(SUM(j.credit_amount), 0))
        //             + (coa.debit_balance - coa.credit_balance)
        //         ELSE 0
        //     END as net_amount
        // ")
        //     )
        //     ->whereIn('atm.name', ['Income', 'Expense'])
        //     ->where('coa.company_id', $companyId)
        //     ->groupBy(
        //         'atm.name',
        //         'at.name',
        //         'coa.name',
        //         'coa.id',
        //         'coa.code',
        //         'coa.debit_balance',
        //         'coa.credit_balance'
        //     )
        //     ->havingRaw('ABS(net_amount) > 0.01') // Only show accounts with activity
        //     ->orderBy('atm.name')
        //     ->orderBy('at.name')
        //     ->orderBy('coa.code')
        //     ->get();

        $rawAccounts = DB::table('chart_of_accounts as coa')
            ->leftJoin('journals as j', function ($join) use ($companyId, $fromDate, $toDate) {
                $join->on('coa.id', '=', 'j.coa_id')
                    ->where('j.company_id', $companyId)
                    ->whereBetween('j.journal_date', [$fromDate, $toDate]);
            })
            // ->leftJoin('account_types as at', 'at.id', '=', 'coa.type')
            // ->leftJoin('account_type_mains as atm', 'atm.id', '=', 'at.parent_id')
            ->select(
                // 'atm.name as main_type',
                // 'at.name as category',
                'coa.name as ledger',
                'coa.id as coa_id',
                'coa.code as gl_code',
                'coa.debit_balance',
                'coa.credit_balance',
                DB::raw("COALESCE(SUM(j.debit_amount), 0) as journal_debit_total"),
                DB::raw("COALESCE(SUM(j.credit_amount), 0) as journal_credit_total")
            )
            // ->whereIn('atm.name', ['Income', 'Expense']) // Only Income and Expense accounts
            ->where('coa.company_id', $companyId)
            ->groupBy(
                // 'atm.name',
                // 'at.name',
                'coa.name',
                'coa.id',
                'coa.code',
                'coa.debit_balance',
                'coa.credit_balance'
            )
            ->get();
        // dd($rawAccounts);

        // Calculate net_amount and filter out zero balances
        $plData = $rawAccounts->map(function ($acc) {
            $firstDigit = substr($acc->gl_code, 0, 1);

            // Income accounts (4xxx) - Credit normal
            if ($firstDigit == '4') {
                $opening = ($acc->credit_balance ?? 0) - ($acc->debit_balance ?? 0);
                $netAmount = $opening + $acc->journal_credit_total - $acc->journal_debit_total;
            }
            // Expense accounts (5xxx) - Debit normal
            elseif ($firstDigit == '5') {
                $opening = ($acc->debit_balance ?? 0) - ($acc->credit_balance ?? 0);
                $netAmount = $opening + $acc->journal_debit_total - $acc->journal_credit_total;
            } else {
                $netAmount = 0;
            }

            // Add calculated net_amount to the object
            $acc->net_amount = $netAmount;
            return $acc;
        })->filter(function ($acc) {
            // Filter out accounts with zero net amount
            return abs(round($acc->net_amount, 2)) > 0.01;
        });


        // dd($plData, $fromDate, $toDate);

        //send to view
        return view('accounting.view_profit_loss_branch', [
            'plData' => $plData,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
        ]);
    }


    function balance_sheet()
    {
        $companyId = auth()->user()->company_id;

        $expectedGroups = ['Asset', 'Liability', 'Capital'];

        // Fetch main balance sheet accounts
        $rawAccounts = DB::table('chart_of_accounts as coa')
            ->leftJoin('journals as j', function ($join) use ($companyId) {
                $join->on('coa.id', '=', 'j.coa_id')
                    ->where('j.company_id', $companyId);
            })
            ->join('account_type_mains as atm', 'atm.id', '=', 'coa.group')
            ->select(
                'atm.name as account_group',
                'coa.code as gl_code',
                'coa.name as gl_name',
                'coa.id as gl_id',
                'coa.debit_balance',
                'coa.credit_balance',
                DB::raw("COALESCE(SUM(j.debit_amount), 0) as journal_debit_total"),
                DB::raw("COALESCE(SUM(j.credit_amount), 0) as journal_credit_total")
            )
            ->whereIn('coa.group', [8, 9, 10]) // Asset, Liability, Capital
            ->where('coa.company_id', $companyId)
            ->groupBy(
                'atm.name',
                'coa.code',
                'coa.name',
                'coa.id',
                'coa.debit_balance',
                'coa.credit_balance'
            )
            ->get();

        // dd($rawAccounts);

        // // Filter accounts with zero net activity
        $filteredAccounts = $rawAccounts->filter(function ($acc, $count) {
            if ($acc->gl_id == 3466) $count++;
            $firstDigit = substr($acc->gl_code, 0, 1);

            // Opening balance based on debit/credit normal
            if (in_array($firstDigit, ['1', '5'])) {
                $opening = ($acc->debit_balance ?? 0) - ($acc->credit_balance ?? 0);
                $combinedBalance = $opening + $acc->journal_debit_total - $acc->journal_credit_total;
            } else {

                // if($acc->gl_id==3466) dd($acc);
                $opening = ($acc->credit_balance ?? 0) - ($acc->debit_balance ?? 0);
                $combinedBalance = $opening - $acc->journal_debit_total + $acc->journal_credit_total;
            }

            return round($combinedBalance, 2) != 0.00;
        });
        // dd($filteredAccounts);

        // Calculate current balance per account and group
        $grouped = $filteredAccounts->map(function ($acc) {
            $firstDigit = substr($acc->gl_code, 0, 1);

            if (in_array($firstDigit, ['1', '5'])) {
                // Debit-normal accounts (Assets & Expenses)
                $opening = ($acc->debit_balance ?? 0) - ($acc->credit_balance ?? 0);
                $acc->balance = round($opening + $acc->journal_debit_total - $acc->journal_credit_total, 2);
            } else {
                // Credit-normal accounts (Liabilities, Equity, Income)
                $opening = ($acc->credit_balance ?? 0) - ($acc->debit_balance ?? 0);
                $acc->balance = round($opening - $acc->journal_debit_total + $acc->journal_credit_total, 2);
            }

            return $acc;
        })->groupBy('account_group');
        // dd($grouped);

        // // // Filter accounts with zero net activity
        // $filteredAccounts = $rawAccounts->filter(function ($acc) {
        //     $opening = ($acc->debit_balance ?? 0) - ($acc->credit_balance ?? 0);
        //     $combinedBalance = $opening - $acc->journal_debit_total + $acc->journal_credit_total;
        //     return round($combinedBalance, 2) != 0.00;
        // });

        // // // Calculate current balance
        // $grouped = $filteredAccounts->map(function ($acc) {
        //     $opening = ($acc->debit_balance ?? 0) + ($acc->credit_balance ?? 0);
        //     $acc->balance = (round($opening + $acc->journal_debit_total + $acc->journal_credit_total, 2));
        //     return $acc;
        // })->groupBy('account_group');

        // Initialize group totals
        $groupTotals = collect($expectedGroups)->mapWithKeys(function ($group) use ($grouped) {
            $accounts = $grouped->get($group, collect());
            // dd($group, $grouped, $accounts);
            return [
                $group => [
                    'accounts' => $accounts,
                    'total' => $accounts->sum('balance'),
                ],
            ];
        });

        // dd($groupTotals, $grouped);

        // 🔽 Fetch Net Income from Income GLs (credit - debit)
        $netIncome = DB::table('chart_of_accounts as coa')
            ->leftJoin('journals as j', function ($join) use ($companyId) {
                $join->on('coa.id', '=', 'j.coa_id')
                    ->where('j.company_id', $companyId);
            })
            ->join('account_type_mains as atm', 'atm.id', '=', 'coa.group')
            ->where('atm.name', 'Income')
            ->where('coa.company_id', $companyId)
            ->selectRaw("
            COALESCE(SUM(CASE WHEN j.type = 'credit' THEN j.credit_amount ELSE 0 END), 0) -
            COALESCE(SUM(CASE WHEN j.type = 'debit' THEN j.debit_amount ELSE 0 END), 0) as net_income
        ")
            ->value('net_income');

        $netIncome = round($netIncome ?? 0, 2);

        // Safely update Capital group with retained earnings
        $capitalGroup = $groupTotals->get('Capital');
        $capitalGroup['total'] += $netIncome;
        $capitalGroup['accounts'] = collect($capitalGroup['accounts'])->push((object)[
            'account_group' => 'Capital',
            'gl_code' => '',
            'gl_name' => 'Retained Earnings (All Income)',
            'gl_id' => null,
            'debit_balance' => 0,
            'credit_balance' => 0,
            'journal_debit_total' => 0,
            'journal_credit_total' => 0,
            'balance' => $netIncome,
        ]);
        $groupTotals->put('Capital', $capitalGroup);

        // Final balances
        $asset = $groupTotals->get('Asset')['total'] ?? 0;
        $liability = $groupTotals->get('Liability')['total'] ?? 0;
        $capital = $groupTotals->get('Capital')['total'] ?? 0;

        $isBalanced = round($asset, 2) === round($liability + $capital, 2);

        return view('accounting.balance_sheet', [
            'groupTotals' => $groupTotals,
            'isBalanced' => $isBalanced,
            'assetTotal' => $asset,
            'liabilityTotal' => $liability,
            'capitalTotal' => $capital,
        ]);
    }



    public static function recomputeBalance(array $journals = []): void
    {
        \Log::info('Recalculating journal balances (computed rows only)...');

        // Only process pre-migration rows (balance_mode = 'computed') where balance_after
        // is null — i.e. rows that are genuinely broken, not append-only rows which
        // have null balance_after by design (Bug 7 fix).
        $coaIds = Journal::where('balance_mode', 'computed')
            ->whereNull('balance_after')
            ->distinct()
            ->pluck('coa_id');

        if ($coaIds->isEmpty()) {
            \Log::info('Recalculation: no broken computed rows found.');
            return;
        }

        foreach ($coaIds as $coaId) {
            $coa = DB::table('chart_of_accounts')
                ->where('id', $coaId)
                ->select('debit_balance', 'credit_balance', 'code')
                ->first();

            $code          = $coa->code ?? '';
            $firstDigit    = $code ? substr($code, 0, 1) : '';
            $isDebitNormal = in_array($firstDigit, ['1', '5'], true);
            $runningBalance = $isDebitNormal
                ? floatval($coa->debit_balance ?? 0) - floatval($coa->credit_balance ?? 0)
                : floatval($coa->credit_balance ?? 0) - floatval($coa->debit_balance ?? 0);

            // Walk only computed rows in date/id order
            Journal::with('coa')
                ->where('coa_id', $coaId)
                ->where('balance_mode', 'computed')
                ->where(function ($q) {
                    $q->where('debit_amount', '!=', 0)
                        ->orWhere('credit_amount', '!=', 0);
                })
                ->orderBy('journal_date')
                ->orderBy('id')
                ->chunkById(1000, function ($chunk) use (&$runningBalance, $isDebitNormal) {
                    foreach ($chunk as $journal) {
                        if (!is_null($journal->balance_after)) {
                            $runningBalance = (float) $journal->balance_after;
                            continue;
                        }

                        $debit  = (float) ($journal->debit_amount  ?? 0);
                        $credit = (float) ($journal->credit_amount ?? 0);

                        $closingBalance = $isDebitNormal
                            ? $runningBalance + $debit - $credit
                            : $runningBalance - $debit + $credit;

                        $journal->balance_after = $closingBalance;
                        $journal->save();

                        $runningBalance = $closingBalance;
                    }
                });

            \Log::info("Recomputed balance_after for COA {$coaId}");
        }

        // After fixing balance_after on computed rows, rebuild gl_balances for the
        // affected COAs so the live balance store is consistent (Bug 6 fix).
        foreach ($coaIds as $coaId) {
            \App\Http\Helpers\JournalHelper::recalculateBalances($coaId);
        }

        \Log::info('Balance recalculation completed successfully.');
    }


    // public function trial_balance_use_balance(Request $request)
    // {
    //     $companyId = auth()->user()->company_id;

    //     $endDate = $request->input('end_date')
    //         ? Carbon::createFromFormat('d/m/Y', $request->end_date)->format('Y-m-d')
    //         : now()->toDateString();

    //     // Step 1: Get latest journal ID per COA before or on endDate
    //     $latestJournalIds = DB::table('journals')
    //         ->select('coa_id', DB::raw('MAX(id) as max_id'))
    //         ->where('company_id', $companyId)
    //         ->whereDate('journal_date', '<=', $endDate)
    //         ->groupBy('coa_id');

    //     // Step 2: Get the actual journal rows
    //     $latestJournals = DB::table('journals')
    //         ->whereIn('id', $latestJournalIds->pluck('max_id'))
    //         ->get()
    //         ->keyBy('coa_id'); // So we can easily lookup by coa_id

    //         // dd($latestJournals);
    //     // Step 3: Get all COAs
    //     $chartOfAccounts = ChartOfAccount::where('company_id', $companyId)
    //         ->whereNull('deleted_at')
    //         ->get();

    //     // Step 4: Build final "records" array with fallback logic
    //     $records = $chartOfAccounts->map(function ($coa) use ($latestJournals) {
    //         $journal = $latestJournals->get($coa->id);

    //         if ($journal && $journal->balance_after !== null) {
    //             $balance = floatval($journal->balance_after);
    //         } else {
    //             // Fallback to opening balances
    //             $debit = floatval($coa->debit_balance ?? 0);
    //             $credit = floatval($coa->credit_balance ?? 0);
    //             $balance = $debit - $credit;
    //         }

    //         return (object)[
    //             'coa_id' => $coa->id,
    //             'code' => $coa->code,
    //             'name' => $coa->name,
    //             'balance' => $balance,
    //         ];
    //     });

    //     // dd($records);
    //     return view('accounting.trial_balance', [
    //         'records' => $records,
    //         'endDate' => $endDate,
    //     ]);
    // }


    // public function trial___balance_(Request $request)
    // {
    //     $companyId = auth()->user()->company_id;

    //     $endDate = $request->input('end_date')
    //         ? Carbon::createFromFormat('d/m/Y', $request->end_date)->format('Y-m-d')
    //         : now()->toDateString();

    //     // Define start date of the financial period (adjust as needed)
    //     $startDate = '2024-01-01'; // or dynamically set

    //     // Get all accounts for the company (not deleted)
    //     $accounts = DB::table('chart_of_accounts')
    //         ->where('company_id', $companyId)
    //         ->whereNull('deleted_at')
    //         ->get();

    //     $records = collect();

    //     foreach ($accounts as $account) {

    //         // Opening balances before the period start date
    //         $opening = DB::table('journals')
    //             ->where('company_id', $companyId)
    //             ->where('coa_id', $account->id)
    //             ->whereDate('journal_date', '<', $startDate)
    //             ->select(
    //                 DB::raw('COALESCE(SUM(debit_amount),0) as opening_debit'),
    //                 DB::raw('COALESCE(SUM(credit_amount),0) as opening_credit')
    //             )
    //             ->first();

    //         // Period totals between startDate and endDate inclusive
    //         $periodTotals = DB::table('journals')
    //             ->where('company_id', $companyId)
    //             ->where('coa_id', $account->id)
    //             ->whereDate('journal_date', '>=', $startDate)
    //             ->whereDate('journal_date', '<=', $endDate)
    //             ->select(
    //                 DB::raw('COALESCE(SUM(debit_amount),0) as total_debit'),
    //                 DB::raw('COALESCE(SUM(credit_amount),0) as total_credit')
    //             )
    //             ->first();

    //         $records->push((object)[
    //             'id' => $account->id,
    //             'code' => $account->code,
    //             'name' => $account->name,
    //             'opening_debit' => $opening->opening_debit ?? 0,
    //             'opening_credit' => $opening->opening_credit ?? 0,
    //             'total_debit' => $periodTotals->total_debit ?? 0,
    //             'total_credit' => $periodTotals->total_credit ?? 0,
    //         ]);
    //     }

    //     // Optionally filter out records with zero net balance
    //     $records = $records->filter(function ($r) {
    //         $net = ($r->opening_debit + $r->total_debit) - ($r->opening_credit + $r->total_credit);
    //         return abs($net) > 0.0;
    //     })->values();

    //     session(['tb_records' => $records]);

    //     return view('accounting.trial_balance', [
    //         'records' => $records,
    //         'filterMode' => false,
    //         'endDate' => $endDate,
    //     ]);
    // }

    public function trial_balance(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $endDateInput = $request->input('end_date');
        $endDate      = $endDateInput
            ? (parseDate($endDateInput) ?? $this->tryParseDateFormats($endDateInput, ['d-m-Y', 'd/m/Y', 'Y-m-d']))
            : business_date($companyId) ?? now()->toDateString();

        $currentBusinessDate = business_date($companyId) ?? now()->toDateString();

        // ── Decide data source ────────────────────────────────────────────────────
        // If end_date is a closed EOD day we read from gl_balances (fast, indexed).
        // If end_date is today (EOD not yet run) we use gl_balances for yesterday
        // plus a live SUM of today's journals — the hybrid intra-day query (Bug 5).
        $lastClosedRow = DB::table('gl_balances')
            ->where('company_id', $companyId)
            ->where('status', 'closed')
            ->where('balance_date', '<=', $endDate)
            ->orderByDesc('balance_date')
            ->value('balance_date');

        $isIntraday = is_null($lastClosedRow) || $lastClosedRow < $endDate;

        if (!$isIntraday) {
            // ── Fast path: read directly from gl_balances snapshot ───────────────
            $glTotals = DB::table('gl_balances')
                ->select('coa_id')
                ->selectRaw('SUM(total_debit)  as total_debit')
                ->selectRaw('SUM(total_credit) as total_credit')
                ->selectRaw('MAX(CASE WHEN balance_date = ? THEN closing_balance ELSE 0 END) as closing_balance', [$endDate])
                ->where('company_id', $companyId)
                ->where('balance_date', '<=', $endDate)
                ->where('status', 'closed')
                ->groupBy('coa_id');

            $records = DB::table('chart_of_accounts')
                ->leftJoinSub($glTotals, 'gl', 'chart_of_accounts.id', '=', 'gl.coa_id')
                ->where('chart_of_accounts.company_id', $companyId)
                ->whereNull('chart_of_accounts.deleted_at')
                ->selectRaw("
                    chart_of_accounts.id,
                    chart_of_accounts.name,
                    chart_of_accounts.code,
                    chart_of_accounts.bring_forward,
                    COALESCE(gl.total_debit, 0)  as total_debit,
                    COALESCE(gl.total_credit, 0) as total_credit,
                    CASE WHEN chart_of_accounts.bring_forward = 'yes'
                         THEN COALESCE(chart_of_accounts.debit_balance, 0) ELSE 0 END as opening_debit,
                    CASE WHEN chart_of_accounts.bring_forward = 'yes'
                         THEN COALESCE(chart_of_accounts.credit_balance, 0) ELSE 0 END as opening_credit,
                    (CASE WHEN chart_of_accounts.bring_forward = 'yes'
                          THEN COALESCE(chart_of_accounts.debit_balance, 0) ELSE 0 END)
                        + COALESCE(gl.total_debit, 0)  as total_debit_with_opening,
                    (CASE WHEN chart_of_accounts.bring_forward = 'yes'
                          THEN COALESCE(chart_of_accounts.credit_balance, 0) ELSE 0 END)
                        + COALESCE(gl.total_credit, 0) as total_credit_with_opening
                ")
                ->havingRaw('total_debit_with_opening != 0 OR total_credit_with_opening != 0')
                ->orderBy('chart_of_accounts.code')
                ->get();
        } else {
            // ── Intra-day path: last closed snapshot + today's live journals ─────
            // Used when end_date >= current business_date and today's EOD hasn't run.
            $snapshotDate = $lastClosedRow; // may be null on first-ever day

            // Closed totals up to last snapshot
            $snapshotTotals = $snapshotDate
                ? DB::table('gl_balances')
                    ->select('coa_id')
                    ->selectRaw('SUM(total_debit)  as snap_debit')
                    ->selectRaw('SUM(total_credit) as snap_credit')
                    ->where('company_id', $companyId)
                    ->where('balance_date', '<=', $snapshotDate)
                    ->where('status', 'closed')
                    ->groupBy('coa_id')
                : null;

            // Live journal movements from the day after the last snapshot to end_date
            $liveFrom = $snapshotDate
                ? \Carbon\Carbon::parse($snapshotDate)->addDay()->toDateString()
                : '1970-01-01';

            $liveTotals = DB::table('journals')
                ->select('coa_id')
                ->selectRaw('SUM(debit_amount)  as live_debit')
                ->selectRaw('SUM(credit_amount) as live_credit')
                ->where('company_id', $companyId)
                ->whereDate('journal_date', '>=', $liveFrom)
                ->whereDate('journal_date', '<=', $endDate)
                ->whereNull('deleted_at')
                ->groupBy('coa_id');

            // When there is no snapshot yet, the sn join is absent — use literal 0
            $snapDebit  = $snapshotDate ? 'COALESCE(sn.snap_debit, 0)'  : '0';
            $snapCredit = $snapshotDate ? 'COALESCE(sn.snap_credit, 0)' : '0';

            $records = DB::table('chart_of_accounts')
                ->when($snapshotTotals, fn($q) => $q->leftJoinSub($snapshotTotals, 'sn', 'chart_of_accounts.id', '=', 'sn.coa_id'))
                ->leftJoinSub($liveTotals, 'lv', 'chart_of_accounts.id', '=', 'lv.coa_id')
                ->where('chart_of_accounts.company_id', $companyId)
                ->whereNull('chart_of_accounts.deleted_at')
                ->selectRaw("
                    chart_of_accounts.id,
                    chart_of_accounts.name,
                    chart_of_accounts.code,
                    chart_of_accounts.bring_forward,
                    {$snapDebit} + COALESCE(lv.live_debit, 0)  as total_debit,
                    {$snapCredit} + COALESCE(lv.live_credit, 0) as total_credit,
                    CASE WHEN chart_of_accounts.bring_forward = 'yes'
                         THEN COALESCE(chart_of_accounts.debit_balance, 0) ELSE 0 END as opening_debit,
                    CASE WHEN chart_of_accounts.bring_forward = 'yes'
                         THEN COALESCE(chart_of_accounts.credit_balance, 0) ELSE 0 END as opening_credit,
                    (CASE WHEN chart_of_accounts.bring_forward = 'yes'
                          THEN COALESCE(chart_of_accounts.debit_balance, 0) ELSE 0 END)
                        + {$snapDebit}  + COALESCE(lv.live_debit, 0)  as total_debit_with_opening,
                    (CASE WHEN chart_of_accounts.bring_forward = 'yes'
                          THEN COALESCE(chart_of_accounts.credit_balance, 0) ELSE 0 END)
                        + {$snapCredit} + COALESCE(lv.live_credit, 0) as total_credit_with_opening
                ")
                ->havingRaw('total_debit_with_opening != 0 OR total_credit_with_opening != 0')
                ->orderBy('chart_of_accounts.code')
                ->get();
        }

        return view('accounting.trial_balance', [
            'records'    => $records,
            'endDate'    => $endDate,
            'isIntraday' => $isIntraday,   // blade can show "(intra-day)" label
        ]);
    }

    function view_general_ledger_summary()
    {
        $companyId = auth()->user()->company_id;

        $records = Journal::selectRaw('coa_id, SUM(credit_amount) as total_credit, SUM(debit_amount) as total_debit')
            ->whereNotNull("coa_id")
            ->where('company_id', $companyId)
            ->groupBy('coa_id')
            ->with('coa')
            ->get();

        // Calculate totals
        $totalDebit = $records->sum('total_debit');
        $totalCredit = $records->sum('total_credit');
        $isBalanced = round($totalDebit, 2) === round($totalCredit, 2);

        session(['export_records' => $records]);

        $data = [
            'records' => $records,
            'totalDebit' => $totalDebit,
            'totalCredit' => $totalCredit,
            'isBalanced' => $isBalanced,
            "filterMode" => false
        ];

        return view('accounting.general_ledger_summary', $data);
    }

    public function filter_view_general_ledger_summary(Request $request)
    {
        $query = Journal::query();
        $from_date = $request->from_date;
        $to_date = $request->to_date;

        if ($request->filled('from_date')) {
            if ($request->filled('to_date')) {
                $query->whereBetween('journal_date', [$from_date, $to_date]);
            } else {
                $query->where('journal_date', '>=', $from_date);
            }
        }

        $companyId = auth()->user()->company_id;

        $records = $query->selectRaw('coa_id, SUM(credit_amount) as total_credit, SUM(debit_amount) as total_debit')
            ->with('bank')
            ->whereNotNull("coa_id")
            ->where('company_id', $companyId)
            ->groupBy('coa_id')
            ->latest()
            ->paginate(10);

        session(['export_records' => $records]);

        $data = [
            'records' => $records,
            'from_date' => $from_date,
            'to_date' => $to_date,
            "filterMode" => true,
        ];

        return view('accounting.general_ledger_summary', $data);
    }

    // public function exportLedgerSummary(Request $request)
    // {

    //     $records = session('export_records');

    //     $headers = [
    //         'Content-Type' => 'text/csv',
    //         'Content-Disposition' => 'attachment; filename="ledger_summary.csv"',
    //     ];

    //     // Create a callback function to generate the CSV content
    //     $callback = function () use ($records) {
    //         $file = fopen('php://output', 'w');

    //         // Write the CSV header
    //         fputcsv($file, ['Code', 'Account', 'Debit', 'Credit', 'Balance']);

    //         // Write the data rows
    //         foreach ($records as $record) {
    //             fputcsv($file, [
    //                 $record->bank->code ?? 'N/A',
    //                 $record->bank->bank_account_name ?? 'N/A',
    //                 custom_format($record->total_credit),
    //                 custom_format($record->total_debit),
    //                 custom_format($record->total_credit - $record->total_debit),
    //             ]);
    //         }

    //         fclose($file);
    //     };

    //     return Response::stream($callback, 200, $headers);
    // }

    public function edit_chart_of_accounts(Request $request, $id)
    {

        //Saving the edit
        if ($request->isMethod('post')) {

            try {
                $decodedId = Crypt::decryptString($id);

                $chartOfAccount = ChartOfAccount::findOrFail($decodedId);

                // dd($request->all());

                $validatedData = $request->validate([
                    'code' => 'required|numeric',
                    'name' => 'required|string|max:255',
                    'type' => 'required',
                    'cash_flow_type' => 'required',
                    'bring_forward' => 'required',
                    'access_branches' => 'required|array',
                    'tags' => 'nullable|string', // new: comma-separated tags
                ]);

                $validatedData['branch_ids'] = implode(',', $request->access_branches);
                // dd($validatedData);

                // Convert tags string to JSON array if provided
                if (!empty($request->tags)) {
                    $validatedData['tags'] = array_map('trim', explode(',', $request->tags));
                } else {
                    $validatedData['tags'] = null;
                }

                // dd($validatedData);
                $chartOfAccount->update($validatedData);

                return redirect('/accounting/dea/chart_of_account/view_chart_of_accounts')->with('success', 'Chart of Account updated successfully.');
            } catch (\Exception $e) {
                // dd();
                return redirect()->back()->with('error', "An error occurred while updating the Chart of Account. {$e->getMessage()}");
            }
        }

        //Editing View
        try {
            // Decode the base64 encoded ID
            $decodedId = Crypt::decryptString($id);

            // Fetch the chart of account by the decoded ID
            $chartOfAccount = ChartOfAccount::findOrFail($decodedId);

            // Fetch the related data needed for the form (e.g., groups, cash flow types, branches)
            $groups = AccountTypeMain::with('account_types')->get();
            $cashFlowTypes = CashFlowType::all();
            $branches = Branch::all();

            // Pass data to the view
            return view('accounting.edit_chart_of_account', [
                'chartOfAccount' => $chartOfAccount,
                'groups' => $groups,
                'cash_flow_types' => $cashFlowTypes,
                'branches' => $branches,
            ]);
        } catch (\Exception $e) {
            // Handle errors (e.g., ID not valid or not found)
            return redirect()->back()->with('error', 'Invalid Chart of Account ID or an error occurred.');
        }
    }


    public function delete_chart_of_accounts($id)
    {
        // Check if the ID is provided
        if ($id) {
            try {
                // Decode the Base64 encoded ID
                $decodedId = Crypt::decryptString($id);

                // Check if decoding was successful
                if (!$decodedId || !is_numeric($decodedId)) {
                    return redirect()->back()->with('error', 'Invalid ID format.');
                }

                // Find the Chart of Account by ID
                $chartOfAccount = ChartOfAccount::find($decodedId);

                // Check if the Chart of Account exists
                if (!$chartOfAccount) {
                    return redirect()->back()->with('error', 'Chart of Account not found.');
                }

                //delete all releated entries in journals
                Journal::where('coa_id', $chartOfAccount->id)->delete();
                // //delete all releated entries in bank accounts
                // BankAccount::where('coa_id', $chartOfAccount->id)->delete();
                // //delete all releated entries in inter bank transfers
                // InterBankTransfer::where('from_bank_account_id', $chartOfAccount->id)
                //     ->orWhere('to_bank_account_id', $chartOfAccount->id)
                //     ->delete();
                // //delete all releated entries in branch equity
                // BranchEquity::where('bank_account_id', $chartOfAccount->id)->delete();
                // //delete all releated entries in tax
                // Tax::where('coa_id', $chartOfAccount->id)->delete();
                // //delete all releated entries in loans
                // Loan::where('coa_id', $chartOfAccount->id)->delete();
                // //delete all releated entries in repayments
                // Repayment::where('coa_id', $chartOfAccount->id)->delete();
                // //delete all releated entries in expenses
                // Expense::where('coa_id', $chartOfAccount->id)->delete();
                // //delete all releated entries in income
                // Income::where('coa_id', $chartOfAccount->id)->delete();
                // //delete all releated entries in investor transactions  ;'2;;;';;;';'';;'';';;';';' ;'  ;'; ;       ;;  ;   ;   ;   ;       ;'      ';  ';  ''      ''  ''  '   '   ''      '   '   ''  '   ;
                // InvestorAccountTransaction::where('coa_id', $chartOfAccount->id)->delete();
                // //delete all releated entries in payroll
                // Payroll::where('coa_id', $chartOfAccount->id)->delete();
                // //delete all releated entries in savings transactions
                // SavingsTransaction::where('coa_id', $chartOfAccount->id)->delete();

                // Attempt to delete the Chart of Account
                $chartOfAccount->delete();

                // Redirect back with success message
                return redirect()->back()->with('success', 'Chart of Account deleted successfully.');
            } catch (\Exception $e) {
                // Handle any unexpected errors
                return redirect()->back()->with('error', 'An error occurred while deleting the Chart of Account.');
            }
        }

        // Redirect back if ID is not provided
        return redirect()->back()->with('error', 'ID is required to delete a Chart of Account.');
    }


    function view_chart_of_accounts()
    {
        $coas = ChartOfAccount::with('account_type', 'account_group')->get();

        $groups = AccountTypeMain::with(['account_types'])->get();

        // dd($coas, $groups);
        $data = [
            "filterMode" => false,
            'coas' => $coas,
            'groups' => $groups,
        ];
        // dd($data['coas'][0], $data['groups']);
        return view('accounting.view_chart_of_accounts', $data);
    }

    function reconcile_entries_details($blade, $id)
    {
        $records = [];
        $banks = ChartOfAccount::all();
        $branches = Branch::all();

        switch ($blade) {
            case 'loans':
                $query = Loan::query();
                break;
            case 'repayments':
                $query = Repayment::query();
                break;
            case 'expenses':
                $query = Expense::query();
                break;
            case 'income':
                $query = Income::query();
                break;
            case 'investor_transactions':
                $query = InvestorAccountTransaction::query();
                break;
            case 'payroll':
                $query = Payroll::query();
                break;

            default:
                return back()->with('error', 'View not found');
                break;
        }

        $records = $query->where("coa_id", $id)->latest()->paginate(10);
        $data = [
            "records" => $records,
            "banks" => $banks,
            "branches" => $branches,
            "blade" => $blade,
            "id" => $id,
        ];
        $view = 'accounting.entries_details.' . $blade;
        return view($view, $data);
    }

    function reconcile_entries($caller = null)
    {
        $models = [
            'branch_equities' => BranchEquity::class,
            'expenses' => Expense::class,
            'payrolls' => Payroll::class,
            // 'savings_transactions' => SavingsTransaction::class,
            'loan_repayments' => Repayment::class,
            'loans' => Loan::class,
            'incomes' => Income::class,
        ];

        $getRecords = function ($model) {
            return $model::with('coa')->whereNotNull('coa_id')
                ->select('coa_id', DB::raw('count(*) as total_records'))
                ->groupBy('coa_id')
                ->get();
        };

        $data = [];
        foreach ($models as $key => $model) {
            $data[$key] = $getRecords($model);
        }

        $data['savings_transactions'] = SavingsTransaction::with('coa')
            ->whereNotNull('coa')
            ->select('coa', DB::raw('count(*) as total_records'))
            ->groupBy('coa')
            ->get();

        // Return the data based on the caller
        if ($caller && $caller == "graph") {
            return response()->json($data);
        }
        return view('accounting.reconcile_entries', $data);
    }


    function reconcile_entries_post(Request $request)
    {

        // dd($request->all());

        try {
            $blade = $request->cat_name;
            switch ($blade) {
                case 'loans':
                    $query = Loan::query();
                    break;
                case 'repayments':
                    $query = Repayment::query();
                    break;
                case 'expenses':
                    $query = Expense::query();
                    break;
                case 'income':
                    $query = Income::query();
                    break;
                case 'investor_transactions':
                    $query = InvestorAccountTransaction::query();
                    break;
                case 'payroll':
                    $query = Payroll::query();
                    break;

                default:
                    return back()->with('error', 'Something went wrong, you may need to contact support');
                    break;
            }

            foreach ($request->entry_ids as $id) {
                $query->where("id", $id)->where("coa_id", $request->move_from)->update(['coa_id' => $request->move_to]);
            }


            return back()->with("success", "Entry moved successfully");
        } catch (Exception $e) {
            \Log::error('Failed to move enteries : ' . $e->getMessage());

            return back()->with('error', 'An error occurred while adding inter bank record. Please try again later.')->withInput();
        }
    }
    function reconcile_entries_move()
    {

        return view('accounting.reconcile_entries_move');
    }

    // public function generateReport(Request $request)
    // {
    //     // Validate input
    //     $request->validate([
    //         'from_date' => 'required',
    //         'to_date' => 'required',
    //         'coa_id' => 'required|integer',
    //     ]);

    //     // Parse input dates
    //     $fromDate = Carbon::createFromFormat('d/m/Y', $request->from_date)->toDateString();
    //     $toDate   = Carbon::createFromFormat('d/m/Y', $request->to_date)->toDateString();
    //     $coaId    = $request->coa_id;

    //     // Fetch the COA record
    //     $coa = ChartOfAccount::find($coaId);

    //     if (!$coa) {
    //         return response()->json(['error' => 'Chart of Account not found.'], 404);
    //     }

    //     // Fetch journals for the given COA within the date range
    //     $journals = Journal::where('coa_id', $coaId)
    //         ->whereBetween('journal_date', [$fromDate, $toDate])
    //         ->get();

    //     // Sum all debit and credit amounts within the date range
    //     $totalDebit  = $journals->sum('debit_amount');
    //     $totalCredit = $journals->sum('credit_amount');

    //     // --- Opening Balances Logic ---
    //     $openingDebit  = 0;
    //     $openingCredit = 0;

    //     if (
    //         isset($coa->bring_forward) &&
    //         (strtolower($coa->bring_forward) === 'yes' || $coa->bring_forward == 1)
    //     ) {
    //         $openingDebit  = $coa->debit_balance ?? 0;
    //         $openingCredit = $coa->credit_balance ?? 0;
    //     }

    //     // Adjust totals to include opening balances only if bring_forward = Yes
    //     $totalDebit  += $openingDebit;
    //     $totalCredit += $openingCredit;

    //     // Add opening balance entry to the journals list for transparency in report
    //     if ($openingDebit > 0 || $openingCredit > 0) {
    //         $openingEntry = [
    //             'journal_date'   => $fromDate,
    //             'description'    => 'Opening Balance (B/F)',
    //             'debit_amount'   => $openingDebit,
    //             'credit_amount'  => $openingCredit,
    //             'coa_id'         => $coaId,
    //         ];
    //         $journals->prepend((object) $openingEntry); // Add to the start of the collection
    //     }

    //     // Prepare the data for the report
    //     $reportData = [
    //         'from_date'      => $fromDate,
    //         'to_date'        => $toDate,
    //         'coa_id'         => $coaId,
    //         'coa_name'       => $coa->name,
    //         'bring_forward'  => $coa->bring_forward,
    //         'opening_debit'  => $openingDebit,
    //         'opening_credit' => $openingCredit,
    //         'total_debit'    => $totalDebit,
    //         'total_credit'   => $totalCredit,
    //         'journals'       => $journals->toArray(),
    //     ];

    //     // Create the LedgerReport record
    //     $report = LedgerReport::create([
    //         'title'        => $coa->name ?? '',
    //         'from_date'    => $fromDate,
    //         'to_date'      => $toDate,
    //         'coa_id'       => $coaId,
    //         'total_debit'  => $totalDebit,
    //         'total_credit' => $totalCredit,
    //         'status'       => 'completed',
    //     ]);

    //     // Store the report as JSON in storage
    //     $filename = 'ledger_report_' . $report->id . '.json';
    //     Storage::disk('public')->put($filename, json_encode($reportData, JSON_PRETTY_PRINT));

    //     // Save file path in the database
    //     $report->update([
    //         'file_path' => storage_path('app/public/' . $filename),
    //     ]);

    //     return response()->json([
    //         'report_id'   => $report->id,
    //         'message'     => 'Ledger report generated successfully.',
    //         'bring_forward' => $coa->bring_forward,
    //         'total_debit' => $totalDebit,
    //         'total_credit' => $totalCredit,
    //         'opening_balance' => [
    //             'debit'  => $openingDebit,
    //             'credit' => $openingCredit,
    //         ],
    //     ]);
    // }

    public function generateReport(Request $request)
    {
        // Validate input
        $request->validate([
            'from_date' => 'required',
            'to_date' => 'required',
            'coa_id' => 'required|integer',
        ]);

        $fromDate = Carbon::createFromFormat('d/m/Y', $request->from_date)->toDateString();
        $toDate = Carbon::createFromFormat('d/m/Y', $request->to_date)->toDateString();
        $coaId = $request->coa_id;

        $coa = ChartOfAccount::find($coaId);
        if (!$coa) {
            return response()->json(['error' => 'Chart of Account not found.'], 404);
        }

        // Initialize running balance variable for SQL
        DB::statement('SET @running_balance := 0');

        // Fetch journals with running balance computed in SQL
        $journals = DB::table('journals as j')
            ->leftJoin('savings as s', function ($join) {
                $join->on('j.link_id', '=', 's.id')
                    ->where('j.link_type', '=', 'savings');
            })
            ->selectRaw("
            j.journal_date,
            j.description,
            j.debit_amount,
            j.credit_amount,
            s.account_number,
            s.old_account_number,
            (@running_balance := @running_balance
                + IFNULL(j.credit_amount,0)
                - IFNULL(j.debit_amount,0)
            ) AS running_balance
        ")
            ->where('j.coa_id', $coaId)
            ->whereBetween('j.journal_date', [$fromDate, $toDate])
            ->orderBy('j.journal_date')
            ->orderBy('j.id')
            ->get();

        $journals = $journals->map(function ($journal) {
            $journal->description = $this->appendAccountNumbersToDescription(
                $journal->description ?? '',
                $journal->account_number ?? null,
                $journal->old_account_number ?? null
            );
            return $journal;
        });

        // Compute total debit/credit using floats to avoid string issues
        $totalDebit = $journals->sum(fn($j) => floatval($j->debit_amount ?? 0));
        $totalCredit = $journals->sum(fn($j) => floatval($j->credit_amount ?? 0));

        // Opening balances if bring_forward = yes
        $openingDebit = 0;
        $openingCredit = 0;
        if (isset($coa->bring_forward) && (strtolower($coa->bring_forward) === 'yes' || $coa->bring_forward == 1)) {
            $openingDebit = floatval($coa->debit_balance ?? 0);
            $openingCredit = floatval($coa->credit_balance ?? 0);
            $totalDebit += $openingDebit;
            $totalCredit += $openingCredit;

            // Prepend opening balance entry
            $openingEntry = (object)[
                'journal_date' => $fromDate,
                'description' => 'Opening Balance (B/F)',
                'debit_amount' => $openingDebit,
                'credit_amount' => $openingCredit,
                'account_number' => null,
                'old_account_number' => null,
                'running_balance' => $openingCredit - $openingDebit, // same as SQL logic
            ];
            $journals->prepend($openingEntry);
        }

        // Prepare report data
        $reportData = [
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'coa_id' => $coaId,
            'coa_name' => $coa->name,
            'bring_forward' => $coa->bring_forward,
            'opening_debit' => $openingDebit,
            'opening_credit' => $openingCredit,
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'journals' => $journals->toArray(),
        ];

        // Store report in LedgerReport table
        $report = LedgerReport::create([
            'title' => $coa->name ?? '',
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'coa_id' => $coaId,
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'status' => 'completed',
        ]);

        // Save JSON file
        // The report data is kept in S3 with the other permanent files; file_path holds its reference.
        $filename = 'ledger_report_' . $report->id . '.json';
        $reference = app(\App\Services\FileUploadService::class)->putGenerated('ledger_reports/' . $filename, json_encode($reportData, JSON_PRETTY_PRINT));

        $report->update([
            'file_path' => $reference,
        ]);

        return response()->json([
            'report_id' => $report->id,
            'message' => 'Ledger report generated successfully.',
            'bring_forward' => $coa->bring_forward,
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'opening_balance' => [
                'debit' => $openingDebit,
                'credit' => $openingCredit,
            ],
        ]);
    }


    public function viewReport($reportId)
    {
        // Fetch the report from database
        $report = LedgerReport::find($reportId);
        if ($report == null) {
            return redirect()->back()->with('error', 'Report not found.');
        }
        $contents = $this->readReportFile($report->file_path);
        if ($contents === null) {
            return redirect()->back()->with('error', 'Report file not found.');
        }
        $reportData = json_decode($contents, true);
        // dd($reportData);

        $coas = ChartOfAccount::all();

        return view('accounting.view_ledger_for_account', compact('report', 'coas', 'reportData'));
    }


    public function downloadReportCsv($reportId)
    {
        $report = LedgerReport::findOrFail($reportId);
        $contents = $this->readReportFile($report->file_path);
        if ($contents === null) {
            return response()->json(['error' => 'Report file not found.'], 404);
        }

        $reportData = json_decode($contents, true);

        if (empty($reportData) || !is_array($reportData)) {
            return response()->json(['error' => 'Invalid report data.'], 400);
        }

        $filename = "Ledger_Report_{$reportId}_" . now()->format('Ymd_His') . ".csv";
        // Built on a scratch file and removed after it is sent: the report data it comes from is already kept.
        $fullPath = tempnam(sys_get_temp_dir(), 'ledger_');
        $handle = fopen($fullPath, 'w');

        // --- Write summary section ---
        fputcsv($handle, ['Ledger Report Summary']);
        fputcsv($handle, []); // empty line

        $summaryFields = [
            'From Date' => $reportData['from_date'] ?? '',
            'To Date' => $reportData['to_date'] ?? '',
            'Chart of Account ID' => $reportData['coa_id'] ?? '',
            'Chart of Account Name' => $reportData['coa_name'] ?? '',
            'Opening Debit' => $reportData['opening_debit'] ?? '',
            'Opening Credit' => $reportData['opening_credit'] ?? '',
            'Total Debit' => $reportData['total_debit'] ?? '',
            'Total Credit' => $reportData['total_credit'] ?? '',
        ];

        foreach ($summaryFields as $label => $value) {
            fputcsv($handle, [$label, $value]);
        }

        fputcsv($handle, []); // empty line

        // --- Write Journals Section ---
        if (!empty($reportData['journals']) && is_array($reportData['journals'])) {
            fputcsv($handle, ['Journal Entries']);
            fputcsv($handle, []); // empty line

            // Header row
            fputcsv($handle, [
                'Journal Date',
                'Description',
                'Debit Amount',
                'Credit Amount',
                'Balance (Credit - Debit)',
            ]);

            $runningBalance = 0.0;

            // Rows
            foreach ($reportData['journals'] as $journal) {

                $debit  = floatval($journal['debit_amount'] ?? 0);
                $credit = floatval($journal['credit_amount'] ?? 0);
                $description = $this->appendAccountNumbersToDescription(
                    $journal['description'] ?? '',
                    $journal['account_number'] ?? null,
                    $journal['old_account_number'] ?? null
                );

                // Accounting rule:
                // Assets & Expenses: Debit increases
                // Liabilities, Equity & Income: Credit increases
                // Since you're feeding Trial Balance,
                // we accumulate credit - debit
                $runningBalance += ($credit - $debit);

                fputcsv($handle, [
                    $journal['journal_date'] ?? '',
                    $description,
                    number_format($debit, 2, '.', ''),
                    number_format($credit, 2, '.', ''),
                    number_format($runningBalance, 2, '.', ''),
                ]);
            }
        }

        fclose($handle);

        // Return file for direct download
        return response()->download($fullPath, $filename, [
            'Content-Type' => 'text/csv',
        ])->deleteFileAfterSend(true);
    }

    /** A ledger report's saved data: from S3, or from the absolute local path older reports recorded. */
    private function readReportFile(?string $reference): ?string
    {
        $reference = trim((string) $reference);
        if ($reference === '') {
            return null;
        }

        if (str_starts_with($reference, '/') && is_file($reference)) {
            return file_get_contents($reference);
        }

        return app(\App\Services\FileUploadService::class)->read($reference);
    }

    private function appendAccountNumbersToDescription($description, $accountNumber = null, $oldAccountNumber = null): string
    {
        $description = trim((string) $description);

        $accountNumber = is_string($accountNumber) || is_numeric($accountNumber)
            ? trim((string) $accountNumber)
            : '';
        $oldAccountNumber = is_string($oldAccountNumber) || is_numeric($oldAccountNumber)
            ? trim((string) $oldAccountNumber)
            : '';

        $suffixParts = [];

        if ($accountNumber !== '' && preg_match('/^\d{10}$/', $accountNumber) && !str_contains($description, $accountNumber)) {
            $suffixParts[] = "Acc: {$accountNumber}";
        }

        if ($oldAccountNumber !== '' && preg_match('/^\d{16}$/', $oldAccountNumber) && !str_contains($description, $oldAccountNumber)) {
            $suffixParts[] = "OldAcc: {$oldAccountNumber}";
        }

        if (empty($suffixParts)) {
            return $description;
        }

        return $description !== ''
            ? $description . ' | ' . implode(' | ', $suffixParts)
            : implode(' | ', $suffixParts);
    }


    function view_ledger_for_account(Request $request)
    {
        $coas = ChartOfAccount::all();
        $coa_id = $request->query('coa_id');
        $reports  = [];
        if ($coa_id) {
            $reports = LedgerReport::where('coa_id', $coa_id)->latest('id')->get();

            // dd($reports);
        }

        return view('accounting.view_ledger_for_account', compact('coas', 'reports', 'coa_id'));
    }

    public function searchJournalEntries(Request $request)
    {

        $companyId = auth()->user()->company_id;

        $query = DB::table('journals as j')
            ->join('chart_of_accounts as coa', 'coa.id', '=', 'j.coa_id')
            ->select(
                'j.id',
                'j.journal_date',
                'j.narration',
                'j.type',
                'j.description',
                'j.debit_amount',
                'j.credit_amount',
                'j.batch_ref',
                'coa.name as gl_name',
                'coa.code as gl_code'
            )
            ->where('j.company_id', $companyId)
            ->orderBy('j.journal_date', 'desc');

        // Filters
        if ($request->filled('journal_narration')) {
            $query->where('j.narration', 'like', '%' . $request->journal_narration . '%');
        }

        if ($request->filled('search_box_from_date')) {
            $fromDate = Carbon::createFromFormat('d/m/Y', $request->search_box_from_date)->format('Y-m-d');
            $query->whereDate('j.journal_date', '>=', $fromDate);
        }

        if ($request->filled('search_box_to_date')) {
            $toDate = Carbon::createFromFormat('d/m/Y', $request->search_box_to_date)->format('Y-m-d');
            $query->whereDate('j.journal_date', '<=', $toDate);
        }

        if ($request->filled('search_box_from_amount')) {
            $query->where(function ($q) use ($request) {
                $q->where('j.debit_amount', '>=', $request->search_box_from_amount)
                    ->orWhere('j.credit_amount', '>=', $request->search_box_from_amount);
            });
        }

        if ($request->filled('search_box_to_amount')) {
            $query->where(function ($q) use ($request) {
                $q->where('j.debit_amount', '<=', $request->search_box_to_amount)
                    ->orWhere('j.credit_amount', '<=', $request->search_box_to_amount);
            });
        }

        $batchRefsQuery = clone $query;
        $batchRefsQuery->orders = null;
        $batchRefsQuery->unionOrders = null;
        $batchRefs = $batchRefsQuery
            ->select('j.batch_ref', DB::raw('MAX(j.journal_date) as last_journal_date'))
            ->groupBy('j.batch_ref')
            ->orderBy('last_journal_date', 'desc')
            ->paginate(50);

        $entries = collect();
        if ($batchRefs->count() > 0) {
            $results = $query->whereIn('j.batch_ref', $batchRefs->pluck('batch_ref')->all())->get();
            $entries = $results->groupBy('batch_ref');
        }

        return view('accounting.view_journal_entries', [
            'entries' => $entries,
            'filterMode' => true,
            'batchRefs' => $batchRefs,
        ]);
    }

    function view_journal_entries()
    {

        $companyId = auth()->user()->company_id;

        $baseQuery = DB::table('journals as j')
            ->leftJoin('chart_of_accounts as coa', 'coa.id', '=', 'j.coa_id')
            ->leftJoin('savings as s', 's.id', '=', 'j.link_id')
            ->select(
                'j.batch_ref',
                'j.narration',
                'j.journal_date',
                'j.type',
                'j.debit_amount',
                'j.credit_amount',
                DB::raw("
            CASE
                WHEN j.link_type = 'savings'
                     AND j.link_id IS NOT NULL
                     AND j.link_id <> ''
                THEN s.account_name
                ELSE coa.name
            END AS gl_name
        "),
                DB::raw("
            CASE
                WHEN j.link_type = 'savings'
                     AND j.link_id IS NOT NULL
                     AND j.link_id <> ''
                THEN s.account_number
                ELSE coa.code
            END AS gl_code
        ")
            )
            ->where('j.company_id', $companyId)
            ->orderBy('j.journal_date', 'desc');

        $batchRefsQuery = clone $baseQuery;
        $batchRefsQuery->orders = null;
        $batchRefsQuery->unionOrders = null;
        $batchRefs = $batchRefsQuery
            ->select('j.batch_ref', DB::raw('MAX(j.journal_date) as last_journal_date'))
            ->groupBy('j.batch_ref')
            ->orderBy('last_journal_date', 'desc')
            ->paginate(50);

        $entries = collect();
        if ($batchRefs->count() > 0) {
            $entries = $baseQuery
                ->whereIn('j.batch_ref', $batchRefs->pluck('batch_ref')->all())
                ->get()
                ->groupBy('batch_ref');
        }

        return view('accounting.view_journal_entries', [
            'entries' => $entries,
            'filterMode' => false,
            'batchRefs' => $batchRefs,
        ]);
    }

    function view_manual_journal()
    {
        $journals = Journal::selectRaw('
            description,
            MAX(narration) as narration,
            MAX(branch_id) as branch_id,
            MAX(journal_date) as journal_date,
            SUM(debit_amount) as debit_amount,
            SUM(credit_amount) as credit_amount
        ')
            ->groupBy('description')
            ->paginate(20);

        // Total debit and credit from all journals (not just paginated ones)
        $totals = Journal::selectRaw('SUM(debit_amount) as total_debit, SUM(credit_amount) as total_credit')->first();

        return view('accounting.view_manual_journal', [
            'journals' => $journals,
            'totalDebit' => $totals->total_debit ?? 0,
            'totalCredit' => $totals->total_credit ?? 0,
            'filterMode' => false,
        ]);
    }

    public function deleteReport($encryptedId)
    {
        try {
            // Decrypt the encrypted id
            $report_id = Crypt::decrypt($encryptedId);

            // Perform the delete operation where the bank_account_id matches
            $deletedCount = LedgerReport::where('id', $report_id)->delete();

            // Check if any records were deleted
            if ($deletedCount > 0) {
                return back()->with("success", "Report deleted successfully.");
            } else {
                return back()->with("errror", "No report entries found for the provided Id");
            }
        } catch (\Illuminate\Contracts\Encryption\DecryptException $e) {
            return back()->with("errror", "Invalid ID provided");
        }
    }


    public function deleteJournal($encryptedId)
    {
        try {
            // Decrypt the encrypted id
            $bankAccountId = Crypt::decrypt($encryptedId);

            // Perform the delete operation where the bank_account_id matches
            $deletedCount = Journal::where('bank_account_id', $bankAccountId)->delete();

            // Check if any records were deleted
            if ($deletedCount > 0) {
                return back()->with("success", "Journal entries deleted successfully.");
            } else {
                return back()->with("errror", "No journal entries found for the provided bank_account_id");
            }
        } catch (\Illuminate\Contracts\Encryption\DecryptException $e) {
            return back()->with("errror", "Invalid ID provided");
        }
    }

    function add_manual_journal(Request $request)
    {
        $groups = AccountTypeMain::with(['coas'])->get();

        $data = [
            'groups' => $groups
        ];

        // dd($data);

        return view('accounting.add_manual_journal', $data);
    }

    function gl_to_gl_posting(Request $request, $type = null)
    {
        $groups = AccountTypeMain::with(['coas'])->get();
        $cash = AccountType::where('name', 'Cash Balances')->orWhere('name', 'Cash and Bank')->pluck('id')->toArray();

        $data = [
            'groups' => $groups
        ];

        return view('accounting.gl_to_gl_posting', compact(['groups', 'data', 'type', 'cash']));
    }

    function addJournal(Request $request)
    {
        // dd(json_decode($request->tabledata), $request->all());

        $validator = Validator::make(
            $request->all(),
            [
                'journal_date' => 'required',
            ],
            [
                'journal_date.required' => 'Journal Date is required',
            ]
        );

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $data_table = json_decode($request->tabledata);
        if (empty($data_table) || count($data_table) < 2) {
            return redirect()->back()->with('error', 'At least 2 journal entries are required.')->withInput();
        }

        $default_narration = $request->journal_default_narration == 'on';
        $journals = [];
        $tax_rate = 'tax rate';
        $debit_amount = 'debit amount';
        $credit_amount = 'credit amount';

        $grouping = 0; // Initialize grouping value
        $descriptions = []; // To store unique descriptions and their associated group ID
        $journalDate = Carbon::parse($request->journal_date)->format('Y-m-d');
        $user = auth()->user();
        $postedByUserId = $user?->id;
        $postedByName = trim(($user?->first_name ?? '') . ' ' . ($user?->last_name ?? ''));
        $postedByName = $postedByName !== '' ? $postedByName : ($user?->name ?? null);

        $totalDebit = 0;
        $totalCredit = 0;
        $errors = [];

        //start DB transaction
        DB::beginTransaction();


        foreach ($data_table as $key => $item) {
            if (
                isset($item->description) && ($item->$debit_amount != "" || $item->$credit_amount != "")
            ) {


                $debit = isset($item->$debit_amount) ? floatval(str_replace(',', '', $item->$debit_amount)) : 0;
                $credit = isset($item->$credit_amount) ? floatval(str_replace(',', '', $item->$credit_amount)) : 0;

                // Validation for each row
                if ($debit == 0 && $credit == 0) {
                    $errors[] = "Row " . ($key + 1) . ": Both debit and credit cannot be empty.";
                    continue;
                }

                if ($debit > 0 && $credit > 0) {
                    $errors[] = "Row " . ($key + 1) . ": Both debit and credit cannot be filled together.";
                    continue;
                }

                // Track total debit and credit
                $totalDebit += $debit;
                $totalCredit += $credit;

                // Generate a unique group ID for the description if it does not exist
                if (isset($descriptions[$item->description])) {
                    $grouping = $descriptions[$item->description]; // Use the existing group ID for matching descriptions
                } else {
                    // Generate a new group ID for a unique description
                    $grouping = rand(1000, 9999); // You can use any logic here to generate the ID
                    $descriptions[$item->description] = $grouping; // Store the group ID associated with this description
                }

                // Determine the type (debit or credit)
                $type = $item->$debit_amount == '' ? 'credit' : 'debit';

                $journals[] = [
                    'company_id' => auth()->user()->company_id ?? null,
                    'branch_id' => auth()->user()->branch_id ?? null,
                    'posted_by_user_id' => $postedByUserId,
                    'posted_by_name' => $postedByName,
                    'coa_id' => isset($request->account) ? $request->account[$key] : 0,
                    'narration' => $default_narration == 'on' || ($item->description == '' && $request->journal_narration != '')  ? $request->journal_narration : $item->description,
                    'description' => $grouping, // Accrual or Cash basis
                    'journal_date' => $journalDate,
                    'batch_ref' => $grouping, // Link the entry to the same group
                    'tax_rate' => $item->$tax_rate != '' ? $item->$tax_rate : 0,
                    'debit_amount' => $item->$debit_amount === "" ? 0 : floatval(str_replace(',', '', $item->$debit_amount)),
                    'credit_amount' => $item->$credit_amount === "" ? 0 : floatval(str_replace(',', '', $item->$credit_amount)),
                    'status' => 'approved',
                    'type' => $type,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }


        // Validation after loop
        if (!empty($errors)) {
            DB::rollBack();
            return redirect()->back()->with('error', implode('<br>', $errors))->withInput();
        }

        if (count($journals) < 2) {
            DB::rollBack();
            return redirect()->back()->with('error', 'At least 2 valid journal entries are required.')->withInput();
        }

        if (bccomp($totalDebit, $totalCredit, 2) !== 0) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Total Debit (' . number_format($totalDebit, 2) . ') must equal Total Credit (' . number_format($totalCredit, 2) . ').')->withInput();
        }


        // dd($journals, $data_table, $request->all());
        if (count($journals) > 0) {
            app(GeneralLedgerService::class)->post($journals);
        }

        //commit
        DB::commit();

        return redirect('/accounting/dea/journal/manual_journal/view_journal_entries')->with("success", "Journals added successfully");
    }

public function batch_customer_posting(Request $request, $type = null)
    {

        $user = auth()->user();
        $companyId = (int) ($user->company_id ?? 0);
        $roleName = (string) ($user->staff->role->role_name ?? '');
        // dd(stripos($roleName, 'manager') !== false, $roleName);
        $canBackdatePosting = $type == 'backdated' && (stripos($roleName, 'manager') !== false || strcasecmp(trim($roleName), 'Operations Manager') === 0);
        
        $defaultBusinessDate = business_date($companyId) ?? now()->toDateString();

        if (!$request->isMethod('post')) {
            return view('accounting.batch_customer_posting', [
                'defaultBusinessDate' => $defaultBusinessDate,
                'canBackdatePosting' => $canBackdatePosting,
            ]);
        }

        $validator = Validator::make(
            $request->all(),
            ['journal_date' => 'required|date'],
            ['journal_date.required' => 'Journal Date is required']
        );

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $companyId = $user->company_id;
        $branchId  = $user->branch_id;
        $postedByUserId = $user->id;
        $postedByName = trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? ''));
        $postedByName = $postedByName !== '' ? $postedByName : ($user->name ?? null);
        $requestedDate = Carbon::parse($request->journal_date)->format('Y-m-d');
        $journalDate = $canBackdatePosting ? $requestedDate : Carbon::parse($defaultBusinessDate)->format('Y-m-d');
        $journalTime = Carbon::parse($request->journal_date)->format('H:i:s');
        $data = $request->entries ?? [];
        $narration = $request->journal_narration;

        if (empty($data)) {
            return back()->withErrors(['No entries submitted.']);
        }

        DB::disableQueryLog();

        // 🔹 1. Preload all reference data
        $glAccounts = ChartOfAccount::where('company_id', $companyId)
            ->pluck('id', 'code')->toArray();

        $savingsAccounts = \App\Models\Savings::where('company_id', $companyId)
            ->pluck('id', 'account_number')->toArray();

        // 🔹 2. Prepare containers
        $journalPayload = [];
        $savingsPayload = [];
        $savingsEvents = [];
        $balanceErrors = [];
        $validationErrors = [];
        $totalDebit = 0;
        $totalCredit = 0;
        $descriptions = [];
        $requestBatchRef = 'BCP-' . now()->format('YmdHis') . '-' . random_int(100, 999);
        $now = now();

        // 🔹 3. Validation Loop — collect all valid entries
        foreach ($data as $index => $item) {
            $row = $index + 1;

            // Basic required checks
            if (
                (!isset($item['debit']) || $item['debit'] === '') &&
                (!isset($item['credit']) || $item['credit'] === '')
            ) {
                $validationErrors[$row][] = "Both debit and credit cannot be empty.";
                continue;
            }

            if (isset($item['debit']) && isset($item['credit']) && $item['debit'] !== '' && $item['credit'] !== '') {
                $validationErrors[$row][] = "Both debit and credit cannot be filled simultaneously.";
                continue;
            }

            $type = ($item['debit'] !== '' && $item['debit'] > 0) ? 'debit' : 'credit';
            $amount = floatval($item[$type] ?? 0);
            $totalDebit += ($type === 'debit') ? $amount : 0;
            $totalCredit += ($type === 'credit') ? $amount : 0;

            $narration = $item['description'] ??  $request->journal_narration ?? 'Batch posting - ' . now();
            $groupRef = $descriptions[$narration] ?? rand(1000, 9999);
            $descriptions[$narration] = $groupRef;

            // 🔹 Validate account
            if ($item['account_type'] == 'customer') {
                // dd($item);
                if (!isset($savingsAccounts[$item['account_ref']])) {
                    $validationErrors[$row][] = "Customer account number {$item['account_ref']} not found.";
                    continue;
                }
            } else {
                if (!isset($glAccounts[$item['account_ref']])) {
                    $validationErrors[$row][] = "GL code {$item['account_ref']} not found.";
                    continue;
                }
            }

            // dd( $item['account_type'], $item['account_ref'], $glAccounts);

            // Build payloads separately
            if ($item['account_type'] == 'customer') {
                $savingsPayload[] = [
                    'account_number'  => $item['account_ref'],
                    'amount'          => $amount,
                    'transaction_type' => $type,
                    'description'     => $narration,
                    'batch_ref'       => $groupRef,
                    'posting_code' => $item['posting_code']
                ];
            } else {
                $journalPayload[] = [
                    'company_id'     => $companyId,
                    'branch_id'      => $branchId,
                    'posted_by_user_id' => $postedByUserId,
                    'posted_by_name' => $postedByName,
                    'coa_id'         => $glAccounts[$item['account_ref']],
                    'journal_date'   => $journalDate,
                    'batch_ref'      => $groupRef,
                    'narration'      => $narration,
                    'description'    => $item['posting_code'],
                    'debit_amount'   => $type === 'debit' ? $amount : 0,
                    'credit_amount'  => $type === 'credit' ? $amount : 0,
                    'status'         => 'approved',
                    'type'           => $type,
                    'link_type'      => 'GL',
                    'link_id'        => $glAccounts[$item['account_ref']],
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ];
            }
        }

        // 🔹 4. Final validation before DB
        if (round($totalDebit, 2) !== round($totalCredit, 2)) {
            $balanceErrors[] = "Total debit ({$totalDebit}) does not equal total credit ({$totalCredit}).";
        }

        if (!empty($validationErrors) || !empty($balanceErrors)) {

            // dd($balanceErrors, $validationErrors);
            return view('partials.validation_result', [
                'title' => 'Batch Posting Validation Result',
                'balanceMismatch' => [
                    'balanceErrors' => $balanceErrors,
                    'rowErrors' => $validationErrors,
                ],
            ]);
        }

        // dd($journalPayload, $savingsPayload);
        // 🔹 5. Database inserts
        DB::beginTransaction();

        try {
            if (!empty($savingsPayload)) {
                foreach ($savingsPayload as $tx) {
                    $savings = \App\Models\Savings::where('account_number', $tx['account_number'])->first();
                    if (!$savings) {
                        continue;
                    }

                    $savingsEvents[] = [
                        'borrower_id' => $savings->borrower_id,
                        'savings_id' => $savings->id,
                        'direction' => $tx['transaction_type'] === 'credit' ? 'credit' : 'debit',
                        'amount' => $tx['amount'],
                        'transaction_date' => $journalDate,
                        'transaction_time' => $journalTime,
                        'narration' => $tx['description'],
                        'description' => $tx['description'],
                        'reference' => $tx['batch_ref'],
                        'company_id' => $savings->company_id,
                        'branch_id' => $savings->branch_id,
                        'link_id' => $savings->id,
                        'link_type' => 'savings',
                        'skip_second_leg' => true,
                        'apply_holds' => $tx['transaction_type'] === 'credit',
                        'skip_savings_update' => false,
                        'status' => 'approved',
                        'posted_by_user_id' => $postedByUserId,
                        'posted_by_name' => $postedByName,
                        'staff_id' => $postedByUserId,
                    ];
                }
            }

            if (!empty($savingsEvents) || !empty($journalPayload)) {
                app(SavingsLedgerService::class)->postBatchWithExternalRows(
                    $savingsEvents,
                    $journalPayload,
                    [
                        'batch_ref' => $requestBatchRef,
                        'now' => $now->toDateTimeString(),
                    ]
                );
            }

            DB::commit();

            return redirect('/accounting/dea/journal/manual_journal/view_journal_entries')
                ->with('success', 'Batch journal posted successfully.');
        } catch (\Throwable $e) {
            DB::rollBack();
            \Log::error('Batch journal posting failed: ' . $e->getMessage());
            // return back()->withErrors(['Database error: ' . $e->getMessage()]);
            return redirect('/accounting/dea/journal/manual_journal/view_journal_entries')
                ->with('error', 'Batch journal posting failed.');
        }
    }


    function batch_customer_posting_old(Request $request)
    {
        // Keep legacy endpoint for backward compatibility but execute the hardened flow.
        return $this->batch_customer_posting($request);

        if ($request->isMethod('post')) {
            $validator = Validator::make(
                $request->all(),
                [
                    'journal_date' => 'required',
                ],
                [
                    'journal_date.required' => 'Journal Date is required',
                ]
            );

            if ($validator->fails()) {
                return redirect()->back()->withErrors($validator)->withInput();
            }

            // dd($request->all());

            $default_narration = $request->journal_default_narration == 'on';

            $journals = [];
            $tax_rate = 'tax rate';
            $debit_amount = 'debit amount';
            $credit_amount = 'credit amount';

            $grouping = 0;
            $descriptions = [];
            // dd($request->journal_date);
            $journalDate = Carbon::createFromFormat('Y-m-d', $request->journal_date)->format('Y-m-d');
            if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $request->journal_date)) {
                $journalTime = Carbon::createFromFormat('Y-m-d H:i:s', $request->journal_date)->format('H:i:s');
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $request->journal_date)) {
                $journalTime = '00:00:00'; // Default time if only date is provided
            } else {
                $journalTime = null; // Or handle error
            }

            DB::beginTransaction();
            $data_table = $request->entries;
            // dd($request->all(), $data_table);


            foreach ($data_table as $key => $item) {
                dd($item);
                if (
                    ($item['debit'] != "" || $item['credit'] != "")
                ) {
                    if (isset($descriptions[$item['description']])) {
                        $grouping = $descriptions[$item['description']];
                    } else {
                        $grouping = rand(1000, 9999);
                        $descriptions[$item['description']] = $grouping;
                    }

                    $type = ($item['debit'] == '' || $item['debit'] == null) ? 'credit' : 'debit';

                    $narration =  ($item['description'] == '' && $request->journal_narration != '')  ? $request->journal_narration : $item['description'];

                    $journals[] = [
                        'company_id' => auth()->user()->company_id ?? null,
                        'branch_id' => auth()->user()->branch_id ?? null,
                        'coa_id' => isset($item['account_ref']) ? $item['account_ref'] : 0,
                        'narration' => $narration,
                        'description' => $narration,
                        'journal_date' => $journalDate,
                        'batch_ref' => $grouping,
                        'tax_rate' => isset($item['tax_rate']) && $item['tax_rate'] != '' ? $item['tax_rate'] : 0,
                        'debit_amount' => $item['debit'] === "" ? 0 : intval($item['debit']),
                        'credit_amount' => $item['credit'] === "" ? 0 : intval($item['credit']),
                        'status' => 'approved',
                        'type' => $type,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }


            if (count($journals) > 0) {
                // Journal::insert($journals);
                app(GeneralLedgerService::class)->post($journals);
            }

            // --- Customer posting logic ---

            foreach ($data_table as $key => $item) {
                if (isset($item['account_type']) && $item['account_type'] == 'customer') {
                    $account_number = $item['account_ref'] ?? null;
                    if (!$account_number) continue;

                    $savings = \App\Models\Savings::where('account_number', $account_number)->first();
                    if (!$savings) continue;

                    $amount = $item['debit'] !== "" ? floatval($item['debit']) : floatval($item['credit']);
                    $transaction_type = $item['debit'] !== "" ? 'debit' : 'credit';

                    // Post to savings_transactions
                    $savingsTransaction = new \App\Models\SavingsTransaction();
                    $savingsTransaction->borrower_id = $savings->borrower_id;
                    $savingsTransaction->savings_id = $savings->id;
                    $savingsTransaction->transaction_date = $journalDate;
                    $savingsTransaction->transaction_time = $journalTime;
                    $savingsTransaction->transaction_type = $transaction_type;
                    $savingsTransaction->transaction_amount = $amount;
                    $savingsTransaction->transaction_description = $item['description'] ?? '';
                    $savingsTransaction->status_id = 'successful';
                    $savingsTransaction->created_at = now();
                    $savingsTransaction->updated_at = now();
                    $savingsTransaction->save();

                    // Update balances
                    if ($transaction_type === 'credit') {
                        $savings->available_balance += $amount;
                        $savings->ledger_balance += $amount;
                    } else {
                        $savings->available_balance -= $amount;
                        $savings->ledger_balance -= $amount;
                    }
                    $savings->save();
                }
            }

            // dd(DB::commit());
            DB::commit();

            return redirect('/accounting/dea/journal/manual_journal/view_journal_entries')->with("success", "Journals added successfully");
        }

        return view('accounting.batch_customer_posting');
    }


    public function searchJournal(Request $request)
    {
        $query = Journal::selectRaw('
        description,
        MAX(narration) as narration,
        MAX(branch_id) as branch_id,
        MAX(journal_date) as journal_date,
        SUM(debit_amount) as debit_amount,
        SUM(credit_amount) as credit_amount
    ')
            ->groupBy('description');

        if ($request->filled('search_box_from_date')) {
            $from_date = $request->search_box_from_date;
            if ($request->filled('search_box_to_date')) {
                $to_date = $request->search_box_to_date;
                $query->whereBetween('journal_date', [$from_date, $to_date]);
            } else {
                $query->where('journal_date', '>=', $from_date);
            }
        }

        if ($request->filled('journal_narration')) {
            $query->where('narration', 'like', '%' . $request->journal_narration . '%');
        }

        if ($request->filled('search_box_from_amount')) {
            $from_amount = $request->search_box_from_amount;
            if ($request->filled('search_box_to_amount')) {
                $to_amount = $request->search_box_to_amount;
                $query->whereBetween('credit_amount', [$from_amount, $to_amount])
                    ->orWhereBetween('debit_amount', [$from_amount, $to_amount]);
            } else {
                $query->where('credit_amount', '>=', $from_amount)
                    ->orWhere('debit_amount', '>=', $from_amount);
            }
        }

        // Apply ordering manually
        $journals = $query->orderBy('journal_date', 'desc')->paginate(20);




        // dd($request->all(), $journals);

        $data = [
            'journals' => $journals,
            "filterMode" => true,
        ];

        return view('accounting.view_manual_journal', $data);
    }

    public function searchChartOfAccount(Request $request)
    {
        $query = ChartOfAccount::query();


        if ($request->filled('coa_code')) {
            $code = $request->coa_code;
            $query->where('code', $code);
        }


        if ($request->filled('coa_name')) {
            $query->where('name', $request->coa_name);
        }

        if ($request->filled('coa_type')) {
            $coa_type = $request->coa_type;
            $query->whereIn('type',  $coa_type);
        }


        $coas = $query->latest()->paginate(10);
        $groups = AccountTypeMain::with(['account_types'])->get();

        $data = [
            'coas' => $coas,
            'groups' => $groups,
            "filterMode" => true,
        ];

        return view('accounting.view_chart_of_accounts', $data);
    }


    public function batch_upload_posting(Request $request)
    {
        if ($request->isMethod('post')) {
            $action = strtolower((string) $request->input('batch_action', 'preview'));

            if ($action === 'preview') {
                $request->validate([
                    'batch_file' => 'required|file|mimetypes:text/plain,text/csv,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
                ]);

                $file = $request->file('batch_file');

                try {
                    $parsed = $this->parseBatchUploadSpreadsheet($file->getPathname(), $file->getClientOriginalExtension());
                } catch (\Throwable $e) {
                    return back()->with('error', 'Unable to read file for preview: ' . $e->getMessage());
                }

                $headers = $parsed['headers'];
                $rows = $parsed['rows'];
                $validation = $this->validateBatchUploadRows($rows, $headers, (int) auth()->user()->company_id);

                if (!empty($validation['missingRecords']) || !empty($validation['otherIssues'])) {
                    return view('partials.validation_result', [
                        'title' => 'Batch Posting File Validation Result',
                        'missingRecords' => $validation['missingRecords'],
                        'otherIssues' => $validation['otherIssues'],
                    ]);
                }

                $existingPreview = session('batch_upload_preview');
                if (!empty($existingPreview['path'])) {
                    Storage::disk('local')->delete($existingPreview['path']);
                }

                $extension = strtolower((string) $file->getClientOriginalExtension()) ?: 'csv';
                $previewToken = uniqid('batch_preview_', true);
                $storedPath = $file->storeAs('tmp/batch_upload_previews', $previewToken . '.' . $extension, 'local');

                $previewRows = $this->buildBatchUploadPreviewRows($rows, $headers, 200, (int) auth()->user()->company_id);
                session([
                    'batch_upload_preview' => [
                        'token' => $previewToken,
                        'path' => $storedPath,
                        'original_name' => $file->getClientOriginalName(),
                        'extension' => $extension,
                        'headers' => array_values($headers),
                        'row_count' => count($rows),
                        'total_debit' => $validation['totalDebit'],
                        'total_credit' => $validation['totalCredit'],
                        'preview_rows' => $previewRows,
                    ],
                ]);

                return back()->with('success', 'Preview generated successfully. Review and click Submit to post.');
            }

            if ($action === 'submit') {
                $preview = session('batch_upload_preview');
                if (empty($preview['path']) || !Storage::disk('local')->exists($preview['path'])) {
                    return back()->with('error', 'Preview expired or missing. Please upload and preview the file again.');
                }

                $absolutePath = Storage::disk('local')->path($preview['path']);
                try {
                    $parsed = $this->parseBatchUploadSpreadsheet($absolutePath, (string) ($preview['extension'] ?? ''));
                } catch (\Throwable $e) {
                    return back()->with('error', 'Failed to re-read preview file for posting: ' . $e->getMessage());
                }

                $headers = $parsed['headers'];
                $rows = $parsed['rows'];
                $validation = $this->validateBatchUploadRows($rows, $headers, (int) auth()->user()->company_id);
                if (!empty($validation['missingRecords']) || !empty($validation['otherIssues'])) {
                    return view('partials.validation_result', [
                        'title' => 'Batch Posting File Validation Result',
                        'missingRecords' => $validation['missingRecords'],
                        'otherIssues' => $validation['otherIssues'],
                    ]);
                }

                try {
                    $result = $this->processBatchPostingSynchronously($rows, $headers, auth()->user());
                } catch (\Throwable $e) {
                    \Log::error('Batch upload posting failed', [
                        'message' => $e->getMessage(),
                        'file' => $e->getFile(),
                        'line' => $e->getLine(),
                    ]);

                    return back()->with('error', 'Batch posting failed: ' . $e->getMessage());
                }

                $originalName = $preview['original_name'] ?? null;
                Storage::disk('local')->delete($preview['path']);
                session()->forget('batch_upload_preview');

                return back()
                    ->with('success', 'Batch posting completed successfully.')
                    ->with('posting_result', array_merge($result, ['original_name' => $originalName]));
            }

            return back()->with('error', 'Unknown action supplied.');
        }

        $company = Company::find(auth()->user()?->company_id);
        $businessDate = $company?->business_date ?? now()->toDateString();
        $batchItems = Journal::where('status', 'pending')->get();
        $preview = session('batch_upload_preview');
        $previewMeta = null;
        $previewRows = [];
        if (!empty($preview) && !empty($preview['path']) && Storage::disk('local')->exists($preview['path'])) {
            $previewMeta = [
                'original_name' => $preview['original_name'] ?? null,
                'row_count' => (int) ($preview['row_count'] ?? 0),
                'total_debit' => (float) ($preview['total_debit'] ?? 0),
                'total_credit' => (float) ($preview['total_credit'] ?? 0),
            ];
            $previewRows = $preview['preview_rows'] ?? [];
        } else {
            session()->forget('batch_upload_preview');
        }

        return view('accounting.batch_upload_posting', compact('batchItems', 'businessDate', 'previewMeta', 'previewRows'));
    }

    private function parseBatchUploadSpreadsheet(string $path, string $extension = ''): array
    {
        $ext = strtolower(trim($extension));
        if ($ext === '') {
            $ext = strtolower((string) pathinfo($path, PATHINFO_EXTENSION));
        }

        if ($ext === 'csv' || $ext === 'txt') {
            $reader = new \PhpOffice\PhpSpreadsheet\Reader\Csv();
            $reader->setReadDataOnly(true);
        } elseif ($ext === 'xls') {
            $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xls();
            $reader->setReadDataOnly(true);
        } else {
            $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
            $reader->setReadDataOnly(true);
        }

        $spreadsheet = $reader->load($path);
        $sheet = $spreadsheet->getActiveSheet();
        $rawRows = $sheet->toArray(null, true, true, false);

        if (empty($rawRows)) {
            return ['headers' => [], 'rows' => []];
        }

        $headerRow = array_map(static fn($value) => trim((string) $value), array_values($rawRows[0] ?? []));
        // Accept "INSTRUMENT CODE" as an alias for "INSTRUMENT NO"
        $headerRow = array_map(static fn($h) => strtoupper($h) === 'INSTRUMENT CODE' ? 'INSTRUMENT NO' : $h, $headerRow);
        $rows = array_slice($rawRows, 1);
        $rows = array_values(array_filter($rows, function ($row) {
            foreach ((array) $row as $cell) {
                if (trim((string) $cell) !== '') {
                    return true;
                }
            }
            return false;
        }));

        return ['headers' => $headerRow, 'rows' => $rows];
    }

    private function validateBatchUploadRows(array $rows, array $headers, int $companyId = 0): array
    {
        $requiredHeaders = [
            'ACCOUNT NO',
            'BRANCH CODE',
            'DEBIT',
            'CREDIT',
            'POSTING CODE',
            'NARRATION',
            'INSTRUMENT NO'
        ];

        $otherIssues = [];
        $missingRecords = [];

        foreach ($requiredHeaders as $col) {
            if (!in_array($col, $headers, true)) {
                $otherIssues[] = "Missing required column: {$col}";
            }
        }

        if (!empty($otherIssues)) {
            return [
                'missingRecords' => $missingRecords,
                'otherIssues' => $otherIssues,
                'totalDebit' => 0,
                'totalCredit' => 0,
            ];
        }

        $accountNoKey   = array_search('ACCOUNT NO',   $headers, true);
        $debitKey       = array_search('DEBIT',        $headers, true);
        $creditKey      = array_search('CREDIT',       $headers, true);
        $instrumentNoKey = array_search('INSTRUMENT NO', $headers, true);

        // Idempotency check: collect all distinct non-empty instrument numbers and
        // reject the upload if any have already been posted for this company.
        if ($companyId && $instrumentNoKey !== false) {
            $instrumentNos = [];
            foreach ($rows as $row) {
                $val = trim((string) ($row[$instrumentNoKey] ?? ''));
                if ($val !== '') {
                    $instrumentNos[] = $val;
                }
            }
            $instrumentNos = array_unique($instrumentNos);

            if (!empty($instrumentNos)) {
                $alreadyInJournals = DB::table('journals')
                    ->where('company_id', $companyId)
                    ->whereIn('instrument_no', $instrumentNos)
                    ->pluck('instrument_no')
                    ->unique()
                    ->values()
                    ->all();

                $alreadyInSavings = DB::table('savings_transactions')
                    ->where('company_id', $companyId)
                    ->whereIn('instrument_no', $instrumentNos)
                    ->pluck('instrument_no')
                    ->unique()
                    ->values()
                    ->all();

                $duplicates = array_unique(array_merge($alreadyInJournals, $alreadyInSavings));

                if (!empty($duplicates)) {
                    $otherIssues[] = 'This batch has already been posted. Duplicate INSTRUMENT NO(s): ' . implode(', ', $duplicates);
                }
            }
        }

        $maxRows = (int) config('posting.batch_upload_max_rows', 3600);
        if (count($rows) > $maxRows) {
            $otherIssues[] = "You cannot upload more than {$maxRows} records at once. Found: " . count($rows);
        }

        $missingAccounts = [];
        $rowIndex = 1;
        $totalDebit = 0.0;
        $totalCredit = 0.0;

        foreach ($rows as $row) {
            $rowIndex++;
            try {
                $accountNo = trim((string) ($row[$accountNoKey] ?? ''));
                $debit = (float) str_replace(',', '', (string) ($row[$debitKey] ?? 0));
                $credit = (float) str_replace(',', '', (string) ($row[$creditKey] ?? 0));

                $totalDebit += $debit;
                $totalCredit += $credit;

                if ($debit < 0 && $credit == 0) {
                    $missingRecords[] = [
                        'row' => $rowIndex,
                        'missing_fields' => ['DEBIT or CREDIT must be greater than 0']
                    ];
                }

                if ($accountNo) {
                    if (strlen($accountNo) == 10) {
                        $exists = Savings::where('nuban', $accountNo)->exists();
                        if (!$exists) {
                            $missingAccounts[] = $accountNo . " (NUBAN)";
                        }
                    } else {
                        $exists = ChartOfAccount::where('code', $accountNo)->exists();
                        if (!$exists) {
                            $missingAccounts[] = $accountNo . " (GL)";
                        }
                    }
                } else {
                    $missingRecords[] = [
                        'row' => $rowIndex,
                        'missing_fields' => ['ACCOUNT NO is required']
                    ];
                }
            } catch (\Throwable $e) {
                $otherIssues[] = "No headers in file: Error processing row {$rowIndex}: " . $e->getMessage();
            }
        }

        if (!empty($missingAccounts)) {
            $otherIssues[] = "The following Account Nos do not exist: " . implode(', ', $missingAccounts);
        }

        if (abs(round($totalDebit, 2) - round($totalCredit, 2)) > 0.15) {
            // existing behavior intentionally unchanged
        }

        return [
            'missingRecords' => $missingRecords,
            'otherIssues' => $otherIssues,
            'totalDebit' => round($totalDebit, 2),
            'totalCredit' => round($totalCredit, 2),
        ];
    }

    private function buildBatchUploadPreviewRows(array $rows, array $headers, int $limit = 200, int $companyId = 0): array
    {
        $accountNoKey   = array_search('ACCOUNT NO',   $headers, true);
        $debitKey       = array_search('DEBIT',        $headers, true);
        $creditKey      = array_search('CREDIT',       $headers, true);
        $postingCodeKey = array_search('POSTING CODE', $headers, true);
        $narrationKey   = array_search('NARRATION',    $headers, true);
        $instrumentNoKey = array_search('INSTRUMENT NO', $headers, true);

        // Collect all account numbers first so we can bulk-resolve names.
        $allAccountNos = [];
        foreach (array_slice($rows, 0, $limit) as $row) {
            $no = trim((string) ($row[$accountNoKey] ?? ''));
            if ($no !== '') {
                $allAccountNos[] = $no;
            }
        }
        $allAccountNos = array_unique($allAccountNos);

        $glCodes      = array_filter($allAccountNos, fn($n) => strlen($n) !== 10);
        $savingsNos   = array_filter($allAccountNos, fn($n) => strlen($n) === 10);

        $glNames = [];
        if (!empty($glCodes)) {
            $q = ChartOfAccount::whereIn('code', $glCodes);
            if ($companyId) {
                $q->where('company_id', $companyId);
            }
            $q->get(['code', 'name'])->each(function ($gl) use (&$glNames) {
                $glNames[$gl->code] = $gl->name;
            });
        }

        $savingsNames    = [];
        $savingsBalances = [];
        if (!empty($savingsNos)) {
            $q = Savings::where(function ($query) use ($savingsNos) {
                $query->whereIn('account_number', $savingsNos)
                      ->orWhereIn('nuban', $savingsNos);
            });
            if ($companyId) {
                $q->where('company_id', $companyId);
            }
            $q->get(['account_number', 'nuban', 'account_name', 'available_balance'])->each(function ($s) use (&$savingsNames, &$savingsBalances) {
                $name = $s->account_name ?? '';
                $bal  = $s->available_balance;
                if ($s->account_number) {
                    $savingsNames[$s->account_number]    = $name;
                    $savingsBalances[$s->account_number] = $bal;
                }
                if ($s->nuban) {
                    $savingsNames[$s->nuban]    = $name;
                    $savingsBalances[$s->nuban] = $bal;
                }
            });
        }

        $previewRows = [];
        $counter = 0;
        foreach ($rows as $row) {
            $counter++;
            if ($counter > $limit) {
                break;
            }
            $accountNo        = trim((string) ($row[$accountNoKey] ?? ''));
            $accountName      = $savingsNames[$accountNo] ?? $glNames[$accountNo] ?? '';
            $isCustomer       = isset($savingsBalances[$accountNo]);
            $availableBalance = $isCustomer ? $savingsBalances[$accountNo] : null;

            $previewRows[] = [
                'row_no'            => $counter + 1,
                'account_no'        => $accountNo,
                'account_name'      => $accountName,
                'debit'             => (float) str_replace(',', '', (string) ($row[$debitKey] ?? 0)),
                'credit'            => (float) str_replace(',', '', (string) ($row[$creditKey] ?? 0)),
                'posting_code'      => trim((string) ($row[$postingCodeKey] ?? '')),
                'narration'         => trim((string) ($row[$narrationKey] ?? '')),
                'instrument_no'     => trim((string) ($row[$instrumentNoKey] ?? '')),
                'available_balance' => $availableBalance,
            ];
        }

        return $previewRows;
    }

    private function processBatchPostingSynchronously(array $rows, array $headers, $user): array
    {
        $companyId = (int) $user->company_id;
        if (empty($rows)) {
            throw new \RuntimeException('Uploaded file is empty or missing data rows.');
        }

        $accountNoKey = array_search('ACCOUNT NO', $headers);
        $debitKey = array_search('DEBIT', $headers);
        $creditKey = array_search('CREDIT', $headers);
        $postingCodeKey = array_search('POSTING CODE', $headers);
        $narrationKey = array_search('NARRATION', $headers);
        $instrumentNoKey = array_search('INSTRUMENT NO', $headers);

        $accountNos = [];
        foreach ($rows as $row) {
            $accountNos[] = trim((string) ($row[$accountNoKey] ?? ''));
        }

        $savingsAccountNos = [];
        $glCodes = [];
        foreach ($accountNos as $accountNo) {
            if ($accountNo === '') {
                continue;
            }
            if (strlen($accountNo) === 10) {
                $savingsAccountNos[] = $accountNo;
            } else {
                $glCodes[] = $accountNo;
            }
        }

        $glByCode = ChartOfAccount::whereIn('code', array_unique($glCodes))
            ->where('company_id', $companyId)
            ->get(['id', 'code', 'company_id', 'branch_id', 'name'])
            ->keyBy('code');

        $savingsRows = Savings::with(['borrower:id,first_name,last_name'])
            ->where('company_id', $companyId)
            ->where(function ($query) use ($savingsAccountNos) {
                $query->whereIn('account_number', array_unique($savingsAccountNos))
                    ->orWhereIn('nuban', array_unique($savingsAccountNos));
            })
            ->get([
                'id',
                'borrower_id',
                'account_number',
                'account_name',
                'nuban',
                'company_id',
                'branch_id',
            ]);

        $savingsByAccount = [];
        foreach ($savingsRows as $savingsRow) {
            $savingsByAccount[$savingsRow->account_number] = $savingsRow;
            if (!empty($savingsRow->nuban)) {
                $savingsByAccount[$savingsRow->nuban] = $savingsRow;
            }
        }

        $totalDebit = 0.0;
        $totalCredit = 0.0;
        $invalidAccounts = [];
        $rowCount = 0;

        foreach ($rows as $row) {
            $rowCount++;
            $accountNo = trim((string) ($row[$accountNoKey] ?? ''));
            $debit = (float) str_replace(',', '', (string) ($row[$debitKey] ?? 0));
            $credit = (float) str_replace(',', '', (string) ($row[$creditKey] ?? 0));

            $totalDebit += $debit;
            $totalCredit += $credit;

            $isSavings = strlen($accountNo) === 10;
            if ($isSavings) {
                if (!isset($savingsByAccount[$accountNo])) {
                    $invalidAccounts[] = "Row {$rowCount}: {$accountNo} (Invalid Savings Account)";
                }
            } else {
                if (!$glByCode->has($accountNo)) {
                    $invalidAccounts[] = "Row {$rowCount}: {$accountNo} (Invalid GL Code)";
                }
            }
        }

        if (abs($totalDebit - $totalCredit) > 0.01) {
            throw new \RuntimeException("File is not balanced. Total Debit: {$totalDebit}, Total Credit: {$totalCredit}.");
        }

        if (!empty($invalidAccounts)) {
            throw new \RuntimeException('Invalid account numbers detected: ' . implode('; ', $invalidAccounts));
        }

        // Final idempotency guard inside the processor — catches race conditions where
        // two submits pass the validator at the same time.
        $allInstrumentNos = [];
        foreach ($rows as $row) {
            $val = trim((string) ($row[$instrumentNoKey] ?? ''));
            if ($val !== '') {
                $allInstrumentNos[] = $val;
            }
        }
        $allInstrumentNos = array_unique($allInstrumentNos);

        if (!empty($allInstrumentNos)) {
            $duplicateInJournals = DB::table('journals')
                ->where('company_id', $companyId)
                ->whereIn('instrument_no', $allInstrumentNos)
                ->value('instrument_no');

            $duplicateInSavings = DB::table('savings_transactions')
                ->where('company_id', $companyId)
                ->whereIn('instrument_no', $allInstrumentNos)
                ->value('instrument_no');

            $firstDuplicate = $duplicateInJournals ?? $duplicateInSavings;
            if ($firstDuplicate) {
                throw new \RuntimeException("Duplicate batch rejected. INSTRUMENT NO '{$firstDuplicate}' has already been posted.");
            }
        }

        $batchRef = uniqid();
        $glJournalRows = [];
        $savingsEvents = [];
        $postedByUserId = $user->id;
        $postedByName = trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? ''));
        $postedByName = $postedByName !== '' ? $postedByName : ($user->name ?? null);

        foreach ($rows as $row) {
            $accountNo = trim((string) ($row[$accountNoKey] ?? ''));
            $debit = (float) str_replace(',', '', (string) ($row[$debitKey] ?? 0));
            $credit = (float) str_replace(',', '', (string) ($row[$creditKey] ?? 0));
            $postingCode = trim((string) ($row[$postingCodeKey] ?? ''));
            $instrumentNo = trim((string) ($row[$instrumentNoKey] ?? ''));
            $rowNarration = trim((string) ($row[$narrationKey] ?? ''));

            $amount = $debit > 0 ? $debit : $credit;
            $isGl = $glByCode->get($accountNo);
            $savings = $savingsByAccount[$accountNo] ?? null;

            if ($savings) {
                $borrowerName = trim((string) (($savings->borrower->first_name ?? '') . ' ' . ($savings->borrower->last_name ?? '')));
                $name = $savings->account_name ?: ($borrowerName !== '' ? $borrowerName : 'N/A');
                $narration = mb_substr("{$batchRef} / {$savings->account_number} / {$name} / {$rowNarration}", 0, 255);
            } else {
                $narration = mb_substr("{$batchRef} / " . ($isGl->name ?? '') . " / {$amount} / {$rowNarration}", 0, 255);
            }

            $nowTs = $journalDate = business_date($isGl ? $isGl->company_id : ($savings ? $savings->company_id : null));

            if ($isGl) {
                $glJournalRows[] = [
                    'coa_id' => $isGl->id,
                    'narration' => $narration,
                    'debit_amount' => $debit,
                    'credit_amount' => $credit,
                    'instrument_no' => $instrumentNo,
                    'description' => $postingCode,
                    'status' => 'approved',
                    'batch_ref' => $batchRef,
                    'link_id' => $isGl->id,
                    'link_type' => 'GL',
                    'company_id' => $isGl->company_id,
                    'branch_id' => $isGl->branch_id,
                    'journal_date' => $journalDate,
                    'created_at' => $nowTs,
                    'updated_at' => $nowTs,
                    'type' => $debit > 0 ? 'debit' : 'credit',
                    'posted_by_user_id' => $postedByUserId,
                    'posted_by_name' => $postedByName,
                ];
                continue;
            }

            if ($savings) {
                $today = business_date($savings->company_id);
                $savingsEvents[] = [
                    'borrower_id' => $savings->borrower_id,
                    'savings_id' => $savings->id,
                    'direction' => $debit > 0 ? 'debit' : 'credit',
                    'amount' => $amount,
                    'transaction_date' => $today,
                    'narration' => $narration,
                    'description' => $narration,
                    'reference' => $batchRef,
                    'company_id' => $savings->company_id,
                    'branch_id' => $savings->branch_id,
                    'link_id' => $savings->id,
                    'link_type' => 'savings',
                    'instrument_no' => $instrumentNo,
                    'skip_second_leg' => true,
                    'apply_holds' => $debit > 0 ? false : true,
                    'skip_savings_update' => false,
                    'status' => 'approved',
                    'posted_by_user_id' => $postedByUserId,
                    'posted_by_name' => $postedByName,
                    'staff_id' => $postedByUserId,
                ];
            }
        }

        DB::transaction(function () use ($savingsEvents, $glJournalRows, $batchRef) {
            if (!empty($glJournalRows) || !empty($savingsEvents)) {
                app(SavingsLedgerService::class)->postBatchWithExternalRows(
                    $savingsEvents,
                    $glJournalRows,
                    ['batch_ref' => $batchRef, 'now' => now()->toDateTimeString()]
                );
            }
        });

        $savingsCount = DB::table('savings_transactions')->where('reference', $batchRef)->count();
        $journalCount = DB::table('journals')->where('batch_ref', $batchRef)->count();

        return [
            'batch_ref' => $batchRef,
            'row_count' => count($rows),
            'total_debit' => round($totalDebit, 2),
            'total_credit' => round($totalCredit, 2),
            'gl_rows_prepared' => count($glJournalRows),
            'savings_events_prepared' => count($savingsEvents),
            'journals_created' => $journalCount,
            'savings_transactions_created' => $savingsCount,
            'status' => 'completed',
        ];
    }



    public function approve($batchRef)
    {
        DB::transaction(function () use ($batchRef) {
            $batchItems = Journal::where('batch_ref', $batchRef)
                ->where('status', 'pending')
                ->get();

            if ($batchItems->isEmpty()) {
                return;
            }

            //dont do this here
            // $savingsItems = $batchItems->where('link_type', 'savings')->groupBy('link_id');
            // $nowTs = now()->toDateTimeString();
            // $txRows = [];

            // foreach ($savingsItems as $savingsId => $items) {
            //     $savings = \App\Models\Savings::where('id', $savingsId)->lockForUpdate()->first();
            //     if (!$savings) {
            //         continue;
            //     }

            //     $available = (float) $savings->available_balance;
            //     $ledger = (float) $savings->ledger_balance;

            //     foreach ($items->sortBy('id') as $item) {
            //         $credit = (float) $item->credit_amount;
            //         $debit = (float) $item->debit_amount;
            //         $amount = $credit > 0 ? $credit : $debit;
            //         $type = $credit > 0 ? 'credit' : 'debit';

            //         if ($type === 'credit') {
            //             $available += $amount;
            //             $ledger = $available > 0 ? $available : 0.0;
            //         } else {
            //             $available -= $amount;
            //             $ledger = max(0.0, $ledger - $amount);
            //         }

            //         $txRows[] = [
            //             'borrower_id' => $savings->borrower_id,
            //             'savings_id' => $savings->id,
            //             'transaction_type' => $type,
            //             'transaction_amount' => $amount,
            //             'transaction_date' => $item->journal_date,
            //             'transaction_time' => date('H:i:s', strtotime($item->journal_date)),
            //             'transaction_description' => $item->narration,
            //             'credit' => $credit,
            //             'debit' => $debit,
            //             'reference' => $batchRef,
            //             'balance' => $available,
            //             'company_id' => $savings->company_id,
            //             'branch_id' => $savings->branch_id,
            //             'status_id' => 'successful',
            //             'created_at' => $nowTs,
            //             'updated_at' => $nowTs,
            //         ];
            //     }

            //     $savings->available_balance = $available;
            //     $savings->ledger_balance = max(0.0, $ledger);
            //     $savings->save();
            // }

            // if (!empty($txRows)) {
            //     \App\Models\SavingsTransaction::insert($txRows);
            // }

            Journal::where('batch_ref', $batchRef)
                ->where('status', 'pending')
                ->update(['status' => 'approved']);
        });

        return redirect()->back()->with('success', 'Batch approved successfully');
    }

    // 3. Reject Batch
    public function reject($batchRef)
    {
        DB::transaction(function () use ($batchRef) {
            $savingsTxs = \App\Models\SavingsTransaction::where('reference', $batchRef)->get();

            if ($savingsTxs->isNotEmpty()) {
                $grouped = $savingsTxs->groupBy('savings_id');
                foreach ($grouped as $savingsId => $transactions) {
                    $credit = (float) $transactions->sum('credit');
                    $debit = (float) $transactions->sum('debit');
                    $net = $credit - $debit;

                    $savings = \App\Models\Savings::where('id', $savingsId)->lockForUpdate()->first();
                    if ($savings) {
                        $newAvailable = (float) $savings->available_balance - $net;
                        $savings->available_balance = $newAvailable;
                        $savings->ledger_balance = max(0.0, $newAvailable);
                        $savings->save();
                    }
                }

                \App\Models\SavingsTransaction::where('reference', $batchRef)->delete();
            }

            Journal::where('batch_ref', $batchRef)
                ->where('status', 'pending')
                ->forceDelete();
        });

        return redirect()->back()->with('success', 'Batch rejected and entries deleted');
    }


    public function downloadCustomerBalancesCsv(Request $request)
    {
        $fileName = "customer_balances_" . now()->format('Y-m-d_His') . ".csv";

        $headers = [
            "Content-Type"        => "text/csv",
            "Content-Disposition" => "attachment; filename={$fileName}",
        ];

        $columns = [
            "Account Name",
            "Old Account Number",
            "NUBAN",
            "BVN",
            "Savings Product",
            "Ledger Balance",
            "Available Balance",
            "Branch",
            "Phone No.",
            "Status",
            "Date Opened",
            "Gender",
            "D.O.B.",
            "Address",
            "Email Address",
        ];

        $callback = function () use ($columns, $request) {

            $handle = fopen('php://output', 'w');

            // Write header row
            fputcsv($handle, $columns);

            $companyId = auth()->user()->company_id;
            $asOfDate = $request->input('end_date');
            if ($asOfDate) {
                $asOfDate = parseDate($asOfDate) ?? (function ($value) {
                    try {
                        return \Carbon\Carbon::parse($value)->toDateString();
                    } catch (\Throwable $e) {
                        return null;
                    }
                })($asOfDate);
            }

            // Stream rows using cursor() for low memory
            $query = DB::table('savings as c')
                ->leftJoin('savings_products as p', 'p.id', '=', 'c.savings_product_id')
                ->leftJoin('branches as b', 'b.id', '=', 'c.branch_id')
                ->leftJoin('borrowers as bo', 'bo.id', '=', 'c.borrower_id')
                ->when($asOfDate, function ($q) use ($asOfDate) {
                    $latestSdb = DB::table('savings_daily_balances')
                        ->select('savings_id', DB::raw('MAX(balance_date) as max_date'))
                        ->whereDate('balance_date', '<=', $asOfDate)
                        ->groupBy('savings_id');

                    $q->leftJoinSub($latestSdb, 'sdb_max', function ($join) {
                        $join->on('c.id', '=', 'sdb_max.savings_id');
                    })
                        ->leftJoin('savings_daily_balances as sdb', function ($join) {
                            $join->on('c.id', '=', 'sdb.savings_id')
                                ->on('sdb.balance_date', '=', 'sdb_max.max_date');
                        });
                })
                ->where('c.company_id', $companyId)
                ->when($asOfDate, function ($q) use ($asOfDate) {
                    $q->whereDate('c.created_at', '<=', $asOfDate);
                })
                ->when($request->filled('borrower_id'), function ($q) use ($request) {
                    $q->where('c.borrower_id', $request->borrower_id);
                })
                ->select([
                    'c.account_name',
                    'c.old_account_number as Account_Number',
                    'c.nuban',
                    'bo.bvn',
                    'p.product_name',
                    $asOfDate
                        ? DB::raw("COALESCE(sdb.ledger_balance, 0) as Ledger_Balance")
                        : DB::raw("c.ledger_balance as Ledger_Balance"),
                    $asOfDate
                        ? DB::raw("COALESCE(sdb.available_balance, 0) as Available_Balance")
                        : DB::raw("c.available_balance as Available_Balance"),
                    'b.branch_name',
                    'bo.phone',
                    'c.status',
                    'c.created_at',
                    'bo.gender',
                    'bo.dob',
                    'bo.address',
                    'bo.email',
                ])
                ->orderBy('c.id')   // ensures consistent chunking
                ->cursor();         // streams 1 row at a time

            $query->each(function ($row) use ($handle) {
                fputcsv($handle, (array) $row);
            });

            fclose($handle);
        };

        return new StreamedResponse($callback, 200, $headers);
    }

    public function globalTransactions(Request $request)
    {
        $companyId = auth()->user()->company_id ?? 0;
        $branches  = Branch::where('home_branch_id', $companyId)->orderBy('branch_name')->get();
        $channels  = ['admin', 'mobile', 'pos', 'whatsapp', 'system', 'web'];

        $query = DB::table('savings_transactions as st')
            ->where(fn ($q) => \App\Scopes\HideAbandonedTransactionsScope::exclude($q, 'st.status_id'))
            ->join('savings as s', 'st.savings_id', '=', 's.id')
            ->join('borrowers as b', 'st.borrower_id', '=', 'b.id')
            ->where('st.company_id', $companyId)
            ->whereNull('st.deleted_at')
            ->select([
                'st.id',
                'st.reference',
                'st.transaction_date',
                'st.transaction_time',
                'st.transaction_type',
                'st.transaction_amount',
                'st.transaction_description',
                'st.comment',
                'st.channel',
                'st.status_id',
                'st.debit',
                'st.credit',
                'st.balance',
                'st.staff_id',
                'st.receipt',
                'st.branch_id',
                DB::raw("COALESCE(s.account_number, s.old_account_number) as account_number"),
                DB::raw("CONCAT(b.first_name, ' ', b.last_name) as customer_name"),
            ]);

        if ($request->filled('from_date')) {
            $query->whereDate('st.transaction_date', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('st.transaction_date', '<=', $request->to_date);
        }
        if ($request->filled('channel')) {
            $query->where('st.channel', $request->channel);
        }
        if ($request->filled('type')) {
            $query->where('st.transaction_type', $request->type);
        }
        if ($request->filled('branch_id')) {
            $query->where('st.branch_id', $request->branch_id);
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('st.reference', 'like', "%{$s}%")
                  ->orWhere('s.account_number', 'like', "%{$s}%")
                  ->orWhere('s.old_account_number', 'like', "%{$s}%")
                  ->orWhere(DB::raw("CONCAT(b.first_name, ' ', b.last_name)"), 'like', "%{$s}%");
            });
        }

        $transactions = $query
            ->orderBy('st.transaction_date', 'desc')
            ->orderBy('st.id', 'desc')
            ->paginate(50)
            ->withQueryString();

        return view('transactions.global_transactions', compact('transactions', 'channels', 'branches'));
    }

    public function viewTransaction(Request $request)
    {
        $transactionId = $request->transaction_id;
        $companyId     = auth()->user()->company_id ?? 0;

        $transaction = DB::table('savings_transactions as st')
            ->where(fn ($q) => \App\Scopes\HideAbandonedTransactionsScope::exclude($q, 'st.status_id'))
            ->join('savings as s', 'st.savings_id', '=', 's.id')
            ->join('borrowers as b', 'st.borrower_id', '=', 'b.id')
            ->where('st.id', $transactionId)
            ->where('st.company_id', $companyId)
            ->whereNull('st.deleted_at')
            ->select([
                'st.*',
                DB::raw("COALESCE(s.account_number, s.old_account_number) as account_number"),
                's.available_balance as savings_available_balance',
                's.ledger_balance as savings_ledger_balance',
                'b.first_name',
                'b.last_name',
                'b.phone as borrower_phone',
                'b.email as borrower_email',
                'b.id as borrower_id_val',
            ])
            ->first();

        abort_if(!$transaction, 404);

        $journals = Journal::with('coa')
            ->where('link_id', $transactionId)
            ->where('link_type', 'savings')
            ->get();

        $embeddedJournals = [];
        if (!empty($transaction->data)) {
            $decoded = json_decode($transaction->data, true);
            $embeddedJournals = $decoded['journal_entries'] ?? [];
        }

        $holds = collect();
        if (!empty($transaction->receipt)) {
            $holds = Repayment::where('receipt', $transaction->receipt)->get();
        }

        return view('transactions.view_transaction', compact('transaction', 'journals', 'embeddedJournals', 'holds'));
    }
}
