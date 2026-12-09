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
        <h1>Trial Balance</h1>
    </section>

    <!-- Main content -->
    <section class="content">
        <div class="box box-success">
            <form class="form-horizontal" method="get" enctype="multipart/form-data">
                <input type="hidden" name="search" value="1">

                <div class="box-body">
                    <div class="row">
                        <div class="col-xs-11">
                            <input type="text" name="end_date" class="form-control date_select" id="endPicker"
                                placeholder="To Date" value="{{Date('d-m-Y',strtotime(now()))}}" required>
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
                                    onClick="parent.location='/accounting/trial_balance.php'">Reset!</button>
                            </span>
                        </div>
                    </div>
                </div><!-- /.box-body -->
            </form>
        </div>
        <div class="row">
            <div class="col-xs-12">
                <div id="export_button"></div>
            </div>
        </div>
        <div class="box box-info">
            <div class="box-body table-responsive no-padding">
                <div class="col-sm-7">

                    <h3>Trial Balance{{ $endDate ? ' for ' . $endDate : '' }}</h3>
                    <!-- <p>Financial Year from 01/01/2024 to 30/04/2024</p> -->
                    <table id="reports_table" class="table table-bordered table-hover" style="background: #FFF;">
                        <thead>
                            <tr class="bg-gray-light">
                                <th>Code</th>
                                <th>Account</th>
                                <th style="text-align: right;">Debit</th>
                                <th style="text-align: right;">Credit</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php

                            $debit = $credit = $total_debit = $total_credit = 0;

                            @endphp

                            @foreach ($records as $k=>$record)

                            @php
                            $code = $record->code;
                            $name = $record->name;
                            $balance = floatval($record->balance ?? 0);
                            $firstDigit = substr($code, 0, 1);
                            if($balance==0 || trim($balance)=='') continue;

                            if (in_array($firstDigit, ['1', '5'])) {
                            // Assets & Expenses → Debit-natured
                            $debit = $balance > 0 ? abs($balance) : 0;
                            $credit = $balance < 0 ? abs($balance) : 0;
                                $total_debit +=abs($balance);
                                } else {
                                // Liabilities, Equity, Revenue → Credit-natured
                                $debit=$balance> 0 ? abs($balance) : 0;
                                $credit = $balance < 0 ? abs($balance) : 0;
                                    $total_credit +=abs($balance);
                                    }




                                    @endphp

                                    <tr>
                                    <td><a href="/accounting/dea/ledger/account_ledger/view_ledger_for_account?coa_id={{ $record->coa_id ?? null }}" target="_blank">{{ $code }}</a></td>
                                    <td><a href="/accounting/dea/ledger/account_ledger/view_ledger_for_account?coa_id={{ $record->coa_id ?? null }}" target="_blank">{{ $name }}</a></td>
                                    <td style="text-align: right;"><a href="/accounting/dea/ledger/account_ledger/view_ledger_for_account?coa_id={{ $record->coa_id ?? null }}" target="_blank">{{ $debit ? custom_format($debit) : '' }}</a></td>
                                    <td style="text-align: right;"><a href="/accounting/dea/ledger/account_ledger/view_ledger_for_account?coa_id={{ $record->coa_id ?? null }}" target="_blank">{{ $credit ? custom_format($credit) : '' }}</a></td>
                                    </tr>
                                    @endforeach
                        </tbody>

                        <tfoot>
                            <tr>
                                <td></td>
                                <td style="font-weight: 700">Total</td>
                                <td style="text-align: right; font-weight: 700">{{ custom_format($total_debit) }}</td>
                                <td style="text-align: right; font-weight: 700">{{ custom_format($total_credit) }}</td>
                            </tr>
                            <tr>

                                <td>
                                </td>
                                <td colspan="3" style="text-align: center; font-weight: bold; color: {{ abs($total_debit - $total_credit) < 0.15 ? 'green' : 'red' }}">
                                    {{ abs($total_debit - $total_credit) < 0.15 ? 'Trial Balance is Balanced' : 'Trial Balance is NOT Balanced' }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>

                    <br><br>
                </div>
            </div>
        </div>
        <script type="text/javascript" language="javascript">
            $(document).ready(function() {
                var dataTable = $('#reports_table').DataTable({
                    "paging": false,
                    "fixedHeader": {
                        "header": false,
                        "footer": false
                    },
                    "lengthChange": true,
                    "searching": false,
                    "ordering": false,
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
        $(".period_select").select2({
            placeholder: "Compare with Past Periods"


        });

    });
</script>
<script>
    $(function() {
        $('.date_select').datepick({

            defaultDate: new Date(),
            showTrigger: '#calImg',
            yearRange: 'c-20:c+20',
            showTrigger: '#calImg',

            dateFormat: 'dd/mm/yyyy',
            minDate: '01/01/1980'
        });
    });
</script>
@endpush