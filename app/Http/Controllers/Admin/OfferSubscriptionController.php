<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * IPO / public offer subscriptions placed by customers from the mobile app
 * (rows written by rexmobileapp's OfferController into offer_subscriptions).
 *
 * payment_method is 'card' (Paystack/RexPay) or 'wallet' (debited from the
 * customer's savings account). status is 'success' | 'pending' | 'failed' —
 * pending rows are settled to success/failed by the CH offer webhook.
 */
class OfferSubscriptionController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id ?? 0;

        $base = $this->baseQuery($companyId);
        $this->applyFilters($base, $request);

        $subscriptions = $this->selectColumns(clone $base)
            ->orderByDesc('o.created_at')
            ->orderByDesc('o.id')
            ->paginate(50)
            ->withQueryString();

        $summary = (clone $base)
            ->select('o.status')
            ->selectRaw('COUNT(*) as subscriptions, COALESCE(SUM(o.units),0) as units, COALESCE(SUM(o.amount),0) as amount')
            ->groupBy('o.status')
            ->get()
            ->keyBy('status');

        $offers = $this->baseQuery($companyId)
            ->select('o.offer_id', DB::raw('MAX(o.offer_name) as offer_name'))
            ->groupBy('o.offer_id')
            ->orderBy('offer_name')
            ->get();

        return view('admin.offer_subscriptions.index', [
            'subscriptions' => $subscriptions,
            'summary'       => $summary,
            'offers'        => $offers,
        ]);
    }

    /**
     * CSV of every subscription matching the current filters (not just the visible page).
     *
     * Column layout follows CH's transaction export (Reference … Checker Name),
     * then the columns this export always had. Currency, tenant, maker and
     * checker are fixed values from config/ipo_export.php — CH's webhook carries
     * none of them. Right Name is "Primary Offer" for a first-time investor:
     * one who had no CHN when subscribing (see firstTimeInvestorSql()).
     */
    public function export(Request $request)
    {
        $companyId = auth()->user()->company_id ?? 0;

        $query = $this->baseQuery($companyId);
        $this->applyFilters($query, $request);
        $this->selectColumns($query)
            ->addSelect([
                'o.provider_transaction_reference',
                'o.ngx_transaction_reference',
                DB::raw($this->firstTimeInvestorSql().' as first_time_investor'),
            ])
            ->orderByDesc('o.created_at')
            ->orderByDesc('o.id');

        $statusLabels  = ['success' => 'Successful', 'pending' => 'Processing', 'failed' => 'Failed'];
        $channelLabels = ['card' => 'Card', 'wallet' => 'Account'];
        $fixed         = config('ipo_export');
        $filename      = 'ipo_subscriptions_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($query, $statusLabels, $channelLabels, $fixed) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Reference', 'Gateway Reference', 'Amount', 'Currency', 'Status', 'Channel',
                'Date Created', 'Asset Name', 'Right Name', 'Tenant Name', 'Customer Name',
                'Customer Email', 'Maker Name', 'Checker Name',
                'Phone', 'Shares', 'Unit Price', 'Broker', 'CHN',
            ]);

            foreach ($query->cursor() as $sub) {
                fputcsv($out, array_map([$this, 'csvSafe'], [
                    $sub->provider_transaction_reference ?: $sub->ngx_transaction_reference,
                    $sub->reference,
                    $sub->amount,
                    $fixed['currency'],
                    $statusLabels[$sub->status] ?? $sub->status,
                    $channelLabels[$sub->payment_method] ?? $sub->payment_method,
                    $sub->created_at,
                    $sub->offer_name,
                    $sub->first_time_investor ? $fixed['first_time_right_name'] : '',
                    $fixed['tenant_name'],
                    $sub->customer_name,
                    $sub->email,
                    $fixed['maker_name'],
                    $fixed['checker_name'],
                    $sub->phone,
                    $sub->units,
                    $sub->unit_share_price,
                    $sub->broker_name,
                    $sub->chn,
                ]));
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /**
     * 1 when the customer had no CHN when subscribing. chn alone can't say: CH's
     * cscs.changed webhook fills it in afterwards, once CH opens the CSCS
     * account. So a subscription is first-time when chn is still empty, or when
     * a cscs.changed event delivered that same CHN to the same customer after
     * the subscription was placed (events are kept in rexmobileapp's
     * ch_offer_webhook_events, in the shared database).
     */
    private function firstTimeInvestorSql(): string
    {
        $noChn = "(o.chn IS NULL OR TRIM(o.chn) = '')";

        if (! Schema::hasTable('ch_offer_webhook_events')) {
            return "CASE WHEN {$noChn} THEN 1 ELSE 0 END";
        }

        $eventChn   = "CONVERT(JSON_UNQUOTE(JSON_EXTRACT(e.payload, '$.data.chn')) USING utf8mb4) COLLATE utf8mb4_unicode_ci";
        $eventEmail = "CONVERT(JSON_UNQUOTE(JSON_EXTRACT(e.payload, '$.data.email')) USING utf8mb4) COLLATE utf8mb4_unicode_ci";

        return "CASE WHEN {$noChn} THEN 1 WHEN EXISTS ("
            . "SELECT 1 FROM ch_offer_webhook_events e"
            . " WHERE e.event_type = 'cscs.changed'"
            . ' AND e.created_at >= o.created_at'
            . " AND {$eventChn} = o.chn"
            . " AND LOWER({$eventEmail}) = LOWER(b.email)"
            . ') THEN 1 ELSE 0 END';
    }

    private function selectColumns($query)
    {
        $name = "TRIM(CONCAT(COALESCE(b.first_name,''),' ',COALESCE(b.last_name,'')))";

        return $query->select([
            'o.id',
            'o.reference',
            'o.offer_name',
            'o.units',
            'o.unit_share_price',
            'o.amount',
            'o.payment_method',
            'o.status',
            'o.broker_name',
            'o.chn',
            'o.created_at',
            'b.id as borrower_id',
            'b.phone',
            'b.email',
            DB::raw("{$name} as customer_name"),
        ]);
    }

    /**
     * Neutralise spreadsheet formula injection — names, emails etc. come from app users.
     */
    private function csvSafe($value)
    {
        if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }

        return $value;
    }

    private function baseQuery(int $companyId)
    {
        return DB::table('offer_subscriptions as o')
            ->join('borrowers as b', 'o.borrower_id', '=', 'b.id')
            ->where('b.company_id', $companyId);
    }

    private function applyFilters($query, Request $request): void
    {
        if ($request->filled('from_date')) {
            $query->whereDate('o.created_at', '>=', $request->input('from_date'));
        }
        if ($request->filled('to_date')) {
            $query->whereDate('o.created_at', '<=', $request->input('to_date'));
        }
        if ($request->filled('offer_id')) {
            $query->where('o.offer_id', $request->input('offer_id'));
        }
        if (in_array($request->input('status'), ['success', 'pending', 'failed'], true)) {
            $query->where('o.status', $request->input('status'));
        }
        if (in_array($request->input('channel'), ['card', 'wallet'], true)) {
            $query->where('o.payment_method', $request->input('channel'));
        }
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('o.reference', 'like', "%{$search}%")
                    ->orWhere('o.chn', 'like', "%{$search}%")
                    ->orWhere('b.first_name', 'like', "%{$search}%")
                    ->orWhere('b.last_name', 'like', "%{$search}%")
                    ->orWhereRaw("CONCAT(COALESCE(b.first_name,''),' ',COALESCE(b.last_name,'')) like ?", ["%{$search}%"])
                    ->orWhere('b.phone', 'like', "%{$search}%")
                    ->orWhere('b.email', 'like', "%{$search}%");
            });
        }
    }
}
