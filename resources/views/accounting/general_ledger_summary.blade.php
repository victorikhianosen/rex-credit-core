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

    <!-- Content Header (Page header) -->
    <section class="content-header">
        <h1>General Ledger Summary</h1>
    </section>


    <section class="content">
        <div class="box box-success">
            <form class="form-horizontal" method="get"
                action="/accounting/dea/ledger/filter_view_general_ledger_summary" enctype="multipart/form-data">
               
                <div class="box-body">
                    <div class="row">
                        <div class="col-xs-6">
                            <script>
                                $(function() {
                                    $("#inputSearchFromDate,#inputSearchToDate").datepick({
                                        onSelect: customRange,
                                        showTrigger: "#calImg",
                                        dateFormat: "dd/mm/yyyy",
                                    });

                                    function customRange(dates) {
                                        if (this.id == "inputSearchFromDate") {
                                            $("#inputSearchToDate").datepick(
                                                "option",
                                                "minDate",
                                                dates[0] || null
                                            );
                                        } else {
                                            $("#inputSearchFromDate").datepick(
                                                "option",
                                                "maxDate",
                                                dates[0] || null
                                            );
                                        }
                                    }
                                });
                            </script>
                            <input type="date" name="from_date" class="form-control" id="inputSearchFromDate1"
                                placeholder="From Date: dd/mm/yyyy" value="{{ $from_date ?? '2024-01-01' }}"
                                onclick="setSens('inputSearchToDate', 'max');" />
                        </div>
                        <div class="col-xs-6">
                            <input type="date" name="to_date" class="form-control" id="inputSearchToDate1"
                                placeholder="To Date: dd/mm/yyyy" value="{{ $from_date ?? '2024-09-01' }}"
                                onclick="setSens('inputSearchFromDate', 'min');" />
                        </div>
                    </div>
                </div>
                <div class="box-body">
                    <div class="row">
                        <div class="col-xs-2">
                            <span class="input-group-btn">
                                <button type="submit" class="btn bg-olive btn-flat">
                                    Search!
                                </button>
                            </span>
                            @if ($filterMode)
                            <span class="input-group-btn">
                                <button type="button" class="btn bg-purple btn-flat"
                                    onClick="parent.location='/accounting/dea/ledger/view_general_ledger_summary'">
                                    Reset!
                                </button>
                            </span>
                            @endif
                        </div>
                    </div>
                </div>
                <!-- /.box-body -->
            </form>
        </div>
        <!-- /.box -->
        <div class="row">
            <div class="col-xs-12" style="margin-bottom: 15px">


                {{-- <a href="{{ route('export.ledger.summary') }}">
                <button>Export</button>
                </a> --}}
                <div id="export_button"></div>
            </div>
        </div>
        <div class="box box-info">
            <div class="box-body table-responsive no-padding">
                <div class="col-sm-9">
                    <table id="reports_table" class="table table-bordered table-hover" style="background: #fff">
                        <thead>
                            <tr class="bg-gray-light">
                                <th>Code</th>
                                <th>Account</th>
                                <th style="text-align: right">Debit</th>
                                <th style="text-align: right">Credit</th>
                                <th style="text-align: right">Balance</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($records as $record)
                            <tr>
                                <td>{{ $record->coa->code ?? 'N/A' }}</td>
                                <td>
                                    <a href="/accounting/dea/ledger/account_ledger/view_ledger_for_account?coa_id={{ $record->coa->id ?? null }}"
                                        target="_blank">{{ $record->coa->name ?? 'N/A' }}</a>
                                </td>
                                <td style="text-align: right">{{ custom_format($record->total_debit) }}</td>
                                <td style="text-align: right">{{ custom_format($record->total_credit) }}</td>
                                <td style="text-align: right">
                                    <a href="/accounting/dea/ledger/account_ledger/view_ledger_for_account?coa_id={{ $record->coa->id ?? null }}"
                                        target="_blank">{{ custom_format(abs($record->total_credit - $record->total_debit)) }}</a>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr style="font-weight: bold">
                                <td colspan="2" style="text-align: right">TOTAL</td>
                                <td style="text-align: right">{{ custom_format($totalDebit) }}</td>
                                <td style="text-align: right">{{ custom_format($totalCredit) }}</td>
                                <td style="text-align: right">
                                    {{ $totalDebit == $totalCredit ? ' Balanced' : '❌ Not Balanced' }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>

                </div>
            </div>
        </div>
        <script type="text/javascript" language="javascript">
            $(document).ready(function() {
                var dataTable = $("#reports_table").DataTable({
                    paging: false,
                    fixedHeader: {
                        header: false,
                        footer: false,
                    },
                    lengthChange: true,
                    searching: false,
                    ordering: false,
                    info: false,
                    autoWidth: true,

                    order: [
                        [0, "asc"]
                    ],
                    drawCallback: function(settings) {
                        $("#reports_table").wrap(
                            "<div class='table-responsive'></div>"
                        );
                    },
                });
                var buttons = new $.fn.dataTable.Buttons(dataTable, {
                        buttons: [{
                            extend: "collection",
                            text: "Export Data",
                            buttons: ["copyHtml5", "excelHtml5", "csvHtml5", "print"],
                        }, ],
                    })
                    .container()
                    .appendTo($("#export_button"));
            });
        </script>
        <script>
            $("#pre_loader").hide();
        </script>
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
    $("#remove").click(function(e) {
        e.preventDefault();
        $(
            ".numeric,.positive,.positive-integer,.decimal-2-places,.decimal-4-places"
        ).removeNumeric();
    });
</script>
@endpush