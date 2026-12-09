<?php

namespace App\Http\Controllers;

use App\Models\Borrower;
use App\Models\Branch;
use App\Models\Loan;
use App\Models\LoanApplication;
use App\Models\LoanOfficer;
use App\Models\LoanProduct;
use App\Models\Schedule;
use App\Models\Staff;
use App\Services\LoanProvisioningReportService;
use App\Support\EodBatchRef;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Yajra\DataTables\Facades\DataTables;

class ReportController extends Controller
{
    //
    public function balance_due_report()
    {
        $reportType = request()->query("report_type");
        $data = [];
        $company = authCompany();
        $isObj = false;

        switch ($reportType) {
            case 'loan_officers':
                // Loan officer logic
                $branches = Branch::where("home_branch_id", $company->id)->pluck("id")->toArray();
                $search_str = request()->query("search_str");
                $loanOfficers = LoanOfficer::with("OpenLoans")->whereHas("OpenLoans")->whereIn("branch_id", $branches)
                    ->where(function ($query) use ($search_str) {
                        $query->where("first_name", "LIKE", "%" . $search_str . "%")
                            ->orWhere("last_name", "LIKE", "%" . $search_str . "%");
                    });
                if (request()->query("end_date") != "" && request()->query("start_date") != "") {
                    $start = request()->query("start_date");
                    $end = request()->query("end_date");
                    $loanOfficers = $loanOfficers->whereBetween("created_at", [$start, $end]);
                }
                $data = $loanOfficers->get();
                break;

            case 'loan_products':
                // Loan products logic
                $branches = Branch::where("home_branch_id", $company->id)->pluck("id")->toArray();
                $search_str = request()->query("search_str");
                $loanProducts = LoanProduct::with("OpenLoans")->whereHas("OpenLoans")
                    ->where(function ($query) use ($search_str) {
                        $query->where("loan_product_name", "LIKE", "%" . $search_str . "%");
                    });
                if (request()->query("end_date") != "" && request()->query("start_date") != "") {
                    $start = request()->query("start_date");
                    $end = request()->query("end_date");
                    $loanProducts = $loanProducts->whereBetween("created_at", [$start, $end]);
                }
                $data = $loanProducts->get();
                break;

            case 'loans':
                // Loan calculation and repayment logic
                $branches = Branch::where("home_branch_id", $company->id)->pluck("id")->toArray();
                $search_str = request()->query("search_str");
                $start = request()->query("start_date") ?: Carbon::now()->startOfDay()->format("Y-m-d");
                $end = request()->query("end_date") ?: Carbon::now()->endOfDay()->format("Y-m-d");
                $loans = Loan::with(['borrower', 'schedules', 'repayments'])
                    ->whereHas("schedules", function ($query) use ($start, $end) {
                        $query->where("status", "pending")
                            ->whereBetween("repayment_date", [$start, $end]);
                    });
                if (!empty($search_str)) {
                    $loans->whereHas("borrower", function ($query) use ($search_str) {
                        $query->where("first_name", "LIKE", "%{$search_str}%")
                            ->orWhere("last_name", "LIKE", "%{$search_str}%")
                            ->orWhere("business_name", "LIKE", "%{$search_str}%");
                    });
                }
                $data = $loans->get();
                break;

            default:
                // Borrower logic for other cases
                $branches = Branch::where("home_branch_id", $company->id)->pluck("id")->toArray();
                $search_str = request()->query("search_str");
                $borrowers = Borrower::with("OpenLoans")
                    ->whereHas("OpenLoans")
                    ->whereIn("branch_id", $branches)
                    ->when($search_str, function ($query, $search_str) {
                        $query->where(function ($subquery) use ($search_str) {
                            $subquery->where("first_name", "LIKE", "%{$search_str}%")
                                ->orWhere("last_name", "LIKE", "%{$search_str}%")
                                ->orWhere("business_name", "LIKE", "%{$search_str}%");
                        });
                    });
                if (request()->query("end_date") != "" && request()->query("start_date") != "") {
                    $start = request()->query("start_date");
                    $end = request()->query("end_date");
                    $borrowers = $borrowers->whereBetween("created_at", [$start, $end]);
                }
                $data = $borrowers->get();
                break;
        }

        return view('reports.balance_due_report', ["report_type" => $reportType, "data" => $data, "isObj" => $isObj]);
    }

    function view_collections_report_branch()
    {

        return view('reports.view_collections_report_branch');
    }

    function collector_report()
    {

        return view('reports.collector_report');
    }

