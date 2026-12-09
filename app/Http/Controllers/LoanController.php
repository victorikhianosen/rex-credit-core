<?php

namespace App\Http\Controllers;

use Illuminate\Validation\Rule;
use App\Exports\RepaymentScheduleExport;
use App\Http\Helpers\CsvLoanClosureMapper;
use App\Models\Borrower;
use App\Services\LoanClosureService;
use Illuminate\Http\Request;
use App\Models\LoanProduct;
use App\Models\Repayment;
use App\Models\Branch;
use App\Models\Guarantor;
use App\Models\Loan;
use Illuminate\Support\Facades\DB;
use App\Models\LoanCollateralLoan;
use App\Models\LoanComment;
use App\Models\LoanFile;
use App\Models\KycDocument;
use App\Models\LoanStatus;
use App\Models\LoanStatusHistory;
use App\Models\Savings;
use App\Models\Schedule;
use App\Models\ChartOfAccount;
use App\Models\AccountGlMapping;
use App\Models\AccountType;
use App\Models\LoanFee;
use App\Models\LoanFeesValue;
use App\Models\LoanAccountTransaction;
use App\Models\Journal;
use App\Models\LoanApplication;
use App\Models\LoanFormSchema;
use App\Models\SavingsTransaction;
use App\Models\Staff;
use App\Services\LoanService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use DateTime;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Mail;
use App\Services\ChartOfAccountService;



class LoanController extends Controller
{
    function view_loans_branch()
    {

        //Quickly update loan status for this company
        // $this->updateLoanstatus();

        return view('loans.view_loans_branch');
    }


    function view_loans_borrower()
    {
        // dd('asd');
        $borrower_id = '';
        if (request()->has('borrower_id')) {
            $borrower_id = request()->query("borrower_id");
            $borrower = Borrower::where("id", $borrower_id)->first();
        }
        $url = "/loans/process_loans?page_current=view_loans_branch&borrower_id=$borrower_id";

        return view('loans.view_loans_borrower', compact('borrower_id', 'url'));
    }


    public function convertDateFormat($date)
    {
        // Original date format: dd/mm/yyyy
        $originalDate = $date; // e.g., '23/04/2024'

        // Create a DateTime object
        $dateTime = DateTime::createFromFormat('d/m/Y', $originalDate);

        // Convert to new format: yyyy-mm-dd
        $newDate = $dateTime->format('Y-m-d');

        return $newDate; // e.g., '2024-04-23'
    }


    function generateLoanAccountNumber()
    {
        // Get the last loan account number from the loans table
        $lastLoanAccount = Loan::latest('loan_account_number')->first();

        // Check if there's a last loan account number
        if ($lastLoanAccount) {
            // Increment the last loan account number by 1
            if ($lastLoanAccount->loan_account_number == '') {
                $lastLoanAccount->loan_account_number = 0033222201;
            }
            $newLoanAccountNumber = str_pad($lastLoanAccount->loan_account_number + 1, 10, '0', STR_PAD_LEFT);
        } else {
            // If no loans exist, start with the first loan account number
            $newLoanAccountNumber = '1' . str_pad(1, 10, '0', STR_PAD_LEFT);
        }

        return $newLoanAccountNumber;
    }

