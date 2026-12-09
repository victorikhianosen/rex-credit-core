<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessBulkBorrower;
use App\Jobs\ProcessBulkFixedDepositJob;
use App\Jobs\ProcessBulkLoanScheduleJob;
use App\Jobs\ProcessBulkLoansJob;
use App\Jobs\ProcessFixedDepositMigrate;
use App\Jobs\ProcessMarkRepaymentLoansJob;
use App\Jobs\ProcessMifosMigrationJob;
use App\Jobs\ProcessMifosDocumentMigrationJob;
use App\Jobs\ProcessMifosKycBackfillJob;
use App\Jobs\ProcessBusinessApplicationMigrationJob;
use App\Jobs\ProcessTerminalSubAccountMigrationJob;
use App\Jobs\ProcessBusinessDirectorsMigrationJob;
use App\Jobs\ProcessTargetSavingsMigrationJob;
use App\Jobs\ProcessMifosTransactionMigrationJob;
use App\Jobs\ProcessMifosFixedDepositMigrationJob;
use App\Models\Branch;
use App\Models\Company;
use App\Models\User;
use App\Models\Borrower;
use App\Models\Staff;
use App\Models\CustomField;
use App\Models\CustomFieldValue;
use App\Models\Loan;
use App\Models\LoanProduct;
use App\Models\LoanStatus;
use App\Models\LoanStatusHistory;
use App\Models\Repayment;
use App\Models\Schedule;
use App\Models\LoanApplication;
use App\Models\Role;
use App\Models\Savings;
use App\Jobs\RecomputeSavingsBalancesJob;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Services\FileUploadService;
use App\Services\Migration\MifosMigrationPlanner;

class HomeController extends Controller
{


    protected $company;
    protected $branches;

    public function __construct()
    {
        // Get the authenticated user

        $user = Auth::user();
        if ($user) {
            // Determine if the user is a staff or company owner to get the correct company ID
            if ($user && $user->user_id != 0) {
                // Staff member, get company by the owner's user_id
                $this->company = Company::where("user_id", $user->user_id)->first();
            } else {
                // Company owner, get company by user's own ID
                $this->company = Company::where("user_id", $user->id)->first();
            }

            // Retrieve branches associated with the company
            $this->branches = $this->company ? Branch::where("home_branch_id", $this->company->id)->get() : collect();

            // Share company and branches globally with views if needed
            view()->share('company', $this->company);
            view()->share('branches', $this->branches);
        }
    }

    public function home_branch()
    {
        $company_id = auth()->user()->company_id;
        $cacheKey = "dashboard_home_branch_metrics_company_{$company_id}";

        // Cache for 10 minutes (600 seconds)
        $metrics = Cache::remember($cacheKey, 600, function () use ($company_id) {
            $loanApps = LoanApplication::selectRaw("
                COUNT(*) as totalApps,
                SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approvedApps,
                SUM(CASE WHEN status IN ('in_progress','pending','update_required','progress') THEN 1 ELSE 0 END) as progressApps
            ")
                ->where('company_id', $company_id)
                ->first();

            $loans = DB::table('loans')
                ->where('company_id', $company_id)
                ->selectRaw("
                    COUNT(*) as totalLoans,
                    SUM(loan_amount) as totalLoanAmount
                ")
                ->first();

            return [
                'loanApps' => $loanApps,
                'loans' => $loans,
            ];
        });

        return view('home.home_branch', [
            'LoanApplications' => $metrics['loanApps']->totalApps ?? 0,
            'LoanDisbursed' => $metrics['loans']->totalLoans ?? 0,
            'TotalDisbursed' => $metrics['loans']->totalLoanAmount ?? 0,
            'ProgresApplication' => $metrics['loanApps']->progressApps ?? 0,
            'ApprovedApplication' => $metrics['loanApps']->approvedApps ?? 0,
        ]);
    }


    protected function calculateDueAmount($period, $company_id)
    {
        switch ($period) {
            case 'weekly':
                return Loan::where('company_id', $company_id)
                    ->whereBetween('maturity_date', [now()->startOfWeek(), now()->endOfWeek()])
                    ->sum('total_outstanding_amount'); // assuming you have a 'due_amount' field
            case 'monthly':
                return Loan::where('company_id', $company_id)
                    ->whereMonth('maturity_date', now()->month)
                    ->whereYear('maturity_date', now()->year)
                    ->sum('total_outstanding_amount');
            case 'yearly':
                return Loan::where('company_id', $company_id)
                    ->whereYear('maturity_date', now()->year)
                    ->sum('total_outstanding_amount');
            default:
                return 0;
        }
    }

    public function getLoanReleasedData()
    {
        $companyId = auth()->user()->company_id ?? null;
        if (!$companyId) {
            return response()->json([
                'labels' => [],
                'loanCollected' => [],
                'loanDue' => [],
                'loanReleased' => [],
                'loanReleasedCount' => [],
                'loanCollections' => [],
                'loanPrincipalOutstanding' => [],
                'loanInterestOutstanding' => [],
                'loanFeesOutstanding' => [],
                'loanPenaltyOutstanding' => [],
                'loanTotalOutstanding' => [],
            ]);
        }

        $now = now()->startOfMonth();
        $months = [];
        for ($i = 11; $i >= 0; $i--) {
            $month = $now->copy()->subMonths($i);
            $months[] = [
                'label' => $month->format('M Y'),
                'start' => $month->copy()->startOfMonth()->toDateString(),
                'end' => $month->copy()->endOfMonth()->toDateString(),
                'key' => $month->format('Y-m'),
            ];
        }

        $labels = array_column($months, 'label');

        $loanCollectedData = array_fill(0, count($months), 0);
        $loanDueData = array_fill(0, count($months), 0);
        $loanReleasedData = array_fill(0, count($months), 0);
        $loanReleasedCountData = array_fill(0, count($months), 0);
        $loanCollectionsData = array_fill(0, count($months), 0);
        $loanPrincipalOutstandingData = array_fill(0, count($months), 0);
        $loanInterestOutstandingData = array_fill(0, count($months), 0);
        $loanFeesOutstandingData = array_fill(0, count($months), 0);
        $loanPenaltyOutstandingData = array_fill(0, count($months), 0);
        $loanTotalOutstandingData = array_fill(0, count($months), 0);

        $dateStart = $months[0]['start'];
        $dateEnd = $months[count($months) - 1]['end'];

        $openStatusId = LoanStatus::where('name', 'Open')->value('id');
        $loanDateExpr = "COALESCE(disbursement_date, loan_release_date)";

        $loanReleaseAgg = DB::table('loans')
            ->where('company_id', $companyId)
            ->whereRaw("{$loanDateExpr} is not null")
            ->whereRaw("{$loanDateExpr} between ? and ?", [$dateStart, $dateEnd])
            ->selectRaw("DATE_FORMAT({$loanDateExpr}, '%Y-%m') as ym, SUM(loan_amount) as amount, COUNT(*) as count")
            ->groupBy('ym')
            ->get()
            ->keyBy('ym');

        $collectionsAgg = DB::table('repayments')
            ->where('company_id', $companyId)
            ->whereBetween('collection_date', [$dateStart, $dateEnd])
            ->selectRaw("DATE_FORMAT(collection_date, '%Y-%m') as ym, SUM(total_amount_paid) as amount")
            ->groupBy('ym')
            ->get()
            ->keyBy('ym');

        $dueAgg = DB::table('loans')
            ->where('company_id', $companyId)
            ->whereBetween('maturity_date', [$dateStart, $dateEnd])
            ->selectRaw("DATE_FORMAT(maturity_date, '%Y-%m') as ym, SUM(loan_amount) as amount")
            ->groupBy('ym')
            ->get()
            ->keyBy('ym');

        foreach ($months as $index => $month) {
            $key = $month['key'];
            $releaseRow = $loanReleaseAgg->get($key);
            $loanReleasedData[$index] = $releaseRow->amount ?? 0;
            $loanReleasedCountData[$index] = $releaseRow->count ?? 0;

            $collectionsRow = $collectionsAgg->get($key);
            $loanCollectedData[$index] = $collectionsRow->amount ?? 0;
            $loanCollectionsData[$index] = $collectionsRow->amount ?? 0;

            $dueRow = $dueAgg->get($key);
            $loanDueData[$index] = $dueRow->amount ?? 0;

            $monthEnd = $month['end'];
            $outstandingRow = DB::table('loans')
                ->where('company_id', $companyId)
                ->where('loan_status', $openStatusId)
                ->whereRaw("{$loanDateExpr} is null or {$loanDateExpr} <= ?", [$monthEnd])
                ->selectRaw("
                    SUM(total_outstanding_amount) as total_outstanding,
                    SUM(loan_amount) as principal,
                    SUM(interest_amount) as interest,
                    SUM(fees_amount) as fees,
                    SUM(penalty_amount) as penalty
                ")
                ->first();

            $loanTotalOutstandingData[$index] = $outstandingRow->total_outstanding ?? 0;
            $loanPrincipalOutstandingData[$index] = $outstandingRow->principal ?? 0;
            $loanInterestOutstandingData[$index] = $outstandingRow->interest ?? 0;
            $loanFeesOutstandingData[$index] = $outstandingRow->fees ?? 0;
            $loanPenaltyOutstandingData[$index] = $outstandingRow->penalty ?? 0;
        }

        return response()->json([
            'labels' => $labels,
            'loanCollected' => $loanCollectedData,
            'loanDue' => $loanDueData,
            'loanReleased' => $loanReleasedData,
            'loanReleasedCount' => $loanReleasedCountData,
            'loanCollections' => $loanCollectionsData,
            'loanPrincipalOutstanding' => $loanPrincipalOutstandingData,
            'loanInterestOutstanding' => $loanInterestOutstandingData,
            'loanFeesOutstanding' => $loanFeesOutstandingData,
            'loanPenaltyOutstanding' => $loanPenaltyOutstandingData,
            'loanTotalOutstanding' => $loanTotalOutstandingData,
        ]);
    }

    function change_password()
    {

        return view('home.change_password', [
            'company' => $this->company,
            'branches' => $this->branches,
        ]);
    }
    function change_password_post(Request $request)
    {

        $this->validate($request, [
            'current_password' => "required",
            'password' => [
                'required',
                'string',
                'min:8', // Minimum length
                'max:64', // Optional: maximum length
                'confirmed', // Confirm password
                'regex:/[a-z]/', // At least one lowercase letter
                'regex:/[A-Z]/', // At least one uppercase letter
                'regex:/[0-9]/', // At least one digit
                'regex:/[@$!%*?&]/', // At least one special character
            ],
        ]);

        $user = User::where('email', auth()->user()->email)->first();

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->with("error", "Your current password is not valid!");
        }
        User::where('email', auth()->user()->email)
            ->update(['password' => bcrypt($request->password)]);

        return back()->with("success", "Password updated successfully");
    }


    function collateral_register()
    {

        return view('home.collateral_register');
    }


    function manage_daily_collection_sheet()
    {

        return view('home.manage_daily_collection_sheet');
    }

    public function getAvailableColumns(Request $request)
    {
        $reportType = $request->query('report_type');

        $config = config("report_columns.{$reportType}", [
            'available_columns' => [],
            'default_columns'   => [],
        ]);

        //if columns not avialable
        if (!is_array($config) || !isset($config['available_columns'])) {
            $config = [
                'available_columns' => is_array($config) ? $config : [],
                'default_columns'   => [],
            ];
        }

        $availableColumns = $config['available_columns'];
        $defaultColumns   = $config['default_columns'];

        if ($reportType === 'individual_customers') {
            $customFields = DB::table('custom_fields')
                ->where('table_name', 'borrowers')
                ->orderBy('ordering')
                ->get();

            foreach ($customFields as $field) {
                $availableColumns['custom_' . $field->id] = ucfirst(str_replace('_', ' ', $field->field_name));
            }
        }

        return response()->json([
            'available_columns' => $availableColumns,
            'default_columns'   => $defaultColumns,
        ]);
    }





    function exportReport(Request $request, ReportService $reportService)
    {

        if ($request->isMethod('POST')) {
            $request->validate([
                'report_type' => 'required|string',
                'show_columns' => 'required|array',
                'submit' => 'required|string|in:preview,print,excel,csv',
            ]);

            $reportType = $request->input('report_type');
            $columns = $request->input('show_columns');
            $filters = $request->only(['from_date', 'to_date', 'loan_product_id', 'group_id']); // generic filters

            $result = $reportService->fetchReportData($reportType, $columns, $filters);

            $rows = $result['rows'];
            $columnLabels = $result['columnLabels'];

            if (count($rows) < 1) {
                return back()->withErrors(['No records found!']);
            }

            switch ($request->submit) {
                case 'preview':
                    return view("exports.preview", [
                        'rows' => $rows,
                        'columns' => $columns,
                        'columnLabels' => $columnLabels,
                        'reportType' => $reportType,
                    ]);

                case 'print':
                    $pdf = Pdf::loadView("exports.{$reportType}_pdf", [
                        'rows' => $rows,
                        'columns' => $columns,
                        'columnLabels' => $columnLabels,
                    ])->setOptions(['orientation' => 'landscape']);

                    return $pdf->stream("{$reportType}.pdf");

                case 'excel':
                    return Excel::download(
                        new \App\Exports\GenericReportExport($rows, $columns, $columnLabels),
                        "{$reportType}.xlsx"
                    );

                case 'csv':
                    return Excel::download(
                        new \App\Exports\GenericReportExport($rows, $columns, $columnLabels),
                        "{$reportType}.csv",
                        \Maatwebsite\Excel\Excel::CSV
                    );

                default:
                    return back()->withErrors(['Invalid submission option']);
            }
        }


        return view('reports.export_report');
    }


    function index()
    {

        return view('index');
    }

    public function recomputeSavingsBalances(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $fromDate = $request->query('from_date');
        if (!empty($fromDate)) {
            $fromDate = parseDate($fromDate) ?? (function ($value) {
                try {
                    return Carbon::parse($value)->toDateString();
                } catch (\Throwable $e) {
                    return null;
                }
            })($fromDate);
            if (!$fromDate) {
                return redirect('/admin/index')->with('error', 'Invalid from_date. Use YYYY-MM-DD.');
            }
        } else {
            $fromDate = null;
        }

        $count = 0;
        Savings::where('company_id', $companyId)
            ->orderBy('id')
            ->chunkById(1000, function ($rows) use (&$count, $fromDate) {
                foreach ($rows as $row) {
                    dispatch(new RecomputeSavingsBalancesJob($row->id, $fromDate));
                    $count++;
                }
            });

        $message = "Dispatched recompute for {$count} savings accounts";
        if ($fromDate) {
            $message .= " from {$fromDate}";
        }

        return redirect('/admin/index')->with('success', $message);
    }

    public function compare_posting_files(Request $request)
    {
        $data = [
            'results' => null,
            'fileErrors' => [],
            'regex' => $request->input('account_regex', ''),
        ];

        if ($request->isMethod('post')) {
            $request->validate([
                'file_a' => 'required|file|mimetypes:text/plain,text/csv,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'file_b' => 'required|file|mimetypes:text/plain,text/csv,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'account_regex' => 'nullable|string|max:200',
            ]);

            $regex = $this->normalizeAccountRegex($request->input('account_regex'));

            $parsedA = $this->parsePostingFile($request->file('file_a'), $regex);
            $parsedB = $this->parsePostingFile($request->file('file_b'), $regex);

            $data['fileErrors'] = array_merge($parsedA['errors'], $parsedB['errors']);

            $data['results'] = $this->comparePostingMaps($parsedA, $parsedB);
            $data['results']['file_a_label'] = $request->file('file_a')->getClientOriginalName();
            $data['results']['file_b_label'] = $request->file('file_b')->getClientOriginalName();
            $data['regex'] = $regex;

            session([
                'compare_posting_last' => [
                    'results' => $data['results'],
                    'regex' => $regex,
                ],
            ]);
        }

        return view('tools.compare_posting', $data);
    }

    public function save_posting_comparison(Request $request)
    {
        $request->validate([
            'tag' => 'required|string|max:120',
        ]);

        $payload = session('compare_posting_last');
        if (empty($payload) || empty($payload['results'])) {
            return redirect()->back()->withErrors(['No comparison data to save. Run a comparison first.']);
        }

        $tag = trim($request->input('tag'));
        $timestamp = now();
        $slug = Str::slug($tag);
        $filename = $timestamp->format('Ymd_His') . ($slug !== '' ? "_{$slug}" : '') . '.json';

        $data = [
            'tag' => $tag,
            'created_at' => $timestamp->toDateTimeString(),
            'comparison' => $payload,
        ];

        Storage::disk('local')->put('compare_postings/' . $filename, json_encode($data, JSON_PRETTY_PRINT));

        return redirect()->route('admin.compare-posting.list')->with('success', 'Comparison saved.');
    }

    public function list_posting_comparisons()
    {
        $files = Storage::disk('local')->files('compare_postings');
        $comparisons = [];

        foreach ($files as $path) {
            if (!Str::endsWith($path, '.json')) {
                continue;
            }

            $raw = Storage::disk('local')->get($path);
            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) {
                continue;
            }

            $createdAt = $decoded['created_at'] ?? null;
            if (!$createdAt) {
                $createdAt = Carbon::createFromTimestamp(
                    Storage::disk('local')->lastModified($path),
                    config('app.timezone')
                )->toDateTimeString();
            }

            $comparisons[] = [
                'filename' => basename($path),
                'tag' => $decoded['tag'] ?? basename($path),
                'created_at' => $createdAt,
            ];
        }

        usort($comparisons, function ($a, $b) {
            return strcmp($b['created_at'], $a['created_at']);
        });

        return view('tools.compare_posting_list', [
            'comparisons' => $comparisons,
        ]);
    }

    public function delete_posting_comparison(string $filename)
    {
        if (str_contains($filename, '/') || str_contains($filename, '\\') || !Str::endsWith($filename, '.json')) {
            return redirect()->back()->withErrors(['Invalid comparison file.']);
        }

        $path = 'compare_postings/' . $filename;
        if (Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }

        return redirect()->back()->with('success', 'Comparison deleted.');
    }

    public function show_posting_comparison(string $filename)
    {
        if (str_contains($filename, '/') || str_contains($filename, '\\') || !Str::endsWith($filename, '.json')) {
            return redirect()->route('admin.compare-posting.list')->withErrors(['Invalid comparison file.']);
        }

        $path = 'compare_postings/' . $filename;
        if (!Storage::disk('local')->exists($path)) {
            return redirect()->route('admin.compare-posting.list')->withErrors(['Comparison file not found.']);
        }

        $raw = Storage::disk('local')->get($path);
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return redirect()->route('admin.compare-posting.list')->withErrors(['Invalid comparison data.']);
        }

        $payload = $decoded['comparison'] ?? null;
        $results = is_array($payload) ? ($payload['results'] ?? null) : null;
        $regex = is_array($payload) ? ($payload['regex'] ?? '') : '';

        if (empty($results)) {
            return redirect()->route('admin.compare-posting.list')->withErrors(['Comparison data missing.']);
        }

        return view('tools.compare_posting', [
            'results' => $results,
            'fileErrors' => [],
            'regex' => $regex,
        ]);
    }

