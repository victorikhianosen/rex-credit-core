@extends('layouts.admin')

@section('page-title', 'Fraud Review - Active Exceptions')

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

                @include('admin.fraud-review._subnav', ['active' => 'exceptions'])

                <p class="text-muted" style="margin-bottom:16px;">
                    Every reviewer-authored "don't re-flag this customer" record
                    currently in effect. Not shown here: revoked or expired
                    exceptions — those rules are back to applying normally.
                </p>

                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>Rule</th>
                                <th>Type</th>
                                <th>Reason</th>
                                <th>Created By</th>
                                <th>Expires</th>
                                <th style="width:100px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($exceptions as $exception)
                                @php
                                    $borrower = $borrowerNames[$exception->borrower_id] ?? null;
                                    $expiringSoon = $exception->expires_at && (int) $exception->expires_at->diffInDays(now(), true) <= 30;
                                @endphp
                                <tr>
                                    <td>
                                        @if ($borrower)
                                            <a href="/borrowers/kyc-review?borrower_id={{ $borrower->id }}">{{ $borrower->first_name }} {{ $borrower->last_name }}</a>
                                        @else
                                            #{{ $exception->borrower_id }}
                                        @endif
                                    </td>
                                    <td>{{ $exception->rule ?: 'All rules' }}</td>
                                    <td>
                                        @if ($exception->mode === 'suppress')
                                            <span class="label label-default">Suppressed entirely</span>
                                        @else
                                            <span class="label label-info">Threshold raised @if(!empty($exception->threshold_override['floor_amount'])) to ₦{{ number_format($exception->threshold_override['floor_amount'], 2) }} @endif</span>
                                        @endif
                                    </td>
                                    <td><small>{{ \Illuminate\Support\Str::limit($exception->reason, 80) }}</small></td>
                                    <td><small>{{ $exception->created_by_name }}</small></td>
                                    <td>
                                        {{ $exception->expires_at?->format('M j, Y') }}
                                        @if ($expiringSoon)
                                            <br><span class="label label-warning">Expiring soon</span>
                                        @endif
                                    </td>
                                    <td>
                                        <form method="POST" action="{{ route('admin.fraud_review.exceptions.revoke') }}" onsubmit="return confirm('Revoke this exception? The rule will start applying to this customer again.');">
                                            @csrf
                                            <input type="hidden" name="id" value="{{ $exception->id }}">
                                            <button type="submit" class="btn btn-danger btn-sm">Revoke</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center">No active exceptions.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{ $exceptions->links() }}

            </div>
        </div>
    </section>
</div>
@endsection