    function add_loan(Request $request)
    {

        // The database transaction is opened further down, after the customer's BaaS wallet has
        // been funded: a BaaS call must never sit inside one.
        if ($request->isMethod('post')) {
            $isEditing = $request->query('edit_loan') == 1 && $request->query('loan_id');

            // Validate the request payload
            $validatedData = $request->validate([
                'borrower_id' => 'required|integer',
                'loan_product_id' => 'required|integer',
                'loan_application_id' => 'nullable|string',
                'loan_disbursed_by_id' => 'required|string',
                'loan_principal_amount' => 'required',
                'loan_disbursement_date' => 'required|date',
                'loan_released_date' => 'required|date',
                'loan_interest_method' => 'required|string',
                'loan_interest_type' => 'required|string',
                'loan_interest' => 'required',
                'loan_interest_period' => 'required|string',
                'loan_duration' => 'required|integer',
                'loan_duration_period' => 'required|string',
                'loan_account_number' => [
                    'required',
                    Rule::unique('loans', 'loan_account_number')->ignore($request->query('loan_id')),
                ], // Ensure it's 10 digits and unique
            ]);



            //check if customer has a savings account
            $borrower = Borrower::find($request->borrower_id);
            if ($borrower) {
                $savings = Savings::where("borrower_id", $borrower->id)->first();
                if (!$savings) {
                    return redirect()->back()->with('error', 'Borrower does not have a savings account. Please create savings account for this customer.');
                }
            }

            $isEditing = $request->query('edit_loan') == 1 && $request->query('loan_id');

            if (!$isEditing) {
                try {
                    app(LoanService::class)->fundDisbursement($request->all(), auth()->user(), $savings);
                } catch (\App\Services\Baas\Exceptions\BaasRejectedException $e) {
                    return redirect()->back()->withInput()->with('error', 'The loan was not disbursed: BaaS refused to fund it (' . $e->getMessage() . ').');
                } catch (\App\Services\Baas\Exceptions\BaasException $e) {
                    return redirect()->back()->withInput()->with('error', 'Could not confirm the funding with BaaS. Submit the same form again with the same loan account number; it will not be funded twice.');
                }
            }

            DB::beginTransaction();

            if (!$isEditing) {
                try {
                    app(LoanService::class)->createSingleLoan($request->all(), auth()->user(), $savings);
                } catch (\Throwable $e) {
                    DB::rollBack();
                    return redirect()->back()->with('error', $e->getMessage());
                }
            } elseif ($isEditing) {
                $interestRateDecimal = floatval($request->loan_interest) / 100;
                $principal = str_replace(',', '', $request->loan_principal_amount);

                $rawRate = ($request->loan_interest ?? 0.0);
                $period = strtolower(trim($request->loan_interest_period)) ?? 'year';
                $annualRatePercent = match ($period) {
                    'day', 'daily' => $rawRate * 365,
                    'week', 'weekly' => $rawRate * 52,
                    'month', 'monthly' => $rawRate * 12,
                    default => $rawRate
                };

                if ($period == 'day' || $period == 'daily') {
                    $interestAmount = $principal * floatval($interestRateDecimal);
                    $dailyInterest = round(($principal * ($rawRate / 100)), 6);
                } elseif ($period == 'week' || $period == 'weekly') {
                    $interestAmount = $principal * floatval($interestRateDecimal) * 7;
                    $dailyInterest = round(($principal * ($rawRate / 100)) / 7, 6);
                } elseif ($period == 'month' || $period == 'monthly') {
                    $interestAmount = $principal * floatval($interestRateDecimal);
                    $dailyInterest = round(($principal * ($rawRate / 100)) / 30, 6);
                } elseif ($period == 'year' || $period == 'annual' || $period == 'annum') {
                    $interestAmount = $principal * floatval($interestRateDecimal);
                    $dailyInterest = round(($principal * ($annualRatePercent / 100)) / 365, 6);
                }else{
                    $interestAmount = $principal * floatval($interestRateDecimal);
                    $dailyInterest = round(($principal * ($rawRate / 100)) / 30, 6);
                }

                $loan = Loan::findOrFail($request->query('loan_id'));
                $loan->application_id = $loan->application_id;
                $loan->loan_account_number = $loan->loan_account_number;
                $old_principal_amount = $loan->loan_amount;

                $loan->borrower_id = $request->borrower_id;
                $loan->loan_amount = $principal;
                    //disbursement date is financial date of the business
                $loan->disbursement_date = $request->loan_disbursement_date;
                $loan->loan_release_date = $request->loan_released_date;
                $loan->interest_method = $request->loan_interest_method;
                $loan->interest_type = $request->loan_interest_type;
                $loan->interest_amount = $interestAmount;
                $loan->loan_interest_rate = $request->loan_interest;
                $loan->loan_duration = $request->loan_duration;
                $loan->loan_duration_period = $request->loan_duration_period;
                $loan->repayment_cycle = $request->loan_payment_scheme_id;
                $loan->number_of_repayments = $request->loan_num_of_repayments;
                $loan->loan_account_balance = $request->dea_cash_bank_account;
                $loan->loan_status = $request->loan_status_id;
                $loan->loan_product_id = $request->loan_product_id;
                $loan->loan_status_name = $request->loan_status_name ?? 'Open';
                $loan->loan_interest_period = $request->loan_interest_period ?? 'Month';
                $loan->daily_interest_amount = $dailyInterest;

                $loan->accrued_interest = 0;
                $loan->paid_interest = 0;
                $loan->due_interest = 0;

                $loan->loan_title = $request->loan_title;
                $loan->ippis = $request->ippis;
                $loan->mda = $request->mda;
                $loan->account_officer_id = $request->account_officer_id;

                $totalDueAmount = 0;
                $balloonRepaymentAmount = 0;
                $balanceAmount = str_replace(',', '', $request->loan_principal_amount);
                $amountPaid = 0;
                $amortizationDue = 0;

                $loan->save();

                // Loop over schedules and calculate loan metrics
                // Generate repayment schedule
                $repayments = getRepaymentSchedule($request->all());
                $schedules = $repayments["schedules"];
                //delete the old schedules
                Schedule::where('loan_id', $loan->id)->delete();

                //create the new schedules
                foreach ($schedules as $key => $schedule) {
                    $dueAmount = round($schedule["due_amount"], 2);
                    $principalAmount = round($schedule["loan_amount"], 2);
                    $interestRepayment = round($schedule["interest_repayment"], 2);
                    $principalBalance = round($schedule["principal_balance"], 2);

                    Schedule::create([
                        "loan_id" => $loan->id,
                        "repayment_date" => $schedule["repayment_date"],
                        "due_amount" => $dueAmount,
                        "principal_balance" => $principalBalance,
                        "interest_repayment" => $interestRepayment,
                        "loan_amount" => $principalAmount,
                        "company_id" => auth()->user()->company_id,
                        "branch_id" => auth()->user()->branch_id,
                    ]);

                    // Update the total due amount and amortization due
                    $totalDueAmount += $dueAmount;
                    $amortizationDue += $principalAmount;

                    // Set the balloon repayment amount (last repayment in schedule)
                    if (
                        $key + 1 == count($schedules)
                    ) {
                        $balloonRepaymentAmount = $dueAmount;
                        $loan->maturity_date = $schedule["repayment_date"];
                    }
                }

                // Update the loan fields after calculating totals
                $loan->total_outstanding_amount = $totalDueAmount;
                $loan->balloon_repayment_amount = $balloonRepaymentAmount;
                $loan->principal_balance = $balanceAmount;
                $loan->amortization_due = $amortizationDue;
                $loan->paid_principal = $amountPaid; // Initial value as no payment has been made
                $loan->days_past_due = 0;
                $loan->days_past_maturity = 0;
                $loan->days_to_maturity = $loan->maturity_date ? (int) now()->diffInDays($loan->maturity_date, false) : null;
                $loan->past_due = 0; // Initialize as 0; adjust on repayment

                $loan->save();

                //delete the old LoanStatusHistory
                LoanStatusHistory::where('loan_id', $loan->id)->delete();

                LoanStatusHistory::create([
                    "loan_id" => $loan->id,
                    "branch_id" => auth()->user()->branch_id,
                    "company_id" => auth()->user()->company_id,
                ]);



                // Get the loan fees values from the request
                $loanFeeIds = array_filter(array_keys($request->all()), function ($key) {
                    return strpos($key, 'loan_fee_id_') === 0; // Filter keys that start with 'loan_fee_id_'
                });

                // Extract just the loan fee ids from the input keys
                $loanFeeIds = array_map(function ($key) {
                    return str_replace('loan_fee_id_', '', $key); // Remove 'loan_fee_id_' to get the actual fee ID
                }, $loanFeeIds);

                // Fetch the corresponding loan fees from the database
                $loanFees = LoanFee::whereIn('id', $loanFeeIds)->get();

                if ($loanFees) {
                    //calculate the sum of all loan fees get the old LoanFeesValue for this loan
                    $oldloanfees = LoanFeesValue::where('loan_id', $loan->id)->get();
                    if ($oldloanfees->isNotEmpty()) {
                        $oldfeeValue = 0; // Initialize fee value
                        //loop through the old loan fees and sum them up
                        foreach ($oldloanfees as $oldloanfee) {
                            $oldfeeValue += $loan->loan_amount * ($oldloanfee->value / 100);
                        }
                    } else {
                        $oldfeeValue = 0; // No old fees found, set to 0
                    }


                    // Loop through the loan fees and save them to the loan_fees_value table
                    //delete the LoanfeesValue for this loan
                    LoanFeesValue::where('loan_id', $loan->id)->delete();

                    foreach ($loanFees as $loanFee) {
                        // Get the value entered for this loan fee in the form
                        $feeValue = $request->input('loan_fee_id_' . $loanFee->id);

                        // Check if fee value is present and not empty
                        if ($feeValue != '') {
                            // Save the loan fee value
                            LoanFeesValue::create([
                                'loan_id' => $loan->id,
                                'loan_fees_id' => $loanFee->id,
                                'value' => $feeValue,
                                'branch_id' => auth()->user()->branch_id,
                                'company_id' => auth()->user()->company_id,
                            ]);
                        }
                    }
                }



                //if the loan status is Open then we need to create a GL mapping for this loan product
                if ($loan->loan_status == 21 || $loan->loan_status_name == 'Open') {  //means open
                    //find the GLmapping for this loan product
                    $LoanGlMapping = AccountGlMapping::where("product_id", $loan->loan_product_id)->where("product_type", "loan")->first();
                    $SavingGlMapping = AccountGlMapping::where("product_id", $savings->savings_product_id)->where("product_type", "savings")->first();

                    if ($LoanGlMapping->control_gl == null || $SavingGlMapping->control_gl == null) {
                        return redirect()->back()->with('error', 'Please set the GL mapping for this loan product and savings product.');
                    }

                    if ($LoanGlMapping && $SavingGlMapping) {
                        // If the GL Mapping exists, then implement Disbursement journal entry
                        $savingsbalance = $savings->available_balance + $oldfeeValue - $old_principal_amount; //get latest balance minus the old principal amount

                        //delete the old LoanAccountTransaction for this loan
                        LoanAccountTransaction::where('loan_id', $loan->id)->delete();

                        // Debit the customer loan account
                        $loanAccount = new LoanAccountTransaction();
                        $loanAccount->loan_id = $loan->id;
                        $loanAccount->transaction_type = 'debit'; //Debit or Credit
                        $loanAccount->amount = $loan->loan_amount;
                        $loanAccount->transaction_date = business_date();
                        $loanAccount->reference = 'Loan Disbursement for loan #' . $loan->loan_account_number;
                        $loanAccount->gl_debit_coa_id = $LoanGlMapping->control_gl;  // Debit the control GL account
                        $loanAccount->gl_credit_coa_id = $SavingGlMapping->control_gl;   // Credit the customer savings account
                        $loanAccount->balance_after = $loan->loan_amount;
                        $loanAccount->company_id = auth()->user()->company_id;
                        $loanAccount->branch_id = auth()->user()->branch_id;
                        $loanAccount->save();


                        //delete the old SavingsTransaction for this savings account
                        SavingsTransaction::where('savings_id', $savings->id)->where('borrower_id', $request->borrower_id)->delete();

                        // Credit the customer savings account
                        $savingsAccount = new SavingsTransaction();
                        $savingsAccount->borrower_id = $request->borrower_id;
                        $savingsAccount->savings_id = $savings->id;
                        $savingsAccount->transaction_type = 'credit';
                        $savingsAccount->transaction_amount = $loan->loan_amount;
                        $savingsAccount->transaction_date = business_date();
                        $savingsAccount->transaction_time  = now();
                        $savingsAccount->transaction_description = 'Loan Disbursement for loan #' . $loan->loan_account_number;
                        // $savingsAccount->coa_id = $SavingGlMapping->control_gl;  // Credit the control GL account
                        $savingsAccount->balance =  $savingsbalance + $loan->loan_amount;
                        $savingsAccount->credit = $loan->loan_amount;
                        $savingsAccount->company_id = auth()->user()->company_id;
                        $savingsAccount->branch_id = auth()->user()->branch_id;
                        $savingsAccount->save();


                        //update the savings account balance
                        $savings->available_balance = $savingsbalance + $loan->loan_amount;
                        $savings->ledger_balance =  $savingsbalance + $loan->loan_amount;
                        $savings->save();


                        //delete the old Journal entries for this loan
                        Journal::where('link_id', $loan->id)->where('link_type', 'loan')->delete();

                        $chartOfAccountService = new ChartOfAccountService;
                        $narration = 'Loan Disbursement for loan #' . $loan->loan_account_number;
                        $savingsgl = $SavingGlMapping->control_gl; // use the control GL customer indicate as source of fund at loan creation page, otherwise use the savings product configured GL

                        $chartOfAccountService->addJournalEntry($loan->loan_amount, $LoanGlMapping->control_gl,  $SavingGlMapping->control_gl, $narration, business_date(), 'Disbursement', $loan->id, 'loan', $savings->id, 'savings');


                        //Handle the fees for this loan
                        $loanfees = LoanFee::where('company_id', auth()->user()->company_id)->get();

                        if ($loanfees->isNotEmpty()) {

                            foreach ($loanfees as $fee) {
                                //get the fee value
                                $feeValue = LoanFeesValue::where('loan_id', $loan->id)->where('loan_fees_id', $fee->id)->first();
                                if ($feeValue) {
                                    //get the GL mapping for this fee
                                    if ($LoanGlMapping->fees_gl != null) {

                                        //is a percentage of pricinpal amount
                                        $feeValue = $loan->loan_amount * ($feeValue->value / 100);
                                        $savingsbalance = $savings->available_balance; //get latest balance

                                        $savingsAccount = new SavingsTransaction();
                                        $savingsAccount->borrower_id = $request->borrower_id;
                                        $savingsAccount->savings_id = $savings->id;
                                        $savingsAccount->transaction_type = 'debit';
                                        $savingsAccount->transaction_amount =  $feeValue;
                                        $savingsAccount->transaction_date = business_date();
                                        $savingsAccount->transaction_time  = now();
                                        $savingsAccount->transaction_description =  'Loan Fees for loan #' . $loan->loan_account_number;
                                        // $savingsAccount->coa_id = $SavingGlMapping->control_gl;  // Credit the control GL account
                                        $savingsAccount->balance =  $savingsbalance - $feeValue;
                                        $savingsAccount->debit = $feeValue;
                                        $savingsAccount->company_id = auth()->user()->company_id;
                                        $savingsAccount->branch_id = auth()->user()->branch_id;
                                        $savingsAccount->save();

                                        //update the savings account balance
                                        $savings->available_balance =  $savingsbalance - $feeValue;
                                        $savings->ledger_balance =  $savingsbalance - $feeValue;
                                        $savings->save();


                                        //Make A Journal Entry
                                        $chartOfAccountService = new ChartOfAccountService;
                                        $narration = 'Loan Fees for loan #' . $loan->loan_account_number;
                                        //($amount, $debit_coa_id, $credit_coa_id, $narration, $date,  $category, $debit_link_id, $debit_link_type , $credit_link_id, $credit_link_type, $tax_rate=0)
                                        $chartOfAccountService->addJournalEntry($feeValue, $SavingGlMapping->control_gl, $LoanGlMapping->fees_gl, $narration, business_date(), 'LoanFees', $savings->id, 'savings',  $loan->id, 'loan');
                                    }
                                }
                            }
                        }
                    }
                }
            }


            //commit
            DB::commit();


            return redirect('/loans/view_loans_branch')->with('success', $isEditing ? 'Loan updated successfully!' : 'Loan created successfully!');
        }


        $left_menu_add_loan = $loan_product_id = $loan_product = $fees_values = null;
        if ($request->query('left_menu_add_loan') && $request->query('loan_product_id')) {
            $loan_product_id = $request->query('loan_product_id');
            $loan_product = LoanProduct::find($loan_product_id);
            $fees_values = LoanFeesValue::where('loan_product_id', $loan_product_id)->get()->keyBy('loan_fees_id');
        }

        $loan_products = LoanProduct::select('id', 'loan_product_name')->get();
        $loan_fees = LoanFee::where('company_id', auth()->user()->company_id)->get();

        $borrowers = Borrower::select('id', 'first_name', 'last_name', 'unique_number')->get();
        $copyloan = null;
        if ($request->query("copy_loan") == 1) {
            $copyloan = Loan::where("id", $request->query("loan_id"))->first();
        }

        $loanStatuses = LoanStatus::whereNull('children')
            ->with('childrenStatuses')
            ->get();

        if ($request->query('borrower_id')) {
            $borrower_id = $request->query('borrower_id');
        } else {
            $borrower_id = 0;
        }

        $loan_account = $this->generateLoanAccountNumber();

        $guarantors = Guarantor::all(['id', 'first_name', 'last_name', 'business_name', 'unique_number']);

        $edit_loan = $request->query('edit_loan') == 1;
        $copyloan = $edit_loan ? Loan::find($request->query('loan_id')) : null;

        //if there is a repayment for this loan, then we cannot edit it
        //get a repayment for this loan
        $repayment  = Repayment::where('loan_id', $copyloan ? $copyloan->id : null)->where('status', 'approved')->first();
        if ($edit_loan && $repayment) {
            return redirect()->back()->with('error', 'Loan has repayments and cannot be edited.');
        }

        $oldloanfees = LoanFeesValue::where('loan_id', $copyloan ? $copyloan->id : null)->get();

        $staffs = Staff::select('id', 'first_name', 'last_name')->where('company_id', auth()->user()->company_id)->get();

        return view('loans.add_loan', compact('loan_products', 'loan_product', 'borrowers', "copyloan", 'loanStatuses', 'borrower_id', 'guarantors', 'loan_account', 'loan_fees', 'edit_loan', 'oldloanfees', 'fees_values', 'staffs'));
    }

