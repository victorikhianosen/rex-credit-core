<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Savings;
use App\Models\SavingsTransaction;
use App\Services\Portal\PortalAccountService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransactionsController extends Controller
{
    public function all(Request $request): View
    {
        $borrower     = auth()->user();
        $accountsList = Savings::where('borrower_id', $borrower->id)->with('business')->get();
        $allIds       = $accountsList->pluck('id')->all();

        $query = SavingsTransaction::whereIn('savings_id', $allIds);

        if ($search = $request->query('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('transaction_description', 'like', "%{$search}%")
                  ->orWhere('reference', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%");
            });
        }

        if ($type = $request->query('type')) {
            if ($type === 'credit') $query->where('credit', '>', 0);
            elseif ($type === 'debit') $query->where('debit', '>', 0);
        }

        if ($from = $request->query('from')) $query->whereDate('transaction_date', '>=', $from);
        if ($to   = $request->query('to'))   $query->whereDate('transaction_date', '<=', $to);

        $transactions = $query->latest('transaction_date')->latest('id')->paginate(10)->withQueryString();

        return view('portal.transactions-all', [
            'borrower'     => $borrower,
            'accountsList' => $accountsList,
            'transactions' => $transactions,
        ]);
    }

    public function index(Request $request, PortalAccountService $accounts, string $account): View
    {
        $borrower     = auth()->user();
        $accountsList = Savings::where('borrower_id', $borrower->id)->with('business')->get();

        $savings = $accountsList->firstWhere('account_number', $account)
            ?? $accountsList->first();

        $query = SavingsTransaction::where('savings_id', $savings?->id ?? 0);

        if ($search = $request->query('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('transaction_description', 'like', "%{$search}%")
                  ->orWhere('reference', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%");
            });
        }

        if ($type = $request->query('type')) {
            if ($type === 'credit') {
                $query->where('credit', '>', 0);
            } elseif ($type === 'debit') {
                $query->where('debit', '>', 0);
            }
        }

        if ($from = $request->query('from')) {
            $query->whereDate('transaction_date', '>=', $from);
        }
        if ($to = $request->query('to')) {
            $query->whereDate('transaction_date', '<=', $to);
        }

        $transactions = $query
            ->latest('transaction_date')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $accountHolder = $savings?->account_name
            ?? trim($borrower->first_name . ' ' . $borrower->last_name);

        return view('portal.transactions', [
            'borrower'      => $borrower,
            'savings'       => $savings,
            'accountsList'  => $accountsList,
            'transactions'  => $transactions,
            'accountHolder' => $accountHolder,
        ]);
    }
}
