@extends('layouts.admin')

@section('page-title')
{{ __('IPO Subscriptions') }}
@endsection

@section('content')
<div class="content-wrapper">
    @include('partials.search_bar')
    <section class="content-header">
        <h1>IPO Subscriptions</h1>
    </section>

    <section class="content">
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        <div class="row">
            <div class="col-sm-6">
                <form method="get" action="{{ route('ipo-subscriptions.index') }}" class="form-inline">
                    <div class="input-group">
                        <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Search reference, offer, investor">
                        <span class="input-group-btn">
                            <button class="btn btn-default" type="submit">Search</button>
                        </span>
                    </div>
                </form>
            </div>
        </div>

        <div class="box box-info" style="margin-top: 15px;">
            <div class="box-header with-border">
                <h3 class="box-title">All Subscriptions</h3>
                <div class="box-tools pull-right">
                    @if ($subscriptions->total() > 0)
                    <small class="text-muted">Showing {{ $subscriptions->firstItem() }}–{{ $subscriptions->lastItem() }} of {{ number_format($subscriptions->total()) }}</small>
                    @else
                    <small class="text-muted">No results</small>
                    @endif
                </div>
            </div>
            <div class="box-body table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Investor</th>
                            <th>Offer</th>
                            <th class="text-right">Units</th>
                            <th class="text-right">Amount</th>
                            <th>Broker</th>
                            <th>Payment Method</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($subscriptions as $subscription)
                        <tr>
                            <td>{{ $subscription->reference }}</td>
                            <td>{{ trim((optional($subscription->borrower)->first_name ?? '') . ' ' . (optional($subscription->borrower)->last_name ?? '')) ?: '—' }}</td>
                            <td>{{ $subscription->offer_name ?? $subscription->offer_id }}</td>
                            <td class="text-right">{{ number_format((int) $subscription->units) }}</td>
                            <td class="text-right">{{ $subscription->amount !== null ? number_format((float) $subscription->amount, 2) : '—' }}</td>
                            <td>{{ $subscription->broker_name ?? $subscription->broker_id ?? '—' }}</td>
                            <td>{{ $subscription->payment_method ?? '—' }}</td>
                            <td>
                                <span class="label
                                    @if($subscription->status === 'success') label-success
                                    @elseif($subscription->status === 'cancelled') label-default
                                    @elseif($subscription->status === 'failed') label-danger
                                    @else label-warning
                                    @endif">
                                    {{ ucfirst($subscription->status) }}
                                </span>
                            </td>
                            <td>{{ $subscription->created_at?->format('Y-m-d H:i') ?? '—' }}</td>
                            <td class="text-right">
                                @if($subscription->status !== 'cancelled')
                                <form method="POST" action="{{ route('ipo-subscriptions.cancel', $subscription->id) }}" style="display:inline;" onsubmit="return confirm('Mark subscription {{ $subscription->reference }} as cancelled? This does not reverse any payment or notify NGX.');">
                                    @csrf
                                    <button type="submit" class="btn btn-xs btn-danger">Cancel</button>
                                </form>
                                @else
                                &mdash;
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10">No IPO subscriptions found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="box-footer clearfix">
                {{ $subscriptions->links() }}
            </div>
        </div>
    </section>
</div>
@endsection
