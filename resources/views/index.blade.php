@extends('layouts.admin')

@section('page-title')
    {{ __('Admin Panel') }}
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

    <style>
        /* ── Page header ─────────────────────────────────────────── */
        .admin-page-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 22px;
        }
        .admin-page-header .page-title {
            font-size: 20px;
            font-weight: 700;
            color: #2c3e50;
            margin: 0;
        }
        .admin-page-header .date-badge {
            background: #0f7b74;
            color: #fff;
            font-size: 12px;
            font-weight: 600;
            padding: 6px 14px;
            border-radius: 4px;
            letter-spacing: 0.5px;
            white-space: nowrap;
        }

        /* ── Card base ───────────────────────────────────────────── */
        .admin-card {
            background: #fff;
            border-radius: 6px;
            box-shadow: 0 1px 4px rgba(0,0,0,0.08);
            margin-bottom: 20px;
            overflow: hidden;
        }
        .admin-card-header {
            padding: 12px 16px 10px;
            border-bottom: 1px solid #f0f0f0;
        }
        .admin-card-header .section-label {
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: #888;
            margin: 0;
            line-height: 1;
        }

        /* Accent colours */
        .accent-blue   { border-left: 4px solid #3498db; }
        .accent-green  { border-left: 4px solid #27ae60; }
        .accent-orange { border-left: 4px solid #e67e22; }
        .accent-teal   { border-left: 4px solid #16a085; }
        .accent-purple { border-left: 4px solid #8e44ad; }
        .accent-pink   { border-left: 4px solid #e91e63; }
        .accent-red    { border-left: 4px solid #c0392b; }
        .accent-indigo { border-left: 4px solid #3f51b5; }
        .accent-slate  { border-left: 4px solid #34495e; }
        .accent-coral  { border-left: 4px solid #e74c3c; }

        /* ── Link list ───────────────────────────────────────────── */
        .admin-link-list {
            list-style: none;
            margin: 0;
            padding: 0;
        }
        .admin-link-list li {
            border-bottom: 1px solid #f5f5f5;
        }
        .admin-link-list li:last-child {
            border-bottom: none;
        }
        .admin-link-list li a {
            font-size: 13px;
            color: #2c3e50;
            text-decoration: none;
            padding: 8px 14px;
            display: block;
            transition: color 0.15s, padding-left 0.15s;
        }
        .admin-link-list li a::before {
            content: '› ';
            color: #bbb;
            transition: color 0.15s;
        }
        .admin-link-list li a:hover {
            color: #1a73e8;
            padding-left: 20px;
            background: #f8faff;
        }
        .admin-link-list li a:hover::before {
            color: #1a73e8;
        }

        /* ── Business open/close button ──────────────────────────── */
        .btn-business {
            display: block;
            width: calc(100% - 28px);
            margin: 10px 14px 12px;
            font-size: 13px;
            font-weight: 600;
            border: none;
            border-radius: 4px;
            padding: 8px 14px;
            text-align: center;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-business-open  { background: #27ae60; color: #fff; }
        .btn-business-open:hover  { background: #219150; color: #fff; }
        .btn-business-close { background: #e74c3c; color: #fff; }
        .btn-business-close:hover { background: #c0392b; color: #fff; }

        /* ── Bulk upload inner grid ───────────────────────────────── */
        .bulk-grid {
            display: flex;
            flex-wrap: wrap;
            padding: 4px 8px 8px;
        }
        .bulk-grid-col {
            width: 33.333%;
            padding: 0 6px;
        }
        @media (max-width: 767px) {
            .bulk-grid-col { width: 100%; }
        }
        .bulk-link {
            font-size: 12.5px;
            color: #2c3e50;
            text-decoration: none;
            display: block;
            padding: 7px 4px;
            border-bottom: 1px solid #f5f5f5;
            transition: color 0.15s, padding-left 0.15s;
        }
        .bulk-link::before {
            content: '↑ ';
            color: #8e44ad;
            font-weight: 700;
        }
        .bulk-link:hover {
            color: #8e44ad;
            padding-left: 6px;
        }

        /* ── Backup action buttons ───────────────────────────────── */
        .backup-actions {
            padding: 10px 14px 14px;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        .backup-actions a,
        .backup-actions button {
            font-size: 13px;
            font-weight: 600;
            border-radius: 4px;
            padding: 7px 18px;
            text-decoration: none;
            border: none;
            cursor: pointer;
        }
        .btn-backup-plain {
            background: #ecf0f1;
            color: #2c3e50;
        }
        .btn-backup-plain:hover { background: #dde1e3; color: #2c3e50; }
        .btn-rollback {
            background: #f39c12;
            color: #fff;
        }
        .btn-rollback:hover { background: #d68910; color: #fff; }
        .btn-factory {
            background: #c0392b;
            color: #fff;
        }
        .btn-factory:hover { background: #a93226; color: #fff; }

        /* ── Section row spacing ─────────────────────────────────── */
        .admin-section-row {
            margin-bottom: 4px;
        }
    </style>
@endpush

@section('content')
<div class="content-wrapper">
    @include('partials.search_bar')

    <section class="content-header">
        <div class="admin-page-header">
            <span class="page-title">Admin Panel</span>
            @php $company = \App\Models\Company::find(auth()->user()?->company_id); @endphp
            <span class="date-badge">Financial Date: {{ $company ? \Carbon\Carbon::parse($company->business_date)->format('Y-m-d') . ' ' . date('H:i:s') : '—' }}</span>
        </div>
    </section>

    <section class="content">

        {{-- ── Row 1: Settings · Manage Staff · Loans ── --}}
        <div class="row admin-section-row">

            {{-- Settings --}}
            <div class="col-sm-4">
                <div class="admin-card">
                    <div class="admin-card-header accent-blue">
                        <p class="section-label">Settings</p>
                    </div>
                    <ul class="admin-link-list">
                        <li><a href="/admin/manage_company">Company Info</a></li>
                        <li><a href="/admin/view_custom_fields">Custom Fields</a></li>
                        <li><a href="/admin/content">Static Content</a></li>
                        <li><a href="/admin/notifications">Notifications</a></li>
                        <li><a href="/admin/credit-rules/edit">Credit Rules</a></li>
                        <li><a href="/admin/payment-gateways">Payment Gateway Configuration</a></li>
                        <li><a href="{{ route('system_configuration.index') }}">System Configuration</a></li>
                        <li><a href="/admin/apikeys">API Keys</a></li>
                        <li><a href="/admin/log-viewer">Log Viewer</a></li>
                        <li><a href="{{ route('admin.account_number_sequences.index') }}">Account Number Sequences</a></li>
                        {{-- <li><a href="/admin/account_settings">Account Settings</a></li> --}}
                        {{-- <li><a href="/admin/api/api_settings">API Settings</a></li> --}}
                        {{-- <li><a href="/admin/form_api/form_api_settings">Web Form Builder and API</a></li> --}}
                    </ul>
                </div>
            </div>

            {{-- Manage Staff --}}
            <div class="col-sm-4">
                <div class="admin-card">
                    <div class="admin-card-header accent-green">
                        <p class="section-label">Manage Staff</p>
                    </div>
                    <ul class="admin-link-list">
                        <li><a href="/staff/view_staff_account">Staff</a></li>
                        <li><a href="/admin/view_staff_roles_account">Staff Roles and Permissions</a></li>
                        <li><a href="/staff/staff_email_notifications">Staff Email Notifications</a></li>
                        <li><a href="/admin/audit_management/view_audit_management">Audit Management</a></li>
                    </ul>
                </div>
            </div>

            {{-- Loans --}}
            <div class="col-sm-4">
                <div class="admin-card">
                    <div class="admin-card-header accent-orange">
                        <p class="section-label">Loans</p>
                    </div>
                    <ul class="admin-link-list">
                        <li><a href="/admin/view_loan_products">Loan Products</a></li>
                        <li><a href="/admin/view_loan_fees">Loan Fees</a></li>
                        {{-- <li><a href="/admin/view_loan_disbursed_by">Loan Disbursed By</a></li> --}}
                        {{-- <li><a href="/admin/view_loan_penalty_settings">Loan Penalty Settings</a></li> --}}
                        {{-- <li><a href="/admin/view_repayment_cycles">Loan Repayment Cycles</a></li> --}}
                        {{-- <li><a href="/admin/view_loan_reminders">Loan Reminder Settings</a></li> --}}
                        {{-- <li><a href="/admin/view_loan_templates">Loan Templates: Applications/Agreements</a></li> --}}
                        {{-- <li><a href="/admin/bulk_update_loans_schedules">Bulk Update Loans Schedules</a></li> --}}
                        {{-- <li><a href="/admin/bulk_update_automated_payments">Bulk Update Loans with Automated Payments</a></li> --}}
                        {{-- <li><a href="/admin/bulk_update_extend_loans_after_maturity">Bulk Update Loans with Extend Loans After Maturity</a></li> --}}
                        {{-- <li><a href="/admin/loan_status/manage_loan_status">Manage Loan Status and Approvals</a></li> --}}
                        {{-- <li><a href="/admin/repricing/view_loan_repricing">Adjust Interest Rates in Middle</a></li> --}}
                        {{-- <li><a href="/admin/otp/otp_settings">Send OTP to Borrower before Loan Disbursement</a></li> --}}
                    </ul>
                </div>
            </div>
        </div>

        {{-- ── Row 2: Manage Branches · Manage Products · Accounting ── --}}
        <div class="row admin-section-row">

            {{-- Manage Branches --}}
            <div class="col-sm-4">
                <div class="admin-card">
                    <div class="admin-card-header accent-teal">
                        <p class="section-label">Manage Branches</p>
                    </div>
                    <ul class="admin-link-list">
                        <li><a href="/admin/view_branches">Branches</a></li>
                        <li><a href="/admin/change_branch">Change Branch</a></li>
                        {{-- <li><a href="/admin/view_branch_holidays">Branch Holidays</a></li> --}}
                    </ul>
                    @php $company = \App\Models\Company::find(auth()->user()?->company_id); @endphp
                    @if ($company && $company->is_business_open)
                        <form method="POST" action="{{ route('business.close') }}"
                              onsubmit="return confirmCloseBusinessPin(this);"
                              style="margin:0;">
                            @csrf
                            <input type="hidden" name="pin" value="">
                            <button type="submit" class="btn-business btn-business-close">&#x25CF; Close Business</button>
                        </form>
                    @elseif ($company)
                        <form method="POST" action="{{ route('business.open') }}"
                              onsubmit="return confirmOpenBusinessPin(this);"
                              style="margin:0;">
                            @csrf
                            <input type="hidden" name="pin" value="">
                            <button type="submit" class="btn-business btn-business-open">&#x25CF; Open Business</button>
                        </form>
                    @endif
                </div>
            </div>

            {{-- Manage Products --}}
            <div class="col-sm-4">
                <div class="admin-card">
                    <div class="admin-card-header accent-indigo">
                        <p class="section-label">Manage Products</p>
                    </div>
                    <ul class="admin-link-list">
                        <li><a href="/admin/view_savings_products?p=savings">Savings Products</a></li>
                        <li><a href="/savings/add_savings_product?p=fixed_deposit">Fixed Deposit Products</a></li>
                        <li><a href="/savings/add_savings_product?p=target_savings">Target Savings Products</a></li>
                        <li><a href="/savings/add_savings_product?p=placement">Placement Products</a></li>
                        <li><a href="{{ route('ngx.gl_mapping.edit') }}">NGX Product</a></li>
                        <li><a href="{{ route('ipo-subscriptions.index') }}">IPO Subscriptions</a></li>
                    </ul>
                </div>
            </div>

            {{-- Accounting --}}
            <div class="col-sm-4">
                <div class="admin-card">
                    <div class="admin-card-header accent-slate">
                        <p class="section-label">Accounting</p>
                    </div>
                    <ul class="admin-link-list">
                        <li><a href="/admin/opening_balances">Opening Balances</a></li>
                        <li><a href="/loan-forms">Loan Application Forms</a></li>
                        <li><a href="{{ route('gl.mapping.index') }}">Action GL Mapping</a></li>
                        <li><a href="{{ route('system-params.index') }}">System GL Mappings</a></li>
                        {{-- <li><a href="/accounting/settings/view_settings">Settings</a></li> --}}
                        {{-- <li><a href="/accounting/dea/bank_accounts/view_bank_accounts">Bank Accounts</a></li> --}}
                        {{-- <li><a href="/accounting/dea/taxes/view_taxes">Taxes</a></li> --}}
                    </ul>
                </div>
            </div>
        </div>

        {{-- ── Row 3: Other Income · Expenses (hidden empties omitted) ── --}}
        <div class="row admin-section-row">

            {{-- Other Income --}}
            <div class="col-sm-4">
                <div class="admin-card">
                    <div class="admin-card-header accent-pink">
                        <p class="section-label">Other Income</p>
                    </div>
                    <ul class="admin-link-list">
                        <li><a href="/admin/view_other_income_types">Other Income Types</a></li>
                    </ul>
                </div>
            </div>

            {{-- Expenses --}}
            <div class="col-sm-4">
                <div class="admin-card">
                    <div class="admin-card-header accent-coral">
                        <p class="section-label">Expenses</p>
                    </div>
                    <ul class="admin-link-list">
                        <li><a href="/admin/view_expense_types">Expense Types</a></li>
                    </ul>
                </div>
            </div>

            {{-- Borrowers: hidden (no active links) --}}
            <div class="col-sm-4" style="display:none;">
                <div class="admin-card">
                    <div class="admin-card-header accent-green">
                        <p class="section-label">Borrowers</p>
                    </div>
                    <ul class="admin-link-list">
                        {{-- <li><a href="/admin/download_borrower_statements">Download Statements/Schedules</a></li> --}}
                        {{-- <li><a href="/admin/format_borrower_reports">Format Borrower Reports</a></li> --}}
                        {{-- <li><a href="/admin/rename_borrower_reports">Rename Borrower Reports</a></li> --}}
                        {{-- <li><a href="/admin/rename_collection_sheet_headings">Rename Collection Sheet Headings</a></li> --}}
                        {{-- <li><a href="/admin/view_loan_officers">Manage Loan Officers</a></li> --}}
                        {{-- <li><a href="/admin/borrowers/invite/invite_borrowers_settings">Invite Borrowers Settings</a></li> --}}
                        {{-- <li><a href="/borrowers/bulk_update_borrowers_with_loan_officers">Bulk Update Borrowers With Loan Officers</a></li> --}}
                        {{-- <li><a href="/borrowers/bulk_move_borrowers_to_another_branch">Bulk Move Borrowers to Another Branch</a></li> --}}
                    </ul>
                </div>
            </div>

            {{-- Repayments: hidden --}}
            {{-- <div style="display:none;"> ... </div> --}}
            {{-- Collateral: hidden --}}
            {{-- Payroll: hidden --}}
            {{-- Asset Management: hidden --}}
            {{-- SMS Settings: hidden --}}
            {{-- Email Settings: hidden --}}
            {{-- E-Signature: hidden --}}
            {{-- Investors: hidden --}}
        </div>

        {{-- ── Mifos Migration — full width ── --}}
        <div class="row">
            <div class="col-sm-12">
                <div class="admin-card">
                    <div class="admin-card-header accent-teal">
                        <p class="section-label">Mifos Migration</p>
                    </div>
                    <div class="bulk-grid">
                        <div class="bulk-grid-col">
                            <a class="bulk-link" href="/admin/bulk_upload_mifos_migration_csv">Migrate Borrowers + Savings from CSV (Mifos)</a>
                            <a class="bulk-link" href="/admin/bulk_upload_mifos_kyc_backfill_csv">Backfill Borrower KYC Details from CSV (Mifos)</a>
                            <a class="bulk-link" href="/admin/bulk_upload_business_application_migration_csv">Migrate Business Applications from CSV</a>
                            <a class="bulk-link" href="/admin/bulk_upload_business_directors_migration_csv">Migrate Business Directors from CSV</a>
                            <a class="bulk-link" href="/admin/bulk_upload_terminal_sub_account_migration_csv">Migrate Terminal Savings Sub-Accounts from CSV</a>
                            <a class="bulk-link" href="/admin/bulk_upload_mifos_transaction_migration_csv">Migrate Transactions from CSV (Mifos)</a>
                            <a class="bulk-link" href="/admin/bulk_upload_mifos_fixed_deposit_migration_csv">Migrate Fixed Deposits from CSV (Mifos)</a>
                            <a class="bulk-link" href="/admin/bulk_upload_target_savings_migration_csv">Migrate Target Savings from CSV (Mifos)</a>
                            <a class="bulk-link" href="/admin/bulk_upload_mifos_document_migration_csv">Migrate Documents &amp; Photos from CSV (Mifos)</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ── Bulk Upload — full width ── --}}
        <div class="row">
            <div class="col-sm-12">
                <div class="admin-card">
                    <div class="admin-card-header accent-purple">
                        <p class="section-label">Bulk Upload &amp; Data Migration</p>
                    </div>
                    <div class="bulk-grid">
                        <div class="bulk-grid-col">
                            <a class="bulk-link" href="/accounting/dea/chart_of_account/bulk_add_chart_of_account">Migrate Chart of Accounts from CSV</a>
                            <a class="bulk-link" href="/admin/opening_balances">Migrate Trial Balance from CSV</a>
                            <a class="bulk-link" href="/admin/bulk_upload_csv">Migrate Borrowers from CSV</a>
                            <a class="bulk-link" href="/savings/add_bulk_savings_csv">Migrate Savings Accounts from CSV</a>
                            <a class="bulk-link" href="/savings_transactions/add_bulk_transactions_csv">Migrate Savings Transactions from CSV</a>
                        </div>
                        <div class="bulk-grid-col">
                            <a class="bulk-link" href="/loans/add_bulk_loans_csv">Migrate Loans from CSV</a>
                            <a class="bulk-link" href="/loans/add_bulk_loan_schedule_csv">Migrate Loan Schedule from CSV</a>
                            <a class="bulk-link" href="{{ route('admin.bulk-schedule-merge.show') }}">Bulk Merge Pre-Start Schedules</a>
                            <a class="bulk-link" href="/repayments/add_bulk_repayments_csv">Migrate Repayments from CSV</a>
                            <a class="bulk-link" href="/expenses/add_bulk_expenses_csv">Migrate Expenses from CSV</a>
                            <a class="bulk-link" href="/fixed-deposits/bulk_upload_csv">Migrate Fixed Deposits from CSV</a>
                        </div>
                        <div class="bulk-grid-col">
                            <a class="bulk-link" href="/posting/bulk_upload_target_savings_csv">Migrate Target Savings from CSV</a>
                            <a class="bulk-link" href="/posting/batch_upload_posting?q=no_post_customer">Migrate Journal Entries from CSV</a>
                            <a class="bulk-link" href="/savings/show_update">Migrate Savings Balances from CSV</a>
                            <a class="bulk-link" href="/fixed-assets/import">Migrate Fixed Assets from CSV</a>
                            <a class="bulk-link" href="{{ route('admin.compare-posting') }}">Compare Posting Files</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ── Backups — full width ── --}}
        <div class="row">
            <div class="col-sm-12">
                <div class="admin-card">
                    <div class="admin-card-header accent-red">
                        <p class="section-label">Backups &amp; System</p>
                    </div>
                    <div class="backup-actions">
                        <a href="/admin/backups/backup_settings" class="btn-backup-plain">Backup Settings</a>

                        <a href="{{ route('business.rollback') }}"
                           class="btn-rollback"
                           onclick="return confirm('Are you sure?')">Rollback Business</a>

                        <a href="{{ route('admin.storage.index') }}"
                           class="btn-backup-plain"
                           title="Migrate local uploads to S3 storage bucket">&#9729; Migrate Files to S3</a>

                        <a href="{{ route('schedule-anomaly.preview') }}"
                           class="btn-backup-plain"
                           title="Detect and correct loan schedules where the sum exceeds the loan amount">&#9881; Schedule Anomaly Corrector</a>

                        @if (optional(optional(auth()->user())->staff)->hasPermission('borrowers_view_otp'))
                        <a href="{{ route('admin.pre_registration_otps.index') }}"
                           class="btn-backup-plain"
                           title="Customer onboarding OTPs (audit-logged)">&#128273; Onboarding OTPs</a>
                        @endif

                        <a href="{{ route('admin.tools.api-tester') }}"
                           class="btn-backup-plain"
                           title="Send a test request to any API endpoint, with correct AES-256-GCM encryption if needed">&#9889; API Payload Tester</a>

                            {{-- Factory reset wipes company data. The controller already refuses to run
                                 it outside `local` env for anyone but one hardcoded super-admin email,
                                 plus a PIN check — this just stops the button being visible (and
                                 clickable into a 403) for everyone else on a live environment. --}}
                            @if (! app()->environment('production') && optional(optional(auth()->user())->staff)->hasPermission('system_factory_reset'))
                            <form method="POST" action="/factory-reset"
                                  onsubmit="return confirmFactoryResetPin(this);"
                                  style="margin:0;">
                                @csrf
                                <input type="hidden" name="pin" value="">
                                <button type="submit" class="btn-factory">Factory Reset</button>
                            </form>
                            @endif

                        {{-- <a onclick="return confirm('Are you sure? This action is irreversible!')" href="/factory-reset">Factory Reset Data</a> --}}
                    </div>
                </div>
            </div>
        </div>

        <script>
            $("#pre_loader").hide();
        </script>

    </section>
</div>
@endsection

@push('script')
    <script src="/plugins/select2/select2.full.min.js"></script>
    <script src="/include/js/confirm_dialog1.js"></script>
    <script src="/include/js/analytics_live.js"></script>
    <script type="text/javascript">
        function confirmFactoryResetPin(form) {
            if (!confirm('Are you sure? All records will be deleted and cannot be reversed!')) {
                return false;
            }
            var pin = prompt('Enter factory reset PIN');
            if (!pin) {
                return false;
            }
            form.querySelector('input[name="pin"]').value = pin;
            return true;
        }

        function confirmCloseBusinessPin(form) {
            if (!confirm('Are you sure you want to close business?')) {
                return false;
            }
            var pin = prompt('Enter PIN to confirm');
            if (!pin) {
                return false;
            }
            form.querySelector('input[name="pin"]').value = pin;
            return true;
        }

        function confirmOpenBusinessPin(form) {
            if (!confirm('Are you sure you want to open business?')) {
                return false;
            }
            var pin = prompt('Enter PIN to confirm');
            if (!pin) {
                return false;
            }
            form.querySelector('input[name="pin"]').value = pin;
            return true;
        }

        $(".numeric").numeric();
        $(".positive").numeric({ negative: false });
        $(".positive-integer").numeric({ decimal: false, negative: false });
        $(".negative-integer").numeric({ decimal: false, negative: true });
        $(".decimal-2-places").numeric({ decimalPlaces: 2 });
        $(".decimal-4-places").numeric({ decimalPlaces: 4 });
        $("#remove").click(function(e) {
            e.preventDefault();
            $(".numeric,.positive,.positive-integer,.decimal-2-places,.decimal-4-places").removeNumeric();
        });
    </script>
    <script type="text/javascript" src="/include/js/a_s.js"></script>

@endpush
