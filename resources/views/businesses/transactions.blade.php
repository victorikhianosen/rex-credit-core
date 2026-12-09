@extends('layouts.admin')

@section('page-title')
{{ __('Business Transactions') }}
@endsection

@section('content')
<div class="content-wrapper">
    @include('partials.search_bar')
    <section class="content-header">
        <h1>
            Business Transactions
            <div style="float:right;">Financial Date: {{ optional(\App\Models\Company::find(auth()->user()?->company_id))->business_date }}</div>
        </h1>
    </section>

    <section class="content">
        <div class="row">
            <div class="col-sm-8">
                <form method="get" action="{{ route('businesses.transactions', base64_encode($business->id)) }}" class="form-inline">
                    <div class="form-group">
                        <select name="terminal_id" class="form-control">
                            <option value="">All Terminals (Business)</option>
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
                <a href="{{ route('businesses.index') }}" class="btn btn-default">Back to Businesses</a>
            </div>
        </div>

        <div class="box box-info" style="margin-top: 15px;">
            <div class="box-body table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Reference</th>
                            <th>Account</th>
                            <th>Borrower</th>
                            <th>Type</th>
                            <th class="text-right">Amount</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $transaction)
                            <tr>
                                <td>
                                    @if($transaction->transaction_date)
                                        {{ $transaction->transaction_date->format('Y-m-d') }}
                                        {{ $transaction->transaction_time ? date('g:i a', strtotime($transaction->transaction_time)) : '' }}
                                    @else
                                        {{ $transaction->created_at?->format('Y-m-d g:i a') ?? '—' }}
                                    @endif
                                </td>
                                <td>{{ $transaction->reference ?? '—' }}</td>
                                <td>{{ optional($transaction->savings)->account_number ?? '—' }}</td>
                                <td>{{ trim((optional($transaction->borrower)->first_name ?? '') . ' ' . (optional($transaction->borrower)->last_name ?? '')) ?: '—' }}</td>
                                <td>{{ $transaction->transaction_type ?? '—' }}</td>
                                <td class="text-right">
                                    {{ number_format((float) ($transaction->transaction_amount ?? $transaction->credit ?? $transaction->debit ?? 0), 2) }}
                                </td>
                                <td>{{ $transaction->status_id ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">No transactions found.</td>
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