    public function credit_team_performance(Request $request)
    {
        $user = auth()->user();
        $roleName = $user->staff->role->role_name ?? null;

        if ($roleName !== 'Credit Manager') {
            return redirect()->back()->with('error', 'Only the Credit Manager can view this report.');
        }

        $requestedDate = $request->query('date');
        try {
            $reportDate = $requestedDate
                ? Carbon::parse($requestedDate)->toDateString()
                : Carbon::now()->toDateString();
        } catch (\Exception $e) {
            $reportDate = Carbon::now()->toDateString();
        }

        $companyId = $user->company_id;
        $branchId = $user->branch_id;

        $creditStaff = Staff::with('role')
            ->where('company_id', $companyId)
            ->where('branch_id', $branchId)
            ->whereHas('role', function ($query) {
                $query->where('role_name', 'Credit Department');
            })
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();

        $staffRows = $creditStaff->map(function ($staff) use ($reportDate, $companyId) {
            $count = LoanApplication::where('company_id', $companyId)
                ->where('in_charge', $staff->email)
                ->whereDate('in_charge_time', $reportDate)
                ->count();

            return [
                'name' => trim($staff->first_name . ' ' . $staff->last_name),
                'email' => $staff->email,
                'count' => $count,
            ];
        });

        $creditManagers = Staff::with('role')
            ->where('company_id', $companyId)
            ->where('branch_id', $branchId)
            ->whereHas('role', function ($query) {
                $query->where('role_name', 'Credit Manager');
            })
            ->get();

        $managerNames = $creditManagers
            ->map(function ($manager) {
                return trim($manager->first_name . ' ' . $manager->last_name);
            })
            ->filter()
            ->values()
            ->all();

        $managerEmails = $creditManagers
            ->pluck('email')
            ->filter()
            ->values()
            ->all();

        $managerFeedbackQuery = LoanApplication::where('company_id', $companyId)
            ->whereDate('updated_at', $reportDate);

        if (count($managerNames) > 0 || count($managerEmails) > 0) {
            $managerFeedbackQuery->where(function ($query) use ($managerNames, $managerEmails) {
                foreach ($managerNames as $name) {
                    $query->orWhere('feedback', 'like', '%' . $name . '%');
                }
                foreach ($managerEmails as $email) {
                    $query->orWhere('feedback', 'like', '%' . $email . '%');
                }
            });
        } else {
            $managerFeedbackQuery->whereRaw('1 = 0');
        }

        $sentToManager = (clone $managerFeedbackQuery)->count();
        $sentToManagerUpdate = (clone $managerFeedbackQuery)
            ->where('status', 'update_required')
            ->count();
        $sentToManagerRejected = (clone $managerFeedbackQuery)
            ->where('status', 'rejected')
            ->count();

        return view('reports.credit_team_performance', [
            'reportDate' => $reportDate,
            'staffRows' => $staffRows,
            'sentToManager' => $sentToManager,
            'sentToManagerUpdate' => $sentToManagerUpdate,
            'sentToManagerRejected' => $sentToManagerRejected,
            'managerNames' => $managerNames,
            'managerEmails' => $managerEmails,
        ]);
    }

    function disbursement_report()
    {

        return view('reports.disbursement_report');
    }

    function fees_report()
    {

        return view('reports.fees_report');
    }

    function monthly_report()
    {
        $authCompany = authCompany()->id;
        $selectedDate = request()->query("end_date") ?? Carbon::now()->format('Y-m-d');
        $loanIds = Loan::where("company_id", $authCompany)->pluck("id")->toArray();

        $allMonths = [];
        if ($selectedDate != "") {
            for ($i = 0; $i <= 5; $i++) {
                $s = Carbon::createFromDate($selectedDate);
                if ($i > 0) $s = $s->subMonth($i);
                $startDate = $s->startOfMonth()->format("Y-m-d");
                $endDate = $i == 0 ? $selectedDate : $s->endOfMonth()->format("Y-m-d");

                // Get the filtered schedules once
                $schedule = Schedule::whereIn("loan_id", $loanIds)
                    ->whereBetween("repayment_date", [$startDate, $endDate]);

                // Now perform calculations based on the filtered schedule
                $principalReceived = $schedule->where("status", Schedule::$completed)->sum("loan_amount");
                $interestReceived = $schedule->where("status", Schedule::$completed)->sum("interest_repayment");
                $newLoans = Loan::where("company_id", $authCompany)->whereBetween("created_at", [$startDate, $endDate])->count();

                $allMonths[] = [
                    "start_date" => "1" . Carbon::createFromDate($startDate)->format("S M, y"),
                    "end_date" => Carbon::createFromDate($endDate)->format("dS M, y"),
                    "principal_balance" => $schedule->sum("principal_balance"),
                    "principal_received" => $principalReceived,
                    "interest_received" => $interestReceived,
                    "fee_received" => 0, // Assuming fees are handled separately
                    "penalty_received" => 0, // Assuming penalty is handled separately
                    "total_received" => $principalReceived + $interestReceived,
                    "new_loans" => $newLoans,
                    "number_of_repayments" => $schedule->where("status", Schedule::$completed)->sum("due_amount"),
                    "pending_due" => $schedule->where("status", Schedule::$pending)->sum("due_amount"),
                    "total_paid" => 0 // Assuming this needs to be calculated
                ];
            }
        }
        return view('reports.monthly_report', ["all" => $allMonths]);
    }



    public function outstanding_report(Request $request)
    {
        // Set end date to today if not provided by the user
        $endDateInput = $request->input('end_date', now()->format('d/m/Y'));

        try {
            $endDate = Carbon::createFromFormat('d/m/Y', $endDateInput)->startOfDay();
        } catch (\Exception $e) {
            return back()->withErrors(['end_date' => 'Invalid date format. Please use dd/mm/yyyy.']);
        }

        // Fetch loans with schedules and repayments up to the specified date
        $loans = Loan::with(['borrower', 'schedules' => function ($query) use ($endDate) {
            $query->where('repayment_date', '<=', $endDate);
        }, 'repayments' => function ($query) use ($endDate) {
            $query->where('collection_date', '<=', $endDate);
        }])
            ->where('loan_release_date', '<=', $endDate)
            ->get();

        // Calculate outstanding amounts
        $outstandingLoans = $loans->map(function ($loan) use ($endDate) {
            $totalDue = $loan->total_outstanding_amount; // Use total due amount from loan table

            // Calculate total payments made until the end date
            $totalPayments = $loan->repayments->sum('total_amount_paid');

            // Calculate the total outstanding amount
            $outstandingAmount = $totalDue - $totalPayments;

            return [
                'borrower' => $loan->borrower->name(),
                'loan_amount' => $loan->loan_amount,
                'interest_amount' => $loan->interest_amount,
                'fees_amount' => $loan->fees_amount,
                'penalty_amount' => $loan->penalty_amount,
                'outstanding_amount' => $outstandingAmount
            ];
        });

        return view('reports.outstanding_report', compact('outstandingLoans', 'endDate'));
    }


    function at_a_glance()
    {

        return view('reports.at_a_glance');
    }

