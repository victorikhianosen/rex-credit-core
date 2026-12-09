<?php

namespace App\Http\Controllers;

use App\Models\Borrower;
use App\Models\BusinessApplication;
use App\Models\Company;
use App\Models\Savings;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * "I can't see this customer on the admin dashboard" is almost always a company/branch scope
 * mismatch: every staff list (e.g. SavingsController::view_savings_branch) is silently scoped
 * to the logged-in admin's own company_id via CompanyScope, with no cross-company visibility,
 * even for a Super Admin. This page looks a customer up by account number, phone, email or
 * name WITHOUT that scope, and shows which company/branch they (and any business they own)
 * actually belong to, so staff know which company to switch into rather than assuming the
 * record doesn't exist. Deliberately unauthenticated, same as /fix-gl-mapping and /run-loanform
 * — read-only, no money or state is touched here.
 */
class FindCustomerController extends Controller
{
    public function run(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $results = [];

        if ($q !== '') {
            $savingsRows = Savings::withoutGlobalScopes()
                ->where('account_number', $q)
                ->orWhere('account_name', 'like', "%{$q}%")
                ->limit(20)
                ->get();

            $borrowerIds = $savingsRows->pluck('borrower_id')->filter()->unique();
            $businessIds = $savingsRows->pluck('business_id')->filter()->unique();

            $borrowersByPhoneEmailName = Borrower::withoutGlobalScopes()
                ->where('phone', $q)
                ->orWhere('email', $q)
                ->orWhere('first_name', 'like', "%{$q}%")
                ->orWhere('last_name', 'like', "%{$q}%")
                ->limit(20)
                ->get();

            $borrowerIds = $borrowerIds->merge($borrowersByPhoneEmailName->pluck('id'))->unique();

            $borrowers = Borrower::withoutGlobalScopes()->whereIn('id', $borrowerIds)->get()->keyBy('id');
            $businesses = BusinessApplication::withoutGlobalScopes()->whereIn('id', $businessIds)->get()->keyBy('id');
            $companies = Company::withoutGlobalScopes()->whereIn('id',
                $borrowers->pluck('company_id')->merge($businesses->pluck('company_id'))->merge($savingsRows->pluck('company_id'))->filter()->unique()
            )->get()->keyBy('id');

            foreach ($borrowers as $borrower) {
                $results[] = [
                    'type' => 'borrower',
                    'label' => trim($borrower->first_name . ' ' . $borrower->last_name),
                    'id' => $borrower->id,
                    'company_id' => $borrower->company_id,
                    'company_name' => $companies->get($borrower->company_id)?->company_name,
                    'branch_id' => $borrower->branch_id,
                ];
            }

            foreach ($savingsRows as $savings) {
                $results[] = [
                    'type' => 'savings',
                    'label' => ($savings->account_name ?: '—') . ' · ' . $savings->account_number,
                    'id' => $savings->id,
                    'company_id' => $savings->company_id,
                    'company_name' => $companies->get($savings->company_id)?->company_name,
                    'branch_id' => $savings->branch_id,
                ];
            }

            foreach ($businesses as $business) {
                $results[] = [
                    'type' => 'business',
                    'label' => $business->business_name,
                    'id' => $business->id,
                    'company_id' => $business->company_id,
                    'company_name' => $companies->get($business->company_id)?->company_name,
                    'branch_id' => $business->branch_id ?? null,
                ];
            }
        }

        return view('find-customer', ['q' => $q, 'results' => $results]);
    }
}
