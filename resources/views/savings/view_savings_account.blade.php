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
            <h1>View Savings Borrower</h1>
        </section>

        <!-- Main content -->
        <section class="content">
            @php
                $borrower = $savings->borrower;
                $loans = $loans ?? collect();
                $totalPastDuePrincipal = (float) $loans->sum('past_due_principal');
                $totalPastDueInterest = (float) $loans->sum('past_due_interest');
                $totalPastDue = $totalPastDuePrincipal + $totalPastDueInterest;
            @endphp
            <div class="box box-widget">
                <div class="box-header with-border">
                    <div class="row">
                        <div class="col-sm-4">
                            <div class="user-block">
                                <img class="img-circle" src="/images/face_image_placeholder.png">
                                <span class="username">
                                    {{ $savings->display_name }}
                                </span>
                                @if (null !== $borrower)
                                    <span class="description" style="font-size:13px; color:#000000"><a
                                            href="/borrowers/groups/view_group_details?group_id={{ $borrower->GroupId() }}">{{ $borrower->GroupName() }}</a><br>{{ $savings->account_number }}
                                        @if ($savings->old_account_number)
                                            <br><span style="color:#888;font-size:12px;">Old A/C:
                                                {{ $savings->old_account_number }}</span>
                                        @endif
                                        <br>
                                    </span>
                                @endif
                            </div><!-- /.user-block -->
                        </div><!-- /.col -->
                        <div class="col-sm-4">
                            <div class="btn-group-horizontal">
                                <a type="button" class="btn bg-navy margin-right"
                                    href="/loans/view_loans_borrower?borrower_id={{ $savings->borrower_id }}">View All
                                    Loans</a><a type="button" class="btn bg-blue"
                                    href="/savings/view_savings_borrower?borrower_id={{ $savings->borrower_id }}">View
                                    Savings</a>
                            </div>
                            </ul>
                        </div>
                        <div class="col-sm-4">
                        </div>
                    </div><!-- /.row -->
                </div>
                <div id="borrower_box_module">
                    <div class="collapse" id="collapseExample" aria-expanded="false">
                        <div class="box-header">
                            <div class="row">
                                <div class="col-sm-4">
                                    <div class="user-block">
                                        <span class="description" style="font-size:13px; color:#000000">
                                            @if (!empty($canEditSavings))
                                                <a
                                                    href="/savings/add_savings_account_branch?edit_savings=1&savings_id={{ $savings->id }}">Edit</a>
                                            @endif
                                            @if (!empty($canEditSavings) && !empty($canDeleteSavings))
                                                |
                                            @endif
                                            @if (!empty($canDeleteSavings) && auth()->user()?->staff?->hasPermission('records_delete'))
                                                <a href="/savings/delete_savings?savings_id={{ $savings->id }}"
                                                    class="confirm_action" actionconfirm="Delete">Delete</a>
                                            @endif
                                            @if (!empty($canEditSavings) || !empty($canDeleteSavings))
                                                <br>
                                            @endif
                                            <a href="#">{{ $savings->savings_product?->product_name }}</a>
                                            @if ($savings->old_account_number)
                                                <br>Old Account No: {{ $savings->old_account_number }}
                                            @endif
                                            <br>Savings Available Balance: &#8358;
                                            {{ number_format($savings->available_balance, 2, '.') }}
                                            <br>Savings Ledger Balance: &#8358;
                                            {{ number_format($savings->ledger_balance, 2, '.') }}
                                            <br>Create Date: {{ date('F d, Y', strtotime($savings->created_at)) }}

                                            <br>Credit Score:
                                            {{ $borrower?->credit_score ?? '' }}

                                            <br>KYC Level: Tier {{ $savings->account_tier ?? 1 }}
                                            @if ($borrower)
                                                <a href="#" data-toggle="modal" data-target="#modal-kyc-tier"
                                                    class="btn btn-xs"
                                                    style="background:#28a745; color:#fff; margin-left:4px;">Edit</a>
                                            @endif

                                            <br>{{ $borrower?->company?->company_name ?? '' }},
                                            {{ $borrower?->working_status ?? '' }}

                                            @php
                                                $officer = $savings && $borrower ? $borrower->officer : null;
                                            @endphp
                                            <br>
                                            Loan Officer:
                                            {{ $officer ? $officer->first_name . ' ' . $officer->last_name : ' ' }}

                                        </span>
                                    </div><!-- /.user-block -->
                                </div><!-- /.col -->
                                <div class="col-sm-4">
                                    <ul class="list-unstyled">
                                        <li><b>Address:</b>
                                            {{ $borrower?->address ?? '' }}</li>
                                        <li><b>City:</b> {{ $borrower?->city ?? '' }}
                                        </li>
                                        <li><b>Province:</b>
                                            {{ $borrower?->state ?? '' }}
                                        </li>
                                        <li><b>Zipcode:</b>
                                            {{ $borrower?->zipcode ?? '' }}</li>
                                        <li><b>Amount Requested:</b>
                                            {{ $borrower ? $borrower->CurrentLoanAmountRequested() : '' }}
                                        </li>
                                    </ul>
                                </div>
                                <div class="col-sm-4">
                                    <ul class="list-unstyled">
                                        <li><b>Landline:</b>
                                            {{ $borrower?->phone ?? '' }}
                                        </li>
                                        <li><b>Email:</b> <a
                                                onClick="javascript:window.open('mailto:{{ $borrower?->email ?? '' }}', 'mail');event.preventDefault()"
                                                href="mailto:{{ $borrower?->email ?? '' }}">{{ $borrower?->email ?? '' }}</a>
                                            <div class="btn-group-horizontal">
                                                <!-- <a type="button" class="btn-xs bg-red" href="/send_messages/send_email_to_borrower?borrower_id={{ $savings->borrower_id }}&show_savings_selection=1&savings_id={{ $savings->id }}">Send Email</a><a type="button" class="btn-xs bg-blue margin" href="/send_messages/send_esignature_email_to_borrower?borrower_id={{ $savings->borrower_id }}">Send PDF Files for E-Signature</a> -->
                                            </div>
                                        </li>
                                        <li><b>Mobile:</b> {{ $borrower?->phone ?? '' }}
                                            <div class="btn-group-horizontal">
                                                <!-- <a type="button" class="btn-xs bg-red" href="/send_messages/send_sms_to_borrower?borrower_id={{ $savings->borrower_id }}&show_savings_selection=1&savings_id={{ $savings->id }}">Send SMS</a> -->
                                            </div>
                                        </li>
                                    </ul>
                                </div>
                            </div><!-- /.row -->
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-2 col-md-offset-5" id="show_hide_borrower_box">
                            <a role="button" id="borrower_box_show_hide_button" type="button"
                                class="collapsed  btn bg-gray btn-xs text-bold" data-toggle="collapse"
                                href="#collapseExample" aria-expanded="false" aria-controls="collapseExample"></a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="box box-widget">
                <div class="box-header with-border">
                    <div class="row">
                        <!-- <div class="col-xs-6">
                                                                                        <a href="/borrowers/restrict_borrower?borrower_id={{ $savings->borrower_id }}">Add/Edit Restriction on Borrower</a>
                                                                                    </div> -->
                    </div>
                </div>
            </div>

            @php
                // Keep in sync with rexmobileapp's config/tier_limits.php / TierLimitService::DEFAULT_DAILY_LIMITS —