    public function portfolio_at_risk()
    {
        $searchDate = request()->query("search_to_date") ? request()->query("search_to_date") : "";
        $duedate = request()->query("par_days") ? request()->query("par_days") : 30;

        if ($searchDate == "") {
            $carbon = Carbon::now()->subDays($duedate)->format("Y-m-d");
            $carbon2 = Carbon::now()->subDays($duedate * 2)->format("Y-m-d");
            $carbon3 = Carbon::now()->subDays($duedate * 3)->format("Y-m-d");
        } else {
            $carbon = Carbon::createFromDate($searchDate)->subDays($duedate)->format("Y-m-d");
            $carbon2 = Carbon::createFromDate($searchDate)->subDays($duedate * 2)->format("Y-m-d");
            $carbon3 = Carbon::createFromDate($searchDate)->subDays($duedate * 3)->format("Y-m-d");
        }
        $totalPortfolio = Loan::sum("loan_amount");
        $day1 = Loan::with("PendingSchedules")->whereHas("PendingSchedules")->where("maturity_date", "<", $carbon)->sum("loan_amount");
        $day2 = Loan::with("PendingSchedules")->whereHas("PendingSchedules")->where("maturity_date", "<", $carbon2)->sum("loan_amount");
        $day3 = Loan::with("PendingSchedules")->whereHas("PendingSchedules")->where("maturity_date", "<", $carbon3)->sum("loan_amount");
        $data = [
            "30days" => [
                "total" => $day1,
                "no_of_loans" => Loan::with("PendingSchedules")->whereHas("PendingSchedules")->where("maturity_date", "<", $carbon)->count(),
                "percent" => ($day1 / $totalPortfolio) * 100,
                "risk" => $duedate
            ],
            "60days" => [
                "total" => $day2,
                "no_of_loans" => Loan::with("PendingSchedules")->whereHas("PendingSchedules")->where("maturity_date", "<", $carbon2)->count(),
                "percent" => ($day2 / $totalPortfolio) * 100,
                "risk" => $duedate * 2
            ],
            "90days" => [
                "total" => $day3,
                "no_of_loans" => Loan::with("PendingSchedules")->whereHas("PendingSchedules")->where("maturity_date", "<", $carbon3)->count(),
                "percent" => ($day3 / $totalPortfolio) * 100,
                "risk" => $duedate * 3
            ],
        ];

        return view('reports.portfolio_at_risk', ["data" => $data]);
    }




    public function individualCustomers()
    {
        return view('reports.individual_customers');
    }


    public function getIndividualCustomers(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = DB::table('borrowers')
            ->leftJoin('next_of_kins', 'borrowers.id', '=', 'next_of_kins.borrower_id')
            ->select([
                'borrowers.unique_number as CustomerID',
                DB::raw("CONCAT(borrowers.first_name, ' ', IFNULL(borrowers.middle_name,''), ' ', borrowers.last_name) as FullName"),
                'borrowers.address as Address',
                'borrowers.email as Email',
                'borrowers.phone as Phone',
                'borrowers.city as LGA',
                'borrowers.state as State',
                'borrowers.dob as DOB',
                'borrowers.country as Country',
                'borrowers.id_type as MeansOfID',
                'borrowers.id_value as IDNumber',
                DB::raw("CONCAT(IFNULL(next_of_kins.first_name,''), ' ', IFNULL(next_of_kins.middle_name,''), ' ', IFNULL(next_of_kins.last_name,'')) as NextOfKin"),
                'next_of_kins.phone as NextOfKinPhone',
                'borrowers.created_at'
            ])
            ->where('borrowers.customer_type', 'individual')->where('borrowers.company_id', $companyId);


        // Apply filters
        if ($request->has('start_date') && $request->has('end_date')) {
            $query->whereBetween('borrowers.created_at', [$request->start_date, $request->end_date]);
        }

        $customers = DataTables::of($query)->make(true);
        $data = $customers->getData(true); // returns an array

        return response()->json([
            'draw' => intval($request->input('draw')),
            'recordsTotal' => $data['recordsTotal'],
            'recordsFiltered' => $data['recordsFiltered'],
            'data' => $data['data'],
        ]);
    }


    public function corporateCustomers()
    {
        return view('reports.corporate_customers');
    }


    public function getCorporateCustomers(Request $request)
    {

        $companyId = auth()->user()->company_id;
        $query = DB::table('business_applications')
            ->leftJoin('borrowers', 'business_applications.borrower_id', '=', 'borrowers.id')
            ->select([
                'business_applications.business_name as BusinessName',
                'borrowers.address as Address',

                // From borrower relation
                DB::raw("CONCAT(borrowers.first_name, ' ', IFNULL(borrowers.middle_name,''), ' ', borrowers.last_name) as Name"),
                'borrowers.email as Email',
                'borrowers.phone as Phone',
                // Business specific
                'business_applications.cac_regno as RegistrationNumber',
                'business_applications.date_of_incorporation as DateIncorporated',
                DB::raw("CONCAT(borrowers.first_name, ' ', IFNULL(borrowers.last_name,'')) as ContactPersonName"),
                'business_applications.nature_of_business as BusinessNature',

                // Placeholder or could come from another relation
                DB::raw("'' as ReferenceNo"),
                DB::raw("borrowers.phone as BusinessPhoneNo"),

                'business_applications.tax_id as TaxIDNo',
                'business_applications.business_name as BusinessName',
                DB::raw("'' as TradeName"),

                'business_applications.industry as IndustrialSector',
                'business_applications.business_type as BusinessType',
                'business_applications.website as WebAddress',

                'business_applications.date_of_incorporation as CompanyRegDate',
                DB::raw("business_applications.created_at as BusinessCommencementDate"),

                'business_applications.created_at'
            ]);

        // filter by date
        if ($request->has('start_date') && $request->has('end_date')) {
            $query->whereBetween('created_at', [$request->start_date, $request->end_date]);
        }

        $query->where('business_applications.company_id', $companyId);

        return DataTables::of($query)->make(true);
    }