    public function closeBulkLoan(Request $request)
    {


        if ($request->isMethod('post')) {
            $request->validate([
                'loan_ids' => 'sometimes|array|min:1',
                'csv_file' => 'sometimes|mimes:csv,txt|max:5120',
            ]);


            $loansData = [];

            // 1️⃣ Handle CSV upload
            if ($request->hasFile('csv_file')) {
                $file = $request->file('csv_file');
                $result = CsvLoanClosureMapper::map($file->getRealPath());

                if (empty($result['valid'])) {
                    return back()->with('error', implode('<br>', $result['errors']));
                }

                $loansData = $result['valid'];

                if (!empty($result['errors'])) {
                    // Optional: show warnings for skipped rows
                    session()->flash('warning', implode('<br>', $result['errors']));
                }
            }


            // 2️⃣ Handle selected loans from UI
            if ($request->has('loan_ids')) {
                $selectedLoans = Loan::whereIn('id', $request->loan_ids)
                    ->where(function ($q) {
                        $q->where('principal_balance', '>', 0)
                            ->orWhere('loan_arrears', '>', 0);
                    })
                    ->get();

                foreach ($selectedLoans as $loan) {
                    $loansData[] = [
                        'loan_id' => $loan->id,
                        'principal' => $loan->principal_balance,
                        'default_interest' => $loan->accrued_interest
                    ];
                }
            }

            if (empty($loansData)) {
                return back()->with('error', 'No loans to close.');
            }

            $loansData = collect($loansData)->unique('loan_id')->values()->all();
            $loanIds = array_values(array_unique(array_map(fn($row) => (int)($row['loan_id'] ?? 0), $loansData)));
            $loanMap = Loan::with('borrower')->whereIn('id', $loanIds)->get()->keyBy('id');
            $closureService = app(LoanClosureService::class);

            $results = [
                'closed' => [],
                'failed' => [],
            ];

            foreach ($loansData as $loanRow) {
                $loanId = (int)($loanRow['loan_id'] ?? 0);
                if ($loanId <= 0) {
                    continue;
                }

                $loan = $loanMap->get($loanId);
                $loanAccount = $loan->loan_account_number ?? ('Loan #' . $loanId);
                $borrowerName = trim(($loan->borrower->first_name ?? '') . ' ' . ($loan->borrower->last_name ?? ''));

                try {
                    $message = $closureService->closeLoanById($loanId, [
                        'principal' => (float)($loanRow['principal'] ?? 0),
                        'default_interest' => (float)($loanRow['default_interest'] ?? 0),
                        'require_outstanding' => true,
                    ]);

                    $results['closed'][] = [
                        'loan_id' => $loanId,
                        'loan_account_number' => $loanAccount,
                        'borrower_name' => $borrowerName ?: 'N/A',
                        'principal' => (float)($loanRow['principal'] ?? 0),
                        'default_interest' => (float)($loanRow['default_interest'] ?? 0),
                        'message' => $message,
                    ];
                } catch (\Throwable $e) {
                    \Log::error("Bulk close failed for loan {$loanId}: {$e->getMessage()}");
                    $results['failed'][] = [
                        'loan_id' => $loanId,
                        'loan_account_number' => $loanAccount,
                        'borrower_name' => $borrowerName ?: 'N/A',
                        'principal' => (float)($loanRow['principal'] ?? 0),
                        'default_interest' => (float)($loanRow['default_interest'] ?? 0),
                        'error' => $e->getMessage(),
                    ];
                }
            }

            $closedCount = count($results['closed']);
            $failedCount = count($results['failed']);

            $redirect = redirect()->back()->with('bulk_close_results', $results);
            if ($closedCount > 0) {
                return $redirect->with('success', "{$closedCount} loan(s) closed successfully. {$failedCount} failed.");
            }

            return $redirect->with('error', "No loans were closed. {$failedCount} failed.");
        }


        $loans = Loan::with('borrower')->where('principal_balance', '>', 0)->orWhere('loan_arrears', '>', 0)->paginate(100);

        return view('loans.bulk_close_loans', compact('loans'));
    }


    public function closeLoan(Request $request, $loan_id)
    {
        $request->validate([
            'fees' => 'nullable|numeric|min:0',
            'default_interest' => 'required|min:0',
        ]);

        $fees = (float)$request->input('fees', 0);
        $defaultInterest = (float)str_replace(',', '', $request->input('default_interest', 0));

        try {
            $message = app(LoanClosureService::class)->closeLoanById((int)$loan_id, [
                'fees' => $fees,
                'default_interest' => $defaultInterest,
                'require_outstanding' => true,
            ]);

            return redirect('/loans/view_loans_branch')->with('message', $message);
        } catch (\Throwable $e) {
            \Log::error("CloseLoan: Failed for loan {$loan_id} - {$e->getMessage()}");
            return back()->with('error', $e->getMessage());
        }
    }

    public function view_loan_fees(Request $request)
    {
        if ($request->loan_fee_action === 'delete' && is_numeric($request->loan_fee_id)) {
            LoanFee::where('id', $request->loan_fee_id)->delete();
            return redirect()->back()->with('success', 'Loan fee deleted successfully.');
        }

        //for the company alone
        $loanfees = LoanFee::where('company_id', auth()->user()->company_id)->get();
        return view('loans.view_loan_fees', compact('loanfees'));
    }

    public function due_loans(Request $request)
    {
        $startDate = $request->query('start_date', '');
        $endDate = $request->query('end_date', '');

        return view('loans.due_loans', compact('startDate', 'endDate'));
    }

    function arrears_loans()
    {

        return view('loans.arrears_loans');
    }
    function view_loans_past_maturity_date_branch()
    {

        return view('loans.view_loans_past_maturity_date_branch');
    }

    function add_loan_fees(Request $request, $id = null)
    {
        if ($request->isMethod('post')) {
            $request->validate([
                'name' => 'required|string|max:255',
                'control_gl' => 'required',
                'fee_calculation_type' => 'required|in:fixed,percentage',
                'fee_percentage_of' => 'required_if:fee_calculation_type,percentage|in:total_principal_amount,total_interest_amount,total_principal_and_interest_amount,zz_choose_fees',
                'deductable_fees' => 'nullable|boolean',  // Deductable fees is optional and boolean
            ]);
            // dd($request->all(), $request->loan_fee !== '',  $request->loan_fee !== null);

            // Handle the form data
            if ($request->loan_fee == null) {
                // Convert checkbox to boolean
                $loanFee = new LoanFee();
                $loanFee->name = $request->name;
                $loanFee->control_gl = $request->control_gl;
                $loanFee->fee_calculation_type = $request->fee_calculation_type;
                $loanFee->fee_percentage_of = $request->fee_percentage_of;
                $loanFee->company_id = auth()->user()->company_id;
                $loanFee->branch_id = auth()->user()->branch_id;
                $loanFee->deductable_fees = $request->has('deductable_fees') ? true : false;
            } else {
                // Convert checkbox to boolean
                $loanFee = LoanFee::find(base64_decode($request->loan_fee));
                if (!$loanFee) {
                    return redirect()->back()->with('error', 'Loan Fee not found');
                }
                $loanFee->name = $request->name;
                $loanFee->control_gl = $request->control_gl;
                $loanFee->fee_calculation_type = $request->fee_calculation_type;
                $loanFee->fee_percentage_of = $request->fee_percentage_of;
                $loanFee->company_id = auth()->user()->company_id;
                $loanFee->branch_id = auth()->user()->branch_id;
                $loanFee->deductable_fees = $request->has('deductable_fees') ? true : false;
            }

            $loanFee->save();

            // Redirect or return response
            return redirect('/admin/view_loan_fees')->with('success', 'Loan Fee saved successfully');
        }

        $fees = LoanFee::all();
        $coas = ChartOfAccount::where('code', 'like', '4%')->orWhere('code', 'like', '2%')
            ->pluck('name', 'id');

        $data = null;
        if ($id !== null) {
            $data = LoanFee::find(base64_decode($id));
        }


        return view('loans.add_loan_fees', compact('fees', 'data', 'coas'));
    }

