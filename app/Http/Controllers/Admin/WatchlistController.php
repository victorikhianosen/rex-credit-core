<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WatchlistTransactionReview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WatchlistController extends Controller
{
    public function customers(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $watchlistedCustomers = DB::table('borrowers')
            ->where('borrowers.company_id', $companyId)
            ->where('borrowers.is_watchlisted', true)
            ->whereNull('borrowers.deleted_at')
            ->leftJoin('users', 'users.id', '=', 'borrowers.watchlisted_by')
            ->orderByDesc('borrowers.watchlisted_at')
            ->select([
                'borrowers.id',
                'borrowers.first_name',
                'borrowers.last_name',
                'borrowers.phone',
                'borrowers.email',
                'borrowers.watchlist_reason',
                'borrowers.watchlisted_at',
                DB::raw("TRIM(CONCAT(COALESCE(users.first_name,''),' ',COALESCE(users.last_name,''))) as watchlisted_by_name"),
            ])
            ->paginate(20)
            ->withQueryString();

        return view('admin.watchlist.customers', [
            'watchlistedCustomers' => $watchlistedCustomers,
        ]);
    }

    public function transactions(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $type = $request->input('type');
        $reviewStatus = $request->input('review_status');
        $search = $request->input('search');

        $union = $this->buildUnion($companyId);

        $base = DB::query()->fromSub($union, 'txns')
            ->leftJoin('watchlist_transaction_reviews as rev', function ($j) {
                $j->on('rev.transaction_type', '=', 'txns.transaction_type')
                    ->on('rev.transaction_id', '=', 'txns.transaction_id');
            });

        $counts = (clone $base)
            ->selectRaw("COALESCE(rev.status, 'pending') as review_status, count(*) as total, sum(txns.amount) as total_amount")
            ->groupBy('review_status')
            ->get()
            ->keyBy('review_status');

        if ($type) {
            $base->where('txns.transaction_type', $type);
        }

        if ($reviewStatus === 'pending') {
            $base->whereNull('rev.status');
        } elseif (in_array($reviewStatus, ['approved', 'rejected'], true)) {
            $base->where('rev.status', $reviewStatus);
        }

        if ($search) {
            $base->where(function ($q) use ($search) {
                $q->where('txns.borrower_name', 'like', "%{$search}%")
                    ->orWhere('txns.borrower_phone', 'like', "%{$search}%");
            });
        }

        $transactions = $base
            ->select(
                'txns.*',
                DB::raw("COALESCE(rev.status, 'pending') as review_status"),
                'rev.reviewed_at',
                'rev.notes as review_notes'
            )
            ->orderByDesc('txns.created_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.watchlist.transactions', [
            'transactions' => $transactions,
            'counts' => $counts,
            'type' => $type,
            'reviewStatus' => $reviewStatus,
            'search' => $search,
        ]);
    }

    public function review(Request $request)
    {
        $validated = $request->validate([
            'transaction_type' => 'required|in:savings,outward_transfer,repayment',
            'transaction_id' => 'required|integer',
            'borrower_id' => 'required|integer',
            'decision' => 'required|in:approved,rejected',
            'notes' => 'nullable|string|max:1000',
        ]);

        WatchlistTransactionReview::updateOrCreate(
            [
                'transaction_type' => $validated['transaction_type'],
                'transaction_id' => $validated['transaction_id'],
            ],
            [
                'company_id' => auth()->user()->company_id,
                'borrower_id' => $validated['borrower_id'],
                'status' => $validated['decision'],
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'notes' => $validated['notes'] ?? null,
            ]
        );

        return redirect()->back()->with('success', "Transaction marked as {$validated['decision']}.");
    }

    private function buildUnion(int $companyId)
    {
        $borrowerName = "TRIM(CONCAT(COALESCE(b.first_name,''),' ',COALESCE(b.last_name,'')))";

        $savings = DB::table('savings_transactions as t')
            ->where(fn ($q) => \App\Scopes\HideAbandonedTransactionsScope::exclude($q, 't.status_id'))
            ->join('borrowers as b', 't.borrower_id', '=', 'b.id')
            ->where('t.company_id', $companyId)
            ->where('b.is_watchlisted', true)
            ->where(function ($q) {
                $q->whereNull('t.category')->orWhere('t.category', '!=', 'outward_transfer');
            })
            ->select([
                DB::raw("'savings' as transaction_type"),
                't.id as transaction_id',
                't.borrower_id',
                DB::raw("{$borrowerName} as borrower_name"),
                'b.phone as borrower_phone',
                't.transaction_amount as amount',
                't.transaction_type as sub_type',
                't.transaction_description as description',
                't.transaction_date',
                't.created_at',
            ]);

        $transfers = DB::table('savings_transactions as t')
            ->where(fn ($q) => \App\Scopes\HideAbandonedTransactionsScope::exclude($q, 't.status_id'))
            ->join('borrowers as b', 't.borrower_id', '=', 'b.id')
            ->where('t.company_id', $companyId)
            ->where('b.is_watchlisted', true)
            ->where('t.category', 'outward_transfer')
            ->select([
                DB::raw("'outward_transfer' as transaction_type"),
                't.id as transaction_id',
                't.borrower_id',
                DB::raw("{$borrowerName} as borrower_name"),
                'b.phone as borrower_phone',
                't.transaction_amount as amount',
                't.status_id as sub_type',
                't.transaction_description as description',
                't.transaction_date',
                't.created_at',
            ]);

        $repayments = DB::table('repayments as r')
            ->join('borrowers as b', 'r.borrower_id', '=', 'b.id')
            ->where('r.company_id', $companyId)
            ->where('b.is_watchlisted', true)
            ->select([
                DB::raw("'repayment' as transaction_type"),
                'r.id as transaction_id',
                'r.borrower_id',
                DB::raw("{$borrowerName} as borrower_name"),
                'b.phone as borrower_phone',
                'r.total_amount_paid as amount',
                'r.repayment_method as sub_type',
                'r.description',
                'r.collection_date as transaction_date',
                'r.created_at',
            ]);

        return $savings->unionAll($transfers)->unionAll($repayments);
    }
}