    public function accounts()
    {
        $companyId = authCompany()->id;
        $latestSavings = DB::table('savings')
            ->select('borrower_id', DB::raw('MAX(id) as max_id'))
            ->groupBy('borrower_id');

        $borrowers = Borrower::withoutGlobalScopes()
            ->where('borrowers.company_id', $companyId)
            ->whereNull('borrowers.deleted_at')
            ->leftJoinSub($latestSavings, 'ls', function ($join) {
                $join->on('borrowers.id', '=', 'ls.borrower_id');
            })
            ->leftJoin('savings as s', 's.id', '=', 'ls.max_id')
            ->orderBy('borrowers.first_name')
            ->get([
                'borrowers.id',
                'borrowers.first_name',
                'borrowers.last_name',
                'borrowers.business_name',
                'borrowers.customer_type',
                's.account_number',
            ]);

        return view('reports.all_accounts', compact('borrowers'));
    }

    public function getAccountsData(Request $request)
    {
        $asOfDate = $request->input('end_date');
        $companyId = authCompany()->id;
        if ($asOfDate) {
            $asOfDate = parseDate($asOfDate) ?? \Carbon\Carbon::parse($asOfDate)->toDateString();
        } else {
            $asOfDate = business_date($companyId) ?? now()->toDateString();
        }
        $query = DB::table('savings')
            ->leftJoin('borrowers', 'savings.borrower_id', '=', 'borrowers.id')
            ->leftJoin('savings_products', 'savings.savings_product_id', '=', 'savings_products.id')
            ->leftJoin('branches', 'savings.branch_id', '=', 'branches.id')
            ->leftJoin('staffs', 'savings.staff_id', '=', 'staffs.id')
            ->where('savings.company_id', $companyId)
            ->when($asOfDate, function ($q) use ($asOfDate) {
                $q->whereDate('savings.created_at', '<=', $asOfDate);
            })
            ->when($asOfDate, function ($q) use ($asOfDate) {
                $latestSdb = DB::table('savings_daily_balances')
                    ->select('savings_id', DB::raw('MAX(balance_date) as max_date'))
                    ->whereDate('balance_date', '<=', $asOfDate)
                    ->groupBy('savings_id');

                $q->leftJoinSub($latestSdb, 'sdb_max', function ($join) {
                    $join->on('savings.id', '=', 'sdb_max.savings_id');
                })
                    ->leftJoin('savings_daily_balances as sdb', function ($join) {
                        $join->on('savings.id', '=', 'sdb.savings_id')
                            ->on('sdb.balance_date', '=', 'sdb_max.max_date');
                    });
            })
            ->when($request->filled('borrower_id'), function ($q) use ($request) {
                $q->where('savings.borrower_id', $request->borrower_id);
            })
            ->leftJoin('savings_transactions as st', function ($join) use ($asOfDate) {
                $join->on('savings.id', '=', 'st.savings_id');
                \App\Scopes\HideAbandonedTransactionsScope::exclude($join, 'st.status_id');
                if ($asOfDate) {
                    $join->whereDate('st.effective_at', '=', $asOfDate);
                }
            })
            ->select([
                'savings.account_name as AccountName',
                'savings.old_account_number as AccountNo',
                'savings.nuban as NUBAN',
                DB::raw("'' as ReferenceNo"),
                'borrowers.bvn as BVN',

                'savings_products.product_name as Product',
                $asOfDate
                    ? DB::raw("COALESCE(sdb.ledger_balance, 0) as LedgerBal")
                    : DB::raw("savings.ledger_balance as LedgerBal"),
                $asOfDate
                    ? DB::raw("COALESCE(sdb.available_balance, 0) as AvailBal")
                    : DB::raw("savings.available_balance as AvailBal"),
                DB::raw("'' as LinkedSavingsBal"),

                'branches.branch_name as Branch',
                DB::raw("branches.state as Region"),

                'borrowers.phone as PhoneNo',
                'savings.status as Status',
                'savings.account_tier as AccountTierLevel',

                'savings.created_at as DateOpened',
                'savings.updated_at as LastActivityDate',

                'borrowers.gender as Gender',
                'borrowers.dob as DOB',
                'borrowers.address as Address',
                'borrowers.email as EmailAddress',

                DB::raw("'' as TIN"),
                'borrowers.nin as NIN',

                DB::raw("CONCAT(staffs.first_name,' ',staffs.last_name) as AccountOfficer"),
                'staffs.id as AccountOfficerCode',

                DB::raw("'' as GroupCode")
            ])
            ->addSelect(DB::raw("SUM(COALESCE(st.amount_signed, (COALESCE(st.credit,0) - COALESCE(st.debit,0)))) as PeriodNet"))
            ->groupBy(
                'savings.id',
                'savings.account_name',
                'savings.old_account_number',
                'savings.nuban',
                'borrowers.bvn',
                'savings_products.product_name',
                'savings.ledger_balance',
                'savings.available_balance',
                'branches.branch_name',
                'branches.state',
                'borrowers.phone',
                'savings.status',
                'savings.account_tier',
                'savings.created_at',
                'savings.updated_at',
                'borrowers.gender',
                'borrowers.dob',
                'borrowers.address',
                'borrowers.email',
                'borrowers.nin',
                'staffs.first_name',
                'staffs.last_name',
                'staffs.id'
            );
        if ($asOfDate) {
            $query->groupBy('sdb.closing_balance', 'sdb.available_balance', 'sdb.ledger_balance', 'sdb_max.max_date');
        }

        $totalLedgerBalanceQuery = DB::table('savings')
            ->where('savings.company_id', $companyId)
            ->when($asOfDate, function ($q) use ($asOfDate) {
                $q->whereDate('savings.created_at', '<=', $asOfDate);
            })
            ->when($asOfDate, function ($q) use ($asOfDate) {
                $latestSdb = DB::table('savings_daily_balances')
                    ->select('savings_id', DB::raw('MAX(balance_date) as max_date'))
                    ->whereDate('balance_date', '<=', $asOfDate)
                    ->groupBy('savings_id');

                $q->leftJoinSub($latestSdb, 'sdb_max', function ($join) {
                    $join->on('savings.id', '=', 'sdb_max.savings_id');
                })
                    ->leftJoin('savings_daily_balances as sdb', function ($join) {
                        $join->on('savings.id', '=', 'sdb.savings_id')
                            ->on('sdb.balance_date', '=', 'sdb_max.max_date');
                    });
            })
            ->when($request->filled('borrower_id'), function ($q) use ($request) {
                $q->where('savings.borrower_id', $request->borrower_id);
            })
            ->selectRaw($asOfDate
                ? 'SUM(COALESCE(sdb.ledger_balance, 0)) as total_ledger_balance'
                : 'SUM(savings.ledger_balance) as total_ledger_balance');
        $totalLedgerBalance = (float) $totalLedgerBalanceQuery->value('total_ledger_balance');

        return DataTables::of($query)->with([
            'total_ledger_balance' => $totalLedgerBalance,
        ])->make(true);
    }

