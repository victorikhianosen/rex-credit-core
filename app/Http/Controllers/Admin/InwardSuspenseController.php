<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\InwardSuspenseRefused;
use App\Http\Controllers\Controller;
use App\Models\InwardSuspenseItem;
use App\Models\User;
use App\Services\InwardSuspenseResolutionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Inward Suspense — inward NIP credits to POS reserved accounts that rexmobileapp
 * held on the suspense GL instead of crediting (wrong amount, or no live
 * reservation). Staff refund the sender or credit the merchant; every resolution
 * needs a second person. See InwardSuspenseResolutionService.
 */
class InwardSuspenseController extends Controller
{
    private const STATUSES = [
        'unresolved' => [InwardSuspenseItem::STATUS_OPEN, InwardSuspenseItem::STATUS_PENDING_APPROVAL],
        'open' => [InwardSuspenseItem::STATUS_OPEN],
        'pending_approval' => [InwardSuspenseItem::STATUS_PENDING_APPROVAL],
        'refunded' => [InwardSuspenseItem::STATUS_REFUNDED],
        'credited_to_merchant' => [InwardSuspenseItem::STATUS_CREDITED_TO_MERCHANT],
        'all' => [],
    ];

    public function __construct(private InwardSuspenseResolutionService $resolutions) {}

    public function index(Request $request)
    {
        $query = $this->filtered($request);

        if ($request->query('export') === 'csv') {
            return $this->csv($query);
        }

        $totals = InwardSuspenseItem::where('company_id', auth()->user()->company_id)
            ->whereIn('status', self::STATUSES['unresolved'])
            ->selectRaw('status, COUNT(*) as items, COALESCE(SUM(amount), 0) as amount')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        return view('admin.inward-suspense.index', [
            'items' => $query->orderByDesc('id')->paginate(25)->withQueryString(),
            'totals' => $totals,
            'statuses' => array_keys(self::STATUSES),
            'filters' => $request->only(['status', 'reason', 'q', 'from', 'to']),
        ]);
    }

    public function show(int $id)
    {
        $item = $this->find($id);

        $users = User::whereIn('id', array_filter([$item->requested_by, $item->approved_by]))
            ->get()
            ->mapWithKeys(fn ($u) => [$u->id => trim($u->first_name.' '.$u->last_name) ?: $u->email]);

        $journals = DB::table('journals')
            ->whereIn('batch_ref', array_filter([$item->batch_ref, $item->resolution_batch_ref]))
            ->orderBy('id')
            ->get(['batch_ref', 'coa_id', 'debit_amount', 'credit_amount', 'narration', 'journal_date']);

        return view('admin.inward-suspense.show', [
            'item' => $item,
            'users' => $users,
            'merchant' => $item->savings_id ? DB::table('savings')->where('id', $item->savings_id)->first(['account_number', 'account_name']) : null,
            'gls' => DB::table('chart_of_accounts')->whereIn('id', $journals->pluck('coa_id')->unique())->pluck('name', 'id'),
            'journals' => $journals,
            'canResolve' => (bool) auth()->user()?->staff?->hasPermission('inward_suspense_resolve'),
            'canApprove' => (bool) auth()->user()?->staff?->hasPermission('inward_suspense_approve'),
        ]);
    }

    public function requestResolution(Request $request, int $id)
    {
        $validated = $request->validate([
            'type' => 'required|in:'.InwardSuspenseItem::RESOLUTION_REFUND.','.InwardSuspenseItem::RESOLUTION_CREDIT_MERCHANT,
            'reference' => 'nullable|string|max:100',
            'merchant_account' => 'nullable|string|max:30',
            'note' => 'required|string|max:1000',
        ]);

        return $this->attempt(fn () => $this->resolutions->request(
            $this->find($id),
            $validated['type'],
            $validated['reference'] ?? null,
            $validated['merchant_account'] ?? null,
            $validated['note'],
            auth()->user(),
        ), 'Request sent for approval. A different person must approve it.');
    }

    public function approve(int $id)
    {
        return $this->attempt(fn () => $this->resolutions->approve($this->find($id), auth()->user()), 'Approved and posted.');
    }

    public function reject(Request $request, int $id)
    {
        $validated = $request->validate(['note' => 'required|string|max:1000']);

        return $this->attempt(fn () => $this->resolutions->reject($this->find($id), auth()->user(), $validated['note']), 'Request rejected — the item is open again.');
    }

    private function attempt(callable $action, string $success)
    {
        try {
            $action();
        } catch (InwardSuspenseRefused $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', $success);
    }

    private function find(int $id): InwardSuspenseItem
    {
        return InwardSuspenseItem::where('company_id', auth()->user()->company_id)->findOrFail($id);
    }

    private function filtered(Request $request): Builder
    {
        $statuses = self::STATUSES[$request->query('status', 'unresolved')] ?? self::STATUSES['unresolved'];

        return InwardSuspenseItem::where('company_id', auth()->user()->company_id)
            ->when($statuses, fn ($q) => $q->whereIn('status', $statuses))
            ->when($request->query('reason'), fn ($q, $reason) => $q->where('reason', $reason))
            ->when($request->query('from'), fn ($q, $from) => $q->whereDate('created_at', '>=', $from))
            ->when($request->query('to'), fn ($q, $to) => $q->whereDate('created_at', '<=', $to))
            ->when(trim((string) $request->query('q')), function ($q, $term) {
                $q->where(fn ($w) => $w->where('payment_reference', 'like', "%{$term}%")
                    ->orWhere('beneficiary_account', 'like', "%{$term}%")
                    ->orWhere('originator_account', 'like', "%{$term}%")
                    ->orWhere('originator_name', 'like', "%{$term}%")
                    ->orWhere('invoice_id', 'like', "%{$term}%"));
            });
    }

    private function csv(Builder $query): StreamedResponse
    {
        $columns = [
            'id', 'created_at', 'status', 'reason', 'payment_reference', 'session_id', 'amount', 'expected_amount',
            'beneficiary_account', 'invoice_id', 'originator_name', 'originator_account', 'originator_bank',
            'originator_institution_code', 'batch_ref', 'resolution_type', 'resolution_reference', 'approved_at',
        ];

        return response()->streamDownload(function () use ($query, $columns) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $columns);
            $query->orderBy('id')->chunk(500, function ($items) use ($out, $columns) {
                foreach ($items as $item) {
                    fputcsv($out, array_map(fn ($c) => (string) $item->{$c}, $columns));
                }
            });
            fclose($out);
        }, 'inward-suspense-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv']);
    }
}
