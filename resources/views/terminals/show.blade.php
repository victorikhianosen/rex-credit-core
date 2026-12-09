@extends('layouts.admin')

@section('page-title')
{{ __('Terminal Details') }}
@endsection

@section('content')
<div class="content-wrapper">
    @include('partials.search_bar')
    <section class="content-header">
        <h1>Terminal Details</h1>
    </section>

    <section class="content">
        <div class="box box-info">
            <div class="box-body">
                <table class="table table-striped">
                    <tbody>
                        <tr>
                            <th>Serial No</th>
                            <td>{{ $terminal->serial_no }}</td>
                        </tr>
                        <tr>
                            <th>Terminal ID</th>
                            <td>{{ $terminal->terminal_id ?? '—' }}</td>
                        </tr>
                        <tr>
                            <th>Merchant ID</th>
                            <td>{{ $terminal->merchant_id ?? '—' }}</td>
                        </tr>
                        <tr>
                            <th>Terminal Model</th>
                            <td>{{ $terminal->terminal_model ?? '—' }}</td>
                        </tr>
                        <tr>
                            <th>Terminal App Version</th>
                            <td>{{ $terminal->terminal_app_version ?? '—' }}</td>
                        </tr>
                        <tr>
                            <th>Base App Version</th>
                            <td>{{ $terminal->base_app_version ?? '—' }}</td>
                        </tr>
                        <tr>
                            <th>Status</th>
                            <td>{{ $terminal->status ?? '—' }}</td>
                        </tr>
                        <tr>
                            <th>Geo Location</th>
                            <td>{{ $terminal->geo_location ?? '—' }}</td>
                        </tr>
                        <tr>
                            <th>State</th>
                            <td>{{ $terminal->state ?? '—' }}</td>
                        </tr>
                        <tr>
                            <th>City</th>
                            <td>{{ $terminal->city ?? '—' }}</td>
                        </tr>
                        <tr>
                            <th>Business</th>
                            <td>{{ optional($terminal->business)->business_name ?? '—' }}</td>
                        </tr>
                        <tr>
                            <th>Savings Account</th>
                            <td>{{ $terminal->savings_account_number ?? optional($terminal->savings)->account_number ?? '—' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="box-footer">
                <a href="/terminals/{{ $terminal->id }}/edit" class="btn btn-primary">Edit</a>
                <a href="{{ route('terminals.sub-accounts', $terminal) }}" class="btn btn-info">Savings Sub-Account</a>
                <a href="{{ route('terminals.transactions.show', $terminal) }}" class="btn btn-default">Transactions</a>
                <a href="/terminals" class="btn btn-default">Back</a>
            </div>
        </div>
    </section>
</div>
@endsection
