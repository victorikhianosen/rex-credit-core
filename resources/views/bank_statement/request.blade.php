@extends('layouts.admin')

@section('page-title')
    {{ __('Request Bank Statement') }}
@endsection

@push('page-script')
    <link rel="stylesheet" type="text/css" href="/css/jquery.datepick_v2.css">
    <script type="text/javascript" src="/include/js/jquery.plugin.js"></script>
    <script type="text/javascript" src="/include/js/jquery.datepick.min.js"></script>
@endpush

@section('content')
    <div class="content-wrapper">
        @include('partials.search_bar')
        <section class="content-header">
            <h1>Request Bank Statement (myBankStatement)</h1>
        </section>

        <section class="content">
            <div class="box box-success">
                @if (session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif

                <form action="{{ route('bank-statement.submit') }}" class="form-horizontal" method="post">
                    @csrf
                    <input type="hidden" name="savings_id" value="{{ $savings_id }}">
                    @if ($loan_application_id)
                        <input type="hidden" name="loan_application_id" value="{{ $loan_application_id }}">
                    @endif

                    <div class="box-body">
                        <p>Fill in the customer's bank details to request their bank statement.</p>
                    </div>

                    <div class="box-body">
                        <div class="form-group">
                            <label class="col-sm-3 control-label">Customer Name:</label>
                            <div class="col-xs-9">
                                <input type="text" name="applicant_name" class="form-control"
                                    placeholder="Full name as on bank account"
                                    value="{{ old('applicant_name', trim(($borrower->first_name ?? '') . ' ' . ($borrower->last_name ?? ''))) }}" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="col-sm-3 control-label">Account Number:</label>
                            <div class="col-xs-9">
                                <input type="text" name="account_no" class="form-control"
                                    placeholder="10-digit NUBAN account number" value="{{ old('account_no') }}"
                                    maxlength="10" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="col-sm-3 control-label">Bank:</label>
                            <div class="col-xs-9">
                                <select class="form-control" name="bank_id" required>
                                    <option value="">-- Select Bank --</option>
                                    @foreach ($banks as $bank)
                                        <option value="{{ $bank['id'] }}" {{ old('bank_id') == $bank['id'] ? 'selected' : '' }}>
                                            {{ $bank['name'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="col-sm-3 control-label">Phone Number:</label>
                            <div class="col-xs-9">
                                <input type="text" name="phone" class="form-control"
                                    placeholder="Phone registered with bank e.g. 08012345678"
                                    value="{{ old('phone', $borrower->phone ?? '') }}" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="col-sm-3 control-label">Statement Period:</label>
                            <div class="col-xs-4">
                                <script>
                                    $(function() {
                                        $('#startDate, #endDate').datepick({
                                            onSelect: customRange,
                                            showTrigger: '#calImg',
                                            dateFormat: 'dd-M-yyyy'
                                        });

                                        function customRange(dates) {
                                            if (this.id == 'startDate') {
                                                $('#endDate').datepick('option', 'minDate', dates[0] || null);
                                            } else {
                                                $('#startDate').datepick('option', 'maxDate', dates[0] || null);
                                            }
                                        }
                                    });
                                </script>
                                <input type="text" name="start_date" class="form-control" id="startDate"
                                    placeholder="Start Date: dd-MMM-yyyy" value="{{ old('start_date') }}" required>
                            </div>
                            <div class="col-xs-5">
                                <input type="text" name="end_date" class="form-control" id="endDate"
                                    placeholder="End Date: dd-MMM-yyyy" value="{{ old('end_date') }}" required>
                            </div>
                            <div class="col-sm-offset-3 col-xs-12">
                                <small>Date format: dd-MMM-yyyy (e.g. 01-Jan-2025)</small>
                            </div>
                        </div>
                    </div>

                    <div class="box-footer">
                        <span class="input-group-btn">
                            <a href="{{ url('/savings/generate_savings_statement?savings_id=' . $savings_id) }}"
                                class="btn bg-purple btn-flat pull-left">Back</a>
                            <button type="submit" class="btn bg-olive btn-flat pull-right">Request Statement</button>
                        </span>
                    </div>
                </form>
            </div>
        </section>
    </div>
@endsection
