

<!DOCTYPE html>
<html>
    <head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">
        
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <title>Bode George Admin</title>
        <!-- Tell the browser to be responsive to screen width -->
        <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
        <link rel="shortcut icon" href="https://www.loandisk.com/favicon.ico" type="image/x-icon" />
        <!-- Bootstrap 3.3.5 -->
        <link rel="stylesheet" href="/bootstrap/css/bootstrap.min.css">
        <!-- Font Awesome -->
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.5.0/css/font-awesome.min.css">
        <!-- Ionicons -->
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/ionicons/2.0.1/css/ionicons.min.css">
        <!-- Theme style -->
        <link rel="stylesheet" href="/dist/css/skins/skin-blue.min.css">
        <link rel="stylesheet" href="/plugins/timepicker/bootstrap-timepicker.min.css">
        <link rel="stylesheet" href="/plugins/select2/select2_new.min.css">
        <link rel="stylesheet" href="/dist/css/AdminLTE.css">
        <!-- HTML5 Shim and Respond.js IE8 support of HTML5 elements and media queries -->
        <!--[if lt IE 9]>
            <script src="https://oss.maxcdn.com/html5shiv/3.7.3/html5shiv.min.js"></script>
            <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
        <![endif]-->
        <link rel="stylesheet" href="/css/style_new4.css">
        <script src="/plugins/jQuery/jQuery-2.1.4.min.js"></script>
        <script src="/dist/js/jquery-confirm.min.js"></script>
        <link rel="stylesheet" type="text/css" href="/dist/css/jquery-confirm.min.css">
        <link rel="stylesheet" type="text/css" href="/css/jquery.datepick_v2.css"> 
        <script type="text/javascript" src="/include/js/jquery.plugin.js"></script> 
        <script type="text/javascript" src="/include/js/jquery.datepick.min.js"></script>
        <script type="text/javascript" src="/include/js/jquery.numeric.js"></script> 
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.css"/>
 
    <script type="text/javascript" src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.js"></script>   
  <style type="text/css">
    #progress {
      width: 500px;
      border: 1px solid #aaa;
      height: 20px;
    }
    #progress .bar {
      background-color: #ccc;
      height: 20px;
    }
  </style>  
    <link rel="stylesheet" type="text/css" href="/css/perfect-scrollbar.css">
    <link rel="stylesheet" type="text/css" href="/css/search_new.css">
