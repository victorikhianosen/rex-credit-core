<?php

namespace App\Http\Controllers;

use App\Services\AuditLogService;
use App\Jobs\ProcessSavingsCsvJob;
use App\Jobs\ProcessSavingsTransactionCsvJob;
use App\Models\BankAccount;
use App\Models\Borrower;
use App\Models\BusinessApplication;
use App\Models\Branch;
use App\Models\CashSource;
use App\Models\CashSourceTransfer;
use App\Models\ChartOfAccount;
use App\Models\LoanOfficer;
use App\Models\Loan;
use App\Models\FixedDeposit;
use App\Models\Savings;
use App\Models\SavingsProduct;
use App\Models\SavingsProductFee;
use App\Models\SavingsStatus;
use App\Models\SavingsTransaction;
use App\Services\SavingsStatementService;
use App\Models\SavingsTransactionType;
use App\Models\CustomFieldValue;
use App\Models\CustomField;
use App\Models\InterestAccrualDetails;
use App\Models\Staff;
use App\Models\Teller;
use App\Models\AccountGlMapping;
use App\Models\LoanFeesValue;
use App\Models\LoanFee;
use App\Models\LoanAccountTransaction;
use App\Models\Journal;
use App\Models\User;
use App\Models\Company;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use PDO;
use Symfony\Component\Uid\NilUlid;
use App\Services\ChartOfAccountService;
use DateTime;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use League\Csv\Reader;
use App\Services\SavingsAccountService;
use App\Services\SavingsLedgerService;
use App\Services\VirtualAccounts\Adapters\RexAppAdapter;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class SavingsController extends Controller
{

    public function bulk_import_savings_transactions(Request $request)
    {

        if ($request->isMethod('post')) {

            // Validate the uploaded file
            $request->validate([
                'csv_file' => 'required|mimes:csv,txt|max:2048', // Ensure file is CSV or TXT and within size limits
            ]);

            try {
                // Get the uploaded file
                $file = $request->file('csv_file');

                // Generate a unique name for the file
                $fileName = time() . '_' . $file->getClientOriginalName();

                // Define the storage path in the public folder (e.g., public/transactions/)
                $folderPath = 'transactions';

                // Store the file in the public folder
                $file->move(public_path($folderPath), $fileName);

                // Generate the file path
                $filePath = $folderPath . '/' . $fileName;

                // Generate a batch reference
                $batchRef = uniqid('batch_', true);

                // Save the file path into the `batches` table
                DB::table('batches')->insert([
                    'batch_ref' => $batchRef,
                    'file_path' => $filePath, // Save the file path
                    'status' => 'pending', // Initial status
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                // Redirect back with a success message
                return redirect()->back()->with('success', 'File uploaded and batch created successfully!');
            } catch (\Exception $e) {
                // Handle any errors
                return redirect()->back()->with('error', 'Error uploading file: ' . $e->getMessage());
            }
        }

        return view('accounting.entries_details.bulk_import_savings_transactions');
    }


    public function viewReceipt(Request $request)
    {
        $transactionId = $request->query('transaction_id');

        // Fetch the transaction details
        $transaction = SavingsTransaction::with('savings')
            ->where('id', $transactionId)
            ->firstOrFail();

        // Parse transaction_date and transaction_time
        $transaction->transaction_date = Carbon::parse($transaction->transaction_date);
        $transaction->transaction_time = Carbon::parse($transaction->transaction_time);

        return view('pdf.savings_transaction_receipt', compact('transaction'));
    }

    // Generate the transaction receipt as PDF
    public function generateReceiptPDF(Request $request)
    {
        $transactionId = $request->query('transaction_id');

        // Fetch the transaction details
        $transaction = SavingsTransaction::with('savings')
            ->where('id', $transactionId)
            ->first();

        // Parse transaction_date and transaction_time
        $transaction->transaction_date = Carbon::parse($transaction->transaction_date);
        $transaction->transaction_time = Carbon::parse($transaction->transaction_time);

        // Load the receipt view into PDF
        $pdf = PDF::loadView('pdf.savings_transaction_receipt_pdf', compact('transaction'));

        // Return the PDF as a download
        return $pdf->download("Transaction_Receipt_{$transactionId}.pdf");
    }

    public function viewSavingsTransactionJournalEntries(Request $request)
    {
        $transactionId = $request->query('transaction_id');

        $transaction = SavingsTransaction::with('savings')
            ->where('id', $transactionId)
            ->firstOrFail();

        $companyId = auth()->user()->company_id;

        $baseQuery = DB::table('journals as j')
            ->leftJoin('chart_of_accounts as coa', 'coa.id', '=', 'j.coa_id')
            ->select(
                'j.id',
                'j.batch_ref',
                'j.narration',
                'j.journal_date',
                'j.type',
                'j.debit_amount',
                'j.credit_amount',
                'coa.name as gl_name',
                'coa.code as gl_code'
            )
            ->where('j.company_id', $companyId);

        $entries = collect();
        $matchMode = null;

        // batch_ref is the authoritative source — it queries the real journals
        // table directly, so it always reflects every leg actually posted in the
        // batch. Tried first, ahead of the embedded tx_data snapshot below, which
        // for a multi-event postBatch() call (e.g. an internal transfer posted as
        // two skip_second_leg events sharing one batch) only ever captures the
        // one leg generated for that specific event, not its sibling's.
        if (!empty($transaction->reference)) {
            $entries = (clone $baseQuery)
                ->where('j.batch_ref', $transaction->reference)
                ->orderBy('j.id')
                ->get();

            if ($entries->isNotEmpty()) {
                $matchMode = 'batch_ref';
            }
        }

        if ($entries->isEmpty()) {
            $txData = [];
            if (!empty($transaction->data)) {
                $decoded = json_decode($transaction->data, true);
                if (is_array($decoded)) {
                    $txData = $decoded;
                }
            }

            $embeddedEntries = collect($txData['journal_entries'] ?? [])
                ->filter(function ($row) {
                    return is_array($row) && !empty($row['coa_id']);
                })
                ->values();

            if ($embeddedEntries->isNotEmpty()) {
                $coaById = ChartOfAccount::whereIn('id', $embeddedEntries->pluck('coa_id')->map(fn($id) => (int)$id)->unique()->values()->all())
                    ->get(['id', 'name', 'code'])
                    ->keyBy('id');

                $entries = $embeddedEntries->map(function ($row) use ($coaById) {
                    $coaId = (int)($row['coa_id'] ?? 0);
                    $coa = $coaById->get($coaId);
                    return (object) [
                        'id' => null,
                        'batch_ref' => $row['batch_ref'] ?? null,
                        'narration' => $row['narration'] ?? null,
                        'journal_date' => $row['journal_date'] ?? null,
                        'type' => $row['type'] ?? null,
                        'debit_amount' => (float)($row['debit_amount'] ?? 0),
                        'credit_amount' => (float)($row['credit_amount'] ?? 0),
                        'gl_name' => $coa->name ?? ('COA #' . $coaId),
                        'gl_code' => $coa->code ?? null,
                    ];
                });
                $matchMode = 'tx_data';
            }
        }

        if ($entries->isEmpty()) {
            $entries = (clone $baseQuery)
                ->where('j.link_type', 'savings')
                ->where('j.link_id', $transaction->savings_id)
                ->where('j.journal_date', $transaction->transaction_date)
                ->where(function ($query) use ($transaction) {
                    $query->where('j.debit_amount', $transaction->transaction_amount)
                        ->orWhere('j.credit_amount', $transaction->transaction_amount);
                })
                ->orderBy('j.id')
                ->get();

            if ($entries->isNotEmpty()) {
                $matchMode = 'date_amount';
            }
        }

        return view('savings.partials.transaction_journal_entries', [
            'transaction' => $transaction,
            'entries' => $entries,
            'matchMode' => $matchMode,
        ]);
    }

    public function generateSavingsStatement(Request $request)
    {
        // Retrieve and sanitize inputs
        $savingsId = $request->input('savings_id');
        $fromDate = $request->input('trans_search_from_date');
        $toDate = $request->input('trans_search_to_date');
        $transTypeId = $request->input('trans_type_id');
        $staffId = $request->input('trans_staff_id');
        $order = $request->input('savings_order', 'asc');
        $downloadType = $request->input('download_type', 'pdf');

        // Find the savings account
        $savings = Savings::with('savings_product', 'transactions')->find($savingsId);
        if (!$savings) {
            return redirect()->back()->with('error', 'Savings account not found.');
        }

        $service = app(SavingsStatementService::class);
        $data = $service->buildStatementData(
            $savings,
            $fromDate ? \Carbon\Carbon::createFromFormat('d/m/Y', $fromDate)->toDateString() : null,
            $toDate ? \Carbon\Carbon::createFromFormat('d/m/Y', $toDate)->toDateString() : null
        );

        if ($transTypeId != 0 || $staffId != 0) {
            $data['transactions'] = $data['transactions']
                ->when($transTypeId != 0, fn($collection) => $collection->where('transaction_type_id', $transTypeId))
                ->when($staffId != 0, fn($collection) => $collection->where('staff_id', $staffId))
                ->values();
        }

        if ($order === 'desc') {
            $data['transactions'] = $data['transactions']
                ->sortByDesc(function ($row) {
                    return sprintf(
                        '%s %s %010d',
                        (string)($row->transaction_date ?? ''),
                        (string)($row->transaction_time ?? ''),
                        (int)($row->id ?? 0)
                    );
                })
                ->values();
        }

        // Generate PDF or CSV based on selected option
        if ($downloadType === 'pdf') {
            $pdf = $service->renderPdf($data);
            return response($pdf)
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', "attachment; filename=\"Savings_Statement_{$savingsId}.pdf\"");
        } elseif ($downloadType === 'csv') {
            $csvContent = $service->renderCsv($data);
            return response($csvContent)
                ->header('Content-Type', 'text/csv')
                ->header('Content-Disposition', "attachment; filename=\"Savings_Statement_{$savingsId}.csv\"");
        } else {
            return view('pdf.savings_statement_print', $data);
        }
    }

    public function generate_savings_statement(Request $request)
    {

        $savings_id = $request->query('savings_id');
        return view('savings.generate_savings_statement', compact('savings_id'));
    }

    function view_savings_branch()
    {
        $records = Savings::with(['borrower', 'business', 'staff'])->orderBy('id', 'desc')->paginate(50);
        $products = SavingsProduct::all();
        // dd($products);
        $data = [
            'records' => $records,
            'products' => $products,
        ];

        return view('savings.view_savings_branch', $data);
    }

    function view_cash_sources()
    {
        $records = CashSourceTransfer::paginate(10);

        $data = [
            'records' => $records,
            'start_date' => '',
            'end_date' => '',
        ];

        return view('savings.view_cash_sources', $data);
    }

    function view_cash_sources_teller()
    {
        $staff = Staff::where("company_id", authCompany()->id)->pluck("id")->toArray();
        $users = User::whereIn("id", $staff)->get();
        return view('savings.view_cash_sources_teller', ["staff" => $users]);
    }

    function view_cash_sources_teller_post(Request $request)
    {
        $isTeller = Teller::where("user_id", $request->teller_staff_id)->first();
        if ($isTeller) {
            $isTeller->description = $request->description;
            $isTeller->save();
        } else {
            Teller::create([
                "user_id" => $request->teller_staff_id,
                "description" => $request->description,
            ]);
        }
        return redirect("/savings/cash_source/add_teller")->with("success", "Teller saved successfully");
    }

    function cash_source_filter(Request $request)
    {
        // dd($request->all());
        $startDate = $request->start_date;
        $endDate = $request->end_date;
        $startTime = $request->start_time;
        $endTime = $request->end_time;
        $records = CashSourceTransfer::whereBetween('transaction_date', [$startDate, $endDate])->whereBetween('transaction_time', [$startTime, $endTime])->paginate(10);

        $data = [
            'records' => $records,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'start_date' => $startDate,
            'end_time' => $endTime,
            'start_time' => $startTime,
        ];

        return view('savings.view_cash_sources', $data);
    }


    function add_cash_source()
    {
        return view('savings.add_cash_source');
    }



    function add_cash_source_post(Request $request)
    {
        // dd($request->all());

        $data = [
            'name' => $request->name,
            'opening_balance_notes' => $request->opening_balance_notes,
            'opening_balance_coins' => $request->opening_balance_coins,
            'balance_notes' => $request->opening_balance_notes,
            'balance_coins' => $request->opening_balance_coins,
            'description' => $request->description,
            'added_by' => auth()->user()->id,
        ];

        $creation =  CashSource::create($data);

        if ($creation) {
            return back()->with('success', 'Cash source created successfully!');
        }

        return back()->with('error', 'Something went wrong!');
    }

    function transfer_cash()
    {
        $cash_sources = CashSource::all();
        $data = [
            'cash_sources' => $cash_sources
        ];

        return view('savings.transfer_cash', $data);
    }

    function transfer_cash_post(Request $request)
    {
        // dd($request->all());

        if ($request->cash_source_from_id == $request->cash_source_to_id) {
            return back()->with('error', 'Cash source cannot be the same with cash destination');
        }

        $from_source = CashSource::where("id", $request->cash_source_from_id)->first();
        $destination_source = CashSource::where("id", $request->cash_source_to_id)->first();

        $coins_balance = $from_source->balance_coins - $request->transferred_coins;
        $notes_balance = $from_source->balance_notes - $request->transferred_notes;

        if ($coins_balance < 0) {
            return back()->with('error', 'Coins balance in cash source (from) is not sufficient');
        }

        if ($notes_balance < 0) {
            return back()->with('error', 'Notes balance in cash source (from) is not sufficient');
        }

        $from_source->balance_coins = $coins_balance;
        $from_source->balance_notes = $notes_balance;

        $from_source->save();

        $destination_source->balance_coins += $request->transferred_coins;
        $destination_source->balance_notes += $request->transferred_notes;

        $myuser = auth()->user();
        $destination_source->branch_id = auth()->user()->branch_id;
        $destination_source->company_id = auth()->user()->company_id;

        $destination_source->save();

        $data = [
            'cash_source_from_id' => $request->cash_source_from_id,
            'cash_source_to_id' => $request->cash_source_to_id,
            'transaction_date' => $request->transaction_date,
            'transaction_time' => $request->transaction_time,
            'transferred_notes' => $request->transferred_notes,
            'transferred_coins' => $request->transferred_coins,
            'description' => $request->description,
        ];

        $creation =  CashSourceTransfer::create($data);

        if ($creation) {
            return back()->with('success', 'Cash transferred successfully!');
        }

        return back()->with('error', 'Something went wrong!');
    }



    public function search_savings(Request $request)
    {

        // dd($request->all());
        $query = Savings::with(['borrower', 'business', 'staff']);
        $products = SavingsProduct::all();

        if ($request->filled('savings_account_number')) {
            $savings_account_number = $request->savings_account_number;
            $query->where(function ($q) use ($savings_account_number) {
                $q->where('account_number', $savings_account_number)
                    ->orWhere('old_account_number', $savings_account_number);
            });
        }

        if ($request->filled('savings_borrower_name')) {
            $savings_borrower_name = $request->savings_borrower_name;

            $query->where(function ($outer) use ($savings_borrower_name) {
                $outer->whereHas('borrower', function ($q) use ($savings_borrower_name) {
                    $q->where('first_name', 'like', '%' . $savings_borrower_name . '%')
                        ->orWhere('middle_name', 'like', '%' . $savings_borrower_name . '%')
                        ->orWhere('last_name', 'like', '%' . $savings_borrower_name . '%')
                        ->orWhere('business_name', 'like', '%' . $savings_borrower_name . '%');
                })
                    ->orWhereHas('business', function ($q) use ($savings_borrower_name) {
                        $q->where('business_name', 'like', '%' . $savings_borrower_name . '%');
                    })
                    ->orWhere('account_name', 'like', '%' . $savings_borrower_name . '%');
            });
        }


        if ($request->filled('savings_product_id')) {
            $savings_product_id = $request->savings_product_id;
            $query->whereIn('savings_product_id', $savings_product_id);
        }

        if ($request->filled('savings_status')) {
            $savings_status = $request->savings_status;
            $query->where('status', $savings_status);
        }

        $records = $query->latest()->paginate(10);



        $data = [
            'records'            => $records,
            'products'           => $products,
            'filterMode'         => true,
            'selectedProductIds' => array_map('intval', $request->input('savings_product_id', [])),
        ];

        return view('savings.view_savings_branch', $data);
    }

    function add_savings_account_branch(Request $request)
    {

        //pick what you need from SavingsProduct and Borrower
        $products = SavingsProduct::select('id', 'product_name')->get();
        $borrowers = Borrower::select('id', 'first_name', 'last_name', 'unique_number')->get();
        $businessApplications = BusinessApplication::select('id', 'business_name', 'borrower_id')->get();
        $staffMembers = Staff::select('id', 'first_name', 'last_name')->orderBy('first_name')->get();
        $borrower_id = null;

        if ($request->has('borrower_id')) $borrower_id = $request->query('borrower_id');

        if ($request->has('savings_id')) $savings = Savings::find($request->query('savings_id'));
        else $savings = null;

        $data = [
            'products' => $products,
            'borrowers' => $borrowers,
            'businessApplications' => $businessApplications,
            'staffMembers' => $staffMembers,
            'borrower_id' => $borrower_id,
            'savings' => $savings,
        ];


        return view('savings.add_savings_account_branch', $data);
    }


    public function get_account(Request $request)
    {
        $borrower = Borrower::find($request->borrower_id);

        if (!$borrower) {
            return response()->json(['error' => 'Borrower not found'], 404);
        }



        $payload = [
            'firstName'    => $borrower->first_name ?? 'First',
            'lastName'     => $borrower->last_name ?? 'Last',
            'email'        => $borrower->email ?? 'user@example.com',
            'phoneNumber'  => $borrower->mobile ?? '08000000000',
        ];

        $curl = curl_init();

        $company = Company::find(auth()->user()?->company_id);

        curl_setopt_array($curl, array(
            CURLOPT_URL => 'https://baascore-dev.globalaccelerex.com/baas/api/v1/services/virtual-account/create',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json',
                'Authorization: Bearer ' . ($company?->secret_key ?? ''),
            ),
        ));

        $response = curl_exec($curl);
        curl_close($curl);

        $result = json_decode($response, true);

        if (isset($result['data']['accountNumber'])) {
            //save the account number to the savigns table using updateOrCreate
            Savings::where('borrower_id', $request->borrower_id)
                ->updateOrCreate(
                    ['borrower_id' => $request->borrower_id],
                    ['account_number' => $result['data']['accountNumber']],
                    ['account_name' => $result['data']['accountName']],
                    ['bank_name' => $result['data']['bank']],
                );

            return response()->json(['account_number' => $result['data']['accountNumber']]);
        }

        $msg = $result['message'];
        return response()->json(['error' => "Failed to retrieve account number: $msg"], 500);
    }



    function add_savings_account_branch_post(Request $request, SavingsAccountService $savingsAccountService)
    {
        // dd($request->all());

        try {


            $validator = Validator::make(
                $request->all(),
                [
                    'account_type' => 'required|in:individual,business',
                    'borrower_id' => 'required_if:account_type,individual',
                    'business_application_id' => 'required_if:account_type,business',
                    'savings_product_id' => 'required',
                    'savings_account_number' => 'required|digits:10',
                    'account_tier' => 'nullable|integer|between:1,7',
                ],
                [
                    'borrower_id.required_if' => 'Borrower field is required',
                    'business_application_id.required_if' => 'Business field is required',
                    'savings_product_id.required' => 'Savings field is required',
                    'savings_account_number.required' => 'Savings account number field is required',
                    'savings_account_number.digits' => 'Savings account number must be exactly 10 digits',
                    'account_tier.between' => 'Account tier must be between 1 and 7',
                ]
            );

            if ($validator->fails()) {
                return redirect()->back()->withErrors($validator)->withInput();
            }

            $accountType = $request->input('account_type', 'individual');
            $businessId = null;
            $borrowerId = $request->input('borrower_id');
            $borrower = null;

            if ($accountType === 'business') {
                $business = BusinessApplication::find($request->business_application_id);
                if (!$business) {
                    return back()->with("error", "Business not found!")->withInput();
                }
                if (empty($business->borrower_id)) {
                    return back()->with("error", "Business borrower not linked!")->withInput();
                }
                $businessId = $business->id;
                $borrowerId = $business->borrower_id;
                $borrower = Borrower::find($borrowerId);
            } else {
                $borrower = Borrower::find($borrowerId);
            }

            if (!$borrower) {
                return back()->with("error", "Borrower not found!")->withInput();
            }

            $savingsProduct = SavingsProduct::find($request->savings_product_id);
            if (!$savingsProduct) {
                return back()->with("error", "Savings product not found!")->withInput();
            }

            $borrower->customer_type = $accountType;
            $borrower->save();

            $data = [
                "borrower_id" => $borrowerId,
                "business_id" => $accountType === 'business' ? $businessId : null,
                "savings_product_id" => $request->savings_product_id,
                "account_number" => $request->savings_account_number,
                'nuban' => $request->savings_account_number,
                "savings_description" => $request->savings_description,
                "minimum_balance_for_interest" => $savingsProduct->minimum_balance_for_interest_rate,
                "interest_rate_per_annum" => $savingsProduct->interest_rate_per_annum,
                "minimum_balance_for_withdrawal" => $savingsProduct->minimum_balance_for_withdrawal,
                "interest_posting_frequency" => $savingsProduct->interest_posting_frequency,
                'company_id' => auth()->user()->company_id,
                'branch_id' => auth()->user()->branch_id,
                'cot_rate' => $request->filled('cot_rate') ? (float) $request->cot_rate : null,
            ];

            // Only present on the edit form — omit entirely rather than writing null,
            // so a create-flow submission (or a legacy caller) never wipes an
            // existing tier. Stored as the numeric string TierLimitService/
            // KycController expect ("3", not "tier_3").
            if ($request->filled('account_tier')) {
                $data['account_tier'] = (string) (int) $request->input('account_tier');
            }

            // Only present on the edit form — "— unchanged —" submits empty so an
            // untouched dropdown never clobbers the existing Relationship Officer;
            // "— none —" explicitly unassigns.
            if ($request->filled('staff_id')) {
                $data['staff_id'] = $request->input('staff_id') === 'none' ? null : (int) $request->input('staff_id');
            }

            // dd($data, $request->all(), $request->savings_id);

            if ($request->has('savings_id') && $request->savings_id != null) {
                // Update existing savings account
                $savings = Savings::find($request->savings_id);
                if ($savings) $savings->update($data);
                else return redirect('/savings/view_savings_branch')->with("error", 'Failed to save!');
                $message = "Savings account updated successfully";
            } else {
                // Create new savings account using central service
                $accountData = [
                    'borrower_id' => $borrowerId,
                    'business_id' => $accountType === 'business' ? $businessId : null,
                    'account_type' => $accountType,
                    'account_name' => $request->input('account_name') ?: trim(($borrower->first_name ?? '') . ' ' . ($borrower->last_name ?? '')),
                    'first_name' => $borrower->first_name ?? null,
                    'last_name' => $borrower->last_name ?? null,
                    'email' => $borrower->email ?? null,
                    'phone' => $borrower->phone ?? null,
                    'company_id' => auth()->user()->company_id,
                    'branch_id' => auth()->user()->branch_id,
                    'account_number' => $request->savings_account_number,
                    'nuban' => $request->savings_account_number,
                    'savings_product_id' => $request->savings_product_id,
                    'savings_description' => $request->savings_description,
                ];

                $res = $savingsAccountService->createSavingsAccount($accountData, false);
                if (empty($res['ok'])) {
                    return back()->with("error", $res['message'] ?? 'Failed to add savings account.')->withInput();
                }

                $message = $res['message'] ?? "Savings account added successfully";
            }

            return redirect('/savings/view_savings_branch')->with("success", $message);
        } catch (\Exception $e) {
            // Log the error for debugging
            \Log::error('Failed to add savings account: ' . $e->getMessage());

            // Return back with an error message
            return back()->with('error', 'An error occurred while adding savings account. Please try again later.')->withInput();
        }
    }

    function savings_charts()
    {
        // dd('hello');

        $totals = DB::table('savings')
            ->select(
                DB::raw('SUM(deposits) as total_deposits'),
                DB::raw('SUM(withdrawal) as total_withdrawals'),
                DB::raw('SUM(fees) as total_fees'),
                DB::raw('SUM(fees) as total_fees'),
                DB::raw('SUM(available_balance) as total_savings_balance'),
                DB::raw('SUM(transfer_in) as total_transfer_in'),
                DB::raw('SUM(transfer_out) as total_transfer_out'),
                DB::raw('SUM(commissions) as total_commissions'),
                DB::raw('SUM(interest) as total_interest'),
                DB::raw('SUM(dividends) as total_dividends'),
            )
            ->first();

        $savings_count = Savings::select(['id'])->get()->count();

        $data = [
            'total_savings_balance' => $totals->total_savings_balance,
            'total_savings_account' => $savings_count,
            'total_clients_with_savings' => $savings_count,
            'total_deposits' => $totals->total_deposits,
            'total_transfer_in' => $totals->total_transfer_in,
            'total_dividends' => $totals->total_dividends,
            'total_interest' => $totals->total_interest,
            'total_withdrawals' => $totals->total_withdrawals,
            'total_fees' => $totals->total_fees,
            'total_transfer_out' => $totals->total_transfer_out,
            'total_commissions' => $totals->total_commissions,
        ];
        return view('savings.savings_charts', $data);
    }

    function savingsChartsByMonth()
    {
        $months = [];
        $depositData = [];
        $withdrawals = [];
        $fees = [];
        $transfer_in = [];
        $transfer_out = [];
        $interests = [];
        $dividends = [];
        $commission = [];

        for ($i = 0; $i < 12; $i++) {
            // Calculate the year and month for each of the last 12 months
            $month = Carbon::now()->subMonths($i)->format('M');
            $year = Carbon::now()->subMonths($i)->year;

            // Push the month to the start of the array to keep them in the correct order
            array_unshift($months, $month);

            // Sum deposits for the calculated month and year
            $totals = DB::table('savings')
                ->whereYear('created_at', $year)
                ->whereMonth('created_at', Carbon::now()->subMonths($i)->month)->select(
                    DB::raw('SUM(deposits) as total_deposits'),
                    DB::raw('SUM(withdrawal) as total_withdrawals'),
                    DB::raw('SUM(fees) as total_fees'),
                    DB::raw('SUM(transfer_in) as total_transfer_in'),
                    DB::raw('SUM(transfer_out) as total_transfer_out'),
                    DB::raw('SUM(interest) as total_interest'),
                    DB::raw('SUM(dividends) as total_dividends'),
                    DB::raw('SUM(commissions) as total_commissions'),
                )->first();


            // Push the deposit sum to the start of the array to match the months order
            array_unshift($depositData, intval($totals->total_deposits));
            array_unshift($withdrawals, intval($totals->total_withdrawals));
            array_unshift($fees, intval($totals->total_fees));
            array_unshift($transfer_in, intval($totals->total_transfer_in));
            array_unshift($transfer_out, intval($totals->total_transfer_out));
            array_unshift($interests, intval($totals->total_interest));
            array_unshift($dividends, intval($totals->total_dividends));
            array_unshift($commission, intval($totals->total_commissions));
        }

        $data = [
            'depositData' => $depositData,
            'labels' => $months,
            'withdrawalsData' => $withdrawals,
            'transferInData' => $transfer_in,
            'transferOutData' => $transfer_out,
            'interestsData' => $interests,
            'feesData' => $fees,
            'dividendsData' => $dividends,
            'commissionData' => $commission,
        ];


        return response()->json($data);
    }

    function savingsChartsByYear()
    {
        $years = [];
        $depositData = [];
        $withdrawals = [];
        $fees = [];
        $transfer_in = [];
        $transfer_out = [];
        $interests = [];
        $dividends = [];
        $commission = [];

        for ($i = 5; $i >= 0; $i--) {
            // Calculate the year for each of the last 5 years plus the current year
            $year = Carbon::now()->subYears($i)->year;

            // Push the year to the array
            array_push($years, $year);

            // Sum up the savings data for the calculated year
            $totals = DB::table('savings')
                ->whereYear('created_at', $year)
                ->select(
                    DB::raw('SUM(deposits) as total_deposits'),
                    DB::raw('SUM(withdrawal) as total_withdrawals'),
                    DB::raw('SUM(fees) as total_fees'),
                    DB::raw('SUM(transfer_in) as total_transfer_in'),
                    DB::raw('SUM(transfer_out) as total_transfer_out'),
                    DB::raw('SUM(interest) as total_interest'),
                    DB::raw('SUM(dividends) as total_dividends'),
                    DB::raw('SUM(commissions) as total_commissions')
                )->first();

            // Push the sum to the arrays to match the years order
            array_push($depositData, intval($totals->total_deposits));
            array_push($withdrawals, intval($totals->total_withdrawals));
            array_push($fees, intval($totals->total_fees));
            array_push($transfer_in, intval($totals->total_transfer_in));
            array_push($transfer_out, intval($totals->total_transfer_out));
            array_push($interests, intval($totals->total_interest));
            array_push($dividends, intval($totals->total_dividends));
            array_push($commission, intval($totals->total_commissions));
        }

        $data = [
            'depositData' => $depositData,
            'labels' => $years,
            'withdrawalsData' => $withdrawals,
            'transferInData' => $transfer_in,
            'transferOutData' => $transfer_out,
            'interestsData' => $interests,
            'feesData' => $fees,
            'dividendsData' => $dividends,
            'commissionData' => $commission,
        ];

        return response()->json($data);
    }


    function savings_charts_graph($type = 'Monthly')
    {
        $response = [];
        switch ($type) {
            case 'Monthly':
                $response = $this->savingsChartsByMonth();
                break;
            case 'Yearly':
                $response = $this->savingsChartsByYear();
                break;

            default:
                # code...
                break;
        }

        return $response;
    }


    function savings_report_return($startDate, $endDate, $records = [])
    {

        $totalDeposits = 0;
        $totalTransferIn = 0;
        $totalWithdrawal = 0;
        $totalFees = 0;
        $totalInterest = 0;
        $totalDividends = 0;
        $totalTransferOut = 0;
        $totalCommissions = 0;
        $totalAvailableBalance = 0;

        foreach ($records as $borrower) {
            $totalDeposits += $borrower->savings->deposits;
            $totalTransferIn += $borrower->savings->transfer_in;
            $totalWithdrawal += $borrower->savings->withdrawal;
            $totalFees += $borrower->savings->fees;
            $totalInterest += $borrower->savings->interest;
            $totalDividends += $borrower->savings->dividends;
            $totalTransferOut += $borrower->savings->transfer_out;
            $totalCommissions += $borrower->savings->commissions;
            $totalAvailableBalance += $borrower->savings->available_balance;
        }

        $data = [
            'records' => $records,
            'totalDeposits' => $totalDeposits,
            'totalTransferIn' => $totalTransferIn,
            'totalWithdrawal' => $totalWithdrawal,
            'totalFees' => $totalFees,
            'totalInterest' => $totalInterest,
            'totalDividends' => $totalDividends,
            'totalTransferOut' => $totalTransferOut,
            'totalCommissions' => $totalCommissions,
            'totalAvailableBalance' => $totalAvailableBalance,
            'startDate' => $startDate,
            'endDate' => $endDate
        ];
        return view('savings.savings_report', $data);
    }

    function savings_report()
    {

        $startDate = now()->subWeek()->startOfDay()->format('Y-m-d'); // Format for date comparison
        $endDate = now()->endOfDay()->format('Y-m-d');


        $startTime = '00:00:00'; // Start of the day
        $endTime = '23:59:59';   // End of the day

        $records = Borrower::whereHas('savings.transactions', function ($query) use ($startDate, $endDate, $startTime, $endTime) {
            $query->whereBetween('transaction_date', [$startDate, $endDate])
                ->whereBetween('transaction_time', [$startTime, $endTime]);
        })->with(['savings', 'savings.savings_product'])->paginate(10);

        return $this->savings_report_return($startDate, $endDate, $records);
    }

    function savings_report_filter(Request $request)
    {

        $startDate = $request->start_date;
        $endDate = $request->end_date;
        $startTime = $request->start_time;
        $endTime = $request->end_time;


        $records = Borrower::whereHas('savings.transactions', function ($query) use ($startDate, $endDate, $startTime, $endTime) {
            $query->whereBetween('transaction_date', [$startDate, $endDate])
                ->whereBetween('transaction_time', [$startTime, $endTime]);
        })->with(['savings', 'savings.savings_product'])->paginate(10);

        return $this->savings_report_return($startDate, $endDate, $records);
    }



    function savings_products_report()
    {


        $startDate = now()->subWeek()->startOfDay()->format('Y-m-d'); // Format for date comparison
        $endDate = now()->endOfDay()->format('Y-m-d');


        $startTime = '00:00:00'; // Start of the day
        $endTime = '23:59:59';   // End of the day


        $records = SavingsProduct::whereHas('savings.transactions', function ($query) use ($startDate, $endDate, $startTime, $endTime) {
            $query->whereBetween('transaction_date', [$startDate, $endDate])
                ->whereBetween('transaction_time', [$startTime, $endTime]);
        })->with(['savings' => function ($query) {
            $query->select(
                'savings.id',  // Adjust this to the primary key or relevant column for grouping
                'savings.savings_product_id', // Ensure you include the foreign key to SavingsProduct if applicable
                DB::raw('SUM(deposits) as deposits'),
                DB::raw('SUM(transfer_in) as transfer_in'),
                DB::raw('SUM(withdrawal) as withdrawal'),
                DB::raw('SUM(fees) as fees'),
                DB::raw('SUM(interest) as interest'),
                DB::raw('SUM(dividends) as dividends'),
                DB::raw('SUM(transfer_out) as transfer_out'),
                DB::raw('SUM(commissions) as commissions'),
                DB::raw('SUM(available_balance) as available_balance')
            )->groupBy('savings.id', 'savings.savings_product_id'); // Group by primary key and foreign key
        }])->paginate(10);




        // return response()->json($records);

        $data = [
            'records' => $records,
            'startDate' => $startDate,
            'endDate' => $endDate
        ];
        return view('savings.savings_products_report', $data);
    }

    function savings_products_report_filter(Request $request)
    {

        $startDate = $request->start_date;
        $endDate = $request->end_date;
        $startTime = $request->start_time;
        $endTime = $request->end_time;


        $records = SavingsProduct::whereHas('savings.transactions', function ($query) use ($startDate, $endDate, $startTime, $endTime) {
            $query->whereBetween('transaction_date', [$startDate, $endDate])
                ->whereBetween('transaction_time', [$startTime, $endTime]);
        })->with(['savings' => function ($query) {
            $query->select(
                'savings.id',  // Adjust this to the primary key or relevant column for grouping
                'savings.savings_product_id', // Ensure you include the foreign key to SavingsProduct if applicable
                DB::raw('SUM(deposits) as deposits'),
                DB::raw('SUM(transfer_in) as transfer_in'),
                DB::raw('SUM(withdrawal) as withdrawal'),
                DB::raw('SUM(fees) as fee'),
                DB::raw('SUM(interest) as interest'),
                DB::raw('SUM(dividends) as dividends'),
                DB::raw('SUM(transfer_out) as transfer_out'),
                DB::raw('SUM(commissions) as commissions'),
                DB::raw('SUM(available_balance) as available_balance')
            )->groupBy('savings.id', 'savings.savings_product_id'); // Group by primary key and foreign key
        }])->paginate(10);

        // return response()->json($records);

        $data = [
            'records' => $records,
            'startDate' => $startDate,
            'endDate' => $endDate
        ];
        return view('savings.savings_products_report', $data);
    }


    function savings_fee_report()
    {

        return view('savings.savings_fee_report');
    }


    function view_savings_transactions_branch()
    {
        $records = SavingsTransaction::with(['savings'])->orderBy('id', 'desc')->paginate(10);
        $products = SavingsProduct::all();
        $loan_officers = LoanOfficer::all();
        $staffs = Staff::whereHas("transactions")->get();
        $bank_accounts = BankAccount::all();
        $savings_statuses = SavingsStatus::all();
        $data = [
            'records' => $records,
            'products' => $products,
            'loan_officers' => $loan_officers,
            'staffs' => $staffs,
            'bank_accounts' => $bank_accounts,
            'savings_statuses' => $savings_statuses,
        ];
        return view('savings.view_savings_transactions_branch', $data);
    }


    function view_savings_transactions_filter(Request $request)
    {
        $query = SavingsTransaction::query();

        // Date filtering
        $from_date = $request->from_date;
        $to_date = $request->to_date;
        if ($request->filled('from_date')) {
            if ($request->filled('to_date')) {
                $query->whereBetween('transaction_date', [$from_date, $to_date]);
            } else {
                $query->where('transaction_date', '>=', $from_date);
            }
        }

        // Time filtering
        $from_time = $request->from_time;
        $to_time = $request->to_time;
        if ($request->filled('from_time')) {
            if ($request->filled('to_time')) {
                $query->whereBetween('transaction_time', [$from_time, $to_time]);
            } else {
                $query->where('transaction_time', '>=', $from_time);
            }
        }

        // Amount filtering
        $from_amount = $request->from_amount;
        $to_amount = $request->to_amount;
        if ($request->filled('from_amount')) {
            if ($request->filled('to_amount')) {
                $query->whereBetween('transaction_amount', [$from_amount, $to_amount]);
            } else {
                $query->where('transaction_amount', '>=', $from_amount);
            }
        }

        // Savings Account Number filtering
        $account_number = $request->savings_account_number;
        if ($request->filled('savings_account_number')) {
            $savings = Savings::where("account_number", $account_number)->select(['id'])->first();
            if ($savings) {
                $query->where('savings_id', $savings->id);
            }
        }

        // Filtering by savings_product_id
        if ($request->filled('savings_product_id')) {
            $savingsProductIds = $request->savings_product_id;
            $query->whereHas('savings', function ($savingsQuery) use ($savingsProductIds) {
                $savingsQuery->whereIn('savings_product_id', $savingsProductIds);
            });
        }

        if ($request->filled('savings_status_ids')) {
            $savingsStatusIds = $request->savings_status_ids;
            $query->whereHas('status', function ($statusQuery) use ($savingsStatusIds) {
                $statusQuery->whereIn('id', $savingsStatusIds);
            });
        }

        if ($request->filled('search_dea_cash_bank_account')) {
            $bank_ids = $request->search_dea_cash_bank_account;
            $query->whereHas('bank', function ($bankQuery) use ($bank_ids) {
                $bankQuery->whereIn('id', $bank_ids);
            });
        }

        if ($request->filled('trans_staff_id')) {
            $staff_ids = $request->trans_staff_id;
            $query->whereHas('staff', function ($bankQuery) use ($staff_ids) {
                $bankQuery->whereIn('id', $staff_ids);
            });
        }

        // Filtering by borrower's name
        $borrowerName = $request->savings_borrower_name;
        if ($request->filled('savings_borrower_name')) {
            $query->whereHas('borrower', function ($borrowerQuery) use ($borrowerName) {
                $borrowerQuery->where('first_name', 'like', "%{$borrowerName}%")
                    ->orWhere('middle_name', 'like', "%{$borrowerName}%")
                    ->orWhere('last_name', 'like', "%{$borrowerName}%");
            });
        }

        $records = $query->latest()->paginate(10);
        $products = SavingsProduct::all();
        $loan_officers = LoanOfficer::all();
        $staffs = Staff::whereHas("transactions")->get();
        $bank_accounts = BankAccount::all();
        $savings_statuses = SavingsStatus::all();
        $data = [
            'records' => $records,
            'products' => $products,
            'loan_officers' => $loan_officers,
            'staffs' => $staffs,
            'bank_accounts' => $bank_accounts,
            'savings_statuses' => $savings_statuses,
            'from_date' => $from_date,
            'to_date' => $to_date,
            'from_time' => $from_time,
            'to_time' => $to_time,
            'account_number' => $account_number,
            'borrowerName' => $borrowerName,
        ];
        return view('savings.view_savings_transactions_branch', $data);
    }


    public function add_bulk_transactions_csv(Request $request)
    {
        if ($request->isMethod('post')) {
            $request->validate([
                'csv_file' => 'required|file|mimes:csv,txt|max:2048',
            ]);

            try {
                $file = $request->file('csv_file');
                $uploads  = app(\App\Services\FileUploadService::class);
                $filePath = $uploads->tempStore($file);

                $csv = Reader::createFromPath($uploads->tempPath($filePath), 'r');
                $csv->setHeaderOffset(0);
                $headers = $csv->getHeader();

                //  Required headers
                $requiredHeaders = [
                    'Savings Account Number',
                    'Type',
                    'Date',
                    'Time',
                    'Amount',
                    'Staff Email',
                    'Description',
                    'Reference',
                ];

                $missingHeaders = array_diff($requiredHeaders, $headers);
                if (!empty($missingHeaders)) {
                    $uploads->tempDelete($filePath);
                    return redirect()->back()->with('error', 'Missing required columns: ' . implode(', ', $missingHeaders));
                }

                $records = iterator_to_array($csv->getRecords());
                if (empty($records)) {
                    $uploads->tempDelete($filePath);
                    return redirect()->back()->with('error', 'CSV file is empty.');
                }

                $errors = [];
                $accountNumbers = collect(array_column($records, 'Savings Account Number'))->filter()->unique();

                //  Validate all savings accounts exist
                $validAccounts = Savings::whereIn('account_number', $accountNumbers)
                    ->pluck('account_number')
                    ->toArray();

                $invalidAccounts = $accountNumbers->diff($validAccounts);
                if ($invalidAccounts->isNotEmpty()) {
                    $errors[] = 'Invalid savings account numbers: ' . $invalidAccounts->implode(', ');
                }

                //  Validate each record
                foreach ($records as $index => $row) {
                    $line = $index + 2; // line number (header + row)
                    $accNumber = trim($row['Savings Account Number'] ?? '');
                    $type = strtolower(trim($row['Type'] ?? ''));
                    $date = trim($row['Date'] ?? '');
                    $amount = floatval(str_replace(',', '', $row['Amount'] ?? 0));
                    $reference = trim($row['Reference'] ?? '');

                    // Savings account check
                    if (empty($accNumber)) {
                        $errors[] = "Row {$line}: Savings Account Number is missing.";
                    }

                    // Transaction type
                    if (!in_array($type, ['debit', 'credit'])) {
                        $errors[] = "Row {$line}: Invalid Type '{$type}'. Must be 'debit' or 'credit'.";
                    }

                    // Amount
                    if ($amount <= 0) {
                        $errors[] = "Row {$line}: Amount must be greater than zero.";
                    }

                    // Reference
                    if (empty($reference)) {
                        $errors[] = "Row {$line}: Reference cannot be empty.";
                    }


                    // Date validation
                    if (!self::isValidDate($date)) {
                        $errors[] = "Row {$line}: Invalid Date format. Use Y-m-d or d/m/Y.";
                    }
                }

                if (!empty($errors)) {
                    $uploads->tempDelete($filePath);
                    return back()->withErrors($errors);
                }

                //  Passed all validations — Dispatch job
                ProcessSavingsTransactionCsvJob::dispatch(
                    $filePath,
                    auth()->user()->branch_id,
                    auth()->user()->company_id
                );

                return redirect()->back()->with('success', 'File uploaded and validated. Processing will continue in background.');
            } catch (\Exception $e) {
                \Log::error('CSV Upload Error: ' . $e->getMessage());
                dd($e->getMessage());
                return redirect()->back()->with('error', 'Error reading CSV: ' . $e->getMessage());
            }
        }

        return view('savings.add_bulk_transactions_csv');
    }

    /**
     * Validate date format (supports Y-m-d and d/m/Y)
     */
    private static function isValidDate($date)
    {
        if (!$date || !is_string($date)) {
            return false;
        }

        $date = trim($date);
        $formats = ['Y-m-d', 'd/m/Y', 'd-m-Y'];

        foreach ($formats as $format) {
            $d = DateTime::createFromFormat($format, $date);
            $errors = DateTime::getLastErrors();

            // Make sure $errors is always an array
            if (!is_array($errors)) {
                $errors = ['warning_count' => 0, 'error_count' => 0];
            }

            //  Valid if parsing worked and there are no warnings/errors
            if ($d && $errors['warning_count'] == 0 && $errors['error_count'] == 0) {
                return true;
            }
        }

        return false;
    }



    public function add_bulk_savings_csv(Request $request)
    {

        if ($request->isMethod('post')) {
            $request->validate([
                'csv_file' => 'required|file|mimes:csv,txt|max:10240',
                'isMigration' => 'nullable|boolean',
            ]);

            $uploads  = app(\App\Services\FileUploadService::class);
            $filePath = $uploads->tempStore($request->file('csv_file'));
            $fullPath = $uploads->tempPath($filePath);

            if (!file_exists($fullPath)) {
                return back()->withErrors(['csv_file' => 'File not found after upload.']);
            }

            $handle = fopen($fullPath, 'r');
            if (!$handle) {
                return back()->withErrors(['csv_file' => 'Could not open file.']);
            }

            // Read headers
            $headers = fgetcsv($handle, 1000, ',');
            $headerMap = [];
            foreach ($headers as $i => $header) {
                $headerMap[trim($header)] = $i;
            }

            $isMigration = (string) $request->input('isMigration', '0') === '1';
            $required = ['Account Number', 'Savings Product', 'NUBAN'];
            if ($isMigration) {
                $required[] = 'Available Balance';
                $required[] = 'Ledger Balance';
            }

            $companyId = auth()->user()->company_id;
            if ($isMigration) {
                $migrationGl = \App\Models\ChartOfAccount::withoutGlobalScopes()
                    ->where('code', '99999999')
                    ->where('company_id', $companyId)
                    ->first();

                if (!$migrationGl) {
                    fclose($handle);
                    return view('partials.validation_result', [
                        'title' => 'Bulk Savings File Validation Result',
                        'otherIssues' => ['Migration GL (code 99999999) not found for company.'],
                        'missingRecords' => [],
                        'invalidProducts' => [],
                        'duplicateAccounts' => [],
                        'invalidDates' => [],
                        'missingBorrowers' => [],
                        'missingGlMappings' => [],
                        'noBalances' => [],
                    ]);
                }
            }

            // ✅ Preload DB data as associative sets for O(1) lookups
            $borrowers = \App\Models\Borrower::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->pluck('id', 'unique_number')
                ->toArray();
            $allProducts = \App\Models\SavingsProduct::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->pluck('id', 'product_name')
                ->mapWithKeys(fn($id, $name) => [strtolower(trim($name)) => $id])
                ->toArray();
            // dd($allProducts);
            $allAccounts = \App\Models\Savings::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->pluck('account_number')
                ->filter()
                ->unique()
                ->flip()
                ->all();
            $glMappings = \App\Models\AccountGlMapping::withoutGlobalScopes()
                ->where('product_type', 'savings')
                ->where('company_id', $companyId)
                ->get()
                ->keyBy('product_id');

            // Validation containers
            $missingRecords = [];
            $invalidProducts = [];
            $duplicateAccounts = [];
            $invalidDates = [];
            $missingBorrowers = [];
            $missingGlMappings = [];
            $invalidLedgerBalances = [];
            $rejects = [];
            $seenAccounts = [];
            $rowNum = 1;
            $rowCount = 0;
            $maxRows = $isMigration ? 50000 : 50;



            // ✅ Process all rows in a single pass
            while (($data = fgetcsv($handle, 1000, ',')) !== false) {
                $rowNum++;
                $rowCount++;

                // Stop early if too large
                if ($rowCount > $maxRows) {
                    fclose($handle);
                    return view('partials.validation_result', [
                        'title' => 'Bulk Savings File Validation Result',
                        'otherIssues' => ["File has $rowCount records. The maximum allowed is $maxRows for this mode. Please split your file and try again."],
                        'missingRecords' => [],
                        'invalidProducts' => [],
                        'duplicateAccounts' => [],
                        'invalidDates' => [],
                        'missingBorrowers' => [],
                        'missingGlMappings' => [],
                        'invalidLedgerBalances' => [],
                    ]);
                }

                $missing = [];
                foreach ($required as $field) {
                    $idx = $headerMap[$field] ?? null;
                    if ($idx === null || trim($data[$idx] ?? '') === '') {
                        $missing[] = $field;
                    }
                }

                $productName = strtolower(trim($data[$headerMap['Savings Product'] ?? null] ?? ''));

                $productId = $allProducts[$productName] ?? null;
                if ($productName && !$productId) {
                    $invalidProducts[] = ['row' => $rowNum, 'product' => $productName];
                    $rejects[] = [
                        'row' => $rowNum,
                        'reason' => 'missing_product',
                        'message' => "Savings Product {$productName} not found",
                        'data' => $data,
                    ];
                }


                $acctNo = trim($data[$headerMap['NUBAN'] ?? null] ?? '');

                if ($acctNo) {
                    if (isset($allAccounts[$acctNo])) {
                        $duplicateAccounts[] = ['row' => $rowNum, 'account_no' => $acctNo];
                        $rejects[] = [
                            'row' => $rowNum,
                            'reason' => 'duplicate_account',
                            'message' => "Existing account number {$acctNo}",
                            'data' => $data,
                        ];
                    }
                    if (isset($seenAccounts[$acctNo])) {
                        $duplicateAccounts[] = ['row' => $rowNum, 'account_no' => $acctNo];
                        $rejects[] = [
                            'row' => $rowNum,
                            'reason' => 'duplicate_account',
                            'message' => "Duplicate account number in file {$acctNo}",
                            'data' => $data,
                        ];
                    }
                    $seenAccounts[$acctNo] = true;
                }

                //  dd($acctNo,$duplicateAccounts);

                $borrowerId = $borrowers[$acctNo] ?? null;
                if ($acctNo && !$borrowerId) {
                    $missingBorrowers[] = ['row' => $rowNum, 'account_no' => $acctNo];
                    $rejects[] = [
                        'row' => $rowNum,
                        'reason' => 'missing_borrower',
                        'message' => "Borrower for account {$acctNo} not found",
                        'data' => $data,
                    ];
                }

                $rawDate = trim($data[$headerMap['Date Opened'] ?? null] ?? '');
                if ($rawDate) {
                    try {
                        Carbon::parse($rawDate)->format('Y-m-d H:i:s');
                    } catch (\Exception $e) {
                        $invalidDates[] = ['row' => $rowNum, 'value' => $rawDate];
                        $rejects[] = [
                            'row' => $rowNum,
                            'reason' => 'invalid_date',
                            'message' => "Invalid date value {$rawDate}",
                            'data' => $data,
                        ];
                    }
                }

                if ($isMigration) {
                    $ledgerRaw = trim($data[$headerMap['Ledger Balance'] ?? null] ?? '');
                    $ledgerValue = (float)str_replace(',', '', $ledgerRaw);
                    if ($ledgerValue < 0) {
                        $invalidLedgerBalances[] = ['row' => $rowNum, 'value' => $ledgerRaw];
                        $rejects[] = [
                            'row' => $rowNum,
                            'reason' => 'invalid_ledger_balance',
                            'message' => 'Ledger balance cannot be negative',
                            'data' => $data,
                        ];
                    }
                }

                if ($isMigration && $productId) {
                    $mapping = $glMappings[$productId] ?? null;
                    if (!$mapping || empty($mapping->control_gl)) {
                        $missingGlMappings[] = ['row' => $rowNum, 'product' => $productName];
                        $rejects[] = [
                            'row' => $rowNum,
                            'reason' => 'missing_gl_mapping',
                            'message' => "Savings GL mapping missing for {$productName}",
                            'data' => $data,
                        ];
                    }
                }

                if (!empty($missing)) {
                    $missingRecords[] = ['row' => $rowNum, 'missing_fields' => $missing];
                }
            }

            fclose($handle);

            // ✅ Return validation results if any
            if (
                count($missingRecords) > 0 ||
                count($invalidProducts) > 0 ||
                count($duplicateAccounts) > 0 ||
                count($invalidDates) > 0 ||
                count($missingBorrowers) > 0 ||
                count($missingGlMappings) > 0 ||
                count($invalidLedgerBalances) > 0
            ) {
                $resultPath = null;
                if (!empty($rejects)) {
                    $timestamp = now()->format('Ymd_His');
                    $path = "reports/savings_upload_rejects_{$timestamp}.json";
                    $payload = [
                        'generated_at' => now()->toDateTimeString(),
                        'file' => $filePath,
                        'rejects' => $rejects,
                    ];
                    Storage::disk('local')->put($path, json_encode($payload, JSON_PRETTY_PRINT));
                    $resultPath = $path;
                }

                return view('partials.validation_result', [
                    'title' => 'Bulk Savings File Validation Result',
                    'missingRecords' => $missingRecords,
                    'invalidProducts' => $invalidProducts,
                    'duplicateAccounts' => $duplicateAccounts,
                    'invalidDates' => $invalidDates,
                    'missingBorrowers' => $missingBorrowers,
                    'missingGlMappings' => $missingGlMappings,
                    'invalidLedgerBalances' => $invalidLedgerBalances,
                    'otherIssues' => $resultPath ? ["Rejected rows report saved: {$resultPath}"] : [],
                ]);
            }

            if ($isMigration) {
                ProcessSavingsCsvJob::dispatch($filePath, auth()->id(), null, false, true);
                return redirect()->back()->with('success', "CSV upload started. You'll be notified when processing is complete.");
            }

            $resultCacheKey = 'bulk_savings_sync_result_' . auth()->id() . '_' . Str::uuid();
            ProcessSavingsCsvJob::dispatchSync($filePath, auth()->id(), $resultCacheKey, true, false);
            $summary = Cache::pull($resultCacheKey, []);

            $redirect = redirect('/savings/add_bulk_savings_csv')->with('bulk_upload_result', $summary);
            if (!empty($summary['success'])) {
                return $redirect->with('success', $summary['message'] ?? "Bulk savings upload completed.");
            }

            return $redirect->withErrors([
                'csv_file' => $summary['message'] ?? 'Bulk savings upload failed.',
            ]);
        }

        return view('savings.add_bulk_savings_csv');
    }




    function return_savings_staff_report_view($records = [], $start_date = null, $end_date = null, $start_time = null, $end_time = null)
    {
        $totalDeposits = 0;
        $totalTransferIn = 0;
        $totalWithdrawal = 0;
        $totalFees = 0;
        $totalInterest = 0;
        $totalDividends = 0;
        $totalTransferOut = 0;
        $totalCommissions = 0;
        $totalAvailableBalance = 0;

        foreach ($records as $staff) {
            $totalDeposits += $staff->savings->deposits ?? 0;
            $totalTransferIn += $staff->savings->transfer_in ?? 0;
            $totalWithdrawal += $staff->savings->withdrawal ?? 0;
            $totalFees += $staff->savings->fees ?? 0;
            $totalInterest += $staff->savings->interest ?? 0;
            $totalDividends += $staff->savings->dividends ?? 0;
            $totalTransferOut += $staff->savings->transfer_out ?? 0;
            $totalCommissions += $staff->savings->commissions ?? 0;
            $totalAvailableBalance += $staff->savings->available_balance ?? 0;
        }

        $data = [
            'records' => $records,
            'totalDeposits' => custom_format($totalDeposits),
            'totalTransferIn' => custom_format($totalTransferIn),
            'totalWithdrawal' => custom_format($totalWithdrawal),
            'totalFees' => custom_format($totalFees),
            'totalInterest' => custom_format($totalInterest),
            'totalDividends' => custom_format($totalDividends),
            'totalTransferOut' => custom_format($totalTransferOut),
            'totalCommissions' => custom_format($totalCommissions),
            'totalAvailableBalance' => custom_format($totalAvailableBalance),
            'start_date' => $start_date,
            'start_time' => $start_time,
            'end_date' => $end_date,
            'end_time' => $end_time,
        ];

        return view('savings.savings_staff_report', $data);
    }


    function savings_staff_report()
    {

        $startDate = now()->subDays(7)->format('Y-m-d');
        $endDate = now()->format('Y-m-d');

        // Define default start and end times
        $startTime = '00:00:00';
        $endTime = '23:59:59';


        $records = Staff::whereHas('savings', function ($query) use ($startDate, $endDate, $startTime, $endTime) {
            $query->whereHas('transactions', function ($query) use ($startDate, $endDate, $startTime, $endTime) {
                $query->where(function ($q) use ($startDate, $endDate, $startTime, $endTime) {
                    // Filter transactions within the date and time range
                    $q->whereBetween('transaction_date', [$startDate, $endDate])
                        ->whereBetween('transaction_time', [$startTime, $endTime]);
                });
            });
        })
            ->with(['savings.transactions'])
            ->paginate(10);


        return $this->return_savings_staff_report_view($records);
    }



    function savings_staff_report_filter(Request $request)
    {

        $query = Staff::whereHas('savings', function ($query) use ($request) {
            if ($request->filled('start_date')) {
                $from_date = $request->start_date;
                $to_date = $request->end_date ?? now();

                $query->whereHas('transactions', function ($query) use ($from_date, $to_date) {
                    $query->whereBetween('transaction_date', [$from_date, $to_date]);
                });
            }

            if ($request->filled('start_time')) {
                $from_time = $request->start_time;
                $to_time = $request->end_time ?? '23:59:59';

                $query->whereHas('transactions', function ($query) use ($from_time, $to_time) {
                    $query->whereBetween('transaction_time', [$from_time, $to_time]);
                });
            }
        });

        $records = $query->with(['savings.transactions'])->paginate(10);

        return $this->return_savings_staff_report_view($records, $request->start_date, $request->end_date, $request->start_time, $request->end_time);
    }

    public function add_transaction(Request $request)
    {

        if ($request->isMethod('post')) {
            // dd($request->all());
            $validatedData = $request->validate([
                'savings_id' => 'required|integer|exists:savings,id',
                'transaction_date_i' => 'required',
                'transaction_time_i' => 'required',
                'transaction_type_id_i' => 'required|integer|exists:savings_transaction_types,id',
                'transaction_amount_i' => 'required|string',
                'dea_cash_bank_account_i' => 'required|integer',
            ]);

            $amount = (float)number_format((float)str_replace(',', '', $validatedData['transaction_amount_i']), 2, '.', '');
            if ($amount <= 0) {
                return redirect()->back()->with('error', 'Invalid transaction amount');
            }

            // \Log::info('savingd id' . $validatedData['savings_id']);

            // Parse date and time fields
            $transactionDateTime = \Carbon\Carbon::createFromFormat('d/m/Y g:i A', $validatedData['transaction_date_i'] . ' ' . $validatedData['transaction_time_i']);

            $type = SavingsTransactionType::find($validatedData['transaction_type_id_i']);
            $savings = Savings::with('borrower')->find($validatedData['savings_id']);

            if (!$savings) {
                return redirect()->back()->with('error', 'Savings account not found');
            }

            try {
                $balance = convertFloat($savings->available_balance);
                if ($type->category === 'debit' && $amount > $balance) {
                    $savingsProduct = SavingsProduct::find($savings->savings_product_id);
                    if (!$savingsProduct || !$savingsProduct->allow_savings_overdrawn) {
                        return redirect()->back()->with('error', 'Insufficient balance and overdraft not allowed');
                    }
                }

                $user = auth()->user();
                $description = trim((string)$request->input('transaction_description_i', ''));
                $borrowerName = $savings->borrower
                    ? trim($savings->borrower->first_name . ' ' . $savings->borrower->last_name)
                    : '';
                $narrationBase = $type->category === 'credit' ? 'Savings Deposit' : 'Savings Withdrawal';
                $narration = $narrationBase . ' - ' . $savings->account_number . ($borrowerName !== '' ? ' - ' . $borrowerName : '');

                //check if there is money in the dea_cash_bank_account_i if it's a debit transaction
                // if ($type->category === 'credit') {
                //     $bankAccount = ChartOfAccount::find($validatedData['dea_cash_bank_account_i']);
                //     if (!$bankAccount) {
                //         return redirect()->back()->with('error', 'Selected cash/bank account not found');
                //     }   
                //     $bankBalance = convertFloat($bankAccount->balance);
                //     if ($amount > $bankBalance) {
                //         return redirect()->back()->with('error', 'Insufficient balance in the selected cash/bank account');
                //     }
                // }

                $batchRef = 'SAV' . $savings->id . '-' . (int)(microtime(true) * 1000);
                $events = [[
                    'savings_id' => $savings->id,
                    'borrower_id' => $savings->borrower_id,
                    'direction' => $type->category,
                    'amount' => $amount,
                    'second_leg_coa_id' => (int)$validatedData['dea_cash_bank_account_i'],
                    'transaction_date' => $transactionDateTime->format('Y-m-d'),
                    'transaction_time' => $transactionDateTime->format('H:i:s'),
                    'description' => $description !== '' ? $description : $narrationBase,
                    'narration' => $narration,
                    'reference' => $batchRef,
                    'company_id' => $user->company_id,
                    'branch_id' => $user->branch_id,
                    'link_id' => $savings->id,
                    'link_type' => 'savings',
                    'apply_holds' => true,
                    'status_id' => 'successful',
                    'staff_id' => $user->id,
                    'posted_by_user_id' => $user->id,
                    'posted_by_name' => trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')) ?: ($user->name ?? null),
                    'data' => [
                        'second_leg_coa_id' => (int)$validatedData['dea_cash_bank_account_i'],
                    ],
                ]];

                // dd($events);

                app(SavingsLedgerService::class)->postBatch($events, [
                    'batch_ref' => $batchRef,
                    'now' => now()->toDateTimeString(),
                ]);
            } catch (\Exception $e) {
                return redirect()->back()->with('error', 'Error processing transaction: ' . $e->getMessage());
            }

            // Redirect back or to the specified back URL
            $url = "/savings/view_savings_account?savings_id=$request->savings_id";
            return redirect($url)->with('success', 'Transaction added successfully');
        }



        if ($request->query('savings_id')) {
        } else {
            return redirect()->back()->with('error', 'Invalid Savings Account!');
        }

        $accounts = ChartOfAccount::whereIn('type', [9, 14])->get(); //select on cash/bank account

        $s = Savings::with('borrower', 'staff', 'transactions')->where('id', $request->query('savings_id'))->first();
        $types = SavingsTransactionType::all()->groupBy('category');
        return view('savings.add_transaction', compact('s', 'types', 'accounts'));
    }


    public function view_savings_account(Request $request)
    {

        if ($request->query('savings_id')) {
            $savings = Savings::with('borrower', 'staff', 'transactions')->where('id', $request->query('savings_id'))->first();


            if (!$savings || null == $savings->borrower) {
                return redirect('/borrowers/view_borrowers_branch')->with('error', 'No borrower found for this savings account!');
            }

            //get his other savings accounts, if any
            if ($savings) {
                $others = Savings::with('borrower', 'staff')->where('borrower_id', $savings->borrower_id)->get();
            }

            //Get transactions for this specific savings account
            $transactions = SavingsTransaction::with('borrower', 'savings', 'staff')
                ->where('savings_id', $savings->id)
                ->orderByDesc('id')
                ->paginate(100);

            // Borrower loans for overdraft/past-due summary in the savings view
            $loans = Loan::where('borrower_id', $savings->borrower_id)
                ->orderByDesc('id')
                ->get([
                    'id',
                    'loan_account_number',
                    'application_id',
                    'loan_status',
                    'past_due_principal',
                    'past_due_interest',
                ]);

            $staff = auth()->user()?->staff;
            $canEditSavings       = $staff && $staff->hasPermission('edit_savings_account');
            $canDeleteSavings     = $staff && $staff->hasPermission('delete_savings_account');
            $canCloseSavings      = $staff && $staff->hasPermission('close_savings_account');
            $canAddTransaction    = $staff && $staff->hasPermission('add_savings_transaction');
            $canRegenAccount      = $staff && $staff->hasPermission('regenerate_savings_account_number');
            $canViewStatement     = $staff && $staff->hasPermission('view_savings_statement');

            // Interest accruals
            $accrualMonth = $request->query('accrual_month');
            $accrualMonths = InterestAccrualDetails::where('link_id', $savings->id)
                ->where('link_type', 'savings')
                ->distinct()
                ->orderByDesc('month')
                ->pluck('month');

            $accrualsQuery = InterestAccrualDetails::where('link_id', $savings->id)
                ->where('link_type', 'savings')
                ->orderByDesc('accrual_date');

            if ($accrualMonth) {
                $accrualsQuery->where('month', $accrualMonth);
            }

            $accruals = $accrualsQuery->paginate(50, ['*'], 'accrual_page');

            return view('savings.view_savings_account', compact(
                'savings', 'others', 'transactions', 'loans',
                'canEditSavings', 'canDeleteSavings', 'canCloseSavings',
                'canAddTransaction', 'canRegenAccount', 'canViewStatement',
                'accruals', 'accrualMonths', 'accrualMonth'
            ));
        } else {

            return redirect()->back()->with('error', 'Invalid Savings Account!');
        }
    }


    public function showBulkUpdateForm(Request $request)
    {
        $previewData = [];

        if ($request->hasFile('csv_file')) {
            $filePath = $request->file('csv_file')->getRealPath();

            if (($handle = fopen($filePath, 'r')) !== false) {
                $header = null;

                while (($data = fgetcsv($handle, 0, ",")) !== false) {
                    if (!$header) {
                        $header = $data;
                        continue;
                    }

                    $row = array_combine($header, $data);


                    $row['Overdrawn Amount'] = floatval(str_replace(',', '', $row['Overdrawn Amount'] ?? 0));
                    $row['Fee Outstanding'] = floatval(str_replace(',', '', $row['Fee Outstanding'] ?? 0));
                    if ($row['Overdrawn Amount'] <= 0 &&  $row['Fee Outstanding'] <= 0) {

                        continue;
                    }
                    $previewData[] = $row;
                }

                fclose($handle);
            }
        }

        // dd($previewData);

        return view('savings.update_savings_balances', compact('previewData'));
    }


    public function bulkUpdateSavings(Request $request)
    {
        $request->validate([
            'balancesDataJson' => 'required',
        ]);

        $previewData = json_decode($request->input('balancesDataJson'), true);

        if (json_last_error() !== JSON_ERROR_NONE || empty($previewData)) {
            return back()->with('error', 'Invalid or empty data supplied.');
        }

        $balancesData = [];

        // Prepare data from CSV
        foreach ($previewData as $row) {
            $accountNo = $row['Account No.'] ?? null;
            $overdraft = floatval(str_replace(',', '', $row['Overdrawn Amount'] ?? 0));
            $fees      = floatval(str_replace(',', '', $row['Fee Outstanding'] ?? 0));

            if (!$accountNo || ($overdraft == 0 && $fees == 0)) {
                continue; // skip rows with zero balances
            }

            $balancesData[$accountNo] = [
                'overdraft_balance' => $overdraft,
                'overdraft_fees'    => $fees,
            ];
        }

        if (empty($balancesData)) {
            return back()->with('error', 'No valid rows to update.');
        }

        // Fetch savings accounts at once using old_account_number
        $savings = DB::table('savings')
            ->whereIn('old_account_number', array_keys($balancesData))
            ->select('id', 'old_account_number', 'borrower_id', 'company_id', 'branch_id', 'savings_product_id', 'available_balance')
            ->get();

        if ($savings->isEmpty()) {
            return back()->with('error', 'No matching savings accounts found.');
        }

        $now = now();
        $upsertData = [];
        $transactionData = [];
        $today = business_date($savings[0]->company_id);

        foreach ($savings as $saving) {
            $data = $balancesData[$saving->old_account_number];
            $availableImpact = (float) $data['overdraft_balance'] + (float) $data['overdraft_fees'];
            $balance = (float) $saving->available_balance - $availableImpact;

            $upsertData[] = [
                'id'                 => $saving->id,
                'overdraft_balance'  => $data['overdraft_balance'],
                'overdraft_fees'     => $data['overdraft_fees'],
                'borrower_id'        => $saving->borrower_id,
                'savings_product_id' => $saving->savings_product_id,
                'status'             => 'active', // or whatever default
                'updated_at'         => $today,
            ];

            // Prepare migration transaction log
            $transactionData[] = [
                'savings_id'             => $saving->id,
                'borrower_id'            => $saving->borrower_id,
                'transaction_type'       => 'debit',
                'transaction_amount'     => $availableImpact,
                'transaction_date'       => $today,
                'transaction_time'       => $now->format('H:i:s'),
                'transaction_description' => 'Migration opening balance',
                'debit'                  => $availableImpact,
                'credit'                 => 0,
                'balance'                => $balance,
                'company_id'             => $saving->company_id,
                'branch_id'              => $saving->branch_id,
                'reference'              => 'MIGRATION-' . Str::random(6),
                'status_id'              => 'successful',
                'category'               => 'migration',
                'created_at'             => $today,
                'updated_at'             => $today,
            ];
        }

        // Bulk upsert savings
        DB::table('savings')->upsert(
            $upsertData,
            ['id'], // unique key
            ['overdraft_balance', 'overdraft_fees', 'borrower_id', 'savings_product_id', 'status', 'updated_at']
        );

        $casesAvail = [];
        $ids = [];
        foreach ($savings as $saving) {
            $data = $balancesData[$saving->old_account_number];
            $impact = (float)$data['overdraft_balance'] + (float)$data['overdraft_fees'];
            $ids[] = (int) $saving->id;
            $casesAvail[] = "WHEN {$saving->id} THEN available_balance - {$impact}";
        }
        if (!empty($ids)) {
            $idsList = implode(',', $ids);
            $caseSqlAvail = "CASE id " . implode(' ', $casesAvail) . " END";
            DB::update("
                UPDATE savings
                SET available_balance = {$caseSqlAvail},
                    updated_at = ?
                WHERE id IN ({$idsList})
            ", [$today]);
        }

        // Bulk insert migration transactions
        DB::table('savings_transactions')->insert($transactionData);

        return back()->with('success', "Updated " . count($upsertData) . " savings accounts and logged opening balances successfully.");
    }




    function approve_savings_transactions_branch(Request $request)
    {
        if ($request->isMethod('post')) {

            $request->validate([
                'transaction_ids' => 'required|array',
                'transaction_ids.*' => 'integer'
            ]);

            $transactionIds = $request->input('transaction_ids');

            // dd($request->all());
            if (count($request->transaction_ids) > 0) {

                $affectedRows = DB::table('savings_transactions')
                    ->whereIn('id', $transactionIds)
                    ->update(['status_id' => 'approved']);

                if ($affectedRows > 0) {
                    return redirect()->back()->with('success', 'Selected transactions have been approved.');
                } else {
                    return redirect()->back()->with('error', 'No transactions were updated.');
                }
            }
        }

        $transactions = SavingsTransaction::with('borrower', 'savings', 'staff')
            ->where('status_id', 'pending')
            ->get();

        return view('savings.approve_savings_transactions_branch', compact('transactions'));
    }

    function bulk_delete_savings_txn()
    {
        $records = SavingsTransaction::with(['savings'])->paginate(10);
        $data = [
            'records' => $records
        ];
        return view('savings.bulk_delete_savings_transactions_branch', $data);
    }

    function bulk_delete_savings_txn_post(Request $request)
    {
        $txn_ids = $request->txn_ids ?? [];

        if (count($txn_ids) < 1) {
            return back()->with('error', 'You did not select any transaction!');
        }
        $d = DB::table('savings_transactions')->whereIn('id', $txn_ids)->delete();

        if ($d) {
            return back()->with('success', 'Selected Transactions deleted successfully!');
        }
        return back()->with('error', 'Something went wrong and so could not delete!');
    }

    function add_bulk_transactions()
    {
        $savings_txn_types = SavingsTransactionType::all();
        $savings_accounts = Savings::all();
        $banks = ChartOfAccount::all();
        // dd($banks);
        $data = [
            'savings_txn_types' => $savings_txn_types,
            'savings_accounts' => $savings_accounts,
            'banks' => $banks,
        ];
        return view('savings.add_bulk_transactions', $data);
    }

    function view_savings_product()
    {
        // dd("wawu");
        $records = SavingsProduct::all();;
        $data = [
            'records' => $records,
        ];
        return view('savings.view_savings_product', $data);
    }

    function add_savings_product(Request $request, $id = null)
    {

        $branches = Branch::where('home_branch_id', auth()->user()->company_id)->get();
        $chartOfAccounts = ChartOfAccount::where('company_id', auth()->user()->company_id)->get();
        $data = [
            'branches' => $branches,
            'chartOfAccounts' => $chartOfAccounts,
        ];

        $savings_product = null; // Set default to null
        $mapping = null;

        if ($id) {
            $savings_product = SavingsProduct::find($id);
            $query = $request->query('p');
            $resolvedType = ($query && in_array($query, ['fixed_deposit', 'placement', 'target_savings']))
                ? $query
                : ($savings_product?->account_type ?? '');
            $mappingType = in_array($resolvedType, ['fixed_deposit', 'placement', 'target_savings'])
                ? $resolvedType
                : 'savings';
            $mapping = $savings_product ? AccountGlMapping::where('product_type', $mappingType)->where('product_id', $savings_product->id)->first() : null;
        }

        $type = $resolvedType ?? ($request->query('p') ?? '');

        return view('savings.add_savings_product', compact('data', 'savings_product', 'mapping', 'type'));
    }




    public function closeSavingsAccount(Request $request)
    {
        $savingsId = $request->query('savings_id');
        $status = $request->query('status');

        // Find the savings account
        $savings = Savings::find($savingsId);

        // Check if the savings account exists
        if (!$savings) {
            return redirect()->back()->with('error', 'Savings account not found!');
        }

        // Validate the status parameter to ensure it's either 'Open' or 'Closed'
        if (!in_array($status, ['Open', 'Closed'])) {
            return redirect()->back()->with('error', 'Invalid status value!');
        }

        // Update the status
        $savings->status = $status;
        $savings->save();

        // Success message based on the status
        $message = $status === 'Closed' ? 'Savings account closed successfully!' : 'Savings account opened successfully!';

        return redirect()->back()->with('success', $message);
    }


    //delete Borrower function
    public function deleteBorrower(Request $request)
    {
        $borrowerId = $request->query('borrower_id');

        // Find the borrower
        $borrower = Borrower::find($borrowerId);

        // Check if the borrower exists
        if (!$borrower) {
            return redirect()->back()->with('error', 'Borrower not found!');
        }

        try {
            //get thes avings accounts associated with this borrower
            $savingsAccounts = Savings::where('borrower_id', $borrowerId)->get();

            // Refuse before deleting anything when an account still holds money:
            // its balance and GL postings would be orphaned.
            foreach ($savingsAccounts as $savings) {
                $blocker = $savings->deletionBlocker();
                if ($blocker !== null) {
                    return redirect()->back()->with('error', "Cannot delete the borrower: savings account {$savings->account_number} {$blocker}. Move or close the balance first.");
                }
            }

            $guard = app(\App\Services\DeletionGuard::class);
            $blockers = $guard->forBorrower($borrower);
            if ($blockers) {
                return redirect()->back()->with('error', $guard->message("{$borrower->first_name} {$borrower->last_name}", $blockers));
            }

            $loanCount = Loan::where('borrower_id', $borrowerId)->count();

            DB::transaction(function () use ($borrowerId, $borrower, $savingsAccounts) {
                //get all loans associate with this borrower
                $loans = Loan::where('borrower_id', $borrowerId)->get();
                if ($loans->isNotEmpty()) {
                    //delete all loan transactions associated with this borrower
                    foreach ($loans as $loan) {
                        LoanAccountTransaction::where('loan_id', $loan->id)->delete();
                    }
                    //then delete all loans associated with this borrower
                    Loan::where('borrower_id', $borrowerId)->delete();
                }

                foreach ($savingsAccounts as $savings) {
                    SavingsTransaction::where('savings_id', $savings->id)->delete();
                    // One model at a time, so Savings' deleting guard runs for each account.
                    $savings->delete();
                }

                // Delete the borrower
                $borrower->delete();
            });

            $name = trim("{$borrower->first_name} {$borrower->last_name}");
            app(AuditLogService::class)->log([
                'category'     => 'borrowers',
                'action'       => 'delete',
                'severity'     => 'critical',
                'subject_type' => Borrower::class,
                'subject_id'   => $borrower->id,
                'message'      => "Deleted borrower #{$borrower->id} {$name} ({$borrower->phone})",
                'meta'         => [
                    'outcome'      => 'success',
                    // Identifying details only; encrypted PII (BVN/NIN/DOB) stays out of the trail
                    'deleted_data' => [
                        'borrower'         => $borrower->only(['id', 'unique_number', 'title', 'first_name', 'middle_name', 'last_name', 'business_name', 'phone', 'email', 'branch_id', 'created_at']),
                        'savings_accounts' => $savingsAccounts->pluck('account_number')->all(),
                        'loans_deleted'    => $loanCount,
                    ],
                ],
            ], $request);

            // Return success message in JSON format
            return redirect()->back()->with('success', 'Borrower deleted successfully!');
        } catch (\Exception $e) {
            // Return error in JSON format
            return redirect()->back()->with('error', 'Failed to delete the borrower: ' . $e->getMessage());
        }
    }

    public function deleteSavingsAccount(Request $request)
    {
        $savingsId = $request->query('savings_id');

        // Find the savings account
        $savings = Savings::find($savingsId);
             
        // Check if the savings account exists
        if (!$savings) {
            return redirect('/savings/view_savings_branch')->with('error', 'Savings account not found!');
        }

        try {
            $guard = app(\App\Services\DeletionGuard::class);
            $blockers = $guard->forSavings($savings);
            if ($blockers) {
                return redirect()->back()->with('error', $guard->message("savings account {$savings->account_number}", $blockers));
            }

            //delete all savings transactions associated with this account
            SavingsTransaction::where('savings_id', $savingsId)->delete();
            // Delete the savings account
            $savings->delete();

            // Return success message in JSON format
            return redirect('/savings/view_savings_branch')->with('success', 'Savings account deleted successfully!');
        } catch (\Exception $e) {
            // Return error in JSON format
            return redirect()->back()->with('error', 'Failed to delete the savings account: ' . $e->getMessage());
        }
    }



    function add_savings_product_post(Request $request, $id = null)
    {


        if (!$id) {
            $rules = [
                'product_name' => 'required|string|max:255',
                'account_type' => 'required|string|max:255',
                'interest_rate_per_annum' => 'sometimes|numeric|min:0',
                'interest_method' => 'sometimes|string', // Assuming two types: fixed or variable
                'interest_posting_frequency' => 'sometimes|string', // Adjust based on valid options
                'when_should_interest_be_added' => 'sometimes|string', // Adjust based on valid options
                'minimum_balance_for_interest_rate' => 'sometimes|numeric|min:0',
                'allow_savings_overdrawn' => 'sometimes|boolean',
                'minimum_balance_for_withdrawal' => 'sometimes|numeric',
                'allow_duplicate_transactions' => 'sometimes',
                'branches' => 'sometimes|array', // This assumes branches is an array
                'branches.*' => 'integer|exists:branches,id', // Each branch should be an existing ID in branches table
            ];
            $request->validate($rules);
        }

        $request->validate(['display_name' => 'nullable|string|max:60']);
        $rateTiers = $this->validatedRateTiers($request);

        $payload = [
            'product_name' => $request->product_name,
            'account_type' => $request->account_type,
            'interest_method' => $request->interest_method,
            'interest_posting_frequency' => $request->interest_posting_frequency,
            'when_should_interest_be_added' => $request->when_should_interest_be_added,
            'minimum_balance_for_interest_rate' => $request->minimum_balance_for_interest_rate,
            'allow_savings_overdrawn' => $request->allow_savings_overdrawn,
            'minimum_balance_for_withdrawal' => $request->minimum_balance_for_withdrawal,
            'allow_duplicate_transactions' => $request->allow_duplicate_transactions,
            'branch_ids' => implode(',', $request->branches ?? []),
            'branch_id' => auth()->user()->branch_id,
            'company_id' => auth()->user()->company_id,
            'withholding_tax_rate' => $request->withholding_tax_rate,
            'cot_rate' => $request->cot_rate ?? 0.1,
            'penalty_rate' => $request->penalty_rate,
            'max_withdrawal_count' => $request->filled('max_withdrawal_count') ? (int) $request->max_withdrawal_count : null,
        ];

        // The fixed deposit form no longer renders the flat rate (FD prices from its rate
        // tiers), so only write it when the form sent it — otherwise an FD save wipes it.
        if ($request->has('interest_rate_per_annum')) {
            $payload['interest_rate_per_annum'] = $request->interest_rate_per_annum;
        }

        // Only the fixed deposit and target savings forms render this field; an unconditional
        // assignment would wipe it whenever the product is saved from any other form.
        if ($request->has('display_name')) {
            $payload['display_name'] = trim((string) $request->display_name) ?: null;
        }

        //if edit
        if ($id) {
            // dd($payload);
            $savingsProduct = SavingsProduct::findOrFail($id);
            // dd($savingsProduct);
            $savingsProduct->update($payload);
            $this->applyRateTiers($savingsProduct, $rateTiers, $request);
            // $savingsProduct->branches()->sync($request->branches ?? []);
            $productType = $request->type ?: $request->account_type;
            $mappingType = in_array($productType, ['fixed_deposit', 'placement', 'target_savings']) ? $productType : 'savings';
            $glMapping = AccountGlMapping::where('product_type', $mappingType)->where('product_id', $savingsProduct->id)->first();

            if ($glMapping) {
                //save the GL mapping for this product
                $glMapping->product_type =  $request->account_type;
                $glMapping->product_id = $savingsProduct->id;
                $glMapping->control_gl = $request->control_gl;
                $glMapping->interest_expense_gl = $request->interest_expense_gl ?? null;
                $glMapping->interest_payable_gl = $request->interest_payable_gl ?? null;
                $glMapping->interest_receivable_gl = $request->interest_receivable_gl ?? null;
                $glMapping->interest_income_gl = $request->interest_income_gl ?? null;
                $glMapping->overdraft_gl = $request->overdraft_gl ?? null;
                $glMapping->wht_gl = $request->wht_gl ?? null;
                $glMapping->cot_income_gl = $request->cot_income_gl ?? null;
                $glMapping->penalty_gl = $request->penalty_gl ?? null;
                // Only the target savings form renders this field; a blind assignment would
                // wipe a fees GL that the savings fee listeners still fall back to.
                if ($request->has('fees_income_gl')) {
                    $glMapping->fees_income_gl = $request->fees_income_gl ?: null;
                }
                $glMapping->upfront_interest_gl = $request->upfront_interest_gl ?? null;
                $glMapping->branch_id = auth()->user()->branch_id;
                $glMapping->bank_gl = $request->bank_gl ?? null;
                $glMapping->company_id = auth()->user()->company_id;

                // Save to the database
                $glMapping->save();

                return redirect('/admin/view_savings_products')->with('success', 'Product added succesfully');
            } else {
                $glMapping = new AccountGlMapping();
                $glMapping->product_type =  $request->account_type;
                $glMapping->product_id = $savingsProduct->id;
                $glMapping->control_gl = $request->control_gl;
                $glMapping->interest_expense_gl = $request->interest_expense_gl ?? null;
                $glMapping->interest_payable_gl = $request->interest_payable_gl ?? null;
                $glMapping->interest_receivable_gl = $request->interest_receivable_gl ?? null;
                $glMapping->interest_income_gl = $request->interest_income_gl ?? null;
                $glMapping->overdraft_gl = $request->overdraft_gl ?? null;
                $glMapping->wht_gl = $request->wht_gl ?? null;
                $glMapping->cot_income_gl = $request->cot_income_gl ?? null;
                $glMapping->penalty_gl = $request->penalty_gl ?? null;
                // Only the target savings form renders this field; a blind assignment would
                // wipe a fees GL that the savings fee listeners still fall back to.
                if ($request->has('fees_income_gl')) {
                    $glMapping->fees_income_gl = $request->fees_income_gl ?: null;
                }
                $glMapping->upfront_interest_gl = $request->upfront_interest_gl ?? null;
                $glMapping->branch_id = auth()->user()->branch_id;
                $glMapping->company_id = auth()->user()->company_id;
                $glMapping->bank_gl = $request->bank_gl ?? null;

                // Save to the database
                $glMapping->save();

                return redirect('/admin/view_savings_products')->with('success', 'Product added succesfully');
            }
        } else {
            // dd($payload);
            $savingsProduct = SavingsProduct::where('account_type', $request->account_type)->where("product_name", $request->product_name)->first();
            if ($savingsProduct) {
                return back()->with('error', 'Product already exist');
            }
            $created = SavingsProduct::create($payload);
            $this->applyRateTiers($created, $rateTiers, $request);

            if ($created) {

                //save the GL mapping for this product
                $glMapping = new AccountGlMapping();
                $glMapping->product_type =  $request->account_type;
                $glMapping->product_id = $created->id;
                $glMapping->control_gl = $request->control_gl;
                $glMapping->interest_expense_gl = $request->interest_expense_gl ?? null;
                $glMapping->interest_payable_gl = $request->interest_payable_gl ?? null;
                $glMapping->interest_receivable_gl = $request->interest_receivable_gl ?? null;
                $glMapping->interest_income_gl = $request->interest_income_gl ?? null;
                $glMapping->overdraft_gl = $request->overdraft_gl ?? null;
                $glMapping->wht_gl = $request->wht_gl ?? null;
                $glMapping->cot_income_gl = $request->cot_income_gl ?? null;
                $glMapping->penalty_gl = $request->penalty_gl ?? null;
                // Only the target savings form renders this field; a blind assignment would
                // wipe a fees GL that the savings fee listeners still fall back to.
                if ($request->has('fees_income_gl')) {
                    $glMapping->fees_income_gl = $request->fees_income_gl ?: null;
                }
                $glMapping->upfront_interest_gl = $request->upfront_interest_gl ?? null;
                $glMapping->branch_id = auth()->user()->branch_id;
                $glMapping->company_id = auth()->user()->company_id;
                $glMapping->bank_gl = $request->bank_gl ?? null;
                $glMapping->save();

                return redirect('/admin/view_savings_products')->with('success', 'Product added succesfully');
            }
        }

        return back()->with('error', 'Product could no be saved');
    }

    public function deleteSavingsProduct(int $id)
    {
        $product = SavingsProduct::findOrFail($id);

        if ($product->savings()->exists()) {
            return redirect('/admin/view_savings_products')
                ->with('error', 'Cannot delete: savings accounts are linked to this product.');
        }

        // Target savings and fixed deposit plans post through their product's GL mapping
        // until they are paid out, so the product cannot go while any are booked under it.
        if (FixedDeposit::where('savings_product_id', $product->id)->exists()) {
            return redirect('/admin/view_savings_products')
                ->with('error', 'Cannot delete: target savings or fixed deposit plans are linked to this product.');
        }

        // Loan and other product mappings share the product_id space, so only this savings
        // product's own mappings may go.
        AccountGlMapping::where('product_id', $product->id)
            ->whereIn('product_type', ['savings', 'target_savings', 'fixed_deposit'])
            ->delete();
        $product->delete();

        return redirect('/admin/view_savings_products')->with('success', 'Product deleted successfully.');
    }

    public function add_bulk_transactions_post(Request $request)
    {
        $inputData = $request->all();
        $events = [];
        $rowCount = count($inputData['savingsid_a']);

        for ($i = 0; $i < $rowCount; $i++) {
            $savingsId = $inputData['savingsid_a'][$i] ?? null;
            $amount = $inputData['transaction_amount'][$i] ?? null;
            $typeId = $inputData['transaction_type_id'][$i] ?? null;
            $date = $inputData['transaction_date'][$i] ?? null;
            $time = $inputData['transaction_time'][$i] ?? null;
            $description = $inputData['transaction_description'][$i] ?? null;
            $bankAccount = $inputData['dea_cash_bank_account'][$i] ?? null;

            // Check for null values (except description)
            if (is_null($savingsId) || is_null($amount) || is_null($typeId) || is_null($date) || is_null($time) || is_null($bankAccount)) {
                continue; // Skip this row if any of the required values are null
            }

            // Fetch the savings record and transaction type
            $savings = Savings::where("id", $savingsId)->first(['id', 'borrower_id', 'staff_id', 'account_number', 'company_id', 'branch_id']);
            $txn_type = SavingsTransactionType::where("id", $typeId)->first(['id', 'category']);
            if (!$savings || !$txn_type) {
                continue;
            }
            $amount_ = str_replace(',', '', $amount);

            $events[] = [
                'borrower_id' => $savings->borrower_id,
                'savings_id' => $savings->id,
                'direction' => $txn_type->category === 'debit' ? 'debit' : 'credit',
                'amount' => (float) $amount_,
                'transaction_date' => $date,
                'transaction_time' => $time,
                'narration' => $description ?? 'Bulk Savings Posting',
                'description' => $description ?? 'Bulk Savings Posting',
                'reference' => 'BULK-SAV-' . $savings->id . '-' . $i . '-' . (int) (microtime(true) * 1000),
                'company_id' => auth()->user()->company_id,
                'branch_id' => auth()->user()->branch_id,
                'link_id' => $savings->id,
                'link_type' => 'savings',
                'staff_id' => $savings->staff_id,
                'skip_second_leg' => false,
                'second_leg_coa_id' => (int) $bankAccount,
                'apply_holds' => $txn_type->category === 'credit',
                'status' => 'approved',
                'data' => [
                    'source' => 'bulk_savings_transactions',
                    'bank_account_id' => (int) $bankAccount,
                    'transaction_type_id' => (int) $typeId,
                ],
            ];
        }

        if (!empty($events)) {
            app(SavingsLedgerService::class)->postBatch($events, [
                'batch_ref' => 'BULK-SAV-' . (int) (microtime(true) * 1000),
            ]);
        }

        return back()->with("success", "Bulk transactions posted successfully.");
    }


    public function process_savings_accounts(Request $request)
    {
        $pageCurrent = $request->query('page_current');
        $borrowerId = $request->query('borrower_id');

        // Validate the query params
        if ($pageCurrent !== 'view_savings_borrower' || !$borrowerId) {
            return response()->json(['error' => 'Invalid parameters'], 400);
        }

        // Fetch savings accounts for the given borrower ID
        $savingsAccounts = Savings::with(['borrower', 'business'])
            ->where('borrower_id', $borrowerId)
            ->get();
        // dd($savingsAccounts);

        // Prepare the savings account data for the response
        $data = [];
        foreach ($savingsAccounts as $account) {

            $displayName = $account->display_name;

            $data[] = [
                "<a type=\"button\" class=\"btn btn-default btn-xs\" href=\"/savings/view_savings_account?savings_id={$account->id}\">
                <span class=\"fa fa-arrow\" aria-hidden=\"true\"></span> View
            </a>",
                "<b>{$displayName}</b>",
                $account->account_number,
                $account->savings_product->product_name,
                number_format($account->available_balance, 2),
                date('d/m/Y', strtotime($account->lastTransaction()->created_at ?? now())) . "<br>" . number_format($account->lastTransaction()->transaction_amount ?? 0, 2),
                "<span class=\"label label-primary\">Active</span>"
            ];
        }

        // Return the JSON response
        return response()->json([
            'draw' => 1,
            'recordsTotal' => count($savingsAccounts),
            'recordsFiltered' => count($savingsAccounts),
            'data' => $data
        ]);
    }


    public function process_savings_transactions(Request $request)
    {
        // Retrieve query parameters
        $pageCurrent = $request->query('page_current');
        $borrower_id = $request->query('borrower_id');

        // Validate the query params
        if ($pageCurrent == 'view_savings_borrower' && $borrower_id) {
            // Fetch transactions for the given savings ID
            $transactions = DB::table('savings_transactions')
                ->where(fn ($q) => \App\Scopes\HideAbandonedTransactionsScope::exclude($q, 'status_id'))
                ->where('savings_id', $borrower_id)
                ->get();
        }

        if ($pageCurrent == 'approve_savings_transactions_branch') {
            // Fetch transactions for the given savings ID
            $transactions = SavingsTransaction::with('borrower', 'savings', 'staff')
                ->where('status_id', 'pending')
                ->get();
        }



        // Prepare the transaction data for the response
        $data = [];
        foreach ($transactions as $transaction) {
            // @dd($transaction);
            $data[] = [
                '',
                "
        <div class=\"btn-group-horizontal\">
            <a type=\"button\" class=\"btn bg-white btn-xs text-bold\" href=\"/savings_transactions/add_transaction?edit_transaction=1&transaction_id={$transaction->id}\">Edit</a>
            <a type=\"button\" class=\"btn bg-white btn-xs text-bold confirm_action\" href=\"/savings/view_savings_account?delete_transaction=delete&transaction_id={$transaction->id}\" actionconfirm=\"Delete\">Delete</a>
        </div>",
                $transaction->transaction_type != 5 ?  number_format($transaction->transaction_amount, 2) : '',
                $transaction->transaction_type == 5 ?  number_format($transaction->transaction_amount, 2) : '',
                date('d/m/Y', strtotime($transaction->transaction_date)) . "<br>" . date('g:i a', strtotime($transaction->transaction_time)),

                $transaction->borrower->name() ?? 'Borrower Name',

                $transaction->savings->account_number ?? 'Account Number',
                $transaction->staff->first_name ?? 'N/A',
                $transaction->staff->time ?? 'N/A',
            ];
        }

        // Return the JSON response
        return response()->json([
            'draw' => 1,
            'recordsTotal' => count($transactions),
            'recordsFiltered' => count($transactions),
            'data' => $data
        ]);
    }

    public function regenerateAccountNumber(int $savings_id)
    {
        $savings = Savings::withoutGlobalScopes()->with('borrower')->find($savings_id);

        if (! $savings) {
            return redirect()->back()->with('error', 'Savings account not found.');
        }

        $borrower = $savings->borrower;
        if (! $borrower) {
            return redirect()->back()->with('error', 'Borrower not found for this savings account.');
        }

        if (config('virtualaccounts.default') !== 'rexapp') {
            return redirect()->back()->with('error', 'This action requires the RexApp virtual account provider.');
        }

        try {
            $adapter  = app(RexAppAdapter::class);
            $response = $adapter->createVirtualAccount([
                'borrower_id' => $borrower->id,
                'first_name'  => $borrower->first_name,
                'last_name'   => $borrower->last_name,
                'email'       => $borrower->email ?? '',
                'phone'       => $borrower->phone ?? '',
                'company_id'  => $savings->company_id,
                'branch_id'   => $savings->branch_id,
            ]);
        } catch (\Throwable $e) {
            Log::error('regenerateAccountNumber: RexApp call failed', [
                'savings_id' => $savings_id,
                'error'      => $e->getMessage(),
            ]);
            return redirect()->back()->with('error', 'Failed to provision account from RexApp: ' . $e->getMessage());
        }

        $newAccountNumber = $response['account_number'] ?? null;
        if (empty($newAccountNumber)) {
            return redirect()->back()->with('error', 'RexApp returned an empty account number.');
        }

        $oldAccountNumber = $savings->account_number;

        Log::info('regenerateAccountNumber: replacing account number', [
            'savings_id'         => $savings_id,
            'old_account_number' => $oldAccountNumber,
            'new_account_number' => $newAccountNumber,
            'changed_by'         => Auth::id(),
        ]);

        // Update savings — balance and account_name are intentionally not touched
        $savings->update([
            'old_account_number' => $oldAccountNumber,
            'account_number'     => $newAccountNumber,
            'nuban'              => $newAccountNumber,
            'bank_name'          => $response['bank_name'] ?? $savings->bank_name,
            'sort_code'          => $response['bank_code'] ?? $savings->sort_code,
            'savings_description'=> $response['account_reference'] ?? $savings->savings_description,
        ]);

        // Invalidate stale name enquiry cache for the old account number
        DB::table('name_enquiries')
            ->where('provider_code', 'rexapp')
            ->where('service_type', 'REX_ACCOUNT_ENQUIRY')
            ->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(raw_response, '$.data.accountNumber')) = ?", [$oldAccountNumber])
            ->delete();

        return redirect("/savings/view_savings_account?savings_id={$savings_id}")
            ->with('success', "Account number updated from {$oldAccountNumber} to {$newAccountNumber}.");
    }

    // ── Transaction Fees ──────────────────────────────────────────────────────

    public function product_fees(Request $request, int $id)
    {
        $product = SavingsProduct::withoutGlobalScopes()->findOrFail($id);
        $fees    = SavingsProductFee::where('savings_product_id', $id)->orderBy('id')->get();
        $chartOfAccounts = ChartOfAccount::where('company_id', auth()->user()->company_id)->orderBy('name')->get();
        $active  = 'savings';

        return view('savings.product_fees', compact('product', 'fees', 'chartOfAccounts', 'active'));
    }

    public function store_product_fee(Request $request, int $id)
    {
        $product = SavingsProduct::withoutGlobalScopes()->findOrFail($id);

        $request->validate([
            'name'                    => 'required|string|max:255',
            'fee_type'                => 'required|in:flat,percentage',
            'fee_value'               => 'required|numeric|min:0',
            'cap_amount'              => 'nullable|numeric|min:0',
            'applies_to'              => 'required|string|max:100',
            'min_transaction_amount'  => 'nullable|numeric|min:0',
            'max_transaction_amount'  => 'nullable|numeric|min:0',
            'income_gl_id'            => 'nullable|integer|exists:chart_of_accounts,id',
            'caution_fee_mode'        => 'nullable|in:debit,lock',
            'lock_release_txn_count'  => 'nullable|integer|min:1',
            'is_active'               => 'nullable|boolean',
        ]);

        // Transaction-amount thresholds mean nothing for the one-off caution fee.
        $isCautionFee = $request->applies_to === SavingsProductFee::CAUTION_FEE_TRIGGER;
        $cautionMode = SavingsProductFee::cautionModeFields($isCautionFee, $request->caution_fee_mode, $request->lock_release_txn_count);

        $slug = SavingsProductFee::slugForSave(
            $request->name,
            $request->applies_to,
            $request->fee_type,
            $request->income_gl_id,
            fn ($s) => SavingsProductFee::where('savings_product_id', $product->id)->where('slug', $s)->exists(),
            requiresIncomeGl: $cautionMode['caution_fee_mode'] === SavingsProductFee::CAUTION_MODE_DEBIT,
        );

        SavingsProductFee::create([
            'savings_product_id'     => $product->id,
            'name'                   => $request->name,
            'slug'                   => $slug,
            'fee_type'               => $request->fee_type,
            'fee_value'              => $request->fee_value,
            'cap_amount'             => $request->fee_type === 'percentage' ? ($request->cap_amount ?: null) : null,
            'applies_to'             => $request->applies_to,
            'min_transaction_amount' => $isCautionFee ? null : ($request->min_transaction_amount ?: null),
            'max_transaction_amount' => $isCautionFee ? null : ($request->max_transaction_amount ?: null),
            'income_gl_id'           => $request->income_gl_id ?: null,
            'is_active'              => $request->boolean('is_active', true),
        ] + $cautionMode);

        return redirect("/savings/product/{$id}/fees")->with('message', 'Fee added successfully.');
    }

    public function update_product_fee(Request $request, int $feeId)
    {
        $fee = SavingsProductFee::findOrFail($feeId);

        $request->validate([
            'name'                    => 'required|string|max:255',
            'fee_type'                => 'required|in:flat,percentage',
            'fee_value'               => 'required|numeric|min:0',
            'cap_amount'              => 'nullable|numeric|min:0',
            'applies_to'              => 'required|string|max:100',
            'min_transaction_amount'  => 'nullable|numeric|min:0',
            'max_transaction_amount'  => 'nullable|numeric|min:0',
            'income_gl_id'            => 'nullable|integer|exists:chart_of_accounts,id',
            'caution_fee_mode'        => 'nullable|in:debit,lock',
            'lock_release_txn_count'  => 'nullable|integer|min:1',
            'is_active'               => 'nullable|boolean',
        ]);

        $isCautionFee = $request->applies_to === SavingsProductFee::CAUTION_FEE_TRIGGER;
        $cautionMode = SavingsProductFee::cautionModeFields($isCautionFee, $request->caution_fee_mode, $request->lock_release_txn_count);

        // Keeps the fee's slug, except when it becomes (or stops being) the
        // Caution fee — that one is identified by its reserved slug.
        $slug = SavingsProductFee::slugForSave(
            $request->name,
            $request->applies_to,
            $request->fee_type,
            $request->income_gl_id,
            fn ($s) => SavingsProductFee::where('savings_product_id', $fee->savings_product_id)
                ->where('slug', $s)
                ->where('id', '!=', $fee->id)
                ->exists(),
            $fee->slug,
            requiresIncomeGl: $cautionMode['caution_fee_mode'] === SavingsProductFee::CAUTION_MODE_DEBIT,
        );

        $fee->update([
            'name'                   => $request->name,
            'slug'                   => $slug,
            'fee_type'               => $request->fee_type,
            'fee_value'              => $request->fee_value,
            'cap_amount'             => $request->fee_type === 'percentage' ? ($request->cap_amount ?: null) : null,
            'applies_to'             => $request->applies_to,
            'min_transaction_amount' => $isCautionFee ? null : ($request->min_transaction_amount ?: null),
            'max_transaction_amount' => $isCautionFee ? null : ($request->max_transaction_amount ?: null),
            'income_gl_id'           => $request->income_gl_id ?: null,
            'is_active'              => $request->boolean('is_active'),
        ] + $cautionMode);

        return redirect("/savings/product/{$fee->savings_product_id}/fees")->with('message', 'Fee updated successfully.');
    }

    public function delete_product_fee(Request $request, int $feeId)
    {
        $fee = SavingsProductFee::findOrFail($feeId);
        $productId = $fee->savings_product_id;
        $fee->delete();

        return redirect("/savings/product/{$productId}/fees")->with('message', 'Fee deleted.');
    }

    public function toggle_product_fee(Request $request, int $feeId)
    {
        $fee = SavingsProductFee::findOrFail($feeId);
        $fee->update(['is_active' => ! $fee->is_active]);
        $status = $fee->is_active ? 'activated' : 'deactivated';

        return redirect("/savings/product/{$fee->savings_product_id}/fees")->with('message', "Fee {$status}.");
    }

    /**
     * Interest-rate tiers from the fixed deposit / target savings form, or null
     * when the form had no tiers section (any other product type) so a save
     * never touches tiers it did not show. Fully blank rows are dropped; an
     * empty list clears the tiers (FD then prices from the code fallback,
     * target savings from its default rate — see ProductRateResolver).
     *
     * @return array<int, array{min_days: int, rate: float}>|null
     */
    private function validatedRateTiers(Request $request): ?array
    {
        if (! $request->boolean('rate_tiers_present')
            || ! in_array($request->account_type, ['fixed_deposit', 'target_savings'], true)) {
            return null;
        }

        $rows = collect($request->input('rate_tiers', []))
            ->filter(fn ($row) => is_array($row) && (filled($row['min_days'] ?? null) || filled($row['rate'] ?? null)))
            ->values()
            ->all();

        $request->merge(['rate_tiers' => $rows]);
        $request->validate([
            'rate_tiers' => 'array',
            'rate_tiers.*.min_days' => 'required|integer|min:1|max:3650|distinct',
            'rate_tiers.*.rate' => 'required|numeric|min:0|max:100',
        ], [
            'rate_tiers.*.min_days.distinct' => 'Each rate tier needs a different minimum number of days.',
            'rate_tiers.*.min_days.required' => 'Every rate tier needs a minimum number of days.',
            'rate_tiers.*.rate.required' => 'Every rate tier needs a rate.',
        ]);

        return collect($rows)
            ->map(fn ($row) => ['min_days' => (int) $row['min_days'], 'rate' => round((float) $row['rate'], 2)])
            ->sortBy('min_days')
            ->values()
            ->all();
    }

    /**
     * Save tiers into configuration.tiers, keeping any other configuration keys,
     * and audit the change — these rates decide what customers earn.
     */
    private function applyRateTiers(SavingsProduct $product, ?array $tiers, Request $request): void
    {
        if ($tiers === null) {
            return;
        }

        $config = is_array($product->configuration) ? $product->configuration : [];
        // Normalised like $tiers — JSON reads 21.0 back as 21, which would otherwise
        // count as a change (and an audit entry) on every unchanged save.
        $before = collect($config['tiers'] ?? [])
            ->filter(fn ($tier) => is_array($tier) && isset($tier['min_days'], $tier['rate']))
            ->map(fn ($tier) => ['min_days' => (int) $tier['min_days'], 'rate' => round((float) $tier['rate'], 2)])
            ->sortBy('min_days')
            ->values()
            ->all();

        if ($tiers === $before) {
            return;
        }

        if ($tiers) {
            $config['tiers'] = $tiers;
        } else {
            unset($config['tiers']);
        }

        $product->configuration = $config ?: null;
        $product->save();

        app(AuditLogService::class)->log([
            'action' => 'savings_product_rate_tiers_updated',
            'category' => 'savings_products',
            'severity' => 'critical',
            'message' => "Interest rate tiers changed on {$product->account_type} product #{$product->id} ({$product->product_name}).",
            'subject_type' => SavingsProduct::class,
            'subject_id' => $product->id,
            'meta' => ['before' => $before, 'after' => $tiers],
        ], $request);
    }
}
