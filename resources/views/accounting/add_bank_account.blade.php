@extends('layouts.admin')

@section('page-title')
{{ __('Home Branch') }}
@endsection


@push('page-script')

<link rel="stylesheet" type="text/css"
    href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.css" />

<script type="text/javascript"
    src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.js">
</script>
@endpush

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


@section('content')


<div class="content-wrapper">
    @include('partials.search_bar')

    <section class="content-header">
        <h1>Add Bank Account</h1>
    </section>

    <!-- Main content -->
    <section class="content">
        <div class="box box-info">
            <div class="box-body">
                <form action="/accounting/dea/add_bank_account_post/bank_account"
                    class="form-horizontal" method="post" enctype="multipart/form-data" name="form"
                    id="form">
                    @csrf
                    <input type="hidden" name="back_url" value="">
                    <input type="hidden" name="bank_account" value="1">
                    <input type="hidden" name="add_coa" value="1">
                    <div class="panel panel-default">
                        <div class="panel-body bg-gray text-bold">Required Fields:</div>
                    </div>
                    <div class="form-group">

                        <label for="inputCode" class="col-sm-3 control-label">Code</label>
                        <div class="col-sm-9">
                            <input type="number" name="code" class="form-control positive-integer"
                                id="inputCode" placeholder="Unique Code" value="" minlength="4"
                                maxlength="4" required>
                            Code can be any number between 0001 and 9999
                        </div>
                    </div>
                    <div class="form-group">

                        <label for="inputName" class="col-sm-3 control-label">Bank Account Name</label>
                        <div class="col-sm-9">
                            <input type="text" name="bank_account_name" class="form-control" id="inputName"
                                placeholder="Account Name" value="" required>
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
                                @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}">{{ $branch->branch_name }}
                                </option>
                                @endforeach

                            </select><br>
                            Click in the box above to select multiple branches. To remove all branches with a
                            single click, click on the <b>x</b> button on top right of the above box.
                        </div>
                    </div>
                    <div class="box-footer">
                        <button type="button" class="btn btn-default"
                            onClick="parent.location=''">Back</button>
                        <button type="submit" class="btn btn-info pull-right submit-button">Submit</button>
                    </div><!-- /.box-footer -->
                </form>
            </div>
        </div>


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