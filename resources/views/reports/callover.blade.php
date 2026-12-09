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
    <!-- Content Header (Page header) -->
    <section class="content-header">
        <h1>Call Over Report</h1>
    </section>

    <!-- Main content -->
    <section class="content">
        <div class="">
            <div class="mb-3">
                <label for="start_date">Start Date:</label>
                <input type="date" id="start_date">
                <label for="end_date">End Date:</label>
                <input type="date" id="end_date">
                <button id="filter" class="btn btn-primary btn-sm">Filter</button>
                <button id="reset" class="btn btn-secondary btn-sm">Reset</button>
            </div>

            <table id="customers-table" class="table table-bordered">
                <thead>
                    <tr>
                        <th>Financial Date</th>
                        <th>Transaction Date</th>
                        <th>Teller</th>
                        <th>Reference No.</th>
                        <th>Account Name</th>
                        <th>Account No.</th>
                        <th>NUBAN</th>
                        <th>Branch</th>
                        <th>Debit</th>
                        <th>Credit</th>
                        <th>Entry Code</th>
                        <th>Instrument No.</th>
                        <th>Client IP Address</th>
                        <th>Narration</th>
                        <th>Approving User</th>
                    </tr>
                </thead>
            </table>

        </div>


    </section>
</div>

@endsection

@push('script')
<script type="text/javascript">
    $(document).ready(function() {

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        var dataTable = $('#customers-table').DataTable({
            "dom": '<"pull-left"f>r<"pull-right"l>tip',
            "order": [0, 'desc'],
            "fixedHeader": {
                "header": true
            },
            "autoWidth": true,
            scrollX: true, // 👈 horizontal scroll
            "lengthMenu": [
                [20, 50, 100, 250, 500, 2500],
                [20, 50, 100, 250, 500, "2500 (Slow)"]
            ],
            "iDisplayLength": 20,
            "processing": true,
            "serverSide": true,
            "language": {
                "searchPlaceholder": "Search borrowers",
                search: ""
            },
            columns: [{
                    data: 'FinancialDate',
                    name: 'FinancialDate'
                },
                {
                    data: 'TransactionDate',
                    name: 'TransactionDate'
                },
                {
                    data: 'Teller',
                    name: 'Teller'
                },
                {
                    data: 'ReferenceNo',
                    name: 'ReferenceNo'
                },
                {
                    data: 'AccountName',
                    name: 'AccountName'
                },
                {
                    data: 'AccountNo',
                    name: 'AccountNo'
                },
                {
                    data: 'NUBAN',
                    name: 'NUBAN'
                },
                {
                    data: 'Branch',
                    name: 'Branch'
                },
                {
                    data: 'Debit',
                    name: 'Debit'
                },
                {
                    data: 'Credit',
                    name: 'Credit'
                },
                {
                    data: 'EntryCode',
                    name: 'EntryCode'
                },
                {
                    data: 'InstrumentNo',
                    name: 'InstrumentNo'
                },
                {
                    data: 'ClientIPAddress',
                    name: 'ClientIPAddress'
                },
                {
                    data: 'Narration',
                    name: 'Narration'
                },
                {
                    data: 'ApprovingUser',
                    name: 'ApprovingUser'
                },
            ],
            columnDefs: [{
                    targets: [0, 6, 7, 8, 9],
                    orderable: false
                },
                {
                    className: "text-right",
                    targets: [6, 7]
                }
            ],
            "ajax": {
                url: "/reports/callover/data", // json datasource
                type: "get", // method  , by default get

            },
            stateSave: false,
            buttons: ['copy', 'csv', 'excel', 'pdf', 'print'],
        });



        // Redraw table when filter changes
        $('#min-date, #max-date').on('change', function() {
            dataTable.draw();
        });
    });
</script>
@endpush