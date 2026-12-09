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
        <h1>Missed Repayments</h1>
    </section>

    <!-- Main content -->
    <section class="content">
        <p>Loans that are overdue and have not received any payment for the last collection date. If you enter a part-payment for the last collection date for a loan, it wil be marked as <b>Arrears</b> status instead.</p>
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
        <p><mark><b>Advanced Search: <a href="#" class="show_hide">Click here to Show</a></b></mark></p>
        <div class="box box-success">
            <form action="/loans/missed_repayments" class="form-horizontal" method="get" enctype="multipart/form-data">
                <input type="hidden" name="search_overdue_loans" value="1">
                <input type="hidden" name="search_loans" value="1">
                <div class="box-body">
                    <div class="row">
                        <label for="inputOverdueDays" class="col-sm-4 control-label">Days between today and last installment that was not partly paid</label>
                        <div class="col-xs-4">
                            <select class="form-control" name="overdue_days" id="inputOverdueDays">
                                @for($i  = 1; $i <= 365; $i++)
                                @if($i == 1)
                                <option value="{{$i}}" @if(request()->query('overdue_days') == $i || request()->query('overdue_days') == "") Selected @endif>{{$i}} day</option>
                                @else 
                                <option value="{{$i}}" @if(request()->query('overdue_days') == $i) Selected @endif>{{$i}} days</option>
                                @endif
                                @endfor
                            </select>
                        </div>

                        <div class="col-xs-1">
                            <span class="input-group-btn">
                                <button type="submit" class="btn bg-olive btn-flat">Search!</button>
                            </span>

                            <span class="input-group-btn">
                                <button type="button" class="btn bg-purple  btn-flat" onClick="parent.location='/loans/missed_repayments'">Reset!</button>
                            </span>
                        </div>
                    </div>
                    <div class="slidingDiv" style="display: none;">
                        <div class="box-body">
                            <div class="row">
                                <div class="col-xs-6">
                                    <input type="text" name="loan_borrower_name" class="form-control" id="inputLoanBorrowerName" placeholder="Borrower Name or Business Name" value="">
                                </div>
                                <div class="col-xs-6">
                                    <input type="text" name="loan_application_id" class="form-control" id="inputLoanApplicationId" placeholder="Loan#" value="">
                                </div>
                            </div>
                        </div><!-- /.box-body -->

                        <div class="box-body">
                            <div class="row">
                                <div class="col-xs-6">
                                    <select class="form-control loan_product_id_select" name="loan_product_id[]" id="inputProductId" multiple="multiple" style="width: 100%;">
                                        <option value="240872">Business Loan</option>
                                        <option value="240874">Overseas Worker Loan</option>
                                        <option value="240875">Pensioner Loan</option>
                                        <option value="240871">Personal Loan</option>
                                        <option value="240873">Student Loan</option>
                                    </select>
                                </div>
                                <div class="col-xs-6">
                                    <select class="form-control collector_access_id_select" name="collector_access_id[]" id="inputStaffId" multiple="multiple" style="width: 100%;">
                                        <option value="77028">ope emma
                                        </option>
                                    </select>
                                </div>
                            </div>
                        </div><!-- /.box-body -->
                        <div class="box-body">
                            <div class="row">
                                <div class="col-xs-3">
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
                                    <input type="text" name="loan_search_from_date" class="form-control" id="inputLoanSearchFromDate" placeholder="From Date: dd/mm/yyyy" value="" onclick="setSens('inputLoanSearchToDate', 'max');">
                                </div>
                                <div class="col-xs-3">
                                    <input type="text" name="loan_search_to_date" class="form-control" id="inputLoanSearchToDate" placeholder="To Date: dd/mm/yyyy" value="" onclick="setSens('inputLoanSearchFromDate', 'min');">
                                </div>

                                <div class="col-xs-6">
                                    <select class="form-control collateral_status_id_select" name="collateral_status_id[]" id="inputCollateralStatusId" multiple="multiple" style="width: 100%;">
                                        <option value="1">Deposited into Branch</option>
                                        <option value="2">Collateral with Borrower</option>
                                        <option value="3">Returned to Borrower</option>
                                        <option value="6">Repossession Initiated</option>
                                        <option value="7">Repossesed</option>
                                        <option value="8">Under Auction</option>
                                        <option value="4">Sold</option>
                                        <option value="5">Lost</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row">
                                <div class=col-xs-6 pull-right">
                                    <label>
                                        <input type="radio" name="loan_search_date_type" id="inputLoanSearchTypeDate" value="released" checked>
                                        Released &nbsp;&nbsp;
                                    </label>
                                    <label>
                                        <input type="radio" name="loan_search_date_type" id="inputLoanSearchTypeDate" value="maturity">
                                        Maturity
                                    </label>
                                </div>
                            </div>
                        </div><!-- /.box-body -->
                    </div>
                </div>
            </form>
        </div><!-- /.box -->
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
                        <a type="button" class="btn btn-default" href="/home/filter_table_columns?filter_type=missed_repayments">Show/Hide Columns</a>
                    </div>
                </div> -->
            </div>
        </div>
        <div class="box box-info">
            <div class="row" style="margin-right:0.2%;margin-left:0.2%;margin-top: 1%;">
                <div class="col-sm-12 table-responsive">
                    <table id="view-loans-missed" class="table table-condensed table-hover dataTable" style="width: 100%;">
                        <thead>
                            <tr style="background-color: #F9FAFB">
                                <th class="not-export-col">
                                    View
                                </th>
                                <th>Released date</th>
                                <th>
                                    Name
                                </th>
                                <th>
                                    Loan#
                                </th>
                                <th class="text-right">
                                    Principal
                                </th>
                                <th class="text-right">
                                    Due
                                </th>
                                <th class="text-right">
                                    Paid
                                </th>
                                <th class="text-right">
                                    PastDue
                                </th>
                                <th class="text-right">
                                    DaysPast
                                </th>
                                <th>
                                    Last Payment
                                </th>
                                <th>
                                    Status
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                        @if(count($loans)>0)
                            @foreach($loans as $loan)
                            @php 
                            $due = $loan->DueRepayments()->sum("due_amount");
                            $dueFirst = $loan->DueRepayments()->first();
                            $paid = $loan->repayments->sum("total_amount_paid");
                            $totalDue = $loan->schedules->sum("due_amount");
                            $lastRepayment = $loan->LastRepayment();
                            $loan_status = $loan->loanStatus->name;
                            @endphp 
                            <tr>
                                <td>
                                    <a type="button" class="btn btn-default btn-xs" href="/loans/view_loan_details?loan_id={{$loan->id}}">      
                                    <span class="fa fa-arrow" aria-hidden="true"></span> View</a>
                                </td>
                                <td>
                                    {{$loan->loan_release_date}}
                                </td>
                                <td>
                                <b>{{$loan->borrower->first_name}}  {{$loan->borrower->last_name}}</b>
                                </td>
                                <td>
                                    {{$loan->application_id}}
                                </td>
                                <td>
                                {{number_format($loan->loan_amount, 2)}}
                                </td>
                                
                                <td>
                                    {{number_format($totalDue, 2)}}
                                </td>
                                <td>
                                    {{number_format($paid, 2)}}
                                </td>
                                <td>
                                    {{number_format($due, 2)}}
                                </td>
                                <td>
                                    @if($dueFirst)
                                    {{str_replace("before", "ago",\Carbon\Carbon::createFromDate($dueFirst->repayment_date)->diffForHumans(now()))}} </td>
                                    @else
                                    @endif
                                </td>
                                @if($lastRepayment)
                                <td> {{ \Carbon\Carbon::createFromDate($lastRepayment->create_at)->format("Y-m-d")}} </td>
                                @else
                                <td></td>
                                @endif
                                <td>
                                        <span class="label label-primary">{{$loan_status}}</span> 
                                </td>
                            </tr>
                            @endforeach
                        @else
                                        <tr>
                                            <td colspan="11" style="text-align:center;">No missed repayments found!</td>
                                        </tr>
                                    @endif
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
                                <th style="text-align:right"></th>
                                <th style="text-align:right"></th>
                                <th style="text-align:right"></th>
                                <th style="text-align:right"></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
        <script type="text/javascript" language="javascript">
            $(document).ready(function() {

                $.ajaxSetup({
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    }
                });

                var overdue_days = $('#inputOverdueDays').val();

                // Build the URL dynamically with the start_date and end_date
                var ajaxUrl = "/loans/process_loans?page_current=missed_repayments" +
                    "&search_overdue_loans=1&overdue_days=" + overdue_days;

                $('#view-loans-missed').DataTable({
                    paging: true,
                    searching: true,
                    ordering: true,
                    info: true,
                    lengthChange: true,
                    pageLength: 10,
                    dom: 'Bfrtip', // Position buttons
                    buttons: [
                        'copy', 'excel', 'csv', 'pdf', 'print' // Define buttons
                    ]
                })
            });
        </script>

        <script>
            $("#pre_loader").hide();
        </script>

    </section>
