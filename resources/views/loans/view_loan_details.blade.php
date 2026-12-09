@extends('layouts.admin')

@section('page-title')
{{__('Home Branch')}}
@endsection


@push('page-script')

<link type="text/css" rel="stylesheet" href="/css/jquery.pwstabs.css">
<link type="text/css" rel="stylesheet" href="/css/jquery.pwstabs.css">
<script src="/include/js/jquery.pwstabs.js"></script>
<script type="text/javascript" src="/include/js/jquery.numeric.js"></script>
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.css" />

<script type="text/javascript" src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.js"></script>
@endpush
<!-- @if(session('success'))
    <div class="alert alert-success">
        {{ session('success') }}
    </div>
@endif -->

@section("content")
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    @include('partials.search_bar')
    <!-- Content Header (Page header) -->
    <section class="content-header">
        <h1>View Loan Details</h1>
    </section>

    <!-- Main content -->
    <section class="content">
        <div class="box box-widget">
            <div class="box-header with-border">
                @php
                $borrower = $loan->borrower;
                $borrowerSavings = $borrower?->savings ?? null;
                @endphp
                <div class="row">
                    {{-- Col 1: Photo + name + account info --}}
                    <div class="col-sm-4">
                        <div class="user-block">
                            <img class="img-circle" src="{{ app(\App\Services\FileUploadService::class)->displayUrl($borrower?->photo, '/images/face_image_placeholder.png') }}" alt="Borrower Photo">
                            <span class="username">
                                {{ trim(($borrower?->first_name ?? '') . ' ' . ($borrower?->last_name ?? '')) }}
                                <span><br>{{$loan->loan_account_number ?? 'N/A'}}</span>
                            </span>
                            <span class="description" style="font-size:13px; color:#000000">
                                @if($borrower)
                                <a href="/savings/view_savings_borrower?borrower_id={{$borrower->id}}">Savings Account: {{$borrowerSavings->account_number ?? 'N/A'}}</a>
                                @else
                                Savings Account: N/A
                                @endif
                                <br>{{$loan->LoanProduct->loan_product_name ?? 'N/A'}}
                            </span>
                        </div>
                    </div>

                    {{-- Col 2: Dates + Edit link --}}
                    <div class="col-sm-4">
                        <ul class="list-unstyled" style="font-size:13px; margin-top:6px;">
                            <li>
                                @if($borrower)
                                <a href="/borrowers/add_borrower?edit_record=1&borrower_id={{$borrower->id}}">Edit Borrower</a>
                                @endif
                            </li>
                            <li style="margin-top:8px;"><strong>Created:</strong> {{date("d/m/Y", strtotime($loan->created_at))}}</li>
                            <li><strong>Disbursement:</strong> {{$loan->disbursement_date ? date("d/m/Y", strtotime($loan->disbursement_date)) : 'N/A'}}</li>
                            <li><strong>Maturity:</strong> {{$loan->maturity_date ? date("d/m/Y", strtotime($loan->maturity_date)) : 'N/A'}}</li>
                            @if($loan->effective_date)
                            <li><strong>Effective Date:</strong> {{date("d/m/Y", strtotime($loan->effective_date))}}</li>
                            @endif
                        </ul>
                    </div>

                    {{-- Col 3: Action buttons --}}
                    <div class="col-sm-4">
                        <div class="btn-group-vertical" style="margin-top:6px;">
                            @if($borrower)
                            <a type="button" class="btn bg-olive btn-sm margin-bottom" href="/loans/add_loan?borrower_id={{$borrower->id}}">Add Loan</a>
                            <a type="button" class="btn bg-navy btn-sm margin-bottom" href="/loans/view_loans_borrower?borrower_id={{$borrower->id}}">View All Loans</a>
                            @else
                            <a type="button" class="btn bg-olive btn-sm margin-bottom disabled" href="#" aria-disabled="true">Add Loan</a>
                            <a type="button" class="btn bg-navy btn-sm margin-bottom disabled" href="#" aria-disabled="true">View All Loans</a>
                            @endif
                            @if($loan->loan_status!='closed' && ($borrowerSavings->available_balance ?? 0) >= $loan->balloon_repayment_amount)
                            <button type="button" class="btn bg-navy btn-sm margin-bottom" data-toggle="modal" data-target="#closeLoanModal">Close Loan</button>
                            @endif
                        </div>
                    </div>
                </div>
        </div>
        <div class="box box-info">
            <div class="box-body table-responsive no-padding">
                <table class="table table-bordered table-condensed table-hover">
                    <thead>
                        <tr style="background-color: #F9FAFB">
                            <th>Loan#</th>
                            <th>Released</th>
                            <th>Maturity</th>
                            <th class="text-right">Principal</th>
                            <th class="text-right">Interest Rate</th>
                            <th class="text-right">Interest</th>
                            <th class="text-right">Fees
                            <th class="text-right">Penalty</th>
                            <th class="text-right">Due</th>
                            <th class="text-right">Paid</th>
                            <th class="text-right">Balance</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <td>{{$loan->application_id}}</td>
                        <td>{{renderDate($loan->loan_release_date)}}</td>
                        <td>{{renderDate($loan->maturity_date)}}
                        </td>
                        <td class="text-right">{{number_format($loan->loan_amount,2,'.')}}</td>
                        @php
                        $suf = $loan->interest_type == "percentage" ? '%' : '';
                        $pre = $loan->interest_type == "percentage" ? '' : 'N';

                       
                        $paid = $loan->repayments->where('status','approved')->sum("total_amount_paid");
                        $totalDue = $loan->schedules->where('repayment_date', '<=', business_date())
            ->where('status','pending')->sum("interest_repayment") + $loan->schedules->where('repayment_date', '<=', business_date())
            ->where('status','pending')->sum("loan_amount");
                        //$due = $totalDue > 0 ? $totalDue - $paid : 0;
                        $due = $loan->past_due_principal + $loan->past_due_interest;
                        //$balance = $loan->schedules->where('status','pending')->sum("interest_repayment") + $loan->schedules->where('status','pending')->sum("loan_amount");
                        $balance = $loan->total_outstanding_amount;
                        @endphp
                        <td class="text-right">
                            {{$pre}}{{$loan->loan_interest_rate}}{{$suf}} {{$loan->repayment_cycle}}
                            <br>
                            <!-- <a href="/admin/repricing/view_loan_repricing?loan_id={{request()->query('loan_id')}}">Adjust in middle</a> -->
                        </td>
                        <td class="text-right">{{number_format($loan->schedules->sum("interest_repayment"),2)}}</td>
                        <td class="text-right">{{number_format($loan->fees_amount,2)}}</td>
                        <td class="text-right">{{number_format($loan->penalty_amount,2)}}</td>
                        <td class="text-right">{{number_format($due, 2)}}
                            <!-- <br><small><a href="/loans/override_loan_total_due?loan_id={{request()->query('loan_id')}}">Override</a></small> -->
                        </td>
                        <td class="text-right">{{number_format($paid, 2)}}</td>
                        <td class="text-right">{{number_format($balance, 2)}}
                            <!-- <br><small><a href="/loans/make_loan_fully_paid?loan_id={{request()->query('loan_id')}}">Make it zero</a></small> -->
                        </td>
                        <td>
                            <span class="label label-primary">{{$loan->loan_status_name ?? 'N/A'}}</span>
                            <span class="label label-primary">{{$loan->description}}</span>
                        </td>
                    </tbody>
                </table>
            </div>
        </div>
        {{-- Detailed Loan Metrics --}}
        @php
            $provisionColors = [
                'watch'       => '#f39c12',
                'substandard' => '#e67e22',
                'doubtful'    => '#e74c3c',
                'loss'        => '#c0392b',
            ];
            $provisionColor = $provisionColors[$loan->provision_status ?? ''] ?? '#27ae60';
        @endphp
        <style>
            .loan-stat-card {
                background: #fff;
                border: 1px solid #e4e7ea;
                border-radius: 4px;
                padding: 14px 18px;
                margin-bottom: 12px;
            }
            .loan-stat-card .stat-label {
                font-size: 11px;
                font-weight: 600;
                text-transform: uppercase;
                letter-spacing: 0.5px;
                color: #888;
                margin-bottom: 4px;
            }
            .loan-stat-card .stat-value {
                font-size: 18px;
                font-weight: 700;
                color: #2c3e50;
                line-height: 1.2;
            }
            .loan-stat-card.alert-red   { border-left: 4px solid #e74c3c; }
            .loan-stat-card.alert-red .stat-value { color: #e74c3c; }
            .loan-stat-card.alert-orange { border-left: 4px solid #f39c12; }
            .loan-stat-card.alert-orange .stat-value { color: #e67e22; }
            .loan-stat-card.alert-green  { border-left: 4px solid #27ae60; }
            .loan-stat-section-title {
                font-size: 11px;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: 1px;
                color: #aaa;
                margin: 8px 0 6px 4px;
            }
        </style>
        <div class="box box-default">
            <div class="box-body" style="padding: 16px 20px 8px;">

                <div class="loan-stat-section-title">Payments</div>
                <div class="row">
                    <div class="col-sm-3">
                        <div class="loan-stat-card alert-green">
                            <div class="stat-label">Paid Principal</div>
                            <div class="stat-value">{{ number_format($loan->paid_principal, 2) }}</div>
                        </div>
                    </div>
                    <div class="col-sm-3">
                        <div class="loan-stat-card alert-green">
                            <div class="stat-label">Paid Interest</div>
                            <div class="stat-value">{{ number_format($loan->paid_interest, 2) }}</div>
                        </div>
                    </div>
                    <div class="col-sm-3">
                        <div class="loan-stat-card">
                            <div class="stat-label">Principal Balance</div>
                            <div class="stat-value">{{ number_format($loan->principal_balance, 2) }}</div>
                        </div>
                    </div>
                    <div class="col-sm-3">
                        <div class="loan-stat-card">
                            <div class="stat-label">Total Outstanding</div>
                            <div class="stat-value">{{ number_format($loan->total_outstanding_amount, 2) }}</div>
                        </div>
                    </div>
                </div>

                <div class="loan-stat-section-title">Arrears</div>
                <div class="row">
                    <div class="col-sm-3">
                        <div class="loan-stat-card {{ $loan->past_due_principal > 0 ? 'alert-red' : '' }}">
                            <div class="stat-label">Past Due Principal</div>
                            <div class="stat-value">{{ number_format($loan->past_due_principal, 2) }}</div>
                        </div>
                    </div>
                    <div class="col-sm-3">
                        <div class="loan-stat-card {{ $loan->past_due_interest > 0 ? 'alert-red' : '' }}">
                            <div class="stat-label">Past Due Interest</div>
                            <div class="stat-value">{{ number_format($loan->past_due_interest, 2) }}</div>
                        </div>
                    </div>
                    <div class="col-sm-3">
                        <div class="loan-stat-card {{ ($loan->loan_arrears ?? 0) > 0 ? 'alert-red' : '' }}">
                            <div class="stat-label">Total Arrears</div>
                            <div class="stat-value">{{ number_format($loan->loan_arrears ?? 0, 2) }}</div>
                        </div>
                    </div>
                    <div class="col-sm-3">
                        <div class="loan-stat-card {{ ($loan->days_past_due ?? 0) > 0 ? 'alert-orange' : '' }}">
                            <div class="stat-label">Days Past Due</div>
                            <div class="stat-value">{{ $loan->days_past_due ?? 0 }} <span style="font-size:13px;font-weight:400;">days</span></div>
                        </div>
                    </div>
                </div>

                <div class="loan-stat-section-title">Dates &amp; Risk</div>
                <div class="row">
                    <div class="col-sm-3">
                        <div class="loan-stat-card">
                            <div class="stat-label">Past Due Date</div>
                            <div class="stat-value" style="font-size:16px;">{{ $loan->past_due_date ? renderDate($loan->past_due_date) : '—' }}</div>
                        </div>
                    </div>
                    <div class="col-sm-3">
                        <div class="loan-stat-card">
                            <div class="stat-label">Next Repayment</div>
                            <div class="stat-value" style="font-size:16px;">{{ $loan->next_repayment_date ? renderDate($loan->next_repayment_date) : '—' }}</div>
                        </div>
                    </div>
                    <div class="col-sm-3">
                        <div class="loan-stat-card">
                            <div class="stat-label">Last Repayment</div>
                            <div class="stat-value" style="font-size:16px;">{{ $loan->last_repayment ? renderDate($loan->last_repayment) : '—' }}</div>
                        </div>
                    </div>
                    <div class="col-sm-3">
                        <div class="loan-stat-card" style="border-left: 4px solid {{ $provisionColor }};">
                            <div class="stat-label">Provision Status</div>
                            <div class="stat-value" style="font-size:16px; color:{{ $provisionColor }};">{{ ucfirst($loan->provision_status ?? 'Performing') }}</div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-3">
                        <div class="loan-stat-card">
                            <div class="stat-label">Accrued Interest</div>
                            <div class="stat-value">{{ number_format($loan->accrued_interest, 2) }}</div>
                        </div>
                    </div>
                    <div class="col-sm-3">
                        <div class="loan-stat-card">
                            <div class="stat-label">Loan Account Balance</div>
                            <div class="stat-value">{{ number_format($loan->loan_account_balance, 2) }}</div>
                        </div>
                    </div>
                    <div class="col-sm-3">
                        <div class="loan-stat-card">
                            <div class="stat-label">Days to Maturity</div>
                            <div class="stat-value">{{ $loan->days_to_maturity ?? '—' }} <span style="font-size:13px;font-weight:400;">days</span></div>
                        </div>
                    </div>
                    <div class="col-sm-3">
                        <div class="loan-stat-card {{ ($loan->days_past_maturity ?? 0) > 0 ? 'alert-red' : '' }}">
                            <div class="stat-label">Days Past Maturity</div>
                            <div class="stat-value">{{ $loan->days_past_maturity ?? 0 }} <span style="font-size:13px;font-weight:400;">days</span></div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <div class="box no-border">
            <div class="loan_tabs">
                <div data-pws-tab="tab_repayments" data-pws-tab-name="Repayments" data-href="/loans/tabs/tab_repayments?loan_id={{request()->query('loan_id')}}"></div>
                <div data-pws-tab="tab_terms" data-pws-tab-name="Loan Terms" data-href="/loans/tabs/tab_terms?loan_id={{request()->query('loan_id')}}"></div>
                <div data-pws-tab="tab_schedule" data-pws-tab-name="Loan Schedule" data-href="/loans/tabs/tab_schedule?loan_id={{request()->query('loan_id')}}"></div>

                <!-- <div data-pws-tab="tab_pending_dues" data-pws-tab-name="Pending Dues" data-href="/loans/tabs/tab_pending_dues?loan_id={{request()->query('loan_id')}}"></div> -->

                <!-- <div data-pws-tab="tab_penalty_settings" data-pws-tab-name="Penalty Settings" data-href="/loans/tabs/tab_penalty_settings?loan_id={{request()->query('loan_id')}}"></div> -->
                <div data-pws-tab="tab_collateral" data-pws-tab-name="Loan Collateral" data-href="/loans/tabs/tab_collateral?loan_id={{request()->query('loan_id')}}"></div>
                <!-- <div data-pws-tab="tab_expenses" data-pws-tab-name="Expenses" data-href="/loans/tabs/tab_expenses?loan_id={{request()->query('loan_id')}}"></div> -->
                <!-- <div data-pws-tab="tab_other_income" data-pws-tab-name="Other Income" data-href="/loans/tabs/tab_other_income?loan_id={{request()->query('loan_id')}}"></div> -->
                <div data-pws-tab="tab_files" data-pws-tab-name="Loan Files" data-href="/loans/tabs/tab_files?loan_id={{request()->query('loan_id')}}"></div>
                <div data-pws-tab="tab_comments" data-pws-tab-name="Loan Comments" data-href="/loans/tabs/tab_comments?loan_id={{request()->query('loan_id')}}"></div>
            </div>
        </div>

        <!-- Close Loan Modal -->
        <div class="modal fade" id="closeLoanModal" tabindex="-1" aria-labelledby="closeLoanModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <form action="/loans/{{$loan->id}}/close" method="POST">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title" id="closeLoanModalLabel">Close Loan - #{{ $loan->loan_account_number }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>

                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label>Total Principal Balance</label>
                                    <input type="text" class="form-control" name="principal_balance" value="{{ number_format($loan->principal_balance,2) }}" readonly>
                                </div>
                                <div class="col-md-6">
                                    <label>Total Interest</label>
                                    <input type="text" class="form-control" name="total_interest" value="{{ number_format($loan->interest_balance,2) }}" readonly>
                                </div>
                                <div class="col-md-6">
                                    <label>Accrued Interest (till today)</label>
                                    <input type="text" class="form-control" name="default_interest" value="{{ number_format($loan->accrued_interest,2,'.',',') }}">
                                </div>
                                <div class="col-md-6">
                                    <label>Charge Fees</label>
                                    <input type="number" class="form-control" name="fees" value="0">
                                </div>
                                <!-- <div class="col-md-6">
                                    <label>Calculated Defaulting Interest</label>
                                    <input type="number" class="form-control" name="default_interest" value="0">
                                </div> -->
                            </div>

                            <hr>

                            <div class="form-group mt-3">
                                <label>Narration</label>
                                <textarea class="form-control" name="narration" placeholder="Narration for journal posting..."></textarea>
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Confirm & Close Loan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </section>
</div><!-- /.content-wrapper -->
@endsection
@push("script")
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
    $(document).ready(function() {
        var spinner = '<i class="fa fa-spinner fa-spin" aria-hidden="true"></i> <b>Loading. Please wait...</b>';
        var menuClass = '.loan_tabs';

        var loadTab = function(tabName) {

            if (tabName) {
                var d = document.querySelector('div[data-pws-tab="' + tabName + '"]');
                if (d) {
                    if (d.innerHTML === "") {
                        d.innerHTML = spinner;
                    }
                    if (d.innerHTML === spinner) {
                        // here are remote page request
                        var url = "tabs/" + tabName + "?loan_id={{request()->query('loan_id')}}";
                        $('div[data-pws-tab="' + tabName + '"]').load(url);
                    }
                }
            }
        };

        $(menuClass)
            .pwstabs({
                effect: 'none',
                responsive: true,
                mobile_text: 'click here',
                theme: 'pws_theme_grey',
                defaultTab: 1,

                onBeforeChange: function(tabName) {
                    loadTab(tabName);
                },

                onAfterInit: function() {
                    loadTab($(this.defaultTab).attr('data-pws-tab'));
                }
            });
    });
</script>

<script src="/include/js/ajax_func_v2.js" type="text/javascript"></script>

<script>
    function initialise_plus_minus() {
        var do_plus_minus = document.querySelectorAll('.do_plus_minus');

        /*The plus sign (+) element */
        var plus_sign = document.createElement('span');
        plus_sign.setAttribute('class', 'plus_sign');
        plus_sign.innerText = '+';

        /*If !empty loop over it and add the + sign */
        if (do_plus_minus.length > 0) {
            do_plus_minus.forEach(function(el) {
                el.children[2].appendChild(plus_sign.cloneNode(true));
            });
        }

        /* On click the plus sign or minus sign */
        document.addEventListener('click', function(e) {
            /*Clicked on plus */
            if (e.target.classList.contains('plus_sign')) {
                var this_tr = e.target.parentElement.parentElement;
                var data_id = this_tr.getAttribute('data-id');

                /*Make the AJAX call */
                ajax(data_id, this_tr);
                e.target.classList.remove('plus_sign');
                e.target.classList.add('minus_sign');
                e.target.innerText = '-';

            } else if (e.target.classList.contains('minus_sign')) {
                /*Clicked on minus */
                var this_tr = e.target.parentElement.parentElement;
                var data_id = this_tr.getAttribute('data-id');

                ajax_disable_default_value();

                /*Empty data */
                this_tr.children[3].innerHTML = '';
                this_tr.children[4].innerHTML = '';
                this_tr.children[5].innerHTML = '';
                this_tr.children[6].innerHTML = '';
                this_tr.children[7].innerHTML = '';

                /*Change to plus */
                e.target.classList.remove('minus_sign');
                e.target.classList.add('plus_sign');
                e.target.innerText = '+';

            }
        });
    }
</script>
<script src="/include/js/jquery.stickytableheaders.min.js"></script>
<script>
    $("#daily_collections").stickyTableHeaders();
</script>
<div style="display:none">view_loan_details</div>
@endpush
