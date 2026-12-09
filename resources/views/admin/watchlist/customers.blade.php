@extends('layouts.admin')

@section('page-title', 'Watch List - Customers')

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

                @include('admin.watchlist._subnav', ['active' => 'customers'])

                <p class="text-muted" style="margin-bottom:16px;">
                    Customers currently on the Watch List. Toggle a customer onto the Watch List from their
                    <a href="/borrowers/kyc-review">KYC Review page</a>. Once watchlisted, their savings, outward
                    transfer, and repayment activity appears on the
                    <a href="{{ route('admin.watchlist.transactions') }}">Flagged Transactions</a> page.
                </p>

                <h4>Watchlisted Customers ({{ $watchlistedCustomers->total() }})</h4>
                <table class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Reason</th>
                            <th>Added</th>
                            <th>Added By</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($watchlistedCustomers as $c)
                            <tr>
                                <td>
                                    <a href="/borrowers/kyc-review?borrower_id={{ $c->id }}">{{ trim($c->first_name . ' ' . $c->last_name) ?: '—' }}</a><br>
                                    <small class="text-muted">{{ $c->phone }}</small>
                                </td>
                                <td>{{ $c->watchlist_reason ?: '—' }}</td>
                                <td>{{ $c->watchlisted_at ? \Carbon\Carbon::parse($c->watchlisted_at)->format('M j, Y H:i') : '—' }}</td>
                                <td>{{ $c->watchlisted_by_name ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center">No customers on the Watch List.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                {{ $watchlistedCustomers->links() }}

            </div>
        </div>
    </section>
</div>
@endsection
