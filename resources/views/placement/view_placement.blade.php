@extends('layouts.admin')

@section('page-title')
    {{ __('Home Branch') }}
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
        <section class="content-header" style="display: flex; justify-content: space-between; align-items: center;">
            <h1>View Placement
                <!-- <small><a href="/support/solutions/articles/17000015986--view-expenses" target="_blank">Help</a></small> -->
            </h1>
            <div>
                <a href="/placement/add" class="btn btn-primary btn-flat">
                    <i class="fa fa-plus"></i> Add Placement
                </a>
            </div>
        </section>

        <!-- Main content -->
        <section class="content">
            <div class="box box-success">
                <div class="box-header with-border">
                    <h3 class="box-title">Filter Placement Deposits</h3>
                </div>
                <form action="/placement/view_all" class="form-horizontal" method="get" enctype="multipart/form-data">
                    <input type="hidden" name="search_placement" value="1">
                    <!-- <div class="box-body">
                                                                          <div class="row">
                                                                            <div class="col-xs-12">
                                                                              <select class="form-control deposit_type_select" name="deposit_type_id[]" id="inputDepositTypeId" multiple="multiple" style="width: 100%;">
                                                                                <option value="1">Short-Term</option>
                                                                                <option value="2">Medium-Term</option>
                                                                                <option value="3">Long-Term</option>
                                                                              </select>
                                                                            </div>
                                                                          </div>
                                                                        </div> -->
                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-6">
                                <input type="text" name="search_from_date" class="form-control" id="inputSearchFromDate"
                                    placeholder="From Date: dd/mm/yyyy" value="">
                            </div>
                            <div class="col-xs-6">
                                <input type="text" name="search_to_date" class="form-control" id="inputSearchToDate"
                                    placeholder="To Date: dd/mm/yyyy" value="">
                            </div>
                        </div>
                    </div>
                    <!-- <div class="box-body">
                                                                          <div class="row">
                                                                            <div class="col-xs-12"><b>Bank Accounts:</b><br>
                                                                              <select class="form-control bank_account_select" name="search_bank_account[]" id="inputSearchBankAccount" multiple="multiple" style="width: 100%;">
                                                                                <option value="">Select Bank Account</option>
                                                                                <option value="101">Main Account</option>
                                                                                <option value="102">Savings Account</option>
                                                                              </select>
                                                                            </div>
                                                                          </div>
                                                                        </div> -->
                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-2">
                                <button type="submit" class="btn bg-olive btn-flat">Search!</button>
                                <button type="button" class="btn bg-purple btn-flat"
                                    onClick="parent.location=''">Reset!</button>
                            </div>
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
                                                                            <a type="button" class="btn btn-default margin-right" href="/datatable_download/download_data?step=1&filter_type=expenses_branch">Export Data for all pages</a><a type="button" class="btn btn-default" href="/home/filter_table_columns?filter_type=expenses">Show/Hide Columns</a>
                                                                          </div>
                                                                        </div> -->
                </div>
            </div>
            <div class="box box-info">
                <div class="row" style="margin-right:0.2%;margin-left:0.2%;margin-top: 1%;">
                    <div class="col-sm-12 table-responsive">
                        <table class="table table-condensed table-hover dataTable" style="width: 100%;">
                            <thead>
                                <tr style="background-color: #F9FAFB">
                                    <th>Action</th>
                                    <th>Account No</th>
                                    <th>Start Date</th>
                                    <th>Description</th>
                                    <th class="text-right">Amount</th>
                                    <th>Interest Rate</th>
                                    <th>Maturity Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($placement as $deposit)
                                    <tr>
                                        <td>
                                            <a href="{{ route('placement.show', $deposit->id) }}"
                                                class="btn btn-default btn-xs">View</a>
                                            @if ($deposit->status === 'active')
                                                <a href="{{ route('placement.edit', $deposit->id) }}"
                                                    class="btn btn-default btn-xs">Edit</a>
                                            @endif
                                        </td>
                                        <td>{{ $deposit->fd_account_no ?? '-' }}</td>
                                        <td>{{ \Carbon\Carbon::parse($deposit->start_date)->format('d/m/Y') }}</td>
                                        <td>
                                            <a
                                                href="{{ route('placement.show', $deposit->id) }}">{{ $deposit->deposit_description ?? 'Placement' }}</a>
                                        </td>
                                        <td class="text-right">{{ number_format($deposit->amount, 2) }}</td>
                                        <td>{{ $deposit->interest_rate }}%</td>
                                        <td>{{ \Carbon\Carbon::parse($deposit->maturity_date)->format('d/m/Y') }}</td>
                                        <td>
                                            <span
                                                class="label
                                                @if ($deposit->status == 'active') label-success
                                                @elseif($deposit->status == 'matured') label-info
                                                @elseif($deposit->status == 'terminated') label-danger
                                                @else label-warning @endif">
                                                {{ ucfirst($deposit->status) }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        {{ $placement->links() }}
                    </div>
                </div>
            </div>

            <script type="text/javascript" language="javascript">
                $(document).ready(function() {

                    // var dataTable = $('#view-expenses').DataTable({
                    //   "dom": '<"pull-left"f>r<"pull-right"l>tip',
                    //   "order": [0, 'desc'],
                    //   "fixedHeader": {
                    //     "header": true
                    //   },
                    //   "autoWidth": true,
                    //   "lengthMenu": [
                    //     [20, 50, 100, 250, 500, 2500],
                    //     [20, 50, 100, 250, 500, "2500 (Slow)"]
                    //   ],
                    //   "iDisplayLength": 20,
                    //   "processing": true,
                    //   "serverSide": true,
                    //   "language": {
                    //     "processing": "<img src='/images/ajax-loader.gif'> Processing..",
                    //     "searchPlaceholder": "Search records",
                    //     "emptyTable": "No data found",
                    //     search: ""
                    //   },
                    //   "columnDefs": [{
                    //       "targets": [0, 5, 6], // column or columns numbers
                    //       "orderable": false
                    //     },

                    //     {
                    //       className: "text-right",
                    //       "targets": [3]
                    //     }
                    //   ],
                    //   "ajax": {
                    //     url: "/expenses/process_expenses?page_current=view_expenses_branch", // json datasource
                    //     type: "post", // method  , by default get
                    //     error: function() { // error handling
                    //       $(".view-expenses-error").html("");
                    //       $("#view-expenses").append('<tbody class="borrowers-list-error"><tr><th colspan="3">No data found in the server</th></tr></tbody>');
                    //       $("#view-expenses-processing").css("display", "none");

                    //     }
                    //   },
                    //   stateSave: false,
                    //   "footerCallback": function(row, data, start, end, display) {
                    //     var api = this.api(),
                    //       data;
                    //     var sumVal = function(nStr, inD, outD, sep) {
                    //       nStr += '';
                    //       var dpos = nStr.indexOf(inD);
                    //       var nStrEnd = '';
                    //       if (dpos != -1) {
                    //         nStrEnd = outD + nStr.substring(dpos + 1, nStr.length);
                    //         nStr = nStr.substring(0, dpos);
                    //       }
                    //       var rgx = /(\d+)(\d{3})/;
                    //       while (rgx.test(nStr)) {
                    //         nStr = nStr.replace(rgx, '$1' + sep + '$2');
                    //       }
                    //       return nStr + nStrEnd;
                    //     };
                    //     // Remove the formatting to get integer data for summation
                    //     var intVal = function(i) {
                    //       if (typeof i === 'string') {
                    //         i = i.replace(/[\$,]|<(\w+)\b[^<>]*>[\s\S]*?<\/\1>|<br\s*[\/]?>/g, '');
                    //         i = i.replace(/[\$.]|<(\w+)\b[^<>]*>[\s\S]*?<\/\1>|<br\s*[\/]?>/g, '.');
                    //         i = i * 1;

                    //         return i;
                    //       } else if (typeof i === 'number') {

                    //         return i;
                    //       } else {
                    //         return 0;
                    //       }
                    //     };
                    //     // Total over this page
                    //     pageTotal3 = api
                    //       .column(3, {
                    //         page: 'current'
                    //       })
                    //       .data()
                    //       .reduce(function(a, b) {
                    //         return intVal(a) + intVal(b);
                    //       }, 0);

                    //     // Update footer
                    //     var ss = '' + pageTotal3.toFixed(2).toString() + '';
                    //     ss = sumVal(ss, ".", ".", ",");
                    //     $(api.column(3).footer()).html(ss + '');
                    //   }
                    // });

                    // var buttons = new $.fn.dataTable.Buttons(dataTable, {
                    //   buttons: [{
                    //     extend: 'collection',
                    //     text: 'Export Data for this page',
                    //     buttons: [{
                    //         text: 'Print',
                    //         extend: 'print',
                    //         exportOptions: {
                    //           columns: ':visible:not(.not-export-col)'
                    //         },
                    //         footer: true
                    //       },
                    //       {
                    //         text: 'Copy',
                    //         extend: 'copyHtml5',
                    //         exportOptions: {
                    //           columns: ':visible:not(.not-export-col)'
                    //         },
                    //         footer: true
                    //       },
                    //       {
                    //         text: 'Excel',
                    //         extend: 'excelHtml5',
                    //         exportOptions: {
                    //           columns: ':visible:not(.not-export-col)'
                    //         },
                    //         footer: true
                    //       },
                    //       {
                    //         text: 'CSV',
                    //         extend: 'csvHtml5',
                    //         exportOptions: {
                    //           columns: ':visible:not(.not-export-col)'
                    //         },
                    //         footer: true
                    //       }
                    //     ]
                    //   }]
                    // }).container().appendTo($('#export_button'));
                });
            </script>

            <script>
                // $("#pre_loader").hide();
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
            $(".expense_type_id_select").select2({
                placeholder: "All Types"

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
