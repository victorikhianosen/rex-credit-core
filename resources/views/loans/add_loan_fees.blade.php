@extends('layouts.admin')

@section('page-title')
{{__('Home Branch')}}
@endsection


@push('page-script')
<link rel="stylesheet" type="text/css" href="/css/jquery.datepick_v2.css">
<script type="text/javascript" src="/include/js/jquery.plugin.js"></script>
<script type="text/javascript" src="/include/js/jquery.datepick.min.js"></script>
<script type="text/javascript" src="/include/js/jquery.numeric.js"></script>
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.css" />

<script type="text/javascript" src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.js"></script>
<script src="/include/js/cleave.min.js"></script>
@endpush

@section('content')
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">

    @include('partials.search_bar')

    <!-- Content Header (Page header) -->
    <section class="content-header">
        <h1> Loan Fees
            <!-- <small><a href="/support/solutions/articles/17000013634-add-loan-product" target="_blank">Help</a></small> -->
        </h1>
    </section>

    <!-- Main content -->
    <section class="content">
        <div class="box box-info">
            <form action="/admin/add_loan_fees" class="form-horizontal" method="post" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="back_url" value="">
                <input type="hidden" name="loan_fee" value="{{isset($data) && $data->id ? base64_encode($data->id) : ''}}">
                <div class="box-body">
                    <div class="form-group">

                        <label for="inputName" class="col-sm-3 control-label">Name</label>
                        <div class="col-sm-5">
                            <input type="text" name="name" class="form-control" id="inputName" placeholder="Loan Fee Name"
                                value="{{ old('name', $data->name ?? '') }}" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="control_gl" class="col-sm-3 control-label">Select Control GL</label>
                        <div class="col-sm-5">
                            <select name="control_gl" id="control_gl" class="form-control" required>
                                <option value="">-- Select Control GL --</option>
                                @foreach($coas as $id => $name)
                                <option value="{{ $id }}"
                                    {{ old('control_gl', $data->control_gl ?? '') == $id ? 'selected' : '' }}>
                                    {{ $name }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    
                    <hr>
                    <div class="well">
                        <p>If you select fixed amount, then you will need to enter exact value of loan fee when you add a loan. But, if you select percentage % based, loan fee will be calculated as a percentage of the principal and/or interest amount of the loan.</p>
                    </div>
                    <div class="form-group">
                        <label for="inputName" class="col-sm-3 control-label">Fee Calculation</label>
                        <div class="col-sm-9">
                            <div class="radio">
                                <label>
                                    <input type="radio" name="fee_calculation_type" value="fixed"
                                        {{ (old('fee_calculation_type', $data->fee_calculation_type ?? '') == 'fixed') ? 'checked' : '' }}>
                                    I want Fee to be a fixed amount

                                </label>
                            </div>
                            <div class="radio">
                                <label>
                                    <input type="radio" name="fee_calculation_type" value="percentage"
                                        {{ (old('fee_calculation_type', $data->fee_calculation_type ?? '') == 'percentage') ? 'checked' : '' }}>
                                    I want Fee to be percentage % based
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="inputFeePercentageCalculation" class="col-sm-3 control-label">Calculate Fee percentage % of </label>
                        <div class="col-sm-9">
                            <div class="radio">
                                <label>
                                    <input type="radio" name="fee_percentage_of" value="total_principal_amount"
                                        {{ (old('fee_percentage_of', $data->fee_percentage_of ?? '') == 'total_principal_amount') ? 'checked' : '' }}> Total Loan Due Principal Amount
                                </label>
                            </div>
                            <div class="radio">
                                <label>
                                    <input type="radio" name="fee_percentage_of" id="" value="total_interest_amount"
                                        {{ (old('fee_percentage_of', $data->fee_percentage_of ?? '') == 'total_interest_amount') ? 'checked' : '' }}> Total Loan Due Interest Amount
                                </label>
                            </div>
                            <div class="radio">
                                <label>
                                    <input type="radio" name="fee_percentage_of" id="" value="total_principal_and_interest_amount"
                                        {{ (old('fee_percentage_of', $data->fee_percentage_of ?? '') == 'total_principal_and_interest_amount') ? 'checked' : '' }}> Total Loan Due Principal and Interest Amount
                                </label>
                            </div>

                            @php
                            /*
                            <br>

                            <p><i><b>OR</b></i></p>
                            <div class="radio">
                                <label>
                                    <input type="radio" name="fee_percentage_of" id="inputFeesTypeChoose" value="zz_choose_fees"> Select Fees Below

                                </label>
                            </div>
                            <select class="form-control fees_select" name="fees_ids[]" multiple style="width: 100%;">
                                @foreach($fees as $fee)
                                <option value="{{ $fee->id }}"
                                    {{ isset($data) && in_array($fee->id, old('fees_ids', $data->fees_ids ?? [])) ? 'selected' : '' }}>
                                    {{ $fee->name }}
                                </option>
                                @endforeach
                            </select>
                            */
                            @endphp
                        </div>
                    </div>
                    <hr>
                    <div class="well">
                        <p>Deductable Fees is a fee that is deducted from the principal amount of the loan. For example if you give a loan for 1000 and the deductable fee is 100, the fee would be deducted from 1000 and remaining amount of 900 would be given to borrower. But the borrower still has to pay back the 1000. These fees are <u>not</u> added on top of the loan. If you want the fee to be charged on top of the loan, do not check the below box.</p>
                    </div>
                    <div class="form-group">
                        <label for="inputName" class="col-sm-3 control-label">Deductable Fees</label>
                        <div class="col-sm-9">
                            <div class="checkbox">
                                <label>
                                    <input type="checkbox" name="deductable_fees" value="1"
                                        {{ old('deductable_fees', $data->deductable_fees ?? false) ? 'checked' : '' }}> Deduct Fee from Principal Amount?
                                </label>
                            </div>
                        </div>
                    </div>

                </div>
                <div class="box-footer">
                    <button type="button" class="btn btn-default" onClick="parent.location=''">Back</button>
                    <button type="submit" class="btn btn-info pull-right">Submit</button>
                </div><!-- /.box-footer -->
            </form>
        </div>


    </section>
</div><!-- /.content-wrapper -->
@endsection

@push('script')
<script>
    $("#pre_loader").hide();
</script>
<script src="https://x.loandisk.com/plugins/select2/select2.full.min.js"></script>
<script src="https://x.loandisk.com/bootstrap/js/bootstrap.min.js"></script>
<script src="https://x.loandisk.com/dist/js/app.min.js"></script>

<script src="https://x.loandisk.com/include/js/confirm_dialog1.js"></script>
<script src="https://x.loandisk.com/include/js/analytics_live.js"></script>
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
        $(".fees_select").select2({
            placeholder: "Choose Fees"

                ,
            allowClear: true
        });

    });
</script>
<script src="https://x.loandisk.com/include/js/add_loan_fee.js"></script>


@endpush