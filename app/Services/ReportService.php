<?php

namespace App\Services;

use Carbon\Carbon;
use App\Models\Borrower;
use App\Models\Business;
use App\Models\BusinessApplication;
use App\Models\FixedDeposit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /**
     * Fetch report data based on type
     */
    public function fetchReportData(string $reportType, array $columns, array $filters, ?int $companyId = null): array
    {
        $companyId = $companyId ?? (auth()->check() ? auth()->user()->company_id : null);
        if (!$companyId) {
            \Log::warning('ReportService: missing company_id and auth user.');
        }
        switch ($reportType) {
            case 'individual_customers':
                return $this->buildIndividualCustomerReport($columns, $filters, $companyId);

            case 'business_customers':
                return $this->buildBusinessCustomerReport($columns, $filters, $companyId);

            case 'fixed_deposits':
                return $this->buildFixedDepositReport($columns, $filters, $companyId);

            case 'callover':
                // return $this->buildCalloverReport($columns, $filters);

            case 'icad':
                // return $this->buildICADReport($columns, $filters);

            default:
                return [
                    'rows' => collect(),
                    'columnLabels' => [],
                ];
        }
    }

    /**
     * Individual customer report from borrowers table
     */
    protected function buildIndividualCustomerReport(array $columns, array $filters, ?int $companyId = null): array
    {
        if (!$companyId) {
            return [
                'rows' => collect(),
                'columnLabels' => [],
            ];
        }
        $query = Borrower::query()
            ->where('company_id', $companyId);

        if (!empty($filters['from_date'])) {
            $query->whereDate('created_at', '>=', $filters['from_date']);
        }
        if (!empty($filters['to_date'])) {
            $query->whereDate('created_at', '<=', $filters['to_date']);
        }
        if (!empty($filters['group_id'])) {
            $query->where('group_id', $filters['group_id']);
        }
        if (!empty($filters['loan_product_id'])) {
            $query->whereHas('loans', function ($q) use ($filters) {
                $q->where('loan_product_id', $filters['loan_product_id']);
            });
        }

        $borrowers = $query->get();

        // Load custom fields for borrowers: [id => field_name]
        $customFields = DB::table('custom_fields')
            ->where('table_name', 'borrowers')
            ->where('company_id', $companyId)
            ->pluck('field_name', 'id');

        // Load all custom values in bulk
        $customValues = DB::table('custom_fields_value')
            ->whereIn('borrower_id', $borrowers->pluck('id'))
            ->get()
            ->groupBy('borrower_id');

        // Build rows
        $rows = $borrowers->map(function ($borrower) use ($customValues, $columns) {
            $row = [];

            foreach ($columns as $col) {
                if (isset($borrower->$col)) {
                    $row[$col] = $borrower->$col;
                } elseif (str_starts_with($col, 'custom_')) {
                    $fieldId = (int) str_replace('custom_', '', $col);

                    $customs = $customValues[$borrower->id] ?? collect();
                    $val = optional($customs->firstWhere('custom_fields_id', $fieldId))->value;

                    $row[$col] = $val;
                } else {
                    $row[$col] = null;
                }
            }

            return $row;
        });

        // Build column labels (normal + custom fields)
        $columnLabels = collect($columns)->mapWithKeys(function ($col) use ($customFields) {
            if (str_starts_with($col, 'custom_')) {
                $fieldId = (int) str_replace('custom_', '', $col);
                $label = $customFields[$fieldId] ?? "Custom {$fieldId}";
            } else {
                $label = ucfirst(str_replace('_', ' ', $col));
            }
            return [$col => $label];
        });

        // dd($columnLabels);
        // Return both rows + column labels
        return [
            'rows' => $rows,
            'columnLabels' => $columnLabels,
        ];
    }


    /**
     * Business customer report
     */
    protected function buildBusinessCustomerReport(array $columns, array $filters, ?int $companyId = null): array
    {
        if (!$companyId) {
            return [
                'columns' => $columns,
                'columnLabels' => [],
                'rows' => [],
            ];
        }
        $query = BusinessApplication::query()
            ->where('company_id', $companyId);

        // 🔎 Apply filters
        if (!empty($filters['from_date'])) {
            $query->whereDate('created_at', '>=', $filters['from_date']);
        }
        if (!empty($filters['to_date'])) {
            $query->whereDate('created_at', '<=', $filters['to_date']);
        }
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (!empty($filters['industry'])) {
            $query->where('industry', $filters['industry']);
        }

        $records = $query->get();

        // 🔎 Map only selected columns, return as array

        $rows = $records->map(function ($business) use ($columns) {
            $row = [];
            foreach ($columns as $col) {
                $row[$col] = $business->{$col} ?? null;
            }
            return $row;
        })->toArray();

        // Build columnLabels based only on selected columns
        $columnLabels = [];
        foreach ($columns as $col) {
            $columnLabels[$col] = ucfirst(str_replace('_', ' ', $col));
        }
        // dd($rows, $columns, $columnLabels);
        return [
            'columns'      => $columns,
            'columnLabels' => $columnLabels,
            'rows'         => $rows,
        ];
    }


    protected function buildFixedDepositReport(array $columns, array $filters, ?int $companyId = null): array
    {
        if (!$companyId) {
            return [
                'rows' => collect(),
                'columnLabels' => [],
            ];
        }
        $query = FixedDeposit::query()
            ->with(['borrower', 'accountOfficer'])
            ->where('owner','customer')
            ->fixedDepositsOnly()
            ->where('company_id', $companyId);

        // dd($query);

        // apply filters (e.g., date range, branch, status)
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (!empty($filters['branch_id'])) {
            $query->where('branch_id', $filters['branch_id']);
        }

        $records = $query->get();
        // dd($records, $columns);

        $rows = $records->map(function ($deposit) use ($columns) {
            // compute interest
            $principal   = $deposit->amount;
            $rate        = $deposit->interest_rate;
            $months      = $deposit->duration_days;

            $totalInterest = ($principal * $rate * ($months / 12)) / 100;

            $monthsElapsed = (int) now()->diffInMonths($deposit->start_date, true);
            $interestToDate = ($principal * $rate * ($monthsElapsed / 12)) / 100;

            $row = [];
            $borrower = Borrower::find($deposit->owner_id);

            foreach ($columns as $col) {
                switch ($col) {
                    case 'Account Name':
                        
                        $row[$col] = $borrower?->first_name .' '. $borrower?->last_name  ?? 'N/A';
                        break;
                    case 'Account No':
                        $row[$col] = $borrower?->savings?->account_nubmber ?? 'N/A';
                        break;
                    case 'Branch':
                        $row[$col] = $deposit->branch?->name ?? 'N/A';
                        break;
                    case 'Amount':
                        $row[$col] = number_format($principal, 2);
                        break;
                    case 'Tenure':
                        $row[$col] = $months . ' months';
                        break;
                    case 'Product':
                        $row[$col] = 'Fixed Deposit';
                        break;
                    case 'Maturation Date':
                        $row[$col] = optional($deposit->maturity_date)->format('Y-m-d');
                        break;
                    case 'Date Initiated':
                        $row[$col] = optional($deposit->start_date)->format('Y-m-d');
                        break;
                    case 'APY':
                        $row[$col] = $rate . '%';
                        break;
                    case 'Interest Payment Type':
                        $row[$col] = $deposit->product?->interest_payment_type ?? 'End of Tenure';
                        break;
                    case 'Total Interest Payable':
                        $row[$col] = number_format($totalInterest, 2);
                        break;
                    case 'Total Interest Payable To Date':
                        $row[$col] = number_format($interestToDate, 2);
                        break;
                    case 'Total Interest Accrued':
                        $row[$col] = $deposit->status === 'active' ? number_format($interestToDate, 2) : number_format($totalInterest, 2);
                        break;
                    case 'Account Officer':
                        $row[$col] = $deposit->accountOfficer?->name ?? 'N/A';
                        break;
                    default:
                        $row[$col] = $deposit->{$col} ?? null;
                }
            }
            return $row;
        })->toArray();

        dd($rows, $columns);
        return [
            'columnLabels' => $columns,
            'rows' => $rows,
        ];
    }


    // === Fixed deposit, Callover, ICAD reports will follow same structure ===
}
