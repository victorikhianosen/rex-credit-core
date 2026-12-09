<?php

namespace App\Http\Controllers;

use App\Models\Borrower;
use App\Models\BusinessApplication;
use App\Models\Loan;
use App\Models\LoanApplication;
use App\Models\Savings;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Moves every record under one company_id to another, across every table that carries its
 * own company_id column — a borrower's savings accounts and business records each have their
 * own company_id, so just fixing borrowers.company_id leaves them still invisible on the admin
 * side. Found via /check-branches: company_id 7 (no matching companies row) had borrowers,
 * while their savings/businesses live under RexCredit Ltd (1) — a bulk mismatch, not a one-off.
 *
 * Always previews first (default); only writes when ?apply=1 is passed. Deliberately
 * unauthenticated and idempotent — re-running after a successful apply just shows zero rows
 * left to move. Deliberately does NOT touch repayments/schedules: those are keyed to loan_id,
 * not company_id directly, and already follow their parent loan.
 */
class FixCompanyIdController extends Controller
{
    private const TABLES = [
        'borrowers' => Borrower::class,
        'savings' => Savings::class,
        'business_applications' => BusinessApplication::class,
        'loan_applications' => LoanApplication::class,
        'loans' => Loan::class,
        'users (staff)' => User::class,
    ];

    public function run(Request $request): View
    {
        $from = $request->query('from');
        $to = $request->query('to');
        $branchTo = $request->query('branch_to');
        $apply = (bool) $request->query('apply');

        if (! $from || ! $to) {
            abort(400, 'Pass ?from=<company_id>&to=<company_id> (add &branch_to=<branch_id> to also fix branch_id, and &apply=1 to actually move the rows).');
        }

        $results = [];
        foreach (self::TABLES as $label => $model) {
            $count = $model::withoutGlobalScopes()->where('company_id', $from)->count();

            $update = ['company_id' => $to];
            if ($branchTo !== null) {
                $update['branch_id'] = $branchTo;
            }

            if ($apply && $count > 0) {
                $model::withoutGlobalScopes()->where('company_id', $from)->update($update);
            }

            $results[] = ['label' => $label, 'count' => $count, 'moved' => $apply && $count > 0];
        }

        return view('fix-company-id', ['from' => $from, 'to' => $to, 'branchTo' => $branchTo, 'apply' => $apply, 'results' => $results]);
    }
}
