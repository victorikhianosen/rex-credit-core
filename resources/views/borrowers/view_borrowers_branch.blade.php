@extends('layouts.admin')

@section('page-title')
{{__('View Customers')}}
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
        <h1 style="display:flex; justify-content:space-between; align-items:center;">
            <span>View Customers</span>
            <a href="/borrowers/duplicate-phones" class="btn btn-default btn-sm">
                <i class="fa fa-exclamation-triangle"></i> Duplicate Phones
            </a>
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
        <p><mark><b>Advanced Search: <a href="#" class="show_hide">Click here to Show</a></b></mark></p>
         <div class="slidingDiv" style="display: none;">
            <div class="box box-success">
                <form action="/borrowers/view_borrowers_branch" class="form-horizontal" method="get" enctype="multipart/form-data">
                    <input type="hidden" name="search_borrowers" value="1">
                    <!-- <div class="box-body">
                        <div class="row">
                            <div class="col-xs-12">
                                <select class="form-control borrower_type_select" name="borrower_type[]" id="inputStatusId" multiple="multiple" style="width: 100%;">
                                    <option value="Notactive">Customers with No Open loans</option>
                                    <option value="8">Customers with Processing loans</option>
                                    <option value="1">Customers with Open loans</option>
                                    <option value="18">----Current</option>
                                    <option value="10">----Due Today</option>
                                    <option value="5">----Missed Repayment</option>
                                    <option value="16">----Arrears</option>
                                    <option value="6">----Past Maturity</option>
                                    <option value="2">Customers with Fully Paid loans</option>
                                    <option value="3">Customers with Defaulted loans</option>
                                    <option value="371937">----Credit Counseling</option>
                                    <option value="371938">----Collection Agency</option>
                                    <option value="371939">----Sequestrate</option>
                                    <option value="371940">----Debt Review</option>
                                    <option value="371941">----Fraud</option>
                                    <option value="371942">----Investigation</option>
                                    <option value="371943">----Legal</option>
                                    <option value="371944">----Write-Off</option>
                                    <option value="9">Customers with Denied loans</option>
                                    <option value="17">Customers with Not Taken Up loans</option>
                                </select>
                            </div>
                        </div>
                    </div> -->

                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-6">
                                <input type="text" name="borrower_name" class="form-control" id="inpuBorrowerName" placeholder="Borrower Name or Business Name" value="">
                            </div>
                            <div class="col-xs-6">
                                <input type="text" name="borrower_unique_number" class="form-control" id="inputBorrowerUniquNumber" placeholder="IPPIS Number" value="">
                            </div>
                        </div>
                    </div>

                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-6">
                                <input type="text" name="borrower_email" class="form-control" id="inputBorrowerEmail" placeholder="Borrower Email" value="">
                            </div>
                            <div class="col-xs-6">
                                <input type="text" name="borrower_mobile" class="form-control" id="inputBorrowerMobile" placeholder="Borrower Phone" value="">
                            </div>
                        </div>
                    </div>

                    <!-- <div class="box-body">
                        <div class="row">
                            <div class="col-xs-6">
                                <input type="text" name="borrower_city" class="form-control" id="inputBorrowerCity" placeholder="Borrower City" value="">
                            </div>
                            <div class="col-xs-6">
                                <input type="text" name="borrower_province" class="form-control" id="inputBorrowerProvince" placeholder="Borrower Province / State" value="">
                            </div>
                        </div>
                    </div> -->
                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-6">
                                <input type="date" name="application_date" class="form-control" id="date" placeholder="Loan Application Date" value="">
                            </div>
                            <div class="col-xs-6">
                                <select class="form-control employer" name="employer" id="inputWorkingStatus" style="width: 100%;">
                                    <option value="">All Employers</option>
                                    <option value="Nigeria Police Force" {{ request('employer') == 'Nigeria Police Force' ? 'selected' : '' }}>Nigeria Police Force</option>
                                    <option value="Nigeria Customs Service">Nigeria Customs Service</option>
                                    <option value="Nigeria Security and Civil Defence Corps">Nigeria Security and Civil Defence Corps</option>
                                    <option value="Nigeria Correctional Service">Nigeria Correctional Service</option>
                                    <option value="Federal Road Safety Corps">Federal Road Safety Corps</option>
                                    <option value="Universities">Universities</option>
                                    <option value="Federal Fire Service">Federal Fire Service</option>
                                    <option value="Ministries, Departments and Parastatals (MDAs)">Ministries, Departments and Parastatals (MDAs)</option>
                                    <option value="Federal Capital Territory Administration (FCTA)">Federal Capital Territory Administration (FCTA)</option>
                                    <option value="Xpress Loan">Xpress Loan</option>
                                    <option value="SME Loan">SME Loan</option>
                                    <option value="Staff Loan">Staff Loan</option>
                                </select>

                            </div>
                        </div>
                    </div>
                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-2">
                                <span class="input-group-btn">
                                    <button type="submit" class="btn bg-olive btn-flat">Search!</button>
                                </span>
                                <span class="input-group-btn">
                                    <button type="button" class="btn bg-purple  btn-flat" onClick="parent.location='/borrowers/view_borrowers_branch'">Reset!</button>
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
                <div class="pull-right" style="display:flex; align-items:center; gap:8px; justify-content:flex-end;">
                    <label for="status_filter" style="margin:0; font-weight:600;">Status:</label>
                    <select id="status_filter" class="form-control" style="width:auto; display:inline-block;" onchange="applyStatusFilter(this.value)">
                        <option value="">All Users</option>
                        <option value="migrated" {{ request('status_filter') == 'migrated' ? 'selected' : '' }}>Migrated Users</option>
                        <option value="pending" {{ request('status_filter') == 'pending' ? 'selected' : '' }}>Pending Users</option>
                        <option value="active" {{ request('status_filter') == 'active' ? 'selected' : '' }}>Active Users</option>
                        <option value="inactive" {{ request('status_filter') == 'inactive' ? 'selected' : '' }}>Inactive Users</option>
                        <option value="pnd" {{ request('status_filter') == 'pnd' ? 'selected' : '' }}>PND Users</option>
                    </select>
                    <a id="export_borrowers_csv" href="{{ route('export_borrowers_branch') }}{{ request()->getQueryString() ? '?' . request()->getQueryString() : '' }}" class="btn btn-success btn-sm">
                        <i class="fa fa-file-csv"></i> Export CSV
                    </a>
                    <button type="button" class="btn btn-info btn-sm" onclick="$('#transactionActivityPanel').slideToggle('fast')">
                        <i class="fa fa-clock-o"></i> Export Transaction Activity
                    </button>

                    <!-- <div class="btn-group-horizontal">
                        <a type="button" class="btn btn-default margin-right" href="/datatable_download/download_data?step=1&filter_type=borrowers_branch">Export Data for all pages</a><a type="button" class="btn btn-default" href="/home/filter_table_columns?filter_type=borrowers">Show/Hide Columns</a>
                    </div> -->
                </div>
            </div>
        </div>

        <div id="transactionActivityPanel" class="row" style="display:none; margin-bottom:10px;">
            <div class="col-xs-12">
                <div class="box box-solid box-info">
                    <div class="box-body">
                        <form method="GET" action="{{ route('export_transaction_activity') }}" class="form-inline" style="display:flex; align-items:flex-end; gap:10px; flex-wrap:wrap;">
                            <div>
                                <label style="display:block; font-weight:600; font-size:12px;">Start Date &amp; Time</label>
                                <input type="datetime-local" name="start_datetime" class="form-control" required>
                            </div>
                            <div>
                                <label style="display:block; font-weight:600; font-size:12px;">End Date &amp; Time</label>
                                <input type="datetime-local" name="end_datetime" class="form-control" required>
                            </div>
                            <button type="submit" class="btn btn-info btn-sm">
                                <i class="fa fa-file-csv"></i> Export
                            </button>
                        </form>
                        <p class="text-muted" style="margin:8px 0 0; font-size:12px;">
                            Exports every borrower with at least one transaction in this window — name, savings account numbers, phone, email, address, state, LGA, BVN, NIN, QoreID verification status, most recent known geolocation as of this window, and how many transactions they made in this window.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <script>
            function applyStatusFilter(value) {
                var params = new URLSearchParams(window.location.search);
                if (value) {
                    params.set('status_filter', value);
                } else {
                    params.delete('status_filter');
                }
                window.location.search = params.toString();
            }
        </script>
        <div class="box box-info">
            <div class="row" style="margin-right:0.2%;margin-left:0.2%;margin-top: 1%;">
                <div class="col-sm-12 table-responsive">
                    <table id="view-borrowers" class="table table-condensed table-hover dataTable" style="width: 100%;">
                        <thead>
                            <tr style="background-color: #F9FAFB">
                                <th class="not-export-col">
                                    View
                                </th>
                                <th>
                                    Full Name
                                </th>
                                <th>
                                    Created
                                </th>
                                <th>
                                    Last Login
                                </th>
                                <th>
                                    Mobile
                                </th>
                                <th>
                                    Email
                                </th>
                                <th>
                                    Status
                                </th>
                                <th class="not-export-col">
                                    Action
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

                var dataTable = $('#view-borrowers').DataTable({
                    "dom": '<"pull-left"f>r<"pull-right"l>tip',
                    "order": [0, 'desc'],
                    "fixedHeader": {
                        "header": true
                    },
                    "autoWidth": true,
                    "lengthMenu": [
                        [20, 50, 100, 250, 500, 2500],
                        [20, 50, 100, 250, 500, "2500 (Slow)"]
                    ],
                    "iDisplayLength": 20,
                    "processing": true,
                    "serverSide": true,
                    "language": {
                        "searchPlaceholder": "Search borrowers",
                        "emptyTable": "No data found. <a href=\"/borrowers/add_borrower\">Click here to Add Borrower</a>",
                        search: ""
                    },
                    "columnDefs": [{
                            "targets": [0, 6, 7], // column or columns numbers
                            "orderable": false
                        },
                    ],
                    "ajax": {
                        url: "<?php echo $url ?>", // json datasource
                        type: "post", // method  , by default get
                        error: function() { // error handling
                            $(".view-borrowers-error").html("");
                            $("#view-borrowers").append('<tbody class="borrowers-list-error"><tr><th colspan="3">No data found in the server</th></tr></tbody>');
                            $("#view-borrowers-processing").css("display", "none");

                        }
                    },
                    stateSave: false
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
        $(".borrower_type_select").select2({
            placeholder: "All Customers"

                ,
            allowClear: true
        });

    });
</script>
<script>
    $(function() {
        //Initialize Select2 Elements
        $(".collector_access_id_select").select2({
            placeholder: "All Loans Officers"
                ,
            allowClear: true
        });

    });
</script>
<script>
    $(function() {
        //Initialize Select2 Elements
        $(".working_status_name_select").select2({
            placeholder: "All Working Status"

                ,
            allowClear: true
        });

    });
</script>
<script>
    $(function() {
        //Initialize Select2 Elements
        $(".borrower_type_select").select2({
            placeholder: "All Customers"

                ,
            allowClear: true
        });

    });
</script>
<script>
    $(function() {
        //Initialize Select2 Elements
        $(".collector_access_id_select").select2({
            placeholder: "All Loans Officers"

                ,
            allowClear: true
        });

    });
</script>
<script>
    $(function() {
        //Initialize Select2 Elements
        $(".working_status_name_select").select2({
            placeholder: "All Working Status"

                ,
            allowClear: true
        });

    });
</script>

@endpush