// this is display-only; the mobile API's TierLimitService is the actual source of truth.
                $tierDailyLimits = [
                    1 => 20000,
                    2 => 100000,
                    3 => 1000000,
                    4 => 5000000,
                    5 => 10000000,
                    6 => 200000000,
                    7 => 500000000,
                ];

                $rawAccountTier = $savings->account_tier;
                $accountTierNumeric = is_numeric($rawAccountTier) ? (int) $rawAccountTier : null;
                $borrowerKycTier = (int) ($borrower?->kyc_tier ?? 0);
                $isIndividualSavings = strtolower((string) ($savings->account_type ?? 'individual')) === 'individual';

                // Effective tier mirrors TierLimitService::tierFor(): a stale-but-numeric account_tier
                // below the borrower's individual kyc_tier is never trusted over the higher value.
                $effectiveTier = $accountTierNumeric ?? (($isIndividualSavings ? $borrowerKycTier : null) ?? 1);
                if ($isIndividualSavings && $borrowerKycTier > $effectiveTier) {
                    $effectiveTier = $borrowerKycTier;
                }
                $effectiveDailyLimit = $tierDailyLimits[$effectiveTier] ?? null;
                $customDailyCap = (float) ($savings->daily_withdrawal_limit ?? 0);

                $tierMismatch =
                    $isIndividualSavings && $accountTierNumeric !== null && $borrowerKycTier > $accountTierNumeric;
            @endphp

            @if ($tierMismatch)
                <div class="alert alert-warning">
                    <strong><i class="fa fa-exclamation-triangle"></i> Tier mismatch:</strong>
                    this account's <code>account_tier</code> is <strong>{{ $accountTierNumeric }}</strong> but the
                    borrower's
                    KYC Tier is <strong>{{ $borrowerKycTier }}</strong> — the customer is being limited to
                    ₦{{ number_format($tierDailyLimits[$accountTierNumeric] ?? 0) }}/day instead of
                    ₦{{ number_format($tierDailyLimits[$borrowerKycTier] ?? 0) }}/day.
                    <a href="/savings/add_savings_account_branch?edit_savings=1&savings_id={{ $savings->id }}">Edit the
                        account tier</a>
                    to fix it.
                </div>
            @endif

            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">Account Overview</h3>
                </div>
                <div class="box-body">
                    <div class="row">
                        <div class="col-sm-3">
                            <ul class="list-unstyled">
                                <li><b>Account #:</b> {{ $savings->account_number }}</li>
                                @if ($savings->old_account_number)
                                    <li><b>Old Account #:</b> {{ $savings->old_account_number }}</li>
                                @endif
                                <li><b>NUBAN:</b> {{ $savings->nuban ?? 'N/A' }}</li>
                                <li><b>Account Type:</b> {{ ucfirst((string) ($savings->account_type ?? 'individual')) }}
                                </li>
                                @if ($savings->business)
                                    <li><b>Business:</b> {{ $savings->business->business_name }}</li>
                                @endif
                                <li><b>Status:</b> <span class="label label-primary">{{ $savings->status }}</span></li>
                                <li><b>Product:</b> {{ $savings->savings_product?->product_name ?? 'N/A' }}</li>
                            </ul>
                        </div>
                        <div class="col-sm-3">
                            <ul class="list-unstyled">
                                <li>
                                    <b>Account Tier:</b>
                                    {{ $rawAccountTier ?? 'unset' }}
                                    @if ($tierMismatch)
                                        <span class="label label-warning">stale — see warning above</span>
                                    @endif
                                    @if ($borrower)
                                        <a href="#" data-toggle="modal" data-target="#modal-kyc-tier"
                                            class="btn btn-xs"
                                            style="background:#28a745; color:#fff; margin-left:4px;">Edit</a>
                                    @endif
                                </li>
                                <li><b>Effective Tier:</b> {{ $effectiveTier }}</li>
                                <li><b>Effective Daily Limit:</b> ₦{{ number_format($effectiveDailyLimit ?? 0) }}</li>
                                <li><b>Custom Daily Cap:</b>
                                    {{ $customDailyCap > 0 ? '₦' . number_format($customDailyCap, 2) : '— none —' }}</li>
                                <li><b>Borrower KYC Tier:</b> {{ $borrowerKycTier }}</li>
                                <li><b>Borrower KYC Status:</b> {{ $borrower?->kyc_status ?? 'N/A' }}</li>
                            </ul>
                        </div>
                        <div class="col-sm-3">
                            <ul class="list-unstyled">
                                <li><b>Available Balance:</b>
                                    ₦{{ number_format($savings->available_balance, 2, '.', ',') }}</li>
                                <li><b>Ledger Balance:</b> ₦{{ number_format($savings->ledger_balance, 2, '.', ',') }}</li>
                                <li><b>Overdraft Balance:</b>
                                    ₦{{ number_format((float) ($savings->overdraft_balance ?? 0), 2, '.', ',') }}</li>
                                <li><b>Overdraft Fees:</b>
                                    ₦{{ number_format((float) ($savings->overdraft_fees ?? 0), 2, '.', ',') }}</li>
                                <li><b>COT Rate:</b>
                                    {{ $savings->cot_rate !== null ? $savings->cot_rate . '%' : '— product default —' }}
                                </li>
                            </ul>
                        </div>
                        <div class="col-sm-3">
                            <ul class="list-unstyled">
                                <li><b>Min Bal. for Interest:</b>
                                    ₦{{ number_format((float) ($savings->minimum_balance_for_interest ?? 0), 2, '.', ',') }}
                                </li>
                                <li><b>Min Bal. for Withdrawal:</b>
                                    ₦{{ number_format((float) ($savings->minimum_balance_for_withdrawal ?? 0), 2, '.', ',') }}
                                </li>
                                <li><b>Interest Rate p.a.:</b> {{ $savings->interest_rate_per_annum }}%</li>
                                <li><b>Interest Posting:</b> Every {{ $savings->interest_posting_frequency }} month(s)</li>
                                <li><b>Company / Branch:</b> {{ $savings->company?->company_name ?? $savings->company_id }}
                                    / {{ $savings->branch_id }}</li>
                                <li><b>Relationship Officer:</b>
                                    {{ $savings->staff ? $savings->staff->first_name . ' ' . $savings->staff->last_name : '— none —' }}
                                </li>
                                <li><b>Opened:</b>
                                    {{ $savings->created_at ? $savings->created_at->format('F d, Y') : 'N/A' }}</li>
                                <li><b>Last Updated:</b>
                                    {{ $savings->updated_at ? $savings->updated_at->format('F d, Y H:i') : 'N/A' }}</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <div class="box box-warning">
                <div class="box-header with-border">
                    <h3 class="box-title">Exposure Summary</h3>
                </div>
                <div class="box-body">
                    <div class="row">
                        <div class="col-sm-4">
                            <div class="well well-sm text-center">
                                <div class="text-muted">Savings Overdraft Balance</div>
                                <div class="h4 text-red">
                                    ₦{{ number_format((float) ($savings->overdraft_balance ?? 0), 2, '.', ',') }}</div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="well well-sm text-center">
                                <div class="text-muted">Total Past Due Principal</div>
                                <div class="h4">₦{{ number_format($totalPastDuePrincipal, 2, '.', ',') }}</div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="well well-sm text-center">
                                <div class="text-muted">Total Past Due Interest</div>
                                <div class="h4">₦{{ number_format($totalPastDueInterest, 2, '.', ',') }}</div>
                                <small class="text-muted">Combined:
                                    ₦{{ number_format($totalPastDue, 2, '.', ',') }}</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="box box-default">
                <div class="box-header with-border">
                    <h3 class="box-title">Loan Past Due Breakdown</h3>
                </div>
                <div class="box-body table-responsive no-padding">
                    <table class="table table-bordered table-condensed table-hover">
                        <thead>
                            <tr style="background-color: #F9FAFB">
                                <th>Loan #</th>
                                <th>Status</th>
                                <th class="text-right">Past Due Principal</th>
                                <th class="text-right">Past Due Interest</th>
                                <th class="text-right">Total Past Due</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($loans as $loan)
                                @php
                                    $loanPastDuePrincipal = (float) ($loan->past_due_principal ?? 0);
                                    $loanPastDueInterest = (float) ($loan->past_due_interest ?? 0);
                                @endphp
                                <tr>
                                    <td>
                                        <a href="/loans/view_loan_details?loan_id={{ $loan->id }}">
                                            {{ $loan->loan_account_number ?: $loan->application_id ?: 'Loan #' . $loan->id }}
                                        </a>
                                    </td>
                                    <td>{{ ucfirst((string) ($loan->loan_status ?? 'n/a')) }}</td>
                                    <td class="text-right">{{ number_format($loanPastDuePrincipal, 2, '.', ',') }}</td>
                                    <td class="text-right">{{ number_format($loanPastDueInterest, 2, '.', ',') }}</td>
                                    <td class="text-right">
                                        {{ number_format($loanPastDuePrincipal + $loanPastDueInterest, 2, '.', ',') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted">No loans found for this borrower.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Main content -->
            <div class="box box-success">
                <div class="box-body table-responsive no-padding">
                    <table class="table table-bordered table-condensed  table-hover">
                        <tr style="background-color: #FFF8F2">
                            <th><b>Account #</b></th>
                            <th><b>Product</b></th>
                            <th><b>Min Balance Required for Interest(&#8358;)</b></th>
                            <th><b>Min Balance Required for Withdrawals(&#8358;)</b></th>
                            <th><b>Interest Rate Per Annum%</b></th>
                            <th><b>Interest Posting Frequency</b></th>
                            <th style="text-align:right"><b>Available Balance(&#8358;)</b></th>
                            <th style="text-align:right"><b>Ledger Balance(&#8358;)</b></th>
                            <th><b>Status</b></th>
                            <th></th>
                        </tr>
                        @if ($others)
                            @foreach ($others as $s)
                                <tr class="{{ $s->id == $savings->id ? 'bg-light-blue' : 'bg-gray' }}">
                                    <td>
                                        @if ($s->id == $savings->id)
                                            <b>{{ $s->account_number }}</b>
                                        @else
                                            <a
                                                href="/savings/view_savings_account?savings_id={{ $s->id }}"><b>{{ $s->account_number }}</b></a>
                                        @endif
                                    </td>
                                    <td>
                                        <b>{{ $s->savings_product->product_name ?? 'N/A' }}</b>
                                    </td>
                                    <td>
                                        {{ $s->minimum_balance_for_interest }}
                                    </td>
                                    <td>
                                        {{ $s->minimum_balance_for_withdrawal }}
                                    </td>
                                    <td>
                                        {{ $s->interest_rate_per_annum }}%
                                    </td>
                                    <td>
                                        Every {{ $s->interest_posting_frequency }} Months
                                    </td>
                                    <td style="text-align:right">
                                        <b> {{ number_format($s->available_balance, 2, '.', ',') }}</b>
                                    </td>
                                    <td style="text-align:right">
                                        <b> {{ number_format($s->ledger_balance, 2, '.', ',') }}</b>

                                        <br>
                                        <a
                                            href="/savings/view_savings_account?savings_id={{ $savings->id }}&recalculate_savings_balance=1">Recalculate</a>
                                    </td>
                                    <td>
                                        <b><span class="label label-primary"> {{ $s->status }}</span></b>
                                    </td>
                                    <td>
                                        <center>

                                            <div class="btn-group-horizontal">
                                                @if ($s->status == 'closed')
                                                    @if (!empty($canCloseSavings))
                                                        <a type="button"
                                                            class="btn bg-white btn-xs text-bold confirm_action"
                                                            href="/savings/close_savings?savings_id={{ $s->id }}&status=Open"
                                                            actionconfirm="Open Account">Open Account</a>
                                                    @endif
                                                @else
                                                    @if (!empty($canEditSavings))
                                                        <a type="button" class="btn bg-white btn-xs text-bold"
                                                            href="/savings/add_savings_account_branch?edit_savings=1&savings_id={{ $s->id }}">Edit</a>
                                                    @endif
                                                    @if (!empty($canCloseSavings))
                                                        <a type="button"
                                                            class="btn bg-white btn-xs text-bold confirm_action"
                                                            href="/savings/close_savings?savings_id={{ $s->id }}"
                                                            actionconfirm="Close Account">Close Account</a>
                                                    @endif
                                                @endif
                                            </div>
                                        </center>
                                    </td>
                                </tr>
                            @endforeach
                        @endif
                    </table>
                </div>
            </div>
            <div class="row">
                <div class="col-sm-4">

                    @if (!empty($canViewStatement))
                        <div class="input-group-btn">
                            <button type="button" class="btn btn-sm btn-info dropdown-toggle"
                                data-toggle="dropdown">Savings
                                Statement
                                <span class="fa fa-caret-down"></span>
                            </button>
                            <ul class="dropdown-menu" role="menu">
                                <li><a href="/savings/generate_savings_statement?savings_id={{ $savings->id }}"
                                        target="_blank">Download Statement</a></li>
                            </ul>
                        </div>
                    @endif
                </div>
                <div class="col-sm-8">
                    @if (!empty($canAddTransaction))
                        <!-- <a type="button" class="btn btn-sm bg-olive margin-bottom" style="margin-right:10px"
                            href="/savings_transactions/add_transaction?savings_id={{ $savings->id }}">Add Transaction</a> -->
                    @endif

                    @if (!empty($canRegenAccount))
                        <!-- <button type="button" class="btn btn-sm bg-red margin-bottom" style="margin-right:10px"
                            data-toggle="modal" data-target="#regenerateAccountModal">
                            Regenerate Account Number
                        </button> -->
                    @endif

                    <a type="button" class="btn btn-sm bg-purple margin-bottom" style="margin-right:10px"
                        href="#accruals-section"
                        onclick="document.getElementById('accruals-section').scrollIntoView({behavior:'smooth'});return false;">
                        <span class="fa fa-line-chart"></span> Interest Accruals
                    </a>

                    <!-- <a type="button" class="btn btn-sm bg-blue margin-bottom" href="/savings_transactions/transfer_money_from_savings_to_loan?savings_id={{ $savings->id }}" style="margin-right:10px">Transfer money to Loan Account</a>

                                                                                <a type="button" class="btn btn-sm bg-light-blue margin-bottom" href="/savings_transactions/transfer_money_from_savings_to_savings?savings_id={{ $savings->id }}" style="margin-right:10px">Transfer money to another Savings Account</a>
                                                                                <a type="button" class="btn btn-sm bg-red margin-bottom" style="margin-right:10px" href="/savings/lien_on_savings_account?savings_id={{ $savings->id }}">Place Lien on Savings Account</a> -->
                </div>
            </div>
            <div class="row">
                <div class="col-xs-6">
                    <div class="pull-left">
                        <div id="export_button">
                        </div>
                    </div>
                </div>
                <div class="col-xs-6">
                    <div class="pull-right">

                        <!-- <div class="btn-group-horizontal">
                                                                                        <a type="button" class="btn btn-default" href="/home/filter_table_columns?filter_type=view_savings_account_transactions">Show/Hide Columns</a>
                                                                                    </div> -->
                    </div>
                </div>
            </div>
            <div class="box box-info">
                <div class="box-header with-border">
                    <h3 class="box-title">Transactions</h3>
                    <div class="box-tools pull-right">
                        <small class="text-muted">Showing
                            {{ $transactions->firstItem() }}–{{ $transactions->lastItem() }} of
                            {{ number_format($transactions->total()) }}</small>
                    </div>
                </div>
                <div class="row" style="margin-right:0.2%;margin-left:0.2%;margin-top: 1%;">
                    <div class="col-sm-12"
                        style="max-height:620px;overflow-y:auto;border:1px solid #ddd;border-radius:4px;">
                        <table class="table table-condensed table-hover table-bordered"
                            style="width:100%;margin-bottom:0;">
                            <thead style="position:sticky;top:0;z-index:10;background-color:#F9FAFB;">
                                <tr>
                                    <th>Date</th>
                                    <th>Type</th>
                                    <th>Description</th>
                                    <th class="text-right">Debit</th>
                                    <th class="text-right">Credit</th>
                                    <th class="text-right">Balance</th>
                                    <th class="text-center">Action</th>
                                    <th class="text-center">Receipt</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $lastKnownBalance = null; @endphp
                                @forelse ($transactions as $t)
                                    @php
                                        // A stored balance of exactly 0 is a real, valid value (e.g. a withdrawal
                                        // that fully drains the account) — only fall back to the last known
                                        // balance when this row's balance is genuinely missing (null), not when
// it's a correct zero.
                                        $storedBalance = $t->balance;
                                        $displayBalance = !is_null($storedBalance)
                                            ? (float) $storedBalance
                                            : $lastKnownBalance;
                                        if (!is_null($storedBalance)) {
                                            $lastKnownBalance = (float) $storedBalance;
                                        }

                                        $statusId = strtolower(trim((string) ($t->status_id ?? '')));
                                        $statusBadge = match ($statusId) {
                                            'successful' => ['label' => 'Successful', 'class' => 'label-success'],
                                            'pending' => ['label' => 'Pending', 'class' => 'label-warning'],
                                            'failed' => ['label' => 'Failed', 'class' => 'label-danger'],
                                            default => null,
                                        };
                                    @endphp
                                    @php
                                        // Fallback for POS transactions predating the tip/waiter comment
                                        // (or confirmed before the posting job ran): decode data directly.
                                        $tipWaiterFallback = null;
                                        if (empty($t->comment) && !empty($t->data)) {
                                            $tData = json_decode($t->data, true);
                                            if (is_array($tData)) {
                                                $fallbackParts = [];
                                                if (!empty($tData['tipAmount']) && (float) $tData['tipAmount'] > 0) {
                                                    $fallbackParts[] =
                                                        'Tip: ₦' . number_format((float) $tData['tipAmount'], 2);
                                                }
                                                if (!empty($tData['waiterCode'])) {
                                                    $fallbackParts[] = 'Waiter: ' . $tData['waiterCode'];
                                                }
                                                $tipWaiterFallback = empty($fallbackParts)
                                                    ? null
                                                    : implode(' | ', $fallbackParts);
                                            }
                                        }
                                    @endphp
                                    <tr>
                                        <td>
                                            {{ date('d M, Y', strtotime($t->transaction_date)) }}
                                            <small
                                                class="text-muted">{{ date('h:i a', strtotime($t->transaction_time)) }}</small>
                                        </td>
                                        <td>{{ $t->transaction_type ?? '' }}</td>
                                        <td>
                                            {{ $t->transaction_description }}
                                            @if (!empty($t->comment))
                                                <br><small class="text-muted">{{ $t->comment }}</small>
                                            @elseif($tipWaiterFallback)
                                                <br><small class="text-muted">{{ $tipWaiterFallback }}</small>
                                            @endif
                                            @if ($statusBadge)
                                                <br><span
                                                    class="label {{ $statusBadge['class'] }}">{{ $statusBadge['label'] }}</span>
                                            @endif
                                        </td>
                                        <td class="text-right">
                                            {{ $t->transaction_type === 'debit' ? number_format($t->transaction_amount, 2) : '' }}
                                        </td>
                                        <td class="text-right">
                                            {{ $t->transaction_type === 'credit' ? number_format($t->transaction_amount, 2) : '' }}
                                        </td>
                                        <td class="text-right">
                                            {{ $displayBalance !== null ? number_format($displayBalance, 2) : '—' }}
                                        </td>
                                        <td class="text-center">
                                            <a class="btn btn-default btn-xs" data-toggle="modal"
                                                data-target="#journalEntriesModal"
                                                data-transaction-id="{{ $t->id }}">
                                                <span class="fa fa-book"></span> GL
                                            </a>
                                        </td>
                                        <td class="text-center">
                                            <a class="btn btn-default btn-xs"
                                                href="/savings_transactions/view_savings_transaction_receipt?transaction_id={{ $t->id }}"
                                                target="_blank">
                                                <span class="fa fa-print"></span>
                                            </a>
                                            <a class="btn btn-default btn-xs"
                                                href="/savings_transactions/generate_savings_transaction_receipt?transaction_id={{ $t->id }}"
                                                target="_blank">
                                                <span class="fa fa-file-pdf-o"></span>
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center text-muted">No transactions found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="box-footer clearfix" style="padding:10px 15px;">
                    {{ $transactions->appends(request()->query())->links() }}
                </div>
            </div>


            {{-- Interest Accruals Section --}}
            <div class="box box-default" id="accruals-section" style="margin-top:20px;">
                <div class="box-header with-border">
                    <h3 class="box-title"><span class="fa fa-line-chart"></span> Interest Accruals</h3>
                    <div class="box-tools pull-right">
                        <form method="GET" action="/savings/view_savings_account" class="form-inline"
                            style="margin:0;">
                            <input type="hidden" name="savings_id" value="{{ $savings->id }}">
                            <select name="accrual_month" class="form-control input-sm" onchange="this.form.submit()"
                                style="min-width:140px;">
                                <option value="">All Months</option>
                                @foreach ($accrualMonths as $m)
                                    <option value="{{ $m }}" {{ $accrualMonth === $m ? 'selected' : '' }}>
                                        {{ \Carbon\Carbon::createFromFormat('Y-m', $m)->format('M Y') }}
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    </div>
                </div>
                <div class="box-body no-padding">
                    <div style="max-height:480px;overflow-y:auto;">
                        <table class="table table-condensed table-hover table-bordered"
                            style="width:100%;margin-bottom:0;">
                            <thead style="position:sticky;top:0;z-index:10;background-color:#F9FAFB;">
                                <tr>
                                    <th>Date</th>
                                    <th>Month</th>
                                    <th class="text-right">Balance</th>
                                    <th class="text-right">Daily Interest</th>
                                    <th class="text-right">Total Accrued</th>
                                    <th class="text-right">Rate (p.a.)</th>
                                    <th class="text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($accruals as $a)
                                    <tr>
                                        <td>{{ \Carbon\Carbon::parse($a->accrual_date)->format('d M, Y') }}</td>
                                        <td>{{ \Carbon\Carbon::createFromFormat('Y-m', $a->month)->format('M Y') }}</td>
                                        <td class="text-right">{{ number_format($a->balance, 2) }}</td>
                                        <td class="text-right">{{ number_format($a->daily_accrued_interest, 4) }}</td>
                                        <td class="text-right">{{ number_format($a->total_accrued_interest, 4) }}</td>
                                        <td class="text-right">{{ number_format($a->interest_rate_per_annum, 4) }}%</td>
                                        <td class="text-center">
                                            <span
                                                class="label label-{{ $a->status === 'posted' ? 'success' : 'warning' }}">
                                                {{ ucfirst($a->status) }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">No accrual records found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if ($accruals->hasPages())
                    <div class="box-footer clearfix" style="padding:10px 15px;">
                        {{ $accruals->appends(request()->query())->links() }}
                    </div>
                @endif
            </div>

        </section>
    </div><!-- /.content-wrapper -->

    <!-- KYC Level (Tier) Modal -->
    @if ($borrower)
        <div class="modal fade" id="modal-kyc-tier" tabindex="-1" role="dialog">
            <div class="modal-dialog" role="document">
                <form method="POST" action="/borrowers/kyc-review/update-tier">
                    @csrf
                    <input type="hidden" name="borrower_id" value="{{ $borrower->id }}">
                    <input type="hidden" name="savings_id" value="{{ $savings->id }}">
                    <input type="hidden" name="redirect_to"
                        value="/savings/view_savings_account?savings_id={{ $savings->id }}">
                    <div class="modal-content">
                        <div class="modal-header">
                            <button type="button" class="close" data-dismiss="modal">&times;</button>
                            <h4 class="modal-title">Set KYC Level</h4>
                        </div>
                        <div class="modal-body">
                            <div class="form-group">
                                <label>KYC Tier</label>
                                @php($canGrantHighValueTier = (bool) optional(optional(auth()->user())->staff)->hasPermission('borrowers_kyc_tier_high_value_grant'))
                                <select name="kyc_tier" class="form-control">
                                    @for ($tier = 1; $tier <= 7; $tier++)
                                        <option value="{{ $tier }}"
                                            {{ ($savings->account_tier ?? 1) == $tier ? 'selected' : '' }}
                                            {{ $tier >= 4 && $tier != ($savings->account_tier ?? 1) && ! $canGrantHighValueTier ? 'disabled' : '' }}>Tier
                                            {{ $tier }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Reason <span style="font-weight:normal; color:#9ca3af;">(required for Tier 4–7)</span></label>
                                <textarea name="reason" class="form-control" rows="2" maxlength="500"
                                    placeholder="e.g. HNWI onboarding approved by Head of Compliance, ref ..."></textarea>
                            </div>
                            <p style="font-size:11px; color:#9ca3af;">
                                Tiers 4–7 are for high-net-worth customers only: they lift the overnight and
                                balance-history fraud limits on transfers. Granting them needs the
                                "Grant High-Value KYC Tier" permission and is audit-logged.
                            </p>
                            <p style="font-size:11px; color:#9ca3af;">
                                Tier controls transaction/transfer limits and is normally advanced automatically
                                once a customer completes the requirements for their current tier. Manually
                                lowering the tier here may be overridden the next time that automatic check runs
                                if the customer still satisfies the higher tier's requirements.
                            </p>
                            @if (($savings->account_type ?? null) === 'business')
                                <p style="font-size:11px; color:#9ca3af;">
                                    This is a <strong>business</strong> account, so the tier set here applies to this
                                    account only — it does not change the borrower's personal KYC tier
                                    (currently Tier {{ $borrower?->kyc_tier ?? 1 }}), and raising the borrower's KYC
                                    tier from the KYC review page will not raise this account. This modal is the only
                                    place a business account's tier can be changed.
                                </p>
                            @endif
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Save</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Regenerate Account Number Modal -->

    <div class="modal fade" id="regenerateAccountModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header" style="background:#c0392b; color:#fff;">
                    <button type="button" class="close" data-dismiss="modal" style="color:#fff;">&times;</button>
                    <h4 class="modal-title">Regenerate Account Number</h4>
                </div>
                <div class="modal-body">
                    <p><strong>Current account number:</strong> {{ $savings->account_number }}</p>
                    <p>This will provision a new virtual account number from Rex App and replace the one above.</p>
                    <ul>
                        <li>The old number will be saved for reference.</li>
                        <li>Account name, balance, and transaction history are <strong>not</strong> affected.</li>
                        <li>This action <strong>cannot be undone</strong>.</li>
                    </ul>
                    <p>Are you sure you want to continue?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <form method="POST" action="/savings/{{ $savings->id }}/regenerate-account-number"
                        style="display:inline;">
                        @csrf
                        <button type="submit" class="btn btn-danger">Yes, Regenerate</button>
                    </form>
                </div>
            </div>
        </div>
    </div>


    <!-- Journal Entries Modal -->
    <div class="modal fade" id="journalEntriesModal" tabindex="-1" role="dialog"
        aria-labelledby="journalEntriesModalLabel">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title" id="journalEntriesModalLabel">Journal Entries</h4>
                </div>
                <div class="modal-body" id="journalEntriesModalBody"></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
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
        $("#remove").click(
            function(e) {
                e.preventDefault();
                $(".numeric,.positive,.positive-integer,.decimal-2-places,.decimal-4-places").removeNumeric();
            }
        );
    </script>

    <script type="text/javascript" language="javascript">
        $(document).ready(function() {
            $("#journalEntriesModal").on("show.bs.modal", function(e) {
                var transactionId = $(e.relatedTarget).data("transaction-id");
                var $modalBody = $("#journalEntriesModalBody");
                $modalBody.html('<i>Loading. Please Wait... <i class="fa fa-spinner fa-spin"></i></i>');
                $.get("/savings_transactions/journal_entries_modal", {
                    "transaction_id": transactionId
                }, function(data) {
                    $modalBody.html(data);
                }).fail(function() {
                    $modalBody.html(
                        '<div class="alert alert-warning">Unable to load journal entries.</div>'
                    );
                });
            });

        });
    </script>
@endpush
