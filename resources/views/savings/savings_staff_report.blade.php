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
        <section class="content-header">
            <h1>Staff Transactions Report</h1>
        </section>

        <!-- Main content -->
        <section class="content">
            <div class="box box-success">
                <div class="box-header with-border">
                    <h3 class="box-title">Date Range</h3>
                </div>
                <form class="form-horizontal" method="get" enctype="multipart/form-data"
                    action="/savings/savings_staff_report_filter">

                    @csrf
                    <input type="hidden" name="search" value="1">
                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-3">
                                <small>From Date</small>
                                <input type="date" name="start_date" class="form-control" id="startPicker_"
                                    placeholder="From Date" value={{ $start_date ?? '29/04/2019' }} required>
                            </div>
                            <div class="col-xs-2">
                                <div class="bootstrap-timepicker">
                                    <small>From Time</small>
                                    <input type="time" name="start_time" class="form-control timepicker_"
                                        value={{ $start_time ?? '00:00' }}>
                                </div>
                            </div>
                            <div class="col-xs-1 text-center" style="padding-top: 25px;">
                                till
                            </div>
                            <div class="col-xs-3">
                                <small>To Date</small>
                                <input type="date" name="end_date" class="form-control" id="endPicker_"
                                    placeholder="To Date" value={{ $end_date ?? '29/04/2024' }} required>
                            </div>
                            <div class="col-xs-2">
                                <div class="bootstrap-timepicker">
                                    <small>To Time</small>
                                    <input type="time" name="end_time" class="form-control timepicker_"
                                        value="{{ $end_time ?? '23:59' }}">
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
                                    <button type="button" class="btn bg-purple  btn-flat pull-right"
                                        onClick="parent.location='/savings/savings_staff_report'">Reset!</button>
                                </span>
                            </div>
                        </div>
                    </div><!-- /.box-body -->
                </form>
            </div><!-- /.box -->
            <div class="row row-grid">
                <div id="pre_loader">
                    <div class="loader"></div>
                    <div style="text-align:center; font-weight:bold;font-style:italic;">Loading Savings Staff Report.
                        Please wait...</div>
                </div>
            </div>
            <div class="well">Staff who have entered transactions between <b>Mon 29th Apr 19, 12:00am - Mon 29th Apr 24,
                    11:59pm</b> are shown below. You can edit the dates above.</div>
            <div class="row">
                <div class="col-xs-12">
                    <div id="export_button"></div>
                </div>
            </div>
            <div class="box">
                <div class="box-body">

                    <table id="reports_table" class="table table-bordered table-condensed  table-hover">
                        <thead>
                            <tr style="background-color: #F0FF4D">
                                <th>
                                    <b>Staff</b>
                                </th>
                                <th style="text-align:right;">
                                    <b>Deposits</b>
                                </th>
                                <th style="text-align:right;">
                                    <b>Transfer In</b>
                                </th>
                                <th style="text-align:right;">
                                    <b>Withdrawals</b>
                                </th>
                                <th style="text-align:right;">
                                    <b>Fees</b>
                                </th>
                                <th style="text-align:right;">
                                    <b>Interest</b>
                                </th>
                                <th style="text-align:right;">
                                    <b>Dividends</b>
                                </th>
                                <th style="text-align:right;">
                                    <b>Transfer Out</b>
                                </th>
                                <th style="text-align:right;">
                                    <b>Commissions</b>
                                </th>
                                <th style="text-align:right;">
                                    <b>Balance</b>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($records as $record)
                                <tr>
                                    <td class="text-bold">
                                        {{ $record->name() }}
                                    </td>
                                    <td style="text-align:right">
                                        {{ $record->savings->deposits }}
                                    </td>
                                    <td style="text-align:right">
                                        {{ $record->savings->transfer_in }}
                                    </td>
                                    <td style="text-align:right">
                                        {{ $record->savings->withdrawal }}
                                    </td>
                                    <td style="text-align:right">
                                        {{ $record->savings->fees }}
                                    </td>
                                    <td style="text-align:right">
                                        {{ $record->savings->interest }}
                                    </td>
                                    <td style="text-align:right">
                                        {{ $record->savings->dividends }}
                                    </td>
                                    <td style="text-align:right">
                                        {{ $record->savings->transfer_out }}
                                    </td>
                                    <td style="text-align:right">
                                        {{ $record->savings->commissions }}
                                    </td>
                                    <td style="text-align:right">
                                        {{ $record->savings->available_balance }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="success">
                                <td class="text-bold">Total</td>
                                <td style="text-align:right">
                                    {{ $totalDeposits }}
                                </td>
                                <td style="text-align:right">
                                    {{ $totalTransferIn }}
                                </td>
                                <td style="text-align:right">
                                    {{ $totalWithdrawal }}
                                </td>
                                <td style="text-align:right">
                                    {{ $totalFees }}
                                </td>
                                <td style="text-align:right">
                                    {{ $totalInterest }}
                                </td>
                                <td style="text-align:right">
                                    {{ $totalDividends }}
                                </td>
                                <td style="text-align:right">
                                    {{ $totalTransferOut }}
                                </td>
                                <td style="text-align:right">
                                    {{ $totalCommissions }}
                                </td>
                                <td style="text-align:right">
                                    {{ $totalAvailableBalance }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                    <p>To view transactions for a staff member, visit <b><a
                                href="/savings_transactions/view_savings_transactions_branch">View
                                Savings Transactions</a></b> (left menu). On top of the page, click on <b>Advanced Search:
                            Click here to Show</b>. Select the <b>From Date and To Date</b> and the staff member in <b>All
                            Staff</b> and click <b>Search</b>.

                        <script type="text/javascript" language="javascript">
                            $(document).ready(function() {
                                var dataTable = $('#reports_table').DataTable({
                                    "paging": false,
                                    "fixedHeader": {
                                        "header": false,
                                        "footer": false
                                    },
                                    "lengthChange": true,
                                    "searching": true,
                                    "ordering": true,
                                    "info": false,
                                    "autoWidth": true,


                                    "order": [
                                        [0, "asc"]
                                    ],
                                    "drawCallback": function(settings) {
                                        $("#reports_table").wrap("<div class='table-responsive'></div>");
                                    }
                                });
                                var buttons = new $.fn.dataTable.Buttons(dataTable, {
                                    "buttons": [{
                                        extend: 'collection',
                                        text: 'Export Data',
                                        buttons: [
                                            'copyHtml5',
                                            'excelHtml5',
                                            'csvHtml5',
                                            'print'
                                        ]
                                    }]
                                }).container().appendTo($('#export_button'));

                            });
                        </script>
                </div>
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
    <script src="/plugins/timepicker/bootstrap-timepicker.min.js"></script>
    <script>
        $(function() {
            $('.timepicker').timepicker({
                showInputs: false
            })
        })
    </script>
@endpush
