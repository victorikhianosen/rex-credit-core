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
        <h1>PAR Report</h1>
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
                <div class="mb-3">
                    <button id="export-par" class="btn btn-success btn-sm">Export PAR Report</button>
                </div>
            </div>

            <table id="customers-table" class="table table-bordered">
                <thead>
                    <tr>
                        <th>S/N</th>
                        <th>Account No.</th>
                        <th>Account Officer</th>
                        <th>Customer Name</th>
                        <th>Gender</th>
                        <th>Branch</th>
                        <th>Disbursement Date</th>
                        <th>Maturation Date</th>
                        <th>Economic Sector</th>
                        <th>Product</th>
                        <th>Linked Account No.</th>
                        <th>Customer Account Bal.</th>
                        <th>Loan Amount</th>
                        <th>Principal Bal.</th>
                        <th>Total Outst. Prin.</th>
                        <th>Past Due Prin.</th>
                        <th>Past Due Interest</th>
                        <th>Loan Arrears</th>
                        <th>Unpaid Loan Fees</th>
                        <th>Total Outstanding Amount</th>

                        <th>Paid Principal</th>
                        <th>Paid Interest</th>
                        <th>Due Interest</th>
                        <th>Due Principal</th>
                        <th>Interest Receivable</th>

                        <th>Days OverDue</th>
                        <th>Past Due Date</th>
                        <th>Provision Status</th>
                        <th>Status</th>
                        <th>Expected Credit Loss Stages</th>
                        <th>Lending Model</th>
                        <th>Last Repayment Date</th>
                        <th>Last Payment Date</th>
                        <th>Last Payment Amount</th>
                        <th>Repayment Mode</th>
                        <th>Next Repayment Date</th>
                        <th>NUBAN</th>
                        <th>BVN</th>
                        <th>Branch Code</th>
                        <th>Region</th>
                        <th>Ministries, Departments and Agencies</th>
                        <th>Collateral</th>
                        <th>Collateral Value</th>
                        <th>Guarantor 1</th>
                        <th>Guarantor 2</th>
                        <th>Guarantor 1 Name</th>
                        <th>Guarantor 2 Name</th>
                        <th>Guarantor 1 Phone</th>
                        <th>Guarantor 2 Phone</th>
                        <th>Guarantor 1 Address</th>
                        <th>Guarantor 2 Address</th>
                        <th>% of Guarantor 1 Exposure</th>
                        <th>% of Guarantor 2 Exposure</th>
                        <th>Value of Guarantor 1 Exposure</th>
                        <th>Value of Guarantor 2 Exposure</th>
                        <th>Tax ID No</th>
                        <th>Restructured Loan Maturity Date</th>
                        <th>Refinanced Loan Maturity Date</th>
                        <th>IPPIS</th>
                        <th>Is Restructured</th>
                        <th>Is Refinanced</th>
                        <th>Phone No.</th>
                        <th>Address</th>
                        <th>Group Name</th>
                        <th>Association ID</th>
                        <th>Association Name</th>
                        <th>Tenure</th>
                        <th>Refinanced Tenure</th>
                        <th>Restructured Tenure</th>
                        <th>Interest Rate</th>
                    </tr>
                </thead>
            </table>

        </div>


    </section>
</div>

@endsection

@push('script')
<script>
    document.getElementById('export-par').addEventListener('click', function() {
        const btn = this;
        btn.disabled = true;
        btn.innerText = 'Exporting...';

        // Get current filter values
        const start_date = document.getElementById('start_date').value;
        const end_date = document.getElementById('end_date').value;

        // Send filters via query parameters
        const url = `/export/par_report?start_date=${start_date}&end_date=${end_date}`;

        fetch(url)
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    window.location.href = data.download_url;
                } else {
                    alert('Export failed.');
                }
            })
            .catch(() => alert('Error exporting file.'))
            .finally(() => {
                btn.disabled = false;
                btn.innerText = 'Export PAR Report';
            });
    });
