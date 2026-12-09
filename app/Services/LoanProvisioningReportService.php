<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class LoanProvisioningReportService
{
    const CACHE_TTL = 86400; // 24 hours

    // Provision rates per classification bucket
    const RATES = [
        'Performing'   => 0.01,
        'Pass & Watch' => 0.05,
        'Sub Standard' => 0.20,
        'Doubtful'     => 0.50,
        'Lost'         => 1.00,
    ];

    public function getCacheKey(int $companyId): string
    {
        return "prov_report_computed_{$companyId}";
    }

    public function getCachedAt(int $companyId): ?string
    {
        return Cache::get("prov_report_cached_at_{$companyId}");
    }

    /**
     * Returns the full computed map: [loan_id => computed_fields].
     * Builds and caches if missing. Pass $forceRefresh to bust the cache.
     * Pass $persist = true to also write corrected schedule statuses and
     * days_past_due / provision_status / past_due_date back to the DB.
     */
    public function getComputedMap(int $companyId, bool $forceRefresh = false, bool $persist = true, ?array $loanIds = null): array
    {
        $key = $this->getCacheKey($companyId);
        $map = $this->buildComputedMap($companyId, $persist, $loanIds);
        return $map;

        if ($forceRefresh) {
            Cache::forget($key);
            Cache::forget("prov_report_cached_at_{$companyId}");
        }

        if (!Cache::has($key)) {
            $map = $this->buildComputedMap($companyId, $persist);
            Cache::put($key, $map, self::CACHE_TTL);
            Cache::put("prov_report_cached_at_{$companyId}", now()->toDateTimeString(), self::CACHE_TTL);
            return $map;
        }

        return Cache::get($key);
    }

    /**
     * Scans all active loans in chunks of 500, computing DPD and provision
     * status without touching the loans table or posting any GL entries.
     *
     * Uses paid_principal + paid_interest to infer completed instalments, then
     * delegates to DaysPastDueCalculator with an exclusion set — no object
     * cloning, no repayments table scan.
     */
    private function buildComputedMap(int $companyId, bool $persist = false, ?array $loanIds = null): array
    {
        //asAt business_date - 1
        $asAt = Carbon::parse(business_date($companyId) ?? now()->toDateString());
        $asAt = $asAt->subDay();
        $map  = [];

        // Chunk size kept at 500. Reduce to 200 if products have 60+ schedules
        // per loan (e.g. 5-year weekly) to stay well under PHP memory limits.
        $chunkSize = 500;

        DB::table('loans')
            ->where('company_id', $companyId)
            ->when($loanIds !== null, fn($q) => $q->whereIn('id', $loanIds))
            ->select(['id', 'paid_principal', 'paid_interest', 'past_due_interest', 'past_due_principal', 'principal_balance'])
            ->orderBy('id')
            ->chunkById($chunkSize, function ($loanRows) use ($asAt, $persist, &$map) {

                $loanIds = $loanRows->pluck('id')->all();

                $schedulesByLoan = DB::table('schedules')
                    ->whereIn('loan_id', $loanIds)
                    ->where('due_amount','>', 0)
                    ->select(['id', 'loan_id', 'repayment_date', 'status', 'due_amount'])
                    ->orderBy('repayment_date')
                    ->get()
                    ->groupBy('loan_id');

                // dd($schedulesByLoan);

                $chunkAllScheduleIds = $schedulesByLoan->flatten()->pluck('id')->all();
                $chunkCompletedIds   = [];
                $loanUpdateRows      = [];


                foreach ($loanRows as $loan) {
                    $schedules    = $schedulesByLoan->get($loan->id, collect());
                    $completedIds = $this->resolveCompletedScheduleIds($loan, $schedules, $asAt);
                    // dd($schedules, $completedIds);
                    $map[$loan->id] = $this->computeForLoan($schedules, $asAt, $completedIds);

                    if ($persist) {
                        $chunkCompletedIds = array_merge($chunkCompletedIds, $completedIds);

                        
                        $loanArrears = round((float) $loan->past_due_principal + (float) $loan->past_due_interest, 2);
                        $loanUpdateRows[]  = [
                            'id'                      => $loan->id,
                            'days_past_due'           => $map[$loan->id]['days_past_due'],
                            'provision_status'        => $map[$loan->id]['provision_status'],
                            'past_due_date'           => $map[$loan->id]['past_due_date'],
                            'loan_arrears'            => $loanArrears,
                            'total_outstanding_amount'=> round($loanArrears + (float) $loan->principal_balance, 2),
                        ];
                    }
                }

                // dd($loanUpdateRows);

                if ($persist && !empty($chunkAllScheduleIds)) {
                    // Reset all schedules in this chunk to pending
                    DB::table('schedules')
                        ->whereIn('id', $chunkAllScheduleIds)
                        ->update(['status' => 'pending']);

                        // dd($chunkCompletedIds,$loanUpdateRows);
                    // Mark inferred-completed schedules
                    DB::table('schedules')
                        ->whereIn('id', $chunkAllScheduleIds)
                        ->where(function ($q) use ($chunkCompletedIds) {
                            $q->whereIn('id', $chunkCompletedIds)
                              ->orWhere('due_amount', 0);
                        })
                        ->update(['status' => 'completed']);

                    // Bulk-update loan computed fields — one UPDATE per chunk, no INSERT risk
                    $ids                 = array_column($loanUpdateRows, 'id');
                    $whenDpd             = '';
                    $whenStatus          = '';
                    $whenDate            = '';
                    $whenArrears         = '';
                    $whenOutstanding     = '';
                    $bindingsDpd         = [];
                    $bindingsStatus      = [];
                    $bindingsDate        = [];
                    $bindingsArrears     = [];
                    $bindingsOutstanding = [];

                    // dd($loanUpdateRows);

                    foreach ($loanUpdateRows as $row) {
                        $id                   = (int) $row['id'];
                        $whenDpd             .= " WHEN {$id} THEN ?";
                        $whenStatus          .= " WHEN {$id} THEN ?";
                        $whenDate            .= " WHEN {$id} THEN ?";
                        $whenArrears         .= " WHEN {$id} THEN ?";
                        $whenOutstanding     .= " WHEN {$id} THEN ?";
                        $bindingsDpd[]        = $row['days_past_due'];
                        $bindingsStatus[]     = $row['provision_status'];
                        $bindingsDate[]       = $row['past_due_date'];
                        $bindingsArrears[]    = $row['loan_arrears'];
                        $bindingsOutstanding[]= $row['total_outstanding_amount'];
                    }

                    // Bindings must follow SQL column order: all dpd, status, date, arrears, outstanding
                    $bindings = array_merge($bindingsDpd, $bindingsStatus, $bindingsDate, $bindingsArrears, $bindingsOutstanding);
                    $inList   = implode(',', $ids);

                    DB::update("
                        UPDATE loans SET
                            days_past_due          = CASE id {$whenDpd} END,
                            provision_status       = CASE id {$whenStatus} END,
                            past_due_date          = CASE id {$whenDate} END,
                            loan_arrears           = CASE id {$whenArrears} END,
                            total_outstanding_amount = CASE id {$whenOutstanding} END
                        WHERE id IN ({$inList})
                    ", $bindings);
                }

                unset($schedulesByLoan);
            });

        return $map;
    }

    /**
     * Derives the set of schedule IDs that should be treated as completed for
     * DPD purposes, based on how much the borrower has actually paid.
     *
     * Returns an empty array (no overrides) when:
     *   - The instalment amount cannot be determined
     *   - No full instalments have been paid yet
     *   - The loan already carries live interest arrears (past_due_interest > 0),
     *     meaning the paid amount reflects partial/missed payments that should
     *     not mask pending schedules
     *
     * @return int[]
     */
    private function resolveCompletedScheduleIds(object $loan, \Illuminate\Support\Collection $schedules, Carbon $asAt): array
    {
        if ($schedules->isEmpty()) {
            return [];
        }

        // Guard: don't override when live interest arrears exist
        if ((float) $loan->past_due_interest > 0) {
            // return []; //doesnt matter, anything paid should be used to calculate the schedules to mark
        }

        $totalPaid = (float) $loan->paid_principal + (float) $loan->paid_interest;
        if ($totalPaid <= 0) {
            return [];
        }

        // Use median of non-zero due_amounts to guard against balloon/variable schedules
        $nonZeroAmounts = $schedules
            ->map(fn($s) => (float) $s->due_amount)
            ->filter(fn($a) => $a > 0)
            ->sort()
            ->values();

        if ($nonZeroAmounts->isEmpty()) {
            return [];
        }

        $mid            = (int) floor($nonZeroAmounts->count() / 2);
        $installmentAmt = $nonZeroAmounts->count() % 2 === 1
            ? $nonZeroAmounts[$mid]
            : ($nonZeroAmounts[$mid - 1] + $nonZeroAmounts[$mid]) / 2;

        if ($installmentAmt <= 0) {
            return [];
        }

        // Forward path: how many full installments have been paid
        $ratio            = $totalPaid / $installmentAmt;
        $installmentsPaid = ($ratio - floor($ratio)) >= 0.9999 ? (int) ceil($ratio) : (int) floor($ratio);

        
        if ($installmentsPaid <= 0) {
            return [];
        }

        // dd($schedules);
        // Schedules due on or before asAt (already sorted ascending by repayment_date)
        $dueSchedules = $schedules->filter(
            fn($s) => Carbon::parse($s->repayment_date)->lte($asAt)
        )->values();
        $dueCount = $dueSchedules->count();
       

        // Forward path capped at due count — a future schedule cannot be completed
        $completedFromPaid = min($installmentsPaid, $dueCount);

        // Backward path: derive pending count from actual arrears stored on the loan
        $pastDue = (float) $loan->past_due_principal + (float) $loan->past_due_interest;
        if ($pastDue > 0) {
            $pastDueRatio       = $pastDue / $installmentAmt;
            $pastDueFloor       = (int) floor($pastDueRatio);
            $pastDueFrac        = $pastDueRatio - $pastDueFloor;
            $pendingFromArrears = min(
                ($pastDueFloor >= 1 && $pastDueFrac < 0.0001)
                    ? $pastDueFloor              // e.g. 1.0000000001 → 1, not 2 (float artifact)
                    : (int) ceil($pastDueRatio), // e.g. 0.00000125 → 1, 1.68 → 2
                $dueCount
            );
            // dd($pastDue / $installmentAmt, $pendingFromArrears,  $dueCount);
            $completedFromArrears = max(0, $dueCount - $pendingFromArrears);
        } else {
            // No arrears — all due schedules are considered completed
            $completedFromArrears = $dueCount;
        }

        // When arrears exist or the two paths disagree, prefer the arrears-anchored count
        // because past_due_principal/interest reflects what the system has already accrued
        $useArrears    = $pastDue > 0 || ($completedFromPaid !== $completedFromArrears);
        $completedCount = $useArrears ? $completedFromArrears : $completedFromPaid;

        // dd($completedCount, $completedFromPaid, $completedFromArrears, $pastDue, $dueCount);

        //if past_due_principal is > 0, then we should consider the schedules as pending, even if the paid amount would suggest otherwise, because it means the borrower has not fully paid the principal due for past schedules
        // (handled above via completedFromArrears — the return [] guard is replaced)

        if ($completedCount <= 0) {
            return [];
        }

        // Schedules are pre-sorted ascending by repayment_date (see buildComputedMap query)
        // Take the first $completedCount due schedules; the remainder stay pending

        // dd($dueSchedules, $completedCount, $completedFromPaid, $completedFromArrears );
        return $dueSchedules
            ->take($completedCount)
            ->pluck('id')
            ->all();
    }

    /**
     * Computes all report fields for one loan.
     * No DB queries — operates purely on the pre-loaded collections.
     *
     * @param \Illuminate\Support\Collection $schedules  All schedules for this loan,
     *                                                    sorted ascending by repayment_date.
     * @param int[]                          $completedIds  IDs to treat as completed.
     */
    private function computeForLoan(
        \Illuminate\Support\Collection $schedules,
        Carbon $asAt,
        array $completedIds = []
    ): array {
        // Canonical DPD — completedIds exclusion avoids object cloning
        $dpd = DaysPastDueCalculator::calculate($schedules, $asAt, $completedIds);
        // dd($dpd);

        $completedLookup = !empty($completedIds) ? array_flip($completedIds) : [];

        // Last completed schedule (either by DB status or our in-memory override)
        $lastCompleted = $schedules
            ->filter(fn($s) => $s->status === 'completed' || isset($completedLookup[$s->id]))
            ->sortByDesc('repayment_date')
            ->first();

        // Next pending schedule that's still in the future and not overridden
        $nextPending = $schedules
            ->filter(
                fn($s) =>
                $s->status === 'pending'
                    && !isset($completedLookup[$s->id])
                    && Carbon::parse($s->repayment_date)->gt($asAt)
            )
            ->sortBy('repayment_date')
            ->first();

        return [
            'days_past_due'       => $dpd['days_past_due'],
            'provision_status'    => $dpd['provision_status'],
            'past_due_date'       => $dpd['past_due_date'],
            'last_repayment_date' => $lastCompleted?->repayment_date,
            'next_repayment_date' => $nextPending?->repayment_date,
            'last_payment_amount' => 0, // repayments table not loaded; kept for API compat
        ];
    }

    /**
     * Groups a computed map by provision_status, sums outstanding principal per
     * bucket, and applies the regulatory provision rates.
     *
     * This is the single source of truth used by both the report summary endpoint
     * and ProcessLoanProvisioningJob — no duplication.
     *
     * @param array $computedMap  [loan_id => computed_fields] from getComputedMap()
     * @param int   $companyId
     * @return array{
     *   groups: array,
     *   performing_sum: float,
     *   non_performing_sum: float,
     *   general_provision: float,
     *   specific_provision: float,
     * }
     */
    public function computeProvisionTotals(array $computedMap, int $companyId): array
    {
        $groups = [
            'Performing'   => ['count' => 0, 'value' => 0.0],
            'Pass & Watch' => ['count' => 0, 'value' => 0.0],
            'Sub Standard' => ['count' => 0, 'value' => 0.0],
            'Doubtful'     => ['count' => 0, 'value' => 0.0],
            'Lost'         => ['count' => 0, 'value' => 0.0],
        ];

        $loanIds = array_keys($computedMap);

        // One lightweight query — no joins
        $principals = DB::table('loans')
            ->where('company_id', $companyId)
            ->whereIn('id', $loanIds)
            ->pluck('total_outstanding_principal', 'id');

        foreach ($computedMap as $loanId => $computed) {
            $status = $computed['provision_status'] ?? 'Performing';
            if (!isset($groups[$status])) {
                $status = 'Performing';
            }
            $val = (float) ($principals[$loanId] ?? 0);
            $groups[$status]['count']++;
            $groups[$status]['value'] += $val;
        }

        $performingSum    = $groups['Performing']['value'];
        $totalValue       = array_sum(array_column($groups, 'value'));
        $nonPerformingSum = max(0.0, $totalValue - $performingSum);

        $generalProvision  = round(self::RATES['Performing'] * $performingSum, 2);
        $specificProvision = round(
            self::RATES['Pass & Watch'] * $groups['Pass & Watch']['value'] +
                self::RATES['Sub Standard'] * $groups['Sub Standard']['value'] +
                self::RATES['Doubtful']     * $groups['Doubtful']['value']     +
                self::RATES['Lost']         * $groups['Lost']['value'],
            2
        );

        return [
            'groups'            => $groups,
            'performing_sum'    => $performingSum,
            'non_performing_sum' => $nonPerformingSum,
            'general_provision' => $generalProvision,
            'specific_provision' => $specificProvision,
        ];
    }

    /** Blank computed row used as fallback when a loan_id is not in cache. */
    public function emptyComputed(): array
    {
        return [
            'days_past_due'       => 0,
            'provision_status'    => 'Performing',
            'past_due_date'       => null,
            'last_repayment_date' => null,
            'next_repayment_date' => null,
            'last_payment_amount' => 0,
        ];
    }

    /** Base query builder shared between DataTables and export. */
    public function baseQuery(int $companyId): \Illuminate\Database\Query\Builder
    {
        $primarySavings = DB::table('savings as s')
            ->select('s.borrower_id', DB::raw('MIN(s.id) as min_id'))
            ->groupBy('s.borrower_id');

        return DB::table('loans')
            ->join('borrowers', 'loans.borrower_id', '=', 'borrowers.id')
            ->leftJoin('branches', 'loans.branch_id', '=', 'branches.id')
            ->leftJoinSub($primarySavings, 'ps', 'loans.borrower_id', '=', 'ps.borrower_id')
            ->leftJoin('savings', 'savings.id', '=', 'ps.min_id')
            ->leftJoin('staffs', 'loans.loan_officer_id', '=', 'staffs.id')
            ->leftJoin('loan_products', 'loans.loan_product_id', '=', 'loan_products.id')
            ->select([
                'loans.id',
                'loans.loan_account_number as AccountNo',
                DB::raw("CONCAT(COALESCE(staffs.first_name,''),' ',COALESCE(staffs.last_name,'')) as AccountOfficer"),
                DB::raw("CONCAT(borrowers.first_name,' ',borrowers.last_name) as CustomerName"),
                'borrowers.gender',
                'branches.branch_name as Branch',
                'loans.loan_release_date as DisbursementDate',
                'loans.maturity_date as MaturationDate',
                'loan_products.loan_product_name as Product',
                'savings.account_number as LinkedAccountNo',
                'savings.available_balance as CustomerAccountBal',
                'loans.loan_amount as LoanAmount',
                'loans.principal_balance as PrincipalBal',
                'loans.total_outstanding_principal as TotalOutstandingPrincipal',
                'loans.past_due_principal',
                'loans.past_due_interest',
                'loans.total_outstanding_amount as TotalOutstandingAmount',
                'loans.loan_status_name as Status',
                'loans.repayment_cycle as RepaymentMode',
                'savings.nuban',
                'borrowers.bvn',
                'branches.id as BranchCode',
                'branches.state as Region',
            ])
            ->where('borrowers.company_id', $companyId);
    }
}
