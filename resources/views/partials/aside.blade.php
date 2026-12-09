@php
    $activebranch = activeBranch();
@endphp

@php $active = $active ?? ''; @endphp

<aside class="main-sidebar">
    
    <section class="sidebar">
        @php
            $sidebarCan = fn ($p) => (bool) optional(optional(auth()->user())->staff)->hasPermission($p);
        @endphp

        <ul class="sidebar-menu">
                
                
                <li>
                    <a href="/home/home_branch"><i class="fa fa-tachometer"></i><span>My Dashboard</span> </a>
                </li>
                @if($sidebarCan('borrowers_view_all'))
                <li class="treeview {{ $active == 'borrowers' ? 'active' : '' }} ">
                    <a href="#"><i class="fa fa-users"></i> <span>Customers</span><i
                            class="fa fa-angle-left pull-right"></i></a>
                    <ul class="treeview-menu">
                        <li>
                            <a href="/borrowers/view_applications"><i class="fa fa-folder-open-o"></i>View Loan
                                Applications</a>
                        </li>
                        <li>
                            <a href="/borrowers/view_applications?type=processing"><i
                                    class="fa fa-hourglass-half"></i>Applications To Be Treated</a>
                        </li>
                        <li>
                            <a href="/loan-applications"><i class="fa fa-pencil-square-o"></i>Start New Loan
                                Applications</a>
                        </li>
                        <li>
                            <a href="/borrowers/view_borrowers_branch"><i class="fa fa-users"></i>View Customers</a>
                        </li>
                        <li>
                            <a href="/borrowers/add_borrower"><i class="fa fa-user-plus"></i>Add Customer</a>
                        </li>

                        
                        
                    </ul>
                </li>
                @endif

                @if($sidebarCan('savings_accounts_active'))
                <li class="treeview">
                    <a href="#"><i class="fa fa-pie-chart"></i> <span>Savings</span><i
                            class="fa fa-angle-left pull-right"></i></a>
                    <ul class="treeview-menu">
                        <li>
                            <a href="/savings/view_savings_branch"><i class="fa fa-database"></i>View Savings
                                Accounts</a>
                        </li>
                        <li>
                            <a href="/savings/add_savings_account_branch"><i class="fa fa-plus"></i>Add Savings
                                Account</a>
                        </li>
                        <li>
                            <a href="/savings/savings_charts"><i class="fa fa-area-chart"></i>Savings Charts</a>
                        </li>
                        <li>
                            <a href="/savings/savings_report"><i class="fa fa-file-text"></i>Savings Report</a>
                        </li>
                        <li>
                            <a href="/savings/savings_products_report"><i class="fa fa-tags"></i>Savings Products
                                Report</a>
                        </li>
                        <li>
                            <a href="/savings/savings_fee_report"><i class="fa fa-percent"></i>Savings Fee Report</a>
                        </li>
                        <li>
                            <a href="/savings/cash_source/view_cash_sources"><i class="fa fa-lock"></i>Cash Safe
                                Management</a>
                        </li>
                    </ul>
                </li>
                @endif

                @if($sidebarCan('borrowers_view_all'))
                <li class="treeview {{ $active == 'borrowers' ? 'active' : '' }} ">
                    <a href="#"><i class="fa fa-briefcase"></i> <span>Merchants</span><i
                            class="fa fa-angle-left pull-right"></i></a>
                    <ul class="treeview-menu">
                        <li>
                            <a href="/businesses"><i class="fa fa-building-o"></i><span>Businesses</span> </a>
                        </li>
                        <li>
                            <a href="/terminals"><i class="fa fa-th"></i><span>Terminals</span> </a>
                        </li>
                    </ul>
                </li>
                @endif

                @if($sidebarCan('debit_cards_manage'))
                <li class="treeview {{ $active == 'borrowers' ? 'active' : '' }} ">
                    <a href="#"><i class="fa fa-briefcase"></i> <span>Debit Cards</span><i
                            class="fa fa-angle-left pull-right"></i></a>
                    <ul class="treeview-menu">

                        <li>
                            <a href="{{ route('admin.cards.index') }}"><i class="fa fa-id-card-o"></i>Card
                                Requests</a>
                        </li>
                        <li>
                            <a href="{{ route('admin.cards.inventory') }}"><i class="fa fa-archive"></i>Card
                                Inventory</a>
                        </li>
                        <li>
                            <a href="{{ route('admin.cards.supply') }}"><i class="fa fa-download"></i>Providus
                                Supply</a>
                        </li>
                    </ul>
                </li>
                @endif

            @if($sidebarCan('fraud_review_view'))
            <li>
                <a href="{{ route('admin.fraud_review.activity') }}"><i class="fa fa-shield"></i> <span>Fraud Review</span></a>
            </li>
            @endif

            @if($sidebarCan('inward_suspense_view'))
            <li>
                <a href="{{ route('admin.inward_suspense.index') }}"><i class="fa fa-pause-circle"></i> <span>Inward Suspense</span></a>
            </li>
            @endif

            @if($sidebarCan('maker_checker_view_all'))
            <li>
                <a href="{{ route('admin.approvals.index') }}"><i class="fa fa-check-square-o"></i> <span>Approval Queue</span></a>
            </li>
            @endif

                @if($sidebarCan('referrals_view_all'))
                <li class="treeview">
                    <a href="#"><i class="fa fa-share-alt"></i> <span>Referrals</span><i
                            class="fa fa-angle-left pull-right"></i></a>
                    <ul class="treeview-menu">
                        <li>
                            <a href="{{ route('admin.referrals.referred') }}"><i class="fa fa-users"></i>Referred Customers</a>
                        </li>
                        <li>
                            <a href="{{ route('admin.referrals.signups') }}"><i class="fa fa-gift"></i>Signup Bonuses</a>
                        </li>
                        <li>
                            <a href="{{ route('admin.referrals.settings') }}"><i class="fa fa-cog"></i>Referral
                                Settings</a>
                        </li>
                    </ul>
                </li>
                @endif

                @if($sidebarCan('watchlist_view_all'))
                <li class="treeview">
                    <a href="#"><i class="fa fa-exclamation-triangle"></i> <span>Watch List</span><i
                            class="fa fa-angle-left pull-right"></i></a>
                    <ul class="treeview-menu">
                        <li>
                            <a href="{{ route('admin.watchlist.index') }}"><i class="fa fa-users"></i>Watchlisted
                                Customers</a>
                        </li>
                        <li>
                            <a href="{{ route('admin.watchlist.transactions') }}"><i
                                    class="fa fa-list-alt"></i>Flagged Transactions</a>
                        </li>
                    </ul>
                </li>
                @endif

                @if($sidebarCan('pricing_plans_view'))
                <li>
                    <a href="{{ route('admin.pricing_plans.index') }}"><i class="fa fa-tags"></i> <span>Pricing
                            Concession</span></a>
                </li>
                @endif

                @if($sidebarCan('account_number_sequences_manage'))
                <li class="{{ request()->is('admin/account-number-sequences*') ? 'active' : '' }}">
                    <a href="{{ route('admin.account_number_sequences.index') }}"><i class="fa fa-hashtag"></i>
                        <span>Account No. Sequences</span></a>
                </li>
                @endif

                @if($sidebarCan('transaction_monitor_view_all'))
                <li>
                    <a href="{{ route('admin.transaction_monitor.index') }}"><i class="fa fa-broadcast-tower"></i>
                        <span>Transaction Monitor</span></a>
                </li>
                @endif

                @if($sidebarCan('settlement_float_view'))
                <li class="{{ request()->is('admin/settlement-float*') ? 'active' : '' }}">
                    <a href="{{ route('admin.settlement_float.index') }}"><i class="fa fa-battery-half"></i>
                        <span>CIP Float Balance</span></a>
                </li>
                @endif

                @if($sidebarCan('nip_transactions_view_all'))
                <li class="treeview">
                    <a href="#"><i class="fa fa-exchange"></i> <span>NIP Transactions</span><i
                            class="fa fa-angle-left pull-right"></i></a>
                    <ul class="treeview-menu">
                        <li>
                            <a href="{{ route('admin.nip.inward') }}"><i class="fa fa-arrow-down"></i>Inward
                                Transactions</a>
                        </li>
                        <li>
                            <a href="{{ route('admin.nip.outward') }}"><i class="fa fa-arrow-up"></i>Outward
                                Transactions</a>
                        </li>
                    </ul>
                </li>
                @endif

                <li class="{{ request()->is('admin/ipo-subscriptions*') ? 'active' : '' }}">
                    <a href="{{ route('admin.offer_subscriptions.index') }}"><i class="fa fa-line-chart"></i>
                        <span>IPO Subscriptions</span></a>
                </li>


                @if($sidebarCan('loans_current_loans'))
                <li class="treeview">
                    <a href="#"><i class="fa fa-university"></i> <span>Loans</span><i
                            class="fa fa-angle-left pull-right"></i></a>
                    <ul class="treeview-menu">
                        <li>
                            <a href="/loans/view_loans_branch"><i class="fa fa-list-alt"></i>View All Loans</a>
                        </li>
                        <li>
                            <a href="/loans/add_loan"><i class="fa fa-plus-circle"></i>Add Loan</a>
                        </li>

                        <li>
                            <a href="/loans/due_loans"><i class="fa fa-clock-o"></i>Due Loans</a>
                        </li>
                        <li>
                            <a href="/loans/missed_repayments"><i class="fa fa-exclamation-circle"></i>Missed
                                Repayments</a>
                        </li>
                        <li>
                            <a href="/loans/arrears_loans"><i class="fa fa-warning"></i>Loans in Arrears</a>
                        </li>
                        <li>
                            <a href="/loans/view_loans_past_maturity_date_branch"><i
                                    class="fa fa-calendar-times-o"></i>Past Maturity Date</a>
                        </li>
                        <li>
                            <a href="/loans/loan_calculator"><i class="fa fa-calculator"></i>Loan Calculator</a>
                        </li>
                        <li>
                            <a href="/loans/close"><i class="fa fa-lock"></i>Close Multiple Loan</a>
                        </li>
                        <li>
                            <a href="/guarantors/view_guarantors_branch"><i class="fa fa-shield"></i>Guarantors</a>
                        </li>
                        @if($sidebarCan('reports_view_all'))
                            <li>
                                <a href="/reports/credit-team-performance"><i class="fa fa-bar-chart"></i>Credit Team
                                    Performance</a>
                            </li>
                        @endif
                        
                    </ul>
                </li>
                @endif

                @if($sidebarCan('borrowers_create'))
                <li class="treeview">
                    <a href="#"><i class="fa fa-upload"></i> <span>Bulk Upload</span><i
                            class="fa fa-angle-left pull-right"></i></a>
                    <ul class="treeview-menu">
                        <li>
                            <a href="/admin/bulk_upload_csv"><i class="fa fa-users"></i>Bulk Upload Customers</a>
                        </li>
                        <li>
                            <a href="/savings/add_bulk_savings_csv"><i class="fa fa-credit-card"></i>Bulk Upload
                                Savings Accounts</a>
                        </li>
                        <li>
                            <a href="/loans/add_bulk_loans_csv"><i class="fa fa-calendar"></i>Bulk Upload Loans</a>
                        </li>
                        <li>
                            <a href="/posting/batch_upload_posting"><i class="fa fa-upload"></i>Batch Upload
                                Posting</a>
                        </li>
                    </ul>
                </li>
                @endif
                @if($sidebarCan('repayments_processing_loans'))
                <li class="treeview">
                    <a href="#"><i class="fa fa-exchange"></i> <span>Repayments</span><i
                            class="fa fa-angle-left pull-right"></i></a>
                    <ul class="treeview-menu">
                        <li>
                            <a href="/repayments/view_repayments_branch"><i class="fa fa-eye"></i>View Repayments</a>
                        </li>
                        
                        <li>
                            <a href="/repayments/add_bulk_repayments_csv"><i class="fa fa-upload"></i>Upload
                                Repayments - CSV file</a>
                        </li>
                        <li>
                            <a href="/repayments/add_loan_repayments_csv"><i class="fa fa-cloud-upload"></i>Upload
                                Repayments Deposits</a>
                        </li>
                        <li>
                            <a href="/repayments/approve_repayments_branch"><i
                                    class="fa fa-check-square-o"></i>Approve Repayments</a>
                        </li>

                        
                    </ul>
                </li>
                @endif

                
                @if($sidebarCan('calendar_view_all'))
                <li>
                    <a href="/calendar/view_calendar"><i class="fa fa-calendar-check-o"></i><span>Calendar</span> </a>
                </li>
                @endif
                
                

                @if($sidebarCan('expenses_view_all'))
                <li class="treeview">
                    <a href="#"><i class="fa fa-minus-square"></i> <span>Expenses</span><i
                            class="fa fa-angle-left pull-right"></i></a>
                    <ul class="treeview-menu">
                        <li>
                            <a href="/expenses/view_expenses_branch"><i class="fa fa-eye"></i>View Expenses</a>
                        </li>
                        <li>
                            <a href="/expenses/add_expense"><i class="fa fa-plus-square"></i>Add Expense</a>
                        </li>
                        <li>
                            <a href="/expenses/add_bulk_expenses_csv"><i class="fa fa-file-excel-o"></i>Upload
                                Expenses - CSV file</a>
                        </li>
                    </ul>
                </li>
                @endif

                @if($sidebarCan('treasury_bills_view_all'))
                <li class="treeview">
                    <a href="#"><i class="fa fa-bar-chart"></i> <span>Treasury Bills</span><i
                            class="fa fa-angle-left pull-right"></i></a>
                    <ul class="treeview-menu">
                        <li>
                            <a href="/treasury_bills"><i class="fa fa-area-chart"></i>View T-Bills</a>
                        </li>
                        <li>
                            <a href="/treasury_bills/create"><i class="fa fa-plus-circle"></i>Add T-Bill</a>
                        </li>

                    </ul>
                </li>
                @endif

                @if($sidebarCan('savings_accounts_active'))
                <li class="treeview">
                    <a href="#"><i class="fa fa-bullseye"></i> <span>Target Savings</span><i
                            class="fa fa-angle-left pull-right"></i></a>
                    <ul class="treeview-menu">
                        <li>
                            <a href="/target-savings"><i class="fa fa-eye"></i>View Target Savings</a>
                        </li>
                        <li>
                            <a href="/target-savings/add"><i class="fa fa-plus-square-o"></i>Add Target Savings</a>
                        </li>
                        <li>
                            <a href="/exit-requests?product_type=target_savings"><i
                                    class="fa fa-check-square-o"></i>Payout
                                Approvals</a>
                        </li>
                    </ul>
                </li>
                @endif

                @if($sidebarCan('fixed_deposits_view_all'))
                <li class="treeview">
                    <a href="#"><i class="fa fa-archive"></i> <span>Fixed Deposit</span><i
                            class="fa fa-angle-left pull-right"></i></a>
                    <ul class="treeview-menu">
                        <li>
                            <a href="/fixed-deposits"><i class="fa fa-eye"></i>View Fixed Deposit</a>
                        </li>
                        <li>
                            <a href="/fixed-deposits/add"><i class="fa fa-plus"></i>Add Fixed Deposit</a>
                        </li>
                        <li>
                            <a href="/exit-requests?product_type=fixed_deposit"><i
                                    class="fa fa-check-square-o"></i>Payout
                                Approvals</a>
                        </li>

                    </ul>
                </li>
                @endif

                @if($sidebarCan('fixed_deposits_view_all'))
                <li class="treeview">
                    <a href="#"><i class="fa fa-map-marker"></i> <span>Placement</span><i
                            class="fa fa-angle-left pull-right"></i></a>
                    <ul class="treeview-menu">
                        <li>
                            <a href="/placement"><i class="fa fa-eye"></i>View Placements</a>
                        </li>
                        <li>
                            <a href="/placement/add"><i class="fa fa-plus"></i>Add Placement</a>
                        </li>

                    </ul>
                </li>
                @endif

                @if($sidebarCan('account_settings_edit_company_info'))
                <li class="treeview">
                    <a href="#"><i class="fa fa-bolt"></i> <span>Bills Payment</span><i
                            class="fa fa-angle-left pull-right"></i></a>
                    <ul class="treeview-menu">
                        <li>
                            <a href="/bill-providers"><i class="fa fa-list"></i>View Providers</a>
                        </li>
                        <li>
                            <a href="/bill-providers/create"><i class="fa fa-plus-circle"></i>Add New Provider</a>
                        </li>
                        <li>
                            <a href="/bill-routing"><i class="fa fa-random"></i>Bill Routing</a>
                        </li>

                    </ul>
                </li>
                @endif

                
                @if($sidebarCan('assets_view_all'))
                <li class="treeview">
                    <a href="#"><i class="fa fa-cubes"></i> <span>Asset Management</span><i
                            class="fa fa-angle-left pull-right"></i></a>
                    <ul class="treeview-menu">
                        <li>
                            <a href="/fixed-assets"><i class="fa fa-desktop"></i>View Assets</a>
                        </li>
                        <li>
                            <a href="/fixed-assets/create"><i class="fa fa-plus-circle"></i>Add Asset</a>
                        </li>
                    </ul>
                </li>
                @endif
                @if($sidebarCan('reports_view_all'))
                <li class="treeview">
                    <a href="#"><i class="fa fa-line-chart"></i> <span>Reports</span><i
                            class="fa fa-angle-left pull-right"></i></a>
                    <ul class="treeview-menu">
                        <li>
                            <a href="/reports/balance_due_report?report_type=borrowers"><i
                                    class="fa fa-user-o"></i>Customers Report</a>
                        </li>
                        <li>
                            <a href="/reports/balance_due_report?report_type=loans"><i
                                    class="fa fa-file-text"></i>Loan Report</a>
                        </li>
                        
                        <li>
                            <a href="/reports/view_collections_report_branch"><i class="fa fa-inbox"></i>Collections
                                Report</a>
                        </li>
                        
                        
                        
                        
                        
                        
                        <li>
                            <a href="/reports/balance_due_report?report_type=loan_officers"><i
                                    class="fa fa-id-badge"></i>Loan Officer Report</a>
                        </li>
                        <li>
                            <a href="/reports/balance_due_report?report_type=loan_products"><i
                                    class="fa fa-cubes"></i>Loan Products Report</a>
                        </li>
                        
                        <li>
                            <a href="/reports/monthly_report"><i class="fa fa-calendar-o"></i>Monthly Report</a>
                        </li>
                        <li>
                            <a href="/reports/outstanding_report"><i class="fa fa-exclamation"></i>Outstanding
                                Report</a>
                        </li>
                        <li>
                            <a href="/reports/portfolio_at_risk"><i class="fa fa-pie-chart"></i>Portfolio At Risk
                                (PAR)</a>
                        </li>
                        <li>
                            <a href="/report/export"><i class="fa fa-download"></i>Export Report</a>
                        </li>
                        
                        
                    </ul>
                </li>
                @endif
                @if($sidebarCan('chart_of_accounts_view_all'))
                <li class="treeview">
                    <a href="#"><i class="fa fa-balance-scale"></i> <span>Accounting</span><i
                            class="fa fa-angle-left pull-right"></i></a>
                    <ul class="treeview-menu">
                        {{-- <li>
            <a href="/accounting/view_cash_flow_branch"><i class="fa fa-circle-o"></i>Cash flow Accumulated</a>
          </li> --}}
                        {{-- <li>
            <a href="/accounting/view_cash_flow_monthly_branch"><i class="fa fa-circle-o"></i>Cash Flow Monthly</a>
          </li> --}}
                        <li>
                            <a href="/accounting/view_profit_loss_branch"><i class="fa fa-line-chart"></i>Profit /
                                Loss</a>
                        </li>
                        <li>
                            <a href="/accounting/balance_sheet"><i class="fa fa-columns"></i>Balance Sheet</a>
                        </li>
                        <li>
                            <a href="/accounting/trial_balance"><i class="fa fa-sliders"></i>Trial Balance</a>
                        </li>
                        <li>
                            <a href="/accounting/dea/ledger/view_general_ledger_summary"><i
                                    class="fa fa-table"></i>General Ledger Summary</a>
                        </li>
                        
                        
                        
                        <li>
                            <a href="/accounting/dea/chart_of_account/view_chart_of_accounts"><i
                                    class="fa fa-sitemap"></i>Chart of Accounts</a>
                        </li>
                        <li>
                            <a href="/accounting/dea/journal/manual_journal/view_manual_journal"><i
                                    class="fa fa-pencil"></i>Manual Journal</a>
                        </li>
                        <li>
                            <a href="/accounting/dea/journal/manual_journal/view_journal_entries"><i
                                    class="fa fa-book"></i>Journal Entries</a>
                        </li>
                    </ul>
                </li>
                @endif

                @if($sidebarCan('journals_post'))
                <li class="treeview">
                    <a href="#"><i class="fa fa-random"></i> <span>Posting Management</span><i
                            class="fa fa-angle-left pull-right"></i></a>
                    <ul class="treeview-menu">
                        <li>
                            <a href="/posting/gl_posting"><i class="fa fa-exchange"></i>Single Posting GL To GL</a>
                        </li>
                        <li>
                            <a href="/posting/batch_customer_posting"><i class="fa fa-users"></i>Batch Customer
                                Posting</a>
                        </li>
                        <li>
                            <a href="/posting/batch_customer_posting/backdated"><i class="fa fa-users"></i>Back Dated
                                Posting</a>
                        </li>
                        <li>
                            <a href="/posting/batch_upload_posting"><i class="fa fa-upload"></i>Batch Upload
                                Posting</a>
                        </li>
                        <li>
                            <a href="/posting/gl_posting/fund_transfer"><i class="fa fa-paper-plane"></i>Fund Transfer
                                Posting</a>
                        </li>
                    </ul>
                </li>
                @endif

                @if($sidebarCan('reports_view_all'))
                <li class="treeview">
                    <a href="#"><i class="fa fa-area-chart"></i> <span>Operations Reports</span><i
                            class="fa fa-angle-left pull-right"></i></a>
                    <ul class="treeview-menu">
                        <li>
                            <a href="/reports/individual_customers"><i class="fa fa-user"></i>Individual Customers
                                Report</a>
                        </li>
                        <li>
                            <a href="/reports/corporate_customers"><i class="fa fa-building"></i>Corporate Customers
                                Report</a>
                        </li>
                        <li>
                            <a href="/reports/accounts"><i class="fa fa-briefcase"></i>All Accounts Report</a>
                        </li>
                        <li>
                            <a href="/reports/fixed-deposits"><i class="fa fa-archive"></i>Fixed Deposit Reports</a>
                        </li>
                        <li>
                            <a href="/reports/callover"><i class="fa fa-phone"></i>CallOver Reports</a>
                        </li>
                        <li>
                            <a href="/reports/icad"><i class="fa fa-shield"></i>ICAD Reports</a>
                        </li>
                        <li>
                            <a href="/reports/end_of_day_transactions"><i class="fa fa-list-alt"></i>End Of Day
                                Transactions</a>
                        </li>
                        <li>
                            <a href="/transactions/global"><i class="fa fa-exchange"></i>All Transactions</a>
                        </li>
                    </ul>
                </li>
                @endif

                @if($sidebarCan('reports_view_all'))
                <li class="treeview">
                    <a href="#"><i class="fa fa-search"></i> <span>Credit Reports</span><i
                            class="fa fa-angle-left pull-right"></i></a>
                    <ul class="treeview-menu">
                        <li>
                            <a href="/reports/disbursed_loans_report"><i class="fa fa-check-circle"></i>Disbursed
                                Loans Report</a>
                        </li>
                        <li>
                            <a href="/reports/par_report"><i class="fa fa-pie-chart"></i>PAR Report</a>
                        </li>
                        <li>
                            <a href="/reports/credit_bureau_report"><i class="fa fa-database"></i>Credit Bureau
                                Report</a>
                        </li>
                        <li>
                            <a href="/reports/loan_provisioning_report"><i class="fa fa-clipboard"></i>Loan
                                Provisioning Report</a>
                        </li>
                    </ul>
                </li>
                @endif

                @if($sidebarCan('whatsapp_bot_manage'))
                <li class="{{ request()->is('admin/bot') || request()->is('admin/bot/chat*') ? 'active' : '' }}">
                    <a href="{{ route('admin.bot.index') }}">
                        <i class="fa fa-comments-o"></i>
                        <span>In-App Bot</span>
                    </a>
                </li>
                @endif

                @if($sidebarCan('whatsapp_bot_manage'))
                <li class="{{ request()->is('admin/bot-faqs*') ? 'active' : '' }}">
                    <a href="{{ route('admin.bot-faqs.index') }}">
                        <i class="fa fa-question-circle"></i>
                        <span>Bot FAQ Library</span>
                    </a>
                </li>
                @endif

                @if($sidebarCan('whatsapp_manage'))
                <li class="{{ request()->is('admin/whatsapp*') ? 'active' : '' }}">
                    <a href="{{ route('admin.whatsapp.index') }}">
                        <i class="fa fa-whatsapp"></i>
                        <span>WhatsApp Bot</span>
                    </a>
                </li>
                @endif
        </ul>

    </section>