    function add_loan_products(Request $request)
    {

        $loan_product_id = $loan_product = null;
        if ($request->query('loan_product_id')) {
            $loan_product_id = $request->query('loan_product_id');
            $loan_product = LoanProduct::find($loan_product_id);
        }

        if ($request->isMethod('post')) {
            // dd($request->all(), $request->loan_fee_id);
            // Validate the request payload
            $validatedData = $request->validate([
                'loan_product_name' => 'required|string|max:255',
                'branches' => 'required|array',
            ]);

            // dd($request->loan_fee_id);

            // Create or update the loan product
            $loanProductId = $request->loan_product_id;
            $loanProduct = LoanProduct::find($loanProductId) ?? new LoanProduct();

            // Assign values to the loan product attributes
            $loanProduct->loan_product_name = $request->loan_product_name;

            $loanProduct->set_release_date = $request->default_loan_released_date;
            $loanProduct->disbursed_by = implode(',', $request->loan_disbursed_by_id ?? []);
            if (isset($request->min_loan_principal_amount)) {
                $loanProduct->minimum_principal_amount = str_replace(',', '', $request->min_loan_principal_amount);
            }
            if (isset($request->default_principal_amount)) {
                $loanProduct->default_principal_amount = str_replace(',', '', $request->default_loan_principal_amount);
            }
            if (isset($request->max_loan_principal_amount)) {
                $loanProduct->maximum_principal_amount = str_replace(',', '', $request->max_loan_principal_amount);
            }

            $loanProduct->interest_method = $request->loan_interest_method;
            $loanProduct->interest_type = $request->loan_interest_type;
            $loanProduct->loan_interest_period = $request->loan_interest_period;
            $loanProduct->minimum_loan_interest = str_replace(',', '', $request->min_loan_interest);
            $loanProduct->default_loan_interest = str_replace(',', '', $request->default_loan_interest);
            $loanProduct->maximum_loan_interest = str_replace(',', '', $request->max_loan_interest);
            $loanProduct->loan_duration_period = $request->loan_duration_period;
            $loanProduct->minimum_loan_duration = $request->min_loan_duration ? str_replace(',', '', $request->min_loan_duration) : 0;
            $loanProduct->default_loan_duration = $request->default_loan_duration ? str_replace(',', '', $request->default_loan_duration) : 0;
            $loanProduct->maximum_loan_duration = $request->max_loan_duration ? str_replace(',', '', $request->max_loan_duration) : 0;
            $loanProduct->repayment_cycle = $request->loan_payment_scheme_id;
            $loanProduct->minimum_number_of_repayments = $request->minimum_number_of_repayments ?  str_replace(',', '', $request->min_loan_num_of_repayments) : 0;
            $loanProduct->default_number_of_repayments = $request->default_loan_num_of_repayments ? str_replace(',', '', $request->default_loan_num_of_repayments) : 0;
            $loanProduct->max_no_of_repayments = $request->max_loan_num_of_repayments ?  str_replace(',', '', $request->max_loan_num_of_repayments) : 0;
            $loanProduct->loan_status = $request->loan_status_id;
            $loanProduct->branch_ids = implode(',', $request->branches ?? []);
            $loanProduct->decimal_places = $request->loan_decimal_places;

            $loanProduct->repayment_order = implode(',', $request->repayment_order ?? []);
            $loanProduct->add_automatic_payments = $request->automatic_payments;
            $loanProduct->extend_loan_after_maturity = $request->after_maturity_extend_loan;
            $loanProduct->calculate_interest_on = $request->after_maturity_calculate_interest_on;
            $loanProduct->loan_interest_rate_after_maturity = $request->after_maturity_loan_interest ? str_replace(',', '', $request->after_maturity_loan_interest) : 0;
            $loanProduct->recurring_period_after_maturity = $request->after_maturity_recurring_period_num ? str_replace(',', '', $request->after_maturity_recurring_period_num) : 0;
            $loanProduct->first_repayment_amount = $request->first_repayment_amount ?  str_replace(',', '', $request->first_repayment_amount) : 0;
            $loanProduct->last_repayment_amount = $request->last_repayment_amount ?  str_replace(',', '', $request->last_repayment_amount) : 0;
            $loanProduct->override_each_repayment_amount_to = $request->override_each_repayment_amount ? str_replace(',', '', $request->override_each_repayment_amount) : 0;
            $loanProduct->calculate_interest_pro_rata_basis = $request->loan_interest_each_repayment_pro_rata;
            $loanProduct->interest_charged_in_loan_schedule = $request->loan_interest_schedule;
            $loanProduct->principal_charged_in_loan_schedule = $request->loan_principal_schedule;
            $loanProduct->balloon_repayment_amount = $request->balloon_repayment_amount != '' ?  str_replace(',', '', $request->balloon_repayment_amount) : 0;
            $loanProduct->move_first_repayment_date = $request->loan_move_first_repayment_date_days ? str_replace(',', '', $request->loan_move_first_repayment_date_days) : 0;
            $loanProduct->loan_schedule_description = $request->loan_schedule_description;
            $loanProduct->source_of_fund_for_principal_amount = implode(',', $request->dea_cash_bank_account ?? []);
            $loanProduct->stop_duplicate_repayment = $request->stop_loan_duplicate_repayments;
            $loanProduct->round_up_off_interest = $request->round_up_off_interest;
            $loanProduct->time_to_post_between = $request->payment_posting_period;
            $loanProduct->cashorbank = is_array($request->automated_payments_dea_cash_bank_account)
                ? implode(',', $request->automated_payments_dea_cash_bank_account)
                : '';
            $loanProduct->extend_loan_maturity_interest_type = $request->extend_loan_maturity_interest_type;
            $loanProduct->include_fees_after_maturity = $request->after_maturity_include_fees;
            $loanProduct->after_maturity_recurring_period_payment_scheme_id = $request->after_maturity_recurring_period_payment_scheme_id;
            $loanProduct->keep_loan_status_as_past_maturity = $request->after_maturity_past_maturity_status;

            // dd($request->repayment_order,$loanProduct, $loanProduct->repayment_order, implode(',', $request->repayment_order));
            // Save the loan product

            $myuser = auth()->user();
            $loanProduct->branch_id = auth()->user()->branch_id;
            $loanProduct->company_id = auth()->user()->company_id;

            $loanProduct->save();
            // Fetch existing mapping (before changes)
            $existingMapping = AccountGlMapping::where('product_type', 'loan')->where('product_id', $loanProduct->id)->first();

            // Only proceed if user requests update
            if ($request->update_gl === 'yes' && $existingMapping) {
                $glFields = [
                    'control_gl',
                    'fees_gl',
                    'principal_overdue_gl',
                    'interest_overdue_gl',
                    'interest_receivable_gl',
                    'fees_in_suspense_gl',
                    'interest_in_suspense_gl',
                    'interest_income_gl',
                    'fees_income_gl',
                    'provision_expense_gl',
                    'provision_loan_loss_gl',
                    'interest_expense_gl',
                    'interest_payable_gl',
                    'overdraft_gl',
                ];

                foreach ($glFields as $field) {
                    $oldCoaId = $existingMapping->$field;
                    $newCoaId = $request->$field;

                    // If GL value has changed, update journal_entries in chunks
                    if ($oldCoaId && $newCoaId && $oldCoaId != $newCoaId) {
                        DB::table('journal_entries')
                            ->where('coa_id', $oldCoaId)
                            ->orderBy('id')
                            ->chunkById(5000, function ($entries) use ($newCoaId) {
                                $ids = $entries->pluck('id')->toArray();
                                DB::table('journal_entries')
                                    ->whereIn('id', $ids)
                                    ->update(['coa_id' => $newCoaId]);
                            });
                    }
                }
            }

            // Save (or create) the GL mapping
            $glMapping = $existingMapping ?? new AccountGlMapping();
            $glMapping->fill([
                'product_type' => 'loan',
                'product_id' => $loanProduct->id,
                'control_gl' => $request->control_gl ?? null,
                'fees_gl' => $request->fees_gl ?? null,
                'principal_overdue_gl' => $request->principal_overdue_gl ?? null,
                'interest_overdue_gl' => $request->interest_overdue_gl ?? null,
                'interest_receivable_gl' => $request->interest_receivable_gl ?? null,
                'fees_in_suspense_gl' => $request->fees_in_suspense_gl ?? null,
                'interest_in_suspense_gl' => $request->interest_in_suspense_gl ?? null,
                'interest_income_gl' => $request->interest_income_gl ?? null,
                'fees_income_gl' => $request->fees_income_gl ?? null,
                'provision_expense_gl' => $request->provision_expense_gl ?? null,
                'provision_loan_loss_gl' => $request->provision_loan_loss_gl ?? null,
                'interest_expense_gl' => $request->interest_expense_gl ?? null,
                'interest_payable_gl' => $request->interest_payable_gl ?? null,
                'overdraft_gl' => $request->overdraft_gl ?? null,
                'branch_id' => auth()->user()->branch_id,
                'company_id' => auth()->user()->company_id,
            ]);
            // dd($glMapping);

            $glMapping->save();


            //pick the loan fees if set and save // read loan_fee_id_1 loan_fee_id_2 etc
            if ($request->has('loan_fee_id') && is_array($request->loan_fee_id)) {

                foreach ($request->loan_fee_id as $feeId => $val) {
                    $loanFee = LoanFee::find($feeId);
                    if ($loanFee) {
                        if ($val === null || $val === '') {
                            continue; // skip empty values
                        }

                        // Create or update without causing duplicates
                        LoanFeesValue::updateOrCreate(
                            [
                                'loan_product_id' => $loanProduct->id,
                                'loan_fees_id'    => $loanFee->id,
                            ],
                            [
                                'value' => $val,
                            ]
                        );
                    }
                }
            }

            return redirect('/view_loan_products')->with('success', __('Loan product saved successfully'));
        }

        $branches = Branch::where('home_branch_id', auth()->user()->company_id)->get();
        $disbursedByOptions = ['cash', 'cheque', 'wire transfer', 'online transfer'];
        $repayment_order = isset($loan_product) && null !== $loan_product->repayment_order ? explode(',', $loan_product->repayment_order) : [];

        $mapping = null;

        if ($loan_product_id) {
            $mapping = $loan_product ? AccountGlMapping::where('product_type', 'loan')->where('product_id', $loan_product->id)->first() : null;
        }
        $fees = Loanfee::all();
        $fees_values = LoanFeesValue::where('loan_product_id', $loan_product_id)->get()->keyBy('loan_fees_id');

        $chartOfAccounts = ChartOfAccount::where('company_id', auth()->user()->company_id)->get();
        return view('loans.add_loan_products', compact('chartOfAccounts', 'disbursedByOptions', 'branches', 'loan_product', 'loan_product_id', 'repayment_order', 'mapping', 'fees', 'fees_values'));
    }

    function view_loan_products()
    {
        $loanProducts = LoanProduct::with('branch')->get();


        return view('loans.view_loan_products', compact('loanProducts'));
    }

    function missed_repayments(Request $request)
    {

        $query = Loan::with(['borrower', 'schedules', 'repayments'])
            ->where(function ($q) {
                // Loans with outstanding balance or past due schedules
                $q->where('principal_balance', '>', 0)
                    ->whereDate('maturity_date', '<=', now())
                    ->orWhereHas('schedules', function ($scheduleQuery) {
                        // Loans with any pending schedule past the repayment date
                        $scheduleQuery->where('status', 'pending')
                            ->whereDate('repayment_date', '<', now());
                    });
            });



        if ($request->has('start_date') && $request->has('end_date') && $request->query('start_date') !== $request->query('end_date')) {
            $startDate = Carbon::createFromFormat('d/m/Y', $request->input('start_date'));
            $endDate = Carbon::createFromFormat('d/m/Y', $request->input('end_date'));
        }
        if ($request->overdue_days != "") {
            $overdue = $request->overdue_days;
            $overdueDate = Carbon::now()->subDays($overdue)->format("Y-m-d");
            $query = $query->whereHas("schedules", function ($query) use ($overdueDate) {
                $query->where("status", Schedule::$pending)->whereBetween("repayment_date", [$overdueDate, now()]);
            });
        }
        if ($request->loan_borrower_name != "") {
            $loan_borrower_name = $request->loan_borrower_name;
            $query = $query->whereHas("borrower", function ($query) use ($loan_borrower_name) {
                $query->where("first_name", "LIKE", "%" . $loan_borrower_name . "%")->orWhere("last_name", "LIKE", "%" . $loan_borrower_name . "%");
            });
        }

        if ($request->loan_application_id != "") {
            $loan_application_id = $request->loan_application_id;
            $query = $query->where("application_id", $loan_application_id);
        }


        $loans = $query->get();

        return view('loans.missed_repayments', ["loans" => $loans]);
    }

    function approve_loans_branch()
    {

        return view('loans.approve_loans_branch');
    }

