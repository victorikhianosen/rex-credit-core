@extends('layouts.admin')

@section('page-title')
    {{ __('Home Branch') }}
@endsection


@push('page-script')
    <link type="text/css" rel="stylesheet" href="/css/jquery.pwstabs.css">
    <script src="/include/js/jquery.pwstabs.js"></script>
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
        <!-- Content Wrapper. Contains page content -->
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
                <h1>Add Bank Account</h1>
            </section>

            <!-- Main content -->
            <section class="content">
                <div class="box box-info">
                    <div class="box-body">
                        <form action = "/accounting/dea/add_bank_account_post/bank_account" class="form-horizontal"
                            method="post" enctype="multipart/form-data" name="form" id="form">
                            @csrf
                            <input type="hidden" name="isUpdate" value="yes">
                            <input type="hidden" name="bank_account" value="1">
                            <input type="hidden" name="bank_id" value="{{ $bank->id }}">
                            <div class="panel panel-default">
                                <div class="panel-body bg-gray text-bold">Required Fields:</div>
                            </div>
                            <div class="form-group">

                                <label for="inputCode" class="col-sm-3 control-label">Code</label>
                                <div class="col-sm-9">
                                    <input type="number" name="code" class="form-control positive-integer"
                                        id="inputCode" placeholder="Unique Code" value="{{ $bank->code }}" minlength="4"
                                        maxlength="4" required>
                                    Code can be any number between 0001 and 9999
                                </div>
                            </div>
                            <div class="form-group">

                                <label for="inputName" class="col-sm-3 control-label">Bank Account Name</label>
                                <div class="col-sm-9">
                                    <input type="text" name="bank_account_name" class="form-control" id="inputName"
                                        placeholder="Account Name" value="{{ $bank->bank_account_name }}" required>
                                </div>
                            </div>
                            <div class="form-group">

                                <label for="inputCurrency" class="col-sm-3 control-label">Currency</label>
                                <div class="col-sm-9" style="margin-top: 7px">You can not select currency as branches
                                    can have different currencies in the account. The system will assume that the branch
                                    currency is the currency of this chart of account. For this branch, this would be
                                    NGN. Please note that if your branches have different currencies, you will not be
                                    allowed to be view consolidated accounting reports.</div>
                            </div>
                            <div class="form-group">
                                <label for="inputBranch" class="col-sm-3 control-label">Set Default for the following
                                    Categories (optional)</label>
                                <div class="col-sm-9">
                                    <select data-placeholder="Select Default Categories"
                                        class="form-control coa_default_categories_select" id="CoaDefaultSelect"
                                        name="coa_default_categories[]" multiple>
                                        <optgroup label="Add Loan:">
                                            <option value="add_loan-240872">Add Loan for Business Loan</option>
                                            <option value="add_loan-240874">Add Loan for Overseas Worker Loan</option>
                                            <option value="add_loan-240875">Add Loan for Pensioner Loan</option>
                                            <option value="add_loan-240871">Add Loan for Personal Loan</option>
                                            <option value="add_loan-240873">Add Loan for Student Loan</option>
                                        </optgroup>
                                        <optgroup label="Add Repayment:">
                                            <option value="add_repayment-240872">Add Repayment for Business Loan
                                            </option>
                                            <option value="add_repayment-240874">Add Repayment for Overseas Worker Loan
                                            </option>
                                            <option value="add_repayment-240875">Add Repayment for Pensioner Loan
                                            </option>
                                            <option value="add_repayment-240871">Add Repayment for Personal Loan
                                            </option>
                                            <option value="add_repayment-240873">Add Repayment for Student Loan
                                            </option>
                                        <optgroup label="Expense:">
                                            <option value="add_expense">Add Expense</option>
                                        <optgroup label="Other Income:">
                                            <option value="add_other_income">Add Other Income</option>
                                        <optgroup label="Add Savings Transaction:">
                                            <option value="add_savings_transaction-6500">Add Savings Transaction for
                                                Hida Savings</option>
                                        <optgroup label="Add Investor Transaction:">
                                        <optgroup label="Branch Capital:">
                                            <option value="add_branch_capital">Add Branch Capital</option>
                                        <optgroup label="Payroll:">
                                            <option value="add_payroll">Add Payroll</option>
                                    </select>
                                    Click in the box above to select multiple categories. This bank will be auto
                                    selected for the above selected categories.
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="inputBranch" class="col-sm-3 control-label">Access to Branches</label>
                                <div class="col-sm-9">
                                    <select data-placeholder="Select Branches" class="form-control branches_select"
                                        id="HomeBranchSelect" name="access_branches[]" multiple required>
                                        @php
                                            $array = explode(',', $bank->branches_id);
                                        @endphp
                                        @foreach ($branches as $branch)
                                            @php
                                                $selected = in_array($branch->id, $array);
                                            @endphp
                                            <option value="{{ $branch->id }}"
                                                @if ($selected) selected @endif>
                                                {{ $branch->branch_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <br>
                                    Click in the box above to select multiple branches. To remove all branches with a
                                    single click, click on the <b>x</b> button on top right of the above box.
                                </div>
                            </div>
                            <div class="box-footer">
                                <button type="button" class="btn btn-default" onClick="parent.location=''">Back</button>
                                <button type="submit" class="btn btn-info pull-right submit-button">Submit</button>
                            </div>
                        </form>
                    </div>
                </div>


            </section>
        </div><!-- /.content-wrapper -->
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
    <script>
        $(function() {
            //Initialize Select2 Elements
            $(".coa_default_categories_select").select2({
                placeholder: "Select a value"

                    ,
                allowClear: true
            });

        });
    </script>
    <script>
        $(function() {
            //Initialize Select2 Elements
            $(".branches_select").select2({
                placeholder: "Select a value"

                    ,
                allowClear: true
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
