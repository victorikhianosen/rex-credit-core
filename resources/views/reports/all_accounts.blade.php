@extends('layouts.admin')

@section('page-title')
{{__('Home Branch')}}
@endsection


@push('page-script')
<link rel="stylesheet" type="text/css" href="/css/jquery.datepick_v2.css">
<script type="text/javascript" src="/include/js/jquery.plugin.js"></script>
<script type="text/javascript" src="/include/js/jquery.datepick.min.js"></script>
<script type="text/javascript" src="/include/js/jquery.numeric.js"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.css" />

<script type="text/javascript" src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
@endpush

@section('content')

<div class="content-wrapper">
    @include('partials.search_bar')
    <!-- Content Header (Page header) -->
    <section class="content-header">
        <h1>All Account Report</h1>
    </section>

    <!-- Main content -->
    <section class="content">
        <div class="">
            <div class="mb-3">
                <label for="end_date">End Date:</label>
                <input type="date" id="end_date">
                <label for="borrower_id">Borrower:</label>
                <select id="borrower_id">
                    <option value="">All</option>
                    @foreach($borrowers as $borrower)
                        @php
                            $displayName = trim(($borrower->business_name ?: '') . ' ' . ($borrower->first_name ?? '') . ' ' . ($borrower->last_name ?? ''));
                            $displayName = preg_replace('/\s+/', ' ', $displayName);
                        @endphp
                        <option value="{{ $borrower->id }}">
                            {{ $borrower->account_number ? $borrower->account_number . ' - ' : '' }}{{ $displayName }}
                        </option>
                    @endforeach
                </select>
                <button id="filter" class="btn btn-primary btn-sm">Filter</button>
                <button id="reset" class="btn btn-secondary btn-sm">Reset</button>
                <a id="download-customers" href="/reports/customer-balances">Download Customers</a>
            </div>
            <div class="mb-3" id="ledger-total-wrap" style="font-weight: 600;">
                Total Ledger Balance:
                <span id="ledger-total" style="margin-left: 6px;">0.00</span>
            </div>

            <table id="customers-table" class="table table-bordered">
                <thead>
                    <tr>
                        <th>Account Name</th>
                        <th>Old Account No.</th>
                        <th>NUBAN</th>
                        <th>Reference No.</th>
                        <th>BVN</th>
                        <th>Product</th>
                        <th>Ledger Bal.</th>
                        <th>Avail. Bal.</th>
                        <th>Linked Savings Bal.</th>
                        <th>Period Net</th>
                        <th>Branch</th>
                        <th>Region</th>
                        <th>Phone No.</th>
                        <th>Status</th>
                        <th>Account Tier Level</th>
                        <th>Date Opened</th>
                        <th>Last Activity Date</th>
                        <th>Gender</th>
                        <th>D.O.B.</th>
                        <th>Address</th>
                        <th>Email Address</th>
                        <th>TIN</th>
                        <th>NIN</th>
                        <th>Account Officer</th>
                        <th>Account Officer Code</th>
                        <th>Group Code</th>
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

        $('#borrower_id').select2({
            placeholder: 'All borrowers',
            allowClear: true,
            width: '220px'
        });

        function updateLedgerTotal(value) {
            var number = parseFloat(value || 0);
            $('#ledger-total').text(number.toLocaleString(undefined, {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }));
        }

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
                    data: 'NUBAN',
                    name: 'NUBAN'
                },
                {
                    data: 'ReferenceNo',
                    name: 'ReferenceNo'
                },
                {
                    data: 'BVN',
                    name: 'BVN'
                },
                {
                    data: 'Product',
                    name: 'Product'
                },
                {
                    data: 'LedgerBal',
                    name: 'LedgerBal'
                },
                {
                    data: 'AvailBal',
                    name: 'AvailBal'
                },
                {
                    data: 'LinkedSavingsBal',
                    name: 'LinkedSavingsBal'
                },
                {
                    data: 'PeriodNet',
                    name: 'PeriodNet'
                },
                {
                    data: 'Branch',
                    name: 'Branch'
                },
                {
                    data: 'Region',
                    name: 'Region'
                },
                {
                    data: 'PhoneNo',
                    name: 'PhoneNo'
                },
                {
                    data: 'Status',
                    name: 'Status'
                },
                {
                    data: 'AccountTierLevel',
                    name: 'AccountTierLevel'
                },
                {
                    data: 'DateOpened',
                    name: 'DateOpened'
                },
                {
                    data: 'LastActivityDate',
                    name: 'LastActivityDate'
                },
                {
                    data: 'Gender',
                    name: 'Gender'
                },
                {
                    data: 'DOB',
                    name: 'DOB'
                },
                {
                    data: 'Address',
                    name: 'Address'
                },
                {
                    data: 'EmailAddress',
                    name: 'EmailAddress'
                },
                {
                    data: 'TIN',
                    name: 'TIN'
                },
                {
                    data: 'NIN',
                    name: 'NIN'
                },
                {
                    data: 'AccountOfficer',
                    name: 'AccountOfficer'
                },
                {
                    data: 'AccountOfficerCode',
                    name: 'AccountOfficerCode'
                },
                {
                    data: 'GroupCode',
                    name: 'GroupCode'
                }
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
                url: "/reports/accounts/data", // json datasource
                type: "get", // method  , by default get
                data: function(d) {
                    d.end_date = $('#end_date').val();
                    d.borrower_id = $('#borrower_id').val();
                },
                dataSrc: function(json) {
                    updateLedgerTotal(json.total_ledger_balance || 0);
                    return json.data;
                }

            },
            stateSave: false,
            buttons: ['copy', 'csv', 'excel', 'pdf', 'print'],
        });



        function updateDownloadLink() {
            var params = new URLSearchParams();
            var endDate = $('#end_date').val();
            var borrowerId = $('#borrower_id').val();

            if (endDate) params.append('end_date', endDate);
            if (borrowerId) params.append('borrower_id', borrowerId);

            var url = '/reports/customer-balances';
            var qs = params.toString();
            $('#download-customers').attr('href', qs ? url + '?' + qs : url);
        }

        updateDownloadLink();

        $('#filter').on('click', function() {
            dataTable.draw();
            updateDownloadLink();
        });

        $('#reset').on('click', function() {
            $('#end_date').val('');
            $('#borrower_id').val('');
            dataTable.draw();
            updateDownloadLink();
        });
    });
</script>
@endpush