    public function updateLoanstatus()
    {
        //manual by user
        //Processing, Open, Denied, Not Taken Up, Defaulted

        //Automated update by system
        // 25, Fully Paid - if all the repayment schedules are all paid, status = completed
        // 27, Due Today - if there is any schedule with repayment_date as today and status = pending
        // 28, Missed Repayment - if there is any schedule with repayment_date that has passed within last 7 days from repayment_date and status=pending,
        // 29, Arrears- if there is any schedule with repayment_date has passed but partly paid by checking the total_amount_paid for that schedule in repayments table.
        // 30 Past Maturity - if the loan maturity date has passed

        //update loan provision status - if the loan is in arrears or past maturity


        $loans = Loan::with(['schedules', 'repayments'])->get();
        $today = Carbon::today();

        foreach ($loans as $loan) {
            $isFullyPaid = true;
            $hasDueToday = false;
            $hasMissedRepayment = false;
            $hasArrears = false;
            $pastMaturity = false;

            // Check for each condition based on schedules and repayments
            foreach ($loan->Schedules as $schedule) {
                $repaymentStatus = $schedule->status;
                $repaymentDate = Carbon::parse($schedule->repayment_date);

                // Condition 1: Fully Paid (status = 25)
                if (
                    $repaymentStatus !== 'completed'
                ) {
                    $isFullyPaid = false;
                }

                // Condition 2: Due Today (status = 27)
                if ($repaymentDate->isToday() && $repaymentStatus === 'pending') {
                    $hasDueToday = true;
                }

                // Condition 3: Missed Repayment (status = 28)
                if (
                    $repaymentDate->lessThan($today) && (int) $repaymentDate->diffInDays($today, true) <= 7 && $repaymentStatus === 'pending'
                ) {
                    $hasMissedRepayment = true;
                }

                // Condition 4: Arrears (status = 29)
                $scheduleRepayments = $loan->Repayments->where('schedule_id', $schedule->id);
                if ($scheduleRepayments) {
                    $totalPaidForSchedule = $scheduleRepayments->sum('total_amount_paid');
                    if ($repaymentDate->lessThan($today) && $totalPaidForSchedule > 0 && $totalPaidForSchedule < $schedule->due_amount) {
                        $hasArrears = true;
                    }
                }
            }

            // Condition 5: Past Maturity (status = 30)
            if ($loan->maturity_date && Carbon::parse($loan->maturity_date)->lessThan($today) && !$isFullyPaid) {
                $pastMaturity = true;
            }

            // Update loan status based on conditions
            if ($isFullyPaid) {
                $loan->loan_status = 25; // Fully Paid
                $loan->loan_status_name = 'Fully Paid';
            } elseif ($hasDueToday) {
                $loan->loan_status = 27; // Due Today
                $loan->loan_status_name = 'Due Loan';
            } elseif ($hasMissedRepayment) {
                $loan->loan_status = 28; // Missed Repayment
                $loan->loan_status_name = 'Missed Repayment';
            } elseif ($hasArrears) {
                $loan->loan_status = 29; // Arrears
                $loan->loan_status_name = 'Arrears';
            } elseif ($pastMaturity) {
                $loan->loan_status = 30; // Past Maturity
                $loan->loan_status_name = 'Past Maturity';
            } else {
                $loan->loan_status = 21; // Still Open
                $loan->loan_status_name = 'Open';
            }


            //SET THE Loan Provisioning status
            $daysPastDue = (int) $repaymentDate->diffInDays($today, true);
            $loan->days_past_due = $daysPastDue;
            if ($daysPastDue > 0) {
                $loan->past_due = true;
            } else {
                $loan->past_due = false;
            }

            //or fully paid
            if (($daysPastDue >= 0 && $daysPastDue <= 30)  || $loan->loan_status = 25) {
                // $provisioningRequirement = 0.01 * $outstandingBalance; // 1% for Performing Loans
                // $riskLevel = 'Low';
                $loan->provision_status = 'Performing';
                $loan->description = 'Performing Loan';
            } elseif ($daysPastDue >= 31 && $daysPastDue <= 60) {
                // $provisioningRequirement = 0.05 * $outstandingBalance; // 5% for Pass & Watch (Special Mention)
                // $riskLevel = 'Moderate';
                $loan->provision_status = 'Pass & Watch';
                $loan->description = 'Pass & Watch Loan';
            } elseif ($daysPastDue >= 61 && $daysPastDue <= 90) {
                // $provisioningRequirement = 0.20 * $outstandingBalance; // 20% for Substandard Loans
                // $riskLevel = 'High';
                $loan->provision_status = 'Substandard';
                $loan->description = 'Substandard Loan';
            } elseif ($daysPastDue >= 91 && $daysPastDue <= 180) {
                // $provisioningRequirement = 0.50 * $outstandingBalance; // 50% for Doubtful Loans
                // $riskLevel = 'Very High';
                $loan->provision_status = 'Doubtful';
                $loan->description = 'Doubtful Loan';
            } else {
                // $provisioningRequirement = 1.00 * $outstandingBalance; // 100% for Lost Loans (Bad Debts)
                // $riskLevel = 'Critical';
                $loan->provision_status = 'Lost';
                $loan->description = 'Lost Loan';
            }

            $loan->save(); // Save the updated status
        }
    }


    public function loan_report(Request $request)
    {


        // Convert dates to the correct format
        $fromDate = Carbon::createFromFormat('d/m/Y', $request->loan_search_from_date)->format('Y-m-d');
        $toDate = Carbon::createFromFormat('d/m/Y', $request->loan_search_to_date)->format('Y-m-d');
        //write a line of code

        // Query loans with date range filter
        $query = LoanApplication::with('loanProduct')->whereBetween('created_at', [$fromDate, $toDate]);

        // Apply additional filter based on loan type
        if ($request->has('loan_type')) {
            switch ($request->loan_type) {
                case 'disbursed':
                    $query->where('status', 'approved')->where('credit_approval', 'approved')->where('audit_approval', 'approved');
                    break;
                case 'pending':
                    $query->where('status', 'pending');
                    break;
                case 'update_required':
                    $query->where('status', 'update_required');
                    break;
                default:
                    return redirect()->back()->with('error', 'Invalid filters!'); // No additional filter if an unknown type is provided
                    break;
            }

            $loans = $query->get();
            $date = [$fromDate, $toDate];

            // dd($loans, $request->loan_type);

            return view('loans.download_loans_report', ["loans" => $loans, 'type' => $request->loan_type, 'date' => $date]);
        }

        // Fetch results
        return redirect()->back()->with('error', 'Invalid filters!');
    }