</script>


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
                    data: 'SN',
                    name: 'loans.id'
                },
                {
                    data: 'AccountNo',
                    name: 'loans.loan_account_number'
                },
                {
                    data: 'AccountOfficer',
                    name: 'staffs.first_name'
                },
                {
                    data: 'CustomerName',
                    name: 'borrowers.first_name'
                },
                {
                    data: 'gender',
                    name: 'borrowers.gender'
                },
                {
                    data: 'Branch',
                    name: 'branches.branch_name'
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
                    data: 'EconomicSector',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'Product',
                    name: 'loan_products.loan_product_name'
                },
                {
                    data: 'LinkedAccountNo',
                    name: 'savings.account_number'
                },
                {
                    data: 'CustomerAccountBal',
                    name: 'savings.ledger_balance'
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
                    data: 'TotalOutstandingPrincipal',
                    name: 'loans.total_outstanding_principal'
                },
                {
                    data: 'past_due_principal',
                    name: 'loans.past_due_principal'
                },
                {
                    data: 'past_due_interest',
                    name: 'loans.past_due_interest'
                },
                {
                    data: 'LoanArrears',
                    name: 'loans.past_due'
                },
                {
                    data: 'fees_amount',
                    name: 'loans.fees_amount'
                },
                {
                    data: 'TotalOutstandingAmount',
                    name: 'loans.total_outstanding_amount'
                },

                {
                    data: 'PaidPrincipal',
                    name: 'loans.paid_principal'
                },
                {
                    data: 'PaidInterest',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'DueInterest',
                    name: 'loans.due_interest'
                },
                {
                    data: 'DuePrincipal',
                    name: 'loans.due_principal'
                },
                {
                    data: 'InterestReceivable',
                    name: 'loans.accrued_interest'
                },

                {
                    data: 'DaysOverDue',
                    name: 'loans.days_past_due'
                },
                {
                    data: 'PastDueDate',
                    name: 'loans.past_due_date'
                },
                {
                    data: 'ProvisionStatus',
                    name: 'loans.provision_status'
                },
                {
                    data: 'Status',
                    name: 'loans.loan_status_name'
                },
                {
                    data: 'loan_status',
                    name: 'loans.loan_status'
                },
                {
                    data: 'LendingModel',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'LastRepaymentDate',
                    name: 'loans.last_repayment'
                },
                {
                    data: 'LastPaymentDate',
                    name: 'loans.updated_at'
                },
                {
                    data: 'LastPaymentAmount',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'RepaymentMode',
                    name: 'loans.repayment_cycle'
                },
                {
                    data: 'NextRepaymentDate',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'nuban',
                    name: 'savings.nuban'
                },
                {
                    data: 'bvn',
                    name: 'borrowers.bvn'
                },
                {
                    data: 'BranchCode',
                    name: 'branches.id'
                },
                {
                    data: 'Region',
                    name: 'branches.state'
                },
                {
                    data: 'employer',
                    name: 'loan_applications.employer'
                },
                {
                    data: 'Collateral',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'CollateralValue',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'Guarantor1',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'Guarantor2',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'Guarantor1Name',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'Guarantor2Name',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'Guarantor1Phone',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'Guarantor2Phone',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'Guarantor1Address',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'Guarantor2Address',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'Guarantor1ExposurePct',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'Guarantor2ExposurePct',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'Guarantor1ExposureValue',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'Guarantor2ExposureValue',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'nin',
                    name: 'borrowers.nin'
                },
                {
                    data: 'RestructuredLoanMaturityDate',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'RefinancedLoanMaturityDate',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'ippis',
                    name: 'loan_applications.ippis'
                },
                {
                    data: 'Restructured',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'Refinanced',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'phone',
                    name: 'borrowers.phone'
                },
                {
                    data: 'address',
                    name: 'borrowers.address'
                },
                {
                    data: 'GroupName',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'AssociationID',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'AssociationName',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'Tenure',
                    name: 'loans.loan_duration'
                },
                {
                    data: 'RefinancedTenure',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'RestructuredTenure',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'InterestRate',
                    name: 'loans.loan_interest_rate'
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
            ajax: {
                url: "/reports/par_report/data",
                type: "post",
                data: function(d) {
                    d.start_date = $('#start_date').val();
                    d.end_date = $('#end_date').val();
                }
            },
            stateSave: false,
            buttons: ['copy', 'csv', 'excel', 'pdf', 'print'],
        });




        // Apply filter
        $('#filter').on('click', function() {
            dataTable.draw();
        });

        // Reset filter
        $('#reset').on('click', function() {
            $('#start_date').val('');
            $('#end_date').val('');
            dataTable.draw();
        });
    });
</script>
@endpush
