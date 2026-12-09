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
<div class="content-wrapper">
    @include('partials.search_bar')

    <section class="content-header">
        <h1>End Of Day Transactions</h1>
    </section>

    <section class="content">
        <div class="box">
            <div class="box-body">
                <div class="row" style="margin-bottom: 10px;">
                    <div class="col-sm-3">
                        <label for="financial_date">Financial Date</label>
                        <input type="date" id="financial_date" class="form-control" value="{{ $financialDate }}">
                    </div>
                    <div class="col-sm-9" style="padding-top: 25px;">
                        <button id="filter" class="btn btn-primary btn-sm">Filter</button>
                        <button id="reset" class="btn btn-default btn-sm">Reset</button>
                        <a id="exportCsv" class="btn btn-success btn-sm" href="{{ route('reports.end_of_day_transactions.csv', ['financial_date' => $financialDate]) }}">Export CSV</a>
                    </div>
                </div>

                <table id="eod-transactions-table" class="table table-bordered table-condensed table-hover">
                    <thead>
                        <tr>
                            <th>Financial Date</th>
                            <th>Transaction Date</th>
                            <th>Account No.</th>
                            <th>Branch</th>
                            <th>Transaction Reference</th>
                            <th>Debit</th>
                            <th>Credit</th>
                            <th>Narration</th>
                            <th>Entry Code</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </section>
</div>
@endsection

@push('script')
<script type="text/javascript">
    $(document).ready(function() {
        function getFinancialDate() {
            return $('#financial_date').val();
        }

        function refreshExportLink() {
            const fd = encodeURIComponent(getFinancialDate() || '');
            $('#exportCsv').attr('href', '/reports/end_of_day_transactions/export-csv?financial_date=' + fd);
        }

        const dataTable = $('#eod-transactions-table').DataTable({
            dom: '<"pull-left"f>r<"pull-right"l>tip',
            order: [1, 'asc'],
            autoWidth: true,
            scrollX: true,
            lengthMenu: [
                [20, 50, 100, 250, 500],
                [20, 50, 100, 250, 500]
            ],
            iDisplayLength: 20,
            processing: true,
            serverSide: true,
            ajax: {
                url: '/reports/end_of_day_transactions/data',
                type: 'get',
                data: function(d) {
                    d.financial_date = getFinancialDate();
                }
            },
            columns: [
                { data: 'FinancialDate', name: 'FinancialDate' },
                { data: 'TransactionDate', name: 'TransactionDate' },
                { data: 'AccountNo', name: 'AccountNo' },
                { data: 'Branch', name: 'Branch' },
                { data: 'TransactionReference', name: 'TransactionReference' },
                { data: 'Debit', name: 'Debit' },
                { data: 'Credit', name: 'Credit' },
                { data: 'Narration', name: 'Narration' },
                { data: 'EntryCode', name: 'EntryCode' }
            ],
            columnDefs: [
                { className: 'text-right', targets: [5, 6] }
            ]
        });

        $('#filter').on('click', function() {
            refreshExportLink();
            dataTable.draw();
        });

        $('#reset').on('click', function() {
            const today = '{{ $financialDate }}';
            $('#financial_date').val(today);
            refreshExportLink();
            dataTable.draw();
        });

        $('#financial_date').on('change', refreshExportLink);
        refreshExportLink();
    });
</script>
@endpush

