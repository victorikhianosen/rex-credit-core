@extends('layouts.admin')

@section('page-title')
{{ __($title) }}
@endsection

@push('page-script')
<style>
    .status-badge { font-size: 11px; padding: 3px 8px; border-radius: 10px; font-weight: 600; color: #fff; }
    .st-successful { background: #27ae60; }
    .st-pending    { background: #f39c12; }
    .st-failed     { background: #e74c3c; }
    .st-reversed   { background: #7f8c8d; }
    .dir-inward  { color: #27ae60; font-weight: 600; }
    .dir-outward { color: #e74c3c; font-weight: 600; }
</style>
@endpush

@section('content')
<div class="wrapper">
    <div class="content-wrapper">
        <section class="content-header">
            <h1><i class="fa fa-exchange"></i> {{ $title }}</h1>
        </section>
        <section class="content">
            <div class="box box-default">
                <div class="box-header with-border">
                    <form method="GET" action="{{ route($routeName) }}" class="form-inline" style="gap:8px; flex-wrap:wrap; display:flex;">
                        <input type="date" name="from_date" class="form-control input-sm" value="{{ request('from_date') }}" placeholder="From">
                        <input type="date" name="to_date"   class="form-control input-sm" value="{{ request('to_date') }}"   placeholder="To">
                        <select name="status" class="form-control input-sm">
                            <option value="all">All Statuses</option>
                            <option value="successful" {{ request('status') == 'successful' ? 'selected' : '' }}>Successful</option>
                            <option value="pending"    {{ request('status') == 'pending'    ? 'selected' : '' }}>Pending</option>
                            <option value="failed"     {{ request('status') == 'failed'     ? 'selected' : '' }}>Failed</option>
                        </select>
                        <input type="text" name="search" class="form-control input-sm" value="{{ request('search') }}" placeholder="Ref / Account / Name">
                        <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-search"></i> Filter</button>
                        <a href="{{ route($routeName) }}" class="btn btn-default btn-sm">Reset</a>
                    </form>
                </div>
                <div class="box-body table-responsive" style="padding:0">
                    <table class="table table-bordered table-hover table-condensed" style="font-size:12px;">
                        <thead style="background:#f5f5f5;">
                            <tr>
                                <th>Date / Time</th>
                                <th>Reference</th>
                                <th>Customer</th>
                                <th>Account</th>
                                <th class="text-right">Amount</th>
                                <th>{{ $counterpartyLabel }} Name</th>
                                <th>{{ $counterpartyLabel }} Account</th>
                                <th>{{ $counterpartyLabel }} Bank</th>
                                <th>Status</th>
                                <th>Description</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($transactions as $tx)
                            <tr>
                                <td style="white-space:nowrap;">
                                    {{ \Carbon\Carbon::parse($tx->transaction_date . ' ' . $tx->transaction_time)->format('d M Y H:i:s') }}
                                </td>
                                <td style="max-width:120px; word-break:break-all; font-size:11px;">{{ $tx->reference }}</td>
                                <td>{{ $tx->customer_name }}</td>
                                <td>{{ $tx->account_ref }}</td>
                                <td class="text-right dir-{{ $direction }}" style="white-space:nowrap;">
                                    &#8358;{{ number_format((float) $tx->transaction_amount, 2) }}
                                </td>
                                <td>{{ $tx->counterparty_name ?? '—' }}</td>
                                <td>{{ $tx->counterparty_account ?? '—' }}</td>
                                <td>{{ $tx->counterparty_bank ?? '—' }}</td>
                                <td>
                                    <span class="status-badge st-{{ $tx->status_id }}">{{ $tx->status ?? ucfirst($tx->status_id) }}</span>
                                </td>
                                <td style="max-width:220px;">{{ $tx->description }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="10" class="text-center text-muted">No transactions found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="box-footer">
                    {{ $transactions->links() }}
                </div>
            </div>
        </section>
    </div>
</div>
@endsection
