<?php

namespace App\Http\Controllers;

use App\Models\BusinessApplication;
use App\Models\Savings;
use App\Models\SavingsSubAccount;
use App\Models\Terminal;
use App\Services\CautionFeeGate;
use App\Services\SavingsSubAccounts\SavingsSubAccountAdminService;
use App\Services\SavingsSubAccounts\TerminalLedgerReader;
use Illuminate\Http\Request;

class TerminalController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $search = trim($request->input('search', ''));

        $query = Terminal::with(['business', 'savings', 'subAccount']);

        if ($companyId) {
            $query->where('company_id', $companyId);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('serial_no', 'like', '%'.$search.'%')
                    ->orWhere('terminal_id', 'like', '%'.$search.'%')
                    ->orWhere('business_id', 'like', '%'.$search.'%')
                    ->orWhere('status', 'like', '%'.$search.'%')
                    ->orWhereHas('business', function ($businessQuery) use ($search) {
                        $businessQuery->where('business_name', 'like', '%'.$search.'%');
                    });
            });
        }

        $terminals = $query->orderBy('id', 'desc')->paginate(20)->withQueryString();

        return view('terminals.index', compact('terminals', 'search'));
    }

    public function create()
    {
        $businesses = BusinessApplication::orderBy('business_name')->get();

        return view('terminals.create', compact('businesses'));
    }

    public function store(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'serial_no' => 'required|string|max:255|unique:terminals,serial_no',
            'terminal_id' => 'nullable|string|max:255',
            'merchant_id' => 'nullable|string|max:255',
            'terminal_app_version' => 'nullable|string|max:255',
            'base_app_version' => 'nullable|string|max:255',
            'terminal_model' => 'nullable|string|max:255',
            'status' => 'nullable|string|max:255',
            'geo_location' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255',
            'business_id' => 'nullable|integer',
            'webhook_url' => 'nullable|string|max:255',
            'tipping_enabled' => 'sometimes|boolean',
            'invoice_enabled' => 'sometimes|boolean',
        ]);

        $assignment = $this->resolveBusinessAssignment($validated['business_id'] ?? null, null, $request, $validated['serial_no']);
        if ($assignment['error']) {
            return back()->withInput()->withErrors(['business_id' => $assignment['message']]);
        }

        Terminal::create(array_merge($validated, [
            'company_id' => $companyId,
            'business_id' => $assignment['business_id'],
            'borrower_id' => $assignment['borrower_id'],
            'savings_id' => $assignment['savings_id'],
            'savings_account_number' => $assignment['savings_account_number'],
            'tipping_enabled' => $request->boolean('tipping_enabled'),
            'invoice_enabled' => $request->boolean('invoice_enabled'),
            // status is nullable in validation (blank = "use the default" from
            // the form's point of view) but NOT NULL in the DB — an explicit
            // NULL in the insert overrides the column's own default, so it must
            // be filled in here rather than left to the schema. ?? (not ?:) —
            // the key may be entirely absent from $validated, not just null.
            'status' => ($validated['status'] ?? null) ?: 'active',
        ]));

        return redirect('/terminals')->with('success', 'Terminal created successfully.'.$assignment['notice']);
    }

    public function show(Terminal $terminal)
    {
        $this->ensureCompanyAccess($terminal);
        $terminal->load(['business', 'savings']);

        return view('terminals.show', compact('terminal'));
    }

    public function edit(Terminal $terminal)
    {
        $this->ensureCompanyAccess($terminal);
        $businesses = BusinessApplication::orderBy('business_name')->get();

        return view('terminals.edit', compact('terminal', 'businesses'));
    }

    public function update(Request $request, Terminal $terminal)
    {
        $this->ensureCompanyAccess($terminal);

        $validated = $request->validate([
            'serial_no' => 'required|string|max:255|unique:terminals,serial_no,'.$terminal->id,
            'terminal_id' => 'nullable|string|max:255',
            'merchant_id' => 'nullable|string|max:255',
            'terminal_app_version' => 'nullable|string|max:255',
            'base_app_version' => 'nullable|string|max:255',
            'terminal_model' => 'nullable|string|max:255',
            'status' => 'required|string|max:255',
            'geo_location' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255',
            'business_id' => 'nullable|integer',
            'webhook_url' => 'nullable|string|max:255',
            'tipping_enabled' => 'sometimes|boolean',
            'invoice_enabled' => 'sometimes|boolean',
        ]);

        $assignment = $this->resolveBusinessAssignment($validated['business_id'] ?? null, $terminal->business_id, $request, $validated['serial_no']);
        if ($assignment['error']) {
            return back()->withInput()->withErrors(['business_id' => $assignment['message']]);
        }

        $terminal->fill(array_merge($validated, [
            'business_id' => $assignment['business_id'],
            'borrower_id' => $assignment['borrower_id'],
            'savings_id' => $assignment['savings_id'],
            'savings_account_number' => $assignment['savings_account_number'],
            'tipping_enabled' => $request->boolean('tipping_enabled'),
            'invoice_enabled' => $request->boolean('invoice_enabled'),
        ]));
        $terminal->save();

        return redirect('/terminals/'.$terminal->id)->with('success', 'Terminal updated successfully.'.$assignment['notice']);
    }

    public function destroy(Terminal $terminal)
    {
        $this->ensureCompanyAccess($terminal);
        $terminal->delete();

        return redirect('/terminals')->with('success', 'Terminal deleted successfully.');
    }

    public function assign()
    {
        $companyId = auth()->user()->company_id;
        $terminals = Terminal::where('company_id', $companyId)->orderBy('serial_no')->get();
        $businesses = BusinessApplication::whereNotNull('business_name')
            ->where('business_name', '!=', '')
            ->orderBy('business_name')
            ->get();

        return view('terminals.assign', compact('terminals', 'businesses'));
    }

    public function assignStore(Request $request, SavingsSubAccountAdminService $adminService)
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'terminal_id' => 'required|integer|exists:terminals,id',
            'business_id' => 'required|integer',
        ]);

        $terminal = Terminal::where('company_id', $companyId)->findOrFail($validated['terminal_id']);
        $assignment = $this->resolveBusinessAssignment($validated['business_id'], $terminal->business_id, $request, $terminal->serial_no);
        if ($assignment['error']) {
            return back()->withInput()->withErrors(['business_id' => $assignment['message']]);
        }

        $terminal->business_id = $assignment['business_id'];
        $terminal->borrower_id = $assignment['borrower_id'];
        $terminal->savings_id = $assignment['savings_id'];
        $terminal->savings_account_number = $assignment['savings_account_number'];
        // `status` stays the operational state (Active/Pending/Inactive); only the
        // allocation state moves to deployed.
        $terminal->forceFill(['allocated_status' => 'deployed']);
        $terminal->save();

        // Everything the terminal needs to take payments: its own savings
        // sub-account under the business's parent savings. The caution fee may
        // already have been settled above, so a failure here keeps the
        // assignment and sends staff to the sub-accounts page to finish it.
        $parent = Savings::find($assignment['savings_id']);
        $business = BusinessApplication::find($assignment['business_id']);
        try {
            $subAccount = $adminService->ensureForTerminal(
                $parent,
                $terminal,
                trim(($business->business_name ?: 'Merchant').' — '.$terminal->serial_no),
            );
        } catch (\Throwable $e) {
            report($e);
            $reason = $e->getMessage() === 'SEQUENCE_CURSOR_INSIDE_LEGACY_RANGE'
                ? 'the sub-account number sequence is not ready'
                : 'an unexpected error occurred';

            return redirect()->route('terminals.sub-accounts', $terminal)->withErrors([
                'account_name' => 'Terminal assigned to '.$business->business_name.', but its savings sub-account could not be created ('.$reason.'). Create or attach one below.'.$assignment['notice'],
            ]);
        }

        return redirect('/terminals')->with('success', 'Terminal assigned successfully. Savings sub-account '.$subAccount->account_number.' is ready.'.$assignment['notice']);
    }

    public function transactions(Request $request, ?Terminal $terminal = null)
    {
        $companyId = auth()->user()->company_id;
        $search = trim($request->input('search', ''));
        $reader = app(TerminalLedgerReader::class);

        $selectedTerminalId = $terminal?->id ?? $request->input('terminal_id');
        $terminals = Terminal::where('company_id', $companyId)->orderBy('serial_no')->get();

        $terminal = null;
        $totals = null;
        if ($selectedTerminalId) {
            $terminal = Terminal::where('company_id', $companyId)->findOrFail($selectedTerminalId);
            $totals = $reader->terminalTotals($terminal);
        }

        // Single ledger: savings_transactions tagged with this terminal (or every
        // company terminal when none is selected).
        $query = $reader->transactionsQuery($terminal, $terminals);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('reference', 'like', '%'.$search.'%')
                    ->orWhere('transaction_description', 'like', '%'.$search.'%')
                    ->orWhere('category', 'like', '%'.$search.'%')
                    ->orWhere('serial_no', 'like', '%'.$search.'%')
                    ->orWhere('sub_account_number', 'like', '%'.$search.'%');
            });
        }

        $transactions = $query->orderBy('id', 'desc')->paginate(20)->withQueryString();

        return view('terminals.transactions', [
            'transactions' => $transactions,
            'search' => $search,
            'terminals' => $terminals,
            'selectedTerminalId' => $selectedTerminalId,
            'totals' => $totals,
        ]);
    }

    /**
     * Terminal-centric savings sub-account management — the same lifecycle as
     * the Business > Savings page, but reachable straight from a terminal so a
     * terminal created independently (no merchant yet) can be wired up in one
     * place once it's linked to a business.
     */
    public function subAccounts(Terminal $terminal)
    {
        $this->ensureCompanyAccess($terminal);
        $terminal->load(['business', 'savings', 'subAccount']);

        $parent = $terminal->business_id
            ? Savings::where('business_id', $terminal->business_id)->where('account_type', 'business')->first()
            : null;

        // Unassigned sub-accounts of this terminal's business that could be
        // attached instead of minting a new one.
        $available = $terminal->business_id
            ? SavingsSubAccount::where('business_id', $terminal->business_id)
                ->whereNull('terminal_id')
                ->orderByDesc('created_at')
                ->get()
            : collect();

        // Derived from the single ledger — savings_sub_accounts.total_received is
        // no longer maintained.
        $subAccountReceived = $terminal->subAccount
            ? app(TerminalLedgerReader::class)->subAccountTotal($terminal->subAccount)
            : 0.0;

        return view('terminals.sub-accounts', compact('terminal', 'parent', 'available', 'subAccountReceived'));
    }

    /** Mint a fresh sub-account under the terminal's business parent savings and assign it. */
    public function subAccountStore(Request $request, Terminal $terminal, SavingsSubAccountAdminService $adminService)
    {
        $this->ensureCompanyAccess($terminal);

        $validated = $request->validate([
            'account_name' => 'required|string|max:191',
            'label' => 'nullable|string|max:191',
        ]);

        if (! $terminal->business_id) {
            return back()->withErrors(['account_name' => 'Link this terminal to a business first — a sub-account needs a parent savings account.']);
        }

        if (SavingsSubAccount::where('terminal_id', $terminal->id)->exists()) {
            return back()->withErrors(['account_name' => 'This terminal already has a savings sub-account. Detach it first.']);
        }

        $parent = Savings::where('business_id', $terminal->business_id)->where('account_type', 'business')->first();
        if (! $parent) {
            return back()->withErrors(['account_name' => 'This terminal\'s business has no savings account provisioned yet.']);
        }

        $account = $adminService->createUnassignedSubAccount($parent, [
            'account_name' => $validated['account_name'],
            'label' => $validated['label'] ?? null,
        ]);

        try {
            $adminService->assignToTerminal($account, $terminal);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['account_name' => 'Sub-account created but could not be assigned: '.$e->getMessage()]);
        }

        return redirect()->route('terminals.sub-accounts', $terminal)
            ->with('success', "Savings sub-account {$account->account_number} created and assigned to this terminal.");
    }

    /** Attach an already-existing, currently-unassigned sub-account of the same business. */
    public function subAccountAttach(Request $request, Terminal $terminal, SavingsSubAccountAdminService $adminService)
    {
        $this->ensureCompanyAccess($terminal);

        $validated = $request->validate([
            'sub_account_id' => 'required|integer|exists:savings_sub_accounts,id',
        ]);

        $account = SavingsSubAccount::find($validated['sub_account_id']);

        if ($terminal->business_id && $account->business_id && (int) $account->business_id !== (int) $terminal->business_id) {
            return back()->withErrors(['sub_account_id' => 'That sub-account belongs to a different business.']);
        }

        if ($account->terminal_id && (int) $account->terminal_id !== (int) $terminal->id) {
            return back()->withErrors(['sub_account_id' => "That sub-account is already assigned to terminal #{$account->terminal_id}. Detach it there first."]);
        }

        if (SavingsSubAccount::where('terminal_id', $terminal->id)->where('id', '!=', $account->id)->exists()) {
            return back()->withErrors(['sub_account_id' => 'This terminal already has a different sub-account. Detach it first.']);
        }

        try {
            $adminService->assignToTerminal($account, $terminal);
        } catch (\RuntimeException $e) {
            $msg = $e->getMessage() === 'TERMINAL_BUSINESS_MISMATCH'
                ? 'That sub-account belongs to a different business.'
                : 'This terminal was just assigned a different sub-account. Refresh and try again.';

            return back()->withErrors(['sub_account_id' => $msg]);
        }

        return redirect()->route('terminals.sub-accounts', $terminal)
            ->with('success', "Savings sub-account {$account->account_number} assigned to this terminal.");
    }

    /** Unlink whatever sub-account is currently on this terminal (keeps its parent + history). */
    public function subAccountDetach(Request $request, Terminal $terminal, SavingsSubAccountAdminService $adminService)
    {
        $this->ensureCompanyAccess($terminal);

        $account = SavingsSubAccount::where('terminal_id', $terminal->id)->first();
        if (! $account) {
            return back()->with('success', 'This terminal has no sub-account to detach.');
        }

        $adminService->detachFromTerminal($account);

        return redirect()->route('terminals.sub-accounts', $terminal)
            ->with('success', "Savings sub-account {$account->account_number} detached. It can now be assigned to another terminal in the same business.");
    }

    /**
     * Resolves the business a terminal is being put on and, when that is a
     * new assignment, settles the merchant's caution fee first (which may
     * debit it). Call only once the rest of the request has validated.
     *
     * @param  int|null  $currentBusinessId  the business the terminal is already on, if any —
     *                                       keeping it there is not a new assignment
     */
    private function resolveBusinessAssignment(?int $businessId, ?int $currentBusinessId = null, ?Request $request = null, ?string $terminalTag = null): array
    {
        if (! $businessId) {
            return [
                'error' => false,
                'notice' => '',
                'business_id' => null,
                'borrower_id' => null,
                'savings_id' => null,
                'savings_account_number' => null,
            ];
        }

        $business = BusinessApplication::find($businessId);
        if (! $business) {
            return [
                'error' => true,
                'message' => 'Business not found.',
            ];
        }

        $savings = Savings::where('business_id', $businessId)
            ->where('account_type', 'business')
            ->first();

        if (! $savings) {
            return [
                'error' => true,
                'message' => 'Business savings account not found.',
            ];
        }

        // Caution fee gate: putting a terminal on a business it isn't already
        // on needs the fee paid or waived. A funded, outstanding fee is
        // debited here once staff tick the confirmation.
        $notice = '';
        if ((int) $business->id !== (int) $currentBusinessId) {
            $caution = app(CautionFeeGate::class)->settle(
                $business,
                $savings,
                $terminalTag,
                (bool) $request?->boolean(CautionFeeGate::CONFIRM_FIELD),
            );

            if (! $caution['ok']) {
                return [
                    'error' => true,
                    'message' => $caution['message'],
                ];
            }

            if ($caution['charged']) {
                $notice = ' Caution fee of ₦'.number_format($caution['amount'], 2).' was debited from account '.$savings->account_number.'.';
            } elseif ($caution['locked']) {
                $notice = ' Caution fee of ₦'.number_format($caution['amount'], 2).' is locked in account '.$savings->account_number
                    .' until the merchant has made '.$caution['release_txn_count'].' transactions.';
            }
        }

        return [
            'error' => false,
            'notice' => $notice,
            'business_id' => $business->id,
            'borrower_id' => $business->borrower_id,
            'savings_id' => $savings->id,
            'savings_account_number' => $savings->account_number,
        ];
    }

    private function ensureCompanyAccess(Terminal $terminal): void
    {
        $companyId = auth()->user()->company_id;
        if ($companyId && $terminal->company_id && (int) $terminal->company_id !== (int) $companyId) {
            abort(404);
        }
    }
}