    public function fixedDeposits()
    {
        return view('reports.fixed_deposits');
    }

    public function getFixedDepositsData(Request $request)
    {
        $query = DB::table('fixed_deposits')
            ->leftJoin('borrowers', function ($join) {
                $join->on('fixed_deposits.owner_id', '=', 'borrowers.id')
                    ->where('fixed_deposits.owner', '=', 'customer');
            })
            ->leftJoin('branches', 'fixed_deposits.branch_id', '=', 'branches.id')
            ->leftJoin('staffs', 'fixed_deposits.user_id', '=', 'staffs.id')
            ->select([
                DB::raw("COALESCE(CONCAT(borrowers.first_name,' ',borrowers.last_name), 'RexBank') as AccountName"),
                DB::raw("fixed_deposits.fd_account_no as AccountNo"),
                'branches.branch_name as Branch',
                'fixed_deposits.amount as Amount',
                DB::raw("fixed_deposits.duration_days * 30 as TenureInDays"),
                'fixed_deposits.deposit_description as Product',
                'fixed_deposits.maturity_date as MaturationDate',
                'fixed_deposits.start_date as DateInitiated',
                'fixed_deposits.interest_rate as APY',
                DB::raw("'End of Tenure' as InterestPaymentType"),
                DB::raw("(fixed_deposits.amount * (fixed_deposits.interest_rate/100)) as TotalInterestPayable"),
                DB::raw("0 as TotalInterestPayableToDate"), // Placeholder (depends on transactions)
                DB::raw("0 as TotalInterestAccrued"),       // Placeholder (depends on accrual logic)
                DB::raw("CONCAT(staffs.first_name,' ',staffs.last_name) as AccountOfficer"),
            ])
            ->where(function ($q) {
                // target savings and placements share the fixed_deposits table;
                // null is the column default and counts as a fixed deposit
                $q->where('fixed_deposits.account_type', 'fixed_deposit')
                    ->orWhereNull('fixed_deposits.account_type');
            });

        if ($request->filled('start_date')) {
            $query->whereDate('fixed_deposits.start_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('fixed_deposits.start_date', '<=', $request->end_date);
        }

        return DataTables::of($query)->make(true);
    }


    public function callover()
    {
        return view('reports.callover');
    }

    /**
     * Get data for DataTables.
     */
    public function getCalloverData(Request $request)
    {
        $user = auth()->user();
        $roleName = $user?->staff?->role?->role_name ?? '';
        $isManager = stripos($roleName, 'manager') !== false;

        $query = DB::table('journals')
            ->leftJoin('chart_of_accounts', 'journals.coa_id', '=', 'chart_of_accounts.id')
            ->leftJoin('savings', 'journals.link_id', '=', 'savings.id')
            ->leftJoin('branches', 'journals.branch_id', '=', 'branches.id')
            ->select([
                'journals.created_at as FinancialDate',
                'journals.journal_date as TransactionDate',
                'journals.posted_by_name as Teller',
                'journals.batch_ref as ReferenceNo',
                DB::raw("
            CASE
                WHEN journals.link_type = 'savings' AND journals.link_id IS NOT NULL AND journals.link_id <> ''
                THEN savings.account_name
                ELSE chart_of_accounts.name
            END AS AccountName
        "),
                DB::raw("
            CASE
                WHEN journals.link_type = 'savings' AND journals.link_id IS NOT NULL AND journals.link_id <> ''
                THEN savings.account_number
                ELSE chart_of_accounts.code
            END AS AccountNo
        "),
                DB::raw("
            CASE
                WHEN journals.link_type = 'savings' AND journals.link_id IS NOT NULL AND journals.link_id <> ''
                THEN savings.nuban
                ELSE chart_of_accounts.code
            END AS NUBAN
        "),
                'branches.branch_name as Branch',
                'journals.debit_amount as Debit',
                'journals.credit_amount as Credit',
                'journals.type as EntryCode',
                DB::raw("'' as InstrumentNo"),
                DB::raw("'' as ClientIPAddress"),
                'journals.narration as Narration',
                'journals.posted_by_name as ApprovingUser',
            ]);

        if (!$isManager && $user) {
            $query->where('journals.posted_by_user_id', $user->id);
        }

        return DataTables::of($query)->make(true);
    }


    public function icad()
    {
        return view('reports.icad_report');
    }

    public function endOfDayTransactions(Request $request)
    {
        $companyId = (int) auth()->user()->company_id;
        $financialDate = $request->input('financial_date');
        if (empty($financialDate)) {
            $financialDate = business_date($companyId) ?? now()->toDateString();
        }

        return view('reports.end_of_day_transactions', [
            'financialDate' => EodBatchRef::normalizeDate($financialDate),
        ]);
    }

    public function getEndOfDayTransactionsData(Request $request)
    {
        $query = $this->eodTransactionsQuery($request);
        return DataTables::of($query)->make(true);
    }

    public function exportEndOfDayTransactionsCsv(Request $request): StreamedResponse
    {
        $rows = $this->eodTransactionsQuery($request)->get();
        $financialDate = $request->input('financial_date');
        if (empty($financialDate)) {
            $financialDate = business_date((int) auth()->user()->company_id) ?? now()->toDateString();
        }
        $financialDate = EodBatchRef::normalizeDate($financialDate);

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="end_of_day_transactions_' . $financialDate . '.csv"',
        ];

        return response()->stream(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Financial Date',
                'Transaction Date',
                'Account No.',
                'Branch',
                'Transaction Reference',
                'Debit',
                'Credit',
                'Narration',
                'Entry Code',
            ]);

            foreach ($rows as $row) {
                fputcsv($out, [
                    $row->FinancialDate,
                    $row->TransactionDate,
                    $row->AccountNo,
                    $row->Branch,
                    $row->TransactionReference,
                    $row->Debit,
                    $row->Credit,
                    $row->Narration,
                    $row->EntryCode,
                ]);
            }

            fclose($out);
        }, 200, $headers);
    }

