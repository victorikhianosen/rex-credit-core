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
        <h1>Due Loans</h1>
    </section>

    <!-- Main content -->
    <section class="content">
        <p>Open loans that have due schedule dates between selected dates. You can use this page to see loans due today.</p>
        <form class="form-horizontal" method="get" enctype="multipart/form-data">
            <input type="hidden" name="search" value="1">
            <div class="box box-success">
                <div class="box-header with-border">
                    <h3 class="box-title">Date Range</h3>
                </div>
                <div class="box-body">
                    <div class="row">
                        <script>
                            $(function() {
                                $('#startPicker,#endPicker').datepick({
                                    onSelect: customRange,
                                    showTrigger: '#calImg',
                                    dateFormat: 'dd/mm/yyyy'
                                });

                                function customRange(dates) {
                                    if (this.id == 'startPicker') {
                                        $('#endPicker').datepick('option', 'minDate', dates[0] || null);
                                    } else {
                                        $('#startPicker').datepick('option', 'maxDate', dates[0] || null);
                                    }
                                }
                            });
                        </script>
                        <div class="col-xs-5">
                            <input type="text" name="start_date" class="form-control" id="startPicker" placeholder="From Date" value="{{ $startDate }}" required>
                        </div>
                        <div class="col-xs-1 text-center" style="padding-top: 5px;">
                            to
                        </div>
                        <div class="col-xs-5">
                            <input type="text" name="end_date" class="form-control" id="endPicker" placeholder="To Date" value="{{ $endDate }}" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-xs-12 margin">
                            <div class="checkbox">
                                <label>
                                    <input type="checkbox" name="pending_due_zero" id="inputPendingDueZero" value="1"> <b>Include due loans with zero pending due amounts</b>
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-xs-12 margin">
                            <div class="checkbox">
                                <label>
                                    <input type="checkbox" name="system_generated_loans" id="inputSystemGeneratedLoans" value="1"> <b>Include loans where system generated penalty is added between the above dates</b>
                                </label>
                            </div>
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
                                <button type="button" class="btn bg-purple  btn-flat pull-right" onClick="parent.location='/loans/due_loans'">Reset!</button>
                            </span>
                        </div>
                    </div>
                </div><!-- /.box-body -->
            </div><!-- /.box -->
        </form>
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
                        <a type="button" class="btn btn-default" href="/home/filter_table_columns?filter_type=due_loans">Show/Hide Columns</a>
                    </div>
                </div> -->
            </div>
        </div>
        <div class="box box-info">
            <div class="row" style="margin-right:0.2%;margin-left:0.2%;margin-top: 1%;">
                <div class="col-sm-12 table-responsive">
                    <table id="view-loans-due" class="table table-condensed table-hover dataTable" style="width: 100%;">
                        <thead>
                            <tr style="background-color: #F9FAFB">
                                <th class="not-export-col">
                                    View
                                </th>
                                <th>
                                    Name
                                </th>
                                <th>
                                    Loan#
                                </th>
                                <th class="">
                                    Principal
                                </th>
                                <th class="">
                                    Due
                                </th>
                                <th class="">
                                    Paid
                                </th>
                                <th class="">
                                    Past Due
                                </th>
                                <th class="">
                                    Amortization
                                </th>
                                <th class="">
                                    Pending Due
                                </th>
                                <th>
                                    Next Due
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


                var startDate = $('#startPicker').val();
                var endDate = $('#endPicker').val();

                // Build the URL dynamically with the start_date and end_date
                var ajaxUrl = "/loans/process_loans?page_current=due_loans" +
                    "&start_date=" + encodeURIComponent(startDate) +
                    "&end_date=" + encodeURIComponent(endDate) +
                    "&lt_unique_id=IFZ9LmP1ha";


                var dataTable = $('#view-loans-due').DataTable({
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
                        "processing": "<img src='/images/ajax-loader.gif'> Processing..",
                        "searchPlaceholder": "Search loans",
                        "emptyTable": "No Due Loans found!",
                        search: ""
                    },
                    "columnDefs": [{
                            "targets": [0, 6, 7, 8, 9, 10, 11], // column or columns numbers
                            "orderable": false
                        },

                        {
                            className: "",
                            "targets": [3, 4, 5, 6, 7, 8]
                        }
                    ],
                    "ajax": {
                        url: ajaxUrl, // json datasource
                        type: "post", // method  , by default get
                        error: function() { // error handling
                            $(".view-loans-due-error").html("");
                            $("#view-loans-due").append('<tbody class="borrowers-list-error"><tr><th colspan="3">No data found in the server</th></tr></tbody>');
                            $("#view-loans-due-processing").css("display", "none");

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
                        pageTotal3 = api
                            .column(3, {
                                page: 'current'
                            })
                            .data()
                            .reduce(function(a, b) {
                                return intVal(a) + intVal(b);
                            }, 0);

                        // Update footer
                        var ss = '' + pageTotal3.toFixed(2).toString() + '';
                        ss = sumVal(ss, ".", ".", ",");
                        $(api.column(3).footer()).html(ss + '');
                        // Total over this page
                        pageTotal4 = api
                            .column(4, {
                                page: 'current'
                            })
                            .data()
                            .reduce(function(a, b) {
                                return intVal(a) + intVal(b);
                            }, 0);

                        // Update footer
                        var ss = '' + pageTotal4.toFixed(2).toString() + '';
                        ss = sumVal(ss, ".", ".", ",");
                        $(api.column(4).footer()).html(ss + '');
                        // Total over this page
                        pageTotal5 = api
                            .column(5, {
                                page: 'current'
                            })
                            .data()
                            .reduce(function(a, b) {
                                return intVal(a) + intVal(b);
                            }, 0);

                        // Update footer
                        var ss = '' + pageTotal5.toFixed(2).toString() + '';
                        ss = sumVal(ss, ".", ".", ",");
                        $(api.column(5).footer()).html(ss + '');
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
                        // Total over this page
                        pageTotal8 = api
                            .column(8, {
                                page: 'current'
                            })
                            .data()
                            .reduce(function(a, b) {
                                return intVal(a) + intVal(b);
                            }, 0);

                        // Update footer
                        var ss = '' + pageTotal8.toFixed(2).toString() + '';
                        ss = sumVal(ss, ".", ".", ",");
                        $(api.column(8).footer()).html(ss + '');
                    }
                });

                var buttons = new $.fn.dataTable.Buttons(dataTable, {
                    buttons: [{
                        extend: 'collection',
                        text: 'Export Data',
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