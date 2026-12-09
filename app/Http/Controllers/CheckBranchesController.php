<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Borrower;
use App\Models\BusinessApplication;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * A full listing of every borrower, business and staff user with their company_id/branch_id,
 * for the same reason as /find-customer: staff lists are silently scoped to the logged-in
 * admin's own company, so a record in a different company/branch never shows up there even
 * though it exists. This page shows everything, unscoped, so a mismatch is visible at a glance
 * instead of guessing one record at a time. Optionally filter with ?company_id=<id> or
 * ?branch_id=<id>. Deliberately unauthenticated and read-only, same as /find-customer.
 */
class CheckBranchesController extends Controller
{
    private const LIMIT = 300;

    public function run(Request $request): View
    {
        $companyId = $request->query('company_id');
        $branchId = $request->query('branch_id');

        $companies = Company::withoutGlobalScopes()->get(['id', 'company_name'])->keyBy('id');
        $branches = Branch::withoutGlobalScopes()->get(['id', 'branch_name'])->keyBy('id');

        $borrowers = Borrower::withoutGlobalScopes()
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->orderByDesc('id')
            ->limit(self::LIMIT)
            ->get(['id', 'first_name', 'last_name', 'company_id', 'branch_id']);

        $businesses = BusinessApplication::withoutGlobalScopes()
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->orderByDesc('id')
            ->limit(self::LIMIT)
            ->get(['id', 'business_name', 'company_id', 'branch_id']);

        $users = User::withoutGlobalScopes()
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->orderByDesc('id')
            ->limit(self::LIMIT)
            ->get(['id', 'first_name', 'last_name', 'email', 'company_id', 'branch_id']);

        $decorate = fn ($row, string $label) => [
            'label' => $label,
            'id' => $row->id,
            'company_id' => $row->company_id,
            'company_name' => $companies->get($row->company_id)?->company_name,
            'branch_id' => $row->branch_id,
            'branch_name' => $branches->get($row->branch_id)?->branch_name,
        ];

        return view('check-branches', [
            'companyId' => $companyId,
            'branchId' => $branchId,
            'borrowers' => $borrowers->map(fn ($b) => $decorate($b, trim($b->first_name . ' ' . $b->last_name))),
            'businesses' => $businesses->map(fn ($b) => $decorate($b, $b->business_name)),
            'users' => $users->map(fn ($u) => $decorate($u, trim($u->first_name . ' ' . $u->last_name) . ' (' . $u->email . ')')),
            'limit' => self::LIMIT,
        ]);
    }
}
