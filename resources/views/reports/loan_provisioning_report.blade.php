@extends('layouts.admin')

@section('page-title')
Loan Provisioning Report
@endsection

@push('page-script')
<link rel="stylesheet" type="text/css" href="/css/jquery.datepick_v2.css">
<script type="text/javascript" src="/include/js/jquery.plugin.js"></script>
<script type="text/javascript" src="/include/js/jquery.datepick.min.js"></script>
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.css" />
<script type="text/javascript" src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.js"></script>
@endpush

@section('content')
<div class="content-wrapper">
    @include('partials.search_bar')

    <section class="content-header">
        <h1>Loan Provisioning Report</h1>
    </section>

    <section class="content">
        <div class="">

            {{-- Summary Cards --}}
            <div id="summary-cards" style="display:none;">
                <div class="row">
                    <div class="col-md-3 col-sm-6">
                        <div class="info-box bg-aqua">
                            <div class="info-box-content">
                                <span class="info-box-text">Total Loans</span>
                                <span class="info-box-number" id="sc-total-count">—</span>
                                <span class="info-box-text" id="sc-total-value">—</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="info-box bg-green">
                          
                            <div class="info-box-content">
                                <span class="info-box-text">General Provision (1%)</span>
                                <span class="info-box-number" id="sc-general-prov">—</span>
                                <span class="info-box-text">On Performing loans</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="info-box bg-red">
                             <div class="info-box-content">
                                <span class="info-box-text">Specific Provision</span>
                                <span class="info-box-number" id="sc-specific-prov">—</span>
                                <span class="info-box-text">On Non-Performing loans</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="info-box bg-gray">
                            <div class="info-box-content">
                                <span class="info-box-text">Data Cached At</span>
                                <span class="info-box-number" style="font-size:14px;" id="sc-cached-at">—</span>
                                <span class="info-box-text">2-hour cache</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-12">
                        <div class="box box-default">
                            <div class="box-header with-border"><h3 class="box-title">Provision Classification Breakdown</h3></div>
                            <div class="box-body no-padding">
                                <table class="table table-condensed table-striped">
                                    <thead>
                                        <tr>
                                            <th>Classification</th>
                                            <th class="text-right">Loan Count</th>
                                            <th class="text-right">Total Outstanding Principal</th>
                                        </tr>
                                    </thead>
                                    <tbody id="sc-group-rows"></tbody>
                                    <tfoot>
                                        <tr class="bg-gray-light">
                                            <th>Total</th>
                                            <th class="text-right" id="sc-foot-count">—</th>
                                            <th class="text-right" id="sc-foot-value">—</th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            {{-- /Summary Cards --}}

            <div class="mb-3">
                <label for="start_date">Start Date:</label>
                <input type="date" id="start_date">
                <label for="end_date">End Date:</label>
                <input type="date" id="end_date">
                <button id="filter" class="btn btn-primary btn-sm">Filter</button>
                <button id="reset" class="btn btn-secondary btn-sm">Reset</button>
            </div>

            <div class="mb-3 d-flex align-items-center gap-2" style="gap:8px;">
                <button id="export-prov" class="btn btn-success btn-sm">Export Report</button>
                <button id="force-refresh" class="btn btn-warning btn-sm">Force Refresh</button>
                <span id="cache-info" class="text-muted" style="font-size:12px;"></span>
            </div>

            <table id="prov-table" class="table table-bordered table-sm">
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
                        <th>Product</th>
                        <th>Linked Account No.</th>
                        <th>Customer Account Bal.</th>
                        <th>Loan Amount</th>
                        <th>Principal Bal.</th>
                        <th>Total Outst. Principal</th>
                        <th>Past Due Principal</th>
                        <th>Past Due Interest</th>
                        <th>Total Outstanding Amount</th>
                        <th>Days Past Due</th>
                        <th>Past Due Date</th>
                        <th>Provision Status</th>
                        <th>Last Repayment Date</th>
                        <th>Next Repayment Date</th>
                        <th>Last Payment Amount</th>
                        <th>Loan Status</th>
                        <th>Repayment Mode</th>
                        <th>NUBAN</th>
                        <th>BVN</th>
                        <th>Branch Code</th>
                        <th>Region</th>
                    </tr>
                </thead>
            </table>

        </div>
    </section>
</div>
@endsection