</div><!-- /.content-wrapper -->

@endsection

@push('script')
<script src="/plugins/select2/select2.full.min.js"></script>
<script src="/include/js/confirm_dialog1.js"></script>
<!-- <!-- <script src="/include/js/analytics_live.js"></script> --> -->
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
        $(".collateral_status_id_select").select2({
            placeholder: "All Collateral Status"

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
        $(".collateral_status_id_select").select2({
            placeholder: "All Collateral Status"

                ,
            allowClear: true
        });

    });
</script>
<script>
    function get_loan_comments(id) {
        $('input[name=loan_id]').val(id);
        $.get("/loans/loan_comments/get_loan_comments", {
            "id": id
        }, function(data) {
            data = JSON.parse(data);
            if (data !== null) {
                $(".modal-body").html(data.comments);
            }
        });
    }
    $(document).ready(function() {
        $("#myModal").on("show.bs.modal", function(e) {
            $(".modal-body").html('<i>Loading. Please Wait... <i class="fa fa-spinner fa-spin"></i></i>');
            var id = $(e.relatedTarget).data('target-id');
            get_loan_comments(id);
        });
        $("#add_comments_form").submit(function(e) {
            $(".add_comment_modal").hide();
            $(".modal-body").html('<i>Adding Comment. Please Wait... <i class="fa fa-spinner fa-spin"></i></i>');
            var url = "/loans/loan_comments/add_comments_modal";
            var loan_id = $('input[name=loan_id]').val();
            $.ajax({
                type: "POST",
                url: url,
                data: $(this).serialize(), // serializes 
                success: function(data) {
                    get_loan_comments(loan_id);
                    $(".add_comment_modal").show();
                },
                error: function() {
                    $(".add_comment_modal").show();
                }
            });

            e.preventDefault(); // avoid to execute the actual submit of the form.
        });
    });
</script>
<!-- Modal -->
<div class="modal fade" id="myModal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Last 10 Comments</h4>
            </div>

            <div class="modal-body">

            </div>

            <div class="add_comment_modal margin">
                <div class="box box-warning">
                    <div class="box-header with-border">
                        <h3 class="box-title">Add Comment</h3>
                    </div>
                    <form class="form-horizontal" method="post" enctype="multipart/form-data" name="add_comments_form" id="add_comments_form">
                        <input type="hidden" name="add_comments" value="1">
                        <input type="hidden" name="loan_id" value="">
                        <div class="form-group">

                            <label for="inputcommentsStaff" class="col-sm-3 control-label">By</label>
                            <div class="col-sm-9">
                                <div style="margin:7px 0 0 0;">ope emma</div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputcommentsDescription" class="col-sm-3 control-label">Comments</label>
                            <div class="col-sm-9">
                                <textarea name="comments_description" class="form-control" id="inputcommentsDescription" rows="4" required></textarea>
                            </div>
                        </div>
                        <div class="box-footer">
                            <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-info pull-right">Submit</button>
                        </div><!-- /.box-footer -->
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endpush