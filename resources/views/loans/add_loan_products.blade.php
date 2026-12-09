@extends('layouts.admin')

@section('page-title')
{{__('Home Branch')}}
@endsection


@push('page-script')
<link rel="stylesheet" type="text/css" href="/css/jquery.datepick_v2.css">
<script type="text/javascript" src="/include/js/jquery.plugin.js"></script>
<script type="text/javascript" src="/include/js/jquery.datepick.min.js"></script>
<script type="text/javascript" src="/include/js/jquery.numeric.js"></script>
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.css" />

<script type="text/javascript" src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.js"></script>
<script src="/include/js/cleave.min.js"></script>
@endpush

@section('content')
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">

    @include('partials.search_bar')

    <!-- Content Header (Page header) -->
    <section class="content-header">
        <h1>Edit Loan Product
            <!-- <small><a href="/support/solutions/articles/17000013634-add-loan-product" target="_blank">Help</a></small> -->
        </h1>
    </section>

    <!-- Main content -->
    <section class="content">

        @include('partials.flash')

        <div class="box box-info">
            <form action="/add_loan_products" class="form-horizontal" method="post" enctype="multipart/form-data" onSubmit="return selectAll()" id="form">
                @csrf
                <input type="hidden" name="back_url" value="">
                <input type="hidden" name="loan_product_id" value="{{$loan_product_id}}">
                <div class="box-body">
                    <div class="panel panel-default">
                        <div class="panel-body bg-gray text-bold">Required Field:</div>
                    </div>
                    <div class="form-group">
                        <label for="inputName" class="col-sm-3 control-label">Loan Product Name</label>
                        <div class="col-sm-5">
                            <input type="text" name="loan_product_name" class="form-control" id="inputName" placeholder="Loan Product Name" value="{{ old('loan_product_name', $loan_product->loan_product_name ?? '') }}" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputBranch" class="col-sm-3 control-label">Access to Branch</label>
                        <div class="col-sm-9">
                            <select data-placeholder="Select Branches" class="form-control branches_select" id="BranchSelect" name="branches[]" multiple>
                                @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" {{ in_array($branch->id, old('branches', isset($loan_product) && $loan_product->branch_ids ? explode(',', $loan_product->branch_ids) : [])) ? 'selected' : '' }}>
                                    {{ $branch->branch_name }}
                                </option>
                                @endforeach
                            </select>
                            <div class="callout callout-danger">
                                <p><b>Warning:</b> Click in the box above to select multiple branches. If you do not select any branch, then this loan product will not be available to any branch. </p>
                            </div>

                        </div>
                    </div>

                    <div class="row row-grid">
                        <div id="pre_loader_loan_product" style="display: none;">
                            <div style="text-align:center; font-weight:bold;font-style:italic;">
                                <i class='fa fa-spinner fa-spin '></i> Loading Loan Details. Please Wait..<br><br>
                            </div>
                        </div>
                    </div>

                    <div class="panel panel-default">
                        <div class="panel-body bg-gray text-bold">Advance Settings (optional):</div>
                    </div>

                    <div class="form-group">
                        <div class="col-sm-5 margin">
                            <label class="text-bold text-blue">
                                <h4>
                                    <input type="checkbox" name="loan_enable_parameters" value="Show" class="show_hide"> <b>Enable Below Parameters</b>
                                </h4>
                            </label>
                        </div>
                    </div>

                    <div class="well well-sm">Please note that all of the below fields are optional. You can leave the fields empty if you do not want to place any restriction.</div>

                    <div class="slidingDiv">
                        <hr>
                        <p class="text-red margin"><b>Loan Release Date:</b></p>
                        <div class="form-group">
                            <label for="inputDefaultLoanReleasedDate" class="col-sm-3 control-label">Set Loan Released Date to Today's date</label>
                            <div class="col-sm-5">
                                <div class="radio">
                                    <label>
                                        <input type="radio" name="default_loan_released_date" id="inputDefaultLoanReleasedDateNo" value="0" {{ old('default_loan_released_date', $loan_product->set_release_date ?? 0) == 0 ? 'checked' : '' }}> No
                                    </label>
                                    &nbsp;&nbsp;&nbsp;&nbsp;
                                    <label>
                                        <input type="radio" name="default_loan_released_date" id="inputDefaultLoanReleasedDateYes" value="1" {{ old('default_loan_released_date', $loan_product->set_release_date ?? 0) == 1 ? 'checked' : '' }}> Yes
                                    </label>
                                </div>
                                If you select Yes, the Loan Released Date on the Add Loan page will be auto-filled with today's date.
                            </div>
                        </div>

                        <hr>
                        <p class="text-red margin"><b>Principal Amount:</b></p>

                        <div class="form-group">
                            <label for="inputDisbursedById" class="col-sm-3 control-label">Disbursed By</label>
                            <div class="col-sm-5">
                                @foreach ($disbursedByOptions as $option)
                                <div class="checkbox">
                                    <label>
                                        <input class="inputDisbursedById" type="checkbox" name="loan_disbursed_by_id[]" value="{{ $option }}" {{ in_array($option, old('loan_disbursed_by_id', isset($loan_product) && $loan_product->disbursed_by ? explode(',', $loan_product->disbursed_by) : [])) ? 'checked' : '' }}>
                                        {{ ucfirst($option) }}
                                    </label>
                                </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="inputMinLoanPrincipalAmount" class="col-sm-3 control-label">Minimum Principal Amount</label>
                            <div class="col-sm-5">
                                <input type="text" name="min_loan_principal_amount" class="form-control numeral" id="inputMinLoanPrincipalAmount" placeholder="Minimum Amount" value="{{ old('min_loan_principal_amount', $loan_product->minimum_principal_amount ?? '0') }}">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="inputDefaultLoanPrincipalAmount" class="col-sm-3 control-label">Default Principal Amount</label>
                            <div class="col-sm-5">
                                <input type="text" name="default_loan_principal_amount" class="form-control numeral" id="inputDefaultLoanPrincipalAmount" placeholder="Default Amount" value="{{ old('default_loan_principal_amount', $loan_product->default_principal_amount ?? '0') }}">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="inputMaxLoanPrincipalAmount" class="col-sm-3 control-label">Maximum Principal Amount</label>
                            <div class="col-sm-5">
                                <input type="text" name="max_loan_principal_amount" class="form-control numeral" id="inputMaxLoanPrincipalAmount" placeholder="Maximum Amount" value="{{ old('max_loan_principal_amount', $loan_product->maximum_principal_amount ?? '0') }}">
                            </div>
                        </div>

                        <hr>
                        <p class="text-red margin"><b>Interest:</b></p>

                        <div class="form-group">
                            <label for="inputLoanInterestMethod" class="col-sm-3 control-label">Interest Method</label>
                            <div class="col-sm-5">
                                <select class="form-control" name="loan_interest_method" id="inputLoanInterestMethod" onChange="enableDisableMethod();">
                                    <option value=""></option>
                                    <option value="flat_rate" {{ old('loan_interest_method', $loan_product->interest_method ?? '') == 'flat_rate' ? 'selected' : '' }}> Flat Rate</option>
                                    <option value="reducing_rate_equal_installments" {{ old('loan_interest_method', $loan_product->interest_method ?? '') == 'reducing_rate_equal_installments' ? 'selected' : '' }}>Reducing Balance - Equal Installments</option>
                                    <option value="reducing_rate_equal_principal" {{ old('loan_interest_method', $loan_product->interest_method ?? '') == 'reducing_rate_equal_principal' ? 'selected' : '' }}>Reducing Balance - Equal Principal</option>
                                    <option value="interest_only" {{ old('loan_interest_method', $loan_product->interest_method ?? '') == 'interest_only' ? 'selected' : '' }}>Interest-Only</option>
                                    <option value="compound_interest" {{ old('loan_interest_method', $loan_product->interest_method ?? '') == 'compound_interest' ? 'selected' : '' }}>Compound Interest</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="inputLoanInterestType" class="col-sm-3 control-label">Interest Type</label>
                            <div class="col-sm-5">
                                <div class="radio">
                                    <label>
                                        <input type="radio" name="loan_interest_type" id="inputInterestTypePercentage" value="percentage" {{ old('loan_interest_type', $loan_product->interest_type ?? 'percentage') == 'percentage' ? 'checked' : '' }}> I want Interest to be percentage % based
                                    </label>
                                </div>
                                <div class="radio">
                                    <label>
                                        <input type="radio" name="loan_interest_type" id="inputInterestTypeFixed" value="fixed" {{ old('loan_interest_type', $loan_product->interest_type ?? '') == 'fixed' ? 'checked' : '' }}> I want Interest to be a fixed amount Per Cycle
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="inputLoanInterestPeriod" id="inputLoanInterestLabel" class="col-sm-3 control-label">Loan Interest Period</label>
                        <div class="col-sm-5">
                            <select class="form-control" name="loan_interest_period" id="inputLoanInterestPeriod" onChange="setInterestPeriod();">
                                <option value=""></option>
                                <option value="Day" {{ old('loan_interest_period', $loan_product->loan_interest_period ?? '') == 'Day' ? 'selected' : '' }}>Per Day</option>
                                <option value="Week" {{ old('loan_interest_period', $loan_product->loan_interest_period ?? '') == 'Week' ? 'selected' : '' }}>Per Week</option>
                                <option value="Month" {{ old('loan_interest_period', $loan_product->loan_interest_period ?? '') == 'Month' ? 'selected' : '' }}>Per Month</option>
                                <option value="Year" {{ old('loan_interest_period', $loan_product->loan_interest_period ?? '') == 'Year' ? 'selected' : '' }}>Per Year</option>
                                <option value="Loan" {{ old('loan_interest_period', $loan_product->loan_interest_period ?? '') == 'Loan' ? 'selected' : '' }}>Per Loan</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputMinLoanInterest" id="inputMinLoanInterestLabel" class="col-sm-3 control-label">Minimum Loan Interest</label>
                        <div class="col-sm-2">
                            <input type="text" name="min_loan_interest" class="form-control decimal-4-places" id="inputMinLoanInterest" placeholder="" value="{{ old('min_loan_interest', $loan_product->minimum_loan_interest ?? '0') }}">
                        </div>
                        <div class="col-sm-3">
                            <div id="inputMinInterestPeriod" class="margin">
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputDefaultLoanInterest" id="inputDefaultLoanInterestLabel" class="col-sm-3 control-label">Default Loan Interest</label>
                        <div class="col-sm-2">
                            <input type="text" name="default_loan_interest" class="form-control decimal-4-places" id="inputDefaultLoanInterest" placeholder="" value="{{ old('default_loan_interest', $loan_product->default_loan_interest ?? '0') }}">
                        </div>
                        <div class="col-sm-3">
                            <div id="inputDefaultInterestPeriod" class="margin">
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputMaxLoanInterest" id="inputMaxLoanInterestLabel" class="col-sm-3 control-label">Maximum Loan Interest</label>
                        <div class="col-sm-2">
                            <input type="text" name="max_loan_interest" class="form-control decimal-4-places" id="inputMaxLoanInterest" placeholder="" value="{{ old('max_loan_interest', $loan_product->maximum_loan_interest ?? '0') }}">
                        </div>
                        <div class="col-sm-3">
                            <div id="inputMaxInterestPeriod" class="margin">
                            </div>
                        </div>
                    </div>

                    <hr>
                    <p class="text-red margin"><b>Duration:</b></p>

                    <div class="form-group">
                        <label for="inputLoanDurationPeriod" class="col-sm-3 control-label">Loan Duration Period</label>
                        <div class="col-sm-5">
                            <select class="form-control" name="loan_duration_period" id="inputLoanDurationPeriod" onChange="setLoanDurationPeriod()">
                                <option value=""></option>
                                <option value="Days" {{ old('loan_duration_period', $loan_product->loan_duration_period ?? '') == 'Days' ? 'selected' : '' }}>Days</option>
                                <option value="Weeks" {{ old('loan_duration_period', $loan_product->loan_duration_period ?? '') == 'Weeks' ? 'selected' : '' }}>Weeks</option>
                                <option value="Months" {{ old('loan_duration_period', $loan_product->loan_duration_period ?? '') == 'Months' ? 'selected' : '' }}>Months</option>
                                <option value="Years" {{ old('loan_duration_period', $loan_product->loan_duration_period ?? '') == 'Years' ? 'selected' : '' }}>Years</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="inputMinLoanDuration" class="col-sm-3 control-label">Minimum Loan Duration</label>
                        <div class="col-sm-2">
                            <select class="form-control" name="min_loan_duration" id="inputMinLoanDuration">
                                <option value="">Any</option>
                                @for ($i = 1; $i <= 360; $i++) <option value="{{ $i }}" {{ old('min_loan_duration', $loan_product->minimum_loan_duration ?? '') == $i ? 'selected' : '' }}>{{ $i }}</option>
                                    @endfor
                            </select>
                        </div>
                        <div class="col-sm-3">
                            <div id="inputMinLoanDurationPeriod" class="margin">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="inputDefaultLoanDuration" class="col-sm-3 control-label">Default Loan Duration</label>
                        <div class="col-sm-2">
                            <select class="form-control" name="default_loan_duration" id="inputDefaultLoanDuration">
                                <option value="">Any</option>
                                @for ($i = 1; $i <= 360; $i++) <option value="{{ $i }}" {{ (old('default_loan_duration', $loan_product->default_loan_duration ?? '') == $i) ? 'selected' : '' }}>
                                    {{ $i }}
                                    </option>
                                    @endfor
                            </select>
                            @error('default_loan_duration')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-sm-3">
                            <div id="inputDefaultLoanDurationPeriod" class="margin">
                                <!-- Content for Default Loan Duration Period -->
                            </div>
                        </div>
                    </div>
                    @php
                    // Get the current value for editing or use old input
                    $selectedValue = old('max_loan_duration', $loan_product->maximum_loan_duration ?? '');
                    @endphp

                    <div class="form-group">
                        <label for="inputMaxLoanDuration" class="col-sm-3 control-label">Maximum Loan Duration</label>
                        <div class="col-sm-2">
                            <select class="form-control @error('max_loan_duration') is-invalid @enderror" name="max_loan_duration" id="inputMaxLoanDuration" onChange="setMaxLoanDurationPeriod()">
                                <option value="">Any</option>
                                @for ($i = 1; $i <= 360; $i++) <option value="{{ $i }}" {{ $i == $selectedValue ? 'selected' : '' }}>
                                    {{ $i }}
                                    </option>
                                    @endfor
                            </select>
                            @error('max_loan_duration')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                            @enderror
                        </div>
                        <div class="col-sm-3">
                            <div id="inputMaxLoanDurationPeriod" class="margin">
                                <!-- Placeholder for additional information or functionality -->
                            </div>
                        </div>
                    </div>

                    <script>
                        document.getElementById('inputMaxLoanDuration').addEventListener('change', function() {
                            setMaxLoanDurationPeriod();
                        });

                        function setMaxLoanDurationPeriod() {
                            // Your existing JavaScript function logic here
                        }
                    </script>
                    <hr>
                    <p class="text-red margin"><b>Repayments:</b></p>
                    @php
                    // Define repayment cycles and their corresponding values
                    $repaymentCycles = [
                    ['value' => '6', 'label' => 'Daily'],
                    ['value' => '4', 'label' => 'Weekly'],
                    ['value' => '9', 'label' => 'Biweekly'],
                    ['value' => '3', 'label' => 'Monthly'],
                    ['value' => '12', 'label' => 'Bimonthly'],
                    ['value' => '13', 'label' => 'Quarterly'],
                    ['value' => '781', 'label' => 'Every 4 Months'],
                    ['value' => '14', 'label' => 'Semi-Annual'],
                    ['value' => '1943', 'label' => 'Every 9 Months'],
                    ['value' => '11', 'label' => 'Yearly'],
                    ['value' => '10', 'label' => 'Lump-Sum'],
                    ];

                    // Get selected repayment schemes from old input or existing loan product
                    $selectedSchemes = old('loan_payment_scheme_id', isset($loan_product) && $loan_product->repayment_cycle ? $loan_product->repayment_cycle : '');
                    @endphp

                    <div class="form-group">
                        <label for="inputLoanPaymentSchemeId" class="col-sm-3 control-label">Repayment Cycle</label>
                        <div class="col-sm-3">
                            @foreach ($repaymentCycles as $cycle)

                            <div class="checkbox">
                                <label>
                                    <input class="classLoanPaymentSchemeId" type="radio" name="loan_payment_scheme_id" value="{{ $cycle['label'] }}" {{ $cycle['label'] == $selectedSchemes ? 'checked' : '' }}>
                                    {{ $cycle['label'] }}
                                </label>
                            </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputMinLoanNumOfRepayments" class="col-sm-3 control-label">Minimum Number of Repayments</label>
                        <div class="col-sm-2">
                            <input type="text" class="form-control @error('min_loan_num_of_repayments') is-invalid @enderror" name="min_loan_num_of_repayments" id="inputMinLoanNumOfRepayments" value="{{ old('min_loan_num_of_repayments', $loan_product->minimum_number_of_repayments ?? '') }}">
                            @error('min_loan_num_of_repayments')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                            @enderror
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputDefaultLoanNumOfRepayments" class="col-sm-3 control-label">Default Number of Repayments</label>
                        <div class="col-sm-2">
                            <input type="text" class="form-control @error('default_loan_num_of_repayments') is-invalid @enderror" name="default_loan_num_of_repayments" id="inputDefaultLoanNumOfRepayments" value="{{ old('default_loan_num_of_repayments', $loan_product->default_number_of_repayments ?? '') }}">
                            @error('default_loan_num_of_repayments')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                            @enderror
                        </div>
                    </div>
                    @php
                    // Define decimal place options
                    $decimalPlacesOptions = [
                    '' => 'Select an option',
                    'round_off_to_two_decimal' => 'Round Off to 2 Decimal Places',
                    'round_off_to_integer' => 'Round Off to Integer',
                    'round_down_to_integer' => 'Round Down to Integer',
                    'round_off_to_one_decimal' => 'Round Off to 1 Decimal Place',
                    'round_up_to_one_decimal' => 'Round Up to 1 Decimal Place',
                    'round_up_to_five' => 'Round Off to Nearest 5',
                    'round_up_to_ten' => 'Round Up to Nearest 10',
                    'round_off_to_hundred' => 'Round Off to Nearest 100',
                    ];

                    // Get selected decimal places option from old input or existing loan product
                    $selectedDecimalPlaces = old('loan_decimal_places', $loan_product->decimal_places ?? '');

                    // Get selected repayment order from old input or existing loan product
                    $selectedRepaymentOrder = old('repayment_order', isset($loan_product) && $loan_product->repayment_order ? explode(',', $loan_product->repayment_order) : ['Fees', 'Principal', 'Interest', 'Penalty']);

                    @endphp

                    <div class="form-group">
                        <label for="inputMaxLoanNumOfRepayments" class="col-sm-3 control-label">Maximum Number of Repayments</label>
                        <div class="col-sm-2">
                            <input type="text" class="form-control @error('max_loan_num_of_repayments') is-invalid @enderror" name="max_loan_num_of_repayments" id="inputMaxLoanNumOfRepayments" value="{{ old('max_loan_num_of_repayments', $loan_product->	max_no_of_repayments ?? '') }}">
                            @error('max_loan_num_of_repayments')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                            @enderror
                        </div>
                    </div>

                    <hr>

                    <p class="text-red margin"><b>Loan Due and Loan Schedule Amounts:</b></p>
                    <div class="well">
                        If Loan Due amount and/or Schedule amounts are in decimals for example $100.33333, the system will convert them based on below option.
                    </div>

                    <div class="form-group">
                        <label for="inputLoanDecimalPlaces" class="col-sm-3 control-label">Decimal Places</label>
                        <div class="col-sm-5">
                            <select class="form-control @error('loan_decimal_places') is-invalid @enderror" name="loan_decimal_places" id="inputLoanDecimalPlaces">
                                @foreach ($decimalPlacesOptions as $value => $label)
                                <option value="{{ $value }}" {{ $selectedDecimalPlaces == $value ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                                @endforeach
                            </select>
                            @error('loan_decimal_places')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                            @enderror
                        </div>
                        <div class="col-sm-offset-3 col-sm-8">
                            <div class="checkbox">
                                <label>
                                    <input type="checkbox" id="inputLoanDecimalPlacesAdjustEachReaypment" name="loan_decimal_places_adjust_each_interest" value="1" {{ old('loan_decimal_places_adjust_each_interest', $loan_product->round_up_off_interest ?? false) ? 'checked' : '' }}>
                                    Round Up/Off Interest for all repayments in the loan schedule even if it exceeds total interest of loan.
                                </label>
                            </div>
                        </div>
                    </div>

                    <hr>

                    <p class="text-red margin"><b>Repayment Order:</b></p>
                    <div class="well">
                        The order in which repayments are allocated. For example let's say you receive payment of $100 and order is <b>Fees</b>, <b>Principal</b>, <b>Interest</b>, <b>Penalty</b>. Based on the loan schedule, the system will allocate the amount to <b>Fees</b> first and remaining amount to <b>Principal</b> and then <b>Interest</b> and then <b>Penalty</b>.
                    </div>

                    <div class="form-group">
                        <label for="inputLoanRepaymentOrder" class="col-sm-3 control-label">Repayment Order</label>
                        <div class="col-xs-6">
                            <select multiple id="to" size="7" name="repayment_order[]" class="form-control @error('repayment_order') is-invalid @enderror">
                                @foreach($selectedRepaymentOrder as $option)
                                <option value="{{ $option }}">
                                    {{ $option }}
                                </option>
                                @endforeach
                            </select>
                            <input type="button" value="Up" onclick="up()">
                            <input type="button" value="Down" onclick="down()">
                        </div>
                    </div>

                    <hr>
                    <p class="text-red margin"><b>Automated Payments:</b></p>
                    <div class="well">
                        If you select <b>Yes</b> below, the system will automatically add due payments on the schedule dates for loans added in this loan product. This is useful if you expect to receive payments <u>on time</u> for the loans. For example, you may have a direct deposit or payroll system which automatically deducts payment from the borrower on the scheduled dates. This will save you time from having to manually add payments on TribeArc on the scheduled dates.
                    </div>
                    @php
                    // Define payment posting period options
                    $postingPeriods = [
                    '0' => 'Select a period',
                    '1' => '12.01am - 04.00am',
                    '2' => '04.01am - 08.00am',
                    '3' => '08.01am - 12.00pm',
                    '4' => '12.01pm - 04.00pm',
                    '5' => '04.01pm - 08.00pm',
                    '6' => '08.01pm - 11.59pm',
                    ];

                    // Get selected values from old input or existing loan product
                    $selectedAutomaticPayments = old('automatic_payments', $loan_product->add_automatic_payments ?? '0');
                    $selectedPaymentPostingPeriod = old('payment_posting_period', $loan_product->time_to_post_between ?? '0');
                    $selectedCashBankAccounts = old('automated_payments_dea_cash_bank_account', isset($loan_product) && $loan_product->cashorbank ? explode(',', $loan_product->cashorbank) : []);

                    @endphp

                    <div class="form-group">
                        <label for="inputAutomaticPayments" class="col-sm-3 control-label">Add Automatic Payments</label>
                        <div class="col-sm-9">
                            <div class="radio">
                                <label>
                                    <input type="radio" name="automatic_payments" id="inputAutomaticPaymentsNo" value="0" {{ $selectedAutomaticPayments == '0' ? 'checked' : '' }}> No
                                </label>

                                &nbsp;&nbsp;&nbsp;&nbsp;

                                <label>
                                    <input type="radio" name="automatic_payments" id="inputAutomaticPaymentsYes" value="1" {{ $selectedAutomaticPayments == '1' ? 'checked' : '' }}> Yes
                                </label>
                            </div>
                            <p class="form-text text-muted">
                                If you select Yes, the system will automatically add the due payments on every repayment cycle based on the scheduled dates.
                            </p>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputPaymentPostingPeriod" class="col-sm-3 control-label">Time to Post between</label>
                        <div class="col-sm-5">
                            <select class="form-control @error('payment_posting_period') is-invalid @enderror" name="payment_posting_period" id="inputPaymentPostingPeriod">
                                @foreach ($postingPeriods as $value => $label)
                                <option value="{{ $value }}" {{ $selectedPaymentPostingPeriod == $value ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                                @endforeach
                            </select>
                            @error('payment_posting_period')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                            @enderror
                            <p class="form-text text-muted">
                                The payment will be added between the above selected times. If you change <b>Add Automatic Payments</b> to <b>No</b> before this time on the scheduled date, the system will not add the payment.
                            </p>
                        </div>
                    </div>

                    <!-- <div class="form-group">
                        <label for="inputAutomaticPaymentsDeaCashBankAccount" class="col-sm-3 control-label">Cash/Bank</label>
                        <div class="col-sm-9">
                            <div class="checkbox">
                                <label>
                                    <input type="checkbox" name="automated_payments_dea_cash_bank_account[]" value="0" {{ in_array('0', $selectedCashBankAccounts) ? 'checked' : '' }}> Cash
                                </label>
                            </div>
                            <div class="checkbox">
                                <label>
                                    <input type="checkbox" name="automated_payments_dea_cash_bank_account[]" value="29566" {{ in_array('29566', $selectedCashBankAccounts) ? 'checked' : '' }}> Operating Account
                                </label>
                            </div>
                            <a href="/accounting/bank_accounts/view_bank_accounts" target="_blank">Add/Edit Bank Accounts</a>
                            <p class="form-text text-muted">
                                Select the bank account where the money will be received. This will allow the system to make the proper journal entry.
                            </p>
                        </div>
                    </div> -->
                    <hr>
                    <p class="text-red margin"><b>Fees:</b>
                        <!-- <a class="btn btn-primary btn-xs pull-right" data-toggle="collapse" data-target="#loan_fee_schedule">Help</a> -->
                    </p>
                    <div class="form-group">
                        <div class="col-sm-12">
                            <div id="loan_fee_schedule" class="collapse panel panel-default">
                                <div class="panel-heading">There are 2 types of Loan Fees:</div>
                                <div class="panel-body">
                                    <ul>
                                        <li><strong>Non Deductable Fees</strong>
                                            <br>The loan fee will be added to the total loan due (Principal Amount + Interest + Penalty) and the borrower will have to pay back this fee. You will see a <u>schedule box</u> next to <strong>Non Deductable Fees</strong> on how the fees should be shown in the loan schedule. You can select from:<br>

                                            <ul>
                                                <li><strong>Don't include in the loan schedule</strong>
                                                    <br>The fee will not be included in the loan schedule. You will have to manually edit the loan schedule and add the fee.
                                                    <br>
                                                    <br>
                                                </li>
                                                <li><strong>Distribute Fee Evenly Among All Repayments</strong>
                                                    <br>For example, if the fee entered is 1,000 and there are 10 due repayments in the loan schedule, each repayment will have 100 fee added to it (1,000/10).
                                                    <br>
                                                    <br>
                                                </li>
                                                <li><strong>Charge Fee on the Released Date<br></strong>For example, if the fee entered is 1,000, a due repayment of 1,000 will be added in the loan schedule on the loan released date.
                                                    <br>
                                                    <br>
                                                </li>
                                                <li><strong>Charge Fee on the First Repayment<br></strong>For example, if the fee entered is 1,000, the first repayment in the loan schedule will have 1,000 fee added to it.
                                                    <br>
                                                    <br>
                                                </li>
                                                <li><strong>Charge Fee on the Last Repayment<br></strong>For example, if the fee entered is 1,000, the last repayment in the loan schedule will have 1,000 fee added to it.
                                                    <br>
                                                    <br>
                                                </li>
                                                <li><strong>Charge Same Fee on All Repayments<br></strong>For example, if the fee entered is 1,000 and there are 10 due repayments in the loan schedule, each repayment will have 1,000 fee added to it. Hence the total fee will be 10,000 (1,000 x 10).
                                                    <br>
                                                    <br>
                                                </li>
                                                <li><strong>Used for Lump-Sum Loans<br></strong>This option can only be used if you have selected <b>Lump-Sum</b> in <b>Repayment Cycle</b>. Let's say you have a lump-sum loan for 3 months duration. So in the <b>Loan Duration</b> field, you will select 3 months. The loan will only have 1 repayment cycle at end of 3 months but you want the fee to be calculated for each duration and then the total should be added at end of 3 months. So if the fee is 1000, a total of 3000(1000 x 3 months) will be added at end of 3 months with this option.
                                                    <br>
                                                    <br>
                                                </li>
                                                <li>
                                                    If you have selected <b>percentage</b> based fees, you will see the following option:<br><br>
                                                    <b>Useful for Tax Calculations:</b><br>
                                                    You can charge fees for each repayment based on the amount due in that repayment. Let's assume that $100 Principal is due on first installment and $50 Principal is due on second installment and fee is 10%. In this case, $10 (10% of $100) will be added for first installment and $5 (10% of $50) will be added for second installment.<br>
                                                    <ul>
                                                        <li>Charge Fee Each Repayment on the Due Principal Amount</li>
                                                        <li>Charge Fee Each Repayment on the Due Interest Amount</li>
                                                        <li>Charge Fee Each Repayment on the Due Principal and Interest Amount</li>
                                                    </ul>
                                                    <br>
                                                </li>
                                            </ul>
                                        </li>
                                        <li><strong>Deductable Fees</strong>

                                            <ul>
                                                <li>The loan fee will <u><strong>NOT</strong></u> be added to the loan due. It is assumed that the borrower has already paid back this fee. Many cooperative lending companies use deducable fees.</li>
                                                <li>For example, if you give a loan for $1000 and the deductable fee is $10. Then the actual principal amount that is given to borrower would be $1000 - $10 = <u>$990</u>. But the borrower still has to pay back <u>$1000</u>. So even though you only gave $990 to the borrower, he/she has to pay back $1000.</li>
                                            </ul>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>

                    @if($fees->isNotEmpty())
                    <div class="form-group">
                        <div class="col-sm-12">
                            <table id="example2" class="table table-bordered table-hover">
                                <thead>
                                    <tr>
                                        <th></th>
                                        <th>Default</th>
                                        <th>How should Fees be charged in Loan Schedule?</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($fees as $fee)
                                    <tr>
                                        <td class="col-sm-3" style="text-align:right">
                                            @if($fee->fee_calculation_type=='percentage')
                                            <label class="control-label">{{$fee->name}} <br><small>% of {{$fee->fee_percentage_of}}</small></label>
                                            @else
                                            <label class="control-label">{{$fee->name}} </label>
                                            @endif

                                        </td>
                                        <td>
                                            <input type="text" name="loan_fee_id[{{$fee->id}}]" class="form-control decimal-4-places" id="" placeholder="Set Loan Fees Value" value="{{isset($fees_values) && isset($fees_values[$fee->id]) ? $fees_values[$fee->id]['value'] : ''}}">
                                        </td>
                                        <td class="col-sm-4">
                                            <select class="form-control fee_schedule_select" name="loan_fee_schedule[{{$fee->id}}]" id="">
                                                <optgroup label="Select Fee Schedule">
                                                    <option value="">Any</option>
                                                    <option value="dont_include">Don't include in the loan schedule</option>
                                                    <option value="distribute_fees_evenly">Distribute Fee Evenly Among All Repayments</option>
                                                    <option value="charge_fees_on_released_date">Charge Fee on the Released Date</option>
                                                    <option value="charge_fees_on_first_repayment">Charge Fee on the First Repayment</option>
                                                    <option value="charge_fees_on_last_repayment">Charge Fee on the Last Repayment</option>
                                                    <option value="charge_fees_on_all_repayments">Charge Same Fee on All Repayments</option>
                                                </optgroup>
                                                <optgroup label="Useful for Tax Calculations">
                                                    <option value="charge_fees_on_repayment_due">Charge Fee Each Repayment on the Due Principal Amount</option>
                                                </optgroup>
                                                <optgroup label="Used for Lump-Sum Loans">
                                                    <option value="charge_fees_on_loan_duration">Charge Fee for Each Duration on the Due Principal Amount</option>
                                                </optgroup>
                                                <optgroup label="Distribute Fee Evenly Among:">
                                                    @for($i = 2; $i <= 100; $i++)
                                                        <option value="{{$i}}">First {{$i}} Repayments</option>
                                                        @endfor
                                                </optgroup>
                                            </select>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @else
                    <p><b>You don't have any fees.</b> <a href="/admin/view_loan_fees" target="_blank">Click here to setup fees.</a></p>
                    @endif



                    <p class="text-red margin"><b>Extend Loan After Maturity Until Fully Paid:</b></p>

                    <div class="well">If you select <b>Yes</b> below, the system will automatically add interest after the maturity date if the loan is not fully paid.</div>

                    @php
                    // Define the options for the "Calculate Interest On" dropdown
                    $interestOptions = [
                    '0' => 'Select an option',
                    '1' => 'Overdue Principal Amount',
                    '7' => 'Overdue Interest Amount',
                    '2' => 'Overdue (Principal + Interest) Amount',
                    '3' => 'Overdue (Principal + Interest + Fees) Amount',
                    '6' => 'Overdue (Principal + Interest + Penalty) Amount',
                    '4' => 'Overdue (Principal + Interest + Fees + Penalty) Amount',
                    '8' => 'Overdue (Interest + Fees) Amount',
                    '5' => 'Total Principal Amount Released',
                    ];

                    // Get selected values from old input or existing loan product
                    $selectedExtendLoan = old('after_maturity_extend_loan', $loan_product->extend_loan_after_maturity ?? '0');
                    $selectedInterestType = old('after_maturity_percentage_or_fixed', $loan_product->extend_loan_maturity_interest_type ?? 'percentage');
                    $selectedCalculateInterestOn = old('after_maturity_calculate_interest_on', $loan_product->calculate_interest_on ?? '0');
                    $loanInterestRate = old('after_maturity_loan_interest', $loan_product->loan_interest_rate_after_maturity ?? '');
                    $recurringPeriodNum = old('after_maturity_recurring_period_num', $loan_product->recurring_period_after_maturity ?? '');
                    $recurringPeriodSchemeId = old('after_maturity_recurring_period_payment_scheme_id', $loan_product->after_maturity_recurring_period_payment_scheme_id ?? '');
                    @endphp

                    <div class="form-group">
                        <label for="inputExtendLoanNo" class="col-sm-3 control-label">Extend Loan After Maturity</label>
                        <div class="col-sm-5">
                            <div class="radio">
                                <label>
                                    <input type="radio" name="after_maturity_extend_loan" id="inputExtendLoanNo" value="0" {{ $selectedExtendLoan == '0' ? 'checked' : '' }}> No
                                </label>
                                &nbsp;&nbsp;&nbsp;&nbsp;
                                <label>
                                    <input type="radio" name="after_maturity_extend_loan" id="inputExtendLoanYes" value="1" {{ $selectedExtendLoan == '1' ? 'checked' : '' }}> Yes
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputAmPercentage" class="col-sm-3 control-label">Interest Type</label>
                        <div class="col-sm-7">
                            <div class="radio">
                                <label>
                                    <input type="radio" name="after_maturity_percentage_or_fixed" id="inputAmPercentage" value="percentage" {{ $selectedInterestType == 'percentage' ? 'checked' : '' }}>
                                    I want Interest to be percentage % based
                                </label>
                            </div>
                            <div class="radio">
                                <label>
                                    <input type="radio" name="after_maturity_percentage_or_fixed" id="inputAmFixed" value="fixed" {{ $selectedInterestType == 'fixed' ? 'checked' : '' }}>
                                    I want Interest to be a fixed amount
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputAmCalculateInterestOn" class="col-sm-3 control-label">Calculate Interest on</label>
                        <div class="col-sm-5">
                            <select class="form-control @error('after_maturity_calculate_interest_on') is-invalid @enderror" name="after_maturity_calculate_interest_on" id="inputAmCalculateInterestOn">
                                @foreach ($interestOptions as $value => $label)
                                <option value="{{ $value }}" {{ $selectedCalculateInterestOn == $value ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                                @endforeach
                            </select>
                            @error('after_maturity_calculate_interest_on')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                            @enderror
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputAmInterest" class="col-sm-3 control-label">Loan Interest Rate After Maturity %</label>
                        <div class="col-sm-5">
                            <input type="text" class="form-control decimal-4-places @error('after_maturity_loan_interest') is-invalid @enderror" name="after_maturity_loan_interest" id="inputAmInterest" placeholder="Numbers or decimal only" value="{{ $loanInterestRate }}">
                            @error('after_maturity_loan_interest')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                            @enderror
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputAmRecurringPeriod" class="col-sm-3 control-label">Recurring Period After Maturity</label>
                        <div class="col-sm-2">
                            <input type="text" class="form-control @error('after_maturity_recurring_period_num') is-invalid @enderror" name="after_maturity_recurring_period_num" id="inputAmRecurringPeriod" value="{{ $recurringPeriodNum }}">
                            @error('after_maturity_recurring_period_num')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                            @enderror
                        </div>
                        <div class="col-sm-2">
                            <select class="form-control @error('after_maturity_recurring_period_payment_scheme_id') is-invalid @enderror" name="after_maturity_recurring_period_payment_scheme_id" id="inputAmLoanPaymentSchemeId">
                                <option value="">Select a period</option>
                                <option value="6" {{ $recurringPeriodSchemeId == '6' ? 'selected' : '' }}>Daily</option>
                                <option value="4" {{ $recurringPeriodSchemeId == '4' ? 'selected' : '' }}>Weekly</option>
                                <option value="9" {{ $recurringPeriodSchemeId == '9' ? 'selected' : '' }}>Biweekly</option>
                                <option value="3" {{ $recurringPeriodSchemeId == '3' ? 'selected' : '' }}>Monthly</option>
                                <option value="12" {{ $recurringPeriodSchemeId == '12' ? 'selected' : '' }}>Bimonthly</option>
                                <option value="13" {{ $recurringPeriodSchemeId == '13' ? 'selected' : '' }}>Quarterly</option>
                                <option value="781" {{ $recurringPeriodSchemeId == '781' ? 'selected' : '' }}>Every 4 Months</option>
                                <option value="14" {{ $recurringPeriodSchemeId == '14' ? 'selected' : '' }}>Semi-Annual</option>
                                <option value="1943" {{ $recurringPeriodSchemeId == '1943' ? 'selected' : '' }}>Every 9 Months</option>
                                <option value="11" {{ $recurringPeriodSchemeId == '11' ? 'selected' : '' }}>Yearly</option>
                                <option value="10" {{ $recurringPeriodSchemeId == '10' ? 'selected' : '' }}>Lump-Sum</option>
                            </select>
                            @error('after_maturity_recurring_period_payment_scheme_id')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                            @enderror
                        </div>
                    </div>

                    @php
                    // Get selected values from old input or existing loan product
                    $selectedIncludeFees = old('after_maturity_include_fees', $loan_product->include_fees_after_maturity ?? '0');
                    $selectedPastMaturityStatus = old('after_maturity_past_maturity_status', $loan_product->keep_loan_status_as_past_maturity ?? '0');
                    @endphp

                    <div class="form-group">
                        <label for="inputIncludeFeesNo" class="col-sm-3 control-label">Include Fees After Maturity</label>
                        <div class="col-sm-9">
                            <div class="radio">
                                <label>
                                    <input type="radio" name="after_maturity_include_fees" id="inputIncludeFeesNo" value="0" {{ $selectedIncludeFees == '0' ? 'checked' : '' }}> No
                                </label>
                                &nbsp;&nbsp;&nbsp;&nbsp;
                                <label>
                                    <input type="radio" name="after_maturity_include_fees" id="inputIncludeFeesYes" value="1" {{ $selectedIncludeFees == '1' ? 'checked' : '' }}> Yes
                                </label>
                            </div>
                            <p>Only Loan Fees that are selected as <b>Charge Same Fee on All Repayments (fixed)</b> or <b>Charge Fee Each Repayment on the Due Amount</b> will be added.</p>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputPastMaturityStatusNo" class="col-sm-3 control-label">Keep the loan status as Past Maturity even after loan is extended</label>
                        <div class="col-sm-9">
                            <div class="radio">
                                <label>
                                    <input type="radio" name="after_maturity_past_maturity_status" id="inputPastMaturityStatusNo" value="0" {{ $selectedPastMaturityStatus == '0' ? 'checked' : '' }}> No
                                </label>
                                &nbsp;&nbsp;&nbsp;&nbsp;
                                <label>
                                    <input type="radio" name="after_maturity_past_maturity_status" id="inputPastMaturityStatusYes" value="1" {{ $selectedPastMaturityStatus == '1' ? 'checked' : '' }}> Yes
                                </label>
                            </div>
                            <p>If you select <b>Yes</b>, the system will keep the loan status as <b>Past Maturity</b> even after the loan has been extended. If you select <b>No</b>, the loan will never be marked as <b>Past Maturity</b> since it is constantly being extended once the maturity date is reached.</p>
                        </div>
                    </div>
                    <hr>
                    <p class="text-red margin"><b>Advance settings:</b></p>

                    <div class="well">Below, you can see the Advance Settings that are used on the <a href="/loans/add_loan" target="_blank">Add Loan</a> page. You can see these fields by clicking on <b>Advance Settings: Show</b> on the <b>Add Loan</b> page.</div>

                    <div class="form-group">
                        <label for="inputFirstRepaymentAmount" class="col-sm-3 control-label">First Repayment Amount</label>
                        <div class="col-sm-6">
                            <input type="text" name="first_repayment_amount" class="form-control numeral" id="inputFirstRepaymentAmount" placeholder="First Repayment Amount" value="{{ old('first_repayment_amount', $loan_product->first_repayment_amount ?? '') }}">
                            <p>(Valid for Flat-Rate only)</p>
                        </div>
                        <div class="col-sm-3">
                            <!-- <a class="btn btn-primary btn-sm" data-toggle="collapse" data-target="#first_repayment_amount">Help</a> -->
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="col-sm-offset-3 col-sm-8">
                            <div id="first_repayment_amount" class="collapse">
                                <p><u><strong>First Repayment Amount (optional)</strong></u></p>

                                <p>This is an optional field. Only valid for <strong>Flat-Rate</strong> interest method. You can type an amount that will be charged on the first repayment. If you leave this field empty, the first repayment amount would be calculated based on the <strong>Loan Interest</strong> and <strong>Loan Duration</strong> fields above.</p>

                                <p>Some lending companies charge a higher amount on the first repayment to reduce risk. If you do type an amount here, the <strong>First Repayment Amount</strong> will be subtracted from the total loan due amount and the remaining amount will be divided in the repayment cycle as per the <strong>Interest Method</strong> above.</p>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="inputLastRepaymentAmount" class="col-sm-3 control-label">Last Repayment Amount</label>
                        <div class="col-sm-6">
                            <input type="text" name="last_repayment_amount" class="form-control numeral" id="inputLastRepaymentAmount" placeholder="Last Repayment Amount" value="{{ old('last_repayment_amount', $loan_product->last_repayment_amount ?? '') }}">
                            <p>(Valid for Flat-Rate only)</p>
                        </div>
                        <div class="col-sm-3">
                            <!-- <a class="btn btn-primary btn-sm" data-toggle="collapse" data-target="#last_repayment_amount">Help</a> -->
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="col-sm-offset-3 col-sm-8">
                            <div id="last_repayment_amount" class="collapse">
                                <p><u><strong>Last Repayment Amount (optional)</strong></u></p>

                                <p>This is an optional field. Only valid for <strong>Flat-Rate</strong> interest method. You can type an amount that will be charged on the last repayment. If you leave this field empty, the last repayment amount would be calculated based on the <strong>Loan Interest</strong> and <strong>Loan Duration</strong> fields above.</p>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="inputOverrideEachRepaymentAmount" class="col-sm-3 control-label">Override Each Repayment Amount to</label>
                        <div class="col-sm-6">
                            <input type="text" name="override_each_repayment_amount" class="form-control numeral" id="inputOverrideEachRepaymentAmount" placeholder="Repayment Amount" value="{{ old('override_each_repayment_amount', $loan_product->override_each_repayment_amount_to ?? '') }}">
                        </div>
                        <div class="col-sm-3">
                            <!-- <a class="btn btn-primary btn-sm" data-toggle="collapse" data-target="#override_each_repayment_amount">Help</a> -->
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="col-sm-offset-3 col-sm-8">
                            <div id="override_each_repayment_amount" class="collapse">
                                <p><strong><u>Override Each Repayment Amount to</u></strong>
                                    <br>This is an optional field. You can specify the total amount for each repayment cycle. If you leave this field empty, the system will calculate repayment amount as per the <strong>Repayment Cycle</strong> selected above.
                                </p>
                                <p>Some lending companies don't calculate the exact interest amount for each repayment cycle. Consider a scenario where you give a borrower $5000 for 24 weeks and agree to a total repayment of $288.75 for each week. If you multiply $288.75 by 24 weeks, you get $6930. So the total interest charged is $6930-$5000 = $1930. If you divide $1930 by 24 weeks, you get 80.416666666666 interest for each repayment cycle. If you enter that in <strong>Loan Interest</strong> field above (such as 80.41 or 80.42), the due amount for each repayment would not all be the same due to the rounding off error. Hence for this type of loan, you can put $288.75 in <strong>Override Each Repayment Amount to</strong> and the system will automatically calculate the interest for each repayment and do the proper rounding off. In this case, you can put 0 in <strong>Loan Interest</strong> above.</p>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputInterestEachRepaymentProRata" class="col-sm-3 control-label">Calculate Interest in Each Repayment on Pro-Rata Basis?</label>
                        <div class="col-sm-6">
                            <div class="radio">
                                <label>
                                    <input type="radio" name="loan_interest_each_repayment_pro_rata" id="inputInterestEachRepaymentProRataNo" value="0" {{ old('loan_interest_each_repayment_pro_rata', $loan_product->calculate_interest_pro_rata_basis ?? '0') == '0' ? 'checked' : '' }}> No
                                </label>
                                &nbsp;&nbsp;&nbsp;&nbsp;
                                <label>
                                    <input type="radio" name="loan_interest_each_repayment_pro_rata" id="inputInterestEachRepaymentProRataYes" value="1" {{ old('loan_interest_each_repayment_pro_rata', $loan_product->calculate_interest_pro_rata_basis ?? '0') == '1' ? 'checked' : '' }}> Yes
                                </label>
                            </div>
                        </div>
                        <div class="col-sm-3">
                            <!-- <a class="btn btn-primary btn-sm" data-toggle="collapse" data-target="#loan_interest_each_repayment_pro_rata">Help</a> -->
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="col-sm-offset-3 col-sm-8">
                            <div id="loan_interest_each_repayment_pro_rata" class="collapse">
                                <strong><u>Calculate Interest in Each Repayment on Pro-Rata Basis?</u></strong>
                                <br>This is an optional field. If you select <b>Yes</b>, the system will calculate the interest in each repayment on pro-rata basis based on the number of days between repayment dates.<br><br>
                                For <i>Monthly/BiMonthly/Quarterly/Every 4 Months/Semi-Annual/Every 9 Months</i> loans, the system will look at the <b>Days in a Month for Loan Interest Calculation</b> field in <a href="/admin/account_settings" target="_blank">Account Settings</a>. For <i>Yearly</i> loans, it will look at the <b>Days in a Year for Loan Interest Calculation</b> field. Then, it will calculate the daily interest by dividing the amount due by the days figure in <a href="/admin/account_settings" target="_blank">Account Settings</a>. The daily interest will then be multiplied with the number of days between repayment dates to calculate the pro-rata interest amount.<br><br>
                                Let's assume we have a monthly cycle loan released on 1st January and the first repayment is due on 1st February for $300. Firstly, the system will divide $300/30 days(<b>Days in a Month for Loan Interest Calculation</b> field in <a href="/admin/account_settings" target="_blank">Account Settings</a>) = <b>$10/day</b>. Secondly, there are <b>31 days</b> between 1st January and 1st February. To get the pro-rata amount for the first repayment, it is <b>31 days</b> x <b>$10/day</b> = $310.
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="inputLoanInterestSchedule" class="col-sm-3 control-label">How should Interest be charged in Loan Schedule?</label>
                        <div class="col-sm-6">
                            <select class="form-control" name="loan_interest_schedule" id="inputLoanInterestSchedule">
                                <option value="charge_interest_normally" {{ old('loan_interest_schedule', $loan_product->interest_charged_in_loan_schedule ?? '') == 'charge_interest_normally' ? 'selected' : '' }}>
                                    Include interest normally as per Interest Method
                                </option>
                                <option value="charge_interest_on_released_date" {{ old('loan_interest_schedule', $loan_product->interest_charged_in_loan_schedule ?? '') == 'charge_interest_on_released_date' ? 'selected' : '' }}>
                                    Charge All Interest on the Released Date
                                </option>
                                <option value="charge_interest_on_first_repayment" {{ old('loan_interest_schedule', $loan_product->interest_charged_in_loan_schedule ?? '') == 'charge_interest_on_first_repayment' ? 'selected' : '' }}>
                                    Charge All Interest on the First Repayment
                                </option>
                                <option value="charge_interest_on_last_repayment" {{ old('loan_interest_schedule', $loan_product->interest_charged_in_loan_schedule ?? '') == 'charge_interest_on_last_repayment' ? 'selected' : '' }}>
                                    Charge All Interest on the Last Repayment
                                </option>
                                <option value="do_not_charge_interest_on_last_repayment" {{ old('loan_interest_schedule', $loan_product->interest_charged_in_loan_schedule ?? '') == 'do_not_charge_interest_on_last_repayment' ? 'selected' : '' }}>
                                    Do Not Charge Interest on the Last Repayment
                                </option>
                            </select>
                        </div>
                        <div class="col-sm-3">
                            <!-- <a class="btn btn-primary btn-sm" data-toggle="collapse" data-target="#loan_interest_schedule">Help</a> -->
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="col-sm-offset-3 col-sm-8">
                            <div id="loan_interest_schedule" class="collapse">
                                <p><strong><u>How should Interest be charged in Loan Schedule?</u></strong>
                                    <br>This is an optional field. Select how the total interest should be charged in the loan schedule. You can select from
                                </p>

                                <ul>
                                    <li><strong>Include interest normally as per Interest Method</strong>
                                        <br>- The interest will be shown as per the <strong>Interest Method</strong> above.
                                    </li>
                                    <li><strong>Charge All Interest on the Released Date</strong>
                                        <br>- All the interest will be charged on the released date.
                                    </li>
                                    <li><strong>Charge All Interest on the First Repayment</strong>
                                        <br>- All interest will be charged on the first repayment date as per the schedule.
                                    </li>
                                    <li><strong>Charge All Interest on the Last Repayment</strong>
                                        <br>- All interest will be charged on the last repayment date as per the schedule.
                                    </li>
                                    <li><strong>Do Not Charge Interest on the Last Repayment</strong>
                                        <br>- Interest will not be charged on the last repayment date. If you give bullet loans where you only want to collect the principal on the last repayment, then this option is for you.
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="inputLoanPrincipalSchedule" class="col-sm-3 control-label">How should Principal be charged in Loan Schedule?</label>
                        <div class="col-sm-6">
                            <select class="form-control" name="loan_principal_schedule" id="inputLoanPrincipalSchedule">
                                <option value="charge_principal_normally" {{ old('loan_principal_schedule', $loan_product->	principal_charged_in_loan_schedule ?? '') == 'charge_principal_normally' ? 'selected' : '' }}>
                                    Include principal normally as per Interest Method
                                </option>
                                <option value="charge_principal_on_released_date" {{ old('loan_principal_schedule', $loan_product->	principal_charged_in_loan_schedule ?? '') == 'charge_principal_on_released_date' ? 'selected' : '' }}>
                                    Charge All Principal on the Released Date
                                </option>
                                <option value="charge_principal_on_first_repayment" {{ old('loan_principal_schedule', $loan_product->	principal_charged_in_loan_schedule ?? '') == 'charge_principal_on_first_repayment' ? 'selected' : '' }}>
                                    Charge All Principal on the First Repayment
                                </option>
                                <option value="charge_principal_on_last_repayment" {{ old('loan_principal_schedule', $loan_product->	principal_charged_in_loan_schedule ?? '') == 'charge_principal_on_last_repayment' ? 'selected' : '' }}>
                                    Charge All Principal on the Last Repayment
                                </option>
                                <option value="do_not_charge_principal_on_last_repayment" {{ old('loan_principal_schedule', $loan_product->	principal_charged_in_loan_schedule ?? '') == 'do_not_charge_principal_on_last_repayment' ? 'selected' : '' }}>
                                    Do Not Charge Principal on the Last Repayment
                                </option>
                                @for ($i = 1; $i <= 20; $i++) <option value="{{ $i }}" {{ old('loan_principal_schedule', $loan_product->	principal_charged_in_loan_schedule ?? '') == $i ? 'selected' : '' }}>
                                    Do Not Charge Principal on the First {{ $i }} Repayments
                                    </option>
                                    @endfor
                            </select>
                        </div>
                        <div class="col-sm-3">
                            <!-- <a class="btn btn-primary btn-sm" data-toggle="collapse" data-target="#loan_principal_schedule">Help</a> -->
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="col-sm-offset-3 col-sm-8">
                            <div id="loan_principal_schedule" class="collapse">
                                <p><strong><u>How should Principal be charged in Loan Schedule?</u></strong>
                                    <br>This is an optional field. Select how the total principal should be charged in the loan schedule. You can select from
                                </p>

                                <ul>
                                    <li><strong>Include principal normally as per Interest Method</strong>
                                        <br>- The principal will be shown as per the <strong>Interest Method</strong> above.
                                    </li>
                                    <li><strong>Charge All Principal on the Released Date</strong>
                                        <br>- All the principal will be charged on the released date.
                                    </li>
                                    <li><strong>Charge All Principal on the First Repayment</strong>
                                        <br>- All principal will be charged on the first repayment date as per the schedule.
                                    </li>
                                    <li><strong>Charge All Principal on the Last Repayment</strong>
                                        <br>- All principal will be charged on the last repayment date as per the schedule.
                                    </li>
                                    <li><strong>Do Not Charge Principal on the Last Repayment</strong>
                                        <br>- Principal will not be charged on the last repayment date.
                                    </li>
                                    <li><strong>Do Not Charge Principal on the First [n] Repayment(s)</strong>
                                        <br>- Principal will not be charged for the first [n] repayment(s). For example if you select Do Not Charge Principal on the First 2 Repayments, the system will start charging principal from the 3rd repayment.
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputBalloonRepaymentAmount" class="col-sm-3 control-label">Balloon Repayment Amount</label>
                        <div class="col-sm-6">
                            <input type="text" name="loan_balloon_repayment_amount" class="form-control numeral" id="inputBalloonRepaymentAmount" placeholder="Balloon Repayment Amount" value="{{ old('loan_balloon_repayment_amount', $loan_product->	balloon_repayment_amount ?? '') }}" disabled>
                            (Valid for Reducing Balance - Equal Installments only)
                        </div>
                        <div class="col-sm-3">
                            <!-- <a class="btn btn-primary btn-sm" data-toggle="collapse" data-target="#loan_balloon_repayment_amount">Help</a> -->
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="col-sm-offset-3 col-sm-8">
                            <div id="loan_balloon_repayment_amount" class="collapse">
                                <p><strong><u>Balloon Repayment Amount</u></strong>
                                <p>This is an optional field. Only valid for <strong>Reducing Balance - Equal Installments</strong> interest method. You can put a balloon payment on the last repayment cycle. This will reduce the repayment amount but will increase the total interest. On the last repayment, the repayment amount + balloon payment will be charged.</p>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputLoanMoveFirstRepaymentDateDays" class="col-sm-3 control-label">Move First Repayment Date if number of days from Loan Released Date is less than:</label>
                        <div class="col-sm-6">
                            <input class="form-control positive-integer" name="loan_move_first_repayment_date_days" id="inputLoanMoveFirstRepaymentDateDays" value="{{ old('loan_move_first_repayment_date_days', $loan_product->move_first_repayment_date ?? '') }}" type="text" min="1" max="2000">
                        </div>
                        <div class="col-sm-3">
                            <!-- <a class="btn btn-primary btn-sm" data-toggle="collapse" data-target="#loan_move_first_repayment_date_days">Help</a> -->
                        </div>
                    </div>

                    <div class="form-group">
                        <div class="col-sm-offset-3 col-sm-8">
                            <div id="loan_move_first_repayment_date_days" class="collapse">
                                <p><strong><u>Move First Repayment Date if number of days from Loan Released Date is less than</u></strong>
                                <p>This is an optional field. This is useful if the <b>First Repayment Date</b> is very close to the <b>Loan Released/Interest Start Date</b> and you would like to shift the entire loan schedule so the <b>First Repayment Date</b> is moved to the <b>Second Repayment Date</b> and the <b>Second Repayment Date</b> is moved to the <b>Third Repayment Date</b> and so on... The system looks at the days between the <b>Loan Released Date</b> and the <b>First Repayment Date</b>. If the days are less than the above value, the system will move the <b>First Repayment Date</b>.</p>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="inputLoanScheduleDescription" class="col-sm-3 control-label">Loan Schedule Description</label>
                        <div class="col-sm-6">
                            <input type="text" name="loan_schedule_description" class="form-control" id="inputLoanScheduleDescription" placeholder="Loan Schedule Description" value="{{ old('loan_schedule_description', $loan_product->loan_schedule_description ?? '') }}">
                        </div>
                        <div class="col-sm-3">
                            <!-- <a class="btn btn-primary btn-sm" data-toggle="collapse" data-target="#loan_schedule_description">Help</a> -->
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="col-sm-offset-3 col-sm-8">
                            <div id="loan_schedule_description" class="collapse">
                                <p><strong><u>Loan Schedule Description</u></strong>
                                <p>You can specify the description for each repayment installment in the loan schedule. If you leave this empty, the word <b>Repayment</b> will be added as description for each installment.</p>
                            </div>
                        </div>
                    </div>
                    <hr>
                    <p class="text-red margin"><b>Loan Status:</b></p>

                    <div class="well">Below, you can choose the <b>Loan Status</b> option that should be auto-selected on the <b>Add Loan</b> page. If you leave the below empty, the <b>Open</b> status will be selected by default for a new loan. But you may want another status such as the <b>Processing</b> status to be auto-selected for new loans.</div>
                    <div class="form-group">
                        <label for="inputStatusId" class="col-sm-3 control-label">Loan Status</label>
                        <div class="col-sm-4">
                            <select class="form-control" name="loan_status_id" id="inputStatusId">
                                <option value="8" {{ old('loan_status_id', $loan_product->loan_status ?? '') == '8' ? 'selected' : '' }}>Processing</option>
                                <option value="1" {{ old('loan_status_id', $loan_product->loan_status ?? '') == '1' ? 'selected' : '' }}>Open</option>
                                <option value="3" {{ old('loan_status_id', $loan_product->loan_status ?? '') == '3' ? 'selected' : '' }}>Defaulted</option>
                                <option value="371937" {{ old('loan_status_id', $loan_product->loan_status ?? '') == '371937' ? 'selected' : '' }}>----Credit Counseling</option>
                                <option value="371938" {{ old('loan_status_id', $loan_product->loan_status ?? '') == '371938' ? 'selected' : '' }}>----Collection Agency</option>
                                <option value="371939" {{ old('loan_status_id', $loan_product->loan_status ?? '') == '371939' ? 'selected' : '' }}>----Sequestrate</option>
                                <option value="371940" {{ old('loan_status_id', $loan_product->loan_status ?? '') == '371940' ? 'selected' : '' }}>----Debt Review</option>
                                <option value="371941" {{ old('loan_status_id', $loan_product->loan_status ?? '') == '371941' ? 'selected' : '' }}>----Fraud</option>
                                <option value="371942" {{ old('loan_status_id', $loan_product->loan_status ?? '') == '371942' ? 'selected' : '' }}>----Investigation</option>
                                <option value="371943" {{ old('loan_status_id', $loan_product->loan_status ?? '') == '371943' ? 'selected' : '' }}>----Legal</option>
                                <option value="371944" {{ old('loan_status_id', $loan_product->loan_status ?? '') == '371944' ? 'selected' : '' }}>----Write-Off</option>
                                <option value="9" {{ old('loan_status_id', $loan_product->loan_status ?? '') == '9' ? 'selected' : '' }}>Denied</option>
                                <option value="17" {{ old('loan_status_id', $loan_product->loan_status ?? '') == '17' ? 'selected' : '' }}>Not Taken Up</option>
                            </select>
                        </div>
                    </div>
                    <hr>
                    <p class="text-red margin"><b>Accounting:</b></p>
                    <div class="well">
                        When you add a loan and have disbursed the <b>Principal Amount</b> to the borrower and the <b>Loan Status</b> is set to Open, you can select where the funds came from. This will allow the system to make the proper journal entry. If you select a bank account below, it will auto populate for this loan product when adding a loan.
                    </div>



                    <div class="form-group">
                        <label for="inputDeaCashBankAccount" class="col-sm-3 control-label">Specify GL Mapping</label>
                        <div class="col-sm-9">
                            @php
                            // Define mapping of loan product fields to dropdown names
                            $glMappings = [
                            'control_gl' => 'control_gl',
                            'fees_gl' => 'fees_gl',
                            'principal_overdue_gl' => 'principal_overdue_gl',
                            'interest_overdue_gl' => 'interest_overdue_gl',
                            'interest_receivable_gl' => 'interest_receivable_gl',
                            'fees_in_suspense_gl' => 'fees_in_suspense_gl',
                            'interest_in_suspense_gl' => 'interest_in_suspense_gl',
                            'interest_income_gl' => 'interest_income_gl',
                            'fees_income_gl' => 'fees_income_gl'
                            ];
                            @endphp

                            @foreach($glMappings as $name)
                            <div class="form-group"> <label for="{{ $name }}">{{ ucwords(str_replace('_', ' ', $name)) }}</label>
                                <select name="{{ $name }}" id="{{ $name }}" class="form-control select2-gl">
                                    <option value="">Select GL Account</option>
                                    @foreach($chartOfAccounts as $account)
                                    <option value="{{ $account->id }}"
                                        {{ old($name, $mapping ? $mapping->$name : null) == $account->id ? 'selected' : '' }}>
                                        {{ $account->code }} ({{ $account->name }})
                                    </option>
                                    @endforeach
                                </select>
                            </div>
                            @endforeach


                        </div>

                    </div>
                    <hr>
                    <p class="text-red margin"><b>Apply Changes to Existing Journal Entries:</b></p>
                    <div class="well">If you select Yes below, all existing journal entries will be updated with the latest GLs.</div>
                    <div class="form-group">
                        <label for="inputDuplicate" class="col-sm-3 control-label">Stop Duplicate Repayments with same date and amount?</label>
                        <div class="col-sm-8">
                            <div class="radio">
                                <label>
                                    <input type="radio" name="update_gl" id="inputDuplicateNo" value="0" {{ old('update_gl', $loan_product->update_gl ?? 0) == '0' ? 'checked' : '' }}> No
                                </label>
                                &nbsp;&nbsp;&nbsp;&nbsp;
                                <label>
                                    <input type="radio" name="update_gl" id="inputDuplicateYes" value="1" {{ old('update_gl', $loan_product->update_gl ?? 0) == '1' ? 'checked' : '' }}> Yes
                                </label>
                            </div>
                        </div>
                    </div>

                </div>
        </div>
        <div class="box-footer">
            <button type="button" class="btn btn-default" onClick="parent.location=''">Back</button>
            <button type="submit" class="btn btn-info pull-right" data-loading-text="<i class='fa fa-spinner fa-spin '></i> Please Wait">Submit</button>
        </div><!-- /.box-footer -->
        </form>
</div>
<script>
    $("#pre_loader").hide();
</script>

</section>
</div><!-- /.content-wrapper -->
@endsection

@push('script')
<script src="/plugins/select2/select2.full.min.js"></script>
<script src="/include/js/confirm_dialog1.js"></script>
<!-- <script src="/include/js/analytics_live.js"></script> -->
<script>
    $('.numeral').toArray().forEach(function(field) {
        new Cleave(field, {
            numeral: true,
            numeralDecimalMark: '.',
            delimiter: ','
        })
    });
</script>
<!-- REQUIRED JS SCRIPTS -->
<script type="text/javascript">
    $(".numeric").numeric();
    $(".positive").numeric({
        negative: false
    });
    $(".positive-integer").numeric({
        decimal: false,
        negative: false
    });
    $(".negative-integer").numeric({
        decimal: false,
        negative: true
    });
    $(".decimal-2-places").numeric({
        decimalPlaces: 2
    });
    $(".decimal-4-places").numeric({
        decimalPlaces: 4
    });
    $("#remove").click(
        function(e) {
            e.preventDefault();
            $(".numeric,.positive,.positive-integer,.decimal-2-places,.decimal-4-places").removeNumeric();
        }
    );
</script>
<script>
    $(document).ready(function() {
        $(".slidingDiv :input").attr("disabled", true);
        $('.show_hide').click(function(e) {
            if ($('.show_hide').is(":checked"))
                $(".slidingDiv :input").attr("disabled", false);
            else
                $(".slidingDiv :input").attr("disabled", true);
        });
    });
</script>
<script>
    function up() {
        var selectedOpts = $('#to option:selected');
        if (selectedOpts.length == 0) {

            alert("Select a column");

            e.preventDefault();

        }
        var selected = $("#to").find(":selected");
        var before = selected.prev();
        if (before.length > 0)
            selected.detach().insertBefore(before);
    }

    function down() {
        var selectedOpts = $('#to option:selected');
        if (selectedOpts.length == 0) {

            alert("Select a column");

            e.preventDefault();

        }
        var selected = $("#to").find(":selected");
        var next = selected.next();
        if (next.length > 0)
            selected.detach().insertAfter(next);
    }

    function selectAll() {
        var listbox = document.getElementById('to');
        for (var count = 0; count < listbox.options.length; count++) {
            listbox.options[count].selected = true;
        }
    }
</script>
<script src="/include/js/jquery.bootstrap-touchspin.min.js"></script>
<script>
    function setInterestPeriod() {
        var inputLoanInterestPeriodVal = $("#inputLoanInterestPeriod option:selected").text();
        $("#inputMinInterestPeriod").html(inputLoanInterestPeriodVal);
        $("#inputMaxInterestPeriod").html(inputLoanInterestPeriodVal);
        $("#inputDefaultInterestPeriod").html(inputLoanInterestPeriodVal);
    }

    function setLoanDurationPeriod() {
        var inputLoanDurationPeriodVal = $("#inputLoanDurationPeriod option:selected").text();
        $("#inputMinLoanDurationPeriod").html(inputLoanDurationPeriodVal);
        $("#inputMaxLoanDurationPeriod").html(inputLoanDurationPeriodVal);
        $("#inputDefaultLoanDurationPeriod").html(inputLoanDurationPeriodVal);
    }

    function enableDisableExtendLoan() {
        if ($("#inputExtendLoanYes").prop("checked")) {
            $('input[name="after_maturity_percentage_or_fixed"]').prop('disabled', false);
            $('#inputAmCalculateInterestOn').prop('disabled', false);
            $('#inputAmInterest').prop('disabled', false);
            $('#inputAmLoanPaymentSchemeId').prop('disabled', false);
            $('#inputAmRecurringPeriod').prop('disabled', false);
            $('input[name="after_maturity_include_fees"]').prop('disabled', false);
            $('input[name="after_maturity_past_maturity_status"]').prop('disabled', false);
        } else if ($("#inputExtendLoanNo").prop("checked")) {
            $('input[name="after_maturity_percentage_or_fixed"]').prop('disabled', true);
            $('#inputAmCalculateInterestOn').prop('disabled', true);
            $('#inputAmInterest').prop('disabled', true);
            $('#inputAmLoanPaymentSchemeId').prop('disabled', true);
            $('#inputAmRecurringPeriod').prop('disabled', true);
            $('input[name="after_maturity_include_fees"]').prop('disabled', true);
            $('input[name="after_maturity_past_maturity_status"]').prop('disabled', true);
        }

    }

    $('input[type=radio][name=after_maturity_extend_loan]').on('change', function() {
        enableDisableExtendLoan();
        checkAMRadio();
    });

    function checkAMRadio() {
        var val = $("input[name=after_maturity_percentage_or_fixed]:checked").val();
        if (val == "percentage") {
            $("#inputAMCalculateInterestOnLabel").text("Calculate Interest on");
            $("#inputAMInterestOrFixedLabel").text("Loan Interest Rate After Maturity %");
            $("#inputAmInterest").removeClass('decimal-2-places');
            $("#inputAmInterest").addClass('decimal-4-places');
            $(".decimal-4-places").numeric({
                decimalPlaces: 4
            });
        } else if (val == "fixed") {
            $("#inputAMCalculateInterestOnLabel").text("Calculate Interest if there is");
            $("#inputAMInterestOrFixedLabel").text("Loan Interest Amount After Maturity");
            $("#inputAmInterest").removeClass('decimal-4-places');
            $("#inputAmInterest").addClass('decimal-2-places');

            $(".decimal-2-places").numeric({
                decimalPlaces: 2
            });
        }
    }
    $('input[type=radio][name=after_maturity_percentage_or_fixed]').on('change', function() {
        checkAMRadio();
    });
    enableDisableExtendLoan();
    checkAMRadio();

    $('#inputMinLoanNumOfRepayments, #inputDefaultLoanNumOfRepayments, #inputMaxLoanNumOfRepayments, #inputAmRecurringPeriod, #inputLoanMoveFirstRepaymentDateDays').TouchSpin({
        min: 0,
        max: 2000
    });

    function enableDisableMethod() {
        var inputLoanInterestMethod = document.getElementById("inputLoanInterestMethod").value;
        var inputLoanPaymentSchemeId = document.getElementById("inputLoanPaymentSchemeId");

        if ((inputLoanInterestMethod == "flat_rate") || (inputLoanInterestMethod == "")) {
            $("#inputFirstRepaymentAmount").prop('disabled', false);
            $("#inputLastRepaymentAmount").prop('disabled', false);
        } else {
            $("#inputFirstRepaymentAmount").prop('disabled', true);
            $("#inputLastRepaymentAmount").prop('disabled', true);
        }

        var inputLoanInterestMethod = document.getElementById("inputLoanInterestMethod").value;
        if ((inputLoanInterestMethod == "flat_rate") || (inputLoanInterestMethod == "interest_only") || (inputLoanInterestMethod == "")) {
            document.getElementById("inputInterestTypeFixed").disabled = false;
        } else {
            document.getElementById("inputInterestTypeFixed").disabled = true;
            document.getElementById("inputInterestTypePercentage").checked = true;
        }

        if ((inputLoanInterestMethod == "reducing_rate_equal_installments") || (inputLoanInterestMethod == "")) {
            $("#inputBalloonRepaymentAmount").prop('disabled', false);
        } else {
            $("#inputBalloonRepaymentAmount").prop('disabled', true);

        }
    }
</script>

<script>
    function enableDisablePostingPeriod() {
        if ($('#inputAutomaticPaymentsYes').is(":checked")) {
            $("#inputPaymentPostingPeriod").prop('disabled', false);
            $('input[name="automated_payments_dea_cash_bank_account[]"]').prop("disabled", false);
        } else if ($('#inputAutomaticPaymentsNo').is(":checked")) {
            $("#inputPaymentPostingPeriod").prop('disabled', true);
            $("#inputPaymentPostingPeriod").prop("selectedIndex", 0);
            $('input[name="automated_payments_dea_cash_bank_account[]"]').prop("disabled", true);
        }
    }
    $('input[type=radio][name=automatic_payments]').on('change', function() {
        enableDisablePostingPeriod();
    });
    enableDisablePostingPeriod();
</script>
<script type="text/javascript">
    $('#form').on('submit', function(e) {

        // Deferred: layouts/admin.blade.php also listens for 'submit' on every
        // form (bound at DOMContentLoaded, so it runs *after* this handler) and
        // reads event.submitter.disabled to detect a duplicate resubmission. If we
        // disable the button synchronously here, that check sees it as already-
        // disabled and cancels the first click via preventDefault() before any
        // request is sent. Deferring lets the global handler's check run first.
        setTimeout(() => {
            $(this).find('button[type=submit]').prop('disabled', true);
            $('.btn').prop('disabled', true);
            $('.btn').button('loading');
        }, 0);
        return true;
    });
</script>



<!-- 
<link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet" />

Add jQuery (Required for Select2) -->
<!-- <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script> -->

<!-- Add Select2 JS -->
<!-- <script src/>="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script> --> -->
<script>
    $(document).ready(function() {
        // Initialize Select2 for the GL Accounts dropdowns
        $('.select2-gl').select2({
            placeholder: 'Select GL Account',
            allowClear: true,
            width: '100%',
            minimumResultsForSearch: 0, // Ensures all options are shown when opened
            matcher: function(params, data) {
                if ($.trim(params.term) === '') {
                    return data;
                }
                if (data.text.toLowerCase().includes(params.term.toLowerCase())) {
                    return data;
                }
                return null;
            }
        });

        // Initialize Select2 for the branches dropdown
        $(".branches_select").select2({
            placeholder: "Select a branch",
            allowClear: true
        });
    });
</script>



@endpush