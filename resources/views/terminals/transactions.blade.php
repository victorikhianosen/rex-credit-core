@extends('layouts.admin')

@section('page-title')
{{ __('Terminal Transactions') }}
@endsection

@section('content')
<div class="content-wrapper">
    @include('partials.search_bar')
    <section class="content-header">
        <h1>Terminal Transactions</h1>
    </section>

    <section class="content">
        <div class="row">
            <div class="col-sm-8">
                <form method="get" action="/terminals/transactions" class="form-inline">
                    <div class="form-group">
                        <select name="terminal_id" class="form-control">
                            <option value="">All Terminals</option>
                            @foreach($terminals as $terminal)
                            <option value="{{ $terminal->id }}" {{ (string) $selectedTerminalId === (string) $terminal->id ? 'selected' : '' }}>
                                {{ $terminal->serial_no }}{{ $terminal->terminal_id ? ' - ' . $terminal->terminal_id : '' }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="input-group" style="margin-left: 8px;">
                        <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Search transactions">
                        <span class="input-group-btn">
                            <button class="btn btn-default" type="submit">Search</button>
                        </span>
                    </div>
                </form>
            </div>
            <div class="col-sm-4 text-right">
                <a href="/terminals" class="btn btn-default">Back to Terminals</a>
            </div>
        </div>

        @if(!empty($totals))
        <div class="row" style="margin-top: 15px;">
            <div class="col-sm-4">
                <div class="small-box bg-aqua">
                    <div class="inner">
                        <h4>&#8358;{{ number_format((float) $totals['total_received'], 2) }}</h4>
                        <p>Total received (lifetime)</p>
                    </div>
                </div>
            </div>
            <div class="col-sm-4">
                <div class="small-box bg-green">
                    <div class="inner">
                        <h4>&#8358;{{ number_format((float) $totals['net_received'], 2) }}</h4>
                        <p>Net received (after fees / reversals)</p>
                    </div>
                </div>
            </div>
            <div class="col-sm-4">
                <div class="small-box bg-yellow">
                    <div class="inner">
                        <h4>&#8358;{{ number_format((float) $totals['today_total_received'], 2) }}</h4>
                        <p>Received today</p>
                    </div>
                </div>
            </div>
        </div>
        @endif

        <div class="box box-info" style="margin-top: 15px;">
            <div class="box-body table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Reference</th>
                            <th>Sub-Account</th>
                            <th>Type</th>
                            <th>Direction</th>
                            <th class="text-right">Amount</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $transaction)
                        @php
                            $isCredit = (float) $transaction->credit > 0;
                            $amount   = $isCredit ? (float) $transaction->credit : (float) $transaction->debit;
                        @endphp
                        <tr>
                            <td>{{ optional($transaction->transaction_date)->format('Y-m-d') ?? optional($transaction->created_at)->format('Y-m-d H:i') ?? '—' }}</td>
                            <td>{{ $transaction->reference ?? '—' }}</td>
                            <td>{{ $transaction->sub_account_number ?? $transaction->serial_no ?? '—' }}</td>
                            <td>{{ $transaction->category ?? $transaction->transaction_description ?? '—' }}</td>
                            <td>{{ $isCredit ? 'credit' : 'debit' }}</td>
                            <td class="text-right">{{ number_format($amount, 2) }}</td>
                            <td>{{ $transaction->status_id ?? '—' }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7">No terminal transactions found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="box-footer clearfix">
                {{ $transactions->links() }}
            </div>
        </div>
    </section>
</div>
@endsection