    public function process_loans(Request $request)
    {

        //quickly update Loan status
        // $this->updateLoanstatus();

        //This handles for Due Loans page
        if (request()->has('page_current') && request()->query('page_current') == 'due_loans') {
            $query = Loan::with(['borrower', 'schedules', 'repayments'])
                ->where(function ($q) {
                    // Loans with outstanding balance or past due schedules
                    $q->where('principal_balance', '>', 0)
                        ->whereDate('maturity_date', '<=', now())
                        ->orWhereHas('schedules', function ($scheduleQuery) {
                            // Loans with any pending schedule that the repayment date is today
                            $scheduleQuery->where('status', 'pending')
                                ->whereDate('repayment_date', '=', now());
                        });
                });
            // dd($query->get());

            // Apply optional date range filter for start and end date
            if ($request->has('start_date') && $request->has('end_date') && ($request->input('start_date') !== $request->input('end_date'))) {
                $startDate = Carbon::createFromFormat('d/m/Y', $request->input('start_date'));
                $endDate = Carbon::createFromFormat('d/m/Y', $request->input('end_date'));

                $query->whereHas('schedules', function ($q) use ($startDate, $endDate) {
                    $q->whereBetween('repayment_date', [$startDate, $endDate]);
                });
            }

            $loans = $query->orderBy('id', 'desc')->get();

            $data = $loans->map(function ($loan) {
                $name = $loan->borrower ? $loan->borrower->first_name . ' ' . $loan->borrower->last_name : '';

                // Calculate past_due, amortization, pending_due, next_due, and last repayment values
                $pastDue = $loan->schedules->where('status', 'pending')
                    ->where('repayment_date', '<=', now())
                    ->sum('due_amount');

                $amortization = $loan->total_outstanding_amount - $loan->paid_principal;

                $pendingDue = $loan->schedules->where('status', 'pending')
                    ->sum('due_amount');

                $nextDueSchedule = $loan->schedules->where('status', 'pending')
                    ->where('repayment_date', '>=', now())
                    ->sortBy('repayment_date')
                    ->first();

                $nextDueAmount = $nextDueSchedule ? $nextDueSchedule->due_amount : 0;

                // Check if `repayment_date` is an instance of Carbon; otherwise, display as-is or null
                $nextDueDate = $nextDueSchedule && $nextDueSchedule->repayment_date instanceof \Carbon\Carbon
                    ? $nextDueSchedule->repayment_date->format('d/m/Y')
                    : null;

                $lastRepayment = $loan->repayments->sortByDesc('created_at')->first();

                // Check if `created_at` is an instance of Carbon; otherwise, display as-is or null
                $lastRepaymentDate = $lastRepayment && $lastRepayment->created_at instanceof \Carbon\Carbon
                    ? $lastRepayment->created_at->format('d/m/Y')
                    : null;
                $description = trim($loan->description) ? "( $loan->description )" : '';
                $status = $loan->loan_status . $description;

                return [
                    "<a type=\"button\" class=\"btn btn-default btn-xs\" href=\"/loans/view_loan_details?loan_id={$loan->id}\">\n      <span class=\"fa fa-arrow\" aria-hidden=\"true\"></span> \n    </a>",
                    "<b>{$name}</b>",
                    $loan->application_id,
                    number_format($loan->loan_amount, 2), // Principal
                    number_format($loan->total_outstanding_amount, 2), // Total Due
                    number_format($loan->paid_principal, 2), // Amount Paid
                    number_format($pastDue, 2), // Past Due
                    number_format($amortization, 2), // Amortization
                    number_format($pendingDue, 2), // Pending Due
                    number_format($nextDueAmount, 2), // Next Due Amount
                    // $nextDueDate, // Next Due Date
                    $lastRepaymentDate, // Last Payment Date
                    "<span class=\"label label-primary\">$status </span>" // Modify status as needed
                ];
            });

            // Return the response in the required structure
            return response()->json([
                "draw" => 1,
                "recordsTotal" => $loans->count(),
                "recordsFiltered" => $loans->count(),
                "data" => $data
            ]);
        } elseif (request()->has('page_current') && request()->query('page_current') == 'missed_repayments') {
            $query = Loan::with(['borrower', 'schedules', 'repayments']);

            if ($request->has('start_date') && $request->has('end_date') && $request->has('start_date') !== $request->has('end_date')) {
                $startDate = Carbon::createFromFormat('d/m/Y', $request->input('start_date'));
                $endDate = Carbon::createFromFormat('d/m/Y', $request->input('end_date'));
            }

            if ($request->overdue_days != "") {
                $overdue = $request->overdue_days;
                $overdueDate = Carbon::now()->subDays($overdue)->format("Y-m-d");
                $query = $query->whereHas("schedules", function ($query) use ($overdueDate) {
                    $query->where("status", Schedule::$pending)->whereBetween("repayment_date", [$overdueDate, now()]);
                });
            }
            if ($request->loan_borrower_name != "") {
                $loan_borrower_name = $request->loan_borrower_name;
                $query = $query->whereHas("borrower", function ($query) use ($loan_borrower_name) {
                    $query->where("first_name", "LIKE", "%" . $loan_borrower_name . "%")->orWhere("last_name", "LIKE", "%" . $loan_borrower_name . "%");
                });
            }

            if ($request->loan_application_id != "") {
                $loan_application_id = $request->loan_application_id;
                $query = $query->where("application_id", $loan_application_id);
            }


            $loans = $query->get();

            // dd($loans);

            $data = $loans->map(function ($loan) {
                return [
                    "<a type=\"button\" class=\"btn btn-default btn-xs\" href=\"/loans/view_loan_details?loan_id={$loan->id}\">\n      <span class=\"fa fa-arrow\" aria-hidden=\"true\"></span> \n    </a>",
                    $loan->loan_release_date,
                    "<b>{$loan->borrower->first_name}  {$loan->borrower->last_name}</b>",
                    $loan->application_id,
                    number_format($loan->loan_amount, 2),
                    number_format($loan->total_due, 2),
                    $loan->overdue_amount,
                    number_format($loan->paid_principal, 2),
                    number_format($loan->balance_due, 2),
                    number_format($loan->next_due_amount, 2),
                    $loan->next_due_date ? $loan->next_due_date->format('d/m/Y') : null,
                    null, // Add any additional fields as required
                    "<span class=\"label label-primary\">Current</span>" // Modify status as needed
                ];
            });

            // Return the response in the required structure
            return response()->json([
                "draw" => 1,
                "recordsTotal" => $loans->count(),
                "recordsFiltered" => $loans->count(),
                "data" => $data
            ]);
        } elseif (request()->has('page_current') && request()->query('page_current') == 'arrears_loans') {

            $overdueDays = $request->input('overdue_days');

            $overdueCutoffDate = !empty($overdueDays) && is_numeric($overdueDays)
                ? Carbon::today()->subDays($overdueDays)
                : Carbon::today();

            // $query = Loan::with(['borrower', 'schedules', 'repayments'])
            //     ->where('principal_balance', '>', 0)
            //     ->where(function ($q) use ($overdueCutoffDate) {
            //         $q->whereDate('maturity_date', '<=', $overdueCutoffDate) // Loans past maturity
            //             ->orWhereHas('schedules', function ($scheduleQuery) use ($overdueCutoffDate) {
            //                 $scheduleQuery->where('status', 'pending')
            //                     ->whereDate('repayment_date', '<=', $overdueCutoffDate);
            //             });
            //     });

            $query = Loan::with(['borrower', 'schedules', 'repayments'])
                ->where(function ($q) {
                    $q->where('principal_balance', '>', 0)
                        ->whereDate('maturity_date', '<=', now())
                        ->orWhereHas('schedules', function ($scheduleQuery) {
                            $scheduleQuery->whereDate('repayment_date', '<', now())
                                ->whereHas('repayments', function ($repaymentQuery) {
                                    // Adjusted to select only necessary fields and use GROUP BY
                                    $repaymentQuery->select('schedule_id')
                                        ->selectRaw('sum(total_amount_paid) as totalPaidForSchedule')
                                        ->groupBy('schedule_id')
                                        ->havingRaw('totalPaidForSchedule > 0')
                                        ->havingRaw('totalPaidForSchedule < schedules.due_amount');
                                });
                        });
                });



            // Check if start_date and end_date filters are provided
            if ($request->has('start_date') && $request->has('end_date') && $request->query('start_date') !== $request->query('end_date')) {
                $startDate = Carbon::createFromFormat('d/m/Y', $request->input('start_date'));
                $endDate = Carbon::createFromFormat('d/m/Y', $request->input('end_date'));
                $query = $query->whereBetween('loan_release_date', [$startDate, $endDate]);
            }


            // Check for borrower name filter
            if ($request->loan_borrower_name != "") {
                $loan_borrower_name = $request->loan_borrower_name;
                $query = $query->whereHas('borrower', function ($q) use ($loan_borrower_name) {
                    $q->where('first_name', 'LIKE', "%{$loan_borrower_name}%")
                        ->orWhere('last_name', 'LIKE', "%{$loan_borrower_name}%");
                });
            }

            // Check for loan application ID filter
            if ($request->loan_application_id != "") {
                $loan_application_id = $request->loan_application_id;
                $query = $query->where('application_id', $loan_application_id);
            }

            // Fetch the loans
            $loans = $query->get();

            // Map the loans to the required structure
            $data = $loans->map(function ($loan) {
                return [
                    "<a type=\"button\" class=\"btn btn-default btn-xs\" href=\"/loans/view_loan_details?loan_id={$loan->id}\">\n      <span class=\"fa fa-arrow\" aria-hidden=\"true\"></span> \n View   </a>",
                    "<b>{$loan->borrower->first_name}  {$loan->borrower->last_name}</b>",
                    $loan->application_id,
                    number_format($loan->loan_amount, 2),
                    number_format($loan->total_due, 2),
                    number_format($loan->paid_principal, 2),
                    number_format($loan->balance_due, 2),
                    number_format($loan->amortization_due, 2),
                    $loan->overdue_amount,
                    "<span class=\"label label-primary\">{$loan->loanStatus->name}</span>" // Modify status as needed
                ];
            });

            // Return the response in the required structure
            return response()->json([
                "draw" => 1,
                "recordsTotal" => $loans->count(),
                "recordsFiltered" => $loans->count(),
                "data" => $data
            ]);
        } elseif (request()->has('page_current') && request()->query('page_current') == 'past_maturity_date') {

            $overdueDays = $request->input('overdue_days');

            $query = Loan::with(['borrower', 'schedules', 'repayments'])
                ->where(function ($q) use ($overdueDays) {
                    $q->where('principal_balance', '>', 0)
                        ->whereHas('schedules', function ($scheduleQuery) {
                            $scheduleQuery->where('status', 'pending');
                        });

                    // Apply overdue_days filter only if provided and valid
                    if (!empty($overdueDays) && is_numeric($overdueDays)) {
                        $overdueDate = Carbon::today()->subDays($overdueDays);
                        $q->whereDate('maturity_date', '<=', $overdueDate);
                    } else {
                        // Default: just check if maturity is already past
                        $q->whereDate('maturity_date', '<', Carbon::today());
                    }
                });

            // Check if start_date and end_date filters are provided
            if ($request->has('start_date') && $request->has('end_date') && $request->input('start_date') !== $request->input('end_date')) {
                $startDate = Carbon::createFromFormat('d/m/Y', $request->input('start_date'));
                $endDate = Carbon::createFromFormat('d/m/Y', $request->input('end_date'));
                $query = $query->whereBetween('loan_release_date', [$startDate, $endDate]);
            }


            // Check for borrower name filter
            if ($request->loan_borrower_name != "") {
                $loan_borrower_name = $request->loan_borrower_name;
                $query = $query->whereHas('borrower', function ($q) use ($loan_borrower_name) {
                    $q->where('first_name', 'LIKE', "%{$loan_borrower_name}%")
                        ->orWhere('last_name', 'LIKE', "%{$loan_borrower_name}%");
                });
            }

            // Check for loan application ID filter
            if ($request->loan_application_id != "") {
                $loan_application_id = $request->loan_application_id;
                $query = $query->where('application_id', $loan_application_id);
            }

            // Fetch the loans
            $loans = $query->get();

            // Map the loans to the required structure
            $data = $loans->map(function ($loan) {
                $lastPaymentDate = $loan->repayments->last() ? $loan->repayments->last()->payment_date : null;
                $daysPast = $lastPaymentDate ? (int) now()->diffInDays($lastPaymentDate, true) : (int) now()->diffInDays($loan->maturity_date, true);

                return [
                    "<a type=\"button\" class=\"btn btn-default btn-xs\" href=\"/loans/view_loan_details?loan_id={$loan->id}\">\n      <span class=\"fa fa-arrow\" aria-hidden=\"true\"></span> \n    </a>",
                    $loan->application_id,
                    "<b>{$loan->borrower->first_name} {$loan->borrower->last_name}</b>",
                    number_format($loan->loan_amount, 2),
                    number_format($loan->total_due, 2),
                    number_format($loan->paid_principal, 2),
                    number_format($loan->balance_due, 2),
                    $loan->maturity_date ? \Carbon\Carbon::parse($loan->maturity_date)->format('d/m/Y') : null,
                    $daysPast,
                    $lastPaymentDate ? $lastPaymentDate->format('d/m/Y') : null,
                    "<span class=\"label label-danger\">Past Maturity</span>" // Modify status to indicate past maturity
                ];
            });

            // Return the response in the required structure
            return response()->json([
                "draw" => 1,
                "recordsTotal" => $loans->count(),
                "recordsFiltered" => $loans->count(),
                "data" => $data
            ]);
        } else {

            $start = $request->get('start', 0); // Offset
            $length = $request->get('length', 20); // Number of records per page
            $draw = $request->get('draw'); // Draw number for DataTables consistency

            $type = $request->query('processing');

            // Base query with relationships
            $query = Loan::with(['borrower', 'schedules', 'repayments']);

            // Apply borrower_id filter if provided
            if ($request->query('borrower_id')) {
                $query->where('borrower_id', $request->query('borrower_id'));
            }

            // Apply search filter if provided
            if (!empty($request->search['value'])) {
                $searchValue = $request->search['value'];
                $query->where(function ($q) use ($searchValue) {
                    $q->where('loan_account_number', 'like', '%' . $searchValue . '%')
                        ->orWhereHas('borrower', function ($borrowerQuery) use ($searchValue) {
                            $borrowerQuery->where('first_name', 'like', '%' . $searchValue . '%')
                                ->orWhere('last_name', 'like', '%' . $searchValue . '%');
                        });
                });
            }

            
            $totalRecords = $query->count();

            // Order and paginate results
            $loans = $query->latest('id')->paginate($length, ['*'], 'page', ($start / $length) + 1);

            // Initialize an array to hold the response data
            $data = [];

            // Process each loan
            foreach ($loans as $loan) {
                // dd($loan->id, $loan->repayment_cycle);
                // Assuming each loan has the following attributes:
                // loan_id, loan_release_date, borrower, loan_number, loan_amount, interest_rate, total_due, etc.
                $interestTypePre = $loan->interest_type == 'percentage' ? '%' : '';
                $interestTypeSuf = $loan->interest_type == 'percentage' ? '' : 'N';
                $due = $loan->past_due_principal + $loan->past_due_interest;
                $paid = $loan->paid_repayments();
                $totalDue = $loan->schedules->sum("due_amount");
                $lastRepayment = $loan->LastRepayment();
                $description = trim($loan->description) ? "( $loan->description )" : '';
                $status = $loan->loan_status_name ? $loan->loan_status_name . $description : 'Open';
                $provision  = $loan->provision_status ? ucfirst($loan->provision_status) : 'Performing';
                $provisionColors = [
                    'performing'  => 'success',
                    'watch'       => 'info',
                    'substandard' => 'warning',
                    'doubtful'    => 'warning',
                    'loss'        => 'danger',
                ];
                $provisionLabel = $provisionColors[strtolower($loan->provision_status ?? '')] ?? 'default';
                $releaseDate = $loan->loan_release_date
                    ? \Carbon\Carbon::parse($loan->loan_release_date)->format('d/m/Y')
                    : '';

                $data[] = [
                    // Generate action buttons with the loan ID
                    '<a type="button" class="btn btn-default btn-xs" href="/loans/view_loan_details?loan_id=' . $loan->id . '">
                <span class="fa fa-pencil" aria-hidden="true"></span>
            </a>
             ',

                    // Format the loan release date
                    $loan->loan_release_date,

                    // Format the borrower's name
                    $loan->borrower && $loan->borrower->first_name != ''   ? '<b>' . $loan->borrower->first_name . ' ' . $loan->borrower->last_name . '</b>'  : '',

                    // Example attributes
                    $loan->loan_account_number != '' ? $loan->loan_account_number : $loan->application_id,
                    number_format($loan->loan_amount, 2),
                    $interestTypeSuf . $loan->loan_interest_rate . $interestTypePre . $loan->repayment_cycle,
                    number_format($due, 2),
                    number_format($paid, 2),
                    number_format($totalDue - $paid, 2),
                    $lastRepayment ? date('d/m/Y', strtotime($lastRepayment->created_at)) : '<br />',
                    '<span class="label label-primary">' .  $loan->loan_status  . '</span>'
                ];
            }


            // Return JSON response
            return response()->json([
                'draw' => $request->draw ??  1,
                'recordsTotal' => $totalRecords,
                'recordsFiltered' => $totalRecords,
                'data' => $data
            ]);
        }
    }

    public function view_loan_details()
    {
        $loan = Loan::with(["borrower"])->where("id", request()->query('loan_id'))->first();
        if (!$loan) return redirect()->back()->with('error', 'Loan not found!');
        if (null == $loan->borrower) return redirect()->back()->with('error', 'Borrower not found!');


        // $res = $loan->schedules->where('repayment_date', '<', business_date())
        //     ->where('status','pending')->sum("interest_repayment");
        // dd($res , $loan);

        return view('loans.view_loan_details', ["loan" => $loan]);
    }
    public function view_loan_statement(Request $request)
    {
        $loans = collect();
        if ($request->has('loan_id')) {
            $loans = Loan::with(["borrower"])->where("id", request()->query('loan_id'))->get();
        } elseif ($request->has('borrower_id')) {
            $loans = Loan::with(["borrower"])->where("borrower_id", request()->query('borrower_id'))->latest('id')->get();
        }
        if ($loans->isEmpty()) return redirect()->back()->with('error', 'Loan not found!');

        return view('loans.view_loan_statement', ["loans" => $loans]);
    }

