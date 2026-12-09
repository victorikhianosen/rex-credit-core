@extends('layouts.admin')

@section('page-title')
    {{ __('View Applications') }}
@endsection


@push('page-script')
    <link rel="stylesheet" type="text/css" href="/css/jquery.datepick_v2.css">
    <script type="text/javascript" src="/include/js/jquery.plugin.js"></script>
    <script type="text/javascript" src="/include/js/jquery.datepick.min.js"></script>
    <script type="text/javascript" src="/include/js/jquery.numeric.js"></script>
    <link rel="stylesheet" type="text/css"
        href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.css" />

    <script type="text/javascript"
        src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.js">
    </script>
@endpush



@section('content')
    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">

        @include('partials.search_bar')


        <!-- Content Header (Page header) -->
        <section class="content-header">
            <h1>{{ $type == 'processing' ? 'Loan Applications to be treated' : 'View Loan Applications' }}
                <!-- <div stlye="float:right">

                                    </div> -->
            </h1>
        </section>

        <!-- Main content -->
        <section class="content">
            <script>
                $(document).ready(function() {
                    $(".slidingDiv").hide();
                    $('.show_hide').click(function(e) {
                        $(".slidingDiv").slideToggle("fast");
                        var val = $(this).text() == "Click here to Hide" ? "Click here to Show" :
                            "Click here to Hide";
                        $(this).hide().text(val).fadeIn("fast");
                        e.preventDefault();
                    });
                });
            </script>
            <p><mark><b>Advanced Search: <a href="#" class="show_hide">Click here to Show</a></b></mark></p>

            <div class="slidingDiv" style="display: none;">
                <div class="box box-success">
                    <form action="/borrowers/view_applications" class="form-horizontal" method="get"
                        enctype="multipart/form-data">
                        <input type="hidden" name="search_borrowers" value="1">
                        <!-- <div class="box-body">
                                                <div class="row">
                                                    <div class="col-xs-12">
                                                        <select class="form-control borrower_type_select" name="borrower_type[]" id="inputStatusId" multiple="multiple" style="width: 100%;">
                                                            <option value="Notactive">Borrowers with No Open loans</option>
                                                            <option value="8">Borrowers with Processing loans</option>
                                                            <option value="1">Borrowers with Open loans</option>
                                                            <option value="18">----Current</option>
                                                            <option value="10">----Due Today</option>
                                                            <option value="5">----Missed Repayment</option>
                                                            <option value="16">----Arrears</option>
                                                            <option value="6">----Past Maturity</option>
                                                            <option value="2">Borrowers with Fully Paid loans</option>
                                                            <option value="3">Borrowers with Defaulted loans</option>
                                                            <option value="371937">----Credit Counseling</option>
                                                            <option value="371938">----Collection Agency</option>
                                                            <option value="371939">----Sequestrate</option>
                                                            <option value="371940">----Debt Review</option>
                                                            <option value="371941">----Fraud</option>
                                                            <option value="371942">----Investigation</option>
                                                            <option value="371943">----Legal</option>
                                                            <option value="371944">----Write-Off</option>
                                                            <option value="9">Borrowers with Denied loans</option>
                                                            <option value="17">Borrowers with Not Taken Up loans</option>
                                                        </select>
                                                    </div>
                                                </div>
                                            </div> -->

                        <div class="box-body">
                            <div class="row">
                                <div class="col-xs-6">
                                    <input type="text" name="borrower_name" class="form-control" id="inpuBorrowerName"
                                        placeholder="Borrower Name or Business Name" value="">
                                </div>
                                <div class="col-xs-6">
                                    <input type="text" name="borrower_unique_number" class="form-control"
                                        id="inputBorrowerUniquNumber" placeholder="IPPIS Number" value="">
                                </div>
                            </div>
                        </div>

                        <div class="box-body">
                            <div class="row">
                                <div class="col-xs-6">
                                    <input type="text" name="borrower_email" class="form-control" id="inputBorrowerEmail"
                                        placeholder="Borrower Email" value="">
                                </div>
                                <div class="col-xs-6">
                                    <input type="text" name="borrower_mobile" class="form-control"
                                        id="inputBorrowerMobile" placeholder="Borrower Phone" value="">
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
                                <div class="col-xs-3">
                                    <script>
                                        $(function() {
                                            $('#inputApplicationSearchFromDate,#inputApplicationSearchToDate').datepick({
                                                onSelect: customRange,
                                                showTrigger: '#calImg',
                                                dateFormat: 'dd/mm/yyyy'
                                            });

                                            function customRange(dates) {
                                                if (this.id == 'inputApplicationSearchFromDate') {
                                                    $('#inputApplicationSearchToDate').datepick('option', 'minDate', dates[
                                                        0
                                                    ] || null);
                                                } else {
                                                    $('#inputApplicationSearchFromDate').datepick('option', 'maxDate', dates[
                                                        0
                                                    ] || null);
                                                }
                                            }
                                        });
                                    </script>
                                    <input type="text" name="application_date_from" class="form-control"
                                        id="inputApplicationSearchFromDate" placeholder="From Date: dd/mm/yyyy"
                                        value="{{ request('application_date_from') }}">
                                </div>
                                <div class="col-xs-3">
                                    <input type="text" name="application_date_to" class="form-control"
                                        id="inputApplicationSearchToDate" placeholder="To Date: dd/mm/yyyy"
                                        value="{{ request('application_date_to') }}">
                                </div>
                                <div class="col-xs-6">
                                    <select class="form-control loan_product_id_select" name="loan_product"
                                        id="inputLoanProduct" style="width: 100%;">
                                        <option value="">Select Loan Product</option>
                                        @foreach ($loanProducts ?? [] as $loanProduct)
                                            <option value="{{ $loanProduct->id }}"
                                                @if (request('loan_product') == $loanProduct->id) selected @endif>
                                                {{ $loanProduct->loan_product_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="box-body">
                            <div class="row">
                                <div class="col-xs-6">
                                    <select class="form-control employer" name="employer" id="inputWorkingStatus"
                                        style="width: 100%;">
                                        <option value="">Select Employer</option>
                                        <option value="Nigeria Police Force"
                                            @if (request('employer') == 'Nigeria Police Force') selected @endif>
                                            Nigeria Police Force
                                        </option>
                                        <option value="Nigeria Customs Service"
                                            @if (request('employer') == 'Nigeria Customs Service') selected @endif>
                                            Nigeria Customs Service
                                        </option>
                                        <option value="Nigeria Security and Civil Defence Corps"
                                            @if (request('employer') == 'Nigeria Security and Civil Defence Corps') selected @endif>
                                            Nigeria Security and Civil Defence Corps
                                        </option>
                                        <option value="Nigeria Correctional Service"
                                            @if (request('employer') == 'Nigeria Correctional Service') selected @endif>
                                            Nigeria Correctional Service
                                        </option>
                                        <option value="Federal Road Safety Corps"
                                            @if (request('employer') == 'Federal Road Safety Corps') selected @endif>
                                            Federal Road Safety Corps
                                        </option>
                                        <option value="Universities" @if (request('employer') == 'Universities') selected @endif>
                                            Universities
                                        </option>
                                        <option value="Federal Fire Service"
                                            @if (request('employer') == 'Federal Fire Service') selected @endif>
                                            Federal Fire Service
                                        </option>
                                        <option value="Ministries, Departments and Parastatals (MDAs)"
                                            @if (request('employer') == 'Ministries, Departments and Parastatals (MDAs)') selected @endif>
                                            Ministries, Departments and Parastatals (MDAs)
                                        </option>
                                        <option value="Federal Capital Territory Administration (FCTA)"
                                            @if (request('employer') == 'Federal Capital Territory Administration (FCTA)') selected @endif>
                                            Federal Capital Territory Administration (FCTA)
                                        </option>
                                        <option value="Xpress Loan" @if (request('employer') == 'Xpress Loan') selected @endif>
                                            Xpress Loan
                                        </option>
                                        <option value="SME Loan" @if (request('employer') == 'SME Loan') selected @endif>
                                            SME Loan
                                        </option>
                                        <option value="Staff Loan" @if (request('employer') == 'Staff Loan') selected @endif>
                                            Staff Loan
                                        </option>
                                    </select>

                                </div>
                                <div class="col-xs-6">
                                    <select class="form-control collector_access_id_select" name="account_officer_code"
                                        id="inputAccountOfficer" style="width: 100%;">
                                        <option value="">Select Account Officer</option>
                                        @foreach ($accountOfficers ?? [] as $accountOfficer)
                                            <option value="{{ $accountOfficer->id }}"
                                                @if ((string) request('account_officer_code') === (string) $accountOfficer->id) selected @endif>
                                                {{ $accountOfficer->getNameAttribute() }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="box-body">
                            <div class="row">
                                <div class="col-xs-6">
                                    <select class="form-control" name="application_status" id="inputApplicationStatus"
                                        style="width: 100%;">
                                        <option value="">Select Status</option>
                                        <option value="approved" @if (request('application_status') == 'approved') selected @endif>
                                            Approved
                                        </option>
                                        @if (auth()->user()->staff &&
                                                auth()->user()->staff->role &&
                                                in_array(auth()->user()->staff->role->role_name, ['Credit Manager', 'Credit Department']))
                                            <option value="update_required"
                                                @if (request('application_status') == 'update_required') selected @endif>
                                                Pending
                                            </option>
                                        @endif
                                        <option value="rejected" @if (request('application_status') == 'rejected') selected @endif>
                                            Declined
                                        </option>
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
                                        <button type="button" class="btn bg-purple  btn-flat"
                                            onClick="parent.location='/borrowers/view_applications'">Reset!</button>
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
                        <!-- <div id="export_button">
                                            </div> -->
                    </div>
                </div>
                <div class="col-xs-6">
                    <div class="pull-right">

                        <div class="btn-group-horizontal">
                            @if (auth()->user() &&
                                    auth()->user()->staff &&
                                    auth()->user()->staff->role &&
                                    auth()->user()->staff->role->role_name == 'Sales Department')
                                <a type="button" class="btn btn-default margin-right" href="/loan-applications">Start
                                    New Loan Application</a>
                            @endif
                            <!-- <a type="button" class="btn btn-default margin-right" href="/datatable_download/download_data?step=1&filter_type=borrowers_branch">Export Data for all pages</a> -->
                            <!-- <a type="button" class="btn btn-default" href="/home/filter_table_columns?filter_type=borrowers">Show/Hide Columns</a> -->
                        </div>
                    </div>
                </div>
            </div>
            <div class="box box-info">
                <div class="row" style="margin-right:0.2%;margin-left:0.2%;margin-top: 1%;">
                    <div class="col-sm-12 table-responsive">
                        <table id="view-borrowers" class="table table-condensed table-hover dataTable"
                            style="width: 100%;">
                            <thead>
                                <tr style="background-color: #F9FAFB">
                                    <th class="not-export-col">
                                        View
                                    </th>
                                    <th>
                                        Full Name
                                    </th>
                                    <th>
                                        IPPIS
                                    </th>
                                    <th>
                                        Loan Amount
                                    </th>
                                    <th>
                                        Mobile
                                    </th>
                                    <th>
                                        Email
                                    </th>
                                    <th class="text-right">
                                        Employer
                                    </th>
                                    <th class="text-right">
                                        Employment Date
                                    </th>
                                    <th>
                                        Status
                                    </th>
                                    <th class="not-export-col">
                                        Action
                                    </th>
                                </tr>
                            </thead>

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
                            "emptyTable": "No data found",
                            search: ""
                        },
                        "columnDefs": [{
                                "targets": [0, 6, 7, 8, 9], // column or columns numbers
                                "orderable": false
                            },

                            {
                                className: "text-right",
                                "targets": [6, 7]
                            }
                        ],
                        "ajax": {
                            url: "<?php echo $url; ?>", // json datasource
                            type: "post", // method  , by default get
                            error: function() { // error handling
                                $(".view-borrowers-error").html("");
                                $("#view-borrowers").append(
                                    '<tbody class="borrowers-list-error"><tr><th colspan="3">No data found in the server</th></tr></tbody>'
                                );
                                $("#view-borrowers-processing").css("display", "none");

                            }
                        },
                        stateSave: false,
                        "footerCallback": function(row, data, start, end, display) {
                            var api = this.api(),
                                data;
                            var sumVal = function(nStr, inD, outD, sep) {
                                nStr += '';
                                var dpos = nStr.indexOf(inD);
                                var nStrEnd = '';
                                if (dpos != -1) {
                                    nStrEnd = outD + nStr.substring(dpos + 1, nStr.length);
                                    nStr = nStr.substring(0, dpos);
                                }
                                var rgx = /(\d+)(\d{3})/;
                                while (rgx.test(nStr)) {
                                    nStr = nStr.replace(rgx, '$1' + sep + '$2');
                                }
                                return nStr + nStrEnd;
                            };
                            // Remove the formatting to get integer data for summation
                            var intVal = function(i) {
                                if (typeof i === 'string') {
                                    i = i.replace(/[\$,]|<(\w+)\b[^<>]*>[\s\S]*?<\/\1>|<br\s*[\/]?>/g, '');
                                    i = i.replace(/[\$.]|<(\w+)\b[^<>]*>[\s\S]*?<\/\1>|<br\s*[\/]?>/g, '.');
                                    i = i * 1;

                                    return i;
                                } else if (typeof i === 'number') {

                                    return i;
                                } else {
                                    return 0;
                                }
                            };
                            // Total over this page
                            pageTotal6 = api
                                .column(6, {
                                    page: 'current'
                                })
                                .data()
                                .reduce(function(a, b) {
                                    return intVal(a) + intVal(b);
                                }, 0);

                            // Update footer
                            var ss = '' + pageTotal6.toFixed(2).toString() + '';
                            ss = sumVal(ss, ".", ".", ",");
                            $(api.column(6).footer()).html(ss + '');
                            // Total over this page
                            pageTotal7 = api
                                .column(7, {
                                    page: 'current'
                                })
                                .data()
                                .reduce(function(a, b) {
                                    return intVal(a) + intVal(b);
                                }, 0);

                            // Update footer
                            var ss = '' + pageTotal7.toFixed(2).toString() + '';
                            ss = sumVal(ss, ".", ".", ",");
                            $(api.column(7).footer()).html(ss + '');
                        }
                    });


                    $('#view-borrowers_filter input').unbind();

                    $('#view-borrowers_filter input').on('blur keyup', function(e) {
                        if (e.type === 'blur' || e.keyCode === 13) { // 13 = Enter key
                            var value = this.value;
                            if (dataTable.search() !== value) {
                                dataTable.search(value).draw();
                            }
                        }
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
                placeholder: "All Borrowers"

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
            $(".borrower_type_select").select2({
                placeholder: "All Borrowers"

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
