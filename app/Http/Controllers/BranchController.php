<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Staff;
use App\Models\StaffBranch;
use App\Models\User;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Services\FileUploadService;

class BranchController extends Controller
{
    public function index()
    {
        $company = Company::with("branches")->where("id", auth()->user()->company_id)->first();
        $branches = Branch::where("home_branch_id", $company->id)->get();
        return view("branches.change_branch", ["branches" => $branches]);
    }

    public function manage_company(Request $request, $id=null)
    {

        // if this request is a post request, then update the company information
        if ($request->isMethod('post')) {
                
            // Validate required fields
            $validated = $request->validate([
                'company_name'   => 'required|string|max:255',
                'accounting_type' => 'required|string|in:cash,accrual',
                'address'       => 'nullable|string|max:255',
                'city'          => 'nullable|string|max:255',
                'state'         => 'nullable|string|max:255',
                'zipcode'       => 'nullable|string|max:20',
                'website'       => 'nullable|url|max:255',
                'company_logo'  => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            ]);

            //get the current compnay
            $company = authCompany();
            if (!$company) {
                return redirect()->back()->with('error', 'You do not have permission to edit this company.');
            }

            // Update company information
            $company->company_name     = $validated['company_name'];
            $company->accounting_type     = $validated['accounting_type'];
            $company->address  = $validated['address'] ?? null;
            $company->city     = $validated['city'] ?? null;
            $company->state    = $validated['state'] ?? null;
            $company->zipcode  = $validated['zipcode'] ?? null;
            $company->website  = $validated['website'] ?? null;
            if ($request->filled('business_date')) {
                $company->business_date = Carbon::parse($request->business_date)->format('Y-m-d');
            }

            if ($request->hasFile('company_logo')) {
                $uploads = app(FileUploadService::class);
                if ($company->logo && $uploads->exists($company->logo)) {
                    $uploads->delete($company->logo);
                }
                $company->logo = $uploads->store($request->file('company_logo'), 'company_logos');
            }

            $company->save();

            return redirect('/admin/manage_company')
                ->with('success', 'Company information updated successfully.');
        }

    
        return view('branches.manage_company', [
            'company' => $id ? Company::findOrFail($id) : authCompany(),
            'url' => $id ? "/admin/manage_company/$id" : '/admin/manage_company'
        ]);
    }



    public function create($id=null)
    {
        $branch = null;
        $url = '';
        if ($id) {
            $url = "/admin/add_branch/$id";
            $branch = Branch::find($id);

            if ($branch) {
                $company = Company::find($branch->home_branch_id);

                if ($company && $company->user_id === Auth::id()) {
                    // Allow editing the branch
                    // Proceed with the editing logic here
                } else {
                    // Deny access
                    return redirect()->back()->with('error', 'You do not have permission to edit this branch.');
                }
            } else {
                // Redirect back with a branch not found error
                return redirect()->back()->with('error', 'Branch not found.');
            }
        }else{
            $url = '/admin/add_branch';
        }


        $company = Company::with("branches")->where("user_id", auth()->user()->id)->first();
        $branches = Branch::where("home_branch_id", $company->id)->get();
        return view("branches.add_branch", ["branches" => $branches, "company" => $company, "branch"=>$branch,"url"=>$url]);
    }

    public function store(Request $request, $id = null)
    {
        $rules = [
            "branch_name" => 'required|string|max:255|min:3',
            "branch_open_date" => "required|string",
            "branch_min_loan_amount" => "numeric|nullable",
            "branch_max_loan_amount" => "numeric|nullable",
            "branch_min_interest_rate" => "numeric|nullable",
            "branch_max_interest_rate" => "numeric|nullable",
        ];

        if ($request->account_settings_override == 1) {
            $rules["branch_currency"] = "required|string";
            $rules["branch_country"] = "required|string";
            $rules["branch_dateformat"] = "required|string";
            $rules["branch_currency_in_words"] = "nullable|string";
        }

        $this->validate($request, $rules);
        $company = authCompany();



        if ($id) {
            // Editing an existing branch
            $branch = Branch::findOrFail($id);
            $message = "Branch updated!";
        } else {
            // Creating a new branch
            $branch = new Branch();
            $branch->timezone = $company->timezone;
            $branch->decimal_separator = $company->decimal_separator;
            $branch->home_branch_id = $company->id;
            $branch->accrual_or_cash_based_accounting = "cash";
            $branch->financial_year_start_day = 1;
            $branch->financial_year_start_month = 1;
            $message = "Branch created!";
        }

        // dd($id, $branch);

        $branch->branch_name = $request->branch_name;
        $branch->country = $request->account_settings_override == 1 ? $request->branch_country : $company->country;
        $branch->currency = $request->account_settings_override == 1 ? $request->branch_currency : $company->currency;
        $branch->date_format = $request->account_settings_override == 1 ? $request->branch_dateformat : $company->date_format;
        $branch->branch_open_date = Carbon::createFromFormat('m/d/Y', $request->branch_open_date)->format('Y-m-d');
        $branch->currency_in_words = $request->account_settings_override == 1 ? $request->branch_currency_in_words : $company->currency;
        $branch->max_loan_amount = $request->branch_max_loan_amount ?: 0;
        $branch->min_loan_interest_rate = $request->branch_min_interest_rate ?: 0;
        $branch->max_loan_interest_rate = $request->branch_max_interest_rate ?: 0;

        $branch->save();

        if (!$id) {
            // Only create StaffBranch for new branches
            $staff = Staff::where("user_id", auth()->id())->first();
            StaffBranch::create([
                "staff_id" => $staff->id,
                "branch_id" => $branch->id,
            ]);
        }

        return redirect($request->back_url)->with("success", $message);
    }



    public function view()
    {
        $company = Company::with("branches")->where("id", auth()->user()->company_id)->first();
        if($company){
           $branches = Branch::where("home_branch_id", $company->id)->get();
        }
        return view("branches.view_branches", ["branches" => $branches]);
    }

    public function changeBranch()
    {
    
        $id = request()->query("branch");

        // $company = Company::where("id", auth()->user()->company_id)->first();
        // $company->active_branch_id = $id;
        // $company->save();

        $user = User::find(auth()->user()->id);
        $staff = Staff::where('user_id', auth()->user()->id)->first();
        if($user && $staff){
            $user->branch_id = $id;
            $user->save();

            $staff->branch_id = $id;
            $staff->save();

            auth()->setUser($user->fresh());
            // dd(auth()->user()->company_id, auth()->user()->branch_id);
        }
        
        return redirect("/home/home_branch")->with("success", "Branch updated!");
    }
}
