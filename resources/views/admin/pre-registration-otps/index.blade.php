@extends('layouts.admin')

@section('page-title', 'Onboarding OTPs')

@section('content')
<div class="content-wrapper">
    @include('partials.search_bar')

    <section class="content-header">
        <h1>Onboarding OTPs</h1>
    </section>

    <section class="content">
        <div class="box box-default">
            <div class="box-body">
                <p class="text-muted">
                    OTPs sent to customers during onboarding (pre-registration), latest first. Viewing this
                    page is audit-logged.
                </p>

                <form method="GET" action="{{ route('admin.pre_registration_otps.index') }}" style="margin-bottom:16px;">
                    <div class="row">
                        <div class="col-sm-4">
                            <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Name, email or phone">
                        </div>
                        <div class="col-sm-2">
                            <button type="submit" class="btn btn-primary">Search</button>
                            <a href="{{ route('admin.pre_registration_otps.index') }}" class="btn btn-default">Reset</a>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Channel</th>
                                <th>Status</th>
                                <th>Last Sent</th>
                                <th>Expires</th>
                                <th>OTP</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($rows as $r)
                                @php
                                    if ($r->completed_at) {
                                        $status = ['Completed', 'label-success'];
                                    } elseif ($r->verified_at) {
                                        $status = ['Verified', 'label-info'];
                                    } elseif ($r->expires_at && \Carbon\Carbon::parse($r->expires_at)->isPast()) {
                                        $status = ['Expired', 'label-danger'];
                                    } else {
                                        $status = ['Pending', 'label-warning'];
                                    }
                                @endphp
                                <tr>
                                    <td>
                                        @if ($r->borrower_id)
                                            <a href="/borrowers/kyc-review?borrower_id={{ $r->borrower_id }}">{{ $r->customer_name ?: 'Borrower #' . $r->borrower_id }}</a>
                                        @else
                                            {{ $r->customer_name ?: '—' }}
                                        @endif
                                    </td>
                                    <td>{{ $r->email }}</td>
                                    <td>{{ $r->phone ?: '—' }}</td>
                                    <td>{{ $r->channel ?: 'email' }}</td>
                                    <td><span class="label {{ $status[1] }}">{{ $status[0] }}</span></td>
                                    <td>{{ $r->updated_at ? \Carbon\Carbon::parse($r->updated_at)->format('d M Y, h:i A') : '—' }}</td>
                                    <td>{{ $r->expires_at ? \Carbon\Carbon::parse($r->expires_at)->format('d M Y, h:i A') : '—' }}</td>
                                    <td style="white-space:nowrap;">
                                        <span style="font-family:monospace; font-size:16px; letter-spacing:2px;">{{ $r->code ?: 'unreadable' }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="text-center text-muted">No onboarding OTPs found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{ $rows->links() }}
            </div>
        </div>
    </section>
</div>

@endsection
