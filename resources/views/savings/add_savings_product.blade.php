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
    <div class="content-wrapper">
        <section class="content-header">
            <h1>{{ $type == 'fixed_deposit' ? 'Add Fixed Deposit Product' : ($type == 'target_savings' ? 'Add Target Savings Product' : ($type == 'placement' ? 'Add Placement Product' : 'Add Savings Product')) }}
                <!-- <small><a href="http://support.loandisk.com/support/solutions/articles/17000013626-add-savings-product" target="_blank">Help</a></small> -->
            </h1>
        </section>

        <!-- Main content -->
        <section class="content">
            <div class="box box-info">
                <form
                    action="{{ isset($savings_product) && $savings_product ? '/savings/add_savings_product_post/' . $savings_product->id : '/savings/add_savings_product_post' }}"
                    class="form-horizontal" method="post" enctype="multipart/form-data">
                    @csrf

                    <div class="box-body">
                        <div class="panel panel-default">
                            <div class="panel-body bg-gray text-bold">Required Fields:</div>
                        </div>


                        @if ($type == 'fixed_deposit')
                            <div class="form-group">
                                <input type="hidden" name='type' value='fixed_deposit' />

                                <label for="inputName" class="col-sm-3 control-label">Product Name</label>
                                <div class="col-sm-8">
                                    <input type="text" name="product_name" class="form-control" id="inputName"
                                        placeholder=" Product Name"
                                        value="{{ old('product_name', $savings_product->product_name ?? '') }}" required>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="inputDisplayName" class="col-sm-3 control-label">Customer-Facing Name</label>
                                <div class="col-sm-8">
                                    <input type="text" name="display_name" class="form-control" id="inputDisplayName"
                                        maxlength="60" placeholder="RexVault"
                                        value="{{ old('display_name', $savings_product->display_name ?? '') }}">
                                    <span class="help-block">Shown to customers in push notifications and emails. Leave blank to use "RexVault".</span>
                                </div>
                            </div>

                            <div class="form-group">

                                <label for="inputName" class="col-sm-3 control-label">Account Type</label>
                                <div class="col-sm-8">
                                    <select name="account_type" class="form-control" id="inputName" required>
                                        <option value="fixed_deposit"
                                            {{ old('account_type', $savings_product->account_type ?? '') == 'fixed_deposit' ? 'selected' : '' }}>
                                            Fixed Deposit
                                        </option>
                                    </select>
                                </div>
                            </div>

                            <div class="panel panel-default">
                                <div class="panel-body bg-gray text-bold">Optional Fields:</div>
                            </div>

                            <div class="form-group">

                                <label for="inputMinBalanceInterestRate" class="col-sm-3 control-label">Set WHT Tax
                                    Rate</label>
                                <div class="col-sm-8">
                                    <input type="number" name="withholding_tax_rate" class="form-control positive-integer"
                                        id="inputMinBalanceInterestRate" placeholder="Numbers only"
                                        value="{{ old('withholding_tax_rate', $savings_product->withholding_tax_rate ?? 0) }}">
                                </div>

                            </div>

                            <div class="form-group">

                                <label for="inputMinBalanceInterestRate" class="col-sm-3 control-label">Set Penalty
                                    Rate</label>
                                <div class="col-sm-8">
                                    <input type="number" name="penalty_rate" class="form-control positive-integer"
                                        id="inputMinBalanceInterestRate" placeholder="Numbers only"
                                        value="{{ old('penalty_rate', $savings_product->penalty_rate ?? 0) }}">
                                </div>
                            </div>
                        @elseif($type == 'target_savings')
                            <div class="form-group">
                                <input type="hidden" name='type' value='target_savings' />

                                <label for="inputName" class="col-sm-3 control-label">Product Name</label>
                                <div class="col-sm-8">
                                    <input type="text" name="product_name" class="form-control" id="inputName"
                                        placeholder=" Product Name"
                                        value="{{ old('product_name', $savings_product->product_name ?? '') }}" required>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="inputDisplayName" class="col-sm-3 control-label">Customer-Facing Name</label>
                                <div class="col-sm-8">
                                    <input type="text" name="display_name" class="form-control" id="inputDisplayName"
                                        maxlength="60" placeholder="RexSave"
                                        value="{{ old('display_name', $savings_product->display_name ?? '') }}">
                                    <span class="help-block">Shown to customers in push notifications and emails. Leave blank to use "RexSave".</span>
                                </div>
                            </div>

                            <div class="form-group">

                                <label for="inputName" class="col-sm-3 control-label">Account Type</label>
                                <div class="col-sm-8">
                                    <select name="account_type" class="form-control" id="inputName" required>
                                        <option value="target_savings"
                                            {{ old('account_type', $savings_product->account_type ?? '') == 'target_savings' ? 'selected' : '' }}>
                                            Target Savings
                                        </option>
                                    </select>
                                </div>
                            </div>

                            <div class="panel panel-default">
                                <div class="panel-body bg-gray text-bold">Optional Fields:</div>
                            </div>

                            <div class="form-group">

                                <label for="inputMinBalanceInterestRate" class="col-sm-3 control-label">Set WHT Tax
                                    Rate</label>
                                <div class="col-sm-8">
                                    <input type="number" name="withholding_tax_rate" class="form-control positive-integer"
                                        id="inputMinBalanceInterestRate" placeholder="Numbers only"
                                        value="{{ old('withholding_tax_rate', $savings_product->withholding_tax_rate ?? 0) }}">
                                </div>

                            </div>

                            <div class="form-group">

                                <label for="inputMinBalanceInterestRate" class="col-sm-3 control-label">Set Penalty
                                    Rate</label>
                                <div class="col-sm-8">
                                    <input type="number" name="penalty_rate" class="form-control positive-integer"
                                        id="inputMinBalanceInterestRate" placeholder="Numbers only"
                                        value="{{ old('penalty_rate', $savings_product->penalty_rate ?? 0) }}">
                                </div>
                            </div>
                        @elseif($type == 'placement')
                            <div class="form-group">
                                <input type="hidden" name='type' value='placement' />

                                <label for="inputName" class="col-sm-3 control-label">Product Name</label>
                                <div class="col-sm-8">
                                    <input type="text" name="product_name" class="form-control" id="inputName"
                                        placeholder=" Product Name"
                                        value="{{ old('product_name', $savings_product->product_name ?? '') }}" required>
                                </div>
                            </div>

                            <div class="form-group">

                                <label for="inputName" class="col-sm-3 control-label">Account Type</label>
                                <div class="col-sm-8">
                                    <select name="account_type" class="form-control" id="inputName" required>
                                        <option value="placement"
                                            {{ old('account_type', $savings_product->account_type ?? '') == 'placement' ? 'selected' : '' }}>
                                            Placement
                                        </option>
                                    </select>
                                </div>
                            </div>

                            <div class="panel panel-default">
                                <div class="panel-body bg-gray text-bold">Optional Fields:</div>
                            </div>

                            <div class="form-group">

                                <label for="inputMinBalanceInterestRate" class="col-sm-3 control-label">Set WHT Tax
                                    Rate</label>
                                <div class="col-sm-8">
                                    <input type="number" name="withholding_tax_rate"
                                        class="form-control positive-integer" id="inputMinBalanceInterestRate"
                                        placeholder="Numbers only"
                                        value="{{ old('withholding_tax_rate', $savings_product->withholding_tax_rate ?? 0) }}">
                                </div>

                            </div>
                        @else
                            <div class="form-group">

                                <label for="inputName" class="col-sm-3 control-label">Savings Product Name</label>
                                <div class="col-sm-8">
                                    <input type="text" name="product_name" class="form-control" id="inputName"
                                        placeholder="Savings Product Name"
                                        value="{{ old('product_name', $savings_product->product_name ?? '') }}" required>
                                </div>

                            </div>
                            <div class="form-group">

                                <label for="inputName" class="col-sm-3 control-label">Account Type</label>
                                <div class="col-sm-8">
                                    <select name="account_type" class="form-control" id="inputName" required>
                                        <option value="" disabled
                                            {{ old('account_type', $savings_product->account_type ?? '') == '' ? 'selected' : '' }}>
                                            Select Account Type
                                        </option>
                                        <option value="savings"
                                            {{ old('account_type', $savings_product->account_type ?? '') == 'savings' ? 'selected' : '' }}>
                                            Savings
                                        </option>
                                        <option value="current"
                                            {{ old('account_type', $savings_product->account_type ?? '') == 'current' ? 'selected' : '' }}>
                                            Current
                                        </option>
                                        <option value="corporate"
                                            {{ old('account_type', $savings_product->account_type ?? '') == 'corporate' ? 'selected' : '' }}>
                                            Corporate
                                        </option>
                                        <option value="target_savings"
                                            {{ old('account_type', $savings_product->account_type ?? '') == 'target_savings' ? 'selected' : '' }}>
                                            Target Savings
                                        </option>
                                        <option value="placement"
                                            {{ old('account_type', $savings_product->account_type ?? '') == 'placement' ? 'selected' : '' }}>
                                            Placement
                                        </option>
                                    </select>
                                </div>

                            </div>
                            <div class="panel panel-default">
                                <div class="panel-body bg-gray text-bold">Optional Fields:</div>
                            </div>
                            <div class="form-group">
                                <label for="inputDuplicate" class="col-sm-3 control-label">Allow Duplicate Transactions
                                    with same date, time, and amount?</label>
                                <div class="col-sm-8">
                                    <div class="radio">

                                        <label>
                                            <input type="radio" name="allow_duplicate_transactions" value="1"
                                                {{ old('allow_duplicate_transactions', $savings_product->allow_duplicate_transactions ?? 1) == 1 ? 'checked' : '' }}>
                                            Yes
                                        </label>

                                        &nbsp;&nbsp;&nbsp;&nbsp;
                                        <label>
                                            <input type="radio" name="allow_duplicate_transactions" value="0"
                                                {{ old('allow_duplicate_transactions', $savings_product->allow_duplicate_transactions ?? 1) == 0 ? 'checked' : '' }}>
                                            No
                                        </label>
                                    </div>
                                    If you select <b>No</b> above, you can not add duplicate transactions. This is
                                    useful for error checking. Let's say you deposit $100 on 12th March 2017 at 11AM to
                                    John's savings account. If you try to deposit another transaction for $100 on 12th
                                    March 2017 at 11AM for John, the system will give you an error.
                                </div>
                            </div>
                            <hr>
                            <p class="text-red"><b>Savings Interest:</b></p>
                            <div class="well">​The system will not add the interest in the past. It will only add
                                interest from current date. We are assuming that when you add a savings account with
                                transactions, you will already be having the interest calculated from before and the
                                transactions will be added. So we do not add interest in the past to avoid conflict.
                            </div>


                            <div class="form-group">

                                <label for="inputInterestMethod" class="col-sm-3 control-label">Interest Method</label>
                                <div class="col-sm-8">
                                    <select class="form-control" name="interest_method" id="inputInterestMethod">
                                        <option value=""></option>
                                        <option value="last_balance"
                                            {{ old('interest_method', $savings_product->interest_method ?? '') == 'last_balance' ? 'selected' : '' }}>
                                            Last Savings Balance
                                        </option>
                                        <option value="pro_rata"
                                            {{ old('interest_method', $savings_product->interest_method ?? '') == 'pro_rata' ? 'selected' : '' }}>
                                            Pro-Rata Basis
                                        </option>
                                    </select>
                                    <p>Here you can select <b>Last Savings Balance</b> or <b>Pro-Rata Basis</b>. The
                                        <b>Last Savings Balance</b> method will calculate the interest on the last
                                        balance. However, <b>Pro-Rata Basis</b> will look at the balance for each day
                                        and calculate interest for those days only.
                                    </p>
                                </div>
                                <div class="col-sm-1">
                                    <a class="btn btn-primary btn-sm" data-toggle="collapse"
                                        data-target="#decimal_places">Help</a>
                                </div>
                            </div>


                            <div class="form-group">
                                <div class="col-sm-offset-3 col-sm-8">
                                    <div id="decimal_places" class="collapse">
                                        <p>Let's assume we want 12 per annum interest that should be posted monthly at
                                            end of month:</p>
                                        <table class="table table-bordered">
                                            <thead>
                                                <tr class="bg-gray text-bold">
                                                    <td>
                                                        Date
                                                    </td>
                                                    <td>
                                                        Credit
                                                    </td>
                                                    <td>
                                                        Debit
                                                    </td>
                                                    <td>
                                                        Savings Balance
                                                    </td>
                                                    <td>
                                                        Interest Method: Last Savings Balance
                                                    </td>
                                                    <td>
                                                        Interest Method: Pro-Rata Basis
                                                    </td>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                    <td>
                                                        1st April
                                                    </td>
                                                    <td>
                                                        1000
                                                    </td>
                                                    <td>

                                                    </td>
                                                    <td>
                                                        1000
                                                    </td>
                                                    <td>
                                                    </td>
                                                    <td>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td>
                                                        15th April
                                                    </td>
                                                    <td>
                                                        1000
                                                    </td>
                                                    <td>
                                                    </td>
                                                    <td>
                                                        2000
                                                    </td>
                                                    <td>

                                                    </td>
                                                    <td>
                                                        4.60<br>
                                                        12% pa / 365 days = 0.032..% per day.<br>
                                                        14 Days from 1st April to 14th April.<br>
                                                        0.032..% per day x 14 days x 1000 Balance (maintained from 1st
                                                        April to 14th April)/100 = 4.60

                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td>
                                                        20th April
                                                    </td>
                                                    <td>

                                                    </td>
                                                    <td>
                                                        1500
                                                    </td>
                                                    <td>
                                                        500
                                                    </td>
                                                    <td>
                                                    </td>
                                                    <td>
                                                        3.29<br>
                                                        5 Days from 15th April to 19th April.<br>
                                                        0.032..% per day x 5 days x 2000 Balance (maintained from 15th
                                                        April to 19th April)/100 = 3.29
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td>
                                                        30th April<br>(end of month)
                                                    </td>
                                                    <td>

                                                    </td>
                                                    <td>
                                                    </td>
                                                    <td>
                                                        500
                                                    </td>
                                                    <td>
                                                        5<br>(12% pa / 12 months * 500 (last balance) / 100)
                                                    </td>
                                                    <td>
                                                        1.81<br>
                                                        11 Days from 20th April to 30th April.<br>
                                                        0.032..% per day x 11 days x 500 Balance (maintained from 20th
                                                        April to 30th April)/100 = 1.81
                                                    </td>
                                                </tr>
                                                <tr class="text-bold">
                                                    <td>
                                                        Total Interest added on 1st May for 1st April to 30th April
                                                    </td>
                                                    <td>

                                                    </td>
                                                    <td>
                                                    </td>
                                                    <td>
                                                    </td>
                                                    <td>
                                                        5
                                                    </td>
                                                    <td>
                                                        9.70<br>
                                                        (4.60 + 3.29 + 1.81)
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>







                            <div class="form-group show_hide_days_in_year">

                                <label for="inputYearSavingInterestDays" class="col-sm-3 control-label">Days in a Year
                                    for Pro-Rata Savings Interest Calculation</label>
                                <div class="col-sm-8">
                                    <select class="form-control" name="savings_days_in_year_interest"
                                        id="inputYearSavingInterestDays">
                                        <option value=""></option>
                                        <option value="360"
                                            {{ old('savings_days_in_year_interest', $savings_product->savings_days_in_year_interest ?? '') == '360' ? 'selected' : '' }}>
                                            360 days
                                        </option>
                                        <option value="365"
                                            {{ old('savings_days_in_year_interest', $savings_product->savings_days_in_year_interest ?? '') == '365' ? 'selected' : '' }}>
                                            365 days
                                        </option>
                                    </select>
                                    <p>The <b>Interest Rate Per Annum %</b> will be divided by the above days in a year
                                        to calculate daily interest.</p>
                                </div>
                            </div>

                            <div class="form-group">

                                <label for="inputInterestPostingFrequency" class="col-sm-3 control-label">Interest
                                    Posting Frequency on Savings Accounts</label>
                                <div class="col-sm-8">
                                    <select class="form-control" name="interest_posting_frequency"
                                        id="inputInterestPostingFrequency">
                                        <option value=""></option>
                                        @foreach ([1, 2, 3, 4, 6, 12] as $month)
                                            <option value="{{ $month }}"
                                                {{ old('interest_posting_frequency', $savings_product->interest_posting_frequency ?? '') == $month ? 'selected' : '' }}>
                                                Every {{ $month }} month(s)
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="inputRecurringPeriod" class="col-sm-3 control-label">When should Interest be
                                    added to Saving Account?</label>
                                <div class="col-sm-8">
                                    <select class="form-control" name="when_should_interest_be_added"
                                        id="inputRecurringPeriod">
                                        <option value="0"></option>
                                        @for ($i = 1; $i <= 31; $i++)
                                            <option value="{{ $i }}"
                                                {{ old('when_should_interest_be_added', $savings_product->when_should_interest_be_added ?? '') == $i ? 'selected' : '' }}>
                                                {{ $i }}{{ $i == 1 ? 'st' : ($i == 2 ? 'nd' : ($i == 3 ? 'rd' : 'th')) }}
                                                of the month
                                            </option>
                                        @endfor
                                        <option value="32"
                                            {{ old('when_should_interest_be_added', $savings_product->when_should_interest_be_added ?? '') == 32 ? 'selected' : '' }}>
                                            End of the month
                                        </option>
                                    </select>
                                </div>
                            </div>



                            <div class="form-group">

                                <label for="inputMinBalanceInterestRate" class="col-sm-3 control-label">Minimum Balance
                                    for Interest Rate</label>
                                <div class="col-sm-8">
                                    <input type="number" name="minimum_balance_for_interest_rate"
                                        class="form-control positive-integer" id="inputMinBalanceInterestRate"
                                        placeholder="Numbers only"
                                        value="{{ old('minimum_balance_for_interest_rate', $savings_product->minimum_balance_for_interest_rate ?? 0) }}">
                                    Interest rate will only be calculated if the balance is more than or equal to the
                                    minimum balance above.
                                </div>

                            </div>
                            <div class="form-group">
                                <label for="inputMaxWithdrawalCount" class="col-sm-3 control-label">Max Monthly Withdrawals for Interest</label>
                                <div class="col-sm-8">
                                    <input type="number" name="max_withdrawal_count" class="form-control positive-integer"
                                        id="inputMaxWithdrawalCount" placeholder="Leave blank to use system default"
                                        value="{{ old('max_withdrawal_count', $savings_product->max_withdrawal_count ?? '') }}">
                                    <p>If set, customers with more than this number of withdrawals in a month will not receive interest for that month. Leave blank to use the system-wide default.</p>
                                </div>
                            </div>

                            <hr>
                            <p class="text-red"><b>COT (Cost of Transaction):</b></p>
                            <div class="form-group">
                                <label for="inputCotRate" class="col-sm-3 control-label">COT Rate (%)</label>
                                <div class="col-sm-8">
                                    <input type="number" step="0.0001" name="cot_rate" class="form-control"
                                        id="inputCotRate" placeholder="e.g. 0.1"
                                        value="{{ old('cot_rate', $savings_product->cot_rate ?? 0.1) }}">
                                    <p>Monthly COT charged on total outward transfers. Default is 0.1%.</p>
                                </div>
                            </div>
                            <hr>
                            <p class="text-red"><b>Savings Withdrawal:</b></p>
                            <div class="form-group">
                                <label for="inputOverdrawn" class="col-sm-3 control-label">Allow Savings Account to be
                                    Overdrawn</label>
                                <div class="col-sm-8">
                                    <div class="radio">

                                        <label>
                                            <input type="radio" name="allow_savings_overdrawn" id="inputOverdrawnYes"
                                                value="1"
                                                {{ old('allow_savings_overdrawn', $savings_product->allow_savings_overdrawn ?? 1) == 1 ? 'checked' : '' }}>
                                            Yes
                                        </label>
                                        &nbsp;&nbsp;&nbsp;&nbsp;
                                        <label>
                                            <input type="radio" name="allow_savings_overdrawn" id="inputOverdrawnNo"
                                                value="0"
                                                {{ old('allow_savings_overdrawn', $savings_product->allow_savings_overdrawn ?? 1) == 0 ? 'checked' : '' }}>
                                            No
                                        </label>
                                    </div>
                                    If you select <b>Yes</b> above, you will be able to withdraw money from the
                                    borrower's savings account in excess of what the account holds. The balance will
                                    show negative in that case.
                                </div>
                            </div>
                            <div class="form-group">

                                <label for="inputMinBalanceWithdrawal" class="col-sm-3 control-label">Minimum Balance
                                    for Withdrawal</label>
                                <div class="col-sm-8">
                                    <input type="number" name="minimum_balance_for_withdrawal"
                                        class="form-control negative-integer" id="inputMinBalanceWithdrawal"
                                        placeholder="Numbers only"
                                        value="{{ old('minimum_balance_for_withdrawal', $savings_product->minimum_balance_for_withdrawal ?? '') }}">

                                    Leave the above empty if withdrawal should be allowed on any balance. If you type
                                    value, then withdrawal transaction will only be allowed if the balance in the
                                    savings account is more than or equal to the minimum balance above.
                                </div>

                            </div>
                    </div>
                    <hr>
                    @endif

                    {{-- Fixed deposits price from the rate tiers below, so the flat rate is not shown
                         (and not submitted — saving keeps whatever value the product already has). --}}
                    @if ($type != 'fixed_deposit')
                    <div class="form-group">

                        <label for="inputInterestRate" class="col-sm-3 control-label">{{ $type == 'target_savings' ? 'Default Interest Rate Per Annum %' : 'Interest Rate Per Annum %' }}</label>
                        <div class="col-sm-8">
                            <input type="text" name="interest_rate_per_annum"
                                class="form-control required decimal-2-places" id="inputInterestRate"
                                placeholder="Number or decimal only"
                                value="{{ old('interest_rate_per_annum', $savings_product->interest_rate_per_annum ?? '') }}">
                            @if ($type == 'target_savings')
                                <span class="help-block">Used for a plan whose term does not reach any rate tier below, and for every plan when no tiers are set.</span>
                            @endif
                        </div>
                    </div>
                    @endif

                    @if (in_array($type, ['fixed_deposit', 'target_savings']))
                        @php
                            $productTiers = old('rate_tiers', $savings_product->configuration['tiers'] ?? []);
                            $productTiers = is_array($productTiers) ? array_values($productTiers) : [];
                        @endphp
                        <input type="hidden" name="rate_tiers_present" value="1">
                        <div class="form-group">
                            <label class="col-sm-3 control-label">Interest Rate Tiers</label>
                            <div class="col-sm-8">
                                <table class="table table-condensed" id="rateTiersTable">
                                    <thead>
                                        <tr>
                                            <th>Minimum term (days)</th>
                                            <th>Rate % per annum</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($productTiers as $i => $tier)
                                            <tr>
                                                <td><input type="number" min="1" max="3650" step="1" class="form-control" name="rate_tiers[{{ $i }}][min_days]" value="{{ $tier['min_days'] ?? '' }}"></td>
                                                <td><input type="number" min="0" max="100" step="0.01" class="form-control" name="rate_tiers[{{ $i }}][rate]" value="{{ $tier['rate'] ?? '' }}"></td>
                                                <td><button type="button" class="btn btn-default btn-sm rate-tier-remove">Remove</button></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                                <button type="button" class="btn btn-default btn-sm" id="rateTierAdd">Add tier</button>
                                <span class="help-block">
                                    A plan gets the rate of the highest tier whose minimum term it reaches (terms are counted as months &times; 30 days).
                                    @if ($type == 'fixed_deposit')
                                        With no tiers, fixed deposits use the default rates:
                                        @foreach (\App\Services\ProductRateResolver::FALLBACK_FD_TIERS as $fallbackTier)
                                            {{ $fallbackTier['min_days'] }}+ days {{ rtrim(rtrim(number_format($fallbackTier['rate'], 2), '0'), '.') }}%{{ $loop->last ? '.' : ',' }}
                                        @endforeach
                                    @else
                                        With no tiers, every plan uses the default interest rate above.
                                    @endif
                                    Changes apply to new plans and rollovers only — existing plans keep their booked rate.
                                </span>
                            </div>
                        </div>
                        <script>
                            (function () {
                                var table = document.getElementById('rateTiersTable');
                                var next = {{ count($productTiers) }};
                                document.getElementById('rateTierAdd').addEventListener('click', function () {
                                    var row = table.tBodies[0].insertRow();
                                    row.innerHTML =
                                        '<td><input type="number" min="1" max="3650" step="1" class="form-control" name="rate_tiers[' + next + '][min_days]"></td>' +
                                        '<td><input type="number" min="0" max="100" step="0.01" class="form-control" name="rate_tiers[' + next + '][rate]"></td>' +
                                        '<td><button type="button" class="btn btn-default btn-sm rate-tier-remove">Remove</button></td>';
                                    next++;
                                });
                                table.addEventListener('click', function (e) {
                                    if (e.target.classList.contains('rate-tier-remove')) {
                                        e.target.closest('tr').remove();
                                    }
                                });
                            })();
                        </script>
                    @endif

                    <p class="text-red margin"><b>Branches:</b></p>
                    <div class="form-group">

                        <label for="inputBranch" class="col-sm-3 control-label">Access to Branch</label>
                        <div class="col-sm-5">
                            <div class="checkbox">

                                @foreach ($data['branches'] as $branch)
                                    <label>
                                        <input type="checkbox" name="branches[]" value="{{ $branch->id }}">
                                        {{ isset($savings_product) && in_array($branch->id, explode(',', $savings_product->branch_ids)) ? 'checked' : '' }}
                                        {{ $branch->branch_name }}<br>
                                    </label>
                                @endforeach
                            </div>
                            <div class="callout callout-danger">
                                <p><b>Warning:</b> If you do not select any branch, then this savings product will
                                    not be available to any branch</p>
                            </div>

                        </div>
                    </div>



                    <div class="form-group">
                        <label for="inputDeaCashBankAccount" class="col-sm-3 control-label">Specify GL Mapping</label>
                        <div class="col-sm-9">
                            @php
                                if ($type == 'fixed_deposit') {
                                    $glFields = [
                                        'control_gl',
                                        'interest_expense_gl',
                                        'interest_payable_gl',
                                        'wht_gl',
                                        'penalty_gl',
                                        'upfront_interest_gl',
                                    ];
                                    $glFieldLabels = [];
                                } elseif ($type == 'placement') {
                                    $glFields = [
                                        'interest_receivable_gl',
                                        'interest_income_gl',
                                        'wht_gl',
                                    ];
                                    $glFieldLabels = [
                                        'interest_receivable_gl' => 'Interest Receivable GL',
                                        'interest_income_gl' => 'Interest Income GL',
                                        'wht_gl' => 'Withholding Tax GL',
                                    ];
                                } elseif ($type == 'target_savings') {
                                    // fees_income_gl is what the termination payout credits the early-exit
                                    // penalty to; without it operations cannot approve a termination request.
                                    $glFields = [
                                        'control_gl',
                                        'interest_expense_gl',
                                        'interest_payable_gl',
                                        'wht_gl',
                                        'fees_income_gl',
                                    ];
                                    $glFieldLabels = [
                                        'fees_income_gl' => 'Penalty / Fees Income GL',
                                    ];
                                } else {
                                    $glFields = [
                                        'control_gl',
                                        'bank_gl',
                                        'internal_transfer_suspense_gl',
                                        'outward_transfer_suspense_gl',
                                        'interest_expense_gl',
                                        'interest_payable_gl',
                                        'wht_gl',
                                        'cot_income_gl',
                                        'overdraft_gl',
                                    ];
                                    $glFieldLabels = [];
                                }

                            @endphp

                            @foreach ($glFields as $glField)
                                <div class="form-group">
                                    <label
                                        for="{{ $glField }}">{{ $glFieldLabels[$glField] ?? ucwords(str_replace('_', ' ', $glField)) }}</label>
                                    <select name="{{ $glField }}" id="{{ $glField }}"
                                        class="form-control select2-gl">
                                        <option value="">Select GL Account</option>
                                        @foreach ($data['chartOfAccounts'] as $account)
                                            <option value="{{ $account->id }}"
                                                {{ old($glField, $mapping->$glField ?? '') == $account->id ? 'selected' : '' }}>
                                                {{ $account->code }} ({{ $account->name }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            @endforeach
                        </div>
                        <a href="/accounting/bank_accounts/view_bank_accounts" target="_blank">Add/Edit Bank Accounts</a>
                    </div>

                    <hr>


                    <div class="box-footer">
                        <button type="button" class="btn btn-default" onClick="parent.location=''">Back</button>
                        <button type="submit" class="btn btn-info pull-right">Submit</button>
                    </div><!-- /.box-footer -->
                </form>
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
    <script src="/include/js/add_savings_product.js"></script>

    <script>
        $(document).ready(function() {
            // Initialize Select2 for the GL Accounts dropdowns
            $('.select2-gl').select2({
                placeholder: 'Select GL Account',
                allowClear: true,
                width: '100%',
                minimumResultsForSearch: 0, // Ensures all options are shown when opened
                matcher: function(params, data) {
                    if ($.trim(params.term) === '') {
                        return data;
                    }
                    if (data.text.toLowerCase().includes(params.term.toLowerCase())) {
                        return data;
                    }
                    return null;
                }
            });

            // Initialize Select2 for the branches dropdown
            $(".branches_select").select2({
                placeholder: "Select a branch",
                allowClear: true
            });
        });
    </script>
@endpush
