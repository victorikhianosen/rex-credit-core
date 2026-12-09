<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AccountNumberSequence;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccountNumberSequenceController extends Controller
{
    public function index(Request $request)
    {
        $sequences = AccountNumberSequence::with('company')->orderBy('slug')->get();
        $companies = Company::orderBy('company_name')->get(['id', 'company_name']);
        $editing   = $request->has('edit')
            ? $sequences->firstWhere('id', (int) $request->edit)
            : null;
        $creating  = ! $editing && $request->boolean('create');

        return view('admin.account_number_sequences.index', compact(
            'sequences', 'companies', 'editing', 'creating'
        ));
    }

    public function store(Request $request)
    {
        $this->normalizeCompanyId($request);
        $request->merge(['slug' => strtolower((string) $request->input('slug'))]);

        $companyId = $request->filled('company_id') ? (int) $request->input('company_id') : null;

        try {
            $validated = $request->validate(array_merge($this->sharedRules(), [
                'slug' => [
                    'required',
                    'string',
                    'max:64',
                    'alpha_dash',
                    Rule::unique('account_number_sequences', 'slug')->where(
                        fn ($q) => $companyId === null
                            ? $q->whereNull('company_id')
                            : $q->where('company_id', $companyId)
                    ),
                ],
                'company_id' => 'nullable|integer|exists:companies,id',
            ]));
        } catch (ValidationException $e) {
            throw $e->redirectTo(route('admin.account_number_sequences.index', ['create' => 1]));
        }

        $validated['slug']       = strtolower($validated['slug']);
        $validated['is_active']  = $request->boolean('is_active');
        $validated['company_id'] = $companyId;

        $sequence = AccountNumberSequence::create($validated);

        return redirect()->route('admin.account_number_sequences.index')
            ->with('message', "Sequence '{$sequence->slug}' created successfully.");
    }

    public function update(Request $request, AccountNumberSequence $sequence)
    {
        $this->normalizeCompanyId($request);
        $request->merge(['slug' => $sequence->slug]);

        $companyId = $request->filled('company_id') ? (int) $request->input('company_id') : null;
        $validated = $request->validate(array_merge($this->sharedRules(), [
            'slug' => [
                Rule::unique('account_number_sequences', 'slug')
                    ->where(fn ($q) => $companyId === null
                        ? $q->whereNull('company_id')
                        : $q->where('company_id', $companyId))
                    ->ignore($sequence->id),
            ],
            'company_id' => 'nullable|integer|exists:companies,id',
        ]));

        $validated['is_active'] = $request->boolean('is_active');
        $validated['company_id'] = $companyId;

        $sequence->update($validated);

        return redirect()->route('admin.account_number_sequences.index')
            ->with('message', "Sequence '{$sequence->slug}' updated successfully.");
    }

    public function resetMinted(AccountNumberSequence $sequence)
    {
        $sequence->update(['last_minted' => null]);

        return redirect()->route('admin.account_number_sequences.index')
            ->with('message', "Sequence '{$sequence->slug}' counter reset — next mint starts from range_start.");
    }

    private function sharedRules(): array
    {
        return [
            'label'       => 'required|string|max:191',
            'range_start' => 'required|integer|min:0',
            'range_end'   => 'required|integer|gt:range_start',
            'pad_to'      => 'required|integer|min:1|max:20',
            'is_active'   => 'boolean',
            'description' => 'nullable|string|max:1000',
        ];
    }

    private function normalizeCompanyId(Request $request): void
    {
        if (! $request->filled('company_id')) {
            $request->merge(['company_id' => null]);
        }
    }
}
