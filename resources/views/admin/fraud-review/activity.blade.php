@extends('layouts.admin')

@section('page-title', 'Fraud Review - Activity Log')

@section('content')
<div class="content-wrapper">
    @include('partials.search_bar')

    <section class="content-header">
        <h1>Fraud Review</h1>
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

                @include('admin.fraud-review._subnav', ['active' => 'activity'])

                <p class="text-muted" style="margin-bottom:16px;">
                    Every RiskEngineService verdict — hard-rule blocks and notify-only
                    velocity flags — across every customer. A hard block never means
                    money moved (nothing is debited before this engine runs); a
                    <span class="label label-default">notify</span> row means the
                    transfer completed and only a flag was logged.
                </p>

                <form method="GET" action="{{ route('admin.fraud_review.activity') }}" style="margin-bottom:16px;">
                    <div class="row">
                        <div class="col-sm-2">
                            <input type="text" class="form-control input-sm" name="rule" value="{{ $rule }}" placeholder="Rule (e.g. balance_history)">
                        </div>
                        <div class="col-sm-2">
                            <select name="verdict" class="form-control input-sm">
                                <option value="">All verdicts</option>
                                @foreach (['allow', 'hard_block', 'soft_decline', 'exempted', 'notify'] as $v)
                                    <option value="{{ $v }}" {{ $verdict === $v ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $v)) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-2">
                            <input type="date" class="form-control input-sm" name="from" value="{{ $from }}" placeholder="From">
                        </div>
                        <div class="col-sm-2">
                            <input type="date" class="form-control input-sm" name="to" value="{{ $to }}" placeholder="To">
                        </div>
                        <div class="col-sm-3">
                            <div class="input-group">
                                <input type="text" class="form-control input-sm" name="search" value="{{ $search }}" placeholder="Customer, phone, or reference">
                                <span class="input-group-btn">
                                    <button class="btn btn-default btn-sm" type="submit">Filter</button>
                                </span>
                            </div>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Customer</th>
                                <th>Rule</th>
                                <th>Verdict</th>
                                <th>Event Type</th>
                                <th>Amount</th>
                                <th>Reference</th>
                                <th>Auto-frozen</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($activity as $row)
                                @php
                                    $verdictCls = match ($row->verdict) {
                                        'hard_block'    => 'danger',
                                        'soft_decline'  => 'warning',
                                        'exempted'      => 'info',
                                        'notify'        => 'default',
                                        default         => 'success',
                                    };
                                @endphp
                                <tr>
                                    <td>{{ \Carbon\Carbon::parse($row->created_at)->format('M j, Y H:i') }}</td>
                                    <td>
                                        <a href="/borrowers/kyc-review?borrower_id={{ $row->borrower_id }}">{{ $row->borrower_name ?: '—' }}</a><br>
                                        <small class="text-muted">{{ $row->borrower_phone }}</small>
                                    </td>
                                    <td>{{ $row->rule ?: '—' }}</td>
                                    <td><span class="label label-{{ $verdictCls }}">{{ ucfirst(str_replace('_', ' ', $row->verdict)) }}</span></td>
                                    <td>{{ $row->event_type ?: '—' }}</td>
                                    <td>{{ $row->amount ? '₦' . number_format($row->amount, 2) : '—' }}</td>
                                    <td><small>{{ $row->reference ?: '—' }}</small></td>
                                    <td>{{ $row->auto_frozen ? 'Yes' : 'No' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="text-center">No fraud activity found for these filters.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{ $activity->links() }}

            </div>
        </div>
    </section>
</div>
@endsection
