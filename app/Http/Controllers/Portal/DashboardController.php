<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\LoanApplication;
use App\Models\Savings;
use App\Models\SavingsTransaction;
use App\Services\Portal\PortalAccountService;
use App\Services\Portal\TierService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(PortalAccountService $accounts, TierService $tiers): View
    {
        $borrower = auth()->user();

        // Someone who registered while BaaS was down gets their wallet on the next visit.
        $savings = $accounts->savingsFor($borrower);
        if (! $savings && $borrower->origin === 'portal') {
            $savings = $accounts->ensureAccount($borrower)['savings'];
        }

        // Personal wallet plus every business account the borrower has opened, for the account switcher.
        $accountsList = Savings::where('borrower_id', $borrower->id)->with('business')->get();

        $allSavingsIds = $accountsList->pluck('id')->all();

        $recentTransactions = $allSavingsIds
            ? SavingsTransaction::whereIn('savings_id', $allSavingsIds)
                ->latest('transaction_date')
                ->latest('id')
                ->limit(8)
                ->get()
            : collect();

        // The header's business switcher picks which account "Total Credit"/"Total Debit" are
        // scoped to (session) — it must be a real sum over all of that account's transactions,
        // not derived from the capped 8-row $recentTransactions list above.
        $viewingBusinessId = session('portal.viewing_business_id');
        $viewingAccount = $viewingBusinessId
            ? ($accountsList->firstWhere('business_id', $viewingBusinessId) ?? $savings)
            : $savings;

        $totals = $viewingAccount
            ? SavingsTransaction::where('savings_id', $viewingAccount->id)
                ->selectRaw('COALESCE(SUM(credit), 0) as total_credit, COALESCE(SUM(debit), 0) as total_debit')
                ->first()
            : null;

        return view('portal.dashboard', [
            'borrower' => $borrower,
            'savings' => $savings,
            'accountsList' => $accountsList,
            'recentTransactions' => $recentTransactions,
            'viewingAccount' => $viewingAccount,
            'totalCredit' => (float) ($totals->total_credit ?? 0),
            'totalDebit' => (float) ($totals->total_debit ?? 0),
            'tier' => $tiers->currentTier($borrower),
            'tierStatus' => $tiers->status($borrower),
            'applications' => LoanApplication::where('borrower_id', $borrower->id)->latest('id')->limit(5)->get(),
        ]);
    }
}