@push('script')
<script>
$(document).ready(function () {

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
    });

    function fmt(n) {
        return Number(n).toLocaleString('en-NG', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    var groupColors = {
        'Performing':   '#00a65a',
        'Pass & Watch': '#f39c12',
        'Sub Standard': '#dd4b39',
        'Doubtful':     '#605ca8',
        'Lost':         '#d73925',
    };

    function loadSummary() {
        $.get('/reports/loan_provisioning_report/summary', function (d) {
            $('#sc-total-count').text(d.total_count.toLocaleString() + ' loans');
            $('#sc-total-value').text('₦' + fmt(d.total_value));
            $('#sc-general-prov').text('₦' + fmt(d.general_provision));
            $('#sc-specific-prov').text('₦' + fmt(d.specific_provision));
            $('#sc-cached-at').text(d.cached_at || '—');

            var order = ['Performing', 'Pass & Watch', 'Sub Standard', 'Doubtful', 'Lost'];
            var rows = '';
            order.forEach(function (key) {
                var g = d.groups[key] || { count: 0, value: 0 };
                var dot = '<span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:' +
                    (groupColors[key] || '#aaa') + ';margin-right:6px;"></span>';
                rows += '<tr><td>' + dot + key + '</td>' +
                    '<td class="text-right">' + g.count.toLocaleString() + '</td>' +
                    '<td class="text-right">₦' + fmt(g.value) + '</td></tr>';
            });
            $('#sc-group-rows').html(rows);
            $('#sc-foot-count').text(d.total_count.toLocaleString());
            $('#sc-foot-value').text('₦' + fmt(d.total_value));
            $('#summary-cards').show();
        });
    }

    loadSummary();

    var dataTable = $('#prov-table').DataTable({
        dom: '<"pull-left"f>r<"pull-right"l>tip',
        order: [[0, 'desc']],
        fixedHeader: { header: true },
        autoWidth: true,
        scrollX: true,
        lengthMenu: [[20, 50, 100, 250, 500], [20, 50, 100, 250, 500]],
        iDisplayLength: 20,
        processing: true,
        serverSide: true,
        language: { searchPlaceholder: 'Search...', search: '' },

        columns: [
            { data: 'SN',                        orderable: false,  searchable: false },  // 0
            { data: 'AccountNo',                  name: 'loans.loan_account_number' },    // 1
            { data: 'AccountOfficer',             name: 'staffs.first_name' },            // 2
            { data: 'CustomerName',               name: 'borrowers.first_name' },         // 3
            { data: 'gender',                     name: 'borrowers.gender' },             // 4
            { data: 'Branch',                     name: 'branches.branch_name' },         // 5
            { data: 'DisbursementDate',           name: 'loans.loan_release_date' },      // 6
            { data: 'MaturationDate',             name: 'loans.maturity_date' },          // 7
            { data: 'Product',                    name: 'loan_products.loan_product_name' }, // 8
            { data: 'LinkedAccountNo',            orderable: false,  searchable: false }, // 9
            { data: 'CustomerAccountBal',         name: 'savings.available_balance' },    // 10
            { data: 'LoanAmount',                 name: 'loans.loan_amount' },            // 11
            { data: 'PrincipalBal',               name: 'loans.principal_balance' },      // 12
            { data: 'TotalOutstandingPrincipal',  name: 'loans.total_outstanding_principal' }, // 13
            { data: 'past_due_principal',         name: 'loans.past_due_principal' },     // 14
            { data: 'past_due_interest',          name: 'loans.past_due_interest' },      // 15
            { data: 'TotalOutstandingAmount',     name: 'loans.total_outstanding_amount' }, // 16
            { data: 'DaysPastDue',                orderable: false,  searchable: false }, // 17
            { data: 'PastDueDate',                orderable: false,  searchable: false }, // 18
            { data: 'ProvisionStatus',            orderable: false,  searchable: false }, // 19
            { data: 'LastRepaymentDate',          orderable: false,  searchable: false }, // 20
            { data: 'NextRepaymentDate',          orderable: false,  searchable: false }, // 21
            { data: 'LastPaymentAmount',          orderable: false,  searchable: false }, // 22
            { data: 'Status',                     name: 'loans.loan_status_name' },       // 23
            { data: 'RepaymentMode',              name: 'loans.repayment_cycle' },        // 24
            { data: 'nuban',                      name: 'savings.nuban' },                // 25
            { data: 'bvn',                        name: 'borrowers.bvn' },               // 26
            { data: 'BranchCode',                 name: 'branches.id' },                 // 27
            { data: 'Region',                     name: 'branches.state' },              // 28
        ],

        ajax: {
            url: '/reports/loan_provisioning_report/data',
            type: 'post',
            data: function (d) {
                d.start_date = $('#start_date').val();
                d.end_date   = $('#end_date').val();
            },
            dataSrc: function (json) {
                if (json.cached_at) {
                    $('#cache-info').text('Data cached at: ' + json.cached_at + ' (2-hour cache)');
                }
                return json.data;
            }
        },

        stateSave: false,
    });

    $('#filter').on('click', function () { dataTable.draw(); });

    $('#reset').on('click', function () {
        $('#start_date').val('');
        $('#end_date').val('');
        dataTable.draw();
    });

    // Force-refresh: dispatch background rebuild job, then poll until done
    $('#force-refresh').on('click', function () {
        var btn = this;
        btn.disabled = true;
        btn.innerText = 'Rebuilding...';
        $('#cache-info').text('Rebuilding — this may take a minute...');

        $.post('/reports/loan_provisioning_report/flush-cache')
            .done(function () {
                pollRebuildStatus();
            })
            .fail(function () {
                alert('Failed to start rebuild.');
                btn.disabled = false;
                btn.innerText = 'Force Refresh';
                $('#cache-info').text('');
            });
    });

    function pollRebuildStatus(deadline) {
        deadline = deadline || (Date.now() + 90000); // 90s max wait

        $.get('/reports/loan_provisioning_report/rebuild-status', function (res) {
            if (res.rebuilding && Date.now() < deadline) {
                setTimeout(function () { pollRebuildStatus(deadline); }, 3000);
            } else {
                var btn = document.getElementById('force-refresh');
                btn.disabled = false;
                btn.innerText = 'Force Refresh';
                $('#cache-info').text('');
                loadSummary();
                dataTable.draw();
            }
        }).fail(function () {
            var btn = document.getElementById('force-refresh');
            btn.disabled = false;
            btn.innerText = 'Force Refresh';
            $('#cache-info').text('');
            dataTable.draw();
        });
    }

    // Export
    document.getElementById('export-prov').addEventListener('click', function () {
        var btn = this;
        btn.disabled = true;
        btn.innerText = 'Exporting...';

        var start_date = document.getElementById('start_date').value;
        var end_date   = document.getElementById('end_date').value;
        var url = '/export/loan_provisioning_report?start_date=' + start_date + '&end_date=' + end_date;

        fetch(url)
            .then(r => r.json())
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
                btn.innerText = 'Export Report';
            });
    });
});
</script>
@endpush
