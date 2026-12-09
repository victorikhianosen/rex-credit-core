@extends('layouts.admin')

@section('page-title') CIP Float Balance @endsection

@push('page-script')
<style>
    .float-card { border-left: 6px solid #27ae60; }
    .float-card.lvl-low { border-left-color: #f39c12; }
    .float-card.lvl-critical { border-left-color: #e74c3c; }
    .float-balance { font-size: 32px; font-weight: 700; line-height: 1.1; }
    .float-meta { font-size: 12px; color: #777; margin-top: 6px; }
    .stat-label { font-size: 11px; color: #888; display: block; text-transform: uppercase; }
    .stat-val { font-size: 15px; font-weight: 600; }
    .mv-type { font-size: 11px; padding: 2px 8px; border-radius: 10px; color: #fff; white-space: nowrap; }
    .mv-funding { background: #27ae60; }
    .mv-adjustment { background: #8e44ad; }
    .mv-transfer { background: #7f8c8d; }
    .mv-transfer_return { background: #2980b9; }
    .amt-neg { color: #c0392b; }
    .amt-pos { color: #27ae60; }
</style>
@endpush

@php
    $typeLabels = ['funding' => 'Funding', 'adjustment' => 'Adjustment', 'transfer' => 'Transfer', 'transfer_return' => 'Returned'];
    $level = $float ? $float->alertLevel() : null;
@endphp

@section('content')
<div class="content-wrapper">
    @include('partials.search_bar')

    <section class="content-header">
        <h1>CIP Float Balance</h1>
        <ol class="breadcrumb">
            <li><a href="/admin/index"><i class="fa fa-home"></i> Admin</a></li>
            <li class="active">CIP Float Balance</li>
        </ol>
    </section>

    <section class="content">
        @if(session('message'))
            <div class="alert alert-success alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                {{ session('message') }}
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                {{ session('error') }}
            </div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger">
                @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif

        @if(!$float)
            <div class="box box-primary">
                <div class="box-header with-border"><h3 class="box-title"><i class="fa fa-battery-half"></i> Set up CIP float tracking</h3></div>
                <div class="box-body">
                    <p>
                        CoralPay has no balance API, so the balance is tracked here: enter the current float balance
                        from CoralPay, and every CIP outward transfer after this point reduces it automatically
                        (within about a minute). Failed transfers are added back.
                    </p>
                    @if($canManage)
                        <form method="POST" action="{{ route('admin.settlement_float.setup') }}" class="form-inline" style="display:flex; gap:8px; flex-wrap:wrap;">
                            @csrf
                            <input type="number" step="0.01" min="0" name="opening_balance" class="form-control" placeholder="Current balance (₦)" required value="{{ old('opening_balance') }}">
                            <input type="text" name="note" class="form-control" style="min-width:280px;" placeholder="Source, e.g. CoralPay statement 29 Sep 10:00" required value="{{ old('note') }}">
                            <button type="submit" class="btn btn-primary"><i class="fa fa-check"></i> Start tracking</button>
                        </form>
                    @else
                        <p class="text-muted">Ask a user with the <code>settlement_float_manage</code> permission to set this up.</p>
                    @endif
                </div>
            </div>
        @else
            <div class="row">
                <div class="col-md-5">
                    <div class="box float-card {{ $level ? 'lvl-' . $level : '' }}">
                        <div class="box-body">
                            <span class="stat-label">Tracked balance</span>
                            <div class="float-balance {{ $float->balance < 0 ? 'amt-neg' : '' }}">&#8358;{{ number_format($float->balance, 2) }}</div>
                            <div class="float-meta">
                                @if($level === 'critical')
                                    <span class="label label-danger">Critical</span>
                                @elseif($level === 'low')
                                    <span class="label label-warning">Low</span>
                                @else
                                    <span class="label label-success">Healthy</span>
                                @endif
                                &nbsp;Last synced {{ optional($float->last_synced_at)->diffForHumans() ?? 'never' }}
                                @if($openCount) &middot; {{ $openCount }} transfer(s) awaiting final status @endif
                            </div>
                            <hr style="margin:10px 0;">
                            <div class="row">
                                <div class="col-xs-6">
                                    <span class="stat-label">Spend / hour (24h)</span>
                                    <span class="stat-val">&#8358;{{ number_format($hourlyBurn, 2) }}</span>
                                </div>
                                <div class="col-xs-6">
                                    <span class="stat-label">Est. time left</span>
                                    <span class="stat-val">
                                        @if($hoursRemaining === null) — @elseif($hoursRemaining < 1) Under 1 hour @else ~{{ number_format($hoursRemaining, 1) }} hours @endif
                                    </span>
                                </div>
                            </div>
                            <div class="row" style="margin-top:8px;">
                                <div class="col-xs-4"><span class="stat-label">Low at</span><span class="stat-val">{{ $float->low_threshold > 0 ? '₦' . number_format($float->low_threshold, 2) : 'Off' }}</span></div>
                                <div class="col-xs-4"><span class="stat-label">Critical at</span><span class="stat-val">{{ $float->critical_threshold > 0 ? '₦' . number_format($float->critical_threshold, 2) : 'Off' }}</span></div>
                                <div class="col-xs-4"><span class="stat-label">Fee / transfer</span><span class="stat-val">&#8358;{{ number_format($float->fee_per_transfer, 2) }}</span></div>
                            </div>
                            @if(!$float->alertEmailList())
                                <div class="alert alert-warning" style="margin:10px 0 0; padding:6px 10px;">No alert emails configured — low balance alerts will not be sent.</div>
                            @endif
                        </div>
                    </div>
                </div>

                @if($canManage)
                <div class="col-md-7">
                    <div class="nav-tabs-custom">
                        <ul class="nav nav-tabs">
                            <li class="active"><a href="#tab-fund" data-toggle="tab">Record funding</a></li>
                            <li><a href="#tab-adjust" data-toggle="tab">Adjust to statement</a></li>
                            <li><a href="#tab-settings" data-toggle="tab">Alert settings</a></li>
                        </ul>
                        <div class="tab-content">
                            <div class="tab-pane active" id="tab-fund">
                                <form method="POST" action="{{ route('admin.settlement_float.fund') }}">
                                    @csrf
                                    <div class="row">
                                        <div class="col-sm-4 form-group"><label>Amount (₦)</label><input type="number" step="0.01" min="0.01" name="amount" class="form-control" required></div>
                                        <div class="col-sm-8 form-group"><label>Bank / transfer reference</label><input type="text" name="reference" class="form-control" maxlength="191"></div>
                                    </div>
                                    <div class="form-group"><label>Note</label><input type="text" name="note" class="form-control" maxlength="1000"></div>
                                    <button type="submit" class="btn btn-success" onclick="return confirm('Add this amount to the tracked CIP float?')"><i class="fa fa-plus"></i> Record funding</button>
                                </form>
                            </div>
                            <div class="tab-pane" id="tab-adjust">
                                <p class="text-muted" style="font-size:12px;">Set the balance to what CoralPay's statement shows. The difference is recorded as an adjustment.</p>
                                <form method="POST" action="{{ route('admin.settlement_float.adjust') }}">
                                    @csrf
                                    <div class="row">
                                        <div class="col-sm-4 form-group"><label>Actual balance (₦)</label><input type="number" step="0.01" name="actual_balance" class="form-control" required></div>
                                        <div class="col-sm-8 form-group"><label>Reason (required)</label><input type="text" name="note" class="form-control" maxlength="1000" required></div>
                                    </div>
                                    <button type="submit" class="btn btn-warning" onclick="return confirm('Overwrite the tracked balance with this amount?')"><i class="fa fa-balance-scale"></i> Adjust</button>
                                </form>
                            </div>
                            <div class="tab-pane" id="tab-settings">
                                <form method="POST" action="{{ route('admin.settlement_float.settings') }}">
                                    @csrf
                                    <div class="row">
                                        <div class="col-sm-4 form-group"><label>Low threshold (₦)</label><input type="number" step="0.01" min="0" name="low_threshold" class="form-control" value="{{ $float->low_threshold }}" required></div>
                                        <div class="col-sm-4 form-group"><label>Critical threshold (₦)</label><input type="number" step="0.01" min="0" name="critical_threshold" class="form-control" value="{{ $float->critical_threshold }}" required></div>
                                        <div class="col-sm-4 form-group"><label>CoralPay fee / transfer (₦)</label><input type="number" step="0.01" min="0" name="fee_per_transfer" class="form-control" value="{{ $float->fee_per_transfer }}" required></div>
                                    </div>
                                    <div class="form-group">
                                        <label>Alert emails (comma separated)</label>
                                        <input type="text" name="alert_emails" class="form-control" value="{{ $float->alert_emails }}" placeholder="ops@example.com, finance@example.com">
                                        <p class="help-block" style="font-size:11px;">A threshold of 0 turns that alert off. Critical alerts repeat hourly until funded.</p>
                                    </div>
                                    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Save settings</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                @endif
            </div>

            <div class="box box-default">
                <div class="box-header with-border">
                    <form method="GET" action="{{ route('admin.settlement_float.index') }}" class="form-inline" style="display:flex; gap:8px; flex-wrap:wrap;">
                        <input type="date" name="from_date" class="form-control input-sm" value="{{ request('from_date') }}">
                        <input type="date" name="to_date" class="form-control input-sm" value="{{ request('to_date') }}">
                        <select name="type" class="form-control input-sm">
                            <option value="">All Types</option>
                            @foreach($typeLabels as $key => $label)
                                <option value="{{ $key }}" {{ request('type') === $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="search" class="form-control input-sm" value="{{ request('search') }}" placeholder="Reference">
                        <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-search"></i> Filter</button>
                        <a href="{{ route('admin.settlement_float.index') }}" class="btn btn-default btn-sm">Reset</a>
                        <a href="{{ route('admin.settlement_float.export', request()->query()) }}" class="btn btn-success btn-sm"><i class="fa fa-download"></i> Export CSV</a>
                    </form>
                    @if($canManage)
                        <form method="POST" action="{{ route('admin.settlement_float.sync') }}" style="position:absolute; right:10px; top:10px;">
                            @csrf
                            <button type="submit" class="btn btn-default btn-sm"><i class="fa fa-refresh"></i> Sync now</button>
                        </form>
                    @endif
                </div>
                <div class="box-body table-responsive" style="padding:0;">
                    <table class="table table-bordered table-hover table-condensed" style="font-size:12px; margin:0;">
                        <thead style="background:#f5f5f5;">
                            <tr>
                                <th>Date / Time</th>
                                <th>Type</th>
                                <th class="text-right">Amount</th>
                                <th class="text-right">Balance After</th>
                                <th>Reference</th>
                                <th>Note</th>
                                <th>By</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($movements as $m)
                                <tr>
                                    <td style="white-space:nowrap;">{{ optional($m->created_at)->format('d M Y H:i:s') }}</td>
                                    <td>
                                        <span class="mv-type mv-{{ $m->type }}">{{ $typeLabels[$m->type] ?? $m->type }}</span>
                                        @if($m->is_open)<span class="label label-warning" title="Counted while pending; added back if it fails">pending</span>@endif
                                    </td>
                                    <td class="text-right {{ $m->amount < 0 ? 'amt-neg' : 'amt-pos' }}" style="white-space:nowrap;">
                                        {{ $m->amount < 0 ? '−' : '+' }}&#8358;{{ number_format(abs($m->amount), 2) }}
                                        @if($m->fee > 0)<div class="text-muted" style="font-size:10px;">incl. &#8358;{{ number_format($m->fee, 2) }} fee</div>@endif
                                    </td>
                                    <td class="text-right" style="white-space:nowrap;">&#8358;{{ number_format($m->balance_after, 2) }}</td>
                                    <td style="max-width:180px; word-break:break-all; font-size:11px;">{{ $m->reference ?: '—' }}</td>
                                    <td>{{ $m->note }}</td>
                                    <td>{{ $m->created_by }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted">No movements yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="box-footer">{{ $movements->links() }}</div>
            </div>
        @endif
    </section>
</div>
@endsection