</head>
    <body class="hold-transition skin-blue sidebar-mini">
      <div class="preload"></div>
        <div class="wrapper">
            <!-- Main Header -->
            <header class="main-header">

            <!-- Logo -->
            <a href="/" class="logo">
                <!-- mini logo for sidebar mini 50x50 pixels -->
                <!-- logo for regular state and mobile devices -->
                 <span class="logo-lg"><b>Bode George</b> Admin</span>
            </a>

            <!-- Header Navbar -->
            <nav class="navbar navbar-static-top" role="navigation">
                <!-- Sidebar toggle button-->
                
                <div class="navbar-header">
                    <a href="#" class="sidebar-toggle" data-toggle="offcanvas" role="button">
                        Left Menu
                    </a>
                    <button type="button" class="navbar-toggle collapsed" data-toggle="collapse" data-target="#navbar-collapse">
                        <i class="fa fa-bars">Top Menu</i>
                    </button>
                </div>
                <!-- Navbar Right Menu -->
                <div class="collapse navbar-collapse pull-right" id="navbar-collapse">
    
                    <!-- Top Menu -->
                    <ul class="nav navbar-nav">
                            <li>     
                                <a href="/admin/index"><i class="fa fa-ban"></i> <span>Admin</span></a>
                            </li>  
                            <li class="dropdown">
                                <a href="#" class="dropdown-toggle" data-toggle="dropdown"><i class="fa fa-link"></i> <span>Settings</span> <span class="caret"></span></a>
                                <ul class="dropdown-menu" role="menu">  
                                    <li>          
                                        <a href="/billing/billing">Billing</a>
                                   </li>  
                                    <li>          
                                        <a href="/home/change_password">Change Password</a>
                                   </li>  
                                    <li>          
                                        <a href="/staff/two_factor_authentication/setup_two_factor_authentication">Two-Factor Authentication</a>
                                   </li>  
                                    <li>          
                                        <a href="/logout">Logout</a>
                                   </li>  
                                </ul>
                            </li>
                            <li>     
                                <!-- <a href="/helpdesk_login" target="_blank"><i class="fa fa-support"></i> <span>Help</span></a> -->
                            </li>  
                        </ul>                 
                </div>
                
            </nav>
            </header>
            <!-- Left side column. contains the logo and sidebar -->
            <aside class="main-sidebar">
                <!-- sidebar: style can be found in sidebar.less -->
                <section class="sidebar">
        
                    <!-- Sidebar user panel (optional) -->
                    <div class="user-panel">
                        <div class="pull-left image">
                            <img src="/images/face_image_placeholder.png" class="img-circle" alt="User Image">
                        </div>
                        <div class="pull-left info">
                            <h6>Ope Emma</h6>
                        </div>
                    </div>
                    <!-- Sidebar Menu -->
                    <ul class="sidebar-menu">
                            <li><a href="/admin/change_branch"><i class="fa fa-eye"></i><span>View Another Branch</span></a></li>
                            <li style="border-top: 1px solid #000;"><a href="/home/home_branch"><i class="fa fa-circle-o text-aqua"></i> <span>Branch #1</span></a></li>
                            <li>     
                                <a href="/home/home_branch"><i class="fa fa-home"></i><span>Home Branch</span> </a>
                            </li>
                            <li class="treeview">     
                                <a href="#"><i class="fa fa-user"></i> <span>Borrowers</span><i class="fa fa-angle-left pull-right"></i></a>
                                <ul class="treeview-menu">
                                    <li>
                                        <a href="/borrowers/view_borrowers_branch"><i class="fa fa-circle-o"></i>View Borrowers</a>
                                   </li>
                                    <li>
                                        <a href="/borrowers/add_borrower"><i class="fa fa-circle-o"></i>Add Borrower</a>
                                   </li>
                                    <li>
                                        <a href="/borrowers/groups/view_borrowers_groups_branch"><i class="fa fa-circle-o"></i>View Borrower Groups</a>
                                   </li>
                                    <li>
                                        <a href="/borrowers/groups/add_borrowers_group"><i class="fa fa-circle-o"></i>Add Borrowers Group</a>
                                   </li>
                                    <li>
                                        <a href="/send_messages/send_sms_to_all_borrowers"><i class="fa fa-circle-o"></i>Send SMS to All Borrowers</a>
                                   </li>
                                    <li>
                                        <a href="/send_messages/send_email_to_all_borrowers"><i class="fa fa-circle-o"></i>Send Email to All Borrowers</a>
                                   </li>
                                    <li>
                                        <a href="/borrowers/invite_borrowers"><i class="fa fa-circle-o"></i>Invite Borrowers</a>
                                   </li>
                                </ul>
                            </li>
                            <li class="treeview active">     
                                <a href="#"><i class="fa fa-balance-scale"></i> <span>Loans</span><i class="fa fa-angle-left pull-right"></i></a>
                                <ul class="treeview-menu">
                                    <li>
                                        <a href="/loans/view_loans_branch"><i class="fa fa-circle-o"></i>View All Loans</a>
                                   </li>
                                    <li>
                                        <a href="/loans/add_loan"><i class="fa fa-circle-o"></i>Add Loan</a>
                                   </li>
                                    <li>
                                        <a href="/loans/due_loans"><i class="fa fa-circle-o"></i>Due Loans</a>
                                   </li>
                                    <li>
                                        <a href="/loans/missed_repayments"><i class="fa fa-circle-o"></i>Missed Repayments</a>
                                   </li>
                                    <li>
                                        <a href="/loans/arrears_loans"><i class="fa fa-circle-o"></i>Loans in Arrears</a>
                                   </li>
                                    <li>
                                        <a href="/loans/no_repayment_loans"><i class="fa fa-circle-o"></i>No Repayments</a>
                                   </li>
                                    <li>
                                        <a href="/loans/view_loans_past_maturity_date_branch"><i class="fa fa-circle-o"></i>Past Maturity Date</a>
                                   </li>
                                    <li>
                                        <a href="/loans/principal_outstanding_loans"><i class="fa fa-circle-o"></i>Principal Outstanding</a>
                                   </li>
                                    <li>
                                        <a href="/loans/view_loans_late_1month_branch"><i class="fa fa-circle-o"></i>1 Month Late Loans</a>
                                   </li>
                                    <li>
                                        <a href="/loans/view_loans_late_3months_branch"><i class="fa fa-circle-o"></i>3 Months Late Loans</a>
                                   </li>
                                    <li>
                                        <a href="/loans/loan_calculator"><i class="fa fa-circle-o"></i>Loan Calculator</a>
                                   </li>
                                    <li>
                                        <a href="/loans/guarantors/view_guarantors_branch"><i class="fa fa-circle-o"></i>Guarantors</a>
                                   </li>
                                    <li>
                                        <a href="/loans/loan_comments/view_loans_comments"><i class="fa fa-circle-o"></i>Loan Comments</a>
                                   </li>
                                    <li>
                                        <a href="/loans/approve_loans_branch"><i class="fa fa-circle-o"></i>Approve Loans</a>
                                   </li>
                                </ul>
                            </li>
                            <li class="treeview">     
                                <a href="#"><i class="fa fa-dollar"></i> <span>Repayments</span><i class="fa fa-angle-left pull-right"></i></a>
                                <ul class="treeview-menu">
                                    <li>
                                        <a href="/repayments/view_repayments_branch"><i class="fa fa-circle-o"></i>View Repayments</a>
                                   </li>
                                    <li>
                                        <a href="/repayments/add_bulk_repayments"><i class="fa fa-circle-o"></i>Add Bulk Repayments</a>
                                   </li>
                                    <li>
                                        <a href="/repayments/add_bulk_repayments_csv"><i class="fa fa-circle-o"></i>Upload Repayments - CSV file</a>
                                   </li>
                                    <li>
                                        <a href="/repayments/repayments_charts"><i class="fa fa-circle-o"></i>Repayments Charts</a>
                                   </li>
                                    <li>
                                        <a href="/repayments/approve_repayments_branch"><i class="fa fa-circle-o"></i>Approve Repayments</a>
                                   </li>
                                </ul>
                            </li>
                            <li>     
                                <a href="/collateral/collateral_register"><i class="fa fa-list"></i><span>Collateral Register</span> </a>
                            </li>
                            <li>     
                                <a href="/calendar/view_calendar"><i class="fa fa-calendar"></i><span>Calendar</span> </a>
                            </li>
                            <li class="treeview">     
                                <a href="#"><i class="fa fa-file-text-o"></i> <span>Collection Sheets</span><i class="fa fa-angle-left pull-right"></i></a>
                                <ul class="treeview-menu">
                                    <li>
                                        <a href="/collection_sheets/manage_daily_collection_sheet?view_daily_collection=1"><i class="fa fa-circle-o"></i>Daily Collection Sheet</a>
                                   </li>
                                    <li>
                                        <a href="/collection_sheets/manage_daily_collection_sheet?view_missed_repayments_sheet=1"><i class="fa fa-circle-o"></i>Missed Repayment Sheet</a>
                                   </li>
                                    <li>
                                        <a href="/collection_sheets/manage_daily_collection_sheet?view_past_maturity_date=1"><i class="fa fa-circle-o"></i>Past Maturity Date Loans</a>
                                   </li>
                                    <li>
                                        <a href="/collection_sheets/send_sms"><i class="fa fa-circle-o"></i>Send SMS</a>
                                   </li>
                                    <li>
                                        <a href="/collection_sheets/send_email"><i class="fa fa-circle-o"></i>Send Email</a>
                                   </li>
                                </ul>
                            </li>
                            <li class="treeview">     
                                <a href="#"><i class="fa fa-bank"></i> <span>Savings</span><i class="fa fa-angle-left pull-right"></i></a>
                                <ul class="treeview-menu">
                                    <li>
                                        <a href="/savings/view_savings_branch"><i class="fa fa-circle-o"></i>View Savings Accounts</a>
                                   </li>
                                    <li>
                                        <a href="/savings/add_savings_account_branch"><i class="fa fa-circle-o"></i>Add Savings Account</a>
                                   </li>
                                    <li>
                                        <a href="/savings/savings_charts"><i class="fa fa-circle-o"></i>Savings Charts</a>
                                   </li>
                                    <li>
                                        <a href="/savings/savings_report"><i class="fa fa-circle-o"></i>Savings Report</a>
                                   </li>
                                    <li>
                                        <a href="/savings/savings_products_report"><i class="fa fa-circle-o"></i>Savings Products Report</a>
                                   </li>
                                    <li>
                                        <a href="/savings/savings_fee_report"><i class="fa fa-circle-o"></i>Savings Fee Report</a>
                                   </li>
                                    <li>
                                        <a href="/savings/cash_source/view_cash_sources"><i class="fa fa-circle-o"></i>Cash Safe Management</a>
                                   </li>
                                </ul>
                            </li>
                            <li class="treeview">     
                                <a href="#"><i class="fa fa-link"></i> <span>Savings Transactions</span><i class="fa fa-angle-left pull-right"></i></a>
                                <ul class="treeview-menu">
                                    <li>
                                        <a href="/savings_transactions/view_savings_transactions_branch"><i class="fa fa-circle-o"></i>View Savings Transactions</a>
                                   </li>
                                    <li>
                                        <a href="/savings_transactions/add_bulk_transactions"><i class="fa fa-circle-o"></i>Add Bulk Transactions</a>
                                   </li>
                                    <li>
                                        <a href="/savings_transactions/add_bulk_transactions_csv"><i class="fa fa-circle-o"></i>Upload Transactions - CSV file</a>
                                   </li>
                                    <li>
                                        <a href="/savings/savings_staff_report"><i class="fa fa-circle-o"></i>Staff Transactions Report</a>
                                   </li>
                                    <li>
                                        <a href="/savings_transactions/approve_savings_transactions_branch"><i class="fa fa-circle-o"></i>Approve Transactions</a>
                                   </li>
                                </ul>
                            </li>
                            <li class="treeview">     
                                <a href="#"><i class="fa fa-user-plus"></i> <span>Investors</span><i class="fa fa-angle-left pull-right"></i></a>
                                <ul class="treeview-menu">
                                    <li>
                                        <a href="/investors/view_investors_branch"><i class="fa fa-circle-o"></i>View Investors</a>
                                   </li>
                                    <li>
                                        <a href="/investors/add_investor"><i class="fa fa-circle-o"></i>Add Investor</a>
                                   </li>
                                    <li>
                                        <a href="/send_messages/send_sms_to_all_investors"><i class="fa fa-circle-o"></i>Send SMS to All Investors</a>
                                   </li>
                                    <li>
                                        <a href="/send_messages/send_email_to_all_investors"><i class="fa fa-circle-o"></i>Send Email to All Investors</a>
                                   </li>
                                    <li>
                                        <a href="/investors/invite_investors"><i class="fa fa-circle-o"></i>Invite Investors</a>
                                   </li>
                                </ul>
                            </li>
                            <li class="treeview">     
                                <a href="#"><i class="fa fa-briefcase"></i> <span>Investor Accounts</span><i class="fa fa-angle-left pull-right"></i></a>
                                <ul class="treeview-menu">
                                    <li>
                                        <a href="/investors/accounts/view_investors_accounts_branch"><i class="fa fa-circle-o"></i>View All Investor Accounts</a>
                                   </li>
                                    <li>
                                        <a href="/investors/accounts/add_investor_account"><i class="fa fa-circle-o"></i>Add Investor Account</a>
                                   </li>
                                    <li>
                                        <a href="/investors/accounts/loans/view_investors_loans_branch"><i class="fa fa-circle-o"></i>View All Loan Investments</a>
                                   </li>
                                    <li>
                                        <a href="/investors/transactions/view_transactions_branch"><i class="fa fa-circle-o"></i>View Investor Transactions</a>
                                   </li>
                                    <li>
                                        <a href="/investors/accounts/approve_loan_investments"><i class="fa fa-circle-o"></i>Approve Loan Investments</a>
                                   </li>
                                </ul>
                            </li>
                            <li>     
                                <a href="/esignatures/view_esignatures_branch"><i class="fa fa-legal"></i><span>E-Signatures</span> </a>
                            </li>
                            <li class="treeview">     
                                <a href="#"><i class="fa fa-paypal"></i> <span>Payroll</span><i class="fa fa-angle-left pull-right"></i></a>
                                <ul class="treeview-menu">
                                    <li>
                                        <a href="/payroll/view_payroll_branch"><i class="fa fa-circle-o"></i>View Payroll</a>
                                   </li>
                                    <li>
                                        <a href="/payroll/select_staff"><i class="fa fa-circle-o"></i>Add Payroll</a>
                                   </li>
                                    <li>
                                        <a href="/payroll/payroll_report"><i class="fa fa-circle-o"></i>Payroll Report</a>
                                   </li>
                                </ul>
                            </li>
                            <li class="treeview">     
                                <a href="#"><i class="fa fa-share"></i> <span>Expenses</span><i class="fa fa-angle-left pull-right"></i></a>
                                <ul class="treeview-menu">
                                    <li>
                                        <a href="/expenses/view_expenses_branch"><i class="fa fa-circle-o"></i>View Expenses</a>
                                   </li>
                                    <li>
                                        <a href="/expenses/add_expense"><i class="fa fa-circle-o"></i>Add Expense</a>
                                   </li>
                                    <li>
                                        <a href="/expenses/add_bulk_expenses_csv"><i class="fa fa-circle-o"></i>Upload Expenses - CSV file</a>
                                   </li>
                                </ul>
                            </li>
                            <li class="treeview">     
                                <a href="#"><i class="fa fa-plus"></i> <span>Other Income</span><i class="fa fa-angle-left pull-right"></i></a>
                                <ul class="treeview-menu">
                                    <li>
                                        <a href="/other_income/view_other_income_branch"><i class="fa fa-circle-o"></i>View Other Income</a>
                                   </li>
                                    <li>
                                        <a href="/other_income/add_other_income"><i class="fa fa-circle-o"></i>Add Other Income</a>
                                   </li>
                                    <li>
                                        <a href="/other_income/add_bulk_other_income_csv"><i class="fa fa-circle-o"></i>Upload Other Income - CSV file</a>
                                   </li>
                                </ul>
                            </li>
                            <li class="treeview">     
                                <a href="#"><i class="fa fa-suitcase"></i> <span>Asset Management</span><i class="fa fa-angle-left pull-right"></i></a>
                                <ul class="treeview-menu">
                                    <li>
                                        <a href="/asset_management/view_asset_management_branch"><i class="fa fa-circle-o"></i>View Asset Management</a>
                                   </li>
                                    <li>
                                        <a href="/asset_management/add_asset_management"><i class="fa fa-circle-o"></i>Add Asset Management</a>
                                   </li>
                                </ul>
                            </li>
                            <li class="treeview">     
                                <a href="#"><i class="fa fa-industry"></i> <span>Reports</span><i class="fa fa-angle-left pull-right"></i></a>
                                <ul class="treeview-menu">
                                    <li>
                                        <a href="/reports/balance_due_report?report_type=borrowers"><i class="fa fa-circle-o"></i>Borrowers Report</a>
                                   </li>
                                    <li>
                                        <a href="/reports/balance_due_report?report_type=loans"><i class="fa fa-circle-o"></i>Loan Report</a>
                                   </li>
                                    <li>
                                        <a href="/reports/loan_arrears_aging_report"><i class="fa fa-circle-o"></i>Loan Arrears Aging Report</a>
                                   </li>
                                    <li>
                                        <a href="/reports/view_collections_report_branch"><i class="fa fa-circle-o"></i>Collections Report</a>
                                   </li>
                                    <li>
                                        <a href="/reports/collector_report"><i class="fa fa-circle-o"></i>Collector Report (Staff)</a>
                                   </li>
                                    <li>
                                        <a href="/reports/deferred_income"><i class="fa fa-circle-o"></i>Deferred Income</a>
                                   </li>
                                    <li>
                                        <a href="/reports/deferred_income_monthly"><i class="fa fa-circle-o"></i>Deferred Income Monthly</a>
                                   </li>
                                    <li>
                                        <a href="/reports/pro_rata_collections_monthly"><i class="fa fa-circle-o"></i>Pro-Rata Collections Monthly</a>
                                   </li>
                                    <li>
                                        <a href="/reports/disbursement_report"><i class="fa fa-circle-o"></i>Disbursement Report</a>
                                   </li>
                                    <li>
                                        <a href="/reports/fees_report"><i class="fa fa-circle-o"></i>Fees Report</a>
                                   </li>
                                    <li>
                                        <a href="/reports/balance_due_report?report_type=loan_officers"><i class="fa fa-circle-o"></i>Loan Officer Report</a>
                                   </li>
                                    <li>
                                        <a href="/reports/balance_due_report?report_type=loan_products"><i class="fa fa-circle-o"></i>Loan Products Report</a>
                                   </li>
                                    <li>
                                        <a href="/reports/mfrs_ratios"><i class="fa fa-circle-o"></i>MFRS Ratios</a>
                                   </li>
                                    <li>
                                        <a href="/reports/monthly_report"><i class="fa fa-circle-o"></i>Monthly Report</a>
                                   </li>
                                    <li>
                                        <a href="/reports/outstanding_report"><i class="fa fa-circle-o"></i>Outstanding Report</a>
                                   </li>
                                    <li>
                                        <a href="/reports/portfolio_at_risk"><i class="fa fa-circle-o"></i>Portfolio At Risk (PAR)</a>
                                   </li>
                                    <li>
                                        <a href="/reports/at_a_glance"><i class="fa fa-circle-o"></i>At a Glance Report</a>
                                   </li>
                                    <li>
                                        <a href="/reports/all_entries"><i class="fa fa-circle-o"></i>All Entries</a>
                                   </li>
                                </ul>
                            </li>
                            <li class="treeview">     
                                <a href="#"><i class="fa fa-book"></i> <span>Accounting</span><i class="fa fa-angle-left pull-right"></i></a>
                                <ul class="treeview-menu">
                                    <li>
                                        <a href="/accounting/view_cash_flow_branch"><i class="fa fa-circle-o"></i>Cash flow Accumulated</a>
                                   </li>
                                    <li>
                                        <a href="/accounting/view_cash_flow_monthly_branch"><i class="fa fa-circle-o"></i>Cash Flow Monthly</a>
                                   </li>
                                    <li>
                                        <a href="/accounting/view_profit_loss_branch"><i class="fa fa-circle-o"></i>Profit / Loss</a>
                                   </li>
                                    <li>
                                        <a href="/accounting/balance_sheet"><i class="fa fa-circle-o"></i>Balance Sheet</a>
                                   </li>
                                    <li>
                                        <a href="/accounting/trial_balance"><i class="fa fa-circle-o"></i>Trial Balance</a>
                                   </li>
                                    <li>
                                        <a href="/accounting/dea/ledger/view_general_ledger_summary"><i class="fa fa-circle-o"></i>General Ledger Summary</a>
                                   </li>
                                    <li>
                                        <a href="/accounting/dea/branch_equity"><i class="fa fa-circle-o"></i>Branch Equity</a>
                                   </li>
                                    <li>
                                        <a href="/accounting/dea/inter_bank_transfers"><i class="fa fa-circle-o"></i>Inter Bank Transfers</a>
                                   </li>
                                    <li>
                                        <a href="/accounting/dea/reconcile/reconcile_entries"><i class="fa fa-circle-o"></i>Reconcile Entries</a>
                                   </li>
                                    <li>
                                        <a href="/accounting/dea/chart_of_account/view_chart_of_accounts"><i class="fa fa-circle-o"></i>Chart of Accounts</a>
                                   </li>
                                    <li>
                                        <a href="/accounting/dea/journal/manual_journal/view_manual_journal"><i class="fa fa-circle-o"></i>Manual Journal</a>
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
                                <div class="input-group" style="width: 100%;">
                                    <div class="input-group-btn">
                                        <button
                                                type="button"
                                                class="btn btn-default dropdown-toggle"
                                                name="category"
                                                id="category"
                                                data-toggle="dropdown"
                                                aria-haspopup="true"
                                                aria-expanded="false"
                                                value="Borrowers">
                                            Borrowers <span class="caret"></span>
                                        </button>
                                        <ul class="dropdown-menu" >
                                            <li><a href="#" class="category">Borrowers</a></li>
                                            <li><a href="#" class="category">Loans</a></li>
                                            <li><a href="#" class="category">Savings</a></li>
                                            <li><a href="#" class="category">Investors</a></li>
                                        </ul>
                                    </div>
                                    <div class="input-group-btn">
                                        <button
                                                type="button"
                                                class="btn btn-default dropdown-toggle"
                                                name="search_options"
                                                id="search_options"
                                                data-toggle="dropdown"
                                                aria-haspopup="true"
                                                aria-expanded="false"
                                                value="Branch #1">
                                            Branch #1 <span class="caret"></span>
                                        </button>
                                        <ul class="dropdown-menu" >
                                            <li><a href="#" class="search_options">Branch #1</a></li>
                                            <li><a href="#" class="search_options">All Branches</a></li>
                                        </ul>
                                    </div>
                                    <input type="text" class="form-control" name="search" id="search" placeholder="Search">
                                    <div class="input-group-btn">
                                        <button type="submit" class="btn btn-default" id="searchSubmit"><i class="fa fa-search" aria-hidden="true"></i></button>
                                    </div>
                                </div>
                        </form>
                        <div class="searchBarResults py-0" id="searchBarResults">
                            <div class="list-group" id="searchResults"></div>
                        </div>
                    </div>
                    <script type="text/template" data-template="searchResultLineHeaderTemplate">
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
                <section class="content-header"><h1>Bank Accounts</h1>
                </section>

                <!-- Main content -->
                <section class="content"><small><a href=" /admin/index">Back to Admin</a></small>
        <div class="well well-am">You can create bank accounts below and then select these bank accounts in categories like Add Loan, Add Repayment, Add Expenses, Add Other Income, Add Savings Transaction, Add Asset Management, Add Payroll, and Add Investor Transaction.<br><br>Then you can visit <b>Accounting</b> (left menu) and view the balances of your bank accounts.</div>
        <div class="box box-info">
            <div class="box-body table-responsive">
            <div class="btn-group-horizontal">
                <a type="button" class="btn bg-olive margin-bottom" href="/accounting/dea/chart_of_account/add_chart_of_account?bank_account=1">Add Bank Account</a>
            </div>
                <table id="view_collectors" class="table table-bordered">
                <thead>
                    <tr class="bg-gray">
                        <th>Name</th>
                        <th>Branch Access</th>
                        <th>Ledger</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Cash</td>
                        <td>Applies to all branches.<br><br><a href="/accounting/dea/bank_accounts/disable_cash_for_branches">If you would like to disable/enable the Cash option for certain branches, click here</a>
                        </td>
                        <td>
                            <a href="/accounting/dea/ledger/account_ledger/view_ledger_for_account?coa_id=3">View</a>
                        </td>
                        <td>
                            Active
                        </td>
                        <td>Locked
                        </td>        
                    </tr>
                    <tr>
                        <td>Operating Account</td>
                        <td>Branch #1
                        </td>
                        <td>
                            <a href="/accounting/dea/ledger/account_ledger/view_ledger_for_account?coa_id=29566">View</a>
                        </td>
                        <td>
                            Active
                        </td>
                        <td>
            <div class="btn-group-vertical">
                
                    <a type="button" class="btn btn-xs btn-default btn-block " href="/accounting/dea/chart_of_account/add_chart_of_account?edit_coa=1&coa_id=29566">Edit</a>
                    @canDelete <a type="button" class="btn btn-xs btn-default btn-block  confirm_action" href="/accounting/dea/bank_accounts/view_bank_accounts?bank_account_action=delete&coa_id=29566" actionconfirm="Delete" >Delete</a> @endcanDelete
            </div>
                        </td>        
                    </tr>
                </tbody>
                </table>
            </div><!-- /.box-body -->
        </div><!-- /.box -->
    <script>
    $( "#pre_loader" ).hide();
    
    </script>
    
                    </section>
                </div><!-- /.content-wrapper -->
            </div><!-- ./wrapper -->
            <script src="/plugins/select2/select2.full.min.js"></script>
            <!-- Bootstrap 3.3.5 -->
            <script src="/bootstrap/js/bootstrap.min.js"></script>
            <!-- AdminLTE App -->
            <script src="/dist/js/app.min.js"></script>
            
    <script src="/include/js/confirm_dialog1.js"></script>  
            <!-- <script src="/include/js/analytics_live.js"></script> -->
<!-- REQUIRED JS SCRIPTS -->
<script type="text/javascript">
$(".numeric").numeric();
$(".positive").numeric({ negative: false });
$(".positive-integer").numeric({ decimal: false, negative: false });
$(".negative-integer").numeric({ decimal: false, negative: true });
$(".decimal-2-places").numeric({ decimalPlaces: 2 });
$(".decimal-4-places").numeric({ decimalPlaces: 4 });
$("#remove").click(
    function(e)
    {
        e.preventDefault();
        $(".numeric,.positive,.positive-integer,.decimal-2-places,.decimal-4-places").removeNumeric();
    }
);
</script>
        <div style="display:none">view_bank_accounts</div>
    </body>
</html>