<?php

namespace App\Http\Controllers;

use App\Models\LoanProduct;
use App\Scopes\CompanyScope;
use App\Services\Portal\BusinessLoanService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * One-click, self-heal run that makes sure ONE company has a LoanProduct for each of the 3
 * portal business loan types (working_capital, invoice_discounting, contract_financing).
 * BusinessLoanService::product() matches a company's LoanProduct by slugifying
 * loan_product_name — if none slugs to the portal's type key, applicants get stuck with
 * "This loan is not open for applications yet" at the loan-type step, with no way for someone
 * without admin/DB access to fix it (the real config page, /add_loan_products, is gated behind
 * the loan_products_create permission). The portal itself only ever reads loan_product_name,
 * default_loan_interest and the product id (see BusinessLoanService::start()/quote()), so a
 * placeholder product is enough to unblock applications; admins can still tune the real terms
 * via /add_loan_products afterwards. Deliberately unauthenticated, same as /fix-gl-mapping and
 * /run-loanform. Scoped to a single ?company_id= (defaults to the logged-in user's own company)
 * rather than every company in the system — not every company necessarily offers these business
 * loan types, so this should never silently create products company-wide. Safe to run again: a
 * type the company already has is left alone.
 */
class FixLoanProductController extends Controller
{
    private const DEFAULT_RATE = 5.0;

    public function run(Request $request): View
    {
        $companyId = (int) ($request->query('company_id') ?: auth()->user()?->company_id);

        if (! $companyId) {
            abort(400, 'Pass ?company_id=<id>, or sign in first so I can use your own company.');
        }

        $results = $this->fixCompany($companyId);

        return view('fix-loan-product', ['companyId' => $companyId, 'results' => $results]);
    }

    /** @return array<array{company_id:int, loan_type:string, action:string}> */
    private function fixCompany(int $companyId): array
    {
        $products = LoanProduct::withoutGlobalScope(CompanyScope::class)->where('company_id', $companyId)->get();

        return collect(BusinessLoanService::TYPES)->keys()->map(function (string $type) use ($companyId, $products) {
            $exists = $products->contains(fn (LoanProduct $p) => Str::slug((string) $p->loan_product_name, '_') === $type);

            if ($exists) {
                return ['company_id' => $companyId, 'loan_type' => $type, 'action' => 'already exists'];
            }

            // company_id isn't in $fillable, so a plain ::create() silently drops it — set it explicitly.
            $product = new LoanProduct([
                'loan_product_name' => $type,
                'default_loan_interest' => self::DEFAULT_RATE,
            ]);
            $product->company_id = $companyId;
            $product->save();

            return ['company_id' => $companyId, 'loan_type' => $type, 'action' => 'created'];
        })->all();
    }
}
