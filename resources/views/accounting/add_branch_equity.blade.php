@extends('layouts.admin')

@section('page-title')
    {{ __('Home Branch') }}
@endsection


@push('page-script')
    <link type="text/css" rel="stylesheet" href="/css/jquery.pwstabs.css">
    <script src="/include/js/jquery.pwstabs.js"></script>
    <link rel="stylesheet" type="text/css" href="/css/jquery.datepick_v2.css">
    <script type="text/javascript" src="/include/js/jquery.plugin.js"></script>
    <script type="text/javascript" ="/include/js/jquery.datepick.min.js"></script>
    <script type="text/javascript" src="/include/js/jquery.numeric.js"></script>
    <link rel="stylesheet" type="text/css"
        href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.css" />

    <script type="text/javascript"
        src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.js">
    </script>
@endpush

@section('content')
    <div class="wrapper">
        <div class="content-wrapper">
            <div class="container-fluid searchBar">
                <form id="searchForm">
                    <div class="input-group" style="width: 100%;">
                        <div class="input-group-btn">
                            <button type="button" class="btn btn-default dropdown-toggle" name="category" id="category"
                                data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" value="Borrowers">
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
                                <li><a href="#" class="search_options">Branch #1</a></li>
                                <li><a href="#" class="search_options">All Branches</a></li>
                            </ul>
                        </div>
                        <input type="text" class="form-control" name="search" id="search" placeholder="Search">
                        <div class="input-group-btn">
                            <button type="submit" class="btn btn-default" id="searchSubmit"><i class="fa fa-search"
                                    aria-hidden="true"></i></button>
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
            <section class="content-header">
                <h1>Add Branch Capital</h1>
            </section>

            <!-- Main content -->
            <section class="content">
                <div class="box box-info">
                    <div class="box-body">
                        <div class="well">
                            <b>Deposit:</b> To deposit money into the branch, type the amount here<br>
                            <b>Withdrawal:</b> To withdraw money from the branch, type the amount in negative for
                            example -10000 means you withdrew 10000 from the branch.
                        </div>
                        <form action="/accounting/dea/add_branch_equity_post" class="form-horizontal" method="post"
                            enctype="multipart/form-data" name="form" id="form">
                            @csrf

                            <div class="form-group">
                                <label for="inputBranchCapitalBranchId" class="col-sm-3 control-label">Select the Branch
                                    to whom the Equity Applies</label>
                                <div class="col-sm-9">
                                    <select class="form-control" name="branch_id" id="inputBranchCapitalBranchId">
                                        @foreach ($branches as $branch)
                                            <option value="{{ $branch->id }}" selected>{{ $branch->branch_name }}
                                                (&#8358;)
                                            </option>
                                        @endforeach
                                    </select>
                                    You will only see the branches above to which you have access to.
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="inputBranchCapitalDate" class="col-sm-3 control-label">Transaction
                                    Date</label>
                                <div class="col-sm-9">
                                    <input type="date" name="transaction_date" class="form-control"
                                        id="inputBranchCapitalDate2" placeholder="dd/mm/yyyy" value="" required>
                                </div>
                            </div>
                            <div class="form-group">

                                <label for="inputBranchCapitalAmount" class="col-sm-3 control-label">Equity
                                    Amount</label>
                                <div class="col-sm-9">
                                    <input type="number" name="equity_amount" class="form-control numeral"
                                        id="inputBranchCapitalAmount" placeholder="Number or decimal only" value=""
                                        required>
                                </div>

                            </div>

                            <div class="form-group">

                                <label for="inputBCDescription" class="col-sm-3 control-label">Description
                                    (optional)</label>
                                <div class="col-sm-9">
                                    <textarea name="description" class="form-control" id="inputBCDescription" rows="3"></textarea>
                                </div>

                            </div>
                            <div class="panel panel-default">
                                <div class="panel-body bg-gray text-bold">Accounting:</div>
                            </div>
                            <p class="text-blue margin text-bold">Select your financial account for journal entry:</p>
                            <div class="form-group">
                                <label for="inputDeaCashBankAccount" class="col-sm-3 control-label">Cash/Bank</label>
                                <div class="col-sm-5">
                                    <select class="form-control" name="bank_account_id" id="inputDeaCashBankAccount">
                                        @foreach ($banks as $bank)
                                            <option value="{{ $bank->id }}">{{ $bank->bank_account_name }}</option>
                                        @endforeach
                                    </select>
                                    <small>To bulk reconcile past entries with bank accounts, please visit
                                        Accounting(left menu) &#8594; <a
                                            href="/accounting/dea/reconcile/reconcile_entries">Reconcile
                                            Entries</a></small>
                                </div>
                                <div class="col-sm-4">
                                    <div class="pull-left" style="margin-top:5px">
                                        <a href="/accounting/bank_accounts/view_bank_accounts"
                                            target="_blank">Add/Edit Bank Accounts</a>
                                    </div>
                                </div>
                            </div>
                            <div class="box-footer">
                                <button type="button" class="btn btn-default" onClick="parent.location=''">Back</button>
                                <button type="submit" class="btn btn-info pull-right submit-button">Submit</button>
                            </div>
                        </form>
                    </div>
                </div>
        </div>
    </div>
@endsection


@push('script')
    <script src="/plugins/select2/select2.full.min.js"></script>
    <script src="/include/js/confirm_dialog1.js"></script>
    <!-- <!-- <script src="/include/js/analytics_live.js"></script> --> -->
    <script>
        $('.numeral').toArray().forEach(function(field) {
            new Cleave(field, {
                numeral: true,
                numeralDecimalMark: '.',
                delimiter: ','
            })
        });
    </script>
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
            $('#inputBranchCapitalDate').datepick({

                defaultDate: '06/08/2024',
                showTrigger: '#calImg',
                yearRange: 'c-20:c+20',
                showTrigger: '#calImg',

                dateFormat: 'dd/mm/yyyy',
                minDate: '01/01/1980'
            });
        });
    </script>
    <script type="text/javascript">
        $('#form').on('submit', function(e) {

            $('.submit-button').prop('disabled', true);
            $('.submit-button').html('<i class="fa fa-spinner fa-spin"></i> Please wait..');
            return true;
        });
    </script>
@endpush
