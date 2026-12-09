@extends('layouts.admin')

@section('page-title')
{{__('Company')}}
@endsection


@push('page-script')

<link rel="stylesheet" type="text/css" href="/css/jquery.datepick_v2.css">
<script type="text/javascript" src="/include/js/jquery.plugin.js"></script>
<script type="text/javascript" src="/include/js/jquery.datepick.min.js"></script>
<script type="text/javascript" src="/include/js/jquery.numeric.js"></script>
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.css" />

<script type="text/javascript" src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.js"></script>

@endpush


@section('content')
@php
$activeBranch = activeBranch();
@endphp
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    <!-- @include("partials.admin_search") -->

    <div class="container-fluid searchBar">
        <section class="content">
            <div class="box box-info" data-select2-id="19">
                <div class="box-body" data-select2-id="18">
                    <form action="/admin/manage_company" class="form-horizontal" method="post" enctype="multipart/form-data" id="form" data-select2-id="form">
                        @csrf
                        <input type="hidden" name="back_url" value="/admin/view_branches">
                        <input type="hidden" name="add_branch" value="1">
                        <div class="panel panel-default">
                            <div class="panel-body bg-gray text-bold">Required Fields:</div>
                        </div>
                        <div class="form-group">
                            <label for="inputBranchName" class="col-sm-3 control-label">Company Name</label>
                            <div class="col-sm-7">
                                <input
                                    type="text"
                                    name="company_name"
                                    class="form-control"
                                    id="inputBranchName"
                                    placeholder="Company Name"
                                    value="{{ old('branch_name', $company->company_name ?? '') }}"
                                    required>
                            </div>
                        </div>


                        <div class=" form-group">
                            <label for="inputCountry" class="col-sm-3 control-label">Accounting Type</label>
                            <div class="col-sm-7">
                                <select class="form-control" name="accounting_type" id="">
                                    <option value=""></option>
                                    <option value="accrual" @if(old('accounting_type', $company->accounting_type ?? '') == 'accrual') selected @endif>Accrual Basis</option>
                                    <option value="cash" @if(old('accounting_type', $company->accounting_type ?? '') == 'cash') selected @endif>Cash Basis</option>

                                </select>
                            </div>
                        </div>
                        <div class="form-group">

                            <label for="inputCurrency" class="col-sm-3 control-label">Country</label>
                            <div class="col-sm-7">
                                <select class="form-control " name="country" id="inputCurrency" disabled>
                                    <option value=""></option>
                                    @php $countries = Countries(); @endphp
                                    @foreach ($countries as $country)
                                    <option @if($country->code == $company->country) Selected @endif value="{{$country->code}}">{{$country->name}}</option>
                                    @endforeach
                                </select>

                            </div>
                        </div>
                        <div class="form-group">

                            <label for="inputDateformat" class="col-sm-3 control-label">Current Financial Date</label>
                            <div class="col-sm-7">
                                <input
                                    type="date"
                                    name="business_date"
                                    class="form-control"
                                    id="inputBranchAddress"
                                    placeholder=""
                                    value="{{ old('business_date', business_date() ?? '') }}">

                            </div>
                        </div>
                        <div class="form-group">

                            <label for="inputDateformat" class="col-sm-3 control-label">Date Format</label>
                            <div class="col-sm-7">
                                <select class="form-control " name="branch_dateformat" id="inputDateformat">
                                    <option value=""></option>
                                    <option value="dd/mm/yyyy" selected="">dd/mm/yyyy</option>
                                    <option value="mm/dd/yyyy">mm/dd/yyyy</option>
                                    <option value="yyyy/mm/dd">yyyy/mm/dd</option>
                                </select>

                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputCurrencyInWords" class="col-sm-3 control-label">Currency</label>
                            <div class="col-sm-7">
                                <select class="form-control " name="currency" id="inputCurrencyInWords">
                                    @php $currencies = currencies(); @endphp
                                    @foreach ($currencies as $code=>$currency)
                                    <option @if($code==$company->currency) Selected @endif value="{{$code}}">{{$currency}}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <hr>
                        <div class="panel panel-default">
                            <div class="panel-body bg-gray text-bold">Optional Fields: Address</div>
                        </div>

                        <div class="form-group">
                            <label for="inputBranchAddress" class="col-sm-3 control-label">Company Address</label>
                            <div class="col-sm-7">
                                <input
                                    type="text"
                                    name="address"
                                    class="form-control"
                                    id="inputBranchAddress"
                                    placeholder="Company Address"
                                    value="{{ old('address', $company->address ?? '') }}">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputBranchCity" class="col-sm-3 control-label">City</label>
                            <div class="col-sm-7">
                                <input
                                    type="text"
                                    name="city"
                                    class="form-control"
                                    id="inputBranchCity"
                                    placeholder="City"
                                    value="{{ old('city', $company->city ?? '') }}">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputBranchProvince" class="col-sm-3 control-label">State</label>
                            <div class="col-sm-7">
                                <input
                                    type="text"
                                    name="state"
                                    class="form-control"
                                    id="inputBranchProvince"
                                    placeholder="State"
                                    value="{{ old('state', $company->state ?? '') }}">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputBranchZipcode" class="col-sm-3 control-label">Zipcode</label>
                            <div class="col-sm-7">
                                <input
                                    type="text"
                                    name="zipcode"
                                    class="form-control"
                                    id="inputBranchZipcode"
                                    placeholder="Zipcode"
                                    value="{{ old('zipcode', $company->zipcode ?? '') }}">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputBranchPhoneLandline" class="col-sm-3 control-label">Website</label>
                            <div class="col-sm-7">
                                <input
                                    type="text"
                                    name="website"
                                    class="form-control"
                                    id="inputBranchPhoneLandline"
                                    placeholder="Website"
                                    value="{{ old('website', $company->website ?? '') }}">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputBranchMobile" class="col-sm-3 control-label">Company Logo</label>
                            <div class="col-sm-7">
                                <input
                                    type="file"
                                    name="company_logo"
                                    class="form-control positive-integer"
                                    id="inputBranchMobile"
                                    placeholder="Company Logo"
                                    value="">
                            </div>
                        </div>

                        <hr>

                        <div class="box-footer">
                            <button type="button" class="btn btn-default" onclick="parent.location='/admin/view_branches'">Back</button>
                            <button type="submit" class="btn btn-info pull-right submit-button">Submit</button>
                        </div><!-- /.box-footer -->
                    </form>
                </div>
            </div>
            <script>
                $("#pre_loader").hide();
            </script>

        </section>
    </div>
    @endsection