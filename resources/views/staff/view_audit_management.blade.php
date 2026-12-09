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
            <h1>Critical Incidents <small>Audit Trail</small></h1>
        </section>

        <!-- Main content -->
        <section class="content">
            <div class="box box-success">
                <form action="/admin/audit_management/view_audit_management" id="audit-search-form" class="form-horizontal" method="get"
                    enctype="multipart/form-data">
                    <input type="hidden" name="search_audit_management" value="1">
                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-3">
                                <small>From Date</small>
                                <input type="text" name="trans_search_from_date" class="form-control"
                                    id="inputSavingsTransSearchFromDate" placeholder="From Date: dd/mm/yyyy" value="{{ request('trans_search_from_date') }}"
                                    onclick="setSens('inputSavingsTransSearchToDate', 'max');">
                            </div>
                            <div class="col-xs-3">
                                <div class="bootstrap-timepicker">
                                    <small>From Time</small>
                                    <input type="text" name="trans_search_from_time" class="form-control timepicker"
                                        value="{{ request('trans_search_from_time', '12:00 AM') }}">
                                </div>
                            </div>
                            <div class="col-xs-3">
                                <small>To Date</small>
                                <input type="text" name="trans_search_to_date" class="form-control"
                                    id="inputSavingsTransSearchToDate" placeholder="To Date: dd/mm/yyyy" value="{{ request('trans_search_to_date') }}"
                                    onclick="setSens('inputSavingsTransSearchFromDate', 'min');">
                            </div>
                            <div class="col-xs-3">
                                <div class="bootstrap-timepicker">
                                    <small>To Time</small>
                                    <input type="text" name="trans_search_to_time" class="form-control timepicker"
                                        value="{{ request('trans_search_to_time', '11:59 PM') }}">
                                </div>
                            </div>
                        </div>
                    </div><!-- /.box-body -->

                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-6">
                                <select class="form-control staff_id_select" name="staff_id[]" id="inputStaffId"
                                    multiple="multiple">
                                    <option value="0">All</option>
                                    @foreach ($staff as $staffMember)
                                        <option value="{{ $staffMember->id }}" @selected(in_array((string) $staffMember->id, (array) request('staff_id', []), true))>{{ $staffMember->first_name }}
                                            {{ $staffMember->last_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-xs-6">
                                <select class="form-control category_select" name="category[]" id="inputCategory"
                                    multiple="multiple">
                                    <option value=0>All</option>
                                    <option value="account settings" @selected(in_array('account settings', (array) request('category', []), true))>Account Settings</option>
                                    <option value="accounting" @selected(in_array('accounting', (array) request('category', []), true))>Accounting</option>
                                    <option value="api settings" @selected(in_array('api settings', (array) request('category', []), true))>Api Settings</option>
                                    <option value="asset management" @selected(in_array('asset management', (array) request('category', []), true))>Asset Management</option>
                                    <option value="billing" @selected(in_array('billing', (array) request('category', []), true))>Billing</option>
                                    <option value="borrower groups" @selected(in_array('borrower groups', (array) request('category', []), true))>Borrower Groups</option>
                                    <option value="borrowers" @selected(in_array('borrowers', (array) request('category', []), true))>Borrowers</option>
                                    <option value="branches" @selected(in_array('branches', (array) request('category', []), true))>Branches</option>
                                    <option value="calendar" @selected(in_array('calendar', (array) request('category', []), true))>Calendar</option>
                                    <option value="cash safe management" @selected(in_array('cash safe management', (array) request('category', []), true))>Cash Safe Management</option>
                                    <option value="collateral" @selected(in_array('collateral', (array) request('category', []), true))>Collateral</option>
                                    <option value="custom field" @selected(in_array('custom field', (array) request('category', []), true))>Custom Field</option>
                                    <option value="e-signatures" @selected(in_array('e-signatures', (array) request('category', []), true))>E-signatures</option>
                                    <option value="email" @selected(in_array('email', (array) request('category', []), true))>Email</option>
                                    <option value="expenses" @selected(in_array('expenses', (array) request('category', []), true))>Expenses</option>
                                    <option value="files" @selected(in_array('files', (array) request('category', []), true))>Files</option>
                                    <option value="inter bank transfer" @selected(in_array('inter bank transfer', (array) request('category', []), true))>Inter Bank Transfer</option>
                                    <option value="investor accounts" @selected(in_array('investor accounts', (array) request('category', []), true))>Investor Accounts</option>
                                    <option value="investor accounts" @selected(in_array('investor accounts', (array) request('category', []), true))>Investor Accounts</option>
                                    <option value="investor loans" @selected(in_array('investor loans', (array) request('category', []), true))>Investor Loans</option>
                                    <option value="investor transactions" @selected(in_array('investor transactions', (array) request('category', []), true))>Investor Transactions</option>
                                    <option value="investors" @selected(in_array('investors', (array) request('category', []), true))>Investors</option>
                                    <option value="loan guarantors" @selected(in_array('loan guarantors', (array) request('category', []), true))>Loan Guarantors</option>
                                    <option value="loan repayments" @selected(in_array('loan repayments', (array) request('category', []), true))>Loan Repayments</option>
                                    <option value="loans" @selected(in_array('loans', (array) request('category', []), true))>Loans</option>
                                    <option value="merchants" @selected(in_array('merchants', (array) request('category', []), true))>Merchants</option>
                                    <option value="other income" @selected(in_array('other income', (array) request('category', []), true))>Other Income</option>
                                    <option value="payroll" @selected(in_array('payroll', (array) request('category', []), true))>Payroll</option>
                                    <option value="savings" @selected(in_array('savings', (array) request('category', []), true))>Savings</option>
                                    <option value="savings transactions" @selected(in_array('savings transactions', (array) request('category', []), true))>Savings Transactions</option>
                                    <option value="sms" @selected(in_array('sms', (array) request('category', []), true))>Sms</option>
                                    <option value="terminals" @selected(in_array('terminals', (array) request('category', []), true))>Terminals</option>
                                    <option value="business_applications" @selected(in_array('business_applications', (array) request('category', []), true))>Businesses</option>
                                    <option value="fixed_deposits" @selected(in_array('fixed_deposits', (array) request('category', []), true))>Fixed Deposits</option>
                                    <option value="target_savings" @selected(in_array('target_savings', (array) request('category', []), true))>Target Savings</option>
                                    <option value="placements" @selected(in_array('placements', (array) request('category', []), true))>Placements</option>
                                    <option value="staff" @selected(in_array('staff', (array) request('category', []), true))>Staff</option>
                                    <option value="web form api" @selected(in_array('web form api', (array) request('category', []), true))>Web Form Api</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-4">
                                <small>Action Type</small>
                                <select class="form-control action_type_select" name="action_type[]" id="inputActionType"
                                    multiple="multiple">
                                    <option value=0>All</option>
                                    <option value="login" @selected(in_array('login', (array) request('action_type', []), true))>Login</option>
                                    <option value="login_credentials_accepted" @selected(in_array('login_credentials_accepted', (array) request('action_type', []), true))>Login (Credentials Accepted)</option>
                                    <option value="logout" @selected(in_array('logout', (array) request('action_type', []), true))>Logout</option>
                                    <option value="login_failed" @selected(in_array('login_failed', (array) request('action_type', []), true))>Login Failed</option>
                                    <option value="2fa_setup" @selected(in_array('2fa_setup', (array) request('action_type', []), true))>2FA Setup</option>
                                    <option value="2fa_reset" @selected(in_array('2fa_reset', (array) request('action_type', []), true))>2FA Reset</option>
                                    <option value="transaction" @selected(in_array('transaction', (array) request('action_type', []), true))>Money Transaction</option>
                                    <option value="transfer" @selected(in_array('transfer', (array) request('action_type', []), true))>Transfer</option>
                                    <option value="bills_vend" @selected(in_array('bills_vend', (array) request('action_type', []), true))>Bills Vending</option>
                                    <option value="add" @selected(in_array('add', (array) request('action_type', []), true))>Add / Create</option>
                                    <option value="update" @selected(in_array('update', (array) request('action_type', []), true))>Update</option>
                                    <option value="delete" @selected(in_array('delete', (array) request('action_type', []), true))>Delete</option>
                                    <option value="page_visit" @selected(in_array('page_visit', (array) request('action_type', []), true))>Page Visit</option>
                                    <option value="merchant_approved" @selected(in_array('merchant_approved', (array) request('action_type', []), true))>Merchant Approved</option>
                                    <option value="merchant_rejected" @selected(in_array('merchant_rejected', (array) request('action_type', []), true))>Merchant Rejected</option>
                                    <option value="merchant_updated" @selected(in_array('merchant_updated', (array) request('action_type', []), true))>Merchant Edited</option>
                                    <option value="merchant_deleted" @selected(in_array('merchant_deleted', (array) request('action_type', []), true))>Merchant Deleted</option>
                                    <option value="pnd_placed" @selected(in_array('pnd_placed', (array) request('action_type', []), true))>PND Placed</option>
                                    <option value="pnd_removed" @selected(in_array('pnd_removed', (array) request('action_type', []), true))>PND Removed</option>
                                    <option value="review_hold_placed" @selected(in_array('review_hold_placed', (array) request('action_type', []), true))>Review Hold Placed</option>
                                    <option value="account_reactivated" @selected(in_array('account_reactivated', (array) request('action_type', []), true))>Account Reactivated</option>
                                </select>
                            </div>
                            <div class="col-xs-4">
                                <small>Severity</small>
                                @php
                                    $selectedSeverities = (array) request('severity', ['critical', 'high']);
                                @endphp
                                <select class="form-control severity_select" name="severity[]" id="inputSeverity"
                                    multiple="multiple">
                                    <option value="critical" @selected(in_array('critical', $selectedSeverities, true))>Critical</option>
                                    <option value="high" @selected(in_array('high', $selectedSeverities, true))>High</option>
                                    <option value="medium" @selected(in_array('medium', $selectedSeverities, true))>Medium</option>
                                    <option value="low" @selected(in_array('low', $selectedSeverities, true))>Low (Page Visits)</option>
                                </select>
                            </div>
                            <div class="col-xs-4">
                                <small>Branch</small>
                                <select data-placeholder="Select Branches" class="form-control branches_select"
                                    id="HomeBranchSelect" name="branches_select[]" multiple="multiple">
                                    @foreach ($branches as $branch)
                                        <option value="{{ $branch->id }}" @selected(in_array((string) $branch->id, (array) request('branches_select', []), true))>{{ $branch->branch_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-12">
                                <span class="input-group-btn">
                                    <button type="submit" class="btn bg-olive btn-flat">Search!</button>
                                </span>

                                <span class="input-group-btn">
                                    <button type="button" class="btn bg-purple  btn-flat  pull-right"
                                        onClick="parent.location='/admin/audit_management/view_audit_management'">Reset</button>
                                </span>
                            </div>
                        </div>
                    </div><!-- /.box-body -->
                </form>
            </div><!-- /.box -->
            <div class="well well-sm"><i class="fa fa-fw fa-database"></i> <b>Please note</b> that you can view the audit
                logs for the last 3 months only. <b>The below table will auto reload and show new entries every 30
                    seconds</b>.</div>
            <div class="row">
                <div class="col-xs-12">
                    <div class="pull-left">
                        <div id="export_button">
                        </div>
                    </div>
                </div>
            </div>
            <div class="box box-info">
                <div class="row" style="margin-right:0.2%;margin-left:0.2%;margin-top: 1%;">
                    <div class="col-sm-12 table-responsive">
                        <table id="view-audit-management" class="table table-condensed table-hover dataTable"
                            style="width: 100%;">
                            <thead>
                                <tr style="background-color: #F9FAFB">
                                    <th>
                                        Time
                                    </th>
                                    <th>
                                        Logged in Branch
                                    </th>
                                    <th>
                                        Staff
                                    </th>
                                    <th>
                                        Category
                                    </th>
                                    <th>
                                        Message
                                    </th>
                                    <th>
                                        Action
                                    </th>
                                    <th>
                                        IP
                                    </th>
                                    <th>
                                        Severity
                                    </th>
                                    <th>
                                        View
                                    </th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </div>
            <script type="text/javascript" language="javascript">
                $(document).ready(function() {

                    var dataTable = $('#view-audit-management').DataTable({
                        "searching": false,
                        "dom": '<"pull-left"f>r<"pull-right"l>tip',
                        "order": [0, 'desc'],
                        "fixedHeader": {
                            "header": true
                        },
                        "autoWidth": true,
                        "lengthMenu": [
                            [20, 50, 100, 250, 500, 2500],
                            [20, 50, 100, 250, 500, "2500 (Slow)"]
                        ],
                        "iDisplayLength": 20,
                        "processing": true,
                        "serverSide": true,
                        "ordering": false,
                        "language": {
                            "processing": "<img src='/images/ajax-loader.gif'> Processing..",
                            "searchPlaceholder": "Search records",
                            "emptyTable": "No data found",
                            search: ""
                        },
                        "columnDefs": [{
                                "targets": [0, 1, 2, 3, 4, 5, 6, 7, 8],
                                "orderable": false
                            },

                            {
                                className: "text-right",
                                "targets": []
                            }
                        ],
                        "ajax": {
                            url: "/admin/audit_management/process_audit_management?page_current=view_audit_management",
                            type: "post",
                            headers: {
                                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                            },
                            data: function(d) {
                                d.trans_search_from_date = $("#inputSavingsTransSearchFromDate").val();
                                d.trans_search_from_time = $("input[name='trans_search_from_time']").val();
                                d.trans_search_to_date = $("#inputSavingsTransSearchToDate").val();
                                d.trans_search_to_time = $("input[name='trans_search_to_time']").val();
                                d.staff_id = $("#inputStaffId").val();
                                d.category = $("#inputCategory").val();
                                d.action_type = $("#inputActionType").val();
                                d.severity = $("#inputSeverity").val();
                                d.branches_select = $("#HomeBranchSelect").val();
                            },
                            error: function(xhr, status, error) { // error handling
                                console.error('DataTable AJAX Error:', {
                                    status: status,
                                    error: error,
                                    response: xhr.responseText
                                });
                                $(".view-audit-management-error").html("");
                                $("#view-audit-management").append(
                                    '<tbody class="borrowers-list-error"><tr><th colspan="3">Error loading data: ' +
                                    (xhr.status || 'Unknown error') + '</th></tr></tbody>'
                                );
                                $("#view-audit-management-processing").css("display", "none");

                            }
                        },
                        stateSave: false
                    });

                    var buttons = new $.fn.dataTable.Buttons(dataTable, {
                        buttons: [{
                            extend: 'collection',
                            text: 'Export Data for this page',
                            buttons: [{
                                    text: 'Print',
                                    extend: 'print',
                                    exportOptions: {
                                        columns: ':visible:not(.not-export-col)'
                                    },
                                    footer: true
                                },
                                {
                                    text: 'Copy',
                                    extend: 'copyHtml5',
                                    exportOptions: {
                                        columns: ':visible:not(.not-export-col)'
                                    },
                                    footer: true
                                },
                                {
                                    text: 'Excel',
                                    extend: 'excelHtml5',
                                    exportOptions: {
                                        columns: ':visible:not(.not-export-col)'
                                    },
                                    footer: true
                                },
                                {
                                    text: 'CSV',
                                    extend: 'csvHtml5',
                                    exportOptions: {
                                        columns: ':visible:not(.not-export-col)'
                                    },
                                    footer: true
                                }
                            ]
                        }]
                    }).container().appendTo($('#export_button'));
                    $('#audit-search-form').on('submit', function(e) {
                        e.preventDefault();
                        history.replaceState(null, '', this.action + '?' + $(this).serialize());
                        dataTable.ajax.reload();
                    });

                    setInterval(function() {
                        dataTable.ajax.reload(null, false);
                    }, 30000);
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
            $(".staff_id_select").select2({
                placeholder: "All Staff"

                    ,
                allowClear: true
            });

        });
    </script>
    <script>
        $(function() {
            //Initialize Select2 Elements
            $(".category_select").select2({
                placeholder: "All Categories"

                    ,
                allowClear: true
            });

        });
    </script>
    <script>
        $(function() {
            //Initialize Select2 Elements
            $(".action_type_select").select2({
                placeholder: "All Action Types"

                    ,
                allowClear: true
            });

        });
    </script>
    <script>
        $(function() {
            //Initialize Select2 Elements
            $(".branches_select").select2({
                placeholder: "All Branches"

                    ,
                allowClear: true
            });

        });
    </script>
    <script>
        $(function() {
            $('#inputSavingsTransSearchFromDate,#inputSavingsTransSearchToDate').datepick({
                onSelect: customRange,
                showTrigger: '#calImg',
                dateFormat: 'dd/mm/yyyy'
            });

            function customRange(dates) {
                if (this.id == 'inputSavingsTransSearchFromDate') {
                    $('#inputSavingsTransSearchToDate').datepick('option', 'minDate', dates[0] || null);
                } else {
                    $('#inputSavingsTransSearchFromDate').datepick('option', 'maxDate', dates[0] || null);
                }
            }
        });
    </script>
    <script src="/plugins/timepicker/bootstrap-timepicker.min.js"></script>
    <script>
        $(function() {
            $('.timepicker').timepicker({
                showInputs: false
            })
        })
    </script>
    <script>
        function get_deleted_record(id) {
            $('input[name=loan_id]').val(id);
            $.get("/admin/audit_management/get_deleted_record", {
                "id": id
            }, function(data) {
                if (typeof data === 'string') {
                    data = JSON.parse(data);
                }
                if (data !== null && data.deleted_data) {
                    $(".modal-body").html(data.deleted_data);
                }
            });
        }
        $(document).ready(function() {
            $("#myModal").on("show.bs.modal", function(e) {
                $(".modal-body").html(
                    '<i>Loading. Please Wait... <i class="fa fa-spinner fa-spin"></i></i>');
                var id = $(e.relatedTarget).data('target-id');
                get_deleted_record(id);
            });
        });
    </script>
    <!-- Modal -->
    <div class="modal fade" id="myModal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Deleted Data</h4>
                </div>
                <div class="modal-body">
                </div>
                <div class="box-footer">
                    <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close</button>
                </div><!-- /.box-footer -->
            </div>
        </div>
    </div>
@endpush
