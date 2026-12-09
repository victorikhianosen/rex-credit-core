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
    <div class="wrapper">
        <!-- Main Header -->

        <!-- Left side column. contains the logo and sidebar -->
        <aside class="main-sidebar">
            <!-- sidebar: style can be found in sidebar.less -->
            <section class="sidebar">
                <!-- Sidebar user panel (optional) -->
                <div class="user-panel">
                    <div class="pull-left image">
                        <img src="/images/face_image_placeholder.png" class="img-circle"
                            alt="User Image" />
                    </div>
                    <div class="pull-left info">
                        <h6>{{ auth()->user()->first_name }}</h6>
                    </div>
                </div>
                <!-- Sidebar Menu -->
                <ul class="sidebar-menu">
                    <li>
                        <a href="/admin/change_branch"><i class="fa fa-eye"></i><span>View Another
                                Branch</span></a>
                    </li>
                    <li style="border-top: 1px solid #000">
                        <a href="/home/home_branch"><i class="fa fa-circle-o text-aqua"></i>
                            <span>Branch #1</span></a>
                    </li>
                    <li>
                        <a href="/home/home_branch"><i class="fa fa-home"></i><span>Home
                                Branch</span>
                        </a>
                    </li>
                    <li class="treeview">
                        <a href="#"><i class="fa fa-user"></i> <span>Borrowers</span><i
                                class="fa fa-angle-left pull-right"></i></a>
                        <ul class="treeview-menu">
                            <li>
                                <a href="/borrowers/view_borrowers_branch"><i
                                        class="fa fa-circle-o"></i>View Borrowers</a>
                            </li>
                            <li>
                                <a href="/borrowers/add_borrower"><i
                                        class="fa fa-circle-o"></i>Add Borrower</a>
                            </li>
                            <li>
                                <a href="/borrowers/groups/view_borrowers_groups_branch"><i
                                        class="fa fa-circle-o"></i>View Borrower Groups</a>
                            </li>
                            <li>
                                <a href="/borrowers/groups/add_borrowers_group"><i
                                        class="fa fa-circle-o"></i>Add Borrowers Group</a>
                            </li>
                            <li>
                                <a href="/send_messages/send_sms_to_all_borrowers"><i
                                        class="fa fa-circle-o"></i>Send SMS to All Borrowers</a>
                            </li>
                            <li>
                                <a href="/send_messages/send_email_to_all_borrowers"><i
                                        class="fa fa-circle-o"></i>Send Email to All
                                    Borrowers</a>
                            </li>
                            <li>
                                <a href="/borrowers/invite_borrowers"><i
                                        class="fa fa-circle-o"></i>Invite Borrowers</a>
                            </li>
                        </ul>
                    </li>
                    <li class="treeview">
                        <a href="#"><i class="fa fa-balance-scale"></i> <span>Loans</span><i
                                class="fa fa-angle-left pull-right"></i></a>
                        <ul class="treeview-menu">
                            <li>
                                <a href="/loans/view_loans_branch"><i
                                        class="fa fa-circle-o"></i>View All Loans</a>
                            </li>
                            <li>
                                <a href="/loans/add_loan"><i class="fa fa-circle-o"></i>Add
                                    Loan</a>
                            </li>
                            <li>
                                <a href="/loans/due_loans"><i class="fa fa-circle-o"></i>Due
                                    Loans</a>
                            </li>
                            <li>
                                <a href="/loans/missed_repayments"><i
                                        class="fa fa-circle-o"></i>Missed Repayments</a>
                            </li>
                            <li>
                                <a href="/loans/arrears_loans"><i class="fa fa-circle-o"></i>Loans
                                    in Arrears</a>
                            </li>
                            <li>
                                <a href="/loans/no_repayment_loans"><i
                                        class="fa fa-circle-o"></i>No Repayments</a>
                            </li>
                            <li>
                                <a href="/loans/view_loans_past_maturity_date_branch"><i
                                        class="fa fa-circle-o"></i>Past Maturity Date</a>
                            </li>
                            <li>
                                <a href="/loans/principal_outstanding_loans"><i
                                        class="fa fa-circle-o"></i>Principal Outstanding</a>
                            </li>
                            <li>
                                <a href="/loans/view_loans_late_1month_branch"><i
                                        class="fa fa-circle-o"></i>1 Month Late Loans</a>
                            </li>
                            <li>
                                <a href="/loans/view_loans_late_3months_branch"><i
                                        class="fa fa-circle-o"></i>3 Months Late Loans</a>
                            </li>
                            <li>
                                <a href="/loans/loan_calculator"><i
                                        class="fa fa-circle-o"></i>Loan Calculator</a>
                            </li>
                            <li>
                                <a href="/loans/guarantors/view_guarantors_branch"><i
                                        class="fa fa-circle-o"></i>Guarantors</a>
                            </li>
                            <li>
                                <a href="/loans/loan_comments/view_loans_comments"><i
                                        class="fa fa-circle-o"></i>Loan Comments</a>
                            </li>
                            <li>
                                <a href="/loans/approve_loans_branch"><i
                                        class="fa fa-circle-o"></i>Approve Loans</a>
                            </li>
                        </ul>
                    </li>
                    <li class="treeview">
                        <a href="#"><i class="fa fa-dollar"></i> <span>Repayments</span><i
                                class="fa fa-angle-left pull-right"></i></a>
                        <ul class="treeview-menu">
                            <li>
                                <a href="/repayments/view_repayments_branch"><i
                                        class="fa fa-circle-o"></i>View Repayments</a>
                            </li>
                            <li>
                                <a href="/repayments/add_bulk_repayments"><i
                                        class="fa fa-circle-o"></i>Add Bulk Repayments</a>
                            </li>
                            <li>
                                <a href="/repayments/add_bulk_repayments_csv"><i
                                        class="fa fa-circle-o"></i>Upload Repayments - CSV
                                    file</a>
                            </li>
                            <li>
                                <a href="/repayments/repayments_charts"><i
                                        class="fa fa-circle-o"></i>Repayments Charts</a>
                            </li>
                            <li>
                                <a href="/repayments/approve_repayments_branch"><i
                                        class="fa fa-circle-o"></i>Approve Repayments</a>
                            </li>
                        </ul>
                    </li>
                    <li>
                        <a href="/collateral/collateral_register"><i
                                class="fa fa-list"></i><span>Collateral Register</span>
                        </a>
                    </li>
                    <li>
                        <a href="/calendar/view_calendar"><i
                                class="fa fa-calendar"></i><span>Calendar</span>
                        </a>
                    </li>
                    <li class="treeview">
                        <a href="#"><i class="fa fa-file-text-o"></i> <span>Collection Sheets</span><i
                                class="fa fa-angle-left pull-right"></i></a>
                        <ul class="treeview-menu">
                            <li>
                                <a
                                    href="/collection_sheets/manage_daily_collection_sheet?view_daily_collection=1"><i
                                        class="fa fa-circle-o"></i>Daily Collection Sheet</a>
                            </li>
                            <li>
                                <a
                                    href="/collection_sheets/manage_daily_collection_sheet?view_missed_repayments_sheet=1"><i
                                        class="fa fa-circle-o"></i>Missed Repayment Sheet</a>
                            </li>
                            <li>
                                <a
                                    href="/collection_sheets/manage_daily_collection_sheet?view_past_maturity_date=1"><i
                                        class="fa fa-circle-o"></i>Past Maturity Date Loans</a>
                            </li>
                            <li>
                                <a href="/collection_sheets/send_sms"><i
                                        class="fa fa-circle-o"></i>Send SMS</a>
                            </li>
                            <li>
                                <a href="/collection_sheets/send_email"><i
                                        class="fa fa-circle-o"></i>Send Email</a>
                            </li>
                        </ul>
                    </li>
                    <li class="treeview">
                        <a href="#"><i class="fa fa-bank"></i> <span>Savings</span><i
                                class="fa fa-angle-left pull-right"></i></a>
                        <ul class="treeview-menu">
                            <li>
                                <a href="/savings/view_savings_branch"><i
                                        class="fa fa-circle-o"></i>View Savings Accounts</a>
                            </li>
                            <li>
                                <a href="/savings/add_savings_account_branch"><i
                                        class="fa fa-circle-o"></i>Add Savings Account</a>
                            </li>
                            <li>
                                <a href="/savings/savings_charts"><i
                                        class="fa fa-circle-o"></i>Savings Charts</a>
                            </li>
                            <li>
                                <a href="/savings/savings_report"><i
                                        class="fa fa-circle-o"></i>Savings Report</a>
                            </li>
                            <li>
                                <a href="/savings/savings_products_report"><i
                                        class="fa fa-circle-o"></i>Savings Products Report</a>
                            </li>
                            <li>
                                <a href="/savings/savings_fee_report"><i
                                        class="fa fa-circle-o"></i>Savings Fee Report</a>
                            </li>
                            <li>
                                <a href="/savings/cash_source/view_cash_sources"><i
                                        class="fa fa-circle-o"></i>Cash Safe Management</a>
                            </li>
                        </ul>
                    </li>
                    <li class="treeview">
                        <a href="#"><i class="fa fa-link"></i> <span>Savings Transactions</span><i
                                class="fa fa-angle-left pull-right"></i></a>
                        <ul class="treeview-menu">
                            <li>
                                <a href="/savings_transactions/view_savings_transactions_branch"><i
                                        class="fa fa-circle-o"></i>View Savings Transactions</a>
                            </li>
                            <li>
                                <a href="/savings_transactions/add_bulk_transactions"><i
                                        class="fa fa-circle-o"></i>Add Bulk Transactions</a>
                            </li>
                            <li>
                                <a href="/savings_transactions/add_bulk_transactions_csv"><i
                                        class="fa fa-circle-o"></i>Upload Transactions - CSV
                                    file</a>
                            </li>
                            <li>
                                <a href="/savings/savings_staff_report"><i
                                        class="fa fa-circle-o"></i>Staff Transactions Report</a>
                            </li>
                            <li>
                                <a
                                    href="/savings_transactions/approve_savings_transactions_branch"><i
                                        class="fa fa-circle-o"></i>Approve Transactions</a>
                            </li>
                        </ul>
                    </li>
                    <li class="treeview">
                        <a href="#"><i class="fa fa-user-plus"></i> <span>Investors</span><i
                                class="fa fa-angle-left pull-right"></i></a>
                        <ul class="treeview-menu">
                            <li>
                                <a href="/investors/view_investors_branch"><i
                                        class="fa fa-circle-o"></i>View Investors</a>
                            </li>
                            <li>
                                <a href="/investors/add_investor"><i
                                        class="fa fa-circle-o"></i>Add Investor</a>
                            </li>
                            <li>
                                <a href="/send_messages/send_sms_to_all_investors"><i
                                        class="fa fa-circle-o"></i>Send SMS to All Investors</a>
                            </li>
                            <li>
                                <a href="/send_messages/send_email_to_all_investors"><i
                                        class="fa fa-circle-o"></i>Send Email to All
                                    Investors</a>
                            </li>
                            <li>
                                <a href="/investors/invite_investors"><i
                                        class="fa fa-circle-o"></i>Invite Investors</a>
                            </li>
                        </ul>
                    </li>
                    <li class="treeview">
                        <a href="#"><i class="fa fa-briefcase"></i> <span>Investor Accounts</span><i
                                class="fa fa-angle-left pull-right"></i></a>
                        <ul class="treeview-menu">
                            <li>
                                <a href="/investors/accounts/view_investors_accounts_branch"><i
                                        class="fa fa-circle-o"></i>View All Investor Accounts</a>
                            </li>
                            <li>
                                <a href="/investors/accounts/add_investor_account"><i
                                        class="fa fa-circle-o"></i>Add Investor Account</a>
                            </li>
                            <li>
                                <a href="/investors/accounts/loans/view_investors_loans_branch"><i
                                        class="fa fa-circle-o"></i>View All Loan Investments</a>
                            </li>
                            <li>
                                <a href="/investors/transactions/view_transactions_branch"><i
                                        class="fa fa-circle-o"></i>View Investor Transactions</a>
                            </li>
                            <li>
                                <a href="/investors/accounts/approve_loan_investments"><i
                                        class="fa fa-circle-o"></i>Approve Loan Investments</a>
                            </li>
                        </ul>
                    </li>
                    <li>
                        <a href="/esignatures/view_esignatures_branch"><i
                                class="fa fa-legal"></i><span>E-Signatures</span>
                        </a>
                    </li>
                    <li class="treeview">
                        <a href="#"><i class="fa fa-paypal"></i> <span>Payroll</span><i
                                class="fa fa-angle-left pull-right"></i></a>
                        <ul class="treeview-menu">
                            <li>
                                <a href="/payroll/view_payroll_branch"><i
                                        class="fa fa-circle-o"></i>View Payroll</a>
                            </li>
                            <li>
                                <a href="/payroll/select_staff"><i
                                        class="fa fa-circle-o"></i>Add Payroll</a>
                            </li>
                            <li>
                                <a href="/payroll/payroll_report"><i
                                        class="fa fa-circle-o"></i>Payroll Report</a>
                            </li>
                        </ul>
                    </li>
                    <li class="treeview">
                        <a href="#"><i class="fa fa-share"></i> <span>Expenses</span><i
                                class="fa fa-angle-left pull-right"></i></a>
                        <ul class="treeview-menu">
                            <li>
                                <a href="/expenses/view_expenses_branch"><i
                                        class="fa fa-circle-o"></i>View Expenses</a>
                            </li>
                            <li>
                                <a href="/expenses/add_expense"><i
                                        class="fa fa-circle-o"></i>Add Expense</a>
                            </li>
                            <li>
                                <a href="/expenses/add_bulk_expenses_csv"><i
                                        class="fa fa-circle-o"></i>Upload Expenses - CSV file</a>
                            </li>
                        </ul>
                    </li>
                    <li class="treeview">
                        <a href="#"><i class="fa fa-plus"></i> <span>Other Income</span><i
                                class="fa fa-angle-left pull-right"></i></a>
                        <ul class="treeview-menu">
                            <li>
                                <a href="/other_income/view_other_income_branch"><i
                                        class="fa fa-circle-o"></i>View Other Income</a>
                            </li>
                            <li>
                                <a href="/other_income/add_other_income"><i
                                        class="fa fa-circle-o"></i>Add Other Income</a>
                            </li>
                            <li>
                                <a href="/other_income/add_bulk_other_income_csv"><i
                                        class="fa fa-circle-o"></i>Upload Other Income - CSV
                                    file</a>
                            </li>
                        </ul>
                    </li>
                    <li class="treeview">
                        <a href="#"><i class="fa fa-suitcase"></i> <span>Asset Management</span><i
                                class="fa fa-angle-left pull-right"></i></a>
                        <ul class="treeview-menu">
                            <li>
                                <a href="/asset_management/view_asset_management_branch"><i
                                        class="fa fa-circle-o"></i>View Asset Management</a>
                            </li>
                            <li>
                                <a href="/asset_management/add_asset_management"><i
                                        class="fa fa-circle-o"></i>Add Asset Management</a>
                            </li>
                        </ul>
                    </li>
                    <li class="treeview">
                        <a href="#"><i class="fa fa-industry"></i> <span>Reports</span><i
                                class="fa fa-angle-left pull-right"></i></a>
                        <ul class="treeview-menu">
                            <li>
                                <a href="/reports/balance_due_report?report_type=borrowers"><i
                                        class="fa fa-circle-o"></i>Borrowers Report</a>
                            </li>
                            <li>
                                <a href="/reports/balance_due_report?report_type=loans"><i
                                        class="fa fa-circle-o"></i>Loan Report</a>
                            </li>
                            <li>
                                <a href="/reports/loan_arrears_aging_report"><i
                                        class="fa fa-circle-o"></i>Loan Arrears Aging Report</a>
                            </li>
                            <li>
                                <a href="/reports/view_collections_report_branch"><i
                                        class="fa fa-circle-o"></i>Collections Report</a>
                            </li>
                            <li>
                                <a href="/reports/collector_report"><i
                                        class="fa fa-circle-o"></i>Collector Report (Staff)</a>
                            </li>
                            <li>
                                <a href="/reports/deferred_income"><i
                                        class="fa fa-circle-o"></i>Deferred Income</a>
                            </li>
                            <li>
                                <a href="/reports/deferred_income_monthly"><i
                                        class="fa fa-circle-o"></i>Deferred Income Monthly</a>
                            </li>
                            <li>
                                <a href="/reports/pro_rata_collections_monthly"><i
                                        class="fa fa-circle-o"></i>Pro-Rata Collections
                                    Monthly</a>
                            </li>
                            <li>
                                <a href="/reports/disbursement_report"><i
                                        class="fa fa-circle-o"></i>Disbursement Report</a>
                            </li>
                            <li>
                                <a href="/reports/fees_report"><i
                                        class="fa fa-circle-o"></i>Fees Report</a>
                            </li>
                            <li>
                                <a href="/reports/balance_due_report?report_type=loan_officers"><i
                                        class="fa fa-circle-o"></i>Loan Officer Report</a>
                            </li>
                            <li>
                                <a href="/reports/balance_due_report?report_type=loan_products"><i
                                        class="fa fa-circle-o"></i>Loan Products Report</a>
                            </li>
                            <li>
                                <a href="/reports/mfrs_ratios"><i
                                        class="fa fa-circle-o"></i>MFRS Ratios</a>
                            </li>
                            <li>
                                <a href="/reports/daily_report"><i
                                        class="fa fa-circle-o"></i>Daily Report</a>
                            </li>
                            <li>
                                <a href="/reports/monthly_report"><i
                                        class="fa fa-circle-o"></i>Monthly Report</a>
                            </li>
                            <li>
                                <a href="/reports/outstanding_report"><i
                                        class="fa fa-circle-o"></i>Outstanding Report</a>
                            </li>
                            <li>
                                <a href="/reports/portfolio_at_risk"><i
                                        class="fa fa-circle-o"></i>Portfolio At Risk (PAR)</a>
                            </li>
                            <li>
                                <a href="/reports/at_a_glance"><i class="fa fa-circle-o"></i>At
                                    a Glance Report</a>
                            </li>
                            <li>
                                <a href="/reports/all_entries"><i class="fa fa-circle-o"></i>All
                                    Entries</a>
                            </li>
                        </ul>
                    </li>
                    <li class="treeview active">
                        <a href="#"><i class="fa fa-book"></i> <span>Accounting</span><i
                                class="fa fa-angle-left pull-right"></i></a>
                        <ul class="treeview-menu">
                            <li>
                                <a href="/accounting/view_cash_flow_branch"><i
                                        class="fa fa-circle-o"></i>Cash flow Accumulated</a>
                            </li>
                            <li>
                                <a href="/accounting/view_cash_flow_monthly_branch"><i
                                        class="fa fa-circle-o"></i>Cash Flow Monthly</a>
                            </li>
                            <li>
                                <a href="/accounting/view_profit_loss_branch"><i
                                        class="fa fa-circle-o"></i>Profit / Loss</a>
                            </li>
                            <li>
                                <a href="/accounting/balance_sheet"><i
                                        class="fa fa-circle-o"></i>Balance Sheet</a>
                            </li>
                            <li>
                                <a href="/accounting/trial_balance"><i
                                        class="fa fa-circle-o"></i>Trial Balance</a>
                            </li>
                            <li>
                                <a href="/accounting/dea/ledger/view_general_ledger_summary"><i
                                        class="fa fa-circle-o"></i>General Ledger Summary</a>
                            </li>
                            <li>
                                <a href="/accounting/dea/branch_equity"><i
                                        class="fa fa-circle-o"></i>Branch Equity</a>
                            </li>
                            <li>
                                <a
                                    href="/accounting/dea/inter_bank_transfers"><i
                                        class="fa fa-circle-o"></i>Inter Bank Transfers</a>
                            </li>
                            <li class="active">
                                <a href="/accounting/dea/reconcile/reconcile_entries"><i
                                        class="fa fa-circle-o"></i>Reconcile Entries</a>
                            </li>
                            <li>
                                <a
                                    href="/accounting/dea/chart_of_account/view_chart_of_accounts"><i
                                        class="fa fa-circle-o"></i>Chart of Accounts</a>
                            </li>
                            <li>
                                <a
                                    href="/accounting/dea/journal/manual_journal/view_manual_journal"><i
                                        class="fa fa-circle-o"></i>Manual Journal</a>
                            </li>
                        </ul>
                    </li>
                </ul>
            </section>
        </aside>

        <!-- Content Wrapper. Contains page content -->
        <div class="content-wrapper">
            <div class="container-fluid searchBar">
                <form id="searchForm">
                    <div class="input-group" style="width: 100%">
                        <div class="input-group-btn">
                            <button type="button" class="btn btn-default dropdown-toggle" name="category"
                                id="category" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                                value="Borrowers">
                                Borrowers <span class="caret"></span>
                            </button>
                            <ul class="dropdown-menu">
                                <li><a href="#" class="category">Borrowers</a></li>
                                <li><a href="#" class="category">Loans</a></li>
                                <li><a href="#" class="category">Savings</a></li>
                                <li><a href="#" class="category">Investors</a></li>
                            </ul>
                        </div>
                        <div class="input-group-btn">
                            <button type="button" class="btn btn-default dropdown-toggle" name="search_options"
                                id="search_options" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                                value="Branch #1">
                                Branch #1 <span class="caret"></span>
                            </button>
                            <ul class="dropdown-menu">
                                @foreach ($branches as $branch)
                                    <li><a href="#" class="search_options">{{ $branch->branch_name }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                        <input type="text" class="form-control" name="search" id="search"
                            placeholder="Search" />
                        <div class="input-group-btn">
                            <button type="submit" class="btn btn-default" id="searchSubmit">
                                <i class="fa fa-search" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                </form>
                <div class="searchBarResults py-0" id="searchBarResults">
                    <div class="list-group" id="searchResults"></div>
                </div>
            </div>
            <script
      type="text/template"
      data-template="searchResultLineHeaderTemplate"
    >
      <a href="#" class="list-group-item">Found ${count} results</a>
    </script>

            <script type="text/template" data-template="searchResultLineTemplate">
      <a href="${url}" class="list-group-item searchBarElement" onClick="searchOpenURL(event, '${url}'); return false;">
          <i class="searchBarNewWindow fa fa-external-link" aria-hidden="true"></i>
          <h4 class="list-group-item-heading">${title}</h4>
          <p class="list-group-item-text">${description}</p>
      </a>
    </script>
            <!-- Content Header (Page header) -->
            <section class="content-header">
                <h1>Move Entries to Another Account</h1>
            </section>

            <!-- Main content -->
            <section class="content">
                <div class="btn-group-horizontal">
                    <a type="button" class="btn bg-gray" href="/accounting/dea/reconcile/reconcile_entries">Back to
                        Reconcile
                        Entries</a>
                </div>
                <br />
                <div class="well well-sm text-center">
                    The below entries are in the <b>Cash</b> account.
                </div>
                <form action="/accounting/dea/reconcile/reconcile_entries" class="form-horizontal" method="post"
                    enctype="multipart/form-data" name="form" id="sync_form">
                    <input type="hidden" name="move_from" value="{{ $id }}" />
                    <input type="hidden" name="cat_name" value="{{$blade}}" />
                    <div class="form-group">
                        <label for="inputStatusId" class="col-sm-4 control-label">Move below <i
                                class="fa fa-fw fa-check"></i> entries to
                            Cash/Bank Account:
                        </label>
                        <div class="col-sm-4">
                            <select class="form-control" name="move_to" id="inputMoveBankAccountCoaId" required>
                                <option value="">Select Bank Account</option>

                                @foreach ($banks as $bank)
                                    @if ($bank->id != $id)
                                        <option value="{{ $bank->id }}">
                                            {{ $bank->name }}
                                        </option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-4">
                            <button type="submit" name="move_entries_bt" id="inputMoveButton" value="Move Entries"
                                class="btn btn-primary" style="margin-bottom: 10px">
                                Move Entries
                            </button>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-xs-6">
                            <div class="pull-left">
                                <div id="export_button"></div>
                            </div>
                        </div>

                    </div>
                    <div class="box box-info">
                        <div class="row" style="margin-right: 0.2%; margin-left: 0.2%; margin-top: 1%">
                            <div class="col-sm-12 table-responsive">
                                <table id="reconcile_entries" class="table table-condensed table-hover dataTable"
                                    style="width: 100%">
                                    <thead>
                                        <tr style="background-color: #F9FAFB">
                                            <th>
                                                <input name="select_all" value="1" id="datatables-select-all"
                                                    type="checkbox" />
                                            </th>
                                            <th>Disbursed Date</th>
                                            <th>Name</th>
                                            <th>Loan Product</th>
                                            <th>Loan#</th>
                                            <th class="text-right">Interest%</th>
                                            <th>Duration</th>
                                            <th class="text-right">Disbursed</th>
                                            <th class="text-right">Outstanding</th>
                                            <th class="text-right">Status</th>
                                            <th class="text-right">Bank Account (Released)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @php
                                            $total = 0;
                                        @endphp
                                        @foreach ($records as $record)
                                            @php
                                                $total += $record->principal_balance;
                                            @endphp
                                            <tr>
                                                <td></td>
                                                <td>{{ $record->loan_release_date }}</td>
                                                <td>{{ $record->loan_title }}</td>
                                                <td>{{ $record->loan_product->loan_product_name }}</td>
                                                <td>{{ $record->application_id }}</td>
                                                <td>{{ $record->loan_interest_rate }}</td>
                                                <td>{{ $record->loan_duration }}</td>
                                                <td>{{ $record->disbursed_by }}</td>
                                                <td>{{ $record->principal_balance }}</td>
                                                <td>{{ $record->loan_status }}</td>
                                                <td>{{ $record->bank->bank_account_name }}</td>
                                                <td>...</td>
                                            </tr>
                                        @endforeach

                                    </tbody>
                                    @if (count($records) > 0)
                                        <tfoot class="bg-gray">
                                            <tr>
                                                <th style="text-align: right"></th>
                                                <th style="text-align: right"></th>
                                                <th style="text-align: right"></th>
                                                <th style="text-align: right"></th>
                                                <th style="text-align: right"></th>
                                                <th style="text-align: right"></th>
                                                <th style="text-align: right"></th>
                                                <th style="text-align: right"></th>
                                                <th style="text-align: right">{{ $total }}</th>
                                                <th style="text-align: right"></th>
                                                <th style="text-align: right"></th>
                                            </tr>

                                        </tfoot>
                                    @endif
                                    <tfoot class="bg-gray">

                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>

                </form>
                <script>
                    $("#inputMoveButton").click(function() {
                        var checked = $("#sync_form input:checked").length > 0;
                        if (!checked) {
                            $.alert({
                                title: "Error",
                                content: "Please check at least one entry.",
                                type: "red",
                            });
                            return false;
                        }
                    });
                </script>
                <script>
                    $("#pre_loader").hide();
                </script>
            </section>
        </div>
        <!-- /.content-wrapper -->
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
