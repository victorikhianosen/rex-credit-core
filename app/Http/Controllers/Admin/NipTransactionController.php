<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NipTransactionController extends Controller
{
    public function inward(Request $request)
    {
        $companyId = auth()->user()->company_id ?? 0;

        $base = $this->baseQuery($companyId)
            ->where(function ($q) {
                $q->whereNull('t.category')->orWhere('t.category', 'fund_received');
            })
            ->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(t.data, '$.nibss_ref')) IS NOT NULL")
            ->selectRaw("JSON_UNQUOTE(JSON_EXTRACT(t.data, '$.sender_name')) as counterparty_name")
            ->selectRaw("JSON_UNQUOTE(JSON_EXTRACT(t.data, '$.sender_account')) as counterparty_account")
            ->selectRaw("JSON_UNQUOTE(JSON_EXTRACT(t.data, '$.sender_bank')) as counterparty_bank");

        $this->applyFilters($base, $request);

        $transactions = $base
            ->orderByDesc('t.transaction_date')
            ->orderByDesc('t.id')
            ->paginate(50)
            ->withQueryString();

        return view('admin.nip_transactions.index', [
            'transactions'     => $transactions,
            'direction'        => 'inward',
            'title'            => 'NIP Inward Transaction Log',
            'counterpartyLabel' => 'Sender',
            'routeName'        => 'admin.nip.inward',
        ]);
    }

    public function outward(Request $request)
    {
        $companyId = auth()->user()->company_id ?? 0;

        $base = $this->baseQuery($companyId)
            ->where('t.category', 'outward_transfer')
            ->selectRaw("JSON_UNQUOTE(JSON_EXTRACT(t.data, '$.receiver_name')) as counterparty_name")
            ->selectRaw("JSON_UNQUOTE(JSON_EXTRACT(t.data, '$.receiver_account')) as counterparty_account")
            ->selectRaw("JSON_UNQUOTE(JSON_EXTRACT(t.data, '$.receiver_bank')) as counterparty_bank");

        $this->applyFilters($base, $request);

        $transactions = $base
            ->orderByDesc('t.transaction_date')
            ->orderByDesc('t.id')
            ->paginate(50)
            ->withQueryString();

        return view('admin.nip_transactions.index', [
            'transactions'     => $transactions,
            'direction'        => 'outward',
            'title'            => 'NIP Outward Transaction Log',
            'counterpartyLabel' => 'Receiver',
            'routeName'        => 'admin.nip.outward',
        ]);
    }

    private function baseQuery(int $companyId)
    {
        $name = "TRIM(CONCAT(COALESCE(b.first_name,''),' ',COALESCE(b.last_name,'')))";

        return DB::table('savings_transactions as t')
            ->where(fn ($q) => \App\Scopes\HideAbandonedTransactionsScope::exclude($q, 't.status_id'))
            ->join('borrowers as b', 't.borrower_id', '=', 'b.id')
            ->leftJoin('savings as s', 't.savings_id', '=', 's.id')
            ->leftJoin('savings_statuses as ss', 't.status_id', '=', 'ss.id')
            ->where('t.company_id', $companyId)
            ->whereNull('t.deleted_at')
            ->select([
                't.id',
                't.reference',
                't.transaction_date',
                't.transaction_time',
                't.transaction_amount',
                't.status_id',
                't.channel',
                DB::raw("{$name} as customer_name"),
                DB::raw('COALESCE(s.account_number, s.old_account_number) as account_ref'),
                'ss.status',
                DB::raw("COALESCE(t.transaction_description, t.comment, '') as description"),
            ]);
    }

    private function applyFilters($query, Request $request): void
    {
        if ($request->filled('from_date')) {
            $query->whereDate('t.transaction_date', '>=', $request->input('from_date'));
        }
        if ($request->filled('to_date')) {
            $query->whereDate('t.transaction_date', '<=', $request->input('to_date'));
        }
        if ($request->filled('status') && $request->input('status') !== 'all') {
            $query->where('t.status_id', $request->input('status'));
        }
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('t.reference', 'like', "%{$search}%")
                    ->orWhere('b.first_name', 'like', "%{$search}%")
                    ->orWhere('b.last_name', 'like', "%{$search}%")
                    ->orWhere('s.account_number', 'like', "%{$search}%");
            });
        }
    }
}