    private function eodTransactionsQuery(Request $request)
    {
        $companyId = (int) auth()->user()->company_id;
        $financialDate = $request->input('financial_date');
        if (empty($financialDate)) {
            $financialDate = business_date($companyId) ?? now()->toDateString();
        }
        $financialDate = EodBatchRef::normalizeDate($financialDate);

        return DB::table('journals')
            ->leftJoin('chart_of_accounts', 'journals.coa_id', '=', 'chart_of_accounts.id')
            ->leftJoin('savings', 'journals.link_id', '=', 'savings.id')
            ->leftJoin('branches', 'journals.branch_id', '=', 'branches.id')
            ->select([
                'journals.journal_date as FinancialDate',
                'journals.created_at as TransactionDate',
                DB::raw("
                    CASE
                        WHEN journals.link_type = 'savings' AND savings.account_number IS NOT NULL AND savings.account_number <> ''
                        THEN savings.account_number
                        ELSE chart_of_accounts.code
                    END as AccountNo
                "),
                'branches.branch_name as Branch',
                'journals.batch_ref as TransactionReference',
                'journals.debit_amount as Debit',
                'journals.credit_amount as Credit',
                'journals.narration as Narration',
                DB::raw("UPPER(IFNULL(journals.type, '')) as EntryCode"),
            ])
            ->where('journals.company_id', $companyId)
            ->where('journals.batch_ref', 'like', 'EOD-%')
            ->whereDate('journals.journal_date', $financialDate)
            ->orderBy('journals.created_at', 'asc')
            ->orderBy('journals.id', 'asc');
    }

    public function getIcadData(Request $request)
    {
        $query = DB::table('savings')
            ->leftJoin('borrowers', 'savings.borrower_id', '=', 'borrowers.id')
            ->select([
                DB::raw('ROW_NUMBER() OVER (ORDER BY savings.id) as SN'),
                'borrowers.first_name as FirstName',
                'borrowers.middle_name as MiddleName',
                'borrowers.last_name as LastName',
                DB::raw("IFNULL(savings.account_name, CONCAT(borrowers.first_name, ' ', borrowers.last_name)) as AccountName"),
                'savings.account_number as AccountNumber',
                'borrowers.dob as DateOfBirth',
                'borrowers.email as Email',
                'borrowers.phone as PhoneNumber',
                DB::raw("'' as OldAccountNumber"), // placeholder if needed
                DB::raw("IFNULL(borrowers.customer_type, 'Individual') as AccountDesignation"),
                'savings.status as AccountStatus',
                DB::raw("'Savings' as AccountType"), // you can join product type if needed
                'borrowers.bvn as BVN',
                DB::raw("'' as PEP"),
                DB::raw("'' as SectorType"),
                'borrowers.nin as NIN',
                'savings.created_at as DateOpened',
                'borrowers.id as UserID',
                'borrowers.kyc_tier as AccountTier',
                'borrowers.address as Address'
            ]);

        return DataTables::of($query)->make(true);
    }


    public function disbursedLoans()
    {
        return view('reports.disbursed_loans_report');
    }

    public function disbursedLoansData(Request $request)
    {
        $query = DB::table('loans')
            ->join('borrowers', 'loans.borrower_id', '=', 'borrowers.id')
            ->leftJoin('branches', 'loans.branch_id', '=', 'branches.id')
            ->leftJoin('loan_products', 'loans.loan_product_id', '=', 'loan_products.id')
            ->leftJoin('savings', 'savings.borrower_id', '=', 'borrowers.id')
            ->leftJoin('loan_applications', 'loan_applications.borrower_id', '=', 'borrowers.id')
            ->select([
                'borrowers.unique_number as CustomerID',
                DB::raw("CONCAT(borrowers.first_name, ' ', IFNULL(borrowers.middle_name,''), ' ', borrowers.last_name) as CustomerName"),
                DB::raw("'' as GroupName"),
                'loans.loan_account_number as AccountNo',
                'borrowers.address as Address',
                'branches.branch_name as Branch',
                'borrowers.gender as Gender',
                'borrowers.phone as PhoneNo',
                DB::raw("IFNULL(loan_applications.employer, '') as MinistriesDepartmentsAgencies"),
                'loans.loan_amount as LoanAmount',
                'loans.principal_balance as PrincipalBal',
                'loans.loan_release_date as DisbursementDate',
                'loans.maturity_date as MaturationDate',
                'loans.interest_start_date as EffectiveDate',
                'loans.loan_duration as Moratarium',
                DB::raw("'' as RestructuredDisbursementDate"),
                DB::raw("''  as RestructuredMaturationDate"),
                'loan_products.loan_product_name as Product',
                'savings.account_number as LinkedAccountNumber',
                DB::raw("IFNULL(savings.account_name, CONCAT(borrowers.first_name,' ',borrowers.last_name)) as LinkedAccountName"),
                'borrowers.bvn as BVN',
                'loans.loan_interest_rate as InterestRate',
                'loans.loan_amount as PrinRepay',
                'loans.interest_amount as IntRepay',
                'loans.loan_officer_id as AccountOfficer',
                DB::raw("'' as Guarantor1"),
                DB::raw("'' as Guarantor2"),
                'loan_applications.customer_status as HasPreviouslyTakenLoan',
                DB::raw("'' as SecurityDeposit"),
                DB::raw("IFNULL(loan_applications.ippis, '') as IPPIS"),
            ])
            ->where('loans.loan_status_name', 'Open'); // filter only disbursed loans

        return DataTables::of($query)->make(true);
    }


    public function parReport()
    {
        return view('reports.par_report');
    }

    public function getParReportData(Request $request)
    {
        $company = authCompany();
        $query = DB::table('loans')
            ->join('borrowers', 'loans.borrower_id', '=', 'borrowers.id')
            ->leftJoin('branches', 'loans.branch_id', '=', 'branches.id')
            ->leftJoin('savings', 'loans.borrower_id', '=', 'savings.borrower_id')
            ->leftJoin('staffs', 'loans.loan_officer_id', '=', 'staffs.id')
            ->leftJoin('loan_products', 'loans.loan_product_id', '=', 'loan_products.id')
            ->leftJoin('loan_applications', 'loan_applications.borrower_id', '=', 'borrowers.id')
            ->select([
                'loans.id as SN',
                'savings.account_number as AccountNo',
                DB::raw("CONCAT(staffs.first_name,' ',staffs.last_name) as AccountOfficer"),
                DB::raw("CONCAT(borrowers.first_name,' ',borrowers.last_name) as CustomerName"),
                'borrowers.gender',
                'branches.branch_name as Branch',
                'loans.loan_release_date as DisbursementDate',
                'loans.maturity_date as MaturationDate',
                DB::raw("'' as EconomicSector"),
                'loan_products.loan_product_name as Product',
                'savings.account_number as LinkedAccountNo',
                'savings.available_balance as CustomerAccountBal',
                'loans.loan_amount as LoanAmount',
                'loans.principal_balance as PrincipalBal',
                'loans.total_outstanding_principal as TotalOutstandingPrincipal',
                'loans.past_due_principal',
                'loans.past_due_interest',
                'loans.fees_amount',
                'loans.total_outstanding_amount as TotalOutstandingAmount',
                'loans.loan_arrears as LoanArrears',
                'loans.paid_principal as PaidPrincipal',
                'loans.due_interest as DueInterest',
                'loans.due_principal as DuePrincipal',
                'loans.accrued_interest as InterestReceivable',
                'loans.paid_interest as PaidInterest',
                'loans.days_past_due as DaysOverDue',
                'loans.past_due_date as PastDueDate',
                'loans.provision_status as ProvisionStatus',
                'loans.loan_status_name as Status',
                'loans.loan_status',
                DB::raw("'' as LendingModel"),
                'loans.last_repayment as LastRepaymentDate',
                'loans.updated_at as LastPaymentDate',
                DB::raw("'' as LastPaymentAmount"),
                'loans.repayment_cycle as RepaymentMode',
                DB::raw("'' as NextRepaymentDate"),
                'savings.nuban',
                'borrowers.bvn',
                'branches.id as BranchCode',
                'branches.state as Region',
                'loan_applications.employer',
                DB::raw("'' as Collateral"),
                DB::raw("0 as CollateralValue"),
                DB::raw("'' as Guarantor1"),
                DB::raw("'' as Guarantor2"),
                DB::raw("'' as Guarantor1Name"),
                DB::raw("'' as Guarantor2Name"),
                DB::raw("'' as Guarantor1Phone"),
                DB::raw("'' as Guarantor2Phone"),
                DB::raw("'' as Guarantor1Address"),
                DB::raw("'' as Guarantor2Address"),
                DB::raw("0 as Guarantor1ExposurePct"),
                DB::raw("0 as Guarantor2ExposurePct"),
                DB::raw("0 as Guarantor1ExposureValue"),
                DB::raw("0 as Guarantor2ExposureValue"),
                'borrowers.nin',
                DB::raw("'' as RestructuredLoanMaturityDate"),
                DB::raw("'' as RefinancedLoanMaturityDate"),
                'loan_applications.ippis',
                DB::raw("'' as Restructured"),
                DB::raw("'' as Refinanced"),
                'borrowers.phone',
                'borrowers.address',
                DB::raw("'' as GroupName"),
                DB::raw("'' as AssociationID"),
                DB::raw("'' as AssociationName"),
                'loans.loan_duration as Tenure',
                DB::raw("'' as RefinancedTenure"),
                DB::raw("'' as RestructuredTenure"),
                'loans.loan_interest_rate as InterestRate',
            ])->where('borrowers.company_id', '=', $company->id)->where(function ($q) {
                $q->where('loans.principal_balance', '>', 0)
                    ->orWhere('loans.loan_arrears', '>', 0);
            });

        //  Apply date filter if provided
        if ($request->filled('start_date')) {
            $query->whereDate('loans.created_at', '>=', $request->start_date); //change this to disbursement date
        }
        if ($request->filled('end_date')) {
            $query->whereDate('loans.created_at', '<=', $request->end_date);
        }

        return DataTables::of($query)->make(true);
    }

    // -------------------------------------------------------------------------
    // Loan Provisioning Report
    // -------------------------------------------------------------------------

    public function loanProvisioningReport()
    {
        return view('reports.loan_provisioning_report');
    }

    public function getLoanProvisioningData(Request $request)
    {
        $company = authCompany();
        $service = app(LoanProvisioningReportService::class);

        $computedMap = $service->getComputedMap($company->id);
        $cachedAt    = $service->getCachedAt($company->id);

        // Columns orderable via SQL (index matches DataTables columns array in the view)
        $orderableColumns = [
            1  => 'loans.loan_account_number',
            2  => 'staffs.first_name',
            3  => 'borrowers.first_name',
            4  => 'borrowers.gender',
            5  => 'branches.branch_name',
            6  => 'loans.loan_release_date',
            7  => 'loans.maturity_date',
            8  => 'loan_products.loan_product_name',
            10 => 'savings.available_balance',
            11 => 'loans.loan_amount',
            12 => 'loans.principal_balance',
            13 => 'loans.total_outstanding_principal',
            14 => 'loans.past_due_principal',
            15 => 'loans.past_due_interest',
            16 => 'loans.total_outstanding_amount',
            23 => 'loans.loan_status_name',
            24 => 'loans.repayment_cycle',
            25 => 'savings.nuban',
            26 => 'borrowers.bvn',
            27 => 'branches.id',
            28 => 'branches.state',
        ];

        $draw        = (int) $request->input('draw', 1);
        $start       = (int) $request->input('start', 0);
        $length      = (int) $request->input('length', 20);
        $search      = trim((string) $request->input('search.value', ''));
        $orderColIdx = (int) $request->input('order.0.column', 1);
        $orderDir    = $request->input('order.0.dir', 'asc') === 'desc' ? 'desc' : 'asc';
        $orderCol    = $orderableColumns[$orderColIdx] ?? 'loans.id';

        $baseQuery = $service->baseQuery($company->id);

        if ($request->filled('start_date')) {
            $baseQuery->whereDate('loans.loan_release_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $baseQuery->whereDate('loans.loan_release_date', '<=', $request->end_date);
        }

        $recordsTotal = (clone $baseQuery)->count();

        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('borrowers.first_name', 'like', "%{$search}%")
                    ->orWhere('borrowers.last_name', 'like', "%{$search}%")
                    ->orWhere('loans.loan_account_number', 'like', "%{$search}%")
                    ->orWhere('savings.nuban', 'like', "%{$search}%")
                    ->orWhere('borrowers.bvn', 'like', "%{$search}%");
            });
            $recordsFiltered = (clone $baseQuery)->count();
        } else {
            $recordsFiltered = $recordsTotal;
        }

