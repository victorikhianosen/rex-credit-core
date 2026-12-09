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

@endpush

@section('content')

<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    @include('partials.search_bar')
    <!-- Content Header (Page header) -->
    <section class="content-header">
        <h1>View Repayments
            <!-- <small><a href="/support/solutions/articles/17000014715-view-repayments" target="_blank">Help</a></small> -->
        </h1>
    </section>

    <!-- Main content -->
    <section class="content">
        <script>
            $(document).ready(function() {
                $(".slidingDiv").hide();
                $('.show_hide').click(function(e) {
                    $(".slidingDiv").slideToggle("fast");
                    var val = $(this).text() == "Click here to Hide" ? "Click here to Show" : "Click here to Hide";
                    $(this).hide().text(val).fadeIn("fast");
                    e.preventDefault();
                });

            });
        </script>
        <!-- <p><mark><b>Advanced Search: <a href="#" class="show_hide">Click here to Show</a></b></mark></p> -->
        <!-- <div class="slidingDiv" style="display: none;">

            <div class="box box-success">

                <form action="/repayments/view_repayments_branch.php" class="form-horizontal" method="get" enctype="multipart/form-data">
                    <input type="hidden" name="search_repayments" value="1">
                    <div class="box-body">
                        <p>All fields are optional. You can type or select as many fields as you like.</p>
                        <div class="row">
                            <div class="col-xs-6">
                                <input type="text" name="repayment_borrower_name" class="form-control" id="inputLoanBorrowerName" placeholder="Borrower Name or Business Name" value="">
                            </div>
                            <div class="col-xs-6">
                                <input type="text" name="loan_application_id" class="form-control" id="inputLoanApplicationId" placeholder="Loan#" value="">
                            </div>
                        </div>
                    </div>

                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-6">
                                <select class="form-control repayment_method_id_select" name="repayment_method_id[]" id="inputRepaymentMethodId" multiple="multiple" style="width: 100%;">
                                    <option value="234635">Cash</option>
                                    <option value="234636">ATM</option>
                                    <option value="234637">Cheque</option>
                                    <option value="234638">Paypal</option>
                                    <option value="234639">Online Transfer</option>
                                </select>
                            </div>
                            <div class="col-xs-6">
                                <select class="form-control repayment_collector_id_select" name="repayment_collector_id[]" id="inputRepaymentCollectorId" multiple="multiple" style="width: 100%;">
                                    <option value="77391">ope emma</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-6">
                                <select class="form-control loan_status_id_select" name="loan_status_id[]" id="inputStatusId" multiple="multiple" style="width: 100%;">
                                    <option value="8">Processing</option>
                                    <option value="1">Open</option>
                                    <option value="18">----Current</option>
                                    <option value="10">----Due Today</option>
                                    <option value="5">----Missed Repayment</option>
                                    <option value="16">----Arrears</option>
                                    <option value="6">----Past Maturity</option>
                                    <option value="4">Restructured</option>
                                    <option value="2">Fully Paid</option>
                                    <option value="3">Defaulted</option>
                                    <option value="371937">----Credit Counseling</option>
                                    <option value="371938">----Collection Agency</option>
                                    <option value="371939">----Sequestrate</option>
                                    <option value="371940">----Debt Review</option>
                                    <option value="371941">----Fraud</option>
                                    <option value="371942">----Investigation</option>
                                    <option value="371943">----Legal</option>
                                    <option value="371944">----Write-Off</option>
                                    <option value="9">Denied</option>
                                    <option value="17">Not Taken Up</option>
                                </select>
                                <small><i>Tip:</i> To only show repayments with the above status, visit <a href="/staff/add_staff_account?edit_staff=1&staff_id=66320">Edit Staff</a> and change <i>View All Repayments</i></small>
                            </div>
                            <div class="col-xs-6">
                                <select class="form-control loan_product_id_select" name="loan_product_id[]" id="inputProductId" multiple="multiple" style="width: 100%;">
                                    <option value="240872">Business Loan</option>
                                    <option value="240874">Overseas Worker Loan</option>
                                    <option value="240875">Pensioner Loan</option>
                                    <option value="240871">Personal Loan</option>
                                    <option value="240873">Student Loan</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-6">
                                <select class="form-control collector_access_id_select" name="collector_access_id[]" id="inputStaffId" multiple="multiple" style="width: 100%;">
                                    <option value="77028">ope emma
                                    </option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <hr>
                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-6">
                                <input type="text" name="repayment_search_from_amount" class="form-control decimal-2-places" id="inputLoanSearchFromAmount" placeholder="From Amount" value="">
                            </div>
                            <div class="col-xs-6">
                                <input type="text" name="repayment_search_to_amount" class="form-control decimal-2-places" id="inputLoanSearchToAmount" placeholder="To Amount" value="">
                            </div>
                        </div>
                    </div>
                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-6">
                                <script>
                                    $(function() {
                                        $('#inputLoanSearchFromDate,#inputLoanSearchToDate').datepick({
                                            onSelect: customRange,
                                            showTrigger: '#calImg',
                                            dateFormat: 'dd/mm/yyyy'
                                        });

                                        function customRange(dates) {
                                            if (this.id == 'inputLoanSearchFromDate') {
                                                $('#inputLoanSearchToDate').datepick('option', 'minDate', dates[0] || null);
                                            } else {
                                                $('#inputLoanSearchFromDate').datepick('option', 'maxDate', dates[0] || null);
                                            }
                                        }
                                    });
                                </script>
                                <small>From Collected Date</small>
                                <input type="text" name="repayment_search_from_date" class="form-control" id="inputLoanSearchFromDate" placeholder="From Collected Date: dd/mm/yyyy" value="" onclick="setSens('inputLoanSearchToDate', 'max');">
                            </div>
                            <div class="col-xs-6">
                                <small>To Collected Date</small>
                                <input type="text" name="repayment_search_to_date" class="form-control" id="inputLoanSearchToDate" placeholder="To Collected Date: dd/mm/yyyy" value="" onclick="setSens('inputLoanSearchFromDate', 'min');">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-xs-12">
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox" name="repayment_type[]" value="principal"> Principal &gt; 0&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                                    </label>
                                    <label>
                                        <input type="checkbox" name="repayment_type[]" value="interest"> Interest &gt; 0&nbsp; &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                                    </label>
                                    <label>
                                        <input type="checkbox" name="repayment_type[]" value="fees"> Fees &gt; 0&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                                    </label>
                                    <label>
                                        <input type="checkbox" name="repayment_type[]" value="penalty"> Penalty &gt; 0&nbsp;
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-3">
                                <small>From TribeArc System Date</small>
                                <input type="text" name="repayment_system_search_from_date" class="form-control" id="inputFromSystemSearchFromDate" placeholder="From Date: dd/mm/yyyy" value="" onclick="setSens('inputToSystemSearchToDate', 'max');">
                            </div>
                            <div class="col-xs-3">
                                <div class="bootstrap-timepicker">
                                    <small>From TribeArc System Time</small>
                                    <input type="text" name="repayment_system_search_from_time" class="form-control timepicker" value="12:00 AM">
                                </div>
                            </div>
                            <div class="col-xs-3">
                                <small>To TribeArc System Date</small>
                                <input type="text" name="repayment_system_search_to_date" class="form-control" id="inputToSystemSearchToDate" placeholder="To Date: dd/mm/yyyy" value="" onclick="setSens('inputFromSystemSearchFromDate', 'min');">
                            </div>
                            <div class="col-xs-3">
                                <div class="bootstrap-timepicker">
                                    <small>To TribeArc System Time</small>
                                    <input type="text" name="repayment_system_search_to_time" class="form-control timepicker" value="11:59 PM">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-12"><b>Bank Accounts:</b><br>
                                <select class="form-control bank_account_select" name="search_dea_cash_bank_account[]" id="inputSearchDeaCashBankAccount" multiple="multiple" style="width: 100%;">
                                    <option value="">Select Bank Account</option>
                                    <option value="3">Cash</option>
                                    <option value="29566">Operating Account</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <hr>
                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-2">
                                <span class="input-group-btn">
                                    <button type="submit" class="btn bg-olive btn-flat">Search!</button>
                                </span>
                                <span class="input-group-btn">
                                    <button type="button" class="btn bg-purple  btn-flat" onClick="parent.location='/repayments/view_repayments_branch.php'">Reset!</button>
                                </span>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div> -->
        <div class="row">
            <div class="col-xs-6">
                <div class="pull-left">
                    <div id="export_button">
                    </div>
                </div>
            </div>
            <div class="col-xs-6">
                <!-- <div class="pull-right">

                    <div class="btn-group-horizontal">
                        <a type="button" class="btn btn-default margin-right" href="/datatable_download/download_data?step=1&filter_type=repayments_branch">Export Data for all pages</a><a type="button" class="btn btn-default margin-right" href="/repayments/bulk_delete_repayments_branch">Bulk Delete</a><a type="button" class="btn btn-default" href="/home/filter_table_columns?filter_type=branch_loan_repayments">Show/Hide Columns</a>
                    </div>
                </div> -->
            </div>
        </div>
        <div class="box box-info">
            <div class="row" style="margin-right:0.2%;margin-left:0.2%;margin-top: 1%;">
                <div class="col-sm-12 table-responsive">
                    <table id="view-repayments" class="table table-condensed table-hover dataTable" style="width: 100%;">
                        <thead>
                            <tr style="background-color: #F9FAFB">
                                <th class="not-export-col">
                                    Action
                                </th>
                                <th>
                                    Collection Date
                                </th>
                                <th>
                                    Name
                                </th>
                                <th>
                                    Loan#
                                </th>
                                <th>
                                    Collected By
                                </th>
                                <th>
                                    Method
                                </th>
                                <th class="text-right">
                                    Amount
                                </th>
                                <th class="text-right">
                                    Status
                                </th>
                                <th class="not-export-col text-right">
                                    Receipt
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($repayments as $repayment)
                            @php
                            $staff = getStaffByID($repayment->collected_by);
                            @endphp
                            <tr role="row" class="odd">
                                <td class="sorting_1">
                                    <a type="button" class="btn btn-default btn-xs" href="/loans/view_loan_details?loan_id={{$repayment->loan && $repayment->loan->id ? $repayment->loan->id : ''}}">
                                        View
                                    </a>
                                </td>
                                <td>{{$repayment->collection_date}}</td>
                                <td>{{$repayment->loan && $repayment->loan->borrower && $repayment->loan->borrower->first_name ? $repayment->loan->borrower->first_name : ''}} {{$repayment->loan && $repayment->loan->borrower &&  $repayment->loan->borrower->last_name ? $repayment->loan->borrower->last_name : ''}}</td>
                                <td>{{$repayment->loan && $repayment->loan->application_id ? $repayment->loan->application_id : ''}}</td>
                                <td>{{$staff ? $staff->first_name . ' '. $staff->last_name : ''}}</td>
                                <td>{{$repayment && $repayment->repayment_method && getPaymentMethodByID($repayment->repayment_method) ? getPaymentMethodByID($repayment->repayment_method)->name : ''}}</td>
                                <td class="text-right">{{$repayment->total_amount_paid}}</td>
                                <td class="text-right">
                                    @if($repayment->status == "approved")
                                    <span class="btn-xs bg-olive">{{$repayment->status}}</span>
                                    @else
                                    <span class="btn-xs bg-orange">{{$repayment->status}}</span>
                                    @endif
                                </td>
                                <td class="text-right">
                                    <a type="button" class="btn btn-default btn-xs" href="/repayments/view_repayment_receipt?repayment_id=46959702" target="_blank">
                                        <span class="fa fa-print" aria-hidden="true"></span>
                                    </a>
                                    <a type="button" class="btn btn-default btn-xs" href="/repayments/generate_repayment_receipt?repayment_id=46959702" target="_blank">
                                        <span class="fa fa-file-pdf-o" aria-hidden="true"></span>
                                    </a>
                                    <a type="button" class="btn btn-default btn-xs" href="/send_messages/send_email_to_borrower?borrower_id=5601082&send_receipt=1&repayment_id=46959702" target="_blank">
                                        <span class="fa fa-envelope" aria-hidden="true"></span>
                                    </a>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>

                        <tfoot class="bg-gray">
                            <tr>
                                <th style="text-align:right"></th>
                                <th style="text-align:right"></th>
                                <th style="text-align:right"></th>
                                <th style="text-align:right"></th>
                                <th style="text-align:right"></th>
                                <th style="text-align:right"></th>
                                <th style="text-align:right"></th>
                                <th style="text-align:right"></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="px-15">
                    {{ $repayments->links() }}
                </div>
                <div class="text-muted text-center">
                    Showing {{ $repayments->firstItem() }} to {{ $repayments->lastItem() }} of {{ $repayments->total() }} Repayments
                </div>
            </div>
        </div>
    </section>
