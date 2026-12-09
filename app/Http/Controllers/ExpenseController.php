<?php

namespace App\Http\Controllers;

use App\Models\ChartOfAccount;
use App\Models\Expense;
use App\Models\ExpenseType;
use App\Models\AccountType;
use App\Models\Loan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

use App\Services\ChartOfAccountService;
use Symfony\Component\VarDumper\Caster\RedisCaster;

class ExpenseController extends Controller
{

    public function delete_expense_type(){
        // Get the ID from the request
        $id = request()->route('id');

        // Decrypt the ID
        $decryptedId = Crypt::decrypt($id);

        // Find the expense type by ID
        $expenseType = ExpenseType::find($decryptedId);

        if (!$expenseType) {
            return redirect()->back()->with('error', 'Expense type not found.');
        }

        // Check if the expense type has any expenses associated with it
        $expenses = Expense::where('expense_type', $expenseType->id)->get();
        if ($expenses->count() > 0) {
            return redirect()->back()->with('error', 'Cannot delete expense type with existing expenses.');
        }

        // Delete the expense type
        $expenseType->delete();

        return redirect()->back()->with('success', 'Expense type deleted successfully.');

    }

    public function add_expense_type(Request $request, $id = null)
    {
        $chartOfAccountService = new ChartOfAccountService;

        // Decrypt ID if editing
        $expense = null;
        if ($id) {
            $decryptedId = Crypt::decrypt($id);
            $expense = ExpenseType::find($decryptedId);
            if (!$expense) {
                return redirect()->back()->with('error', 'Expense type not found.');
            }
        }

        if ($request->isMethod('post')) {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'expense_type_operating' => 'required',
            ]);

            if ($expense) {
                // Update existing expense type
                $expense->update($validated);
                return redirect('/admin/view_expense_types')->with('success', 'Expense type updated successfully.');
            } else {

                DB::beginTransaction();

                $code = $chartOfAccountService->generateNextChartOfAccountCode(5);
                // dd($code);
                $group = 'Expense';
                $type = $request->expense_type_operating == 'Operating' ? 'Other Expenses' : 'Non-operating Expense';
                $cash_flow_type = $request->expense_type_operating == 'Operating' ? 'Operating activities' : 'Non-operating activities';
                $branches[] = auth()->user()->branch_id;
                // dd($code, $group, $type, $cash_flow_type, $branches);
                //create Chart of Account for the Expense type
                try {

                    // Create new expense type
                    ExpenseType::create($validated);

                    $chartOfAccountService->createEntry(
                        $code,
                        $request->name,
                        "editable",
                        $group,
                        $type,
                        $cash_flow_type,
                        $branches,
                    );

                    DB::commit();

                    return redirect('/admin/view_expense_types')->with('success', 'Chart of Account created successfully.');
                } catch (\Exception $e) {

                    DB::rollBack();

                    return back()->with('error', 'Failed to create Chart of Account: ' . $e->getMessage());
                }

                return redirect('/admin/view_expense_types')->with('success', 'Expense type created successfully.');
            }
        }

        return view('expenses.add_expense_type', compact('expense'));
    }

    public function view_expense_types(){

        $expenses = ExpenseType::orderBy('id','desc')->paginate(100);

        return view('expenses.view_expense_types', compact('expenses'));
    }

    public function view_expenses_branch(Request $request)
    {
        // Get expenses with pagination (10 items per page as an example)
        $expenses = Expense::orderBy('expense_date', 'desc')->paginate(10);

        // Return the view with expenses data
        return view('expenses.view_expenses_branch', compact('expenses'));
    }

    public function add_expense(Request $request)
    {

        if ($request->method() == "POST") {
            //start DB transaction
            DB::beginTransaction();

            // Validate the incoming request data
            $validator = Validator::make($request->all(), [
                'expense_type_id' => 'required|exists:expense_types,id',
                'expense_amount' => 'required',
                'expense_date' => 'required',
                // 'expense_loan_id' => 'nullable|exists:loans,id', // Adjust this according to your loan model
                'expense_recurring' => 'nullable|boolean',
                'expense_recurring_period' => 'nullable|string',
                'expense_description' => 'nullable|string',
                'dea_cash_bank_account'=>'required'
            ]);

            if ($validator->fails()) {
                return redirect()->back()
                    ->withErrors($validator)
                    ->withInput();
            }

            // Create a new expense
            $expense = new Expense();
            $expense->expense_type = $request->expense_type_id;
            $expense->expense_amount = convertFloat($request->expense_amount);

            // Convert the date from 'DD/MM/YYYY' to 'YYYY-MM-DD'
            $date = \DateTime::createFromFormat('d/m/Y', $request->expense_date);
            if ($date) {
                $expense->expense_date = $date->format('Y-m-d');
            } else {
                // Handle the error case if date conversion fails
                return redirect()->back()->withErrors(['expense_date' => 'Invalid date format.']);
            }

            $expense->loan_id = null;
            $expense->is_recurring = $request->expense_recurring;
            $expense->recurring_period = $request->expense_recurring_period; // optional
            $expense->description = $request->expense_description; // optional
            $expense->bank_account_id = $request->dea_cash_bank_account; // optional

            $myuser = auth()->user();
            $expense->branch_id = auth()->user()->branch_id;
            $expense->company_id = auth()->user()->company_id;

            $expense_type = ExpenseType::find($request->expense_type_id);
            if (!$expense_type) {
                return redirect()->back()->with('error', 'Invalid Expense type!');
            }

            $coa = ChartOfAccount::where('name', 'like', '%' . $expense_type->name . '%')->first();
            // Check if the COA exists
            if (!$coa) {
                return redirect()->back()->with('error', 'Chart of Account not found for the selected expense type!');
            }

            if ($coa) {
                $expense->coa_id = $coa->id;

                //Make A Journal Entry 
                $chartOfAccountService = new ChartOfAccountService;
                $narration = $request->expense_description;
                //($amount, $debit_coa_id, $credit_coa_id, $narration, $date,  $category, $debit_link_id, $debit_link_type , $credit_link_id, $credit_link_type, $borrower_id=null,$tax_rate=0)
                $chartOfAccountService->addJournalEntry($expense->expense_amount, $coa->id, $request->dea_cash_bank_account, $narration, $expense->expense_date, 'Expense',$expense->id,'expense'); 

            }

            // Save the expense
            $expense->save();

            // Commit the transaction
            DB::commit();
            

            // Redirect to the expenses view page with success message
            return redirect('/expenses/view_expenses_branch')->with('success', 'Expense added successfully!');
        }

        // $loans = [];
        // $loans = Loan::all();
        $expenseTypes = ExpenseType::all(); // Fetch

        $cashBankTypeIds = AccountType::whereIn('name', ['Cash Balances', 'Cash and Bank'])->pluck('id')->toArray();

        $accounts = ChartOfAccount::whereIn('type', $cashBankTypeIds)->get();

        return view('expenses.add_expense', compact('expenseTypes', 'accounts'));
    }

    function add_bulk_expenses_csv()
    {



        


        return view('expenses.add_bulk_expenses_csv');
    }

    
}
