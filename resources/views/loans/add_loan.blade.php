@extends('layouts.admin')

@section('page-title')
{{__('Home Branch')}}
@endsection


@push('page-script')
<link href="/s3_uploader/file-uploader/file-uploader-gallery.min.css" rel="stylesheet">
<script src="/s3_uploader/file-uploader/file-uploader.min.js"></script>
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
        <h1>{{$edit_loan==1 ?'Edit Loan' : 'Add Loan'}}<small>
                <!-- <a href="/solution/articles/17000013919-add-loan-and-edit-loan" target="_blank">Help</a> -->
            </small>
        </h1>
    </section>

    <!-- Main content -->
    <section class="content">
        @include('partials.flash')

        <div class="box box-info">
           
                <form
                    action="{{ $edit_loan ? url('/loans/add_loan') . '?edit_loan=1&loan_id=' . $copyloan->id . '&tab=tab_terms' : url('/loans/add_loan') }}"
                    class="form-horizontal"
                    method="post"
                    enctype="multipart/form-data"
                    name="form"
                    id="form">
                    @csrf
                    <input type="hidden" name="back_url" value="">
                    <input type="hidden" name="left_menu_add_loan" value="1">
                    <input type="hidden" name="borrower_id" value="">
                    <input type="hidden" name="add_loan" value="1">
                    <div class="box-body">
                        <div class="form-group">
                            <label for="inputLoanType" class="col-sm-3 control-label">Loan Product</label>
                            <div class="col-sm-6">
                                <select class="form-control" name="loan_product_id" id="inputLoanType" onchange="window.location.href = '/loans/add_loan?left_menu_add_loan=1&loan_product_id=' + this.value">
                                    @foreach($loan_products as $loan)
                                    @if(request()->query('loan_product_id') == $loan->id)
                                    <option selected value="{{ $loan->id }}">
                                        {{ $loan->loan_product_name }}
                                    </option>
                                    @else
                                    <option value="{{ $loan->id }}" @if($copyloan and $copyloan->loan_product_id == $loan->id) Selected @endif>
                                        {{ $loan->loan_product_name }}
                                    </option>
                                    @endif
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-sm-3">
                                <div class="pull-left" style="margin-top:5px">
                                    <a href="/add_loan_products" target="_blank">Add/Edit Loan Products</a>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputBorrowerId" class="col-sm-3 control-label">Borrower</label>
                            <div class="col-sm-6">
                                <select class="form-control select2" name="borrower_id" id="inputBorrowerId" style="width: 100%;" required>
                                    <option value=""></option>

                                    @foreach($borrowers as $borrower)
                                    <option @if($borrower_id> 0 && $borrower_id==$borrower->id) Selected @endif @if($copyloan and $copyloan->borrower_id == $borrower->id) Selected @endif value="{{ $borrower->id }}">
                                        {{ $borrower->first_name }} - {{ $borrower->last_name }} - {{ $borrower->unique_number }}
                                    </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="form-group">

                            <label for="inputLoanApplicationId" class="col-sm-3 control-label">Loan #</label>
                            <div class="col-sm-6">
                                <input type="text" name="loan_account_number" class="form-control" id="inputLoanApplicationId" required value="{{$loan_account}}">
                            </div>
                            <div class="col-sm-3">
                                <div class="pull-left" style="margin-top:5px">
                                    <!-- <a href="/admin/add_branch?edit_branch=1&branch_id=58823#generate_unique_loan_numbers" target="_blank">Set Custom Loan #</a> -->
                                </div>
                            </div>
                        </div>
                        <hr>
                        <div class="panel panel-default">
                            <div class="panel-body bg-gray text-bold">Loan Terms (required fields):</div>
                        </div>
                        <h5 class="text-red text-bold">Principal:</h5>
                        <div class="form-group">
                            <label for="inputDisbursedById" class="col-sm-3 control-label">Disbursed By</label>
                            <div class="col-sm-6">
                                @php
                                $disbursedByOptions = isset($loan_product->disbursed_by) ? explode(',',$loan_product->disbursed_by): [];

                                @endphp
                                <select class="form-control" name="loan_disbursed_by_id" id="inputDisbursedById" required>
                                    @if(count($disbursedByOptions)>1)
                                    @foreach ($disbursedByOptions as $option)
                                    <option @if($copyloan and $copyloan->disbursed_by == $option) Selected @endif value="{{ $option }}">
                                        {{ $option }}
                                    </option>
                                    @endforeach
                                    @else
                                    <option value="1">Cash</option>
                                    <option value="2">Cheque</option>
                                    <option value="3">Wire Transfer</option>
                                    <option value="4">Online Transfer</option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-sm-3">
                                <div class="pull-left" style="margin-top:5px">
                                    <!-- <a href="/admin/view_loan_disbursed_by" target="_blank">Add/Edit Disbursed By</a> -->
                                </div>
                            </div>
                        </div>
                        <div class="form-group">

                            <label for="inputLoanPrincipalAmount" class="col-sm-3 control-label">Principal Amount</label>
                            <div class="col-sm-6">
                                <input type="text" name="loan_principal_amount" class="form-control numeral" id="inputLoanPrincipalAmount" placeholder="Principal Amount" required value="{{$copyloan ? $copyloan->loan_amount : (isset($loan_product) ? $loan_product->default_principal_amount : '')}}">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputLoanDisbursementDate" class="col-sm-3 control-label"> Disbursement Date</label>
                            <div class="col-sm-6">
                                <input type="text" name="loan_disbursement_date" class="form-control date_select date_select_release" id="inputLoanDisbursementDate" placeholder="yyyy-mm-dd" value="{{business_date()}}" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputMoratoriumPeriod" class="col-sm-3 control-label">Moratorium Period (In Days)</label>
                            <div class="col-sm-6">
                                <input type="number" name="moratorium_period" class="form-control" id="inputMoratoriumPeriod" value="0" min="0" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputLoanReleasedDate" class="col-sm-3 control-label">Effective Date</label>
                            <div class="col-sm-6">
                                <input readonly type="text" name="loan_released_date" class="form-control date_select date_select_release" id="inputLoanReleasedDate" placeholder="yyyy-mm-dd" value="{{business_date()}}" required>
                            </div>
                        </div>
                        <hr>
                        <h5 class="text-red text-bold">Interest:</h5>
                        <div class="form-group">
                            <label for="inputLoanInterestMethod" class="col-sm-3 control-label">Interest Method</label>
                            <div class="col-sm-6">
                                <select class="form-control" name="loan_interest_method" id="inputLoanInterestMethod" required onChange="enableDisableMethod();">
                                    @php
                                    $selectedMethod = $copyloan ? $copyloan->interest_method : (old('loan_interest_method', $loan_product->interest_method ?? ''));
                                    @endphp
                                    <option value="flat_rate" {{ $selectedMethod == 'flat_rate' ? 'selected' : '' }}>Flat Rate</option>
                                    <option value="reducing_rate_equal_installments" {{ $selectedMethod == 'reducing_rate_equal_installments' ? 'selected' : '' }}>Reducing Balance - Equal Installments</option>
                                    <option value="reducing_rate_equal_principal" {{ $selectedMethod == 'reducing_rate_equal_principal' ? 'selected' : '' }}>Reducing Balance - Equal Principal</option>
                                    <option value="interest_only" {{ $selectedMethod == 'interest_only' ? 'selected' : '' }}>Interest-Only</option>
                                    <option value="compound_interest" {{ $selectedMethod == 'compound_interest' ? 'selected' : '' }}>Compound Interest</option>
                                </select>
                            </div>

                        </div>
                        <div class="form-group">
                            <label for="inputLoanInterestType" class="col-sm-3 control-label">Interest Type</label>
                            <div class="col-sm-6">
                                @php
                                $selectedInterestType = $copyloan ? $copyloan->interest_type : (old('loan_interest_type', $loan_product->interest_type ?? 'percentage'));
                                @endphp
                                <div class="radio">
                                    <label>
                                        <input type="radio" name="loan_interest_type" id="inputInterestTypePercentage" value="percentage" onclick="checkITPRRadio()" {{ $selectedInterestType == 'percentage' ? 'checked' : '' }}>
                                        I want Interest to be percentage % based
                                    </label>
                                </div>
                                <div class="radio">
                                    <label>
                                        <input type="radio" name="loan_interest_type" id="inputInterestTypeFixed" value="fixed" onclick="checkITPRRadio()" {{ $selectedInterestType == 'fixed' ? 'checked' : '' }}>
                                        I want Interest to be a fixed amount Per Cycle
                                    </label>
                                </div>
                            </div>

                        </div>
                        <div class="form-group">
                            <label for="inputLoanInterest" id="inputLoanInterestLabel" class="col-sm-3 control-label">Loan Interest %</label>
                            <div class="col-sm-3">
                                <input type="text" name="loan_interest" class="form-control decimal-4-places" id="inputLoanInterest" placeholder=" %" value="{{$copyloan ? $copyloan->interest_amount : (isset($loan_product) ? $loan_product->default_loan_interest : '')}}" required>

                            </div>
                            <div class="col-sm-3">
                                <select class="form-control" name="loan_interest_period" id="inputInterestPeriod" onChange="check();">
                                    @php
                                    $selectedInterestPeriod = $copyloan ? $copyloan->loan_interest_period : (isset($loan_product) ? $loan_product->loan_interest_period : '');
                                    @endphp
                                    <option value="Day" {{ $selectedInterestPeriod == 'Day' ? 'selected' : '' }}>Per Day</option>
                                    <option value="Week" {{ $selectedInterestPeriod == 'Week' ? 'selected' : '' }}>Per Week</option>
                                    <option value="Month" {{ $selectedInterestPeriod == 'Month' ? 'selected' : '' }}>Per Month</option>
                                    <!-- <option value="Year" {{ $selectedInterestPeriod == 'Year' ? 'selected' : '' }}>Per Year</option>
                                    <option value="Loan" {{ $selectedInterestPeriod == 'Loan' ? 'selected' : '' }}>Per Loan</option> -->
                                </select>

                            </div>
                        </div>
                        <hr>
                        <h5 class="text-red text-bold">Duration:</h5>
                        <div class="form-group">

                            <label for="inputLoanDuration" class="col-sm-3 control-label">Loan Duration</label>
                            <div class="col-sm-3">
                                <input class="form-control positive-integer" name="loan_duration" id="inputLoanDuration" value="{{isset($loan_product) ? $loan_product->default_loan_duration : 1}}" type="text" min="1" max="2000" required onChange="setNumofRep();" oninput="setNumofRep();">


                            </div>
                            <div class="col-sm-3">
                                @php
                                // Check if $loan_product is available and set the selected value
                                $selectedDurationPeriod = $copyloan ? $copyloan->loan_duration_period : (isset($loan_product) ? $loan_product->loan_duration_period : '');
                                @endphp

                                <select class="form-control" name="loan_duration_period" id="inputLoanDurationPeriod" required onChange="setNumofRep();">
                                    <option value=""></option>
                                    <option value="Days" {{ $selectedDurationPeriod == 'Days' ? 'selected' : '' }}>Days</option>
                                    <option value="Weeks" {{ $selectedDurationPeriod == 'Weeks' ? 'selected' : '' }}>Weeks</option>
                                    <option value="Months" {{ $selectedDurationPeriod == 'Months' ? 'selected' : '' }}>Months</option>
                                    <!-- <option value="Years" {{ $selectedDurationPeriod == 'Years' ? 'selected' : '' }}>Years</option> -->
                                </select>

                            </div>
                        </div>
                        <hr>
                        <h5 class="text-red text-bold">Repayments:</h5>
                        <div class="form-group">
                            <label for="inputLoanPaymentSchemeId" class="col-sm-3 control-label">Repayment Cycle</label>
                            @php
                            // Ensure $loan_product is available and explode repayment_cycle into an array
                            $repaymentCycles = isset($loan_product->repayment_cycle) ? $loan_product->repayment_cycle : '';
                            // Define available options
                            $availableOptions = [
                            '6' => 'Daily',
                            '4' => 'Weekly',
                            '9' => 'Biweekly',
                            '3' => 'Monthly',
                            '12' => 'Bimonthly',
                            '13' => 'Quarterly',
                            '781' => 'Every 4 Months',
                            '14' => 'Semi-Annual',
                            '1943' => 'Every 9 Months',
                            '11' => 'Yearly',
                            '10' => 'Lump-Sum'
                            ];
                            @endphp

                            <div class="col-sm-6">
                                <select class="form-control" name="loan_payment_scheme_id" id="inputLoanPaymentSchemeId" required onChange="disableNumRepayments(); setNumofRep();">
                                    <option value=""></option>
                                    @foreach(getRepaymentCycle() as $rep)
                                    <option @if($copyloan and $copyloan->repayment_cycle == $rep) Selected @endif value="{{$rep}}">{{ucfirst($rep)}}</option>
                                    @endforeach
                                </select>
                            </div>


                            <div class="col-sm-3">
                                <div class="pull-left" style="margin-top:5px">
                                    <!-- <a href="/admin/view_repayment_cycles" target="_blank">Add Repayment Cycle</a> -->
                                </div>
                            </div>
                        </div>


                        <div class="form-group">
                            <label for="inputLoanNumOfRepayments" class="col-sm-3 control-label">Number of Repayments</label>
                            <div class="col-sm-3">
                                <input class="form-control positive-integer" name="loan_num_of_repayments" id="inputLoanNumOfRepayments" value="{{$copyloan ? $copyloan->number_of_repayments : (isset($loan_product) ? $loan_product->default_number_of_repayments : 1)}}" type="text" min="1" max="2000" required onChange="removeNumRepaymentsMessage()" oninput="removeNumRepaymentsMessage();">

                            </div>

                            <div class="col-sm-6" id="inputLoanNumOfRepaymentsChanged">
                            </div>
                        </div>
                        <hr>

                        <div class="panel panel-default">
                            <div class="panel-body bg-gray text-bold">Advance Settings: <a href="#" class="show_hide_advance_settings">Show</a></div>
                        </div>
                        <div class="slidingDivAdvanceSettings" style="display: none;">
                            <p>These are <u>optional</u> fields</p>
                            <div class="form-group">
                                <label for="inputLoanDecimalPlaces" class="col-sm-3 control-label">Decimal Places</label>
                                <div class="col-sm-6">
                                    @php
                                    // Ensure $loan_product is available and get the decimal_places value
                                    $decimalPlaces = $loan_product->decimal_places ?? '';

                                    // Define the available options
                                    $roundingOptions = [
                                    'round_off_to_two_decimal' => 'Round Off to 2 Decimal Places',
                                    'round_off_to_integer' => 'Round Off to Integer',
                                    'round_down_to_integer' => 'Round Down to Integer',
                                    'round_off_to_one_decimal' => 'Round Off to 1 Decimal Place',
                                    'round_up_to_one_decimal' => 'Round Up to 1 Decimal Place',
                                    'round_up_to_five' => 'Round Off to Nearest 5',
                                    'round_up_to_ten' => 'Round Up to Nearest 10',
                                    'round_off_to_hundred' => 'Round Off to Nearest 100'
                                    ];
                                    @endphp

                                    <select class="form-control" name="loan_decimal_places" id="inputLoanDecimalPlaces">
                                        @foreach ($roundingOptions as $value => $label)
                                        <option value="{{ $value }}" {{ $value == old('loan_decimal_places', $decimalPlaces) ? 'selected' : '' }}>
                                            {{ $label }}
                                        </option>
                                        @endforeach
                                    </select>

                                </div>
                                <div class="col-sm-3">
                                    <!-- <a class="btn btn-primary btn-sm" data-toggle="collapse" data-target="#decimal_places">Help</a> -->
                                </div>
                                <div class="col-sm-offset-3 col-sm-8">
                                    <div class="checkbox">
                                        <label>
                                            <input type="checkbox" id="inputLoanDecimalPlacesAdjustEachReaypment" name="loan_decimal_places_adjust_each_interest" value="1"> Round Up/Off Interest for all repayments in the loan schedule even if it exceeds total interest of loan.
                                        </label>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <div class="col-sm-offset-3 col-sm-8">
                                    <div id="decimal_places" class="collapse">
                                        <p><u><strong>Decimal Places</strong></u>
                                            <br>This is an optional field. Select if the repayment amounts should be calculated/shown in decimals or as integers (whole amounts without decimals). You can select from
                                        </p>

                                        <ul>
                                            <li><strong>Round Off to 2 Decimal Places</strong>
                                                <br>- This is the default option. For example 2.359 will be rounded off to 2.36
                                            </li>
                                            <li><strong>Round Off to Integer</strong>
                                                <br>- This will round off the value to an integer. For example 2.539 will be rounded off to 3.00
                                            </li>
                                            <li><strong>Round Off to 1 Decimal Places</strong>
                                                <br>- This will round off the value to one decimal place. For example 2.539 will be rounded off to 2.50, and 2.55 will become 2.60.
                                            </li>
                                            <li><strong>Round Off to Nearest 5</strong>
                                                <br>- This will round <u>off</u> the value to the nearest 5. For example, 12 will become 10, and 12.5 will also become 15.
                                            </li>
                                            <li><strong>Round Up to Nearest 10</strong>
                                                <br>- This will round <u>up</u> the value to the nearest 10. For example, 12.01 will become 20, and 16 will also become 20.
                                            </li>
                                            <li><strong>Round Off to Nearest 100</strong>
                                                <br>- This will round <u>off</u> the value to the nearest 100. For example, 110 will become 100, and 150 will also become 200.
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="inputLoanInterestStartDate" class="col-sm-3 control-label">Interest Start Date</label>
                                <div class="col-sm-6">
                                    <input type="text" name="loan_interest_start_date" class="form-control date_select" id="inputLoanInterestStartDate" placeholder="yyyy-mm-dd" value="">
                                </div>
                                <div class="col-sm-3">
                                    <!-- <a class="btn btn-primary btn-sm" data-toggle="collapse" data-target="#loan_interest_start_date">Help</a> -->
                                </div>
                            </div>
                            <div class="form-group">
                                <div class="col-sm-offset-3 col-sm-8">
                                    <div id="loan_interest_start_date" class="collapse">
                                        <p><u><strong>Interest Start Date (optional)</strong></u></p>
                                        <p>This is an optional field. You can select the date when interest will start to be calculated on the <strong>Principal Amount</strong> above. If you leave this field empty, the interest would start from the <strong>Loan Release Date</strong> selected above.</p>
                                        <p>For example, if you select weekly repayment and <b>Loan Release Date</b> is 1st January and you put <b>Interest Start Date</b> as 5th January, then the first repayment would be on 12th January (5+7). But if <b>Interest Start Date</b> is empty, then first repayment would be on 8th Jan (1+7).
                                        </p>
                                        <p>Some lending companies charge interest at a later date and give a few days interest free at the start of the loan. For example, if you release the loan on the night of 31st January, you might want interest to begin calculating on 1st February since there are only a few hours left in 31st January.</p>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="inputLoanFirstRepaymentDate" class="col-sm-3 control-label">First Repayment Date</label>
                                <div class="col-sm-6">
                                    <input type="text" name="loan_first_repayment_date" class="form-control date_select" id="inputLoanFirstRepaymentDate" placeholder="yyyy-mm-dd" value="">
                                </div>
                                <div class="col-sm-3">
                                    <!-- <a class="btn btn-primary btn-sm" data-toggle="collapse" data-target="#loan_first_repayment_date">Help</a> -->
                                </div>
                                <div class="col-sm-offset-3 d-none col-sm-8">
                                    <div class="checkbox">
                                        <label>
                                            <!-- <input type="checkbox" id="LoanFirstRepaymentAmountProRata" name="loan_first_repayment_pro_rata" value="1" onChange="first_repayment_pro_rata_click();"> Calculate first repayment on pro-rata basis -->

                                            <div class="checkbox">
                                                <label>
                                                    <input type="checkbox" id="inputLoanFeesProRata" name="loan_fees_pro_rata" value="1" disabled> Adjust Fees in first repayment on pro-rata basis
                                                </label>
                                            </div>

                                            <div class="checkbox">
                                                <label>
                                                    <input type="checkbox" id="inputLoanDoNotAdjustRemainingProRata" name="loan_do_not_adjust_remaining_pro_rata" value="1" disabled> Do not adjust remaining repayments (Flat-Rate and Interest-Only)
                                                </label>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <div class="col-sm-offset-3 col-sm-8">
                                    <div id="loan_first_repayment_date" class="collapse">
                                        <p><u><strong>First Repayment Date (optional)</strong></u>

                                            <br>This is an optional field. You can select the date of the first repayment. If you leave this field empty, the first repayment date would be calculated based on the <strong>Repayment Cycle</strong> above.
                                        </p>
                                        <p>For example, if you select weekly repayment and <b>Loan Release Date</b> is 1st January and you put <b>First Repayment Date</b> as 5th January, then the second repayment would be on 12th January (5+7). But if <b>First Repayment Date</b> is empty, then first repayment would be on 8th Jan (1+7).
                                        </p>
                                        <p>If you <b>check</b> <u>Calculate first repayment on pro-rata basis</u>, the first repayment amount will be calculated on pro-rata basis based on the first repayment date</p>
                                        <p>If you <b>check</b> <u>Adjust Fees in first repayment on pro-rata basis</u>, the non-deductable fees in first repayment amount will be calculated on pro-rata basis based on the first repayment date. After the first repayment, fees will be charged in full.</p>
                                        <p>If you <b>check</b> <u>Do not adjust remaining repayments (Flat-Rate and Interest-Only) </u>, the remaining repayments (after the first repayment) will remain the same as before. For example, let's assume there is $1000 due every repayment and there are total of 10 repayments and the first repayment has been calculated as $100 on pro-rata basis. If you leave this option <b>unchecked</b>, the remaining $900($1000-$100) will be divided equally among the remaining 9 repayments so each repayment will have $100 due($900/9). But if you <b>check</b> this option, each repayment will still have the original due of $1000 irrespective of what the first repayment is.</p>
                                        <p>Some lending companies charge the first repayment at an earlier date to reduce risk. For example, if the <strong>Repayment Cycle</strong> is <strong>Weekly</strong>, then the system would automatically set the repayments every week and the first repayment would be 1 week from the <strong>Loan Release Date&nbsp;</strong> But, you might want the first repayment earlier than 1 week to reduce risk or to follow a certain schedule. If you do select a date here, the repayment schedule will be calculated from the <strong>First Repayment Date</strong>.</p>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">

                                <label for="inputFirstRepaymentAmount" class="col-sm-3 control-label">First Repayment Amount</label>
                                <div class="col-sm-6">
                                    <input type="text" name="first_repayment_amount" class="form-control numeral" id="inputFirstRepaymentAmount" placeholder="First Repayment Amount" value="">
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
                                    <input type="text" name="last_repayment_amount" class="form-control numeral" id="inputLastRepaymentAmount" placeholder="Last Repayment Amount" value="">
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
                                <label for="inputLoanOverrideMaturityDate" class="col-sm-3 control-label">Override Maturity Date</label>
                                <div class="col-sm-6">
                                    <input type="text" name="loan_override_maturity_date" class="form-control date_select" id="inputLoanOverrideMaturityDate" placeholder="yyyy-mm-dd" value="">
                                </div>
                                <div class="col-sm-3">
                                    <!-- <a class="btn btn-primary btn-sm" data-toggle="collapse" data-target="#loan_override_maturity_date">Help</a> -->
                                </div>
                            </div>
                            <div class="form-group">
                                <div class="col-sm-offset-3 col-sm-8">
                                    <div id="loan_override_maturity_date" class="collapse">
                                        <p><strong><u>Override Maturity Date</u></strong>
                                            <br>This is an optional field. You can specify a maturity date for the loan. If you leave this field empty, the system will calculate maturity date as per the <strong>Repayment Cycle</strong> selected above.
                                        </p>
                                        <p>Some lending companies have specific maturity dates. For example, let's say you have a 1 month loan with daily repayments that starts on 15th May and ends on 14th June. But you don't want to count the days between the start and end date every time you add a loan since months have different number of days. In this example, you can select a really high value in <strong>Repayment Cycle</strong> like 60 Days and put 14th June in <strong>Override Maturity Date</strong>. The system will automatically stop the loan schedule at 14th June and divide the due amounts accordingly. Please note that the total due amounts will not change.</p>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="inputOverrideEachRepaymentAmount" class="col-sm-3 control-label">Override Each Repayment Amount to</label>
                                <div class="col-sm-6">
                                    <input type="text" name="override_each_repayment_amount" class="form-control numeral" id="inputOverrideEachRepaymentAmount" placeholder="Repayment Amount" value="">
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
                            <div class="form-group d-none">
                                <label for="inputInterestEachRepaymentProRata" class="col-sm-3 control-label">Calculate Interest in Each Repayment on Pro-Rata Basis?</label>
                                <div class="col-sm-6">
                                    <div class="radio">
                                        <label>
                                            <input type="radio" name="loan_interest_each_repayment_pro_rata" id="inputInterestEachRepaymentProRataNo" value="0" checked> No

                                        </label>
                                        &nbsp;&nbsp;&nbsp;&nbsp;
                                        <label>
                                            <input type="radio" name="loan_interest_each_repayment_pro_rata" id="inputInterestEachRepaymentProRataYes" value="1"> Yes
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
                                        For <i>Monthly/BiMonthly/Quarterly/Every 4 Months/Semi-Annual</i> loans, the system will look at the <b>Days in a Month for Loan Interest Calculation</b> field in <a href="/admin/account_settings" target="_blank">Account Settings</a>. For <i>Yearly</i> loans, it will look at the <b>Days in a Year for Loan Interest Calculation</b> field. Then, it will calculate the daily interest by dividing the amount due by the days figure in <a href="/admin/account_settings" target="_blank">Account Settings</a>. The daily interest will then be multiplied with the number of days between repayment dates to calculate the pro-rata interest amount.<br><br>
                                        Let's assume we have a monthly cycle loan released on 1st January and the first repayment is due on 1st February for $300. Firstly, the system will divide $300/30 days(<b>Days in a Month for Loan Interest Calculation</b> field in <a href="/admin/account_settings" target="_blank">Account Settings</a>) = <b>$10/day</b>. Secondly, there are <b>31 days</b> between 1st January and 1st February. To get the pro-rata amount for the first repayment, it is <b>31 days</b> x <b>$10/day</b> = $310.
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="inputLoanInterestSchedule" class="col-sm-3 control-label">How should Interest be charged in Loan Schedule?</label>
                                <div class="col-sm-6">
                                    <select class="form-control" name="loan_interest_schedule" id="inputLoanInterestSchedule">
                                        <option value="charge_interest_normally">Include interest normally as per Interest Method</option>
                                        <option value="charge_interest_on_released_date">Charge All Interest on the Released Date</option>
                                        <option value="charge_interest_on_first_repayment">Charge All Interest on the First Repayment</option>
                                        <option value="charge_interest_on_last_repayment">Charge All Interest on the Last Repayment</option>
                                        <option value="do_not_charge_interest_on_last_repayment">Do Not Charge Interest on the Last Repayment</option>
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
                                        <option value="charge_principal_normally">Include principal normally as per Interest Method</option>
                                        <option value="charge_principal_on_released_date">Charge All Principal on the Released Date</option>
                                        <option value="charge_principal_on_first_repayment">Charge All Principal on the First Repayment</option>
                                        <option value="charge_principal_on_last_repayment">Charge All Principal on the Last Repayment</option>
                                        <option value="do_not_charge_principal_on_last_repayment">Do Not Charge Principal on the Last Repayment</option>
                                        <option value="1">Do Not Charge Principal on the First 1 Repayment</option>
                                        <option value="2">Do Not Charge Principal on the First 2 Repayments</option>
                                        <option value="3">Do Not Charge Principal on the First 3 Repayments</option>
                                        <option value="4">Do Not Charge Principal on the First 4 Repayments</option>
                                        <option value="5">Do Not Charge Principal on the First 5 Repayments</option>
                                        <option value="6">Do Not Charge Principal on the First 6 Repayments</option>
                                        <option value="7">Do Not Charge Principal on the First 7 Repayments</option>
                                        <option value="8">Do Not Charge Principal on the First 8 Repayments</option>
                                        <option value="9">Do Not Charge Principal on the First 9 Repayments</option>
                                        <option value="10">Do Not Charge Principal on the First 10 Repayments</option>
                                        <option value="11">Do Not Charge Principal on the First 11 Repayments</option>
                                        <option value="12">Do Not Charge Principal on the First 12 Repayments</option>
                                        <option value="13">Do Not Charge Principal on the First 13 Repayments</option>
                                        <option value="14">Do Not Charge Principal on the First 14 Repayments</option>
                                        <option value="15">Do Not Charge Principal on the First 15 Repayments</option>
                                        <option value="16">Do Not Charge Principal on the First 16 Repayments</option>
                                        <option value="17">Do Not Charge Principal on the First 17 Repayments</option>
                                        <option value="18">Do Not Charge Principal on the First 18 Repayments</option>
                                        <option value="19">Do Not Charge Principal on the First 19 Repayments</option>
                                        <option value="20">Do Not Charge Principal on the First 20 Repayments</option>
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
                                    <input type="text" name="loan_balloon_repayment_amount" class="form-control numeral" id="inputBalloonRepaymentAmount" placeholder="Baloon Repayment Amount" value="" disabled>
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
                                    <input class="form-control positive-integer" name="loan_move_first_repayment_date_days" id="inputLoanMoveFirstRepaymentDateDays" value="" type="text" min="0" max="2000">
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
                        </div>
                        <!-- <hr> -->
                        <div class=" d-none panel panel-default">
                            <div class="panel-body bg-gray text-bold">Automated Payments: <a href="#" class="show_hide_automated_payments">Show</a></div>
                        </div>

                        <div class="slidingDivAutomatedPayments" style="display: none;">
                            <div class="well">
                                If you select <b>Yes</b> below, the system will automatically add due payments on the schedule dates for this loan. This is useful if you expect to receive payments <u>on time</u> for this loan. For example, you may have a direct deposit or payroll system which automatically deducts payment from the borrower on the scheduled dates. This will save you time from having to manually add payments on TribeArc on the scheduled dates.<br><br>
                                You can also do a bulk update of all loans with automated payment settings by visiting <b><a href="/admin/index" target="_blank">Admin</a></b>(top menu) &#8594; <b>Loans</b> &#8594; <b><a href="/admin/bulk_update_automated_payments" target="_blank">Bulk Update Loans with Automated Payments</a></b>.
                            </div>
                            <div class="form-group">
                                <label for="inputAutomaticPayments" class="col-sm-3 control-label">Add Automatic Payments</label>
                                <div class="col-sm-9">
                                    <div class="radio">
                                        <label>
                                            <input type="radio" name="automatic_payments" id="inputAutomaticPaymentsNo" value="0" onclick="enableDisablePostingPeriod()" checked> No

                                        </label>

                                        &nbsp;&nbsp;&nbsp;&nbsp;
                                        <label>
                                            <input type="radio" name="automatic_payments" id="inputAutomaticPaymentsYes" value="1" onclick="enableDisablePostingPeriod()"> Yes

                                        </label>
                                    </div>
                                    If you select <b>Yes</b> above, the system will automatically add the due payments on every repayment cycle based on the scheduled dates.
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="inputPaymentPostingPeriod" class="col-sm-3 control-label">Time to Post between</label>
                                <div class="col-sm-6">
                                    <select class="form-control" name="payment_posting_period" id="inputPaymentPostingPeriod" disabled>
                                        <option value="0" selected>
                                        <option value="1">12.01am - 04.00am</option>
                                        <option value="2">04.01am - 08.00am</option>
                                        <option value="3">08.01am - 12.00pm</option>
                                        <option value="4">12.01pm - 04.00pm</option>
                                        <option value="5">04.01pm - 08.00pm</option>
                                        <option value="6">08.01pm - 11.59pm</option>
                                    </select>
                                    The payment will be added between the above selected times on the scheduled dates. If you change <b>Add Automatic Payments</b> to <b>No</b> before this time, the system will not add the payment.
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="inputAutomaticPaymentsDeaCashBankAccount" class="col-sm-3 control-label">Cash/Bank</label>
                                <div class="col-sm-6">
                                    <select class="form-control" name="automated_payments_dea_cash_bank_account" id="inputAutomaticPaymentsDeaCashBankAccount" disabled>
                                        <option value="0">Cash</option>
                                        <option value="29566">Operating Account</option>
                                    </select>
                                    <!-- Select the bank account where the money will be received. This will allow the system to make the proper journal entry. <br><small>To bulk reconcile past entries with bank accounts, please visit Accounting(left menu) &#8594; <a href="/accounting/dea/reconcile/reconcile_entries">Reconcile Entries</a></small> -->
                                </div>
                                <div class="col-sm-3">
                                    <div class="pull-left" style="margin-top:5px">
                                        <a href="/accounting/dea/bank_accounts/view_bank_accounts" target="_blank">Add/Edit Bank Accounts</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <hr>
                        <div class="panel panel-default">
                            <div class="panel-body bg-gray text-bold">Loan Fees:
                                <!-- <a class="btn btn-primary btn-xs pull-right" data-toggle="collapse" data-target="#loan_fee_schedule">Help</a> -->
                            </div>
                        </div>
                        @if($loan_fees->count() > 0)

                        @foreach($loan_fees as $key=>$loan_fee)
                        <div class="form-group">
                            @if($loan_fee->fee_calculation_type=='percentage')
                            <label for="inputLoanFee_11288" class="col-sm-3 control-label">{{$loan_fee->name}} <br><small>% of {{$loan_fee->fee_percentage_of}}</small></label>
                            @else
                            <label for="inputLoanFee_11288" class="col-sm-3 control-label">{{$loan_fee->name}} <br><small>Fixed Amount</small></label>
                            @endif

                            <div class="col-sm-4">
                                <input type="text" name="loan_fee_id_{{$loan_fee->id}}" class="form-control  decimal-4-places" id="inputLoanFee_11288" placeholder="Set Value" value="{{isset($fees_values) && isset($fees_values[$loan_fee->id]) ? $fees_values[$loan_fee->id]['value'] : ''}}">

                                Min 0 - Any
                            </div>

                        </div>
                        @endforeach
                        @else
                        <p class="margin">There are no fees in your account. To add fees, please <a href="/admin/view_loan_fees" target="_blank">click here.</a></p>
                        @endif




                        <!-- <hr>
                        <div class="panel panel-default">
                            <div class="panel-body bg-gray text-bold">Extend Loan After Maturity Until Fully Paid: <a href="#" class="show_hide_extended_loan">Show</a></div>
                        </div>

                        <div class="slidingDivExtendedLoan" style="display: none;">
                            <div class="well">
                                If you select <b>Yes</b> below, the system will automatically add interest after the maturity date if the loan is not fully paid.<br><br>
                                Please note that if you have setup automated penalties, the <i>After Maturity Date Penalty</i> will not be applicable since the <u>loan will never expire</u>. Only the <i>Late Repayment Penalty</i> will be applied. If you would like to apply the <i>After Maturity Date Penalty</i>, then please set <b>Keep the loan status as Past Maturity even after loan is extended</b> as <b>Yes</b>.<br><br>

                                Also, you will not be able to add any payments that are used to adjust the schedule or with manual composition.
                            </div>

                            <div class="form-group">
                                <label form="" class="col-sm-3 control-label">Extend Loan After Maturity</label>
                                <div class="col-sm-5">
                                    <div class="radio">
                                        <label>
                                            <input type="radio" name="after_maturity_extend_loan" value="0" id="inputExtendLoanNo" checked>No
                                        </label>
                                        &nbsp;&nbsp;&nbsp;&nbsp;
                                        <label>
                                            <input type="radio" name="after_maturity_extend_loan" value="1" id="inputExtendLoanYes">Yes
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label form="" class="col-sm-3 control-label">Interest Type</label>
                                <div class="col-sm-7">
                                    <div class="radio">
                                        <label>
                                            <input type="radio" name="after_maturity_percentage_or_fixed" id="inputAmPercentage" value="percentage" checked>
                                            I want Interest to be percentage % based
                                        </label>
                                    </div>
                                    <div class="radio">
                                        <label>
                                            <input type="radio" name="after_maturity_percentage_or_fixed" id="inputAmFixed" value="fixed"> I want Interest to be a fixed amount

                                        </label>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <label form="" id="inputAMCalculateInterestOnLabel" class="col-sm-3 control-label">Calculate Interest on</label>
                                <div class="col-sm-5">
                                    <select class="form-control" name="after_maturity_calculate_interest_on" id="inputAmCalculateInterestOn">

                                        <option value="0" selected></option>
                                        <option value="1">Overdue Principal Amount</option>
                                        <option value="7">Overdue Interest Amount</option>
                                        <option value="2">Overdue (Principal + Interest) Amount</option>
                                        <option value="3">Overdue (Principal + Interest + Fees) Amount</option>
                                        <option value="6">Overdue (Principal + Interest + Penalty) Amount</option>
                                        <option value="4">Overdue (Principal + Interest + Fees + Penalty) Amount</option>
                                        <option value="8">Overdue (Interest + Fees) Amount</option>
                                        <option value="5">Total Principal Amount Released</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group">
                                <label form="inputAmInterest" id="inputAMInterestOrFixedLabel" class="col-sm-3 control-label">Loan Interest Rate After Maturity %</label>
                                <div class="col-sm-5">
                                    <input type="text" class="form-control decimal-4-places" name="after_maturity_loan_interest" id="inputAmInterest" placeholder="Numbers or decimal only" value="">
                                </div>
                            </div>
                            <div class="form-group">
                                <label form="inputAmRecurringPeriod" class="col-sm-3 control-label">Recurring Period After Maturity</label>
                                <div class="col-sm-2">
                                    <input type="text" class="form-control" name="after_maturity_recurring_period_num" id="inputAmRecurringPeriod" value="">
                                </div>
                                <div class="col-sm-2">
                                    <select class="form-control" name="after_maturity_recurring_period_payment_scheme_id" id="inputAmLoanPaymentSchemeId">
                                        <option value=""></option>
                                        @foreach(getRepaymentCycle() as $rep)
                                        <option value="{{$rep}}">{{ucfirst($rep)}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label form="" class="col-sm-3 control-label">Include Fees After Maturity</label>

                                <div class="col-sm-9">
                                    <div class="radio">
                                        <label>
                                            <input type="radio" name="after_maturity_include_fees" value="0" checked>No
                                        </label>&nbsp;&nbsp;&nbsp;&nbsp;
                                        <label>
                                            <input type="radio" name="after_maturity_include_fees" value="1">Yes
                                        </label>
                                    </div>
                                    Only Loan Fees that are selected as <b>Charge Same Fee on All Repayments (fixed)</b> or <b>Charge Fee Each Repayment on the Due ... Amount</b> will be added.
                                </div>
                            </div>

                            <div class="form-group">
                                <label form="" class="col-sm-3 control-label">Keep the loan status as Past Maturity even after loan is extended</label>

                                <div class="col-sm-9">
                                    <div class="radio">
                                        <label>
                                            <input type="radio" name="after_maturity_past_maturity_status" value="0" checked>No
                                        </label>&nbsp;&nbsp;&nbsp;&nbsp;
                                        <label>
                                            <input type="radio" name="after_maturity_past_maturity_status" value="1">Yes
                                        </label>
                                    </div>
                                    If you select <b>Yes</b>, the system will keep the loan status as <b>Past Maturity</b> even after loan has been extended. If you select <b>No</b>, the loan will never be marked as <b>Past Maturity</b> since it is constantly being extended once maturity date is reached.
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="inputAmApplyToDate" class="col-sm-3 control-label">(Optional) Apply to the following date:</label>
                                <div class="col-sm-5">
                                    <input type="text" name="after_maturity_apply_to_date" class="form-control date_select" id="inputAmApplyToDate" placeholder="yyyy-mm-dd" value="">
                                    This is an optional field. Leave this empty if you want the extend loan after maturity to be applied indefinitely.
                                </div>
                            </div>
                        </div> -->
                        <!-- <hr>
                    <div class="panel panel-default">
                        <div class="panel-body bg-gray text-bold">Loan Status:</div>
                    </div> -->
                        <div class="form-group">
                            <label for="inputStatusId" class="col-sm-3 control-label">Loan Status</label>
                            <div class="col-sm-4">
                                <select class="form-control" name="loan_status_id" id="inputStatusId">
                                    //auto select open status for new loan
                                    @foreach ($loanStatuses as $status)
                                    <option {{ $status->name == 'Open' ? 'selected' : '' }}  value="{{ strtolower($status->name) }}">{{ $status->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-3">
                                <div class="pull-left" style="margin-top:5px">
                                    <!-- <a href="/admin/loan_status/manage_loan_status" target="_blank">Add/Edit Loan Status</a> -->
                                </div>
                            </div>
                            <!-- Hidden input field to store loan status name -->

                            <input type="hidden" name="loan_status_name" id="loanStatusName">
                            <script>
                                function updateLoanStatusName() {
                                    var select = document.getElementById("inputStatusId");
                                    var selectedText = select.options[select.selectedIndex].text;
                                    document.getElementById("loanStatusName").value = selectedText;
                                }
                            </script>

                        </div>
                        <hr>
                        <div class="panel panel-default">
                            <div class="panel-body bg-gray text-bold">Other (optional):</div>
                        </div>
                        <!-- <div class="form-group">
                            <label for="inputAutomaticPayments" class="col-sm-3 control-label">Select Guarantors</label>
                            <div class="col-sm-6">
                                <select class="form-control guarantor_select" multiple="multiple" name="guarantors[]" id="inputGuarantors" style="width: 100%;">
                                    @foreach($guarantors as $guarantor)
                                    <option value="{{ $guarantor->id }}">
                                        {{ $guarantor->first_name }} {{ $guarantor->last_name }} - {{ $guarantor->business_name }} - {{ $guarantor->unique_number }}
                                    </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-3">
                                <div class="pull-left" style="margin-top:5px">
                                    <a href="/guarantors/view_guarantors_branch" target="_blank">Add/Edit Guarantors</a>
                                </div>
                            </div>
                        </div> -->
                        <!-- <div class="form-group">
                            <label for="loan_files" class="col-sm-3 control-label">Loan Files</label>
                            <div class="col-sm-9" style="margin-top:7px">
                                After you add the loan, you will see the <b>View Loan Details</b> page for this loan. There, please click on the <b>Loan Files</b> tab to add loan files.
                            </div>
                        </div> -->
                        <div class="form-group">
                            <label for="inputIppis" class="col-sm-3 control-label">IPPIS Number</label>
                            <div class="col-sm-6">
                                <input type="text" name="ippis" class="form-control" id="inputIppis" placeholder="Enter IPPIS Number" value="{{ $copyloan ? $copyloan->ippis : '' }}">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputMda" class="col-sm-3 control-label">MDA</label>
                            <div class="col-sm-6">
                                <select class="form-control" name="mda" id="inputMda">
                                    <option value="">-- Select MDA --</option>
                                    @php
                                    $mdaOptions = [
                                        'Nigeria Police Force',
                                        'Nigeria Customs Service',
                                        'Nigeria Security and Civil Defence Corps',
                                        'Nigeria Correctional Service',
                                        'Federal Road Safety Corps',
                                        'Universities',
                                        'Federal Fire Service',
                                        'Ministries, Departments and Parastatals (MDAs)',
                                        'Federal Capital Territory Administration (FCTA)',
                                    ];
                                    @endphp
                                    @foreach($mdaOptions as $mda)
                                    <option value="{{ $mda }}" {{ ($copyloan && $copyloan->mda == $mda) ? 'selected' : '' }}>{{ $mda }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputAccountOfficer" class="col-sm-3 control-label">Account Officer</label>
                            <div class="col-sm-6">
                                <select class="form-control" name="account_officer_id" id="inputAccountOfficer">
                                    <option value="">-- Select Account Officer --</option>
                                    @foreach($staffs as $staff)
                                    <option value="{{ $staff->id }}" {{ ($copyloan && $copyloan->account_officer_id == $staff->id) ? 'selected' : '' }}>
                                        {{ $staff->first_name }} {{ $staff->last_name }}
                                    </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <!-- <div class="form-group">
                            <label for="inputLoanTitle" class="col-sm-3 control-label">Loan Title</label>
                            <div class="col-sm-9">
                                <input type="text" name="loan_title" class="form-control" id="inputLoanTitle" placeholder="" value="">
                                This is useful if you have investors for this loan. The investors can login into their portal and search and identify loans by typing the loan title.
                            </div>
                        </div> -->
                        <div class="form-group">
                            <label for="inputLoanDescription" class="col-sm-3 control-label">Description</label>
                            <div class="col-sm-9">
                                <textarea name="loan_description" class="form-control" id="inputLoanDescription" rows="3"></textarea>
                            </div>
                        </div>
                        <!-- <hr>
                    <div class="panel panel-default">
                        <div class="panel-body bg-gray text-bold">Accounting: Select financial account for journal entry</div>
                    </div> -->
                    
                    @php /*
                        <div class="well">
                            Select the source of the <b>Principal Amount</b> (above) that will be disbursed to the borrower. This will only show in <b>Accounting</b> if the <b>Loan Status</b> (above) is set to <b>Open</b>, <b>Defaulted</b>, or <b>Fully Paid</b> which means that the funds have been disbursed.
                        </div>
                        <div class="form-group">
                            <label for="inputDeaCashBankAccount" class="col-sm-3 control-label">Cash/Bank</label>
                            <div class="col-sm-5">
                                <select class="form-control" name="dea_cash_bank_account" id="inputDeaCashBankAccount">
                                    <option value="" selected>Select Cash/Bank</option>
                                    @foreach($banks as $bankAccount)
                                    <option value="{{ $bankAccount->id }}">{{ $bankAccount->name }}</option>
                                    @endforeach
                                </select>
                                <!-- <small>To bulk reconcile past entries with bank accounts, please visit Accounting(left menu) &#8594; <a href="/accounting/dea/reconcile/reconcile_entries">Reconcile Entries</a></small> -->
                            </div>
                            <div class="col-sm-4">
                                <div class="pull-left" style="margin-top:5px">
                                    <!-- <a href="/accounting/dea/bank_accounts/view_bank_accounts" target="_blank">Add/Edit Bank Accounts</a> -->
                                </div>
                            </div>
                        </div>
                    */ @endphp

                        <!-- <p style="text-align:center; font-weight:bold;"><small><a href="/admin/view_custom_fields" target="_blank">Click here to add custom fields on this page</a></small></p> -->
                        <div class="box-footer">
                            <button type="button" class="btn btn-default" onClick="parent.location=''">Back</button>
                            <button type="submit" class="btn btn-info pull-right submit-button">Submit</button>
                        </div>
                    </div>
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
<script>
    $('.delete_file').unbind().click(function(e) {
        e.preventDefault();
        var id_val = $(this).attr('id');
        $.confirm({
            title: 'Please Confirm',
            content: 'Do you want to delete?',
            type: 'green',
            buttons: {
                confirm: function() {
                    var split_id = id_val.split("_");
                    var file_id = split_id[1];
                    $('#list_' + file_id).html('<i class="fa fa-spinner fa-spin"></i> Please wait..');
                    var delete_file = 1;
                    $.ajax({
                        url: '/uploads/index',
                        type: 'POST',
                        data: {
                            'file_id': file_id,
                            'delete_file': delete_file
                        },
                        success: function(response) {
                            if (response == 1) {
                                $('#list_' + file_id).css('font-weight', 'bold');
                                $('#list_' + file_id).text('File Deleted');
                                return true;
                            }
                        }
                    });
                },
                cancel: function() {
                    return true;
                }
            }
        });
    });
    $('.delete_file_form_error').unbind().click(function(e) {
        e.preventDefault();
        var id_val = $(this).attr('id');
        $.confirm({
            title: 'Please Confirm',
            content: 'Do you want to delete?',
            type: 'green',
            buttons: {
                confirm: function() {
                    $('#divdeletefileerror_' + id_val).html('<i class="fa fa-spinner fa-spin"></i> Please wait..');
                    $.ajax({
                        url: '/s3_uploader/delete_file_form_error',
                        type: 'POST',
                        data: {
                            'file_id': id_val
                        },
                        success: function(response) {
                            if (response == 1) {
                                $('#divdeletefileerror_' + id_val).css('font-weight', 'bold');
                                $('#divdeletefileerror_' + id_val).text('File Deleted!');
                                return true;
                            }
                        }
                    });
                },
                cancel: function() {
                    return true;
                }
            }
        });
    });

    function makeid(filename) {
        var unique_id_str = '';
        jQuery.ajax({
            url: '/s3_uploader/generate_unique_id',
            type: 'post',
            data: {
                filename: filename
            },
            success: function(data) {
                data = JSON.parse(data);
                if (data !== null) {
                    unique_id_str = data.unique_filename;
                }
            },
            async: false
        });
        return unique_id_str;
    }

    function storetemp(filename) {
        $.post('/s3_uploader/save_temp_files', {
                filename: filename
            })
            .done(function(data) {});
    }
</script>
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
    $(function() {
        //Initialize Select2 Elements
        $(".select2").select2({
            placeholder: "Choose Borrower or Search by Name"


        });

    });
</script>
<script>
    $(document).ready(function() {
        $(".slidingDivAdvanceSettings").hide();
        $('.show_hide_advance_settings').click(function(e) {
            $(".slidingDivAdvanceSettings").slideToggle("fast");
            var val = $(this).text() == "Hide" ? "Show" : "Hide";
            $(this).hide().text(val).fadeIn("fast");
            e.preventDefault();
        });
    });
</script>
<script>
    $(document).ready(function() {
        $(".slidingDivAutomatedPayments").hide();
        $('.show_hide_automated_payments').click(function(e) {
            $(".slidingDivAutomatedPayments").slideToggle("fast");
            var val = $(this).text() == "Hide" ? "Show" : "Hide";
            $(this).hide().text(val).fadeIn("fast");
            e.preventDefault();
        });
    });
</script>
<script>
    function enableDisablePostingPeriod() {
        var inputPaymentPostingPeriod = document.getElementById("inputPaymentPostingPeriod");
        var inputAutomaticPaymentsDeaCashBankAccount = document.getElementById("inputAutomaticPaymentsDeaCashBankAccount");
        if (document.getElementById("inputAutomaticPaymentsYes").checked) {
            inputPaymentPostingPeriod.disabled = false;
            inputAutomaticPaymentsDeaCashBankAccount.disabled = false;
        } else if (document.getElementById("inputAutomaticPaymentsNo").checked) {
            inputPaymentPostingPeriod.disabled = true;
            document.getElementById("inputPaymentPostingPeriod").selectedIndex = 0;
            inputAutomaticPaymentsDeaCashBankAccount.disabled = true;
            document.getElementById("inputAutomaticPaymentsDeaCashBankAccount").selectedIndex = 0;
        }
    }
</script>
<script>
    $(document).ready(function() {
        $(".slidingDivExtendedLoan").hide();
        $('.show_hide_extended_loan').click(function(e) {
            $(".slidingDivExtendedLoan").slideToggle("fast");
            var val = $(this).text() == "Hide" ? "Show" : "Hide";
            $(this).hide().text(val).fadeIn("fast");
            e.preventDefault();
        });
    });
</script>
<script>
    $(function() {
        //Initialize Select2 Elements
        $(".guarantor_select").select2({
            placeholder: "Choose Borrower or Guarantor or Search by Name"

                ,
            allowClear: true
        });

    });
</script>
<script src="/include/js/jquery.bootstrap-touchspin.min.js"></script>
<script>
    $('#inputLoanDuration').TouchSpin({
        min: 1,
        max: 2000
    });
    $('#inputLoanNumOfRepayments, #inputAmRecurringPeriod').TouchSpin({
        min: 1,
        max: 2000
    });
    $('#inputLoanMoveFirstRepaymentDateDays').TouchSpin({
        min: 0,
        max: 2000
    });
</script>

<script type="text/javascript">
    $('#form').on('submit', function(e) {

        $('.submit-button').prop('disabled', true);
        $('.submit-button').html('<i class="fa fa-spinner fa-spin"></i> Please wait..');
        return true;
    });
</script>
<script>
    $(function() {

        var currentDate = "<?php echo business_date() ?>";
        $('.date_select').datepick({
            defaultDate: new Date(),
            showTrigger: '#calImg',
            yearRange: 'c-20:c+20',
            showTrigger: '#calImg',
            dateFormat: 'yyyy-mm-dd',
            minDate: '1980-01-01',
            onSelect: function(dates) {
                // Recalculate effective date whenever any date_select changes
                if ($(this).attr('id') === 'inputLoanDisbursementDate') {
                    recalcEffectiveDate();
                }
            }
        });
        $('.date_select_release').datepick('setDate', currentDate);
    });
</script>
<script>
    function recalcEffectiveDate() {
        var disbStr = $('#inputLoanDisbursementDate').val();
        var moratorium = parseInt($('#inputMoratoriumPeriod').val()) || 0;

        if (!disbStr) return;

        var parts = disbStr.split('-');
        if (parts.length !== 3) return;

        var d = new Date(parseInt(parts[0]), parseInt(parts[1]) - 1, parseInt(parts[2]));
        if (isNaN(d.getTime())) return;

        if (moratorium > 0) {
            d.setDate(d.getDate() + moratorium);
        }

        var yyyy = d.getFullYear();
        var mm = String(d.getMonth() + 1).padStart(2, '0');
        var dd = String(d.getDate()).padStart(2, '0');
        var effectiveStr = yyyy + '-' + mm + '-' + dd;

        $('#inputLoanReleasedDate').val(effectiveStr);
        try { $('#inputLoanReleasedDate').datepick('setDate', effectiveStr); } catch(e) {}
    }

    $(function() {
        // Trigger on moratorium change
        $('#inputMoratoriumPeriod').on('input change', function() {
            recalcEffectiveDate();
        });

        // Run once on page load to sync initial values
        recalcEffectiveDate();
    });
</script>
<script>
    $(function() {
        $("#inputBorrowerId").change(function() {
            var id = $(this).val();
            $.get("generate_loan_unique_number", {
                "bid": id
            }, function(data) {
                data = JSON.parse(data);
                if (data !== null) {
                    $("#inputLoanApplicationId").val(data.loan_number);
                } else {}
            });
        });
    });
</script>
<script type="text/javascript" src="/include/js/add_edit_loan_4.js"></script>
@endpush