</div><!-- /.content-wrapper -->
@endsection

@push('script')

<script src="/plugins/select2/select2.full.min.js"></script>
<script src="/include/js/confirm_dialog1.js"></script>
<!-- <script src="/include/js/analytics_live.js"></script> -->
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
        $('#inputFromSystemSearchFromDate,#inputToSystemSearchToDate').datepick({
            onSelect: customRange,
            showTrigger: '#calImg',
            dateFormat: 'dd/mm/yyyy'
        });

        function customRange(dates) {
            if (this.id == 'inputFromSystemSearchFromDate') {
                $('#inputToSystemSearchToDate').datepick('option', 'minDate', dates[0] || null);
            } else {
                $('#inputFromSystemSearchFromDate').datepick('option', 'maxDate', dates[0] || null);
            }
        }
    });
</script>
<script src="/plugins/timepicker/bootstrap-timepicker.min.js"></script>
<script>
    $(function() {
        $('.timepicker').timepicker({
            showInputs: false
        })
    })
</script>
<script>
    $(function() {
        //Initialize Select2 Elements
        $(".repayment_method_id_select").select2({
            placeholder: "All Repayment Methods"

                ,
            allowClear: true
        });

    });
</script>
<script>
    $(function() {
        //Initialize Select2 Elements
        $(".repayment_collector_id_select").select2({
            placeholder: "All Collectors"

                ,
            allowClear: true
        });

    });
</script>
<script>
    $(function() {
        //Initialize Select2 Elements
        $(".loan_status_id_select").select2({
            placeholder: "All Loan Status"

                ,
            allowClear: true
        });

    });
</script>
<script>
    $(function() {
        //Initialize Select2 Elements
        $(".loan_product_id_select").select2({
            placeholder: "All Loan Products"

                ,
            allowClear: true
        });

    });
</script>
<script>
    $(function() {
        //Initialize Select2 Elements
        $(".collector_access_id_select").select2({
            placeholder: "All Loan Officers"

                ,
            allowClear: true
        });

    });
</script>
<script>
    $(function() {
        //Initialize Select2 Elements
        $(".bank_account_select").select2({
            placeholder: "All Bank Accounts"

                ,
            allowClear: true
        });

    });
</script>
@endpush