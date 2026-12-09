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
        <h1>Loan Calculator
            <!-- <small><a href="/support/solutions/articles/17000013634-add-loan-product" target="_blank">Help</a></small> -->
        </h1>
    </section>

    <!-- Main content -->
    <section class="content">

        @include('partials.flash')
        @if(isset($schedules))
        @php
        $records = $schedules;
        @endphp
        <div class="box box-info">
            <div class="box-body table-responsive no-padding">
                <table class="table table-bordered table-condensed  table-hover">
                    <thead>
                        <tr style="background-color: #F9FAFB">
                            <th>Borrower Name</th> 
                            <th>Released</th>
                            <th>Maturity </th>
                            <th>Repayment</th>
                            <th>Principal</th>
                            <th>Interest</th>
                            <th>Fees (Non Deduct)</th>
                            <th>Due </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>{{$borrower_name}}</td>
                            <td>{{$records["release_date"]}}</td>
                            <td>{{$records["end_date"]}}</td>
                            <td>{{$records['loan_payment_scheme_id']}}</td>
                            <td>{{number_format($records['loan_principal_amount'], 2)}}</td>
                            <td>{{$records["total_interest"]}}</td>
                            <td>0</td>
                            <td>{{$records['loan_principal_amount'] + convertFloat($records["total_interest"])}}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="box box-warning">
            <form action="/loans/download-repayment-schedule" class="form-horizontal" method="post" enctype="multipart/form-data" name="form" target="_blank">
                @csrf()
                <input type="hidden" name="borrower_name" value="{{ $borrower_name }}">
                <input type="hidden" name="schedules" value="{{ json_encode($records['schedules']) }}">

                <input type="hidden" name="export_collection_sheet" value="1">
                <input type="hidden" name="loan_product_id" value="{{ $re['loan_product_id'] }}">
                <input type="hidden" name="loan_released_date" value="{{ $re['loan_released_date'] }}">
                <input type="hidden" name="loan_due_date" value="{{ $loan_due_date }}">
                <input type="hidden" name="loan_principal_amount" value="{{ number_format(convertFloat($re['loan_principal_amount']), 2) }}">
                <input type="hidden" name="loan_payment_scheme_id" value="{{ $re['loan_payment_scheme_id'] }}">
                <input type="hidden" name="loan_interest" value="{{ $re['loan_interest'] }}">
                <input type="hidden" name="loan_interest_amount" value="{{ $loan_interest_amount }}">
                <input type="hidden" name="loan_total_fees_amount" value="{{ $loan_total_fees_amount }}">
                <input type="hidden" name="loan_due_amount" value="{{ $loan_due_amount }}">
                <input type="hidden" name="loan_duration_period" value="{{ $re['loan_duration_period'] }}">
                <input type="hidden" name="loan_duration" value="{{ $re['loan_duration'] }}">
                <input type="hidden" name="loan_payment_scheme_id" value="{{ $re['loan_payment_scheme_id'] }}">
                <input type="hidden" name="loan_num_of_repayments" value="{{ $re['loan_num_of_repayments'] }}">
                <input type="hidden" name="loan_interest_method" value="{{ $re['loan_interest_method'] }}">
                <input type="hidden" name="loan_interest_type" value="{{ $re['loan_interest_type'] }}">
                <input type="hidden" name="loan_interest_period" value="{{ $re['loan_interest_period'] }}">



                <div class="box-body table-responsive no-padding">
                    <!-- <b>You can edit the below fields. The amounts will automatically update below.</b> -->
                    <table class="table table-bordered table-condensed  table-hover">
                        <thead>
                            <tr class="bg-gray">
                                <th>#</th>
                                <th class="text-center">DueDate</th>
                                <th class="text-center">Principal Amount</th>
                                <th class="text-center"></th>
                                <th class="text-center">Interest Amount</th>
                                <th></th>
                                <th class="text-center">Fee Amount</th>
                                <th></th>
                                <th class="text-center">Penalty Amount</th>
                                <th></th>
                                <th class="text-center">Due Amount</th>
                                <th class="text-center">Principal Balance</th>
                                <th class="text-center">Description</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                            $totalDue = 0;
                            $totalInterest = 0;
                            $totalPrincipal = 0;
                            @endphp
                            @foreach($records["schedules"] as $key => $record)
                            @php
                            $totalPrincipal = $totalPrincipal + $record["loan_amount"];
                            $totalInterest = $totalInterest + $record["interest_repayment"];
                            $totalDue = $totalDue + $record["due_amount"];
                            @endphp
                            <tr>
                                <td>
                                    {{$key + 1}}<input type="hidden" name="collection_idArray[0]" class="form-control" id="inputCollectionId" value="0">
                                    <input type="hidden" name="collection_original_schedule_rowArray[0]" class="form-control" id="inputCollectionOriginalRow" value="1">
                                </td>
                                <td>
                                    <input type="text" name="collection_due_dateArray[0]" class="form-control is-datepick" id="inputEditCollectionDate0" placeholder="yyyy-mm-dd" value="{{$record['repayment_date']}}">
                                </td>
                                <td>
                                    <input type="text" name="collection_principal_amountArray[0]" class="form-control decimal-2-places" id="inputPrincipalAmount0" placeholder="Principal Amount" value="{{$record['loan_amount']}}" onkeyup="updatesum()">
                                </td>
                                <td>+</td>
                                <td>
                                    <input type="text" name="collection_interest_amountArray[0]" class="form-control decimal-2-places" id="inputInterestAmount0" placeholder="Interest Amount" value="{{$record['interest_repayment']}}" onkeyup="updatesum()">
                                    @if($key == 0)
                                    <small><a href="#" class="set-default-link" data-column="interest" id="SetDefaultInterest">Set Default</a></small>
                                    @endif
                                </td>
                                <td>+</td>
                                <td>
                                    <input type="text" name="collection_fees_amountArray[0]" class="form-control decimal-2-places" id="inputFeesAmount0" placeholder="Fees Amount" value="0" onkeyup="updatesum()">
                                    @if($key == 0)
                                    <small><a href="#" class="set-default-link" data-column="fees" id="SetDefaultFeesAmount">Set Default</a></small>
                                    @endif
                                </td>
                                <td>+</td>
                                <td>
                                    <input type="text" name="collection_penalty_amountArray[0]" class="form-control decimal-2-places" id="inputPenaltyAmount0" placeholder="Penalty Amount" value="0" onkeyup="updatesum()">
                                    @if($key == 0)
                                    <small><a href="#" class="set-default-link" data-column="penalty" id="SetDefaultPenalty">Set Default</a></small>
                                    @endif
                                </td>
                                <td>=</td>
                                <td>
                                    <input type="text" name="collection_due_amountArray[0]" class="form-control" id="inputDueAmount0" placeholder="Due Amount" value="{{$record['due_amount']}}" readonly="">
                                </td>
                                <td>
                                    <input type="text" name="collection_principal_balance_amountArray[0]" class="form-control" id="inputPrincipalBalanceAmount0" placeholder="" value="{{$record['principal_balance']}}" readonly="">
                                </td>
                                <td>
                                    <input type="text" name="collection_due_descriptionArray[0]" class="form-control" id="inputDescription0" placeholder="Description" value="{{$key + 1 == count($records['schedules']) ? 'Maturity' : 'Repayment'}}">
                                    @if($key == 0)
                                    <small><a href="#" class="set-default-link" data-column="description" id="SetDefaultDescription">Set Default</a></small>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                            <tr>
                                <td>
                                </td>
                                <td>
                                    <input type="text" class="form-control" value="Total" readonly="">
                                </td>
                                <td>
                                    <input type="text" name="inputPrincipalAmountTotal" class="form-control" id="inputPrincipalAmountTotal" value="{{$totalPrincipal}}" readonly="">
                                </td>
                                <td>+</td>
                                <td>
                                    <input type="text" name="inputInterestAmountTotal" class="form-control" id="inputInterestAmountTotal" value="{{$totalInterest}}" readonly="">
                                </td>
                                <td>+</td>
                                <td>
                                    <input type="text" name="inputFeesAmountTotal" class="form-control" id="inputFeesAmountTotal" value="0" readonly="">
                                </td>
                                <td>+</td>
                                <td>
                                    <input type="text" name="inputPenaltyAmountTotal" class="form-control" id="inputPenaltyAmountTotal" value="0" readonly="">
                                </td>
                                <td>=</td>
                                <td>
                                    <input type="text" name="inputTotalDueAmountTotal" class="form-control" id="inputTotalDueAmountTotal" value="{{$totalDue}}" readonly="">
                                </td>
                                <td>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="row margin">
                        <!-- <button type="submit" name="submit" value="print" class="btn pull-right margin">Print</button> -->
                        <!-- <button type="submit" name="submit" value="pdf" class="btn  pull-right margin">Download in PDF</button> -->
                        <button type="submit" class="btn  pull-right margin" formaction="{{ route('loans.downloadPdf') }}" formmethod="POST">Download in PDF</button>
                        <button type="submit" name="submit" value="excel" class="btn pull-right margin">Download in Excel</button>
                        <button type="submit" name="submit" value="csv" class="btn  pull-right margin">Download in CSV</button>
                    </div>

                </div>
                <!-- /.box-body -->
            </form>
        </div>
        @endif
        <div class="box box-info">
            <div class="box-body">
                <form action="/loans/loan_calculator" class="form-horizontal" method="post" enctype="multipart/form-data" id="form">
                    @csrf
                    <input type="hidden" name="back_url" value="/loans/loan_calculator">
                    <input type="hidden" name="loan_calculator" value="1">
                    <p>You can use this page to calculate the loan value in case of customer inquiries. To add a loan into the system, visit <b>Loans</b>(left menu) → <b><a href="/loans/add_loan">Add Loan.</a></b></p>

                    <div class="form-group">
                        <label for="inputLoanType" class="col-sm-3 control-label">Loan Product</label>
                        <div class="col-sm-6">
                            <select class="form-control" name="loan_product_id" id="inputLoanType" required="">
                                <option value=""></option>
                                @foreach($loan_products as $product)
                                <option value="{{$product->id}}">{{$product->loan_product_name}}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="panel panel-default">
                        <div class="panel-body bg-gray text-bold">Loan Terms:</div>
                    </div>
                    <p class="text-red"><b>Principal:</b></p>
                    <div class="form-group">

                        <label for="inputLoanPrincipalAmount" class="col-sm-3 control-label">Principal Amount</label>
                        <div class="col-sm-6">
                            <input type="text" name="loan_principal_amount" class="form-control numeral" id="inputLoanPrincipalAmount" placeholder="Principal Amount" required="" value="">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="inputLoanReleasedDate" class="col-sm-3 control-label">Loan Release Date</label>
                        <div class="col-sm-6">
                            <input type="text" name="loan_released_date" class="form-control date_select date_select_release" id="inputLoanReleasedDate" placeholder="yyyy-mm-dd" value="" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="borrower_name" class="col-sm-3 control-label">{{ __('Borrower Name') }}</label>
                        <div class="col-sm-6">
                            <input type="text" name="borrower_name" class="form-control" id="borrower_name" placeholder="Enter Borrower Name">
                        </div>
                    </div>
                    <hr>
                    <p class="text-red"><b>Interest:</b></p>
                    <div class="form-group">
                        <label for="inputLoanInterestMethod" class="col-sm-3 control-label">Interest Method</label>
                        <div class="col-sm-6">
                            <select class="form-control" name="loan_interest_method" id="inputLoanInterestMethod" required="" onchange="enableDisableMethod();">
                                <option value="flat_rate"> Flat Rate</option>
                                <option value="reducing_rate_equal_installments">Reducing Balance - Equal Installments</option>
                                <option value="reducing_rate_equal_principal">Reducing Balance - Equal Principal</option>
                                <option value="interest_only">Interest-Only</option>
                                <option value="compound_interest">Compound Interest</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="inputLoanInterestType" class="col-sm-3 control-label">Interest Type</label>
                        <div class="col-sm-6">
                            <div class="radio">
                                <label>
                                    <input type="radio" name="loan_interest_type" id="inputInterestTypePercentage" value="percentage" onclick="checkITPRRadio()" checked=""> I want Interest to be percentage % based

                                </label>
                            </div>
                            <div class="radio">
                                <label>
                                    <input type="radio" name="loan_interest_type" id="inputInterestTypeFixed" value="fixed" onclick="checkITPRRadio()"> I want Interest to be a fixed amount Per Cycle

                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="inputLoanInterest" class="col-sm-3 control-label">Loan Interest %</label>
                        <div class="col-sm-3">
                            <input type="text" name="loan_interest" class="form-control decimal-4-places" id="inputLoanInterest" placeholder=" %" value="" required="">
                        </div>
                        <div class="col-sm-3">
                            <select class="form-control" name="loan_interest_period" id="inputInterestPeriod" onchange="check();">
                                <option value="Day">Per Day</option>
                                <option value="Week">Per Week</option>
                                <option value="Month">Per Month</option>
                                <option value="Year">Per Year</option>
                                <option value="Loan">Per Loan</option>
                            </select>
                        </div>
                    </div>
                    <hr>
                    <p class="text-red"><b>Duration:</b></p>
                    <div class="form-group">

                        <label for="inputLoanDuration" class="col-sm-3 control-label">Loan Duration</label>
                        <div class="col-sm-3">
                            <input class="form-control positive-integer" name="loan_duration" id="inputLoanDuration" value="{{1}}" type="text" min="1" max="2000" required onChange="setNumofRep();" oninput="setNumofRep();">
                        </div>

                        <div class="col-sm-3">
                            <select class="form-control" name="loan_duration_period" id="inputLoanDurationPeriod" required="" onchange="setNumofRep();">
                                <option value=""></option>
                                <option selected value="Days">Days</option>
                                <option value="Weeks">Weeks</option>
                                <option value="Months">Months</option>
                                <option value="Years">Years</option>
                            </select>
                        </div>
                    </div>
                    <hr>
                    <p class="text-red"><b>Repayments:</b></p>
                    <div class="form-group">
                        <label for="inputLoanPaymentSchemeId" class="col-sm-3 control-label">Repayment Cycle</label>
                        <div class="col-sm-6">
                            <select class="form-control" name="loan_payment_scheme_id" id="inputLoanPaymentSchemeId" required="" onchange=" disableNumRepayments(); setNumofRep();">
                                <option value=""></option>
                                @foreach(getRepaymentCycle() as $rep)
                                <option value="{{$rep}}">{{ucfirst($rep)}}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>


                    <div class="form-group">
                        <label for="inputLoanNumOfRepayments" class="col-sm-3 control-label">Number of Repayments</label>
                        <div class="col-sm-3">
                            <input class="form-control positive-integer" name="loan_num_of_repayments" id="inputLoanNumOfRepayments" value="{{1}}" type="text" min="1" max="2000" required onChange="removeNumRepaymentsMessage()" oninput="removeNumRepaymentsMessage();">

                        </div>

                        <div class="col-sm-6" id="inputLoanNumOfRepaymentsChanged">
                        </div>
                    </div>


                    <hr>
                    <p><b>Advance Settings: <a href="#" class="show_hide">Show</a></b></p>
                    <div class="slidingDiv" style="display: none;">
                        <p>These are optional fields</p>
                        <div class="form-group">
                            <label for="inputLoanDecimalPlaces" class="col-sm-3 control-label">Decimal Places</label>
                            <div class="col-sm-6">
                                <select class="form-control" name="loan_decimal_places" id="inputLoanDecimalPlaces">
                                    <option value="round_off_to_two_decimal">Round Off to 2 Decimal Places</option>
                                    <option value="round_off_to_integer">Round Off to Integer</option>
                                    <option value="round_down_to_integer">Round Down to Integer</option>
                                    <option value="round_off_to_one_decimal">Round Off to 1 Decimal Place</option>
                                    <option value="round_up_to_one_decimal">Round Up to 1 Decimal Place</option>
                                    <option value="round_up_to_five">Round Off to Nearest 5</option>
                                    <option value="round_up_to_ten">Round Up to Nearest 10</option>
                                    <option value="round_off_to_hundred">Round Off to Nearest 100</option>
                                </select>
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
                            <label for="inputLoanInterestStartDate" class="col-sm-3 control-label">Interest Start Date</label>
                            <div class="col-sm-6">
                                <input type="text" name="loan_interest_start_date" class="form-control date_select is-datepick" id="inputLoanInterestStartDate" placeholder="yyyy-mm-dd" value="">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputLoanFirstRepaymentDate" class="col-sm-3 control-label">First Repayment Date</label>
                            <div class="col-sm-6">
                                <input type="text" name="loan_first_repayment_date" class="form-control date_select is-datepick" id="inputLoanFirstRepaymentDate" placeholder="yyyy-mm-dd" value="">
                            </div>
                            <div class="col-sm-offset-3 col-sm-8">
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox" id="LoanFirstRepaymentAmountProRata" name="loan_first_repayment_pro_rata" value="1" onchange="first_repayment_pro_rata_click();"> Calculate first repayment on pro-rata basis

                                        <div class="checkbox">
                                            <label>
                                                <input type="checkbox" id="inputLoanFeesProRata" name="loan_fees_pro_rata" value="1" disabled=""> Adjust Fees in first repayment on pro-rata basis
                                            </label>
                                        </div>
                                        <div class="checkbox">
                                            <label>
                                                <input type="checkbox" id="inputLoanDoNotAdjustRemainingProRata" name="loan_do_not_adjust_remaining_pro_rata" value="1" onchange="first_repayment_pro_rata_click();" disabled=""> Do not adjust remaining repayments (Flat-Rate and Interest-Only)
                                            </label>
                                        </div>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">

                            <label for="inputFirstRepaymentAmount" class="col-sm-3 control-label">First Repayment Amount</label>
                            <div class="col-sm-6">
                                <input type="text" name="first_repayment_amount" class="form-control numeral" id="inputFirstRepaymentAmount" placeholder="First Repayment Amount" value="">
                            </div>
                        </div>

                        <div class="form-group">

                            <label for="inputLastRepaymentAmount" class="col-sm-3 control-label">Last Repayment Amount</label>
                            <div class="col-sm-6">
                                <input type="text" name="last_repayment_amount" class="form-control numeral" id="inputLastRepaymentAmount" placeholder="Last Repayment Amount" value="">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputLoanOverrideMaturityDate" class="col-sm-3 control-label">Override Maturity Date</label>
                            <div class="col-sm-6">
                                <input type="text" name="loan_override_maturity_date" class="form-control date_select is-datepick" id="inputLoanOverrideMaturityDate" placeholder="yyyy-mm-dd" value="">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="inputOverrideEachRepaymentAmount" class="col-sm-3 control-label">Override Each Repayment Amount to</label>
                            <div class="col-sm-6">
                                <input type="text" name="override_each_repayment_amount" class="form-control numeral" id="inputOverrideEachRepaymentAmount" placeholder="Repayment Amount" value="">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputInterestEachRepaymentProRata" class="col-sm-3 control-label">Calculate Interest in Each Repayment on Pro-Rata Basis?</label>
                            <div class="col-sm-6">
                                <div class="radio">
                                    <label>
                                        <input type="radio" name="loan_interest_each_repayment_pro_rata" id="inputInterestEachRepaymentProRataNo" value="0" checked=""> No

                                    </label>
                                    &nbsp;&nbsp;&nbsp;&nbsp;
                                    <label>
                                        <input type="radio" name="loan_interest_each_repayment_pro_rata" id="inputInterestEachRepaymentProRataYes" value="1"> Yes
                                    </label>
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
                                    <option value="1">Do Not Charge Interest on the First 1 Repayment</option>
                                    <option value="2">Do Not Charge Interest on the First 2 Repayments</option>
                                    <option value="3">Do Not Charge Interest on the First 3 Repayments</option>
                                    <option value="4">Do Not Charge Interest on the First 4 Repayments</option>
                                    <option value="5">Do Not Charge Interest on the First 5 Repayments</option>
                                    <option value="6">Do Not Charge Interest on the First 6 Repayments</option>
                                    <option value="7">Do Not Charge Interest on the First 7 Repayments</option>
                                    <option value="8">Do Not Charge Interest on the First 8 Repayments</option>
                                    <option value="9">Do Not Charge Interest on the First 9 Repayments</option>
                                    <option value="10">Do Not Charge Interest on the First 10 Repayments</option>
                                    <option value="11">Do Not Charge Interest on the First 11 Repayments</option>
                                    <option value="12">Do Not Charge Interest on the First 12 Repayments</option>
                                    <option value="13">Do Not Charge Interest on the First 13 Repayments</option>
                                    <option value="14">Do Not Charge Interest on the First 14 Repayments</option>
                                    <option value="15">Do Not Charge Interest on the First 15 Repayments</option>
                                    <option value="16">Do Not Charge Interest on the First 16 Repayments</option>
                                    <option value="17">Do Not Charge Interest on the First 17 Repayments</option>
                                    <option value="18">Do Not Charge Interest on the First 18 Repayments</option>
                                    <option value="19">Do Not Charge Interest on the First 19 Repayments</option>
                                    <option value="20">Do Not Charge Interest on the First 20 Repayments</option>
                                </select>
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
                        </div>

                        <div class="form-group">
                            <label for="inputBalloonRepaymentAmount" class="col-sm-3 control-label">Balloon Repayment Amount</label>
                            <div class="col-sm-6">
                                <input type="text" name="loan_balloon_repayment_amount" class="form-control numeral" id="inputBalloonRepaymentAmount" placeholder="Baloon Repayment Amount" value="" disabled="">
                                (Valid for Reducing Balance - Equal Installments only)
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="inputLoanMoveFirstRepaymentDateDays" class="col-sm-3 control-label">Move First Repayment Date if number of days from Loan Released Date is less than:</label>
                            <div class="col-sm-6">
                                <div class="input-group bootstrap-touchspin"><span class="input-group-btn"><button class="btn btn-default bootstrap-touchspin-down" type="button">-</button></span><span class="input-group-addon bootstrap-touchspin-prefix" style="display: none;"></span><input class="form-control positive-integer" name="loan_move_first_repayment_date_days" id="inputLoanMoveFirstRepaymentDateDays" value="" type="text" min="0" max="2000" style="display: block;"><span class="input-group-addon bootstrap-touchspin-postfix" style="display: none;"></span><span class="input-group-btn"><button class="btn btn-default bootstrap-touchspin-up" type="button">+</button></span></div>
                            </div>
                        </div>
                    </div>
                    <div class="box-footer">
                        <button type="button" class="btn btn-default" onclick="parent.location='/loans/loan_calculator'">Reset</button>
                        <button type="submit" class="btn btn-info pull-right submit-button">Calculate</button>
                    </div><!-- /.box-footer -->

                </form>
            </div>
        </div>

        `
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
<script>
    document.addEventListener('DOMContentLoaded', function () {
    // Attach a click listener to all Set Default links
    document.querySelectorAll('.set-default-link').forEach(link => {
        link.addEventListener('click', function (e) {
            e.preventDefault();

            // Determine the column based on the data attribute
            const column = this.getAttribute('data-column');
            let firstRowValue = '';

            // Get value of the first row based on column
            switch (column) {
                case 'interest':
                    firstRowValue = document.querySelector('#inputInterestAmount0').value;
                    document.querySelectorAll('[id^="inputInterestAmount"]').forEach((input, index) => {
                        if (index > 0) input.value = firstRowValue;
                    });
                    break;

                case 'fees':
                    firstRowValue = document.querySelector('#inputFeesAmount0').value;
                    document.querySelectorAll('[id^="inputFeesAmount"]').forEach((input, index) => {
                        if (index > 0) input.value = firstRowValue;
                    });
                    break;

                case 'penalty':
                    firstRowValue = document.querySelector('#inputPenaltyAmount0').value;
                    document.querySelectorAll('[id^="inputPenaltyAmount"]').forEach((input, index) => {
                        if (index > 0) input.value = firstRowValue;
                    });
                    break;

                case 'description':
                    firstRowValue = document.querySelector('#inputDescription0').value;
                    document.querySelectorAll('[id^="inputDescription"]').forEach((input, index) => {
                        if (index > 0) input.value = firstRowValue;
                    });
                    break;

                default:
                    console.error('Unknown column:', column);
            }
        });
    });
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

<script>
    $(function() {
        $('.date_select').datepick({
            defaultDate: new Date(),
            showTrigger: '#calImg',
            yearRange: 'c-20:c+20',
            showTrigger: '#calImg',
            dateFormat: 'yyyy-mm-dd',
            minDate: '1980-01-01'
        });
    });
</script>

<script>
    function check() {
        var inputLoanDurationPeriod = document.getElementById("inputLoanDurationPeriod");
        var loan_interest_period_value = document.getElementById("inputInterestPeriod").value;
        var loan_duration_period_value = "";

        if (loan_interest_period_value == "Day")
            loan_duration_period_value = "Days";

        else if (loan_interest_period_value == "Week")
            loan_duration_period_value = "Weeks";

        else if (loan_interest_period_value == "Month")
            loan_duration_period_value = "Months";

        else if (loan_interest_period_value == "Year")
            loan_duration_period_value = "Years";

        if (loan_duration_period_value != "")
            selectItemByValue(inputLoanDurationPeriod, loan_duration_period_value);
    }


    function selectItemByValue(elmnt, value) {
        for (var i = 0; i < elmnt.options.length; i++) {
            if (elmnt.options[i].value == value)
                elmnt.selectedIndex = i;
        }
    }

    function setNumofRep() {
        var inputLoanDuration = document.getElementById("inputLoanDuration").value;
        var inputLoanDurationPeriod = document.getElementById("inputLoanDurationPeriod").value;
        var inputLoanPaymentSchemeId = document.getElementById("inputLoanPaymentSchemeId");
        var inputLoanPaymentSchemeIdText = inputLoanPaymentSchemeId.options[inputLoanPaymentSchemeId.selectedIndex].text;
        var inputLoanNumOfRepayments = document.getElementById("inputLoanNumOfRepayments");

        if (inputLoanDurationPeriod != "") {
            var totalRepayments = 0;
            var yearly = 0;
            var monthly = 0;
            var weekly = 0;
            var daily = 0;

            if (inputLoanPaymentSchemeIdText == "Daily") {
                yearly = 360;
                monthly = 30;
                biweekly = 14;
                weekly = 7;
                daily = 1;
            } else if (inputLoanPaymentSchemeIdText == "Weekly") {
                yearly = 52;
                monthly = 4;
                biweekly = 2;
                weekly = 1;
                daily = 1 / 7;
            } else if (inputLoanPaymentSchemeIdText == "Biweekly") {
                yearly = 26;
                monthly = 2;
                biweekly = 1;
                weekly = 1 / 2;
                daily = 1 / 14;
            } else if (inputLoanPaymentSchemeIdText == "Monthly") {
                yearly = 12;
                monthly = 1;
                biweekly = 1 / 2;
                weekly = 1 / 4;
                daily = 1 / 30;
            } else if (inputLoanPaymentSchemeIdText == "Bimonthly") {
                yearly = 6;
                monthly = 1 / 2;
                biweekly = 1 / 4;
                weekly = 1 / 8;
                daily = 1 / 60;
            } else if (inputLoanPaymentSchemeIdText == "Quarterly") {
                yearly = 4;
                monthly = 1 / 3;
                biweekly = 1 / 6;
                weekly = 1 / 12;
                daily = 1 / 90;
            } else if (inputLoanPaymentSchemeIdText == "Every 4 Months") {
                yearly = 3;
                monthly = 1 / 4;
                biweekly = 1 / 8;
                weekly = 1 / 16;
                daily = 1 / 120;
            } else if (inputLoanPaymentSchemeIdText == "Semi-Annual") {
                yearly = 2;
                monthly = 1 / 6;
                biweekly = 1 / 12;
                weekly = 1 / 24;
                daily = 1 / 180;
            } else if (inputLoanPaymentSchemeIdText == "Every 9 Months") {
                yearly = 4 / 3;
                monthly = 1 / 9;
                biweekly = 1 / 18;
                weekly = 1 / 36;
                daily = 1 / 270;
            } else if (inputLoanPaymentSchemeIdText == "Yearly") {
                yearly = 1;
                monthly = 1 / 12;
                biweekly = 1 / 24;
                weekly = 1 / 38;
                daily = 1 / 360;
            } else {
                if (inputLoanPaymentSchemeIdText != '') {
                    var res = inputLoanPaymentSchemeIdText.split("-");
                    if (res[1] == 'days') {
                        yearly = 360 / res[0];
                        monthly = 30 / res[0];
                        biweekly = 14 / res[0];
                        weekly = 7 / res[0];
                        daily = 1 / res[0];
                    } else if (res[1] != '') {
                        var res_count = res.length;

                        yearly = 12 * res_count;
                        monthly = res_count;
                        biweekly = 8 / res[0];
                        weekly = 4 / res[0];
                        daily = 1 / res[0];
                    }
                } else {
                    yearly = 1;
                    monthly = 1;
                    weekly = 1;
                    daily = 1;
                }
            }

            if (inputLoanDurationPeriod == "Days") {
                totalRepayments = inputLoanDuration * daily;
            }
            if (inputLoanDurationPeriod == "Weeks") {
                totalRepayments = inputLoanDuration * weekly;
            }
            if (inputLoanDurationPeriod == "Months") {
                totalRepayments = inputLoanDuration * monthly;
            }
            if (inputLoanDurationPeriod == "Years") {
                totalRepayments = inputLoanDuration * yearly;
            }
            totalRepayments = Math.floor(totalRepayments);

            if (inputLoanPaymentSchemeIdText == "Lump-Sum")
                totalRepayments = 1;

            if (totalRepayments > 0)
                inputLoanNumOfRepayments.value = totalRepayments;

            if (inputLoanPaymentSchemeIdText != "")
                $("#inputLoanNumOfRepaymentsChanged").html("<div class=\"form-control bg-red\">&larr; Updated!</div>");
        }
    }

    function removeNumRepaymentsMessage() {
        $("#inputLoanNumOfRepaymentsChanged").html("");
    }

    function disableNumRepayments() {
        var inputLoanNumOfRepayments = document.getElementById("inputLoanNumOfRepayments");
        var inputLoanPaymentSchemeId = document.getElementById("inputLoanPaymentSchemeId");
        var inputLoanPaymentSchemeIdText = inputLoanPaymentSchemeId.options[inputLoanPaymentSchemeId.selectedIndex].text;
        if (inputLoanPaymentSchemeIdText == "Lump-Sum") {
            inputLoanNumOfRepayments.value = 1;
        }
    }

    function first_repayment_pro_rata_click() {
        var LoanFirstRepaymentAmountProRata = document.getElementById("LoanFirstRepaymentAmountProRata");
        var inputLoanDoNotAdjustRemainingProRata = document.getElementById("inputLoanDoNotAdjustRemainingProRata");
        var inputLoanFeesProRata = document.getElementById("inputLoanFeesProRata");
        var inputLoanInterestMethod = document.getElementById("inputLoanInterestMethod").value;
        if (LoanFirstRepaymentAmountProRata.checked) {
            $("#inputFirstRepaymentAmount").prop('disabled', true);
            $("#inputFirstRepaymentAmount").val('');

            $("#inputLoanFeesProRata").prop('disabled', false);

            if ((inputLoanInterestMethod == "flat_rate") || (inputLoanInterestMethod == "interest_only")) {
                $("#inputLoanDoNotAdjustRemainingProRata").prop('disabled', false);
            }
        } else {
            $("#inputFirstRepaymentAmount").prop('disabled', false);

            $("#inputLoanDoNotAdjustRemainingProRata").prop('checked', false);
            $("#inputLoanDoNotAdjustRemainingProRata").prop('disabled', true);

            $("#inputLoanFeesProRata").prop('checked', false);
            $("#inputLoanFeesProRata").prop('disabled', true);
        }
    }

    function enableNumRepayments() {
        $("#inputLoanNumOfRepayments").removeAttr("disabled");
    }

    function enableDisableMethod() {
        var inputLoanInterestMethod = document.getElementById("inputLoanInterestMethod").value;
        var inputLoanPaymentSchemeId = document.getElementById("inputLoanPaymentSchemeId");

        if (inputLoanInterestMethod == "flat_rate") {
            $("#inputFirstRepaymentAmount").prop('disabled', false);
            $("#inputLastRepaymentAmount").prop('disabled', false);

            var LoanFirstRepaymentAmountProRata = document.getElementById("LoanFirstRepaymentAmountProRata");
            if (LoanFirstRepaymentAmountProRata.checked) {
                $("#inputLoanFeesProRata").prop('disabled', false);
                $("#inputLoanDoNotAdjustRemainingProRata").prop('disabled', false);
            }
        } else {
            $("#inputFirstRepaymentAmount").prop('disabled', true);
            $("#inputLastRepaymentAmount").prop('disabled', true);
            if (inputLoanInterestMethod == "interest_only") {
                var LoanFirstRepaymentAmountProRata = document.getElementById("LoanFirstRepaymentAmountProRata");
                if (LoanFirstRepaymentAmountProRata.checked) {
                    $("#inputLoanFeesProRata").prop('disabled', false);
                    $("#inputLoanDoNotAdjustRemainingProRata").prop('disabled', false);
                }
            } else {
                $("#inputLoanDoNotAdjustRemainingProRata").prop('checked', false);
                $("#inputLoanDoNotAdjustRemainingProRata").prop('disabled', true);
            }
        }

        var inputInterestPeriod = document.getElementById("inputInterestPeriod");

        for (i = 0; i < inputInterestPeriod.length; i++) {
            var interestPeriod = inputInterestPeriod.options[i].text;
            if (((inputLoanInterestMethod != "flat_rate") && (inputLoanInterestMethod != "interest_only")) && (interestPeriod == "Per Loan")) {
                inputInterestPeriod.options[i].disabled = true;
                inputInterestPeriod.options[i].selected = false;
            } else {
                inputInterestPeriod.options[i].disabled = false;
            }
        }

        var inputLoanPaymentSchemeId = document.getElementById("inputLoanPaymentSchemeId");

        for (i = 0; i < inputLoanPaymentSchemeId.length; i++) {
            var repayment = inputLoanPaymentSchemeId.options[i].text;
            if (((inputLoanInterestMethod != "flat_rate") && (inputLoanInterestMethod != "interest_only") && (inputLoanInterestMethod != "compound_interest")) && (repayment == "Lump-Sum")) {
                inputLoanPaymentSchemeId.options[i].disabled = true;
                inputLoanPaymentSchemeId.options[i].selected = false;
            } else {
                inputLoanPaymentSchemeId.options[i].disabled = false;
            }
        }

        if ((inputLoanInterestMethod == "flat_rate") || (inputLoanInterestMethod == "interest_only")) {
            $('#inputInterestTypeFixed').attr("disabled", false);
        } else {
            $('#inputInterestTypeFixed').attr("disabled", true);
            $("#inputInterestTypePercentage").prop("checked", true);
        }

        if (inputLoanInterestMethod == "reducing_rate_equal_installments") {
            $("#inputBalloonRepaymentAmount").prop('disabled', false);
        } else {
            $("#inputBalloonRepaymentAmount").prop('disabled', true);

        }

        checkITPRRadio();
    }

    function checkITPRRadio() {
        // var inputLoanInterestLabel = document.getElementById("inputLoanInterestLabel");
        // var inputLoanInterest = document.getElementById("inputLoanInterest");
        // if (document.getElementById("inputInterestTypePercentage").checked) {
        //     inputLoanInterestLabel.innerHTML = "Loan Interest %";
        //     inputLoanInterest.placeholder = "%";
        // } else if (document.getElementById("inputInterestTypeFixed").checked) {
        //     inputLoanInterestLabel.innerHTML = "Loan Interest Amount";
        //     inputLoanInterest.placeholder = "Amount";
        // }
    }

    $('input[type=radio][name=after_maturity_extend_loan]').on('change', function() {
        enableDisableExtendLoan();
        checkAMRadio();
    });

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

    function enableDisableOtp() {
        var loan_status_id = ($('#inputStatusId').find(":selected").val());

        if (loan_status_id == 1) {
            $('#otp').show();
            $("#inputLoanOtp").prop('required', true);
        } else {
            $('#otp').hide();
            $("#inputLoanOtp").prop('required', false);
        }

        return;
    }
    $('#inputStatusId').on('change', function() {
        enableDisableOtp();
    });
    enableDisableMethod();
    enableDisableExtendLoan();
    checkAMRadio();
    enableDisableOtp();
</script>

@endpush