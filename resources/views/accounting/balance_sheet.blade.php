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
        <h1>Balance Sheet</h1>
    </section>

    <!-- Main content -->
    <section class="content">
        <div class="box box-success">
            <form class="form-horizontal" method="get" enctype="multipart/form-data">
                <input type="hidden" name="search" value="1">
               
                <div class="box-body">
                    <div class="row">
                        <div class="col-xs-5">
                            <input type="text" name="end_date" class="form-control date_select" id="endPicker"
                                placeholder="To Date" value="30/04/2024" required>
                        </div>
                        <div class="col-xs-6">
                            <!-- <select class="form-control" name="balance_sheet_compare_periods"
                                id="inputBalanceSheetComparePeriods" style="width: 100%;">
                                <option value="">Compare with Past Periods</option>
                                <optgroup label="Monthly">
                                    <option value="1_monthly">
                                        1 period
                                    </option>
                                    <option value="2_monthly">
                                        2 periods
                                    </option>
                                    <option value="3_monthly">
                                        3 periods
                                    </option>
                                    <option value="4_monthly">
                                        4 periods
                                    </option>
                                    <option value="5_monthly">
                                        5 periods
                                    </option>
                                    <option value="6_monthly">
                                        6 periods
                                    </option>
                                    <option value="7_monthly">
                                        7 periods
                                    </option>
                                    <option value="8_monthly">
                                        8 periods
                                    </option>
                                    <option value="9_monthly">
                                        9 periods
                                    </option>
                                    <option value="10_monthly">
                                        10 periods
                                    </option>
                                </optgroup>
                                <optgroup label="Yearly">
                                    <option value="1_yearly">
                                        1 period
                                    </option>
                                    <option value="2_yearly">
                                        2 periods
                                    </option>
                                    <option value="3_yearly">
                                        3 periods
                                    </option>
                                    <option value="4_yearly">
                                        4 periods
                                    </option>
                                    <option value="5_yearly">
                                        5 periods
                                    </option>
                                    <option value="6_yearly">
                                        6 periods
                                    </option>
                                    <option value="7_yearly">
                                        7 periods
                                    </option>
                                    <option value="8_yearly">
                                        8 periods
                                    </option>
                                    <option value="9_yearly">
                                        9 periods
                                    </option>
                                    <option value="10_yearly">
                                        10 periods
                                    </option>
                                </optgroup>
                            </select> -->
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
                                    onClick="parent.location='/accounting/balance_sheet.php'">Reset!</button>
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

                    <!-- <table id="reports_table" class="table table-bordered table-hover"> -->
                    @foreach ($groupTotals as $group => $data)
                    <h3 class="mt-4">{{ $group }}</h3>

                    <table class="table table-bordered table-hover">
                        <thead>
                            <tr>
                                <th>GL Code</th>
                                <th>GL Name</th>
                                <th>Balance</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($data['accounts'] as $gl)
                            <tr>
                                <td>
                                    <a href="/accounting/dea/ledger/account_ledger/view_ledger_for_account?coa_id={{ $gl->gl_id }}">
                                        {{ $gl->gl_code }}
                                    </a>
                                </td>
                                <td>
                                    <a href="/accounting/dea/ledger/account_ledger/view_ledger_for_account?coa_id={{ $gl->gl_id }}">
                                        {{ $gl->gl_name }}
                                    </a>
                                </td>
                                <td>{{ $gl->balance < 0 ? "(". number_format(abs($gl->balance), 2,'.',",") .")"  : number_format($gl->balance, 2,'.',",") }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="2" class="text-muted">No accounts in this group</td>
                            </tr>
                            @endforelse
                            <tr class="bg-light">
                                <th>Total {{ $group }}</th>
                                <th>{{ number_format($data['total'], 2,'.',",") }}</th>
                            </tr>
                        </tbody>
                    </table>
                    @endforeach

                    <hr class="my-4">

                    <h4>Balance Check:</h4>
                    <table class="table table-striped table-bordered">
                        <tbody>
                            <tr>
                                <td><strong>Total Assets</strong></td>
                                <td>{{ number_format($assetTotal, 2,'.',",") }}</td>
                            </tr>
                            <tr>
                                <td><strong>Total Liabilities + Capital</strong></td>
                                <td>{{ number_format(($liabilityTotal + $capitalTotal), 2,'.',",") }}</td>
                            </tr>
                            <tr>
                                <td><strong>Is Balanced?</strong></td>
                                <td>
                                    @if ($isBalanced)
                                     Yes
                                    @else
                                    ❌ No

                                    <p class="text-danger">Difference: {{ number_format(abs($assetTotal - ($liabilityTotal + $capitalTotal)), 2,'.',",") }}</p>
                                    @endif
                                </td>
                            </tr>
                        </tbody>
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