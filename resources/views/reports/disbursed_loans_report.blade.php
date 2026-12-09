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
        <h1>Disbursed Loans Report</h1>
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
                        <th>Customer ID</th>
                        <th>Customer Name</th>
                        <th>Group Name</th>
                        <th>Account No.</th>
                        <th>Address</th>
                        <th>Branch</th>
                        <th>Gender</th>
                        <th>Phone No.</th>
                        <th>MDAs</th>
                        <th>Loan Amount</th>
                        <th>Principal Bal.</th>
                        <th>Disbursement Date</th>
                        <th>Maturation Date</th>
                        <th>Effective Date</th>
                        <th>Moratarium (day)</th>
                        <th>Restructured Disbursement Date</th>
                        <th>Restructured Maturation Date</th>
                        <th>Product</th>
                        <th>Linked Account Number</th>
                        <th>Linked Account Name</th>
                        <th>BVN</th>
                        <th>Interest Rate</th>
                        <th>Prin. Repay.</th>
                        <th>Int. Repay.</th>
                        <th>Account Officer</th>
                        <th>Guarantor 1</th>
                        <th>Guarantor 2</th>
                        <th>Has Previously Taken Loan</th>
                        <th>Security Deposit</th>
                        <th>IPPIS</th>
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
                    data: 'CustomerID',
                    name: 'borrowers.id'
                },
                {
                    data: 'CustomerName',
                    name: 'CustomerName'
                },
                {
                    data: 'GroupName',
                    name: 'borrowers.group_name'
                },
                {
                    data: 'AccountNo',
                    name: 'loans.loan_account_number'
                },
                {
                    data: 'Address',
                    name: 'borrowers.address'
                },
                {
                    data: 'Branch',
                    name: 'branches.name'
                },
                {
                    data: 'Gender',
                    name: 'borrowers.gender'
                },
                {
                    data: 'PhoneNo',
                    name: 'borrowers.phone'
                },
                {
                    data: 'MinistriesDepartmentsAgencies',
                    name: 'borrowers.mda'
                },
                {
                    data: 'LoanAmount',
                    name: 'loans.loan_amount'
                },
                {
                    data: 'PrincipalBal',
                    name: 'loans.principal_balance'
                },
                {
                    data: 'DisbursementDate',
                    name: 'loans.loan_release_date'
                },
                {
                    data: 'MaturationDate',
                    name: 'loans.maturity_date'
                },
                {
                    data: 'EffectiveDate',
                    name: 'loans.interest_start_date'
                },
                {
                    data: 'Moratarium',
                    name: 'loans.loan_duration'
                },
                {
                    data: 'RestructuredDisbursementDate',
                    name: 'loans.restructured_release_date'
                },
                {
                    data: 'RestructuredMaturationDate',
                    name: 'loans.restructured_maturity_date'
                },
                {
                    data: 'Product',
                    name: 'loan_products.name'
                },
                {
                    data: 'LinkedAccountNumber',
                    name: 'savings.account_number'
                },
                {
                    data: 'LinkedAccountName',
                    name: 'LinkedAccountName'
                },
                {
                    data: 'BVN',
                    name: 'borrowers.bvn'
                },
                {
                    data: 'InterestRate',
                    name: 'loans.loan_interest_rate'
                },
                {
                    data: 'PrinRepay',
                    name: 'loans.loan_amount'
                },
                {
                    data: 'IntRepay',
                    name: 'loans.interest_amount'
                },
                {
                    data: 'AccountOfficer',
                    name: 'loans.loan_officer_id'
                },
                {
                    data: 'Guarantor1',
                    name: 'borrowers.guarantor1'
                },
                {
                    data: 'Guarantor2',
                    name: 'borrowers.guarantor2'
                },
                {
                    data: 'HasPreviouslyTakenLoan',
                    name: 'borrowers.has_previous_loan'
                },
                {
                    data: 'SecurityDeposit',
                    name: 'borrowers.security_deposit'
                },
                {
                    data: 'IPPIS',
                    name: 'borrowers.ippis'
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
                url: "/reports/disbursed_loans_report/data", // json datasource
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