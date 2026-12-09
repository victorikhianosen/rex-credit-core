@extends('layouts.admin')

@section('page-title')
{{ __('Re-Assign Savings Account') }}
@endsection

@section('content')
<div class="content-wrapper">
    @include('partials.search_bar')

    <section class="content-header">
        <h1>
            Re-Assign Savings Account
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

                <form method="POST" action="{{ route('businesses.reassign-savings.store', base64_encode($business->id)) }}">
                    @csrf
                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="savings_id">Savings Account</label>
                                <select class="form-control" name="savings_id" id="savings_id" required>
                                    <option value="">Select savings account</option>
                                    @foreach($savings as $account)
                                        <option value="{{ $account->id }}">
                                            {{ $account->account_number }} - {{ $account->account_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="terminal_id">Terminal</label>
                                <select class="form-control" name="terminal_id" id="terminal_id" required>
                                    <option value="">Select terminal</option>
                                    @foreach($terminals as $terminal)
                                        <option value="{{ $terminal->id }}">
                                            {{ $terminal->serial_no }}{{ $terminal->terminal_id ? ' - ' . $terminal->terminal_id : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary">Assign Savings Account</button>
                    <a href="{{ route('businesses.terminals', base64_encode($business->id)) }}" class="btn btn-default">Back to Terminals</a>
                </form>
            </div>
        </div>

        <div class="box box-info">
            <div class="box-header with-border">
                <h3 class="box-title">Reassign Savings Sub-Account to Terminal</h3>
            </div>
            <div class="box-body">
                <p class="text-muted">A sub-account with a terminal already assigned can't be reassigned here directly — unassign it first on the <a href="{{ route('businesses.terminals', base64_encode($business->id)) }}">Terminals</a> page.</p>
                <form method="POST" action="{{ route('businesses.reassign-sub-account.store', base64_encode($business->id)) }}">
                    @csrf
                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="sub_account_id">Savings Sub-Account</label>
                                <select class="form-control" name="sub_account_id" id="sub_account_id" required>
                                    <option value="">Select sub-account</option>
                                    @foreach($subAccounts as $account)
                                        <option value="{{ $account->id }}">
                                            {{ $account->account_number }} - {{ $account->account_name }}
                                            ({{ $account->terminal_id ? 'assigned to '.($account->terminal?->serial_no ?? $account->terminal_id) : 'unassigned' }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="sub_account_terminal_id">Terminal</label>
                                <select class="form-control" name="sub_account_terminal_id" id="sub_account_terminal_id" required>
                                    <option value="">Select terminal</option>
                                    @foreach($terminals as $terminal)
                                        <option value="{{ $terminal->id }}">
                                            {{ $terminal->serial_no }}{{ $terminal->terminal_id ? ' - ' . $terminal->terminal_id : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary">Assign Sub-Account</button>
                </form>
            </div>
        </div>
    </section>
</div>
@endsection