        $rows = $baseQuery->orderBy($orderCol, $orderDir)->offset($start)->limit($length)->get();

        $data = $rows->values()->map(function ($row, $idx) use ($computedMap, $service, $start) {
            $c = $computedMap[$row->id] ?? $service->emptyComputed();
            return [
                'SN'                       => $start + $idx + 1,
                'AccountNo'                => $row->AccountNo,
                'AccountOfficer'           => $row->AccountOfficer,
                'CustomerName'             => $row->CustomerName,
                'gender'                   => $row->gender,
                'Branch'                   => $row->Branch,
                'DisbursementDate'         => $row->DisbursementDate,
                'MaturationDate'           => $row->MaturationDate,
                'Product'                  => $row->Product,
                'LinkedAccountNo'          => $row->LinkedAccountNo,
                'CustomerAccountBal'       => $row->CustomerAccountBal,
                'LoanAmount'               => $row->LoanAmount,
                'PrincipalBal'             => $row->PrincipalBal,
                'TotalOutstandingPrincipal' => $row->TotalOutstandingPrincipal,
                'past_due_principal'       => $row->past_due_principal,
                'past_due_interest'        => $row->past_due_interest,
                'TotalOutstandingAmount'   => $row->TotalOutstandingAmount,
                'DaysPastDue'              => $c['days_past_due'],
                'PastDueDate'              => $c['past_due_date'],
                'ProvisionStatus'          => $c['provision_status'],
                'LastRepaymentDate'        => $c['last_repayment_date'],
                'NextRepaymentDate'        => $c['next_repayment_date'],
                'LastPaymentAmount'        => $c['last_payment_amount'],
                'Status'                   => $row->Status,
                'RepaymentMode'            => $row->RepaymentMode,
                'nuban'                    => $row->nuban,
                'bvn'                      => $row->bvn,
                'BranchCode'               => $row->BranchCode,
                'Region'                   => $row->Region,
            ];
        });

