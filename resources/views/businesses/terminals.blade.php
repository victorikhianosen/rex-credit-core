@extends('layouts.admin')

@section('page-title')
{{ __('Business Terminals') }}
@endsection

@section('content')
<div class="content-wrapper">
    @include('partials.search_bar')

    <section class="content-header">
        <h1>
            Business Terminals
            <div style="float:right;">Financial Date: {{ optional(\App\Models\Company::find(auth()->user()?->company_id))->business_date }}</div>
        </h1>
    </section>

    <section class="content">
        <div class="box box-info">
            <div class="box-header with-border">
                <h3 class="box-title">{{ $business->business_name ?? 'Business' }}</h3>
            </div>
            <div class="box-body">
                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul style="margin:0; padding-left: 18px;">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
            <div class="box-body table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>Serial No</th>
                            <th>Terminal ID</th>
                            <th>Status</th>
                            <th>Savings Account</th>
                            <th>State</th>
                            <th>City</th>
                            <th>Savings Sub-Account</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($terminals as $terminal)
                            <tr>
                                <td>{{ $terminal->serial_no ?? '—' }}</td>
                                <td>{{ $terminal->terminal_id ?? '—' }}</td>
                                <td>{{ $terminal->status ?? '—' }}</td>
                                <td>{{ $terminal->savings_account_number ?? '—' }}</td>
                                <td>{{ $terminal->state ?? '—' }}</td>
                                <td>{{ $terminal->city ?? '—' }}</td>
                                <td>
                                    @if($terminal->subAccount)
                                        {{ $terminal->subAccount->account_number }}
                                        <form method="POST" action="{{ route('businesses.detach-sub-account.store', base64_encode($business->id)) }}" style="display:inline;" onsubmit="return confirm('Unassign savings sub-account {{ $terminal->subAccount->account_number }} from this terminal?');">
                                            @csrf
                                            <input type="hidden" name="sub_account_id" value="{{ $terminal->subAccount->id }}">
                                            <button type="submit" class="btn btn-xs btn-default">Detach</button>
                                        </form>
                                    @else
                                        &mdash;
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">No terminals found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="box-footer clearfix">
                <a href="{{ route('businesses.index') }}" class="btn btn-default">Back to Businesses</a>
                <a href="{{ route('businesses.reassign-savings', base64_encode($business->id)) }}" class="btn btn-primary pull-right">Re-Assign Savings Account</a>
            </div>
        </div>
    </section>
</div>
@endsection
