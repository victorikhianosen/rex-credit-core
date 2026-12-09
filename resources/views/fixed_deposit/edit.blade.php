@extends('layouts.admin')

@section('page-title')
    {{ __('Edit Fixed Deposit') }}
@endsection

@push('page-script')
    <link rel="stylesheet" type="text/css" href="/css/jquery.datepick_v2.css">
    <script type="text/javascript" src="/include/js/jquery.plugin.js"></script>
    <script type="text/javascript" src="/include/js/jquery.datepick.min.js"></script>
    <script src="/include/js/cleave.min.js"></script>
@endpush

@section('content')
<div class="content-wrapper">
    @include('partials.search_bar')

    <section class="content-header">
        <h1>Edit Fixed Deposit <small>#{{ $deposit->id }} — {{ $deposit->fd_account_no }}</small></h1>
    </section>

    <section class="content">
        <div class="box box-info">
            <div class="box-body">

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('fixed_deposits.update', $deposit->id) }}" method="POST" class="form-horizontal" id="form">
                    @csrf
                    @method('PUT')

                    <div class="panel panel-default">
                        <div class="panel-body bg-gray text-bold">Core Details</div>
                    </div>

                    <div class="form-group">
                        <label class="col-sm-3 control-label">Deposit Amount</label>
                        <div class="col-sm-5">
                            <input type="text" name="amount" class="form-control numeral"
                                value="{{ old('amount', number_format((float)$deposit->amount, 2, '.', '')) }}" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="col-sm-3 control-label">Interest Rate (%)</label>
                        <div class="col-sm-5">
                            <input type="text" name="interest_rate" class="form-control"
                                value="{{ old('interest_rate', $deposit->interest_rate) }}" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="col-sm-3 control-label">Duration (Days)</label>
                        <div class="col-sm-5">
                            <input type="number" name="duration_days" class="form-control" min="1"
                                value="{{ old('duration_days', $deposit->duration_days) }}" required>
                            <small class="text-muted">Maturity date will be recalculated from start date + duration.</small>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="col-sm-3 control-label">Start Date</label>
                        <div class="col-sm-5">
                            <input type="text" name="start_date" class="form-control date_select" id="inputStartDate"
                                placeholder="dd/mm/yyyy"
                                value="{{ old('start_date', $deposit->start_date ? \Carbon\Carbon::parse($deposit->start_date)->format('d/m/Y') : '') }}" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="col-sm-3 control-label">Description</label>
                        <div class="col-sm-5">
                            <textarea name="deposit_description" class="form-control" rows="2">{{ old('deposit_description', $deposit->deposit_description) }}</textarea>
                        </div>
                    </div>

                    <div class="panel panel-default">
                        <div class="panel-body bg-gray text-bold">Rollover &amp; Payment Options</div>
                    </div>

                    <div class="form-group">
                        <label class="col-sm-3 control-label">Rollover Option</label>
                        <div class="col-sm-7">
                            @php $rollover = old('roll_over_option', $deposit->roll_over_option); @endphp
                            <div class="radio">
                                <label>
                                    <input type="radio" name="roll_over_option" value="no_rollover"
                                        {{ $rollover == 'no_rollover' ? 'checked' : '' }}>
                                    No Rollover
                                </label>
                            </div>
                            <div class="radio">
                                <label>
                                    <input type="radio" name="roll_over_option" value="only_principal"
                                        {{ $rollover == 'only_principal' ? 'checked' : '' }}>
                                    Rollover Principal Only
                                </label>
                            </div>
                            <div class="radio">
                                <label>
                                    <input type="radio" name="roll_over_option" value="roll_over_with_interest"
                                        {{ $rollover == 'roll_over_with_interest' ? 'checked' : '' }}>
                                    Rollover Principal with Interest
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="col-sm-3 control-label">Interest Payment Type</label>
                        <div class="col-sm-5">
                            <select name="interest_payment_type" class="form-control" required>
                                <option value="">— Select —</option>
                                @php $ipt = old('interest_payment_type', $deposit->interest_payment_type); @endphp
                                <option value="upfront" {{ $ipt == 'upfront' ? 'selected' : '' }}>Upfront — Pay Interest at Booking</option>
                                <option value="drop_interest_monthly" {{ $ipt == 'drop_interest_monthly' ? 'selected' : '' }}>Drop Interest Monthly</option>
                                <option value="end_of_contract" {{ $ipt == 'end_of_contract' ? 'selected' : '' }}>End of Contract — Pay at Maturity</option>
                            </select>
                        </div>
                    </div>

                    <div class="panel panel-default">
                        <div class="panel-body bg-gray text-bold">Tax &amp; Penalties</div>
                    </div>

                    <div class="form-group">
                        <label class="col-sm-3 control-label">WHT Rate (%) at Maturity</label>
                        <div class="col-sm-5">
                            <input type="text" name="withholding_tax_rate" class="form-control"
                                value="{{ old('withholding_tax_rate', $deposit->withholding_tax_rate) }}"
                                placeholder="0.00">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="col-sm-3 control-label">Penalty Rate (%) for Early Liquidation</label>
                        <div class="col-sm-5">
                            <input type="text" name="penalty_rate" class="form-control"
                                value="{{ old('penalty_rate', $deposit->penalty_rate) }}"
                                placeholder="0.00">
                        </div>
                    </div>

                    <div class="box-footer">
                        <a href="{{ route('fixed-deposits.show', $deposit->id) }}" class="btn btn-default">Back</a>
                        <button type="submit" class="btn btn-info pull-right submit-button">Save Changes</button>
                    </div>
                </form>

            </div>
        </div>
        <script>$("#pre_loader").hide();</script>
    </section>
</div>
@endsection

@push('script')
<script src="/include/js/cleave.min.js"></script>
<script>
    $('.numeral').toArray().forEach(function (field) {
        new Cleave(field, { numeral: true, numeralDecimalMark: '.', delimiter: ',' });
    });

    $(function () {
        $('.date_select').datepick({
            dateFormat: 'dd/mm/yyyy',
            yearRange: 'c-20:c+20',
            minDate: '01/01/1980'
        });
    });

    $('#form').on('submit', function () {
        $('.submit-button').prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Saving...');
        return true;
    });
</script>
@endpush
