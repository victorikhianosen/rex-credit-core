<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Borrower;
use App\Models\ChartOfAccount;
use App\Models\SavingsProductFee;
use Illuminate\Http\Request;

class PricingPlanController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $fees = SavingsProductFee::where(function ($q) use ($companyId) {
                $q->where('company_id', $companyId)
                  ->orWhereHas('savingsProduct', fn ($q2) => $q2->where('company_id', $companyId));
            })
            ->with(['savingsProduct', 'assignedBorrower'])
            ->orderByDesc('id')
            ->get();

        return view('admin.pricing_plans.index', array_merge(
            ['fees' => $fees, 'editing' => null],
            $this->formData($companyId)
        ));
    }

    public function edit(Request $request, int $id)
    {
        $companyId = auth()->user()->company_id;

        $fees = SavingsProductFee::where(function ($q) use ($companyId) {
                $q->where('company_id', $companyId)
                  ->orWhereHas('savingsProduct', fn ($q2) => $q2->where('company_id', $companyId));
            })
            ->with(['savingsProduct', 'assignedBorrower'])
            ->orderByDesc('id')
            ->get();

        $editing = $fees->firstWhere('id', $id);
        abort_if(! $editing, 404);

        if ($editing->assignable_type !== 'borrower') {
            return redirect()->route('admin.pricing_plans.index')
                ->withErrors(['target_id' => 'This is a product-level fee — manage it from the savings product\'s Fees page instead.']);
        }

        return view('admin.pricing_plans.index', array_merge(
            ['fees' => $fees, 'editing' => $editing],
            $this->formData($companyId)
        ));
    }

    public function store(Request $request)
    {
        $this->saveFee($request, null);

        return redirect()->route('admin.pricing_plans.index')->with('message', 'Pricing plan added successfully.');
    }

    public function update(Request $request, int $id)
    {
        $fee = SavingsProductFee::findOrFail($id);
        $this->saveFee($request, $fee);

        return redirect()->route('admin.pricing_plans.index')->with('message', 'Pricing plan updated.');
    }

    public function destroy(int $id)
    {
        SavingsProductFee::findOrFail($id)->delete();

        return redirect()->route('admin.pricing_plans.index')->with('message', 'Pricing plan deleted.');
    }

    public function toggle(int $id)
    {
        $fee = SavingsProductFee::findOrFail($id);
        $fee->update(['is_active' => ! $fee->is_active]);
        $status = $fee->is_active ? 'activated' : 'deactivated';

        return redirect()->route('admin.pricing_plans.index')->with('message', "Pricing plan {$status}.");
    }

    /** AJAX search for the borrower select2 — returns nothing until at least 3 characters are typed. */
    public function searchBorrowers(Request $request)
    {
        $term = trim((string) $request->query('q'));

        if (mb_strlen($term) < 3) {
            return response()->json([]);
        }

        $companyId = auth()->user()->company_id;

        $borrowers = Borrower::where('company_id', $companyId)
            ->where(function ($q) use ($term) {
                $q->where('first_name', 'like', "%{$term}%")
                  ->orWhere('last_name', 'like', "%{$term}%")
                  ->orWhere('unique_number', 'like', "%{$term}%")
                  ->orWhere('phone', 'like', "%{$term}%")
                  ->orWhereRaw("CONCAT(first_name, ' ', last_name) like ?", ["%{$term}%"]);
            })
            ->orderBy('first_name')
            ->limit(20)
            ->get(['id', 'first_name', 'last_name', 'unique_number']);

        return response()->json($borrowers->map(fn ($b) => [
            'id'   => $b->id,
            'text' => "{$b->first_name} {$b->last_name} ({$b->unique_number})",
        ]));
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function formData(int $companyId): array
    {
        return [
            'chartOfAccounts' => ChartOfAccount::where('company_id', $companyId)
                ->orderBy('name')
                ->get(),
        ];
    }

    private function saveFee(Request $request, ?SavingsProductFee $fee): void
    {
        $companyId = auth()->user()->company_id;

        $request->validate([
            'name'                    => 'required|string|max:255',
            'fee_type'                => 'required|in:flat,percentage',
            'fee_value'               => 'required|numeric|min:0',
            'cap_amount'              => 'nullable|numeric|min:0',
            'applies_to'              => 'required|string|max:100',
            'min_transaction_amount'  => 'nullable|numeric|min:0',
            'max_transaction_amount'  => 'nullable|numeric|min:0',
            'income_gl_id'            => 'nullable|integer|exists:chart_of_accounts,id',
            'caution_fee_mode'        => 'nullable|in:debit,lock',
            'lock_release_txn_count'  => 'nullable|integer|min:1',
            'is_active'               => 'nullable|boolean',
            'target_id'               => 'required|integer|exists:borrowers,id',
        ]);

        $isCautionFee = $request->applies_to === SavingsProductFee::CAUTION_FEE_TRIGGER;
        $cautionMode = SavingsProductFee::cautionModeFields($isCautionFee, $request->caution_fee_mode, $request->lock_release_txn_count);

        // Slugs are unique across the company — except the caution fee's
        // reserved slug, which every customer-specific caution fee shares and
        // is therefore only unique per customer.
        $slugQuery = fn ($s) => SavingsProductFee::where('company_id', $companyId)
            ->where('slug', $s)
            ->when($fee, fn ($q) => $q->where('id', '!=', $fee->id));
        $slug = SavingsProductFee::slugForSave(
            $request->name,
            $request->applies_to,
            $request->fee_type,
            $request->income_gl_id,
            fn ($s) => $slugQuery($s)
                ->when($s === SavingsProductFee::CAUTION_FEE_SLUG, fn ($q) => $q
                    ->where('assignable_type', 'borrower')
                    ->where('assignable_id', (int) $request->target_id))
                ->exists(),
            requiresIncomeGl: $cautionMode['caution_fee_mode'] === SavingsProductFee::CAUTION_MODE_DEBIT,
        );

        $data = [
            'company_id'             => $companyId,
            'name'                   => $request->name,
            'slug'                   => $slug,
            'fee_type'               => $request->fee_type,
            'fee_value'              => $request->fee_value,
            'cap_amount'             => $request->fee_type === 'percentage' ? ($request->cap_amount ?: null) : null,
            'applies_to'             => $request->applies_to,
            'min_transaction_amount' => $isCautionFee ? null : ($request->min_transaction_amount ?: null),
            'max_transaction_amount' => $isCautionFee ? null : ($request->max_transaction_amount ?: null),
            'income_gl_id'           => $request->income_gl_id ?: null,
            'is_active'              => $request->boolean('is_active', true),
        ] + $cautionMode;

        $data['assignable_type']    = 'borrower';
        $data['assignable_id']      = (int) $request->target_id;
        $data['savings_product_id'] = null;

        if ($fee) {
            $fee->update($data);
        } else {
            SavingsProductFee::create($data);
        }
    }
}
