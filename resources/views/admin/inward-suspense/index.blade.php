@extends('layouts.admin')

@section('page-title', 'Inward Suspense')

@section('content')
@php
    $reasonLabels = ['amount_mismatch' => 'Wrong amount', 'not_reserved' => 'No live invoice'];
    $statusClasses = ['open' => 'label-danger', 'pending_approval' => 'label-warning', 'refunded' => 'label-success', 'credited_to_merchant' => 'label-success'];
    $open = $totals->get('open');
    $pending = $totals->get('pending_approval');
@endphp
<div class="content-wrapper">
    @include('partials.search_bar')

    <section class="content-header">
        <h1>Inward Suspense</h1>
    </section>

    <section class="content">
        <div class="box box-default">
            <div class="box-body">

                @if (session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif

                <p class="text-muted" style="margin-bottom:16px;">
                    Transfers from other banks into a POS invoice's reserved account that
                    could not be credited — the amount didn't match the invoice, or the
                    invoice had expired / was already paid. The money has already arrived
                    and is held on the Inward Unmatched Suspense GL. Refund the sender (send
                    the money back, then record the reference) or credit the merchant if they
                    accept the amount. Every request needs a second person to approve it.
                </p>

                <div class="row" style="margin-bottom:16px;">
                    <div class="col-sm-3">
                        <div class="small-box bg-red" style="margin-bottom:0;">
                            <div class="inner">
                                <h3 style="font-size:24px;">₦{{ number_format((float) ($open->amount ?? 0), 2) }}</h3>
                                <p>{{ (int) ($open->items ?? 0) }} open</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-3">
                        <div class="small-box bg-yellow" style="margin-bottom:0;">
                            <div class="inner">
                                <h3 style="font-size:24px;">₦{{ number_format((float) ($pending->amount ?? 0), 2) }}</h3>
                                <p>{{ (int) ($pending->items ?? 0) }} awaiting approval</p>
                            </div>
                        </div>
                    </div>
                </div>

                <form method="GET" action="{{ route('admin.inward_suspense.index') }}" style="margin-bottom:16px;">
                    <div class="row">
                        <div class="col-sm-2">
                            <select name="status" class="form-control input-sm">
                                @foreach ($statuses as $s)
                                    <option value="{{ $s }}" {{ ($filters['status'] ?? 'unresolved') === $s ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $s)) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-2">
                            <select name="reason" class="form-control input-sm">
                                <option value="">All reasons</option>
                                @foreach ($reasonLabels as $value => $label)
                                    <option value="{{ $value }}" {{ ($filters['reason'] ?? '') === $value ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-2">
                            <input type="date" class="form-control input-sm" name="from" value="{{ $filters['from'] ?? '' }}">
                        </div>
                        <div class="col-sm-2">
                            <input type="date" class="form-control input-sm" name="to" value="{{ $filters['to'] ?? '' }}">
                        </div>
                        <div class="col-sm-4">
                            <div class="input-group">
                                <input type="text" class="form-control input-sm" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Reference, account, sender or invoice">
                                <span class="input-group-btn">
                                    <button class="btn btn-default btn-sm" type="submit">Filter</button>
                                    <button class="btn btn-default btn-sm" type="submit" name="export" value="csv"><i class="fa fa-download"></i> CSV</button>
                                </span>
                            </div>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>Received</th>
                                <th>Reference</th>
                                <th>Reason</th>
                                <th class="text-right">Amount</th>
                                <th class="text-right">Invoice amount</th>
                                <th>Sender</th>
                                <th>Reserved account</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($items as $item)
                                <tr>
                                    <td>{{ $item->created_at?->format('M j, Y H:i') }}</td>
                                    <td><code>{{ $item->payment_reference }}</code></td>
                                    <td>{{ $reasonLabels[$item->reason] ?? $item->reason }}</td>
                                    <td class="text-right">₦{{ number_format((float) $item->amount, 2) }}</td>
                                    <td class="text-right">{{ $item->expected_amount !== null ? '₦' . number_format((float) $item->expected_amount, 2) : '—' }}</td>
                                    <td>
                                        {{ $item->originator_name ?: '—' }}<br>
                                        <small class="text-muted">{{ $item->originator_account }} {{ $item->originator_bank ? '· ' . $item->originator_bank : '' }}</small>
                                    </td>
                                    <td>{{ $item->beneficiary_account }}@if ($item->invoice_id)<br><small class="text-muted">Invoice {{ $item->invoice_id }}</small>@endif</td>
                                    <td>
                                        <span class="label {{ $statusClasses[$item->status] ?? 'label-default' }}">{{ ucfirst(str_replace('_', ' ', $item->status)) }}</span>
                                        @unless ($item->isPosted())
                                            <br><small class="text-danger">Not on GL yet</small>
                                        @endunless
                                    </td>
                                    <td><a href="{{ route('admin.inward_suspense.show', $item->id) }}" class="btn btn-default btn-sm">View</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="9" class="text-center text-muted">Nothing here.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{ $items->links() }}
            </div>
        </div>
    </section>
</div>
@endsection
