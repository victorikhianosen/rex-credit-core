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
        <h1>Fixed Deposit Report</h1>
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
                <div class="mb-3" style="margin-top:10px;">
                    <button id="export-filtered" class="btn btn-success btn-sm">Export Filtered</button>
                    <a href="{{ route('fixed_deposits.export') }}" class="btn btn-success btn-sm">Export All</a>
                </div>
            </div>

            <table id="customers-table" class="table table-bordered">
                <thead>
                    <tr>
                        <th>Account Name</th>
                        <th>Account No.</th>
                        <th>Branch</th>
                        <th>Amount</th>
                        <th>Tenure (in days)</th>
                        <th>Product</th>
                        <th>Maturation Date</th>
                        <th>Date Initiated</th>
                        <th>APY</th>
                        <th>Interest Payment Type</th>
                        <th>Total Interest Payable</th>
                        <th>Total Interest Payable To Date</th>
                        <th>Total Interest Accrued</th>
                        <th>Account Officer</th>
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
                    data: 'AccountName',
                    name: 'AccountName'
                },
                {
                    data: 'AccountNo',
                    name: 'AccountNo'
                },
                {
                    data: 'Branch',
                    name: 'Branch'
                },
                {
                    data: 'Amount',
                    name: 'Amount'
                },
                {
                    data: 'TenureInDays',
                    name: 'TenureInDays'
                },
                {
                    data: 'Product',
                    name: 'Product'
                },
                {
                    data: 'MaturationDate',
                    name: 'MaturationDate'
                },
                {
                    data: 'DateInitiated',
                    name: 'DateInitiated'
                },
                {
                    data: 'APY',
                    name: 'APY'
                },
                {
                    data: 'InterestPaymentType',
                    name: 'InterestPaymentType'
                },
                {
                    data: 'TotalInterestPayable',
                    name: 'TotalInterestPayable'
                },
                {
                    data: 'TotalInterestPayableToDate',
                    name: 'TotalInterestPayableToDate'
                },
                {
                    data: 'TotalInterestAccrued',
                    name: 'TotalInterestAccrued'
                },
                {
                    data: 'AccountOfficer',
                    name: 'AccountOfficer'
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
                url: "/reports/fixed-deposits/data", // json datasource
                type: "get", // method  , by default get
                data: function(d) {
                    d.start_date = $('#start_date').val();
                    d.end_date = $('#end_date').val();
                }
            },
            stateSave: false,
            buttons: ['copy', 'csv', 'excel', 'pdf', 'print'],
        });



        $('#filter').on('click', function() {
            dataTable.draw();
        });

        $('#reset').on('click', function() {
            $('#start_date').val('');
            $('#end_date').val('');
            dataTable.draw();
        });

        $('#export-filtered').on('click', function() {
            var startDate = $('#start_date').val();
            var endDate = $('#end_date').val();
            var url = "{{ route('fixed_deposits.export') }}";
            if (startDate || endDate) {
                url += '?start_date=' + encodeURIComponent(startDate) + '&end_date=' + encodeURIComponent(endDate);
            }
            window.location.href = url;
        });
    });
</script>
@endpush