    protected function normalizeAccountRegex(?string $raw): string
    {
        $raw = trim((string)$raw);
        if ($raw === '') {
            // Match 10-20 digit loan account numbers with optional punctuation around them.
            return '/(?:^|[^0-9])([0-9]{10,20})(?![0-9])/';
        }

        if ($raw[0] === '/' && strrpos($raw, '/') !== 0) {
            return $raw;
        }

        return '/' . $raw . '/';
    }

    protected function parsePostingFile($file, string $regex): array
    {
        $errors = [];
        $map = [];
        $unmatched = [];
        $totals = [
            'rows' => 0,
            'debit' => 0.0,
            'credit' => 0.0,
        ];

        try {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file->getPathname());
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, true);
        } catch (\Throwable $e) {
            return [
                'errors' => ['Failed to read file: ' . $e->getMessage()],
                'map' => [],
                'unmatched' => [],
                'totals' => $totals,
            ];
        }

        if (empty($rows[1])) {
            return [
                'errors' => ['Missing header row in file.'],
                'map' => [],
                'unmatched' => [],
                'totals' => $totals,
            ];
        }

        $headers = array_map(function ($value) {
            return strtoupper(trim((string)$value));
        }, $rows[1]);

        $colCode = $this->findHeaderColumn($headers, ['CODE', 'LOAN CODE', 'LOAN NUMBER', 'LOAN NO', 'ACCOUNT NO', 'ACCOUNT NUMBER', 'LOAN ACCOUNT', 'LOAN ACCOUNT NUMBER']);
        $colName = $this->findHeaderColumn($headers, ['ACCOUNT', 'ACCOUNT NAME', 'A/C NAME', 'GL NAME', 'GL ACCOUNT', 'GL ACCOUNT NAME', 'LEDGER', 'LEDGER NAME', 'NAME']);
        $colCustomer = $this->findHeaderColumn($headers, ['CUSTOMER NAME', 'CUSTOMER', 'BORROWER', 'BORROWER NAME', 'CLIENT', 'CLIENT NAME', 'MEMBER NAME']);
        $colNarration = $this->findHeaderColumn($headers, ['NARRATION', 'DESCRIPTION', 'DETAILS', 'TRANSACTION DETAILS']);
        $colDebit = $this->findHeaderColumn($headers, ['DEBIT', 'DR', 'DEBIT AMOUNT', 'AMOUNT DR']);
        $colCredit = $this->findHeaderColumn($headers, ['CREDIT', 'CR', 'CREDIT AMOUNT', 'AMOUNT CR']);

        if (!$colNarration && !$colCode) {
            $errors[] = 'Missing narration or code column.';
        }
        if (!$colDebit) {
            $errors[] = 'Missing debit column.';
        }
        if (!$colCredit) {
            $errors[] = 'Missing credit column.';
        }

        if (!empty($errors)) {
            return [
                'errors' => $errors,
                'map' => [],
                'unmatched' => [],
                'totals' => $totals,
            ];
        }

        unset($rows[1]);

        foreach ($rows as $row) {
            $totals['rows']++;
            $codeValue = $colCode ? trim((string)($row[$colCode] ?? '')) : '';
            $nameValue = $colName ? trim((string)($row[$colName] ?? '')) : '';
            $customerValue = $colCustomer ? trim((string)($row[$colCustomer] ?? '')) : '';
            $narration = $colNarration ? trim((string)($row[$colNarration] ?? '')) : '';

            $account = null;
            $source = null;
            if ($codeValue !== '') {
                $account = $this->extractAccountFromCode($codeValue, $regex);
                if ($account) {
                    $source = 'code';
                }
            }
            if (!$account) {
                $account = $this->extractAccountFromNarration($narration, $regex);
                if ($account) {
                    $source = 'narration';
                }
            }
            if (!$account) {
                if ($codeValue !== '' || $narration !== '') {
                    $unmatched[] = $codeValue !== '' ? $codeValue : $narration;
                }
                continue;
            }

            $label = $account;
            if ($source === 'code') {
                $glName = $this->cleanAccountLabel($nameValue);
                if ($glName !== '') {
                    $label = $glName . ' - ' . $account;
                }
            } elseif ($source === 'narration') {
                $customerName = $this->cleanAccountLabel($customerValue);
                if ($customerName !== '') {
                    $label = $customerName . ' - ' . $account;
                }
            }

            $debit = $this->parseAmount($row[$colDebit] ?? 0);
            $credit = $this->parseAmount($row[$colCredit] ?? 0);

            if (!isset($map[$account])) {
                $map[$account] = [
                    'debit' => 0.0,
                    'credit' => 0.0,
                    'rows' => 0,
                    'label' => $label,
                ];
            } elseif (!empty($label) && empty($map[$account]['label'])) {
                $map[$account]['label'] = $label;
            }

            $map[$account]['debit'] += $debit;
            $map[$account]['credit'] += $credit;
            $map[$account]['rows']++;

            $totals['debit'] += $debit;
            $totals['credit'] += $credit;
        }

        return [
            'errors' => $errors,
            'map' => $map,
            'unmatched' => $unmatched,
            'totals' => $totals,
        ];
    }

    protected function findHeaderColumn(array $headers, array $candidates): ?string
    {
        foreach ($headers as $key => $value) {
            foreach ($candidates as $candidate) {
                if ($value === $candidate) {
                    return $key;
                }
            }
        }

        return null;
    }

    protected function extractAccountFromNarration(string $narration, string $regex): ?string
    {
        if ($narration === '') {
            return null;
        }

        $matched = @preg_match($regex, $narration, $matches);
        if ($matched !== 1 || empty($matches[0])) {
            return null;
        }

        // Prefer the first capturing group when provided.
        if (!empty($matches[1])) {
            return $matches[1];
        }

        return $matches[0];
    }

    protected function extractAccountFromCode(string $codeValue, string $regex): ?string
    {
        if ($codeValue === '') {
            return null;
        }

        $matched = @preg_match($regex, $codeValue, $matches);
        if ($matched === 1 && !empty($matches[0])) {
            if (!empty($matches[1])) {
                return $matches[1];
            }
            return $matches[0];
        }

        $digits = preg_replace('/[^0-9]/', '', $codeValue);
        if ($digits === '') {
            return null;
        }
        if (strlen($digits) < 3 || strlen($digits) > 20) {
            return null;
        }

        return $digits;
    }

    protected function cleanAccountLabel(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }

        $value = preg_replace('/\s+/', ' ', $value);
        return trim($value);
    }

    protected function parseAmount($value): float
    {
        if (is_numeric($value)) {
            return (float)$value;
        }

        $raw = trim((string)$value);
        if ($raw === '') {
            return 0.0;
        }

        $negative = false;
        if (str_starts_with($raw, '(') && str_ends_with($raw, ')')) {
            $negative = true;
            $raw = substr($raw, 1, -1);
        }

        $raw = str_replace([',', ' '], '', $raw);
        $raw = preg_replace('/[^0-9.\-]/', '', $raw);

        $amount = (float)$raw;
        if ($negative) {
            $amount *= -1;
        }

        return $amount;
    }

    protected function comparePostingMaps(array $fileA, array $fileB): array
    {
        $mapA = $fileA['map'];
        $mapB = $fileB['map'];

        $keys = array_unique(array_merge(array_keys($mapA), array_keys($mapB)));
        sort($keys);

        $missingInA = [];
        $missingInB = [];
        $debitDiffs = [];
        $creditDiffs = [];

        foreach ($keys as $account) {
            $inA = array_key_exists($account, $mapA);
            $inB = array_key_exists($account, $mapB);

            if (!$inA && $inB) {
                $missingInA[] = [
                    'account' => $account,
                    'label' => $mapB[$account]['label'] ?? $account,
                    'debit' => $mapB[$account]['debit'],
                    'credit' => $mapB[$account]['credit'],
                    'rows' => $mapB[$account]['rows'],
                ];
                continue;
            }

            if ($inA && !$inB) {
                $missingInB[] = [
                    'account' => $account,
                    'label' => $mapA[$account]['label'] ?? $account,
                    'debit' => $mapA[$account]['debit'],
                    'credit' => $mapA[$account]['credit'],
                    'rows' => $mapA[$account]['rows'],
                ];
                continue;
            }

            $debitA = $mapA[$account]['debit'];
            $debitB = $mapB[$account]['debit'];
            $creditA = $mapA[$account]['credit'];
            $creditB = $mapB[$account]['credit'];

            if (abs($debitA - $debitB) > 0.01) {
                $debitDiffs[] = [
                    'account' => $account,
                    'label' => $mapA[$account]['label'] ?? ($mapB[$account]['label'] ?? $account),
                    'file_a' => $debitA,
                    'file_b' => $debitB,
                    'diff' => $debitA - $debitB,
                ];
            }

            if (abs($creditA - $creditB) > 0.01) {
                $creditDiffs[] = [
                    'account' => $account,
                    'label' => $mapA[$account]['label'] ?? ($mapB[$account]['label'] ?? $account),
                    'file_a' => $creditA,
                    'file_b' => $creditB,
                    'diff' => $creditA - $creditB,
                ];
            }
        }

        return [
            'missing_in_a' => $missingInA,
            'missing_in_b' => $missingInB,
            'debit_diffs' => $debitDiffs,
            'credit_diffs' => $creditDiffs,
            'file_a' => $fileA,
            'file_b' => $fileB,
        ];
    }

    //Add Bulk Borrowers CSV
    // public function bulk_upload_csv(Request $request){
    //     if ($request->isMethod('post')) {
    //         // Validate the uploaded file
    //         $request->validate([
    //             'csv_file' => 'required|file|mimes:csv,txt|max:2048',
    //         ]);

    //         // Handle the uploaded file
    //         $filePath = app(FileUploadService::class)->tempStore($request->file('csv_file'));

    //         // Define the field mapping
    //         $fieldMapping = [
    //             'First Name' => 'first_name',
    //             'Last Name' => 'last_name', // Assuming this is for last name
    //             'Business Name' => 'business_name',
    //             'Gender' => 'gender',
    //             'Title (optional)' => 'title',
    //             'Mobile' => 'phone',
    //             'Email' => 'email',
    //             'Borrower Unique Number' => 'unique_number',
    //             'Date of Birth' => 'dob',
    //             'Address' => 'address',
    //             'City' => 'city',
    //             'Province / State' => 'state',
    //             'Zipcode' => 'zipcode',
    //             'Landline Phone' => 'landline',
    //             'Credit Score' => 'credit_score',
    //             'Working Status' => 'working_status',
    //             'Description' => 'description',
    //             'Loan Officer' => 'loan_officer_id',
    //             'Country' => 'country'
    //             // Add other mappings as needed
    //         ];

    //         // Open the CSV file
    //         if (($handle = fopen(storage_path('app/' . $filePath), 'r')) !== false) {
    //             // Get the header row
    //             $headers = fgetcsv($handle, 1000, ',');

    //             // Initialize arrays to hold records
    //             $borrowers = $counter = [];
    //             $customFieldValues = [];
    //             $skipped = 0;
    //             while (($data = fgetcsv($handle, 1000, ',')) !== false) {
    //                 $record = [];
    //                 $customFieldsData = [];

    //                 foreach ($headers as $index => $header) {
    //                     // Trim whitespace from the header for matching
    //                     $header = trim($header);

    //                     // Use the mapping to get the correct field name
    //                     if (isset($fieldMapping[$header])) {
    //                         $fieldName = $fieldMapping[$header];
    //                         $record[$fieldName] = $data[$index] ?? null; // Handle missing data
    //                     } else {
    //                         // Handle custom fields
    //                         $customFieldsData[$header] = $data[$index] ?? null; // Custom field data
    //                     }
    //                 }

    //                 // Check if required fields are present before processing
    //                 if (isset($record['first_name'], $record['last_name'], $record['unique_number']) && $record['first_name']!='' && $record['last_name']!='' && $record['unique_number']!='' && $record['phone']!='') {
    //                     // Check for unique borrower_unique_number
    //                     if (Borrower::where('unique_number', $record['unique_number'])->exists()) {
    //                         return redirect()->back()->with('error', "Borrower Unique Number {$record['unique_number']} already exists.");
    //                     }

    //                     // Find the loan officer in the staffs table (assuming loan officer is stored as email)
    //                     $loanOfficer = Staff::whereHas('role', function ($query) {
    //                         $query->where('role_name', 'Loan Officer')
    //                         ->where('company_id', auth()->user()->company_id)
    //                         ->where('branch_id', auth()->user()->branch_id);
    //                     })->first();

    //                     if ($loanOfficer) {
    //                         // Map the loan officer ID to the record
    //                         $record['loan_officer_id'] = $loanOfficer->id; // Assuming you want to save the loan officer ID
    //                     } else {
    //                         $record['loan_officer_id'] = 1; // Default value if loan officer not found
    //                     }

    //                     //Skip existing ones
    //                     $exist = Borrower::withoutGlobalScopes()->where('unique_number', $record['unique_number'])->first();

    //                     if($exist){
    //                         $skipped++;
    //                         // $counter[] = $record;
    //                         continue;
    //                     }

    //                     // Add the record to the borrowers array
    //                     $borrowers[] = [
    //                         'first_name' => $record['first_name'] ?? null,
    //                         'last_name' => $record['last_name'] ?? null,
    //                         'business_name' => $record['business_name'] ?? null,
    //                         'title' => $record['title'] ?? null,
    //                         'gender' => $record['gender'] ?? null,
    //                         'country' => $record['country'] ?? null,
    //                         'phone' => $record['phone'] ?? null,
    //                         'loan_officer_id' => $record['loan_officer_id'],
    //                         'unique_number' => $record['unique_number'],
    //                         'branch_id' => auth()->user()->branch_id,
    //                         'company_id' => auth()->user()->company_id,
    //                         'email' => $record['email'] ?? null,
    //                         'dob' => $record['dob'] ?? null,
    //                         'address' => $record['address'] ?? null,
    //                         'city' => $record['city'] ?? null,
    //                         'state' => $record['state'] ?? null,
    //                         'zipcode' => $record['zipcode'] ?? null,
    //                         'landline' => $record['landline'] ?? null,
    //                         'credit_score' => $record['credit_score'] ?? null,
    //                         'working_status' => $record['working_status'] ?? null,
    //                         'description' => $record['description'] ?? null,
    //                         'customer_type'=>'individual',
    //                         'password' => Hash::make('123456'), // Default password
    //                     ];

    //                     // Save custom fields data
    //                     foreach ($customFieldsData as $field => $value) {
    //                         $customField = CustomField::where('field_name', $field)->first();

    //                         if ($customField) {
    //                             // Prepare custom field value for insertion
    //                             $customFieldValues[] = [
    //                                 'custom_fields_id' => $customField->id,
    //                                 'user_id' => auth()->id(), // Assuming the user is the current logged in user
    //                                 'value' => $value,
    //                             ];
    //                         }
    //                     }
    //                 }else{
    //                     $skipped++;
    //                     // $counter[] = $record;
    //                 }
    //             }
    //             fclose($handle);

    //             // Bulk insert the records into the borrowers table
    //             Borrower::insert($borrowers);

    //             // Bulk insert the custom field values into the custom_fields_value table
    //             if (!empty($customFieldValues)) {
    //                 CustomFieldValue::insert($customFieldValues);
    //             }


    //             //show line by line those skipped stored in counter
    //             // if($skipped > 0){
    //             //     foreach($counter as $c){
    //             //         //log to a file
    //             //         \Log::info('Skipped Record: ', $c);
    //             //     }
    //             // }

    //             $msg = $skipped > 0 ? "CSV file uploaded successfully but Skipped $skipped records": 'CSV file uploaded and records saved successfully';

    //             return redirect('/borrowers/view_borrowers_branch')->with('success', $msg);
    //         }

    //         return redirect()->back()->with('error', 'Error opening the CSV file.');
    //     }


    //     // $html = '';
    //     // $borrowerFields = Schema::getColumnListing('borrowers');
    //     // $exclude = ['id', 'created_at', 'updated_at'];
    //     // $filteredFields = array_diff($borrowerFields, $exclude);

    //     // // Retrieve custom fields for 'borrowers' table
    //     $customFields = CustomField::where('table_name', 'borrowers')->get();

    //     // $allFields = array_merge($filteredFields, $customFields);
    //     // // sort($allFields);

    //     // foreach ($allFields as $field) {
    //     //     $html .= '
    //     // <div class="row">
    //     //     <div class="col-sm-3 text-right text-bold">' . ucfirst(str_replace('_', ' ', $field)) . '</div>
    //     //     <div class="col-sm-7">Any</div>
    //     // </div>
    //     // <br>';
    //     // }

    //     return view('borrowers.bulk_upload_csv', compact('customFields'));
    // }


    public function bulk_upload_csv(Request $request)
    {

        if ($request->isMethod('post')) {
            $request->validate([
                'csv_file' => 'required|file|mimes:csv,txt|max:20480', // 20MB max
                'isMigration' => 'nullable|boolean',
            ]);

            $filePath = app(FileUploadService::class)->tempStore($request->file('csv_file'));
            $fullPath = storage_path("app/{$filePath}");

            if (!file_exists($fullPath)) {
                return back()->withErrors(['csv_file' => 'File could not be found after upload.']);
            }

            $handle = fopen($fullPath, 'r');
            if (!$handle) {
                return back()->withErrors(['csv_file' => 'Unable to open uploaded CSV file.']);
            }

            // --- Step 1: Normalize and map headers ---
            $headers = fgetcsv($handle, 0, ',');
            if (!$headers) {
                fclose($handle);
                return back()->withErrors(['csv_file' => 'Invalid or missing CSV headers.']);
            }

            // Prevent too-wide CSVs
            if (count($headers) > 60) {
                fclose($handle);
                return view('partials.validation_result', [
                    'title' => 'Bulk File Validation Result',
                    'otherIssues' => ["Too many columns. Maximum allowed is 60, found " . count($headers) . "."],
                    'missingRecords' => [],
                    'invalidProducts' => [],
                    'duplicateBVNs' => [],
                ]);
            }

            // Define required fields with alias variations
            $aliases = [
                'Account Name' => ['Account Name'],
                'Account Number' => ['Account Number'],
                'NUBAN' => ['NUBAN'],
                // 'Borrower Unique Number' => ['Borrower Unique Number'],
                // 'BVN' => ['BVN'],
                // 'NIN' => ['NIN'],
                'Savings Product' => ['Savings Product'],
            ];

            $required = array_keys($aliases);

            // Create header map (case-insensitive)
            $normalizedHeaders = [];
            foreach ($headers as $i => $header) {
                $normalizedHeaders[strtolower(trim($header))] = $i;
            }

            // Build a lookup for aliases
            $headerMap = [];
            foreach ($aliases as $field => $variations) {
                foreach ($variations as $variant) {
                    $variant = strtolower(trim($variant));
                    if (isset($normalizedHeaders[$variant])) {
                        $headerMap[$field] = $normalizedHeaders[$variant];
                        break;
                    }
                }
            }

            // --- Step 2: Preload data for validation ---
            $allProductNames = \App\Models\SavingsProduct::pluck('product_name')
                ->map(fn($p) => strtolower(trim($p)))
                ->toArray();
            $productLookup = array_flip($allProductNames);

            $existingBVNs = \App\Models\Borrower::where('company_id', auth()->user()->company_id)
                ->pluck('bvn')
                ->filter()
                ->map('strval')
                ->toArray();
            $existingBVNLookup = array_flip($existingBVNs);

            $existingUniqueNumbers = \App\Models\Borrower::where('company_id', auth()->user()->company_id)
                ->pluck('unique_number')
                ->filter()
                ->map('strval')
                ->toArray();
            $existingUniqueLookup = array_flip($existingUniqueNumbers);

            $existingNins = \App\Models\Borrower::where('company_id', auth()->user()->company_id)
                ->pluck('nin')
                ->filter()
                ->map('strval')
                ->toArray();
            $existingNinLookup = array_flip($existingNins);

            // --- Step 3: Initialize collections ---
            $missingRecords = [];
            $invalidProducts = [];
            $duplicateBVNs = [];
            $duplicateUniqueNumbers = [];
            $duplicateNins = [];
            $seenUniqueNumbers = [];
            $seenBvns = [];
            $seenNins = [];
            $rowNum = 1;
            $dataRowCount = 0;
            $isMigration = (string) $request->input('isMigration', '1') === '1';
            $maxRows = $isMigration ? 11000 : 2000;

            // --- Step 4: Efficiently read file once ---
            while (($row = fgetcsv($handle, 0, ',')) !== false) {
                $rowNum++;
                $dataRowCount++;
                if ($dataRowCount > $maxRows) {
                    fclose($handle);
                    return view('partials.validation_result', [
                        'title' => 'Bulk File Validation Result',
                        'otherIssues' => ["File has more than {$maxRows} rows for this mode. Split file or switch migration mode."],
                        'missingRecords' => [],
                        'invalidProducts' => [],
                        'duplicateBVNs' => [],
                    ]);
                }

                $missing = [];
                //  Check required fields quickly
                foreach ($required as $field) {
                    $idx = $headerMap[$field] ?? null;
                    if ($idx === null || empty(trim($row[$idx] ?? ''))) {
                        $missing[] = $field;
                    }
                }

                if ($missing) {
                    $missingRecords[] = [
                        'row' => $rowNum,
                        'missing_fields' => $missing,
                    ];
                }

                //  Validate savings product
                $productIdx = $headerMap['Savings Product'] ?? null;
                if ($productIdx !== null) {
                    $productName = strtolower(trim($row[$productIdx]));
                    if ($productName && !isset($productLookup[$productName])) {
                        $invalidProducts[] = [
                            'row' => $rowNum,
                            'product' => $productName,
                        ];
                    }
                }

                // In migration mode, duplicate BVN/NIN values are allowed. The import job
                // will protect the row from old unique indexes instead of rejecting it here.
                $bvnIdx = $headerMap['BVN'] ?? null;
                if (!$isMigration && $bvnIdx !== null) {
                    $bvn = trim($row[$bvnIdx]);
                    if ($bvn && (isset($existingBVNLookup[$bvn]) || isset($seenBvns[$bvn]))) {
                        $duplicateBVNs[] = [
                            'row' => $rowNum,
                            'bvn' => $bvn,
                        ];
                        Log::warning('Duplicate BVN in bulk upload', ['row' => $rowNum, 'bvn' => $bvn]);
                    } elseif ($bvn) {
                        $seenBvns[$bvn] = true;
                    }
                }

                // Validate duplicate unique number (Borrower Unique Number / Account Number)
                $uniqueIdx = $headerMap['Borrower Unique Number'] ?? null;
                $nubanIdx = $headerMap['NUBAN'] ?? null;
                $accountIdx = $headerMap['Account Number'] ?? null;
                $uniqueNumber = null;
                if ($uniqueIdx !== null) {
                    $uniqueNumber = trim($row[$uniqueIdx] ?? '');
                }
                if (!$uniqueNumber && $nubanIdx !== null) {
                    $uniqueNumber = trim($row[$nubanIdx] ?? '');
                }
                if (!$uniqueNumber && $accountIdx !== null) {
                    $uniqueNumber = trim($row[$accountIdx] ?? '');
                }
                if ($uniqueNumber && (isset($existingUniqueLookup[$uniqueNumber]) || isset($seenUniqueNumbers[$uniqueNumber]))) {
                    $duplicateUniqueNumbers[] = [
                        'row' => $rowNum,
                        'unique_number' => $uniqueNumber,
                    ];
                    Log::warning('Duplicate unique_number in bulk upload', ['row' => $rowNum, 'unique_number' => $uniqueNumber]);
                } elseif ($uniqueNumber) {
                    $seenUniqueNumbers[$uniqueNumber] = true;
                }

                // Validate duplicate NIN (log only)
                $ninIdx = $headerMap['NIN'] ?? null;
                if (!$isMigration && $ninIdx !== null) {
                    $nin = trim($row[$ninIdx] ?? '');
                    if ($nin && (isset($existingNinLookup[$nin]) || isset($seenNins[$nin]))) {
                        $duplicateNins[] = [
                            'row' => $rowNum,
                            'nin' => $nin,
                        ];
                        Log::warning('Duplicate NIN in bulk upload', ['row' => $rowNum, 'nin' => $nin]);
                    } elseif ($nin) {
                        $seenNins[$nin] = true;
                    }
                }
            }
            fclose($handle);

            // --- Step 5: Return validation result if issues found ---
            if ($missingRecords || $invalidProducts || $duplicateUniqueNumbers || $duplicateBVNs || $duplicateNins) {

                $otherIssues = [];
                foreach ($duplicateUniqueNumbers as $dup) {
                    $otherIssues[] = "Row {$dup['row']}: Duplicate unique_number {$dup['unique_number']}";
                }
                foreach ($duplicateBVNs as $dup) {
                    $otherIssues[] = "Row {$dup['row']}: Duplicate BVN {$dup['bvn']}";
                }
                foreach ($duplicateNins as $dup) {
                    $otherIssues[] = "Row {$dup['row']}: Duplicate NIN {$dup['nin']}";
                }

                return view('partials.validation_result', [
                    'title' => 'Bulk Borrowers File Validation Result',
                    'missingRecords' => $missingRecords,
                    'invalidProducts' => $invalidProducts,
                    'duplicateBVNs' => $duplicateBVNs,
                    'otherIssues' => $otherIssues,
                ]);
            }

            $user = auth()->user();

            if ($isMigration) {
                ProcessBulkBorrower::dispatch($filePath, $user->id, $user->company_id, $user->branch_id, null, false, true);
                return back()->with('success', 'CSV uploaded successfully. Validation passed. Processing has started in the background.');
            }

            $resultCacheKey = 'bulk_borrower_sync_result_' . auth()->id() . '_' . Str::uuid();
            ProcessBulkBorrower::dispatchSync($filePath, $user->id, $user->company_id, $user->branch_id, $resultCacheKey, true, false);
            $summary = Cache::pull($resultCacheKey, []);

            $redirect = redirect('/admin/bulk_upload_csv')->with('bulk_upload_result', $summary);
            if (!empty($summary['success'])) {
                return $redirect->with('success', $summary['message'] ?? 'Bulk borrower upload completed.');
            }
            return $redirect->withErrors(['csv_file' => $summary['message'] ?? 'Bulk borrower upload failed.']);
        }

        // GET request — show upload page
        $customFields = CustomField::where('table_name', 'borrowers')->get();
        return view('borrowers.bulk_upload_csv', compact('customFields'));
    }

    /**
     * Mifos Migration: creates a Borrower (if one doesn't already exist for the
     * account number) and a linked Savings account from a wide Mifos-exported
     * CSV. Only a handful of columns are consumed — see ProcessMifosMigrationJob
     * for the full field mapping and the balance-check / opening-balance
     * posting. Always async: MifosMigrationPlanner groups each customer's
     * accounts into passes (first account, second account, ...), each pass is
     * split into chunks of one SLS balance-enquiry wave and run as its own
     * Bus::batch after the previous pass finishes, then
     * FinalizeMifosMigrationJob writes the report.
     */
    public function add_bulk_mifos_migration_csv(Request $request)
    {
        $requiredProductNames = ['Rex Channels', 'RexBiz', 'Rex Merchants'];

        if ($request->isMethod('post')) {
            $existingProductNames = \App\Models\SavingsProduct::where('company_id', auth()->user()->company_id)
                ->where('account_type', 'savings')
                ->whereIn('product_name', $requiredProductNames)
                ->pluck('product_name')
                ->toArray();
            $missingProductNames = array_diff($requiredProductNames, $existingProductNames);

            if (!empty($missingProductNames)) {
                return view('partials.validation_result', [
                    'title' => 'Mifos Migration File Validation Result',
                    'otherIssues' => ['Missing required savings product(s) for this company: "' . implode('", "', $missingProductNames) . '". Create them before running the Mifos migration.'],
                    'missingRecords' => [],
                    'invalidAccounts' => [],
                    'invalidDates' => [],
                ]);
            }

            // Opening balances are posted Dr Migration GL / Cr product control GL, so both
            // must exist before anything runs — otherwise every chunk would roll back.
            $setupIssues = $this->mifosMigrationSetupIssues(auth()->user()->company_id);
            if (!empty($setupIssues)) {
                return view('partials.validation_result', [
                    'title' => 'Mifos Migration File Validation Result',
                    'otherIssues' => $setupIssues,
                    'missingRecords' => [],
                    'invalidAccounts' => [],
                    'invalidDates' => [],
                ]);
            }

            $request->validate([
                'csv_file' => 'required|file|mimes:csv,txt|max:20480',
            ]);

            $filePath = app(FileUploadService::class)->tempStore($request->file('csv_file'));
            $maxRows = 10000;
            $chunks = [];
            $duplicateRows = [];

            if (($handle = fopen(storage_path('app/' . $filePath), 'r')) !== false) {
                $headers = fgetcsv($handle, 0, ',');
                if (!$headers) {
                    fclose($handle);
                    return view('partials.validation_result', [
                        'title' => 'Mifos Migration File Validation Result',
                        'otherIssues' => ['Invalid or missing header row in CSV file.'],
                        'missingRecords' => [],
                        'invalidAccounts' => [],
                        'invalidDates' => [],
                    ]);
                }

                $normalizedHeaders = array_map(fn ($h) => strtolower(trim($h)), $headers);
                $required = ['account_name', 'account_no', 'status'];
                $missingColumns = array_diff($required, $normalizedHeaders);
                if (!empty($missingColumns)) {
                    fclose($handle);
                    return view('partials.validation_result', [
                        'title' => 'Mifos Migration File Validation Result',
                        'otherIssues' => ['Missing required column(s): ' . implode(', ', $missingColumns)],
                        'missingRecords' => [],
                        'invalidAccounts' => [],
                        'invalidDates' => [],
                    ]);
                }

                // Read just the planning columns; MifosMigrationPlanner groups a person's
                // accounts and orders them into passes so they attach to one Borrower.
                $col = fn (string $name) => array_search($name, $normalizedHeaders, true);
                $idx = ['account_no' => $col('account_no'), 'status' => $col('status'), 'bvn' => $col('bvn'), 'email' => $col('email')];
                $planRows = [];
                $rowNum = 1;

                while (($data = fgetcsv($handle, 0, ',')) !== false) {
                    $rowNum++;
                    $planRows[$rowNum] = array_map(
                        fn ($i) => $i === false ? null : (isset($data[$i]) ? (string) $data[$i] : null),
                        $idx
                    );
                }
                fclose($handle);

                $rowCount = count($planRows);
                if ($rowCount > $maxRows) {
                    return view('partials.validation_result', [
                        'title' => 'Mifos Migration File Validation Result',
                        'otherIssues' => ["File has {$rowCount} records. The maximum allowed is {$maxRows}. Please split your file and try again."],
                        'missingRecords' => [],
                        'invalidAccounts' => [],
                        'invalidDates' => [],
                    ]);
                }

                $planner = new MifosMigrationPlanner();
                $plan = $planner->plan($planRows);
                $duplicateRows = $plan['duplicates'];
                $wave = (int) config('services.sls_esb.concurrency', 10);

                foreach ($plan['passes'] as $pass => $passRows) {
                    foreach ($planner->chunk($planRows, $passRows, $wave) as $rowNumbers) {
                        $chunks[] = ['pass' => $pass, 'rows' => $rowNumbers];
                    }
                }
            }

            if (empty($chunks)) {
                return back()->with('error', 'The CSV file has no data rows.');
            }

            $runId = now()->format('YmdHis') . '-' . Str::upper(Str::random(6));
            $userId = auth()->id();

            // meta.chunks keeps the [firstRow, lastRow] shape FinalizeMifosMigrationJob reads.
            Storage::disk('local')->put(ProcessMifosMigrationJob::storageDir($runId) . '/meta.json', json_encode([
                'company_id' => auth()->user()->company_id,
                'user_id' => $userId,
                'file_path' => $filePath,
                'chunks' => array_map(fn ($c) => [min($c['rows']), max($c['rows'])], $chunks),
                'passes' => array_column($chunks, 'pass'),
            ]));

            $passes = [];
            foreach ($chunks as $index => $chunk) {
                $owned = array_flip($chunk['rows']);
                $passes[$chunk['pass']][] = new ProcessMifosMigrationJob(
                    $filePath,
                    $userId,
                    $runId,
                    $index,
                    min($chunk['rows']),
                    max($chunk['rows']),
                    array_intersect_key($duplicateRows, $owned),
                    $chunk['rows'],
                    array_intersect_key($plan['siblings'], $owned),
                );
            }
            ksort($passes);

            ProcessMifosMigrationJob::dispatchPasses(array_values($passes), $runId, $userId);

            return back()->with('success', 'Your CSV file is being processed in ' . count($chunks) . ' chunk(s) across ' . count($passes) . ' pass(es) — a customer\'s extra accounts run in later passes so they attach to the same borrower. Each account\'s live balance is checked with SLS (about 10–15s per wave of ' . config('services.sls_esb.concurrency', 10) . '), so large files can take a while. You will be notified with a report when it\'s done.');
        }

        return view('borrowers.add_bulk_mifos_migration_csv');
    }

    /**
     * Everything ProcessMifosMigrationJob needs before it can post opening
     * balances: the SLS ESB token, the Migration GL, and a savings control GL
     * mapped for each of the three migration products.
     */
    private function mifosMigrationSetupIssues(int $companyId): array
    {
        $issues = [];

        if (empty(config('services.sls_esb.token'))) {
            $issues[] = 'SLS_ESB_TOKEN is not configured — balances cannot be checked.';
        }

        $migrationGlCode = config('posting.migration_gl_code', '99999999');
        $hasMigrationGl = \App\Models\ChartOfAccount::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('code', $migrationGlCode)
            ->exists();
        if (!$hasMigrationGl) {
            $issues[] = "Migration GL ({$migrationGlCode}) not found for this company.";
        }

        $products = \App\Models\SavingsProduct::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('account_type', 'savings')
            ->whereIn('product_name', array_values(ProcessMifosMigrationJob::CATEGORY_PRODUCT_MAP))
            ->pluck('id', 'product_name');

        $mappedProductIds = \App\Models\AccountGlMapping::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('product_type', 'savings')
            ->whereNotNull('control_gl')
            ->whereIn('product_id', $products->values())
            ->pluck('product_id')
            ->all();

        foreach ($products as $productName => $productId) {
            if (!in_array($productId, $mappedProductIds)) {
                $issues[] = "Savings product \"{$productName}\" has no savings control GL mapping.";
            }
        }

        return $issues;
    }

    /**
     * Row-by-row outcome CSV written by FinalizeMifosMigrationJob.
     */
    public function mifos_migration_report(string $runId)
    {
        abort_unless(preg_match('/^\d{14}-[A-Z0-9]{6}$/', $runId), 404);

        $dir = ProcessMifosMigrationJob::storageDir($runId);
        $disk = Storage::disk('local');
        $meta = $disk->exists("{$dir}/meta.json") ? json_decode($disk->get("{$dir}/meta.json"), true) : null;

        abort_unless($meta && (int) $meta['company_id'] === (int) auth()->user()->company_id, 404);
        abort_unless($disk->exists("{$dir}/report.csv"), 404, 'The report is not ready yet — the migration is still running.');

        return $disk->download("{$dir}/report.csv", "mifos_migration_{$runId}.csv", ['Content-Type' => 'text/csv']);
    }

    /**
     * Backfills KYC fields (dob, bvn, nin, id_type/id_value, address, city,
     * state, lga, gender, photo, name parts) on Borrower rows already created by
     * add_bulk_mifos_migration_csv — never creates a Borrower or Savings
     * account, and never overwrites a field that already has a value. See
     * ProcessMifosKycBackfillJob for the two-file matching strategy.
     */
    public function add_bulk_mifos_kyc_backfill_csv(Request $request)
    {
        if ($request->isMethod('post')) {
            $request->validate([
                'owner_accounts_csv' => 'required|file|mimes:csv,txt|max:20480',
                'profile_csv' => 'required|file|mimes:csv,txt|max:20480',
                'mode' => 'required|in:preview,apply',
            ]);

            $maxRows = 10000;

            $ownerPath = app(FileUploadService::class)->tempStore($request->file('owner_accounts_csv'));

            if (($handle = fopen(storage_path('app/' . $ownerPath), 'r')) !== false) {
                $headers = fgetcsv($handle, 0, ',');
                if (!$headers) {
                    fclose($handle);
                    return view('partials.validation_result', [
                        'title' => 'Mifos KYC Backfill File Validation Result',
                        'otherIssues' => ['Invalid or missing header row in the account-owner CSV file.'],
                        'missingRecords' => [],
                        'invalidAccounts' => [],
                        'invalidDates' => [],
                    ]);
                }

                $normalizedHeaders = array_map(fn ($h) => strtolower(trim($h)), $headers);
                $required = ['account_owner_id', 'account_no'];
                $missingColumns = array_diff($required, $normalizedHeaders);
                if (!empty($missingColumns)) {
                    fclose($handle);
                    return view('partials.validation_result', [
                        'title' => 'Mifos KYC Backfill File Validation Result',
                        'otherIssues' => ['Missing required column(s) in the account-owner CSV: ' . implode(', ', $missingColumns)],
                        'missingRecords' => [],
                        'invalidAccounts' => [],
                        'invalidDates' => [],
                    ]);
                }

                $rowCount = 0;
                while (fgetcsv($handle, 0, ',')) {
                    $rowCount++;
                }
                fclose($handle);

                if ($rowCount > $maxRows) {
                    return view('partials.validation_result', [
                        'title' => 'Mifos KYC Backfill File Validation Result',
                        'otherIssues' => ["Account-owner CSV has {$rowCount} records. The maximum allowed is {$maxRows}. Please split your file and try again."],
                        'missingRecords' => [],
                        'invalidAccounts' => [],
                        'invalidDates' => [],
                    ]);
                }
            }

            $profilePath = app(FileUploadService::class)->tempStore($request->file('profile_csv'));

            if (($handle = fopen(storage_path('app/' . $profilePath), 'r')) !== false) {
                $headers = fgetcsv($handle, 0, ',');
                if (!$headers) {
                    fclose($handle);
                    return view('partials.validation_result', [
                        'title' => 'Mifos KYC Backfill File Validation Result',
                        'otherIssues' => ['Invalid or missing header row in the staff-profile CSV file.'],
                        'missingRecords' => [],
                        'invalidAccounts' => [],
                        'invalidDates' => [],
                    ]);
                }

                $normalizedHeaders = array_map(fn ($h) => strtolower(trim($h)), $headers);
                $required = ['username', 'email', 'mobile_no'];
                $missingColumns = array_diff($required, $normalizedHeaders);
                if (!empty($missingColumns)) {
                    fclose($handle);
                    return view('partials.validation_result', [
                        'title' => 'Mifos KYC Backfill File Validation Result',
                        'otherIssues' => ['Missing required column(s) in the staff-profile CSV: ' . implode(', ', $missingColumns)],
                        'missingRecords' => [],
                        'invalidAccounts' => [],
                        'invalidDates' => [],
                    ]);
                }

                $rowCount = 0;
                while (fgetcsv($handle, 0, ',')) {
                    $rowCount++;
                }
                fclose($handle);

                if ($rowCount > $maxRows) {
                    return view('partials.validation_result', [
                        'title' => 'Mifos KYC Backfill File Validation Result',
                        'otherIssues' => ["Staff-profile CSV has {$rowCount} records. The maximum allowed is {$maxRows}. Please split your file and try again."],
                        'missingRecords' => [],
                        'invalidAccounts' => [],
                        'invalidDates' => [],
                    ]);
                }
            }

            $dryRun = $request->input('mode') !== 'apply';

            ProcessMifosKycBackfillJob::dispatch($ownerPath, $profilePath, auth()->id(), $dryRun);

            return back()->with('success', $dryRun
                ? 'Your dry-run preview is being processed. You will get an email with the results — nothing has been changed yet.'
                : 'Your CSV files are being processed. You will be notified when it’s done.');
        }

        return view('borrowers.add_bulk_mifos_kyc_backfill_csv');
    }

    /**
     * Step 09 of the Mifos migration: copies legacy documents onto migrated
     * borrowers and businesses. Never overwrites — see
     * ProcessMifosDocumentMigrationJob / MifosDocumentImporter.
     */
    public function add_bulk_mifos_document_migration_csv(Request $request)
    {
        if ($request->isMethod('post')) {
            $request->validate([
                'csv_file' => 'required|file|mimes:csv,txt|max:20480',
                'mode' => 'required|in:preview,apply',
            ]);

            $filePath = app(FileUploadService::class)->tempStore($request->file('csv_file'));
            $maxRows = 10000;

            if (($handle = fopen(storage_path('app/' . $filePath), 'r')) !== false) {
                $headers = fgetcsv($handle, 0, ',');
                if (!$headers) {
                    fclose($handle);
                    return view('partials.validation_result', [
                        'title' => 'Mifos Document Migration File Validation Result',
                        'otherIssues' => ['Invalid or missing header row in CSV file.'],
                        'missingRecords' => [],
                        'invalidAccounts' => [],
                        'invalidDates' => [],
                    ]);
                }

                $normalizedHeaders = array_map(fn ($h) => strtolower(trim($h)), $headers);
                $missingColumns = array_diff(ProcessMifosDocumentMigrationJob::REQUIRED_COLUMNS, $normalizedHeaders);
                if (!empty($missingColumns)) {
                    fclose($handle);
                    return view('partials.validation_result', [
                        'title' => 'Mifos Document Migration File Validation Result',
                        'otherIssues' => ['Missing required column(s): ' . implode(', ', $missingColumns)],
                        'missingRecords' => [],
                        'invalidAccounts' => [],
                        'invalidDates' => [],
                    ]);
                }

                $rowCount = 0;
                while (fgetcsv($handle, 0, ',')) {
                    $rowCount++;
                }
                fclose($handle);

                if ($rowCount > $maxRows) {
                    return view('partials.validation_result', [
                        'title' => 'Mifos Document Migration File Validation Result',
                        'otherIssues' => ["CSV has {$rowCount} records. The maximum allowed is {$maxRows}. Please split your file and try again."],
                        'missingRecords' => [],
                        'invalidAccounts' => [],
                        'invalidDates' => [],
                    ]);
                }
            }

            $dryRun = $request->input('mode') !== 'apply';

            ProcessMifosDocumentMigrationJob::dispatch($filePath, auth()->id(), $dryRun);

            return back()->with('success', $dryRun
                ? 'Your dry-run preview is being processed. You will get an email with the results — nothing has been changed yet.'
                : 'Your CSV file is being processed. You will be notified when it’s done.');
        }

        return view('borrowers.add_bulk_mifos_document_migration_csv');
    }

    /**
     * Attaches business details to an already-existing Borrower (matched by
     * Primary_Account_No). Never creates a Borrower or Savings account — see
     * ProcessBusinessApplicationMigrationJob for the field mapping.
     */
    public function add_bulk_business_application_migration_csv(Request $request)
    {
        if ($request->isMethod('post')) {
            $request->validate([
                'csv_file' => 'required|file|mimes:csv,txt|max:20480',
            ]);

            $filePath = app(FileUploadService::class)->tempStore($request->file('csv_file'));
            $maxRows = 10000;

            if (($handle = fopen(storage_path('app/' . $filePath), 'r')) !== false) {
                $headers = fgetcsv($handle, 0, ',');
                if (!$headers) {
                    fclose($handle);
                    return view('partials.validation_result', [
                        'title' => 'Business Application Migration File Validation Result',
                        'otherIssues' => ['Invalid or missing header row in CSV file.'],
                        'missingRecords' => [],
                        'invalidAccounts' => [],
                        'invalidDates' => [],
                    ]);
                }

                $normalizedHeaders = array_map(fn ($h) => strtolower(trim($h)), $headers);
                $required = ['primary_account_no', 'business_name'];
                $missingColumns = array_diff($required, $normalizedHeaders);
                if (!empty($missingColumns)) {
                    fclose($handle);
                    return view('partials.validation_result', [
                        'title' => 'Business Application Migration File Validation Result',
                        'otherIssues' => ['Missing required column(s): ' . implode(', ', $missingColumns)],
                        'missingRecords' => [],
                        'invalidAccounts' => [],
                        'invalidDates' => [],
                    ]);
                }

                $rowCount = 0;
                while (fgetcsv($handle, 0, ',')) {
                    $rowCount++;
                }
                fclose($handle);

                if ($rowCount > $maxRows) {
                    return view('partials.validation_result', [
                        'title' => 'Business Application Migration File Validation Result',
                        'otherIssues' => ["File has {$rowCount} records. The maximum allowed is {$maxRows}. Please split your file and try again."],
                        'missingRecords' => [],
                        'invalidAccounts' => [],
                        'invalidDates' => [],
                    ]);
                }
            }

            ProcessBusinessApplicationMigrationJob::dispatch($filePath, auth()->id());

            return back()->with('success', 'Your CSV file is being processed. You will be notified when it’s done.');
        }

        return view('borrowers.add_bulk_business_application_migration_csv');
    }

    /**
     * Creates a Tier-1 Savings Sub-Account (docs/baas/MIGRATION_PLAN.md's
     * two-tier resolution note, rexmobileapp) for each already-existing
     * terminal listed in the uploaded file — matched by serial_no. Never
     * creates a terminal, business application, or borrower; those must
     * already exist, same as the business-application migration above.
     * See ProcessTerminalSubAccountMigrationJob for the field mapping.
     */
    public function add_bulk_terminal_sub_account_migration_csv(Request $request)
    {
        if ($request->isMethod('post')) {
            $request->validate([
                'csv_file' => 'required|file|mimes:csv,txt|max:20480',
            ]);

            $filePath = app(FileUploadService::class)->tempStore($request->file('csv_file'));
            $maxRows = 10000;

            if (($handle = fopen(storage_path('app/' . $filePath), 'r')) !== false) {
                $headers = fgetcsv($handle, 0, ',');
                if (!$headers) {
                    fclose($handle);
                    return view('partials.validation_result', [
                        'title' => 'Terminal Savings Sub-Account Migration File Validation Result',
                        'otherIssues' => ['Invalid or missing header row in CSV file.'],
                        'missingRecords' => [],
                        'invalidAccounts' => [],
                        'invalidDates' => [],
                    ]);
                }

                $normalizedHeaders = array_map(fn ($h) => strtolower(trim($h)), $headers);
                $required = ['account_no', 'serial_no', 'terminal_virtual_account_no'];
                $missingColumns = array_diff($required, $normalizedHeaders);
                if (!empty($missingColumns)) {
                    fclose($handle);
                    return view('partials.validation_result', [
                        'title' => 'Terminal Savings Sub-Account Migration File Validation Result',
                        'otherIssues' => ['Missing required column(s): ' . implode(', ', $missingColumns)],
                        'missingRecords' => [],
                        'invalidAccounts' => [],
                        'invalidDates' => [],
                    ]);
                }

                $rowCount = 0;
                while (fgetcsv($handle, 0, ',')) {
                    $rowCount++;
                }
                fclose($handle);

                if ($rowCount > $maxRows) {
                    return view('partials.validation_result', [
                        'title' => 'Terminal Savings Sub-Account Migration File Validation Result',
                        'otherIssues' => ["File has {$rowCount} records. The maximum allowed is {$maxRows}. Please split your file and try again."],
                        'missingRecords' => [],
                        'invalidAccounts' => [],
                        'invalidDates' => [],
                    ]);
                }
            }

            ProcessTerminalSubAccountMigrationJob::dispatch($filePath, auth()->id());

            return back()->with('success', 'Your CSV file is being processed. You will be notified when it’s done.');
        }

        return view('borrowers.add_bulk_terminal_sub_account_migration_csv');
    }

    /**
     * Attaches directors to an already-existing business_applications row,
     * matched by business_code == business_applications.serial_number. See
     * ProcessBusinessDirectorsMigrationJob for the field mapping.
     */
    public function add_bulk_business_directors_migration_csv(Request $request)
    {
        if ($request->isMethod('post')) {
            $request->validate([
                'csv_file' => 'required|file|mimes:csv,txt|max:20480',
            ]);

            $filePath = app(FileUploadService::class)->tempStore($request->file('csv_file'));
            $maxRows = 10000;

            if (($handle = fopen(storage_path('app/' . $filePath), 'r')) !== false) {
                $headers = fgetcsv($handle, 0, ',');
                if (!$headers) {
                    fclose($handle);
                    return view('partials.validation_result', [
                        'title' => 'Business Directors Migration File Validation Result',
                        'otherIssues' => ['Invalid or missing header row in CSV file.'],
                        'missingRecords' => [],
                        'invalidAccounts' => [],
                        'invalidDates' => [],
                    ]);
                }

                $normalizedHeaders = array_map(fn ($h) => strtolower(trim($h)), $headers);
                $required = ['business_code', 'firstname', 'lastname'];
                $missingColumns = array_diff($required, $normalizedHeaders);
                if (!empty($missingColumns)) {
                    fclose($handle);
                    return view('partials.validation_result', [
                        'title' => 'Business Directors Migration File Validation Result',
                        'otherIssues' => ['Missing required column(s): ' . implode(', ', $missingColumns)],
                        'missingRecords' => [],
                        'invalidAccounts' => [],
                        'invalidDates' => [],
                    ]);
                }

                $rowCount = 0;
                while (fgetcsv($handle, 0, ',')) {
                    $rowCount++;
                }
                fclose($handle);

                if ($rowCount > $maxRows) {
                    return view('partials.validation_result', [
                        'title' => 'Business Directors Migration File Validation Result',
                        'otherIssues' => ["File has {$rowCount} records. The maximum allowed is {$maxRows}. Please split your file and try again."],
                        'missingRecords' => [],
                        'invalidAccounts' => [],
                        'invalidDates' => [],
                    ]);
                }
            }

            ProcessBusinessDirectorsMigrationJob::dispatch($filePath, auth()->id());

            return back()->with('success', 'Your CSV file is being processed. You will be notified when it’s done.');
        }

        return view('borrowers.add_bulk_business_directors_migration_csv');
    }

    /**
     * Migrates ACTIVE Mifos target-savings plans, matched by Source_Account
     * against an existing savings account to resolve the borrower. See
     * ProcessTargetSavingsMigrationJob for the field mapping and accrual backfill.
     */
    public function add_bulk_target_savings_migration_csv(Request $request)
    {
        if ($request->isMethod('post')) {
            $request->validate([
                'csv_file' => 'required|file|mimes:csv,txt|max:20480',
            ]);

            $filePath = app(FileUploadService::class)->tempStore($request->file('csv_file'));
            $maxRows = 10000;

            if (($handle = fopen(storage_path('app/' . $filePath), 'r')) !== false) {
                $headers = fgetcsv($handle, 0, ',');
                if (!$headers) {
                    fclose($handle);
                    return view('partials.validation_result', [
                        'title' => 'Target Savings Migration File Validation Result',
                        'otherIssues' => ['Invalid or missing header row in CSV file.'],
                        'missingRecords' => [],
                        'invalidAccounts' => [],
                        'invalidDates' => [],
                    ]);
                }

                $normalizedHeaders = array_map(fn ($h) => strtolower(trim($h)), $headers);
                $required = ['source_account', 'plan_name', 'status'];
                $missingColumns = array_diff($required, $normalizedHeaders);
                if (!empty($missingColumns)) {
                    fclose($handle);
                    return view('partials.validation_result', [
                        'title' => 'Target Savings Migration File Validation Result',
                        'otherIssues' => ['Missing required column(s): ' . implode(', ', $missingColumns)],
                        'missingRecords' => [],
                        'invalidAccounts' => [],
                        'invalidDates' => [],
                    ]);
                }

                $rowCount = 0;
                while (fgetcsv($handle, 0, ',')) {
                    $rowCount++;
                }
                fclose($handle);

                if ($rowCount > $maxRows) {
                    return view('partials.validation_result', [
                        'title' => 'Target Savings Migration File Validation Result',
                        'otherIssues' => ["File has {$rowCount} records. The maximum allowed is {$maxRows}. Please split your file and try again."],
                        'missingRecords' => [],
                        'invalidAccounts' => [],
                        'invalidDates' => [],
                    ]);
                }
            }

            ProcessTargetSavingsMigrationJob::dispatch($filePath, auth()->id());

            return back()->with('success', 'Your CSV file is being processed. You will be notified when it’s done.');
        }

        return view('borrowers.add_bulk_target_savings_migration_csv');
    }

    public function add_bulk_mifos_transaction_migration_csv(Request $request)
    {
        if ($request->isMethod('post')) {
            $request->validate([
                'csv_file' => 'required|file|mimes:csv,txt|max:20480',
            ]);

            $filePath = app(FileUploadService::class)->tempStore($request->file('csv_file'));
            $maxRows = 50000;

            if (($handle = fopen(storage_path('app/' . $filePath), 'r')) !== false) {
                $headers = fgetcsv($handle, 0, ',');
                if (!$headers) {
                    fclose($handle);
                    return view('partials.validation_result', [
                        'title' => 'Mifos Transaction Migration File Validation Result',
                        'otherIssues' => ['Invalid or missing header row in CSV file.'],
                        'missingRecords' => [],
                        'invalidAccounts' => [],
                        'invalidDates' => [],
                    ]);
                }

                $normalizedHeaders = array_map(fn ($h) => strtolower(trim($h)), $headers);
                $required = ['tran_ref_no', 'account_no', 'tran_date', 'amount', 'cr_dr', 'payment_rsp_code'];
                $missingColumns = array_diff($required, $normalizedHeaders);
                if (!empty($missingColumns)) {
                    fclose($handle);
                    return view('partials.validation_result', [
                        'title' => 'Mifos Transaction Migration File Validation Result',
                        'otherIssues' => ['Missing required column(s): ' . implode(', ', $missingColumns)],
                        'missingRecords' => [],
                        'invalidAccounts' => [],
                        'invalidDates' => [],
                    ]);
                }

                $rowCount = 0;
                while (fgetcsv($handle, 0, ',')) {
                    $rowCount++;
                }
                fclose($handle);

                if ($rowCount > $maxRows) {
                    return view('partials.validation_result', [
                        'title' => 'Mifos Transaction Migration File Validation Result',
                        'otherIssues' => ["File has {$rowCount} records. The maximum allowed is {$maxRows}. Please split your file and try again."],
                        'missingRecords' => [],
                        'invalidAccounts' => [],
                        'invalidDates' => [],
                    ]);
                }
            }

            ProcessMifosTransactionMigrationJob::dispatch($filePath, auth()->id());

            return back()->with('success', 'Your CSV file is being processed. You will be notified when it’s done.');
        }

        return view('borrowers.add_bulk_mifos_transaction_migration_csv');
    }

    public function add_bulk_mifos_fixed_deposit_migration_csv(Request $request)
    {
        if ($request->isMethod('post')) {
            $request->validate([
                'csv_file' => 'required|file|mimes:csv,txt|max:20480',
            ]);

            $filePath = app(FileUploadService::class)->tempStore($request->file('csv_file'));
            $maxRows = 20000;

            if (($handle = fopen(storage_path('app/' . $filePath), 'r')) !== false) {
                $headers = fgetcsv($handle, 0, ',');
                if (!$headers) {
                    fclose($handle);
                    return view('partials.validation_result', [
                        'title' => 'Mifos Fixed Deposit Migration File Validation Result',
                        'otherIssues' => ['Invalid or missing header row in CSV file.'],
                        'missingRecords' => [],
                        'invalidAccounts' => [],
                        'invalidDates' => [],
                    ]);
                }

                $normalizedHeaders = array_map(fn ($h) => strtolower(trim($h)), $headers);
                $required = ['id', 'amount', 'status', 'source_account', 'created_date', 'maturity_date', 'interest_rate'];
                $missingColumns = array_diff($required, $normalizedHeaders);
                if (!empty($missingColumns)) {
                    fclose($handle);
                    return view('partials.validation_result', [
                        'title' => 'Mifos Fixed Deposit Migration File Validation Result',
                        'otherIssues' => ['Missing required column(s): ' . implode(', ', $missingColumns)],
                        'missingRecords' => [],
                        'invalidAccounts' => [],
                        'invalidDates' => [],
                    ]);
                }

                $rowCount = 0;
                while (fgetcsv($handle, 0, ',')) {
                    $rowCount++;
                }
                fclose($handle);

                if ($rowCount > $maxRows) {
                    return view('partials.validation_result', [
                        'title' => 'Mifos Fixed Deposit Migration File Validation Result',
                        'otherIssues' => ["File has {$rowCount} records. The maximum allowed is {$maxRows}. Please split your file and try again."],
                        'missingRecords' => [],
                        'invalidAccounts' => [],
                        'invalidDates' => [],
                    ]);
                }
            }

            ProcessMifosFixedDepositMigrationJob::dispatch($filePath, auth()->id());

            return back()->with('success', 'Your CSV file is being processed. You will be notified when it’s done.');
        }

        return view('borrowers.add_bulk_mifos_fixed_deposit_migration_csv');
    }



    public function showBulkUploadResult($filename)
    {
        $path = 'bulk_upload_results/' . $filename;
        if (!Storage::disk('local')->exists($path)) {
            abort(404, 'Result file not found.');
        }
        $skipped = json_decode(Storage::disk('local')->get($path), true);
        return view('partials.validation_result', [
            'title' => 'Bulk Upload Skipped Records',
            'skipped' => $skipped,
        ]);
    }



    public function generationSchedule($batchSize = 500)
    {
        $user = auth()->user();
        if (!$user) {
            \Log::error("generationSchedule() aborted — no authenticated user.");
            return;
        }

        $companyId = $user->company_id;
        $branchId  = $user->branch_id;

        \Log::info("Starting schedule generation for company_id={$companyId}");

        // Fetch all existing schedule loan_ids to skip already generated ones
        $existingScheduleLoanIds = DB::table('schedules')
            ->where('company_id', $companyId)
            ->pluck('loan_id')
            ->toArray();

        $scheduleBatch = [];

        // dd($existingScheduleLoanIds);
        // Fetch loans that belong to this company but have no schedules yet
        DB::table('loans')
            ->where('company_id', $companyId)
            ->whereNotIn('id', $existingScheduleLoanIds)
            ->orderBy('id')
            ->chunk($batchSize, function ($loans) use ($batchSize, &$scheduleBatch, $companyId, $branchId) {
                foreach ($loans as $loan) {
                    $loanData = (array) $loan;

                    // Normalize loan data to match the repayment generator format
                    $loanData['loan_principal_amount']  = $loan->loan_amount;
                    $loanData['loan_released_date']     = $loan->loan_release_date;
                    $loanData['loan_interest_method']   = $loan->interest_method;
                    $loanData['loan_interest_type']     = $loan->interest_type;
                    $loanData['loan_interest']          = $loan->loan_interest_rate;
                    $loanData['loan_interest_period']   = $loan->loan_interest_period;
                    $loanData['loan_duration']          = $loan->loan_duration;
                    $loanData['loan_duration_period']   = $loan->loan_duration_period;
                    $loanData['loan_payment_scheme_id'] = $loan->repayment_cycle;
                    $loanData['loan_num_of_repayments'] = $loan->number_of_repayments ?? null;

                    // Call your existing repayment schedule generator
                    $scheduleResult = getRepaymentSchedule($loanData);
                    // dd($scheduleResult);

                    if (empty($scheduleResult['schedules'])) {
                        \Log::warning("No repayment schedule generated for loan ID {$loan->id}");
                        continue;
                    }

                    foreach ($scheduleResult['schedules'] as $schedule) {
                        $scheduleBatch[] = [
                            'loan_id'            => $loan->id,
                            'repayment_date'     => $schedule['repayment_date'],
                            'due_amount'         => round($schedule['due_amount'], 2),
                            'principal_balance'  => round($schedule['principal_balance'], 2),
                            'interest_repayment' => round($schedule['interest_repayment'], 2),
                            'loan_amount'   => round($schedule['loan_amount'], 2),
                            'branch_id'          => $branchId,
                            'company_id'         => $companyId,
                            'created_at'         => now(),
                            'updated_at'         => now(),
                        ];

                        // Insert batch for every batchSize count
                        if (count($scheduleBatch) >= $batchSize) {
                            // dd($scheduleBatch);
                            DB::table('schedules')->insertOrIgnore($scheduleBatch);
                            \Log::info("Inserted schedule batch of " . count($scheduleBatch));
                            $scheduleBatch = [];
                        }
                    }
                }
            });

        // Insert any remaining batch after loop
        if (!empty($scheduleBatch)) {
            DB::table('schedules')->insertOrIgnore($scheduleBatch);
            \Log::info("Inserted final schedule batch of " . count($scheduleBatch));
        }

        \Log::info("Schedule generation completed for company_id={$companyId}");
        return redirect('/loans/add_bulk_loans_csv');
    }

    public function add_bulk_loans_csv(Request $request)
    {
        if (!$request->isMethod('post')) {
            return view('loans.add_bulk_loans_csv');
        }

        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:20480',
            'generate_schedule' => 'nullable|boolean',
            'loan_duration_period' => 'required',
            'loan_interest_period' => 'required',
            'disburseloan' => 'required',
            'postJournals' => 'required',
            'isMigration' => 'nullable|boolean',
        ]);

        // dd($request->all());

        $isMigration = (string) $request->input('isMigration', '0') === '1';
        $maxRows = $isMigration ? 1100 : 100;
        $filePath = app(FileUploadService::class)->tempStore($request->file('csv_file'));
        $fullPath = storage_path('app/' . $filePath);

        if (!file_exists($fullPath)) {
            return back()->withErrors(['csv_file' => 'File not found.']);
        }

        try {
            $file = new \SplFileObject($fullPath);
            $file->setFlags(\SplFileObject::READ_CSV);
            $file->setCsvControl(',');

            // Get header
            $headers = $file->fgetcsv();
            if (!$headers || count($headers) < 2) {
                return back()->withErrors(['csv_file' => 'Invalid or empty CSV file.']);
            }

            $normalizedHeaders = array_map(fn($h) => strtolower(trim($h)), $headers);
            $aliases = [
                'account_no' => ['account number'],
                'disbursement_date' => ['disbursement date'],
                'maturation_date' => ['maturation date'],
                'loan_product' => ['loan product'],
                'interest_rate' => ['loan interest rate'],
                'loan_amount' => ['loan amount'],
                'nuban' => ['nuban'],
                'past_due_date' => ['past due date'],
                'days_past_due' => ['days overdue'],
                'paid_principal' => ['paid principal'],
                'paid_interest' => ['paid interest'],
                'past_due_principal' => ['past due principal'],
                'past_due_interest' => ['past due interest'],
                'principal_balance' => ['principal balance'],
            ];

            // Map headers dynamically
            $headerMap = [];
            foreach ($aliases as $key => $possibles) {
                foreach ($possibles as $name) {
                    $index = array_search($name, $normalizedHeaders);
                    if ($index !== false) {
                        $headerMap[$key] = $index;
                        break;
                    }
                }
            }

            $missingHeaders = array_diff(array_keys($aliases), array_keys($headerMap));
            if (!empty($missingHeaders)) {
                return back()->withErrors([
                    'csv_file' => 'Missing required columns: ' . implode(', ', $missingHeaders)
                ]);
            }

            // Preload related data in one go
            $savings = \App\Models\Savings::select('account_number', 'borrower_id', 'available_balance')->get();
            $borrowersByAccount = $savings->pluck('borrower_id', 'account_number')->all();
            $savingsBalances = $savings->pluck('available_balance', 'account_number')->all();
            unset($savings);

            $loanProducts = \App\Models\LoanProduct::pluck('loan_product_name')->map('strtolower')->all();
            $loanProducts = array_flip($loanProducts); // for O(1) lookup
            $borrowersByAccount = array_change_key_case($borrowersByAccount, CASE_LOWER);

            // Validation arrays
            $missingRecords = [];
            $invalidAccounts = [];
            $invalidProducts = [];
            $invalidDates = [];
            $missingInterest = [];
            $duplicateLoanAccounts = [];
            $existingLoanAccounts = [];
            $loanAccountRowMap = [];
            $loanAccountRows = [];

            $rowNum = 1;
            $validFormats = ['d-M-Y', 'd-M-y', 'd/m/Y', 'Y-m-d'];

            $count = 0;
            while (!$file->eof()) {
                $data = $file->fgetcsv();
                $count++;

                if ($data === false || count(array_filter($data)) === 0) continue;
                if ($count > $maxRows) {
                    return back()->withErrors([
                        'csv_file' => "File has more than $maxRows records. Please split your file."
                    ]);
                }

                $rowNum++;
                $acctNo = trim($data[$headerMap['account_no']] ?? '');
                $product = strtolower(trim($data[$headerMap['loan_product']] ?? ''));
                $disbDate = trim($data[$headerMap['disbursement_date']] ?? '');
                $matDate = trim($data[$headerMap['maturation_date']] ?? '');
                $interestRate = trim($data[$headerMap['interest_rate']] ?? '');
                $nuban = trim($data[$headerMap['nuban']] ?? '');
                $loanAccountNo = $acctNo;
                $loanAccountKey = strtolower($loanAccountNo);
                if ($loanAccountNo !== '') {
                    if (isset($loanAccountRowMap[$loanAccountKey])) {
                        $duplicateLoanAccounts[] = [
                            'row' => $rowNum,
                            'loan_account_number' => $loanAccountNo,
                            'first_row' => $loanAccountRowMap[$loanAccountKey],
                        ];
                    } else {
                        $loanAccountRowMap[$loanAccountKey] = $rowNum;
                    }

                    $loanAccountRows[] = [
                        'row' => $rowNum,
                        'loan_account_number' => $loanAccountNo,
                    ];
                }

                $missing = [];
                foreach ($headerMap as $field => $idx) {
                    $value = trim($data[$idx] ?? '');
                    if ($value === '' && $value !== '0') {
                        $missing[] = ucfirst(str_replace('_', ' ', $field));
                    }
                }

                // Account validation
                if (!$nuban || !isset($borrowersByAccount[strtolower($nuban)])) {
                    $invalidAccounts[] = ['row' => $rowNum, 'account_no' => $nuban ?: 'Missing'];
                }

                // Product validation
                if (!$product || !isset($loanProducts[$product])) {
                    $invalidProducts[] = ['row' => $rowNum, 'product' => $product ?: 'Missing'];
                }

                // Date validation (check once with DateTime)
                $validDisb = $validMat = false;
                foreach ($validFormats as $fmt) {
                    $dObj = \DateTime::createFromFormat($fmt, $disbDate);
                    $mObj = \DateTime::createFromFormat($fmt, $matDate);
                    if ($dObj) {
                        $validDisb = true;
                        $disbDate = $dObj->format('Y-m-d');
                    }
                    if ($mObj) {
                        $validMat = true;
                        $matDate = $mObj->format('Y-m-d');
                    }
                    if ($validDisb && $validMat) break;
                }
                if (!$validDisb || !$validMat) {
                    $invalidDates[] = ['row' => $rowNum, 'disbursement_date' => $disbDate, 'maturation_date' => $matDate];
                }

                if ($interestRate === '' || !is_numeric($interestRate)) {
                    $missingInterest[] = ['row' => $rowNum, 'account_no' => $acctNo];
                }

                if (!empty($missing)) {
                    $missingRecords[] = ['row' => $rowNum, 'missing_fields' => $missing];
                }
            }

            $file = null; // free memory

            if (!empty($loanAccountRowMap)) {
                $existingLoanSet = \App\Models\Loan::whereIn(
                    'loan_account_number',
                    array_keys($loanAccountRowMap)
                )->pluck('loan_account_number')->map(fn($v) => strtolower($v))->flip();

                foreach ($loanAccountRows as $row) {
                    $key = strtolower($row['loan_account_number']);
                    if (isset($existingLoanSet[$key])) {
                        $existingLoanAccounts[] = $row;
                    }
                }
            }

            if (
                count($missingRecords) > 0 ||
                count($invalidAccounts) > 0 ||
                count($invalidProducts) > 0 ||
                count($invalidDates) > 0 ||
                count($missingInterest) > 0 ||
                count($duplicateLoanAccounts) > 0 ||
                count($existingLoanAccounts) > 0
            ) {
                $otherIssues = [];

                foreach ($duplicateLoanAccounts as $dup) {
                    $otherIssues[] = "Duplicate loan_account_number '{$dup['loan_account_number']}' at row {$dup['row']} (first seen at row {$dup['first_row']}).";
                }

                foreach ($existingLoanAccounts as $existing) {
                    $otherIssues[] = "loan_account_number '{$existing['loan_account_number']}' at row {$existing['row']} already exists.";
                }

                return view('partials.validation_result', [
                    'title' => 'Bulk Loans File Validation Result',
                    'missingRecords' => $missingRecords,
                    'invalidAccounts' => $invalidAccounts,
                    'invalidProducts' => $invalidProducts,
                    'invalidDates' => $invalidDates,
                    'missingInterest' => $missingInterest,
                    'otherIssues' => $otherIssues,
                ]);
            }

            // dd($request->generate_schedule, $request->postJournals,'jasd');

            // Migration flow stays queued.
            if ($isMigration) {
                ProcessBulkLoansJob::dispatch(
                    $filePath,
                    $request->generate_schedule,
                    auth()->user(),
                    $request->loan_interest_period,
                    $request->loan_duration_period,
                    $request->disburseloan,
                    $request->postJournals
                );

                return back()->with('success', "Your CSV file is being processed in the background.");
            }

            // Non-migration: process immediately and return summary on page.
            $resultCacheKey = 'bulk_loans_sync_result_' . auth()->id() . '_' . Str::uuid();
            ProcessBulkLoansJob::dispatchSync(
                $filePath,
                $request->generate_schedule,
                auth()->user(),
                $request->loan_interest_period,
                $request->loan_duration_period,
                $request->disburseloan,
                $request->postJournals,
                $resultCacheKey,
                true
            );

            $summary = Cache::pull($resultCacheKey, []);
            if (!is_array($summary) || empty($summary['success'])) {
                $errorMessage = $summary['message'] ?? 'Bulk loan processing failed.';
                return redirect('/loans/add_bulk_loans_csv')
                    ->withErrors(['csv_file' => $errorMessage])
                    ->with('bulk_upload_result', $summary);
            }

            return redirect('/loans/add_bulk_loans_csv')
                ->with('success', $summary['message'] ?? 'Bulk loan processing completed.')
                ->with('bulk_upload_result', $summary);
        } catch (\Throwable $e) {
            \Log::error('Bulk loan upload failed: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return back()->withErrors(['csv_file' => 'Error while processing file: ' . $e->getMessage()]);
        }
    }



    public function mark_loans_repayment_csv(Request $request)
    {
        if ($request->isMethod('post')) {
            $request->validate([
                'csv_file' => 'required|file|mimes:csv,txt|max:20480',
            ]);


            $filePath = app(FileUploadService::class)->tempStore($request->file('csv_file'));
            $maxRows = 20000;

            try {
                $handle = fopen(storage_path('app/' . $filePath), 'r');
                if (!$handle) {
                    return back()->withErrors(['csv_file' => 'Unable to read uploaded file.']);
                }

                // Get headers
                $headers = fgetcsv($handle, 0, ',');
                if (!$headers) {
                    return back()->withErrors(['csv_file' => 'CSV file is empty or invalid.']);
                }



                // Count rows
                $rowCount = 0;
                while (fgetcsv($handle, 0, ',')) {
                    $rowCount++;
                }
                fclose($handle);

                if ($rowCount > $maxRows) {
                    return back()->withErrors([
                        'csv_file' => "File has $rowCount records. The maximum allowed is $maxRows. Please split your file."
                    ]);
                }

                // Re-open file for processing
                $handle = fopen(storage_path('app/' . $filePath), 'r');
                $headers = fgetcsv($handle, 0, ',');

                // Normalize header names
                $normalizedHeaders = array_map(function ($header) {
                    return strtolower(trim($header));
                }, $headers);

                // Flexible header mappings
                $aliases = [
                    'account_no' => ['account number'],
                    'disbursement_date' => ['disbursement date'],
                    'maturation_date' => ['maturation date'],
                    'loan_product' => ['loan product'],
                    'interest_rate' => ['loan interest rate'],
                    'customer_balance' => ['customer account balance'],
                    'loan_amount' => ['loan amount'],
                    'tenure' => ['loan duration'],
                    'nuban' => ['nuban'],
                    'status' => ['status'],
                    'principal_balance' => ['principal balance'],
                    'paid_principal' => ['paid principal'],
                    'paid_interest' => ['paid interest'],
                    'total_outstanding_amount' => ['total outstanding amount'],
                    'loan_account_balance' => ['customer account balance'],
                    'past_due_principal' => ['past due principal'],
                    'past_due_interest' => ['past due interest'],
                    'due_interest' => ['due interest'],
                    'total_outstanding_principal' => ['total outstanding principal'],
                    'loan_arrears' => ['loan arrears']
                ];

                // Find index for each required field using alias matching
                $headerMap = [];
                foreach ($aliases as $key => $possibleNames) {
                    foreach ($possibleNames as $name) {
                        $idx = array_search(strtolower($name), $normalizedHeaders);
                        // dd($idx, $normalizedHeaders, $name);
                        if ($idx !== false) {
                            $headerMap[$key] = $idx;
                            break;
                        }
                    }
                }

                // Validate that required headers exist
                $missingHeaders = array_diff(array_keys($aliases), array_keys($headerMap));
                // dd($aliases, $headerMap, $missingHeaders);
                // dd($normalizedHeaders, $aliases, $headerMap, array_keys($aliases), array_keys($headerMap), array_diff(array_keys($aliases), array_keys($headerMap)));
                if (!empty($missingHeaders)) {
                    return back()->withErrors([
                        'csv_file' => 'Missing required columns: ' . implode(', ', $missingHeaders)
                    ]);
                }

                // Preload related data for validation
                $borrowersByAccount = \App\Models\Savings::pluck('borrower_id', 'account_number')->toArray();
                $savingsBalances = \App\Models\Savings::pluck('available_balance', 'account_number')->toArray();
                $allLoanProducts = \App\Models\LoanProduct::pluck('loan_product_name')->map(fn($p) => strtolower($p))->toArray();

                // Validation collectors
                $missingRecords = [];
                $invalidAccounts = [];
                $invalidProducts = [];
                $invalidDates = [];
                $balanceMismatch = [];
                $missingInterest = [];

                $rowNum = 1;
                while (($data = fgetcsv($handle, 1000, ',')) !== false) {
                    $rowNum++;

                    // Skip empty rows
                    if (count(array_filter($data)) === 0) continue;

                    $missing = [];

                    // Extract key fields
                    $acctNo = trim($data[$headerMap['account_no']] ?? '');
                    $product = trim($data[$headerMap['loan_product']] ?? '');
                    $disbDate = trim($data[$headerMap['disbursement_date']] ?? '');
                    $matDate = trim($data[$headerMap['maturation_date']] ?? '');
                    $interestRate = trim($data[$headerMap['interest_rate']] ?? '');
                    $loanAmt = trim($data[$headerMap['loan_amount']] ?? '');
                    $balance = trim($data[$headerMap['customer_balance']] ?? '');
                    $nuban = trim($data[$headerMap['nuban']] ?? '');


                    // Validate required values
                    foreach ($headerMap as $field => $idx) {
                        if (!isset($data[$idx]) || trim($data[$idx]) === '') {
                            $missing[] = ucfirst(str_replace('_', ' ', $field));
                        }
                    }

                    // Validate account
                    if (!$nuban || !isset($borrowersByAccount[$nuban])) {
                        $invalidAccounts[] = [
                            'row' => $rowNum,
                            'account_no' => $nuban ?: 'Missing'
                        ];
                    }

                    // Validate product
                    if (!$product || !in_array(strtolower($product), $allLoanProducts)) {
                        $invalidProducts[] = [
                            'row' => $rowNum,
                            'product' => $product ?: 'Missing'
                        ];
                    }

                    $disbDate = ucwords(strtolower(trim($disbDate)));
                    $matDate = ucwords(strtolower(trim($matDate)));

                    $validFormats = ['d-M-Y', 'd-M-y', 'd/m/Y', 'Y-m-d'];

                    $disbValid = false;
                    $matValid = false;

                    foreach ($validFormats as $format) {
                        $dObj = \DateTime::createFromFormat($format, trim($disbDate));
                        $mObj = \DateTime::createFromFormat($format, trim($matDate));

                        if ($dObj !== false) {
                            $disbValid = true;
                            $disbDate = $dObj->format('Y-m-d'); // normalize for DB
                        }

                        if ($mObj !== false) {
                            $matValid = true;
                            $matDate = $mObj->format('Y-m-d');
                        }

                        if ($disbValid && $matValid) break;
                    }

                    if (!$disbValid || !$matValid) {
                        $invalidDates[] = [
                            'row' => $rowNum,
                            'disbursement_date' => $disbDate,
                            'maturation_date' => $matDate
                        ];
                    }

                    // Validate savings balance
                    if ($nuban && isset($savingsBalances[$nuban]) && is_numeric($balance)) {
                        $actual = floatval($savingsBalances[$nuban]);
                        $uploaded = floatval(str_replace(',', '', $balance));
                        if (abs($actual - $uploaded) > 0.01) {
                            // $balanceMismatch[] = [
                            //     'row' => $rowNum,
                            //     'account_no' => $nuban,
                            //     'uploaded_balance' => $uploaded,
                            //     'actual_balance' => $actual
                            // ];
                        }
                    }

                    // Interest rate check
                    if ($interestRate === '' || !is_numeric($interestRate)) {
                        $missingInterest[] = [
                            'row' => $rowNum,
                            'account_no' => $acctNo,
                            'interest_rate' => $interestRate
                        ];
                    }

                    if (!empty($missing)) {
                        $missingRecords[] = [
                            'row' => $rowNum,
                            'missing_fields' => $missing
                        ];
                    }
                }

                fclose($handle);

                // If any validation issue found, return report view
                if (
                    count($missingRecords) > 0 ||
                    count($invalidAccounts) > 0 ||
                    count($invalidProducts) > 0 ||
                    count($invalidDates) > 0 ||
                    count($balanceMismatch) > 0 ||
                    count($missingInterest) > 0
                ) {
                    return view('partials.validation_result', [
                        'title' => 'Bulk Loans File Validation Result',
                        'missingRecords' => $missingRecords,
                        'invalidAccounts' => $invalidAccounts,
                        'invalidProducts' => $invalidProducts,
                        'invalidDates' => $invalidDates,
                        'balanceMismatch' => $balanceMismatch,
                        'missingInterest' => $missingInterest,
                        'otherIssues' => [],
                    ]);
                }

                // dd($filePath);

                //  All validations passed, dispatch background job
                ProcessMarkRepaymentLoansJob::dispatch(
                    $filePath,
                    auth()->user()->id,
                    auth()->user()->company_id
                );

                return back()->with('success', "Your CSV file is being processed. You will be notified when it's done.");
            } catch (\Throwable $e) {
                \Log::error('Bulk loan upload failed: ' . $e->getMessage(), [
                    'trace' => $e->getTraceAsString(),
                    'file' => $filePath ?? 'N/A'
                ]);
                return back()->withErrors(['csv_file' => 'An unexpected error occurred while processing the file.']);
            }
        }

        return view('loans.mark_loans_repayment_csv');
    }


    public function add_bulk_loan_schedule_csv(Request $request)
    {

        if ($request->isMethod('post')) {
            $request->validate([
                'csv_file' => 'required|file|mimes:csv,txt|max:20480', // allow bigger files
            ]);

            $filePath = app(FileUploadService::class)->tempStore($request->file('csv_file'));

            // Dispatch the job
            ProcessBulkLoanScheduleJob::dispatch($filePath, auth()->user());

            return back()->with('success', 'Your CSV file is being processed. You will be notified when it’s done.');
        }

        return view('loans.add_bulk_loan_schedule_csv');
    }

    public function add_bulk_fixed_deposit_csv(Request $request)
    {
        /*
        Account Name	Account Number	Nuban No	Branch	Amount	Duration	Savings Product	Maturation Date	Start Date	Interest Rate (%)	Interest Payment Type	Total Interest Payable	Total Interest Payable To Date	Total Interest Accrued	Account Officer	Roll Over Option
        */

        if ($request->isMethod('post')) {
            $request->validate([
                'csv_file' => 'required|file|mimes:csv,txt|max:20480',
                'post_journal' => 'required'
            ]);

            $filePath = app(FileUploadService::class)->tempStore($request->file('csv_file'));
            $isMigration = (string) $request->input('migration', 'no') === 'yes';
            $maxRows  = $isMigration ? 2000 : 50;

            if (($handle = fopen(storage_path('app/' . $filePath), 'r')) !== false) {
                $headers = fgetcsv($handle, 1000, ',');
                $rowCount = 0;
                while (fgetcsv($handle, 1000, ',')) {
                    $rowCount++;
                }
                fclose($handle);

                if ($rowCount > $maxRows) {
                    return view('partials.validation_result', [
                        'title'          => 'Bulk Fixed Deposits File Validation Result',
                        'otherIssues'    => ["File has $rowCount records. The maximum allowed is $maxRows. Please split your file and try again."],
                        'missingRecords' => [],
                        'invalidAccounts' => [],
                        'invalidDates'   => [],
                    ]);
                }

                // Reopen
                $handle = fopen(storage_path('app/' . $filePath), 'r');
                $headers = fgetcsv($handle, 1000, ',');

                $required = [
                    'Account Number',
                    'Amount',
                    'Duration',
                    'Maturation Date',
                    'Interest Rate (%)',
                    'Start Date',
                    'Interest Payment Type',
                    'NUBAN',
                    'Savings Product',
                    'Roll Over Option',
                    'Total Interest Payable',
                    'Total Interest Payable To Date',
                    'Total Interest Accrued',
                ];

                $missingRecords = [];
                $invalidAccounts = [];
                $invalidDates = [];
                $invalidRolloverOptions = [];
                $futureDates = [];
                $financialDate = business_date(auth()->user()->company_id);
                $rowNum = 1;

                $allowedRolloverOptions = [
                    'NO ROLLOVER, DROP INTEREST MONTHLY',
                    'NO ROLLOVER, PAY INTEREST UPFRONT',
                    'NO ROLLOVER, PAY INTEREST END OF CONTRACT',
                    'ROLL OVER PRINCIPAL AND INTEREST',
                    'ROLL OVER PRINCIPAL, DROP INTEREST MONTHLY',
                    'ROLL OVER PRINCIPAL, PAY INTEREST UPFRONT',
                    'ROLL OVER PRINCIPAL, PAY INTEREST END OF CONTRACT',
                ];

                // Preload all savings accounts with borrower_id
                $savingsAccounts = \App\Models\Savings::pluck('borrower_id', 'account_number')->toArray();

                // Map header positions
                $headerMap = [];
                foreach ($headers as $i => $header) {
                    $headerMap[trim($header)] = $i;
                }

                while (($data = fgetcsv($handle, 1000, ',')) !== false) {
                    $rowNum++;
                    $missing = [];

                    // Required fields
                    foreach ($required as $field) {
                        $idx = $headerMap[$field] ?? null;
                        if ($idx === null || !isset($data[$idx]) || trim((string) $data[$idx]) === '') {
                            $missing[] = $field;
                        }
                    }

                    //  Validate Account Number → Borrower
                    $acctIdx = $headerMap['NUBAN'] ?? null;
                    $acctNo  = $acctIdx !== null ? trim($data[$acctIdx] ?? '') : null;

                    if (!$acctNo || !isset($savingsAccounts[$acctNo]) || empty($savingsAccounts[$acctNo])) {
                        $invalidAccounts[] = [
                            'row'        => $rowNum,
                            'account_no' => $acctNo,
                        ];
                    }

                    // Define acceptable date formats once
                    $formats = [
                        // numeric dates (MOST IMPORTANT)
                        'm-d-Y',
                        'd-m-Y',
                        'd/m/Y',
                        'd-m-y',
                        'd/m/y',
                        'd-M-y',
                        'd-M-Y',
                        'd/M/y',
                        'd/M/Y',
                        'j-M-y',
                        'j-M-Y',
                        'd M y',
                        'd M Y'
                    ];

                    // --- Validate Start Date ---
                    $startIdx  = $headerMap['Start Date'] ?? null;
                    $startDate = $startIdx !== null ? trim($data[$startIdx]) : null;
                    $validStart = false;

                    if ($startDate) {
                        foreach ($formats as $format) {
                            $parsed = \DateTime::createFromFormat($format, $startDate);
                            if ($parsed && $parsed->format($format) === $startDate) {
                                $validStart = true;
                                $startDate = $parsed->format('Y-m-d');
                                break;
                            }
                        }
                    }

                    // --- Validate Maturation Date ---
                    $matIdx  = $headerMap['Maturation Date'] ?? null;
                    $matDate = $matIdx !== null ? trim($data[$matIdx]) : null;
                    $validMat = false;

                    if ($matDate) {
                        foreach ($formats as $format) {
                            $parsed = \DateTime::createFromFormat($format, $matDate);
                            if ($parsed && $parsed->format($format) === $matDate) {
                                $validMat = true;
                                $matDate = $parsed->format('Y-m-d');
                                break;
                            }
                        }
                    }

                    // --- Combined Validation Result ---
                    if (!$validMat || !$validStart) {
                        $invalidDates[] = [
                            'row'              => $rowNum,
                            'disbursement_date'       => $startDate,
                            'maturation_date'  => $matDate,
                        ];
                    }

                    // --- Reject start dates in the future ---
                    if ($validStart && $startDate > $financialDate) {
                        $futureDates[] = [
                            'row'        => $rowNum,
                            'start_date' => $startDate,
                            'financial_date' => $financialDate,
                        ];
                    }


                    // --- Validate Roll Over Option ---
                    $rolloverIdx = $headerMap['Roll Over Option'] ?? null;
                    $rolloverVal = $rolloverIdx !== null ? strtoupper(trim((string) ($data[$rolloverIdx] ?? ''))) : '';
                    if ($rolloverVal !== '' && !in_array($rolloverVal, $allowedRolloverOptions, true)) {
                        $invalidRolloverOptions[] = [
                            'row'   => $rowNum,
                            'value' => $data[$rolloverIdx] ?? '',
                        ];
                    }

                    if (!empty($missing)) {
                        $missingRecords[] = [
                            'row'            => $rowNum,
                            'missing_fields' => $missing,
                        ];
                    }
                }
                fclose($handle);


                if (
                    count($missingRecords) > 0 ||
                    count($invalidAccounts) > 0 ||
                    count($invalidDates) > 0 ||
                    count($invalidRolloverOptions) > 0 ||
                    count($futureDates) > 0
                ) {
                    return view('partials.validation_result', [
                        'title'                  => 'Bulk Fixed Deposits File Validation Result',
                        'missingRecords'         => $missingRecords,
                        'invalidAccounts'        => $invalidAccounts,
                        'invalidDates'           => $invalidDates,
                        'invalidRolloverOptions' => $invalidRolloverOptions,
                        'futureDates'            => $futureDates,
                        'otherIssues'            => [],
                    ]);
                }
            }
            if ($isMigration) {
                ProcessBulkFixedDepositJob::dispatch($filePath, auth()->user(), $request->post_journal, $request->migration);
                ProcessFixedDepositMigrate::dispatch(auth()->user()->company_id);
                return back()->with('success', 'Your CSV file is being processed. You will be notified when it’s done.');
            }

            $resultCacheKey = 'bulk_fd_sync_result_' . auth()->id() . '_' . Str::uuid();
            ProcessBulkFixedDepositJob::dispatchSync(
                $filePath,
                auth()->user(),
                $request->post_journal,
                $request->migration,
                $resultCacheKey,
                true
            );

            $summary = Cache::pull($resultCacheKey, []);
            $errorCount = (int) ($summary['error_count'] ?? 0);
            $successCount = (int) ($summary['success_count'] ?? 0);

            $redirect = redirect('/fixed-deposits/bulk_upload_csv')
                ->with('bulk_upload_result', $summary);

            if ($successCount > 0) {
                $redirect = $redirect->with('success', $summary['message'] ?? "Processed {$successCount} fixed deposit rows.");
            }

            if ($errorCount > 0) {
                $redirect = $redirect->withErrors([
                    'csv_file' => "Processed {$successCount} rows with {$errorCount} error(s). See details below."
                ]);
            }

            return $redirect;
        }

        return view('fixed_deposit.add_bulk_fixed_deposit_csv');
    }


    public function add_bulk_loans_csv_old_inefficient(Request $request)
    {
        if ($request->isMethod('post')) {
            // Validate the request payload
            $validatedData = $request->validate([
                'csv_file' => 'required|file|mimes:csv,txt|max:2048',
            ]);

            // Handle the uploaded file
            $filePath = app(FileUploadService::class)->tempStore($request->file('csv_file'));

            // Open the CSV file
            if (($handle = fopen(storage_path('app/' . $filePath), 'r')) !== false) {
                // Get the header row
                $headers = fgetcsv($handle, 1000, ',');

                // Initialize an array to hold loans and custom field values
                $loans = [];
                $customFieldValues = [];

                while (($data = fgetcsv($handle, 1000, ',')) !== false) {
                    $record = [];
                    foreach ($headers as $index => $header) {
                        $header = trim($header);

                        // Map headers to loan fields and custom fields
                        if ($header == 'Borrower Unique Number') {
                            $record['unique_number'] = $data[$index] ?? null;
                        } elseif ($header == 'Loan Account Number') {
                            $record['loan_number'] = $data[$index] ?? null;
                        } elseif ($header == 'Loan Product') {
                            $record['loan_product'] = $data[$index] ?? null;
                        } elseif ($header == 'Disbursed By') {
                            $record['disbursed_by'] = $data[$index] ?? null;
                        } elseif ($header == 'Principal Amount') {
                            $record['loan_amount'] = str_replace(',', '', $data[$index] ?? null);
                        } elseif ($header == 'Loan Release Date') {
                            $record['loan_release_date'] = $data[$index] ?? null;
                        } elseif ($header == 'Loan Interest') {
                            $record['loan_interest'] = $data[$index] ?? null;
                        } elseif ($header == 'Loan Interest Period') {
                            $record['loan_interest_period'] = $data[$index] ?? null;
                        } elseif ($header == 'Loan Duration') {
                            $record['loan_duration'] = $data[$index] ?? null;
                        } elseif ($header == 'Loan Duration Period') {
                            $record['loan_duration_period'] = $data[$index] ?? null;
                        } elseif ($header == 'Repayment Cycle') {
                            $record['repayment_cycle'] = $data[$index] ?? null;
                        } elseif ($header == 'Number of Repayments') {
                            $record['number_of_repayments'] = $data[$index] ?? null;
                        } elseif ($header == 'Description') {
                            $record['description'] = $data[$index] ?? null;
                        } else {
                            // Handle custom fields
                            $customFieldValues[] = [
                                'field_name' => $header,
                                'value' => $data[$index] ?? null,
                            ];
                        }
                    }

                    if ($record['unique_number'] == "" || $record['loan_amount'] == "") {
                        // Handle the error: invalid date format
                        return redirect()->back()->with('error', "Invalid Record!");
                    }


                    // Generate a unique application_id (e.g., 10001, 10002, ...)
                    $latestApplication = Loan::latest('application_id')->first();
                    $newApplicationId = $latestApplication ? $latestApplication->application_id + 1 : 10001;

                    $loanReleaseDate = $record['loan_release_date'];

                    // Convert to a valid database date format (yyyy-mm-dd)
                    $dateTime = DateTime::createFromFormat('d/m/Y', $loanReleaseDate);

                    if ($dateTime === false) {
                        // Handle the error: invalid date format
                        return redirect()->back()->with('error', "Invalid loan release date format: '{$loanReleaseDate}'. Please use dd/mm/yyyy.");
                    }

                    $formattedLoanReleaseDate = $dateTime->format('Y-m-d');
                    $interestRateDecimal = floatval($record['loan_interest']) / 100; // Convert percentage to decimal
                    $interestAmount = floatval($record['loan_amount']) * floatval($interestRateDecimal) * floatval($record['loan_duration']); //

                    $loan_product = LoanProduct::where('loan_product_name', $record['loan_product'])->value('id');
                    if (!$loan_product) {
                        return redirect()->back()->with('error', "Loan Product '{$record['loan_product']}' not found.");
                    }

                    $borrower = Borrower::where('unique_number', $record['unique_number'])->value('id');
                    if (!$borrower) {
                        return redirect()->back()->with('error', "Borrower with Unique Number '{$record['unique_number']}' not found.");
                    }

                    // $record['loan_number']
                    $loan_exist = Loan::where('loan_account_number', $record['loan_number'])->first();
                    if ($loan_exist) {
                        return redirect()->back()->with('error', "Loan Account Number '{$record['loan_number']}' already exists.");
                    }

                    // Create the loan record
                    $loan = new Loan();
                    $loan->application_id = $newApplicationId;
                    $loan->borrower_id = $borrower; // Get borrower ID using unique_number
                    $loan->loan_amount = $record['loan_amount'];
                    $loan->loan_release_date = $formattedLoanReleaseDate;
                    $loan->disbursed_by = $record['disbursed_by'];
                    $loan->interest_amount = $interestAmount; //investigate this, its saving wrong amount
                    $loan->loan_interest_rate =  $record['loan_interest'];
                    $loan->loan_interest_period =  $record['loan_interest_period'];
                    $loan->interest_type = 'percentage';  //Default to percentage for now
                    $loan->interest_method =  'flat_rate'; //Loan interest Method
                    $loan->loan_duration = $record['loan_duration'];
                    $loan->loan_duration_period = $record['loan_duration_period'];
                    $loan->repayment_cycle = $record['repayment_cycle'];
                    $loan->number_of_repayments = $record['number_of_repayments'];
                    $loan->description = $record['description'];
                    $loan->loan_product_id = $loan_product;
                    //generate loan account number using number of digits in the loan numbe
                    $loan->loan_account_number = $record['loan_number'] ?? $newApplicationId; // Generate loan account number
                    $myuser = auth()->user();
                    $loan->branch_id = auth()->user()->branch_id;
                    $loan->company_id = auth()->user()->company_id;
                    $loan->save();



                    $loans = $loan->toArray();
                    $loans['loan_principal_amount'] = $loan['loan_amount'];
                    $loans['loan_released_date'] = $loan['loan_release_date'];
                    $loans['loan_interest_method'] = $loan['interest_method']; //flat_rate
                    $loans['loan_interest_type'] = $loan['interest_type']; //Fixed or percentage
                    $loans['loan_interest'] = $loan['interest_amount'];
                    $loans['loan_interest_period'] = $loan['loan_interest_period'];
                    $loans['loan_duration'] = $loan['loan_duration'];
                    $loans['loan_duration_period'] = $loan['loan_duration_period'];
                    $loans['loan_payment_scheme_id'] = $loan['repayment_cycle'];
                    $loans['loan_num_of_repayments'] = $loan['number_of_repayments'];

                    // dd($loans);
                    // Save loan schedules if needed
                    $schedules = getRepaymentSchedule($loans);
                    $myuser = auth()->user();

                    // dd($schedules, $loans, $record);

                    foreach ($schedules['schedules'] as $schedule) {
                        Schedule::create([
                            "loan_id" => $loan->id,
                            "repayment_date" => $schedule["repayment_date"],
                            "due_amount" => round($schedule["due_amount"], 2),
                            "principal_balance" => round($schedule["principal_balance"], 2),
                            "interest_repayment" => round($schedule["interest_repayment"], 2),
                            "loan_amount" => round($schedule["loan_amount"], 2),
                            "branch_id" => auth()->user()->branch_id,
                            "company_id" => auth()->user()->company_id,
                        ]);
                    }

                    // Save custom field values
                    foreach ($customFieldValues as $fieldValue) {
                        $customFieldId = CustomField::where('field_name', $fieldValue['field_name'])->value('id');
                        if ($customFieldId) {
                            CustomFieldValue::create([
                                'custom_fields_id' => $customFieldId,
                                'user_id' => $loan->borrower_id, // Assuming borrower_id refers to user
                                'value' => $fieldValue['value']
                            ]);
                        }
                    }


                    // Track loan status history
                    LoanStatusHistory::create([
                        "loan_id" => $loan->id,
                        "branch_id" => auth()->user()->branch_id,
                        "company_id" => auth()->user()->company_id,
                    ]);
                }

                fclose($handle);

                return redirect('/loans/view_loans_branch')->with('success', 'CSV file uploaded and loans processed successfully.');
            }

            return redirect()->back()->with('error', 'Error uploading the CSV file.');
        }

        return view('loans.add_bulk_loans_csv');
    }



}