        return response()->json([
            'draw'            => $draw,
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data'            => $data,
            'cached_at'       => $cachedAt,
        ]);
    }

    public function getLoanProvisioningSummary(Request $request)
    {
        $company     = authCompany();
        $service     = app(LoanProvisioningReportService::class);
        $computedMap = $service->getComputedMap($company->id);
        
        $totals      = $service->computeProvisionTotals($computedMap, $company->id);

        $totalCount = DB::table('loans')->where('company_id', $company->id)->count();
        $totalValue = DB::table('loans')->where('company_id', $company->id)->sum('total_outstanding_principal');

        return response()->json([
            'total_count'        => $totalCount,
            'total_value'        => round((float) $totalValue, 2),
            'groups'             => $totals['groups'],
            'general_provision'  => $totals['general_provision'],
            'specific_provision' => $totals['specific_provision'],
            'cached_at'          => $service->getCachedAt($company->id),
        ]);
    }

    public function flushLoanProvisioningCache(Request $request)
    {
        $company = authCompany();
        $service = app(LoanProvisioningReportService::class);

        // Clear cache immediately so the next data request gets fresh data
        // regardless of whether the queue worker is running.
        Cache::forget($service->getCacheKey($company->id));
        Cache::forget("prov_report_cached_at_{$company->id}");

        // Dispatch job to rebuild + persist schedule/loan fields to DB.
        Cache::put("prov_report_rebuilding_{$company->id}", true, 3600);
        \App\Jobs\RefreshLoanProvisioningJob::dispatch($company->id);

        return response()->json(['status' => 'rebuilding'], 202);
    }

    public function getLoanProvisioningRebuildStatus(Request $request)
    {
        $company = authCompany();
        $service = app(LoanProvisioningReportService::class);

        return response()->json([
            'rebuilding' => (bool) Cache::get("prov_report_rebuilding_{$company->id}", false),
            'cached_at'  => $service->getCachedAt($company->id),
        ]);
    }
}
