@extends('layouts.admin')

@section('page-title', 'Watch List - Flagged Transactions')

@section('content')
<div class="content-wrapper">
    @include('partials.search_bar')

    <section class="content-header">
        <h1>Watch List</h1>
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

                @include('admin.watchlist._subnav', ['active' => 'transactions'])

                <p class="text-muted" style="margin-bottom:16px;">
                    Savings, outward transfer, and repayment activity from customers currently on the
                    <a href="{{ route('admin.watchlist.index') }}">Watch List</a>.
                </p>

                {{-- Review status summary --}}
                <div class="row" style="margin-bottom:16px;">
                    @php
                        $summaryTabs = [
                            ''         => ['label' => 'All',      'cls' => 'default', 'icon' => 'fa-list-alt'],
                            'pending'  => ['label' => 'Pending',  'cls' => 'yellow',  'icon' => 'fa-clock-o'],
                            'approved' => ['label' => 'Approved', 'cls' => 'green',   'icon' => 'fa-check-circle'],
                            'rejected' => ['label' => 'Rejected', 'cls' => 'red',     'icon' => 'fa-ban'],
                        ];
                    @endphp
                    @foreach($summaryTabs as $key => $tab)
                        <div class="col-xs-6 col-sm-3" style="margin-bottom:16px; padding-left:8px; padding-right:8px;">
                            <div class="small-box bg-{{ $tab['cls'] }}" style="padding:8px;">
                                <div class="inner">
                                    <h3>{{ $key ? ($counts[$key]->total ?? 0) : $counts->sum('total') }}</h3>
                                    <p>{{ $tab['label'] }}</p>
                                </div>
                                <div class="icon"><i class="fa {{ $tab['icon'] }}"></i></div>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Type tabs --}}
                <div class="row" style="margin-bottom:16px;">
                    @php
                        $typeTabs = [
                            ''                 => 'All Types',
                            'savings'          => 'Savings',
                            'outward_transfer' => 'Outward Transfers',
                            'repayment'        => 'Repayments',
                        ];
                        $currentType = $type ?? '';
                    @endphp
                    @foreach($typeTabs as $key => $label)
                        @php $active = $currentType === $key; @endphp
                        <div class="col-xs-6 col-sm-3" style="margin-bottom:6px;">
                            <a href="{{ route('admin.watchlist.transactions', array_filter(['type' => $key ?: null, 'review_status' => $reviewStatus, 'search' => $search])) }}"
                               class="btn btn-{{ $active ? 'primary' : 'default' }} btn-block btn-sm">
                                {{ $label }}
                            </a>
                        </div>
                    @endforeach
                </div>

                {{-- Review status filter + search --}}
                <form method="GET" action="{{ route('admin.watchlist.transactions') }}" style="margin-bottom:16px;">
                    @if($type) <input type="hidden" name="type" value="{{ $type }}"> @endif
                    <div class="row">
                        <div class="col-sm-3">
                            <select name="review_status" class="form-control input-sm" onchange="this.form.submit()">
                                <option value="" {{ !$reviewStatus ? 'selected' : '' }}>All Review Statuses</option>
                                <option value="pending" {{ $reviewStatus === 'pending' ? 'selected' : '' }}>Pending</option>
                                <option value="approved" {{ $reviewStatus === 'approved' ? 'selected' : '' }}>Approved</option>
                                <option value="rejected" {{ $reviewStatus === 'rejected' ? 'selected' : '' }}>Rejected</option>
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <div class="input-group">
                                <input type="text" class="form-control" name="search" value="{{ $search }}"
                                       placeholder="Search by customer name or phone...">
                                <span class="input-group-btn">
                                    <button class="btn btn-default" type="submit">Search</button>
                                    @if($search)
                                        <a href="{{ route('admin.watchlist.transactions', array_filter(['type' => $type, 'review_status' => $reviewStatus])) }}"
                                           class="btn btn-default">Clear</a>
                                    @endif
                                </span>
                            </div>
                        </div>
                    </div>
                </form>

                <table class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Customer</th>
                            <th>Type</th>
                            <th>Amount</th>
                            <th>Description</th>
                            <th>Date</th>
                            <th>Review Status</th>
                            <th style="width:220px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($transactions as $t)
                            @php
                                $typeLabels = [
                                    'savings' => ['label' => 'Savings', 'cls' => 'default'],
                                    'outward_transfer' => ['label' => 'Outward Transfer', 'cls' => 'info'],
                                    'repayment' => ['label' => 'Repayment', 'cls' => 'primary'],
                                ];
                                $typeInfo = $typeLabels[$t->transaction_type] ?? ['label' => $t->transaction_type, 'cls' => 'default'];
                                $statusCls = match($t->review_status) {
                                    'approved' => 'success',
                                    'rejected' => 'danger',
                                    default    => 'warning',
                                };
                            @endphp
                            <tr>
                                <td>{{ $t->transaction_id }}</td>
                                <td>
                                    <a href="/borrowers/kyc-review?borrower_id={{ $t->borrower_id }}">{{ $t->borrower_name ?: '—' }}</a><br>
                                    <small class="text-muted">{{ $t->borrower_phone }}</small>
                                </td>
                                <td>
                                    <span class="label label-{{ $typeInfo['cls'] }}">{{ $typeInfo['label'] }}</span><br>
                                    <small class="text-muted">{{ $t->sub_type }}</small>
                                </td>
                                <td>&#8358;{{ number_format($t->amount, 2) }}</td>
                                <td>{{ \Illuminate\Support\Str::limit($t->description, 60) ?: '—' }}</td>
                                <td>
                                    {{ \Carbon\Carbon::parse($t->transaction_date ?? $t->created_at)->format('M j, Y') }}
                                </td>
                                <td>
                                    <span class="label label-{{ $statusCls }}">{{ ucfirst($t->review_status) }}</span>
                                    @if($t->review_status !== 'pending' && $t->reviewed_at)
                                        <br><small class="text-muted">{{ \Carbon\Carbon::parse($t->reviewed_at)->format('M j, Y H:i') }}</small>
                                    @endif
                                    @if($t->review_notes)
                                        <br><small class="text-muted">{{ $t->review_notes }}</small>
                                    @endif
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('admin.watchlist.review') }}" style="display:inline-block; width:100%;"
                                          onsubmit="return confirm('Are you sure?');">
                                        @csrf
                                        <input type="hidden" name="transaction_type" value="{{ $t->transaction_type }}">
                                        <input type="hidden" name="transaction_id" value="{{ $t->transaction_id }}">
                                        <input type="hidden" name="borrower_id" value="{{ $t->borrower_id }}">
                                        <input type="text" name="notes" class="form-control input-sm" placeholder="Notes (optional)" style="margin-bottom:4px;">
                                        <div class="btn-group btn-group-justified">
                                            <div class="btn-group">
                                                <button type="submit" name="decision" value="approved" class="btn btn-success btn-sm">Approve</button>
                                            </div>
                                            <div class="btn-group">
                                                <button type="submit" name="decision" value="rejected" class="btn btn-danger btn-sm">Reject</button>
                                            </div>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center">No flagged transactions found.</td></tr>
                        @endforelse
                    </tbody>
                </table>

                {{ $transactions->links() }}

            </div>
        </div>
    </section>
</div>
@endsection