</aside>
<div class="rex-sidebar-backdrop"></div>

<style>
    /* Phones: the sidebar is an off-canvas drawer that slides over the page. */
    @media (max-width: 767px) {
        .main-sidebar {
            position: fixed;
            top: 0;
            bottom: 0;
            width: 270px !important;
            max-width: 85vw;
            padding-top: 10px;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
            z-index: 1050;
            transform: translateX(-100%);
        }
        .sidebar-open .main-sidebar {
            transform: translateX(0);
            box-shadow: 0 0 40px rgba(15, 23, 42, 0.25);
        }
        .sidebar-open .content-wrapper,
        .sidebar-open .right-side,
        .sidebar-open .main-footer {
            transform: none;
        }
        .sidebar-open .rex-sidebar-backdrop {
            display: block;
        }
        body.sidebar-open {
            overflow: hidden;
        }
    }
    .rex-sidebar-backdrop {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 1040;
        background: rgba(15, 23, 42, 0.45);
    }
</style>

<script>
    // Mobile sidebar toggle. AdminLTE's app.min.js (which normally provides this)
    // is intentionally not loaded, so the hamburger needs its own handler.
    (function() {
        const mobileQuery = window.matchMedia('(max-width: 767px)');

        const setOpen = (open) => {
            document.body.classList.toggle('sidebar-open', open);
            document.querySelectorAll('.main-header .sidebar-toggle').forEach((toggle) => {
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        };

        document.addEventListener('click', function(e) {
            if (e.target.closest('.main-header .sidebar-toggle')) {
                e.preventDefault();
                if (mobileQuery.matches) {
                    setOpen(!document.body.classList.contains('sidebar-open'));
                }
                return;
            }

            if (e.target.closest('.rex-sidebar-backdrop')) {
                setOpen(false);
            }
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && document.body.classList.contains('sidebar-open')) {
                setOpen(false);
            }
        });

        mobileQuery.addEventListener('change', function(e) {
            if (!e.matches) {
                setOpen(false);
            }
        });
    })();
</script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const sidebarMenu = document.querySelector('.sidebar-menu');

        if (!sidebarMenu) {
            return;
        }

        const normalizePath = (path) => {
            if (!path) return '/';
            const cleanPath = path.split('?')[0].split('#')[0];
            return cleanPath.replace(/\/+$/, '') || '/';
        };

        const currentPath = normalizePath(window.location.pathname);

        // Make any server-side active treeview visible even if JS previously set inline display:none.
        sidebarMenu.querySelectorAll('li.treeview.active > ul.treeview-menu').forEach((menu) => {
            menu.classList.add('menu-open');
            menu.style.display = 'block';
        });

        sidebarMenu.querySelectorAll('a[href]').forEach((link) => {
            const href = link.getAttribute('href');
            if (!href || href === '#' || href.startsWith('javascript:')) {
                return;
            }

            const linkPath = normalizePath(href);
            const isExactMatch = currentPath === linkPath;
            const isNestedMatch = linkPath !== '/' && currentPath.startsWith(linkPath + '/');

            if (!isExactMatch && !isNestedMatch) {
                return;
            }

            link.classList.add('active');

            let node = link.parentElement;
            while (node) {
                if (node.classList.contains('treeview')) {
                    node.classList.add('active');
                    const childMenu = node.querySelector('ul.treeview-menu');
                    if (childMenu) {
                        childMenu.classList.add('menu-open');
                        childMenu.style.display = 'block';
                    }
                }
                node = node.parentElement ? node.parentElement.closest('li') : null;
            }
        });
    });

    // AdminLTE treeview can get double-bound after merges/custom scripts.
    // Rebind once after full page load so submenu clicks don't immediately reverse.
    window.addEventListener('load', function() {
        if (!window.jQuery) {
            return;
        }

        const $doc = window.jQuery(document);

        $doc.off('click', '.sidebar li a');
        $doc.on('click.rexSidebar', '.sidebar li a', function(e) {
            const $link = window.jQuery(this);
            const $submenu = $link.next('.treeview-menu');

            if (!$submenu.length) {
                return;
            }

            e.preventDefault();

            const $parentItem = $link.parent('li');
            const $rootMenu = $link.parents('ul').first();
            const animationSpeed = 200;

            if ($submenu.is(':visible')) {
                $submenu.stop(true, true).slideUp(animationSpeed).removeClass('menu-open');
                $parentItem.removeClass('active');
                return;
            }

            $rootMenu.find('ul:visible').not($submenu).stop(true, true).slideUp(animationSpeed)
                .removeClass('menu-open')
                .parent('li').removeClass('active');

            $submenu.stop(true, true).slideDown(animationSpeed).addClass('menu-open');
            $parentItem.addClass('active');
        });
    });
</script>
