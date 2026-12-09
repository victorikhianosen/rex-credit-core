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
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    @include('partials.search_bar')

    <section class="content-header">
        <h1>Add Chart of Account</h1>
    </section>

    <!-- Main content -->
    <section class="content">
        <div class="box box-info">
            <div class="box-body">
                <form action="/accounting/dea/chart_of_account/add_chart_of_account_post"
                    class="form-horizontal" method="post" enctype="multipart/form-data" name="form"
                    id="form">
                    @csrf
                    <input type="hidden" name="back_url" value="">
                    <input type="hidden" name="bank_account" value="">
                    <input type="hidden" name="add_coa" value="1">
                    <div style="margin-bottom:10px;">
                        <a class="btn btn-primary mb-3" href="/accounting/dea/chart_of_account/bulk_add_chart_of_account">
                            <div class="text-bold">Bulk Upload Chart of Account
                            </div>
                        </a>

                    </div>
                    <div class="well">
                        <h3 style="margin-top: 0"><b>Please read this before using this page to create a chart
                                of account</b></h3>
                        <h4><u><b>Bank Account:</b></u></h4>
                        <p>If you are looking to add a bank account, please add it at <a
                                href="/admin/index" target="_blank">Admin</a>(top
                            menu) &#8594; <b>Accounting</b> &#8594; <a
                                href="/accounting/dea/bank_accounts/view_bank_accounts" target="_blank">Bank Accounts</a> &#8594; <b>Add Bank Account</b> button. We
                            will automatically create a chart of account for you and then you can select this
                            bank account in various categories such as Add Loan, Add Loan Repayment, Add
                            Expense, Add Other Income, and Add Savings Transaction.</p>
                        <h4><u><b>Taxes:</b></u></h4>
                        <p>If you are looking to add a tax rate, please add it at <a
                                href="/admin/index" target="_blank">Admin</a>(top
                            menu) &#8594; <b>Accounting</b> &#8594; <a
                                href="/accounting/dea/taxes/view_taxes" target="_blank">Taxes</a> &#8594; <b>Add Tax</b> button. We will automatically
                            create a chart of account for you and then you can select this tax in various
                            categories such as Add Expense, and Add Other Income.</p>
                        <h4><u><b>Expense:</b></u></h4>
                        <p>If you are looking to add a chart of account for an expense category such as
                            Accomodation or Fuel Expenses, please add it at <a
                                href="/admin/index" target="_blank">Admin</a>(top
                            menu) &#8594; <b>Expenses</b> &#8594; <a
                                href="/admin/view_expense_types" target="_blank">Expense Types</a> &#8594; <b>Add Expense Type</b> button. We
                            will automatically create a chart of account for you and then you can either do a
                            manual journal entry or use <b>Expenses</b> (left menu) to add an expense.</p>
                        <h4><u><b>Other Income:</b></u></h4>
                        <p>If you are looking to add a chart of account for an other income category such as
                            Rental Income or Collateral Sale, please add it at <a
                                href="/admin/index" target="_blank">Admin</a>(top
                            menu) &#8594; <b>Other Income</b> &#8594; <a
                                href="/admin/view_other_income_types" target="_blank">Other Income Types</a> &#8594; <b>Add Other Income Type</b>
                            button. We will automatically create a chart of account for you and then you can
                            either do a manual journal entry or use <b>Other Income</b> (left menu) to add an
                            other income.</p>
                    </div>
                    <div class="form-group">

                        <label for="inputCode" class="col-sm-3 control-label">Code</label>
                        <div class="col-sm-9">
                            <input type="number" min="0" name="coa_code"
                                class="form-control positive-integer" id="inputCode"
                                placeholder="Unique Code" value="" minlength="4" maxlength="4"
                                required>
                            Code can be any number between 0001 and 9999
                        </div>
                    </div>
                    <div class="form-group">

                        <label for="inputName" class="col-sm-3 control-label">Name</label>
                        <div class="col-sm-9">
                            <input type="text" name="coa_name" class="form-control" id="inputName"
                                placeholder="Account Name" value="" required>
                        </div>
                    </div>
                    <div class="form-group">

                        <label for="inputAccountGroupId" class="col-sm-3 control-label">Account Type</label>
                        <div class="col-sm-9">
                            <select class="form-control account_type_select" name="coa_account_type_id"
                                id="inputAccountGroupId" required>
                                <option value=""></option>
                                @foreach ($groups as $group)
                                <optgroup label="{{ $group->name }}">
                                    @foreach ($group->account_types as $type)
                                    <option value="{{ $type->id }}">{{ $type->name }}</option>
                                    @endforeach
                                </optgroup>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="inputCashFlowType" class="col-sm-3 control-label">Cash Flow Type</label>
                        <div class="col-sm-9">
                            <select class="form-control" name="coa_cash_flow_type_id" id="inputCashFlowType"
                                required>
                                <option value=""></option>
                                @foreach ($cash_flow_types as $cf)
                                <option value="{{ $cf->id }}">
                                    {{ $cf->name }}
                                </option>
                                @endforeach
                            </select>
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
                        <label for="inputBranch" class="col-sm-3 control-label">Bring Forward</label>
                        <div class="col-sm-9">
                            <select data-placeholder="Select Branches" class="form-control" id=""
                                name="bring_forward" required>

                                @foreach (['Yes', 'No'] as $answer)
                                <option value="{{ $answer }}" selected>{{ $answer }}
                                </option>
                                @endforeach
                            </select><br>
                            Click in the box above to select multiple branches. To remove all branches with a
                            single click, click on the <b>x</b> button on top right of the above box.
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="inputBranch" class="col-sm-3 control-label">Access to Branches</label>
                        <div class="col-sm-9">
                            <select data-placeholder="Select Branches" class="form-control branches_select"
                                id="HomeBranchSelect" name="access_branches[]" multiple required>

                                @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" selected>{{ $branch->branch_name }}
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
        <script>
            $("#pre_loader").hide();
        </script>

    </section>
</div><!-- /.content-wrapper -->

@endsection

@push('script')

<script src="/plugins/select2/select2.full.min.js"></script>
<script src="/include/js/confirm_dialog1.js"></script>
<!-- <!-- <script src="/include/js/analytics_live.js"></script> --> -->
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