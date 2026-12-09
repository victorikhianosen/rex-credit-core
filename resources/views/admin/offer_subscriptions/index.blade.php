@extends('layouts.admin')

@section('page-title')
{{ __('IPO Subscriptions') }}
@endsection

@push('page-script')
<style>
    .status-badge { font-size: 11px; padding: 3px 8px; border-radius: 10px; font-weight: 600; color: #fff; }
    .st-success { background: #27ae60; }
    .st-pending { background: #f39c12; }
    .st-failed  { background: #e74c3c; }
    .ch-badge   { font-size: 11px; padding: 2px 8px; border-radius: 10px; border: 1px solid #ccc; white-space: nowrap; }
    .ipo-tile   { background: #fff; border: 1px solid #e5e5e5; border-radius: 4px; padding: 10px 14px; margin-bottom: 12px; }
    .ipo-tile .lbl { font-size: 11px; text-transform: uppercase; color: #888; }
    .ipo-tile .val { font-size: 18px; font-weight: 600; }
    .ipo-tile .sub { font-size: 12px; color: #666; }
</style>
@endpush

@php
    $statusLabels  = ['success' => 'Successful', 'pending' => 'Processing', 'failed' => 'Failed'];
    $channelLabels = ['card' => 'Card', 'wallet' => 'Account'];
    $totalCount    = $summary->sum('subscriptions');
@endphp

@section('content')
<div class="wrapper">
    <div class="content-wrapper">
        <section class="content-header">
            <h1><i class="fa fa-line-chart"></i> IPO Subscriptions</h1>
        </section>
        <section class="content">
            <div class="row">
                <div class="col-sm-3">
                    <div class="ipo-tile">
                        <div class="lbl">All Subscriptions</div>
                        <div class="val">{{ number_format($totalCount) }}</div>
                        <div class="sub">{{ number_format($summary->sum('units')) }} units &middot; &#8358;{{ number_format((float) $summary->sum('amount'), 2) }}</div>
                    </div>
                </div>
                @foreach($statusLabels as $key => $label)
                    @php $row = $summary->get($key); @endphp
                    <div class="col-sm-3">
                        <div class="ipo-tile">
                            <div class="lbl"><span class="status-badge st-{{ $key }}">{{ $label }}</span></div>
                            <div class="val">{{ number_format($row->subscriptions ?? 0) }}</div>
                            <div class="sub">{{ number_format($row->units ?? 0) }} units &middot; &#8358;{{ number_format((float) ($row->amount ?? 0), 2) }}</div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="box box-default">
                <div class="box-header with-border">
                    <form method="GET" action="{{ route('admin.offer_subscriptions.index') }}" class="form-inline" style="gap:8px; flex-wrap:wrap; display:flex;">
                        <input type="date" name="from_date" class="form-control input-sm" value="{{ request('from_date') }}" placeholder="From">
                        <input type="date" name="to_date"   class="form-control input-sm" value="{{ request('to_date') }}"   placeholder="To">
                        <select name="offer_id" class="form-control input-sm">
                            <option value="">All Offers</option>
                            @foreach($offers as $offer)
                                <option value="{{ $offer->offer_id }}" {{ request('offer_id') == $offer->offer_id ? 'selected' : '' }}>{{ $offer->offer_name ?: $offer->offer_id }}</option>
                            @endforeach
                        </select>
                        <select name="channel" class="form-control input-sm">
                            <option value="">All Channels</option>
                            @foreach($channelLabels as $key => $label)
                                <option value="{{ $key }}" {{ request('channel') == $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                        <select name="status" class="form-control input-sm">
                            <option value="">All Statuses</option>
                            @foreach($statusLabels as $key => $label)
                                <option value="{{ $key }}" {{ request('status') == $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="search" class="form-control input-sm" value="{{ request('search') }}" placeholder="Name / Phone / Email / Ref / CHN">
                        <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-search"></i> Filter</button>
                        <a href="{{ route('admin.offer_subscriptions.index') }}" class="btn btn-default btn-sm">Reset</a>
                        <a href="{{ route('admin.offer_subscriptions.export', request()->query()) }}" class="btn btn-success btn-sm"><i class="fa fa-download"></i> Export CSV</a>
                    </form>
                </div>
                <div class="box-body table-responsive" style="padding:0">
                    <table class="table table-bordered table-hover table-condensed" style="font-size:12px;">
                        <thead style="background:#f5f5f5;">
                            <tr>
                                <th>Date / Time</th>
                                <th>Customer</th>
                                <th>Offer</th>
                                <th class="text-right">Shares</th>
                                <th class="text-right">Unit Price</th>
                                <th class="text-right">Amount Paid</th>
                                <th>Channel</th>
                                <th>Status</th>
                                <th>Broker / CHN</th>
                                <th>Reference</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($subscriptions as $sub)
                            <tr>
                                <td style="white-space:nowrap;">{{ \Carbon\Carbon::parse($sub->created_at)->format('d M Y H:i:s') }}</td>
                                <td>
                                    <a href="{{ url('savings/view_savings_borrower?borrower_id=' . $sub->borrower_id) }}">{{ $sub->customer_name ?: '—' }}</a>
                                    <div class="text-muted" style="font-size:11px;">{{ $sub->phone }}@if($sub->phone && $sub->email) &middot; @endif{{ $sub->email }}</div>
                                </td>
                                <td>{{ $sub->offer_name ?: '—' }}</td>
                                <td class="text-right">{{ number_format($sub->units) }}</td>
                                <td class="text-right" style="white-space:nowrap;">{{ $sub->unit_share_price !== null ? '₦' . number_format((float) $sub->unit_share_price, 2) : '—' }}</td>
                                <td class="text-right" style="white-space:nowrap; font-weight:600;">{{ $sub->amount !== null ? '₦' . number_format((float) $sub->amount, 2) : '—' }}</td>
                                <td>
                                    <span class="ch-badge">
                                        <i class="fa {{ $sub->payment_method === 'card' ? 'fa-credit-card' : 'fa-bank' }}"></i>
                                        {{ $channelLabels[$sub->payment_method] ?? ucfirst((string) $sub->payment_method) }}
                                    </span>
                                </td>
                                <td><span class="status-badge st-{{ $sub->status }}">{{ $statusLabels[$sub->status] ?? ucfirst($sub->status) }}</span></td>
                                <td>
                                    {{ $sub->broker_name ?: '—' }}
                                    @if($sub->chn)<div class="text-muted" style="font-size:11px;">CHN: {{ $sub->chn }}</div>@endif
                                </td>
                                <td style="max-width:140px; word-break:break-all; font-size:11px;">{{ $sub->reference }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="10" class="text-center text-muted">No IPO subscriptions found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="box-footer">
                    {{ $subscriptions->links() }}
                </div>
            </div>
        </section>
    </div>
</div>
@endsection
