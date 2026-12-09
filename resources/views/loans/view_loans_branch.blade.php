@extends('layouts.admin')

@section('page-title')
{{__('View Loan Branch')}}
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
        <h1>View All Loans
            <!-- <small><a href="/support/solutions/articles/17000013916-view-all-loans-branch" target="_blank">Help</a></small> -->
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
        <p><mark><b>Search & Download Report: <a href="#" class="show_hide">Click here to Show</a></b></mark></p>
        <div class="slidingDiv" style="display: none;">
            <div class="box box-success">
                <form action="/loans/download" class="form-horizontal" method="get" enctype="multipart/form-data">
                    <input type="hidden" name="search_loans" value="1">
                    <!-- <div class="box-body">
                        <p>All fields are optional. You can type or select as many fields as you like.</p>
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
                                <small><i>Tip:</i> To only show loans with the above status, visit <a href="/staff/add_staff_account?edit_staff=1&staff_id=66320">Edit Staff</a> and change <i>View All Loans</i></small>
                            </div>
                            <div class="col-xs-6">
                                <select class="form-control loan_scheme_id_select" name="loan_scheme_id[]" id="inputSchemeId" multiple="multiple" style="width: 100%;">
                                    <option value="6">Daily</option>
                                    <option value="4">Weekly</option>
                                    <option value="9">Biweekly</option>
                                    <option value="3">Monthly</option>
                                    <option value="12">Bimonthly</option>
                                    <option value="13">Quarterly</option>
                                    <option value="781">Every 4 Months</option>
                                    <option value="14">Semi-Annual</option>
                                    <option value="1943">Every 9 Months</option>
                                    <option value="11">Yearly</option>
                                    <option value="10">Lump-Sum</option>
                                </select>
                            </div>
                        </div>
                    </div> -->

                    <!-- <div class="box-body">
                        <div class="row">
                            <div class="col-xs-6">
                                <input type="text" name="loan_borrower_name" class="form-control" id="inputLoanBorrowerName" placeholder="Borrower Name or Business Name" value="">
                            </div>
                            <div class="col-xs-6">
                                <input type="text" name="loan_application_id" class="form-control" id="inputLoanApplicationId" placeholder="Loan#" value="">
                            </div>
                        </div>
                    </div>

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
                    </div>
                    <div class="box-body">
                        <div class="row">


                            <div class="col-xs-6">
                                <select class="form-control loan_disbursed_by_id_select" name="loan_disbursed_by_id[]" id="inputDisbursedBy" multiple="multiple" style="width: 100%;">
                                    <option value="185748">Cash</option>
                                    <option value="185749">Cheque</option>
                                    <option value="185750">Wire Transfer</option>
                                    <option value="185751">Online Transfer</option>
                                </select>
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
                    </div> -->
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
                                <input required type="text" name="loan_search_from_date" class="form-control" id="inputLoanSearchFromDate" placeholder="From Date: dd/mm/yyyy" value="" onclick="setSens('inputLoanSearchToDate', 'max');">
                            </div>
                            <div class="col-xs-3">
                                <input required type="text" name="loan_search_to_date" class="form-control" id="inputLoanSearchToDate" placeholder="To Date: dd/mm/yyyy" value="" onclick="setSens('inputLoanSearchFromDate', 'min');">
                            </div>
                            <div class="col-xs-6">
                                <select class="form-control" name="loan_type" id="inputEarlySettlement" style="width: 100%;" required>
                                    <option value="">-- Select --</option>
                                    <option value="disbursed">
                                        Disbursed Loans
                                    </option>
                                    <option value="pending">
                                        Pending Loans
                                    </option>
                                    <option value="update_required">
                                        Loans requiring updates
                                    </option>
                                </select>
                            </div>
                        </div>
                        <!-- <div class="row">
                            <div class="col-xs-12">
                                <label>
                                    <input type="radio" name="loan_search_date_type" id="inputLoanSearchTypeDateReleased" value="released" checked>
                                    Released &nbsp;&nbsp;
                                </label>
                                <label>
                                    <input type="radio" name="loan_search_date_type" id="inputLoanSearchTypeDateMaturity" value="maturity">
                                    Maturity
                                </label>
                            </div>
                        </div> -->
                    </div>
                    <!-- <div class="box-body">
                        <div class="row">
                            <div class="col-xs-12"><b>Bank Accounts:</b><br>
                                <select class="form-control bank_account_select" name="search_dea_cash_bank_account[]" id="inputSearchDeaCashBankAccount" multiple="multiple" style="width: 100%;">
                                    <option value="">Select Bank Account</option>
                                    <option value="3">Cash</option>
                                    <option value="29566">Operating Account</option>
                                </select>
                            </div>
                        </div>
                    </div> -->
                    <hr>
                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-12">
                                <span class="input-group-btn">
                                    <button type="button" class="btn bg-purple btn-flat pull-right" onClick="parent.location='/loans/view_loans_branch'">Reset!</button>
                                    <button type="submit" class="btn bg-olive btn-flat pull-right">Search!</button>
                                </span>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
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
                        <a type="button" class="btn btn-default margin-right" href="/datatable_download/download_data?step=1&filter_type=loans_branch">Export Data for all pages</a><a type="button" class="btn btn-default" href="/home/filter_table_columns?filter_type=loans">Show/Hide Columns</a>
                    </div>
                </div> -->
            </div>
        </div>
        <div class="box box-info">
            <div class="row" style="margin-right:0.2%;margin-left:0.2%;margin-top: 1%;">
                <div class="col-sm-12 table-responsive">
                    <table id="view-loans" class="table table-condensed table-hover dataTable" style="width: 100%;">
                        <thead>
                            <tr style="background-color: #F9FAFB">
                                <th class="not-export-col">
                                    View
                                </th>
                                <th>
                                    Released
                                </th>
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
                                    Interest%
                                </th>
                                <th class="text-right">
                                    Due
                                </th>
                                <th class="text-right">
                                    Paid
                                </th>
                                <th class="text-right">
                                    Balance
                                </th>
                                <th>
                                    Last Payment
                                </th>
                                <th>
                                    Status
                                </th>
                            </tr>
                        </thead>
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

                var dataTable = $('#view-loans').DataTable({
                    "dom": '<"pull-left"f>r<"pull-right"l>tip',
                    "order": [0, 'desc'],
                    "fixedHeader": {
                        "header": true
                    },
                    "autoWidth": true,
                    "processing": true,
                    "serverSide": true,
                    "language": {
                        "processing": "<img src='/images/ajax-loader.gif'> Processing..",
                        "searchPlaceholder": "Search loan account or borrower",
                        "emptyTable": "No data found. To add a loan, visit <b>Loans</b>(left menu) --- <a href='/loans/add_loan'><b>Add Loan</b></a>",
                        search: ""
                    },
                    "columnDefs": [{
                        "targets": [0, 9, 10],
                        "orderable": false
                    }, {
                        className: "text-right",
                        "targets": [4, 5, 6, 7, 8]
                    }],
                    "ajax": {
                        url: "/loans/process_loans?page_current=view_loans_branch",
                        type: "post",
                        error: function() {
                            console.log("error filter");
                            $(".view-loans-error").html("");
                            $("#view-loans").append('<tbody class="borrowers-list-error"><tr><th colspan="3">No data found in the server</th></tr></tbody>');
                            $("#view-loans-processing").css("display", "none");
                        },
                        complete: function() {
                            $(".dataTables_processing").hide();
                        }
                    },
                    "lengthMenu": [10, 25, 50, 100, 500, 1000]
                });


                var buttons = new $.fn.dataTable.Buttons(dataTable, {
                    buttons: [{
                        extend: 'collection',
                        text: 'Export Data for this page',
                        buttons: [{
                                text: 'Print',
                                extend: 'print',
                                exportOptions: {
                                    columns: ':visible:not(.not-export-col)'
                                },
                                footer: true
                            },
                            {
                                text: 'Copy',
                                extend: 'copyHtml5',
                                exportOptions: {
                                    columns: ':visible:not(.not-export-col)'
                                },
                                footer: true
                            },
                            {
                                text: 'Excel',
                                extend: 'excelHtml5',
                                exportOptions: {
                                    columns: ':visible:not(.not-export-col)'
                                },
                                footer: true
                            },
                            {
                                text: 'CSV',
                                extend: 'csvHtml5',
                                exportOptions: {
                                    columns: ':visible:not(.not-export-col)'
                                },
                                footer: true
                            }
                        ]
                    }]
                }).container().appendTo($('#export_button'));
            });
        </script>
        <div class="well well-sm"><small>Please note that this is just a table showing all the loans. It does not mean that they are actually due. For example, loans that are <b>Processing</b>, <b>Denied</b>, <b>Not Taken Up</b>, and <b>Defaulted</b> will show due values here. But in Reports and Accounting(left menu), they will not be counted.</small></div>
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
<!-- REQUIRED JS SCRIPTS -->
<script>
    $(document).ready(function() {
        initialise_confirm_action();
    });
