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
        @include('partials.search_bar')

        <section class="content-header">
            <h1>Add Tax</h1>
        </section>

        <!-- Main content -->
        <section class="content">
            <div class="box box-info">
                <div class="box-body">
                    <form action="/accounting/dea/chart_of_account/add_chart_of_account/add_tax_post"
                        class="form-horizontal" method="post" enctype="multipart/form-data" name="form"
                        id="form">
                        @csrf
                        <input type="hidden" name="back_url" value="" />
                        <input type="hidden" name="add_tax" value="1" />
                        <div class="panel panel-default">
                            <div class="panel-body bg-gray text-bold">
                                Required Fields:
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputTaxName" class="col-sm-3 control-label">Tax Name</label>
                            <div class="col-sm-9">
                                <input type="text" name="tax_name" class="form-control" id="inputTaxName"
                                    placeholder="Name" value="" required />
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputTaxType" class="col-sm-3 control-label">Tax Type</label>
                            <div class="col-sm-9">
                                <select class="form-control" name="tax_type" id="inputTaxType" required>
                                    <option value=""></option>
                                    <option value="1">Sales</option>
                                    <option value="2">Purchases</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputTaxAmountType" class="col-sm-3 control-label">Tax Amount Type</label>
                            <div class="col-sm-5">
                                <div class="radio">
                                    <label>
                                        <input type="radio" name="tax_amount_type"
                                            id="inputTaxAmountTypePercentage" value="percentage" checked />
                                        I want Tax to be percentage % based
                                    </label>
                                </div>
                                <div class="radio">
                                    <label>
                                        <input type="radio" name="tax_amount_type" id="inputTaxAmountTypeFixed"
                                            value="fixed" />
                                        I want Tax to be a fixed amount
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputTaxAmount" id="inputTaxAmountLabel" class="col-sm-3 control-label">Tax
                                Amount</label>
                            <div class="col-sm-2">
                                <input type="text" name="tax_amount" class="form-control decimal-4-places"
                                    id="inputTaxAmount" placeholder="" value="" />
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputTaxDecimalPlaces" class="col-sm-3 control-label">Calculation of Tax:
                                Decimal Places</label>
                            <div class="col-sm-6">
                                <select class="form-control" name="tax_decimal_places" id="inputTaxDecimalPlaces">
                                    <option value="round_off_to_two_decimal">
                                        Round Off to 2 Decimal Places
                                    </option>
                                    <option value="round_up_to_two_decimal">
                                        Round Up to 2 Decimal Places
                                    </option>
                                    <option value="round_down_to_two_decimal">
                                        Round Down to 2 Decimal Places
                                    </option>
                                    <option value="round_off_to_one_decimal">
                                        Round Off to 1 Decimal Place
                                    </option>
                                    <option value="round_up_to_one_decimal">
                                        Round Up to 1 Decimal Place
                                    </option>
                                    <option value="round_down_to_one_decimal">
                                        Round Down to 1 Decimal Place
                                    </option>
                                    <option value="round_off_to_integer">
                                        Round Off to Integer
                                    </option>
                                </select>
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

                                </select><br />
                                Click in the box above to select multiple branches. To
                                remove all branches with a single click, click on the
                                <b>x</b> button on top right of the above box.
                            </div>
                        </div>
                        <div class="box-footer">
                            <button type="button" class="btn btn-default" onClick="parent.location=''">
                                Back
                            </button>
                            <button type="submit" class="btn btn-info pull-right submit-button">
                                Submit
                            </button>
                        </div>
                        <!-- /.box-footer -->
                    </form>
                </div>
            </div>
            <script>
                $("#pre_loader").hide();
            </script>
        </section>
    </div>
    <!-- /.content-wrapper -->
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
    $("#remove").click(function(e) {
        e.preventDefault();
        $(
            ".numeric,.positive,.positive-integer,.decimal-2-places,.decimal-4-places"
        ).removeNumeric();
    });
</script>
<script>
    function checkTaxAmountTypeRadio() {
        var inputTaxAmountLabel = document.getElementById(
            "inputTaxAmountLabel"
        );
        var inputTaxAmount = document.getElementById("inputTaxAmount");
        if (document.getElementById("inputTaxAmountTypePercentage").checked) {
            inputTaxAmountLabel.innerHTML = "Tax Amount %";
            inputTaxAmount.placeholder = "%";
        } else if (document.getElementById("inputTaxAmountTypeFixed").checked) {
            inputTaxAmountLabel.innerHTML = "Tax Amount";
            inputTaxAmount.placeholder = "Amount";
        }
    }
    $("input[type=radio][name=tax_amount_type]").on("change", function() {
        checkTaxAmountTypeRadio();
    });
    checkTaxAmountTypeRadio();
</script>
<script>
    $(function() {
        //Initialize Select2 Elements
        $(".branches_select").select2({
            placeholder: "Select a value",

            allowClear: true,
        });
    });
</script>
<script type="text/javascript">
    $("#form").on("submit", function(e) {
        $(".submit-button").prop("disabled", true);
        $(".submit-button").html(
            '<i class="fa fa-spinner fa-spin"></i> Please wait..'
        );
        return true;
    });
</script>
@endpush