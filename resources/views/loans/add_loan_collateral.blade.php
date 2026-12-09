@extends('layouts.admin')

@section('page-title')
{{__('Home Branch')}}
@endsection
@php
$collateraStatus = collateraStatus();
@endphp

@push('page-script')

<link rel="stylesheet" type="text/css" href="/css/jquery.datepick_v2.css">
<script type="text/javascript" src="/include/js/jquery.plugin.js"></script>
<script type="text/javascript" src="/include/js/jquery.datepick.min.js"></script>
<script type="text/javascript" src="/include/js/jquery.numeric.js"></script>
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.css" />

<script type="text/javascript" src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.js"></script>

@endpush

@section('content')

<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    @include('partials.search_bar')

    <section class="content">
        <div class="box box-info">
            <div class="box-body">
                <form action="/collateral/add_collateral?loan_id={{request()->query('loan_id')}}" class="form-horizontal" method="post" enctype="multipart/form-data" id="form">
                    @csrf
                    <input type="hidden" name="add_collateral" value="1">
                    <div class="panel panel-default">
                        <div class="panel-body bg-gray text-bold">Required Fields:</div>
                    </div>
                    <div class="form-group">
                        <label for="inputCollateralTypeId" class="col-sm-3 control-label">Type</label>
                        <div class="col-sm-4">
                            <select class="form-control" name="collateral_type_id" id="inputCollateralTypeId">
                                @foreach(getLoanCollateral() as $cola)
                                <option value="{{$cola->id}}">
                                    {{$cola->title}}
                                </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-4">
                            <div class="pull-left" style="margin-top:5px">
                                <!-- <a href="/admin/view_collateral_types" target="_blank">Add/Edit</a> -->
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="inputCollateralFirstName" class="col-sm-3 control-label">Product Name</label>
                        <div class="col-sm-9">
                            <input type="text" name="collateral_product_name" class="form-control" id="inputCollateralFirstName" placeholder="Product Name" value="" required="">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputCollateralRegisterAddDate" class="col-sm-3 control-label">Register Date</label>
                        <div class="col-sm-9">
                            <input type="date" name="collateral_add_date" class="form-control is-datepick" id="inputCollateralRegisterAddDate" placeholder="Date" value="" required="">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputCollateralPresentVal" class="col-sm-3 control-label">Value</label>
                        <div class="col-sm-9">
                            <input type="text" name="collateral_present_value" class="form-control numeral" id="inputCollateralPresentVal" placeholder="Amount" value="" required="" oninput="formatWithComma(this)">
                        </div>
                    </div>
                    <div class="panel panel-default">
                        <div class="panel-body bg-gray text-bold">Current Status:</div>
                    </div>
                    <div class="form-group">
                        @foreach($collateraStatus as $sta)
                        <div class="row margin">
                            <div class="col-xs-3  col-sm-offset-3">
                                <div class="radio">
                                    <label>
                                        <input type="radio" name="collateral_status" value="{{$sta->id}}" required="">{{$sta->name}}
                                    </label>
                                </div>
                            </div>

                            <div class="col-xs-4">
                                <input type="date" name="collateral_status_date_{{$sta->id}}" id="collateral_status_date_1" class="form-control is-datepick" placeholder="Date" value="">
                            </div>
                        </div>
                        @endforeach
                    </div>
                    <a name="link_loan"></a><br>
                    <div class="panel panel-default">
                        <div class="panel-body bg-gray text-bold">Link Collateral to Loan(s)</div>
                    </div>
                    <div class="well">
                        You can link this collateral to a single loan or multiple loans. If you select multiple loans, the Loan to Value ratios will take into account the principal released for all the selected loans.
                    </div>
                    <div class="form-group">
                        <label for="inputCollateralLoan" class="col-sm-3 control-label">Link to Loan(s)</label>
                        <div class="col-sm-9">
                            <select name="linked_loans[]" class="select2 form-control form-select" id="" multiple required>
                                @foreach($otherLoans as $l)
                                <option @if($loan->id == $l->id) Selected @endif value="{{$l->id}}">{{$l->application_id}}({{number_format($l->loan_amount, 2)}})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="panel panel-default">
                        <div class="panel-body bg-gray text-bold">Optional Fields:</div>
                    </div>
                    <div class="form-group">
                        <label for="inputCollateralSerialNumber" class="col-sm-3 control-label">Serial Number</label>
                        <div class="col-sm-9">
                            <input type="text" name="collateral_serial_number" class="form-control" id="inputCollateralSerialNumber" placeholder="Serial Number" value="">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="inputCollateralModelName" class="col-sm-3 control-label">Model Name</label>
                        <div class="col-sm-9">
                            <input type="text" name="collateral_model_name" class="form-control" id="inputCollateralModelName" placeholder="Model Name" value="">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="inputCollateralModelNumber" class="col-sm-3 control-label">Model Number</label>
                        <div class="col-sm-9">
                            <input type="text" name="collateral_model_number" class="form-control" id="inputCollateralModelNumber" placeholder="Model Number" value="">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="inputCollateralColour" class="col-sm-3 control-label">Colour</label>
                        <div class="col-sm-9">
                            <input type="text" name="collateral_colour" class="form-control" id="inputCollateralColour" placeholder="Color" value="">
                        </div>
                    </div>


                    <div class="form-group">
                        <label for="inputCollateralDateofMan" class="col-sm-3 control-label">Date of Manufacture</label>
                        <div class="col-sm-9">
                            <input type="date" name="collateral_date_of_man" class="form-control is-datepick" id="inputCollateralDateofMan" placeholder="Date" value="">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="inputCollateralCondition" class="col-sm-3 control-label">Condition</label>
                        <div class="col-sm-4">
                            <select class="form-control" name="collateral_condition" id="inputCollateralCondition">
                                <option value="0"></option>
                                <option value="1">Excellent</option>
                                <option value="2">Good</option>
                                <option value="3">Fair</option>
                                <option value="4">Damaged</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">

                        <label for="inputCollateralAddress" class="col-sm-3 control-label">Address</label>
                        <div class="col-sm-9">
                            <input type="text" name="collateral_address" class="form-control" id="inputCollateralAddress" placeholder="Address" value="">
                            <p>If collateral is with borrower, you should enter the address where it is located</p>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="inputCollateralDescription" class="col-sm-3 control-label">Description</label>
                        <div class="col-sm-9">
                            <textarea name="collateral_description" class="form-control" id="inputCollateralDescription" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="form-group">

                        <label for="user_picture" class="col-sm-3 control-label">Collateral Photo</label>
                        <div class="col-sm-9">
                            <div class="multi_file_uploader">
                                <input type="text" hidden id="uploaded_files" name="loan_files" value="">
                                <div id="my-dropzone" class="dropzone">
                                    <div class="dz-message clickable">
                                        <button class="btn btn-primary" type="button">Select files to upload</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="panel panel-default">
                        <div class="panel-body bg-gray text-bold">For Vehicles only (optional):</div>
                    </div>
                    <div class="form-group">
                        <label for="inputCollateralRegistrationNumber" class="col-sm-3 control-label">Registration Number</label>
                        <div class="col-sm-9">
                            <input type="text" name="collateral_registration_number" class="form-control" id="inputCollateralRegistrationNumber" placeholder="Registration Number" value="">
                        </div>
                    </div>
                    <div class="form-group">

                        <label for="inputCollateralMileage" class="col-sm-3 control-label">Mileage</label>
                        <div class="col-sm-9">
                            <input type="text" name="collateral_mileage" class="form-control" id="inputCollateralMileage" placeholder="Mileage" value="">
                        </div>
                    </div>
                    <div class="form-group">

                        <label for="inputCollateralEngineNumber" class="col-sm-3 control-label">Engine Number</label>
                        <div class="col-sm-9">
                            <input type="text" name="collateral_engine_number" class="form-control" id="inputCollateralEngineNumber" placeholder="Engine Number" value="">
                        </div>
                    </div>
                    <hr>
                    <div class="box-footer">
                        <button type="button" onclick="window.history.back()" class="btn btn-default">Back</button>
                        <button type="submit" class="btn btn-info pull-right submit-button">Submit</button>
                    </div>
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
<!-- <script src="/include/js/analytics_live.js"></script> -->
<script type="text/javascript">
    function redirectToPreviousPage() {
        window.history.back();
    }
    function formatWithComma(input) {
        let value = input.value.replace(/[^0-9.]/g, '');
        let formattedValue = value.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        input.value = formattedValue;
    }
</script>

<script>
    $(function() {
        //Initialize Select2 Elements
        $(".select2").select2({
            placeholder: "Select a value",
            allowClear: true
        });
    });
</script>
<!-- Modal -->
@endpush