</script>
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
        $(".loan_status_id_select").select2({
            placeholder: "All Loans Status"

                ,
            allowClear: true
        });

    });
</script>
<script>
    $(function() {
        //Initialize Select2 Elements
        $(".loan_scheme_id_select").select2({
            placeholder: "All Repayment Methods"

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
        $(".loan_disbursed_by_id_select").select2({
            placeholder: "All Disbursed By"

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
        $(".bank_account_select").select2({
            placeholder: "All Bank Accounts"

                ,
            allowClear: true
        });

    });
</script>
<script>
    function get_loan_comments(id) {
        $('input[name=loan_id]').val(id);
        $.post("/loans/loan_comments/get_loan_comments", {
            "id": id
        }, function(data) {
            if (data !== null) {
                let comments = data.comments;
                let allComments = "";
                for (let index = 0; index < comments.length; index++) {
                    const comment = comments[index];
                    let c = `
                      <div class="box-comment">
                            <!-- User image -->
                            <img src="/images/face_image_placeholder.png" class="img-circle" alt="User Image">
                            <div class="comment-text">
                                <span class="username">
                                    ${comment.staff.first_name} ${comment.staff.last_name}
                                    <span class="text-muted pull-right">
                                        ${comment.created_at}
                                    </span>
                                </span>
                                ${comment.comments}<br>`
                    if (comment.files != "") {
                        c = c + `<div class="content_files"><a target="_blank" href="/${comment.file}" target="_blank">view file</a></div>`

                    }
                    c = c + `<span class="text-muted pull-right"><div class="btn-group-horizontal"><a type="button" class="btn bg-white btn-xs text-bold" href="/loans/loan_comments/add_comments?edit_comments=1&comments_id=${comment.id}&tab=tab_comments">Edit</a>@canDelete <a type="button" class="btn bg-white btn-xs text-bold confirm_action" href="/loans/loan_comments/delete_comment/${comment.id}" actionconfirm="Delete">Delete</a> @endcanDelete</div></span>
                            </div>
                        </div>`;

                    allComments += c;
                }
                $(".modal-body").html(allComments);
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
            <div class="modal-body1">

            </div>
            <div class="modal-body box-footer box-comments">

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
                                <div style="margin:7px 0 0 0;">{{auth()->user()->first_name}} {{auth()->user()->last_name}}</div>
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