    public function loan_calculator(Request $request)
    {
        $loanProducts = LoanProduct::all();

        return view("loans.loan_calculator", ["loan_products" => $loanProducts]);
    }

    function calculateLoanInterest($principal, $interestRate, $duration)
    {
        // Implement your interest calculation logic
        // Example for simple interest
        // dd($principal, $interestRate, $duration);
        $interestRateDecimal = floatval($interestRate) / 100; // Convert percentage to decimal
        $interestAmount = floatval($principal) * floatval($interestRateDecimal) * floatval($duration); // Adjust as per your interest calculation method
        // dd($interestAmount);
        return $interestAmount;
    }

    public function loan_calculator_post(Request $request)
    {
        $loanProducts = LoanProduct::all();
        $re = $request->all();
        $re['loan_principal_amount'] = convertFloat($re['loan_principal_amount']);
        // dd($re);
        // Validate input
        $this->validate($request, [
            "borrower_name" => "required|string|max:255",
            "loan_product_id" => "required",
            "loan_principal_amount" => "required",
            "loan_interest_method" => "required",
            "loan_interest_type" => "required",
            "loan_interest" => "required",
            "loan_interest_period" => "required",
            "loan_duration" => "required",
            "loan_duration_period" => "required",
            "loan_payment_scheme_id" => "required",
            "loan_num_of_repayments" => "required"
        ]);

        // Retrieve the loan product
        $loanProduct = LoanProduct::find($request->loan_product_id);
        if (!$loanProduct) {
            return back()->with("error", "Invalid loan product");
        }

        // Calculate repayment schedule
        $repaymentSchedule = getRepaymentSchedule($request->all());
        $repaymentSchedule["loan_payment_scheme_id"] = $request->loan_payment_scheme_id;
        $repaymentSchedule["loan_principal_amount"] = convertFloat($request->loan_principal_amount);

        // Calculate loan due date
        $loanReleasedDate = Carbon::parse($request->loan_released_date);
        $loanDuration = $request->loan_duration;
        $loanDurationPeriod = $request->loan_duration_period;

        // dd($loanDurationPeriod);
        // Calculate the loan due date based on the duration and period
        if ($loanDurationPeriod === 'Months') {
            $loanDueDate = $loanReleasedDate->addMonths($loanDuration);
        } elseif ($loanDurationPeriod === 'Years') {
            $loanDueDate = $loanReleasedDate->addYears($loanDuration);
        } else {
            return back()->with("error", "Invalid loan duration period");
        }

        // Prepare additional variables to pass to the view
        $loanInterestAmount = $this->calculateLoanInterest($request->loan_principal_amount, $request->loan_interest, $loanDuration);
        $loanTotalFeesAmount = 0; // Adjust this based on your fee calculation logic
        // dd($repaymentSchedule);
        $loanDueAmount = $repaymentSchedule['total_repayment']; // Assuming total_outstanding_amount is part of the repaymentSchedule

        // Prepare data to send to the view
        $dataToView = [
            "re" => $re,
            "loan_products" => $loanProducts,
            "borrower_name" => $request->borrower_name,
            "schedules" => $repaymentSchedule,
            "loan_due_date" => $loanDueDate->format('d/m/Y'), // Format the date for display
            "loan_interest_amount" => number_format($loanInterestAmount, 2),
            "loan_total_fees_amount" => number_format($loanTotalFeesAmount, 2),
            "loan_due_amount" => number_format($loanDueAmount, 2),
        ];
        // dd($dataToView);
        return view("loans.loan_calculator", $dataToView);
    }

