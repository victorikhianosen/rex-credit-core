<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Loan;

class LoanMetricsDebugController extends Controller
{
    public function show(int $loanId)
    {
        $loan = Loan::with('schedules')->findOrFail($loanId);

        $pastDuePrincipal = (float) ($loan->past_due_principal ?? 0);
        $pastDueInterest  = (float) ($loan->past_due_interest  ?? 0);
        $arrears          = $pastDuePrincipal + $pastDueInterest;

        $instalment = (float) $loan->schedules()
            ->where('due_amount', '>', 0)
            ->orderBy('repayment_date')
            ->value('due_amount');

        $missedCount  = 0;
        $anchorDate   = null;
        $daysPastDue  = 0;

        if ($arrears > 0 && $instalment > 0) {
            $missedCount = (int) ceil($arrears / $instalment);

            $pastSchedules = $loan->schedules()
                ->whereDate('repayment_date', '<', now()->toDateString())
                ->orderBy('repayment_date', 'desc')
                ->get(['repayment_date']);

            $anchorIndex = min(max(0, $missedCount - 1), $pastSchedules->count() - 1);
            $anchor      = $pastSchedules->get($anchorIndex);

            if ($anchor) {
                $anchorDate  = $anchor->repayment_date;
                $daysPastDue = (int) now()->diffInDays($anchorDate, true);
            }
        }

        if ($arrears > 0 && $daysPastDue >= 1 && $daysPastDue <= 30) {
            $provisionStatus = 'Pass & Watch';
        } elseif ($daysPastDue >= 31 && $daysPastDue <= 60) {
            $provisionStatus = 'Sub Standard';
        } elseif ($daysPastDue >= 61 && $daysPastDue <= 90) {
            $provisionStatus = 'Doubtful';
        } elseif ($daysPastDue > 90) {
            $provisionStatus = 'Lost';
        } else {
            $provisionStatus = 'Performing';
        }

        return response()->json([
            'loan_id'              => $loan->id,
            'past_due_principal'   => round($pastDuePrincipal, 2),
            'past_due_interest'    => round($pastDueInterest, 2),
            'loan_arrears'         => round($arrears, 2),
            'monthly_instalment'   => round($instalment, 2),
            'missed_count'         => $missedCount,
            'last_repayment_date'  => $anchorDate,
            'days_past_due'        => $daysPastDue,
            'provision_status'     => $provisionStatus,
            'past_schedules'       => $loan->schedules()->whereDate('repayment_date', '<', now()->toDateString())->count(),
        ]);
    }
}
