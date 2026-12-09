@extends('layouts.admin')

@section('page-title')
{{__('View Borrowers Groups')}}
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
<div class="content-wrapper">

    @include('partials.search_bar')

    <!-- Content Header (Page header) -->
    <section class="content-header">
        <h1>View Borrower Groups</h1>
    </section>

    <!-- Main content -->
    <section class="content">
        <div class="box-body">
            <div class="box box-success">
                <form action="/borrowers/groups/view_borrowers_groups_branch" class="form-horizontal" method="get" enctype="multipart/form-data">
                    <input type="hidden" name="search_groups" value="1">
                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-6">
                                <input type="text" class="form-control" name="group_name" placeholder="Group Name or Borrower/Businses Name or Borrower #" value="">
                            </div>
                            <div class="col-xs-6">
                                <select class="form-control loan_officer_id_select" name="loan_officer_ids[]" id="inputLoanOfficerId" multiple="multiple" style="width: 100%;">
                                    <option value="77028">ope emma
                                    </option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="box-body">
                        <div class="row">

                            <div class="col-xs-1">
                                <span class="input-group-btn">
                                    <button type="submit" class="btn bg-olive btn-flat">Search!</button>
                                </span>

                                <span class="input-group-btn">
                                    <button type="button" class="btn bg-purple  btn-flat" onClick="parent.location='/borrowers/groups/view_borrowers_groups_branch'">Reset!</button>
                                </span>
                            </div>
                        </div>
                    </div><!-- /.box-body -->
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
                            <a type="button" class="btn btn-default" href="/home/filter_table_columns?filter_type=borrowers_groups">Show/Hide Columns</a>
                        </div>
                    </div> -->
                </div>
            </div>
            <div class="box box-info">
                <div class="row" style="margin-right:0.2%;margin-left:0.2%;margin-top: 1%;">
                    <div class="col-sm-12 table-responsive">
                        <table id="view-borrowers-group" class="table table-condensed table-hover dataTable" style="width: 100%;">
                            <thead>
                                <tr style="background-color: #F9FAFB">
                                    <th class="not-export-col">
                                        View
                                    </th>
                                    <th>
                                        Group Name
                                    </th>
                                    <th>
                                        Borrowers
                                    </th>
                                    <th>
                                        Group Leader
                                    </th>
                                    <th>
                                        Collector
                                    </th>
                                    <th>
                                        Meeting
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

                    var dataTable = $('#view-borrowers-group').DataTable({
                        "dom": '<"pull-left"f>r<"pull-right"l>tip',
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
                            "searchPlaceholder": "Search groups",
                            "emptyTable": "No data found. <a href=\"/borrowers/groups/add_borrowers_group\">Click here to Add Borrowers Group</a>",
                            search: ""
                        },
                        "columnDefs": [{
                                "targets": [0, 2, 3, 6], // column or columns numbers
                                "orderable": false
                            },

                            {
                                className: "text-right",
                                "targets": []
                            }
                        ],
                        "ajax": {
                            url: "<?php echo $url ?>", // json datasource
                            type: "post", // method  , by default get
                            error: function() { // error handling
                                $(".view-borrowers-group-error").html("");
                                $("#view-borrowers-group").append('<tbody class="borrowers-list-error"><tr><th colspan="3">No data found in the server</th></tr></tbody>');
                                $("#view-borrowers-group-processing").css("display", "none");

                            }
                        },
                        stateSave: false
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
    $(function() {
        //Initialize Select2 Elements
        $(".loan_officer_id_select").select2({
            placeholder: "All Loan Officers"

                ,
            allowClear: true
        });

    });
</script>
@endpush