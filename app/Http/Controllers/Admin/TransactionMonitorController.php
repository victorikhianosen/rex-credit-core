<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\TransactionReversalRefused;
use App\Exports\TransactionMonitorExport;
use App\Http\Controllers\Controller;
use App\Services\Approvals\Executors\ReverseTransaction;
use App\Services\TransactionReversalService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;

class TransactionMonitorController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id ?? 0;

        $base = $this->buildFilteredQuery($request, $companyId);

        $transactions = $base
            ->orderByDesc('txns.txn_date')
            ->orderByDesc('txns.id')
            ->paginate(50)
            ->withQueryString();

        return view('admin.transaction_monitor.index', [
            'transactions' => $transactions,
            'channels' => ['admin', 'mobile', 'pos', 'whatsapp', 'system', 'web'],
            'serverTime' => now()->toDateTimeString(),
        ] + $this->reversalViewData(collect($transactions->items())));
    }

    public function export(Request $request)
    {
        if (!$request->filled('from_date') || !$request->filled('to_date')) {
            return back()->with('error', 'Please select a From and To date to export (max 5 days).');
        }

        $from = Carbon::parse($request->input('from_date'))->startOfDay();
        $to = Carbon::parse($request->input('to_date'))->endOfDay();

        if ($from->gt($to)) {
            return back()->with('error', 'From date must be before the To date.');
        }

        if ((int) $from->diffInDays($to, true) > 5) {
            return back()->with('error', 'Export range cannot exceed 5 days. Please narrow your date filter.');
        }

        $companyId = auth()->user()->company_id ?? 0;

        $query = $this->buildFilteredQuery($request, $companyId)
            ->orderByDesc('txns.txn_date')
            ->orderByDesc('txns.id');

        $filename = 'transaction-monitor_' . $from->format('Y-m-d') . '_to_' . $to->format('Y-m-d') . '_' . now()->format('His') . '.csv';

        return Excel::download(new TransactionMonitorExport($query), $filename, \Maatwebsite\Excel\Excel::CSV);
    }

    public function poll(Request $request)
    {
        $companyId = auth()->user()->company_id ?? 0;

        $since = $request->filled('since') ? $request->input('since') : now()->toDateTimeString();

        $base = $this->buildFilteredQuery($request, $companyId)
            ->where('txns.txn_date', '>=', $since);

        $transactions = $base
            ->orderBy('txns.txn_date')
            ->orderBy('txns.id')
            ->limit(200)
            ->get();

        $lastSeen = $transactions->isNotEmpty()
            ? $transactions->max('txn_date')
            : $since;

        return response()->json([
            'html' => view('admin.transaction_monitor._rows', ['transactions' => $transactions] + $this->reversalViewData($transactions))->render(),
            'count' => $transactions->count(),
            'since' => (string) $lastSeen,
        ]);
    }

    /**
     * Reverse a pending / manual-review outward transfer or bill vend, GL included.
     * Goes through maker–checker: normally this only captures the request for a
     * second authoriser; it runs inline only when dual control is off.
     */
    public function reverse(Request $request, int $id)
    {
        $request->validate([
            'reason' => 'required|string|max:1000',
            'override' => 'nullable|boolean',
        ]);

        $user = auth()->user();
        $override = $request->boolean('override');
        if ($override && ! optional($user->staff)->hasPermission('transaction_monitor_reverse_override')) {
            return back()->with('error', 'You do not have permission to reverse a transfer the provider could not confirm as failed.');
        }

        $name = "TRIM(CONCAT(COALESCE(b.first_name,''),' ',COALESCE(b.last_name,'')))";
        $tx = DB::table('savings_transactions as t')
            ->where(fn ($q) => \App\Scopes\HideAbandonedTransactionsScope::exclude($q, 't.status_id'))
            ->join('borrowers as b', 't.borrower_id', '=', 'b.id')
            ->leftJoin('savings as s', 't.savings_id', '=', 's.id')
            ->where('t.id', $id)
            ->where('t.company_id', $user->company_id ?? 0)
            ->whereNull('t.deleted_at')
            ->first([
                't.id', 't.reference', 't.category', 't.status_id', 't.created_at', 't.transaction_amount',
                DB::raw("{$name} as customer_name"),
                DB::raw('COALESCE(s.account_number, s.old_account_number) as account_ref'),
            ]);

        if (! $tx) {
            return back()->with('error', 'Transaction not found.');
        }

        if ($blocker = TransactionReversalService::pendingReversalBlocker($tx->status_id, $tx->category, $tx->created_at)) {
            return back()->with('error', $blocker);
        }

        try {
            $outcome = app(ReverseTransaction::class)->submit([
                'mode' => 'pending',
                'tx_id' => (int) $tx->id,
                'reference' => $tx->reference,
                'reason' => $request->input('reason'),
                'override' => $override && $tx->category === 'outward_transfer',
                'origin' => 'transaction_monitor',
                'amount' => (float) $tx->transaction_amount,
                'customer' => $tx->customer_name,
                'account' => $tx->account_ref,
                'category' => $tx->category,
            ]);
        } catch (TransactionReversalRefused $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('TransactionMonitor: reversal failed.', ['tx_id' => $id, 'error' => $e->getMessage()]);

            return back()->with('error', 'Reversal failed: '.$e->getMessage());
        }

        if ($outcome['status'] === 'pending_approval') {
            return back()->with('success', "Reversal of {$tx->reference} submitted for approval (request #{$outcome['pending_action']->id}). It takes effect once a second authoriser approves it.");
        }

        return back()->with('success', "Transaction {$tx->reference} reversed ({$outcome['result']['reversal_reference']}).");
    }

    /** Reverse-button state for a page of monitor rows. */
    private function reversalViewData($transactions): array
    {
        $staff = optional(auth()->user())->staff;
        $savingsIds = collect($transactions)->where('source', 'savings')->pluck('id')->map(fn ($id) => (int) $id)->all();

        return [
            'canReverse' => (bool) optional($staff)->hasPermission('transaction_monitor_reverse'),
            'canOverride' => (bool) optional($staff)->hasPermission('transaction_monitor_reverse_override'),
            'awaitingReversal' => ReverseTransaction::openActionsFor($savingsIds),
        ];
    }

    private function buildFilteredQuery(Request $request, int $companyId)
    {
        $union = $this->buildUnion($companyId);
        $query = DB::query()->fromSub($union, 'txns');

        if ($request->filled('from_date')) {
            $query->whereDate('txns.txn_date', '>=', $request->input('from_date'));
        }
        if ($request->filled('to_date')) {
            $query->whereDate('txns.txn_date', '<=', $request->input('to_date'));
        }
        if ($request->filled('source') && $request->input('source') !== 'all') {
            $query->where('txns.source', $request->input('source'));
        }
        if ($request->filled('direction') && in_array($request->input('direction'), ['credit', 'debit'], true)) {
            $query->where('txns.direction', $request->input('direction'));
        }
        if ($request->filled('channel')) {
            $query->where('txns.channel', $request->input('channel'));
        }
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('txns.reference', 'like', "%{$search}%")
                    ->orWhere('txns.customer_name', 'like', "%{$search}%")
                    ->orWhere('txns.account_ref', 'like', "%{$search}%");
            });
        }

        return $query->select('txns.*');
    }

    /**
     * Unions the platform's real transaction sources into one normalized shape.
     * loan_account_transactions is intentionally excluded: it is never written to
     * (repayments/loans carry the real repayment & disbursement data). pos_transactions
     * / ledger_transactions (NFC wallet) are excluded too — those tables don't exist yet
     * outside the in-progress card-linking feature.
     */
    private function buildUnion(int $companyId)
    {
        $name = "TRIM(CONCAT(COALESCE(b.first_name,''),' ',COALESCE(b.last_name,'')))";

        $savings = DB::table('savings_transactions as t')
            ->where(fn ($q) => \App\Scopes\HideAbandonedTransactionsScope::exclude($q, 't.status_id'))
            ->join('borrowers as b', 't.borrower_id', '=', 'b.id')
            ->leftJoin('savings as s', 't.savings_id', '=', 's.id')
            ->where('t.company_id', $companyId)
            ->whereNull('t.deleted_at')
            ->select([
                DB::raw("'savings' as source"),
                't.id',
                't.reference',
                't.created_at as txn_date',
                't.category',
                't.transaction_type',
                DB::raw("CASE WHEN t.credit > 0 THEN 'credit' ELSE 'debit' END as direction"),
                't.transaction_amount as amount',
                DB::raw("{$name} as customer_name"),
                DB::raw('COALESCE(s.account_number, s.old_account_number) as account_ref'),
                't.channel',
                't.provider',
                't.status_id as status',
                DB::raw("COALESCE(t.transaction_description, t.comment, '') as description"),
                't.session_id',
                // For POS the savings_transactions.reference is the RRN. Card purchases count as POS
                // even when the row was never tagged channel=pos (invoices pushed to a terminal are
                // created as 'system' and keep that channel after the card confirmation).
                DB::raw("CASE WHEN t.channel = 'pos' OR t.category = 'card_purchase' THEN t.reference END as rrn"),
            ]);

        $repayments = DB::table('repayments as r')
            ->join('borrowers as b', 'r.borrower_id', '=', 'b.id')
            ->leftJoin('loans as l', 'r.loan_id', '=', 'l.id')
            ->where('r.company_id', $companyId)
            ->whereNull('r.deleted_at')
            ->select([
                DB::raw("'repayment' as source"),
                'r.id',
                DB::raw("COALESCE(r.receipt, CONCAT('RPY-', r.id)) as reference"),
                'r.created_at as txn_date',
                DB::raw("'repayment' as category"),
                DB::raw("'credit' as transaction_type"),
                DB::raw("'credit' as direction"),
                'r.total_amount_paid as amount',
                DB::raw("{$name} as customer_name"),
                'l.loan_account_number as account_ref',
                DB::raw('NULL as channel'),
                DB::raw('NULL as provider'),
                'r.status',
                DB::raw("COALESCE(r.description, CONCAT('Loan repayment - ', r.repayment_method)) as description"),
                DB::raw('NULL as session_id'),
                DB::raw('NULL as rrn'),
            ]);

        $disbursements = DB::table('loans as l')
            ->join('borrowers as b', 'l.borrower_id', '=', 'b.id')
            ->where('l.company_id', $companyId)
            ->whereNull('l.deleted_at')
            ->whereNotNull('l.disbursement_date')
            ->select([
                DB::raw("'disbursement' as source"),
                'l.id',
                'l.loan_account_number as reference',
                'l.disbursement_date as txn_date',
                DB::raw("'disbursement' as category"),
                DB::raw("'debit' as transaction_type"),
                DB::raw("'debit' as direction"),
                'l.loan_amount as amount',
                DB::raw("{$name} as customer_name"),
                'l.loan_account_number as account_ref',
                DB::raw('NULL as channel'),
                DB::raw('NULL as provider'),
                // A transaction status, not the loan's: the money went out unless the
                // loan never got past application (processing / denied / not taken up).
                DB::raw("CASE WHEN LOWER(COALESCE(l.loan_status_name, '')) IN ('processing', 'denied', 'not taken up') THEN LOWER(l.loan_status_name) ELSE 'successful' END as status"),
                DB::raw("'Loan disbursement' as description"),
                DB::raw('NULL as session_id'),
                DB::raw('NULL as rrn'),
            ]);

        $union = $savings->unionAll($repayments)->unionAll($disbursements);

        if ($this->isPlatformCompany($companyId)) {
            $union->unionAll($this->baasPoolQuery());
        }

        return $union;
    }

    /**
     * Partner companies (company_type = baas_partner) are separate tenants, so
     * the company-scoped legs above never see them. Platform staff get each
     * partner's pooled FBO/Master movements only — partners' own customer
     * savings stay excluded by the account_type filter, not the company one.
     */
    private function baasPoolQuery()
    {
        return DB::table('savings as s')
            ->join('savings_transactions as t', 't.savings_id', '=', 's.id')
            ->where(fn ($q) => \App\Scopes\HideAbandonedTransactionsScope::exclude($q, 't.status_id'))
            ->join('companies as c', 's.company_id', '=', 'c.id')
            ->whereIn('s.account_type', ['baas_fbo', 'baas_master'])
            ->where('c.company_type', 'baas_partner')
            ->whereNull('t.deleted_at')
            ->select([
                DB::raw("'baas_pool' as source"),
                't.id',
                't.reference',
                't.created_at as txn_date',
                't.category',
                't.transaction_type',
                DB::raw("CASE WHEN t.credit > 0 THEN 'credit' ELSE 'debit' END as direction"),
                't.transaction_amount as amount',
                DB::raw("CONCAT(c.company_name, CASE WHEN s.account_type = 'baas_fbo' THEN ' (FBO)' ELSE ' (Master)' END) as customer_name"),
                's.account_number as account_ref',
                't.channel',
                't.provider',
                't.status_id as status',
                DB::raw("COALESCE(t.transaction_description, t.comment, '') as description"),
                't.session_id',
                // For POS the savings_transactions.reference is the RRN. Card purchases count as POS
                // even when the row was never tagged channel=pos (invoices pushed to a terminal are
                // created as 'system' and keep that channel after the card confirmation).
                DB::raw("CASE WHEN t.channel = 'pos' OR t.category = 'card_purchase' THEN t.reference END as rrn"),
            ]);
    }

    private function isPlatformCompany(int $companyId): bool
    {
        return DB::table('companies')
            ->where('id', $companyId)
            ->where(function ($q) {
                $q->whereNull('company_type')->orWhere('company_type', '!=', 'baas_partner');
            })
            ->exists();
    }
}
