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
    <div class="content-wrapper">

         @include('partials.search_bar')
        <!-- Content Header (Page header) -->
        <section class="content-header">
            <h1>Cash Safe Management</h1>
        </section>

        <!-- Main content -->
        <section class="content">
            <div class="well">Often cooperatives that accept savings accounts have cash safes for storage of notes
                and coins. These are given to the tellers for daily use. Below you can add cash safes, and vaults.
                Then you can add tellers(from registered staff) who will disburse that cash to people visiting the
                branch. This will help keep a track of how much balance is remaining with tellers at end of day.
            </div>
            <div class="box box-success">
                <div class="box-header with-border">
                    <h3 class="box-title">Date Range</h3>
                </div>
                <form class="form-horizontal" method="get" action="/savings/cash_source/cash_source_filter"
                    enctype="multipart/form-data">

                    @csrf
                    <input type="hidden" name="search" value="1">
                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-3">
                                <small>From Date</small>
                                <input type="date" name="start_date" class="form-control" id="startPicker_"
                                    placeholder="From Date" value="{{ $start_date }}" required>
                            </div>
                            <div class="col-xs-2">
                                <div class="bootstrap-timepicker">
                                    <small>From Time</small>
                                    <input type="time" name="start_time" class="form-control timepicker_"
                                        value={{ $start_time ?? '12:00 AM' }}>
                                </div>
                            </div>
                            <div class="col-xs-1 text-center" style="padding-top: 25px;">
                                till
                            </div>
                            <div class="col-xs-3">
                                <small>To Date</small>
                                <input type="date" name="end_date" class="form-control" id="endPicker_"
                                    placeholder="To Date" value="{{ $end_date }}" required>
                            </div>
                            <div class="col-xs-2">
                                <div class="bootstrap-timepicker">
                                    <small>To Time</small>
                                    <input type="time" name="end_time" class="form-control timepicker_"
                                        value={{ $end_time ?? '11:59 PM' }}>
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
                                        onClick="parent.location='/savings/cash_source/view_cash_sources'">Reset!</button>
                                </span>
                            </div>
                        </div>
                    </div><!-- /.box-body -->
                </form>
            </div><!-- /.box -->
            <div class="panel panel-default">
                <div class="panel-body bg-gray text-bold">SOURCES:</div>
            </div>
            <div class="btn-group-horizontal">
                <a type="button" class="btn bg-olive" href="/savings/cash_source/add_cash_source">Add Cash Source/Cash
                    Safe/Vault</a>
            </div><br>
            <div class="panel panel-default">
                <div class="panel-body bg-gray text-bold">TELLERS:</div>
            </div>
            <div class="btn-group-horizontal">
                <a type="button" class="btn bg-olive"
                    href="/savings/cash_source/add_teller">Add Teller</a>
            </div><br>
            <div class="panel panel-default">
                <div class="panel-body bg-gray text-bold">TRANSACTIONS:</div>
            </div>
            <div class="btn-group-horizontal">
                <a type="button" class="btn bg-olive" href="/savings/cash_source/transfer_cash">Transfer Cash</a>
            </div><br>
            <div class="row">
                <div class="col-xs-12">
                    <div class="pull-left">
                        <div id="export_button">
                        </div>
                    </div>
                </div>
            </div>
            <div class="box box-info">
                <div class="box-body">
                    <div class="col-sm-12 table-responsive">
                        <table id="view-transactions" class="table table-bordered table-condensed table-hover dataTable"
                            style="width: 100%;">
                            <thead>
                                <tr style="background-color: #F0FF4D">
                                    <th><b>Date</b></th>
                                    <th><b>From</b></th>
                                    <th><b>To</b></th>
                                    <th><b>Notes Transferred</b></th>
                                    <th><b>Coins Transferred</b></th>
                                    <th><b>Description</b></th>
                                    <th><b>Staff</b></th>
                                    <th class="text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if (count($records) < 1)
                                    <tr>
                                        <td colspan="12" style="text-align:center;">
                                            <div class="bg-gray"
                                                style="height: 100px; align-items: center; justify-content: center; display: flex">
                                                <p class="text-center">No entries found</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endif
                                @foreach ($records as $txn)
                                    <tr>
                                        <td>
                                            {{ $txn->transaction_date }}
                                        </td>
                                        <td>
                                            {{ $txn->to_source->name }}
                                        </td>
                                        <td>
                                            {{ $txn->from_source->name }}
                                        </td>
                                        <td>
                                            {{ $txn->transferred_notes }}
                                        </td>
                                        <td>
                                            {{ $txn->transferred_coins }}
                                        </td>
                                        <td>
                                            {{ $txn->description }}
                                        </td>
                                        <td>
                                            staff here
                                        </td>
                                        <td class="text-right">
                                            ...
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
                </div>
                <div class="px-15">
                    {{ $records->links() }}
                </div>
            </div>


        </section>

    </div>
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