    public function downloadRepaymentSchedule(Request $request)
    {
        // dd($request->all());
        // Validate the request
        $re = $request->all();

        $validator = Validator::make($request->all(), [
            "loan_product_id" => "required",
            "loan_principal_amount" => "required",
            "loan_interest_method" => "required",
            "loan_interest_type" => "required",
            "loan_interest" => "required",
            "loan_interest_period" => "required",
            "loan_duration" => "required",
            "loan_duration_period" => "required",
            "loan_payment_scheme_id" => "required",
            "loan_num_of_repayments" => "required"
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        // Retrieve loan product and generate repayment schedule
        $loanProduct = LoanProduct::find($request->loan_product_id);
        if (!$loanProduct) return back()->with("error", "Invalid loan product");

        $repaymentSchedule = getRepaymentSchedule($request->all());
        $repaymentSchedule["loan_payment_scheme_id"] = $request->loan_payment_scheme_id;
        $repaymentSchedule["loan_principal_amount"] = convertFloat($request->loan_principal_amount);

        // Check which format is requested
        $format = $request->input('submit');

        // Render schedule data in a downloadable format
        if ($format === 'pdf') {
            $pdf = Pdf::loadView('loans.downloads.repayment_schedule_pdf', ['schedules' => $repaymentSchedule]);
            return $pdf->download('loans.downloads.repayment_schedule.pdf');
        } elseif ($format === 'excel') {
            return Excel::download(new RepaymentScheduleExport($repaymentSchedule['schedules']), 'repayment_schedule.xlsx');
        } elseif ($format === 'csv') {
            return Excel::download(new RepaymentScheduleExport($repaymentSchedule['schedules']), 'repayment_schedule.csv');
        } elseif ($format === 'print') {
            // Display the view directly for printing
            return view('loans.loan_calculator', ["re" => $re, "loan_products" => LoanProduct::all(), "schedules" => $repaymentSchedule]);
        }

        return back()->with("error", "Invalid download option selected");
    }

    public function get_schedules()
    {
        $loanid = request()->query("loan_id");
        $schedules = Schedule::with("repayments")->where("loan_id", $loanid)->get();
        $loan = Loan::where("id", $loanid)->firstOrFail();
        return view("loans.tabs.loan_schedule", ["schedules" => $schedules, "loan" => $loan]);
    }

    public function tab_repayments()
    {
        $loanid = request()->query("loan_id");
        $schedules = Schedule::where("loan_id", $loanid)->get();
        $loan = Loan::where("id", $loanid)->firstOrFail();
        $repayments = Repayment::where("loan_id", $loanid)->get();
        $total = Repayment::where("loan_id", $loanid)->sum("total_amount_paid");
        return view("loans.tabs.loan_repayment", ["schedules" => $schedules, "loan" => $loan, "repayments" => $repayments, "total" => $total]);
    }
    public function tab_terms()
    {
        $loanid = request()->query("loan_id");
        $schedules = Schedule::where("loan_id", $loanid)->get();
        $loan = Loan::with(["borrower", "LoanStatusHistory", "LoanProduct", "application"])->where("id", $loanid)->firstOrFail();
        $repayments = Repayment::where("loan_id", $loanid)->get();
        $total = Repayment::where("loan_id", $loanid)->sum("total_amount_paid");
        return view("loans.tabs.loan_terms", ["schedules" => $schedules, "loan" => $loan, "repayments" => $repayments, "total" => $total]);
    }

    public function comments()
    {
        $loanid = request()->query("loan_id");
        $comments = LoanComment::with("staff")->where("loan_id", $loanid)->get();
        $loan = Loan::with(["borrower", "LoanStatusHistory", "LoanProduct", "application"])->where("id", $loanid)->firstOrFail();
        $repayments = Repayment::where("loan_id", $loanid)->get();
        $total = Repayment::where("loan_id", $loanid)->sum("total_amount_paid");
        return view("loans.tabs.loan_comments", ["comments" => $comments, "loan" => $loan, "repayments" => $repayments, "total" => $total]);
    }
    public function GetcommentsPost(Request $request)
    {
        $loanid = $request->id;
        $comments = LoanComment::with("staff")->where("loan_id", $loanid)->get();
        $loan = Loan::with(["borrower", "LoanStatusHistory", "LoanProduct", "application"])->where("id", $loanid)->firstOrFail();
        return response()->json(["comments" => $comments, "loan" => $loan]);
    }

    public function loanCollateral()
    {
        $loanid = request()->query("loan_id");
        $loan = Loan::with(["borrower", "LoanStatusHistory", "LoanProduct"])->where("id", $loanid)->first();
        //   dd($loanid);
        if ($loan) {
            $collateral  = LoanCollateralLoan::with('Collateral')->where(['loan_id' => $loanid])->get();
        }

        return view("loans.tabs.loan_collateral", ["loan" => $loan, 'collateral' => $collateral]);
    }

    public function pending_dues()
    {
        $loanid = request()->query("loan_id");
        $totalInterest = Schedule::where("loan_id", $loanid)->sum("interest_repayment");
        $totalPrincipal = Schedule::where("loan_id", $loanid)->sum("loan_amount");

        $totalPaid = Repayment::where("loan_id", $loanid)->sum("total_amount_paid");
        $totalPaidInterest = Schedule::where("loan_id", $loanid)->where("status", Loan::$completed)->sum("interest_repayment");
        // get schedule due todday
        $today = Carbon::now()->format("Y-m-d");
        $scheduleToday = Schedule::where("loan_id", $loanid)->where("repayment_date", "<=", $today)->orderBy("id", "DESC")->first();
        $totalduetoday = Schedule::where("loan_id", $loanid)->where("repayment_date", "<=", $today)->sum("due_amount");
        $totalduetodayInterest = Schedule::where("loan_id", $loanid)->where("repayment_date", "<=", $today)->sum("interest_repayment");

        $totalpaidtoday = Repayment::where("loan_id", $loanid)->sum("total_amount_paid");
        $totalpaidtodayInterest = Schedule::where("loan_id", $loanid)->where("status", Loan::$completed)->where("repayment_date", "<=", $today)->sum("interest_repayment");

        $totalDue = Schedule::where("loan_id", $loanid)->sum("due_amount");
        $totalDueInterest = Schedule::where("loan_id", $loanid)->sum("interest_repayment");

        $loan = Loan::with(["borrower", "LoanStatusHistory", "LoanProduct"])->where("id", $loanid)->firstOrFail();
        $repayments = Repayment::where("loan_id", $loanid)->get();
        $total = Repayment::where("loan_id", $loanid)->sum("total_amount_paid");

        return view("loans.tabs.loan_pending_dues", [
            "loan" => $loan,
            "repayments" => $repayments,
            "total" => $total,
            "totalInterest" => $totalInterest,
            "totalPrincipal" => $totalPrincipal,
            "totalPaid" => $totalPaid,
            "totalPaidInterest" => $totalPaidInterest,
            "totalduetoday" => $totalduetoday,
            "totalduetodayInterest" => $totalduetodayInterest,
            "totalpaidtoday" => $totalpaidtoday,
            "totalpaidtodayInterest" => $totalpaidtodayInterest,
            "totalDue" => $totalDue,
            "totalDueInterest" => $totalDueInterest,
            "scheduleToday" => $scheduleToday,
        ]);
    }

    public function add_comments(Request $request)
    {
        $loanid = request()->query("loan_id");
        $loan = Loan::where("id", $loanid)->firstOrFail();

        // Check if it's a GET request to display the form
        if ($request->method() == "GET") {
            // Check if we are editing an existing comment
            if ($request->has('edit_comments') && $request->has('comments_id')) {
                $comment = LoanComment::find($request->comments_id);
                return view("loans.add_loan_comments", ["loan" => $loan, "comment" => $comment]);
            }

            return view("loans.add_loan_comments", ["loan" => $loan]);
        }

        // Get the staff ID from the logged-in user
        $staff = Staff::where("user_id", auth()->user()->id)->first()->id;
        $myuser = auth()->user();

        // If editing an existing comment, update it
        if ($request->has('comments_id')) {
            $comment = LoanComment::find($request->comments_id);
            $comment->comments = $request->comments_description;
            $comment->file = $request->comment_file;
            $comment->save();

            return redirect("/loans/view_loan_details?loan_id=" . $loan->id . "&tab=tab_comments")->with("success", "Comment updated!");
        }

        // If creating a new comment, create it
        LoanComment::create([
            "date" => now(),
            "staff_id" => $staff,
            "loan_id" => $loan->id,
            "borrower_id" => $loan->borrower_id,
            "comments" => $request->comments_description,
            "file" => $request->comment_file,
        ]);

        return redirect("/loans/view_loan_details?loan_id=" . $loan->id . "&tab=tab_comments")->with("success", "Comment saved!");
    }

    public function delete_comments($id)
    {
        $comment = LoanComment::where("id", $id)->firstOrFail();
        $loan = Loan::where("id", $comment->loan_id)->firstOrFail();
        LoanComment::where("id", $id)->delete();
        session()->flash('success', 'Comment deleted successfully.');
        return redirect("/loans/view_loan_details?loan_id=" . $loan->id . "&tab=tab_comments");
    }


    public function files()
    {
        $loanid = request()->query("loan_id");
        $loan = Loan::with(["borrower", "LoanStatusHistory", "LoanProduct"])->where("id", $loanid)->firstOrFail();
        $applicationIds = collect();
        if (LoanApplication::whereKey($loan->application_id)->exists()) {
            $applicationIds->push($loan->application_id);
        }
        $linkedApplicationId = LoanApplication::where('loan_id', $loanid)->value('id');
        if ($linkedApplicationId) {
            $applicationIds->push($linkedApplicationId);
        }
        $applicationIds = $applicationIds->unique()->values();
        $applicationFiles = $applicationIds->isEmpty()
            ? collect()
            : LoanFile::whereIn("loan_id", $applicationIds)->get();
        $loanApplication = $applicationIds->isEmpty()
            ? LoanApplication::where('loan_id', $loanid)->first()
            : LoanApplication::whereIn('id', $applicationIds)->first();
        if ($loanApplication) {
            $fieldMap = [
                'photo' => 'Photo',
                'id_card' => 'ID Card',
                'payslip' => 'Payslip',
                'bank_statement' => 'Bank Statement',
                'agreement' => 'Agreement',
                'loan_form' => 'Loan Form',
            ];
            $extraFiles = collect();
            foreach ($fieldMap as $field => $label) {
                $path = $loanApplication->{$field} ?? null;
                if ($path) {
                    $extraFiles->push((object) [
                        'id' => null,
                        'file' => $path,
                        'field_key' => $label,
                    ]);
                }
            }
            $otherFiles = $loanApplication->other_files ?? null;
            if ($otherFiles) {
                $decodedFiles = is_string($otherFiles) ? json_decode($otherFiles, true) : $otherFiles;
                if (is_array($decodedFiles)) {
                    foreach ($decodedFiles as $index => $path) {
                        if ($path) {
                            $extraFiles->push((object) [
                                'id' => null,
                                'file' => $path,
                                'field_key' => 'Other File ' . ($index + 1),
                            ]);
                        }
                    }
                } elseif (is_string($otherFiles)) {
                    $extraFiles->push((object) [
                        'id' => null,
                        'file' => $otherFiles,
                        'field_key' => 'Other File',
                    ]);
                }
            }
            if ($extraFiles->isNotEmpty()) {
                $applicationFiles = $applicationFiles->concat($extraFiles);
            }
        }
        $loanFiles = LoanFile::where("loan_id", $loanid)->get();
        $borrowerFiles = KycDocument::where('borrower_id', $loan->borrower_id)
            ->whereNull('business_id')
            ->get();
        $businessFiles = KycDocument::where('borrower_id', $loan->borrower_id)
            ->whereNotNull('business_id')
            ->get();
        $repayments = Repayment::where("loan_id", $loanid)->get();
        $total = Repayment::where("loan_id", $loanid)->sum("total_amount_paid");
        return view("loans.tabs.loan_files", [
            "applicationFiles" => $applicationFiles,
            "loanFiles" => $loanFiles,
            "loan" => $loan,
            "repayments" => $repayments,
            "total" => $total,
            "borrowerFiles" => $borrowerFiles,
            "businessFiles" => $businessFiles,
        ]);
    }

    public function upload_files(Request $request)
    {
        $loanid = request()->query("loan_id");
        $loan = Loan::with(["borrower", "LoanStatusHistory", "LoanProduct"])->where("id", $loanid)->firstOrFail();
        if ($request->method() == "GET") {
        } else {
            if ($request->loan_files) {
                $files = explode(",", $request->loan_files);
                foreach ($files as $file) {
                    LoanFile::create([
                        "file" => $file,
                        "loan_id" => $loan->id
                    ]);
                }
                return redirect("/loans/view_loan_details?loan_id=" . $loan->id . "&tab=tab_files");
            }
        }
        return view("loans.upload_files", ["loan" => $loan]);
    }



    public function delete_file($id)
    {
        $file = LoanFile::where("id", $id)->firstOrFail();
        $loanid = $file->loan_id;
        if (File::exists(public_path($file->file))) {
            // Delete the file
            File::delete(public_path($file->file));
        }
        $file->delete();
        return redirect("/loans/view_loan_details?loan_id=" . $loanid . "&tab=tab_files");
    }

    public function add_collateral()
    {
        $loanid = request()->query("loan_id");
        $loan = Loan::with(["borrower", "LoanStatusHistory", "LoanProduct"])->where("id", $loanid)->firstOrFail();
        $otherLoans = Loan::with(["borrower", "LoanStatusHistory", "LoanProduct"])->where("company_id", authCompany()->id)->get();
        return view("loans.add_loan_collateral", ["loan" => $loan, "otherLoans" => $otherLoans]);
    }
    public function add_collateralPost(Request $request)
    {
        dd($request->all());
    }


    public function destroy($id)
    {
        //Borrowers, Loans, Repayments, Savings, Savings Transactions,
        Loan::where("id", $id)->delete();
        return redirect("/loans/view_loans_branch")->with("success", "Loan deleted");
    }

    public function penaltySettings()
    {
        $loanid = request()->query("loan_id");
        $files = LoanFile::where("loan_id", $loanid)->get();
        $loan = Loan::with(["borrower", "LoanStatusHistory", "LoanProduct"])->where("id", $loanid)->firstOrFail();
        $repayments = Repayment::where("loan_id", $loanid)->get();
        $total = Repayment::where("loan_id", $loanid)->sum("total_amount_paid");
        return view("loans.tabs.penalty_settings", ["files" => $files, "loan" => $loan, "repayments" => $repayments, "total" => $total]);
    }


    public function download_statement(Request $request)
    {
        $borrowerId = $request->query('borrower_id');
        $sendEmail = $request->query('send_borrower_statement') == 1;
        $type = $request->query('type');

        if (!$borrowerId || !$sendEmail || $type !== 'email') {
            return response()->json(['error' => 'Invalid request parameters'], 400);
        }

        $borrower = Borrower::find($borrowerId);
        if (!$borrower) {
            return response()->json(['error' => 'Borrower not found'], 404);
        }
        $email = $borrower->email;
        $statementData = $this->generateStatementData($borrower);
        // $pdf = PDF::loadView('statements.borrower_statement', $statementData);
        $pdf = PDF::loadView('loans.downloads.client_statement.generate_statement', $statementData);

        try {
            $borrowerName = $borrower->first_name;

            Mail::send([], [], function ($message) use ($email, $pdf, $borrowerName) {
                $message->to($email)
                    ->subject('Your Borrower Statement')
                    ->attachData($pdf->output(), "borrower_statement.pdf", [
                        'mime' => 'application/pdf',
                    ])
                    ->setBody(
                        new \Symfony\Component\Mime\Part\TextPart(
                            'Dear ' . $borrowerName . ',<br><br>Please find your statement attached.<br><br>Best regards,<br>Your Company',
                            'utf-8',
                            'html'
                        )
                    );
            });

            return response()->json(['success' => 'Statement emailed successfully to the borrower']);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to email the statement: ' . $e->getMessage()], 500);
        }
    }


    private function generateStatementData($borrower)
    {
        return [
            'borrower' => $borrower,
            'transactions' => $borrower->transactions,
            'balance' => $borrower->balance,
            'generated_at' => now(),
        ];
    }

    public function downloadPdf(Request $request)
    {
        $borrowerName = $request->input('borrower_name');
        $schedules = json_decode($request->input('schedules'), true);

        $loan_details = [
            'borrowerName' => $borrowerName,
            'schedules' => $schedules,
            'loan_released_date' => $request->loan_released_date,
            'loan_due_date' => $request->loan_due_date,
            'loan_principal_amount' => (string)$request->loan_principal_amount,
            'loan_payment_scheme_id' => $request->loan_payment_scheme_id,
            'loan_interest' => (string)$request->loan_interest,
            'loan_interest_amount' => (string)$request->loan_interest_amount,
            'loan_total_fees_amount' => (string)$request->loan_total_fees_amount,
            'loan_due_amount' => (string)$request->loan_due_amount,
            'loan_duration_period' => $request->loan_duration_period,
            'loan_duration' => $request->loan_duration,
            'loan_interest_method' => $request->loan_interest_method,
            'loan_interest_type' => $request->loan_interest_type,
            'loan_interest_period' => $request->loan_interest_period,
        ];

        $pdf = PDF::loadView('pdf.loan_details', $loan_details);
        return $pdf->download('loan-details.pdf');
    }



    //APIs function
    //this function saves the Loan form schema
    public function updateLoanForm(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string',
            'category' => 'nullable|string',
            'type' => 'nullable|string',
            'loan_type' => 'required|string',
            'schema'    => 'required',
            'status' => 'required'
        ]);

        $schema = LoanFormSchema::updateOrCreate(
            [
                'loan_type' => $validated['loan_type']
            ],
            [
                'loan_type' => $validated['loan_type'],
                'schema' => $validated['schema'],
                'name' => $validated['name'],
                'status' => $validated['status'],
                'category' => $validated['category'],
                'type' => $validated['type'],
                'company_id' => auth()->user()->company_id,
                'branch_id' => auth()->user()->branch_id,
            ],

        );
        return response()->json($schema);
    }

    // Mobile: fetch form schema
    public function showLoanForm($loanType)
    {
        $schema = LoanFormSchema::where('loan_type', $loanType)->firstOrFail();
        //arrange the schema

        return response()->json($schema->schema);
    }


    public function getLoanTypes()
    {
        $loanTypes = [
            'individual_loans' => [
                ['key' => 'private_sector', 'label' => 'Private Sector'],
                ['key' => 'public_sector', 'label' => 'Public Sector'],
                ['key' => 'self_employed', 'label' => 'Self Employed'],
            ],
            'business_loans' => [
                ['key' => 'working_capital', 'label' => 'Working Capital'],
                ['key' => 'invoice_discounting', 'label' => 'Invoice Discounting'],
                ['key' => 'contract_financing', 'label' => 'Contract Financing'],
            ],
        ];

        return response()->json([
            'status' => 'success',
            'message' => 'Loan types retrieved successfully',
            'data' => $loanTypes
        ]);
    }
}
