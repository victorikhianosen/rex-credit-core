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

@endpush


@section('content')
@php
$activeBranch = activeBranch();
@endphp
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    @include("partials.admin_search")

    <div class="container-fluid searchBar">
        <section class="content">
            <div class="box box-info" data-select2-id="19">
                <div class="box-body" data-select2-id="18">
                    <form action="{{$url}}" class="form-horizontal" method="post" enctype="multipart/form-data" id="form" data-select2-id="form">
                        @csrf
                        <input type="hidden" name="back_url" value="/admin/view_branches">
                        <input type="hidden" name="add_branch" value="1">
                        <div class="panel panel-default">
                            <div class="panel-body bg-gray text-bold">Required Fields:</div>
                        </div>
                        <div class="form-group">
                            <label for="inputBranchName" class="col-sm-3 control-label">Branch Name</label>
                            <div class="col-sm-7">
                                <input
                                    type="text"
                                    name="branch_name"
                                    class="form-control"
                                    id="inputBranchName"
                                    placeholder="Branch Name"
                                    value="{{ old('branch_name', $branch->branch_name ?? '') }}"
                                    required>
                            </div>
                        </div>

                        <script>
                            $(function() {
                                $('#inputBranchOpenDate').datepick({

                                    defaultDate: '21/07/2024',
                                    showTrigger: '#calImg',
                                    yearRange: 'c-20:c+20',
                                    showTrigger: '#calImg',

                                    dateFormat: 'dd/mm/yyyy',
                                    minDate: '01/01/1980'
                                });
                            });
                        </script>

                        <div class="form-group">
                            <label for="inputBranchOpenDate" class="col-sm-3 control-label">Branch Open Date</label>
                            <div class="col-sm-7">
                                <input
                                    type="text"
                                    name="branch_open_date"
                                    class="form-control is-datepick"
                                    id="inputBranchOpenDate"
                                    placeholder="dd/mm/yyyy"
                                    value="{{ old('branch_open_date', date('d/m/Y',strtotime($branch->branch_open_date ?? '')) ?? '') }}"
                                    required>
                            </div>
                        </div>

                        <div class="panel panel-default">
                            <div class="panel-body bg-gray text-bold">Optional Fields: Override Accounts Settings</div>
                        </div>
                        <p>If you are operating in different countries, you can create a branch for each country and then override the <a href="/admin/account_settings" target="_blank">account settings</a> below. This is particularly useful for setting different currencies for each branch.</p>
                        <div class="form-group">
                            <div class="checkbox col-sm-offset-3 col-sm-9">
                                <label>
                                    <input type="checkbox" name="account_settings_override" id="inputAccountSettingsOverride" value="1"> <b>Override Account Settings?</b>
                                </label>
                            </div>

                        </div>

                        <div class=" form-group">
                            <label for="inputCountry" class="col-sm-3 control-label">Country</label>
                            <div class="col-sm-7">
                                <select class="form-control disabled_controls" name="branch_country" id="inputCountry" disabled="">
                                    <option value="0"></option>
                                    @php $countries = Countries(); @endphp
                                    @foreach ($countries as $country)
                                    <option @if($country->code == $company->country) Selected @endif value="{{$country->code}}">{{$country->name}}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="form-group">

                            <label for="inputCurrency" class="col-sm-3 control-label">Currency</label>
                            <div class="col-sm-7">
                                <select class="form-control disabled_controls" name="branch_currency" id="inputCurrency" disabled>
                                    <option value=""></option>
                                    @foreach ($countries as $country)
                                    <option @if($country->currency == $company->currency) Selected @endif value="{{$country->currency}}">{{$country->currency}}</option>
                                    @endforeach
                                </select>

                            </div>
                        </div>
                        <div class="form-group">

                            <label for="inputDateformat" class="col-sm-3 control-label">Date Format</label>
                            <div class="col-sm-7">
                                <select class="form-control disabled_controls" name="branch_dateformat" id="inputDateformat" disabled="">
                                    <option value=""></option>
                                    <option value="dd/mm/yyyy" selected="">dd/mm/yyyy</option>
                                    <option value="mm/dd/yyyy">mm/dd/yyyy</option>
                                    <option value="yyyy/mm/dd">yyyy/mm/dd</option>
                                </select>

                            </div>
                        </div>
                        <div class="form-group">

                            <label for="inputCurrencyInWords" class="col-sm-3 control-label">Currency in Words</label>
                            <div class="col-sm-7">
                                <input type="text" name="branch_currency_in_words" class="form-control disabled_controls" id="inputCurrencyInWords" placeholder="Currency in Words" value="" disabled="">
                                Please visit <a href="/admin/account_settings" target="_blank">Account Settings</a> for an explanation on <b>Currency in Words</b> field.
                            </div>
                        </div>
                        <hr>
                        <div class="panel panel-default">
                            <div class="panel-body bg-gray text-bold">Optional Fields: Address</div>
                        </div>

                        <div class="form-group">
                            <label for="inputBranchAddress" class="col-sm-3 control-label">Branch Address</label>
                            <div class="col-sm-7">
                                <input
                                    type="text"
                                    name="branch_address"
                                    class="form-control"
                                    id="inputBranchAddress"
                                    placeholder="Branch Address"
                                    value="{{ old('branch_address', $branch->branch_address ?? '') }}">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputBranchCity" class="col-sm-3 control-label">Branch City</label>
                            <div class="col-sm-7">
                                <input
                                    type="text"
                                    name="branch_city"
                                    class="form-control"
                                    id="inputBranchCity"
                                    placeholder="Branch City"
                                    value="{{ old('branch_city', $branch->branch_city ?? '') }}">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputBranchProvince" class="col-sm-3 control-label">Branch Province</label>
                            <div class="col-sm-7">
                                <input
                                    type="text"
                                    name="branch_province"
                                    class="form-control"
                                    id="inputBranchProvince"
                                    placeholder="Branch Province"
                                    value="{{ old('branch_province', $branch->branch_province ?? '') }}">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputBranchZipcode" class="col-sm-3 control-label">Branch Zipcode</label>
                            <div class="col-sm-7">
                                <input
                                    type="text"
                                    name="branch_zipcode"
                                    class="form-control"
                                    id="inputBranchZipcode"
                                    placeholder="Branch Zipcode"
                                    value="{{ old('branch_zipcode', $branch->branch_zipcode ?? '') }}">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputBranchPhoneLandline" class="col-sm-3 control-label">Branch Landline</label>
                            <div class="col-sm-7">
                                <input
                                    type="text"
                                    name="branch_landline"
                                    class="form-control"
                                    id="inputBranchPhoneLandline"
                                    placeholder="Branch Landline"
                                    value="{{ old('branch_landline', $branch->branch_landline ?? '') }}">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputBranchMobile" class="col-sm-3 control-label">Branch Mobile</label>
                            <div class="col-sm-7">
                                <input
                                    type="text"
                                    name="branch_mobile"
                                    class="form-control positive-integer"
                                    id="inputBranchMobile"
                                    placeholder="Numbers only"
                                    value="{{ old('branch_mobile', $branch->branch_mobile ?? '') }}">
                            </div>
                        </div>

                        <hr>
                        <div class="panel panel-default">
                            <div class="panel-body bg-gray text-bold">Optional Fields: Loan Restrictions</div>
                        </div>
                        <div class="form-group">

                            <label for="inputBranchMinLoanAmount" class="col-sm-3 control-label">Minimum Loan Amount</label>
                            <div class="col-sm-7">
                                <input type="text" name="branch_min_loan_amount" class="form-control decimal-2-places" id="inputBranchMinLoanAmount" placeholder="Number or decimal only" value="">
                            </div>

                        </div>
                        <div class="form-group">

                            <label for="inputBranchMaxLoanAmount" class="col-sm-3 control-label">Maximum Loan Amount</label>
                            <div class="col-sm-7">
                                <input type="text" name="branch_max_loan_amount" class="form-control decimal-2-places" id="inputBranchMaxLoanAmount" placeholder="Number or decimal only" value="">
                            </div>

                        </div>
                        <div class="form-group">

                            <label for="inputBranchMinLoanInterest" class="col-sm-3 control-label">Minimum Loan Interest Rate</label>
                            <div class="col-sm-7">
                                <input type="text" name="branch_min_interest_rate" class="form-control decimal-2-places" id="inputBranchMinLoanInterest" placeholder="Number or decimal only" value="">
                            </div>

                        </div>
                        <div class="form-group">

                            <label for="inputBranchMaxLoanInterest" class="col-sm-3 control-label">Maximum Loan Interest Rate</label>
                            <div class="col-sm-7">
                                <input type="text" name="branch_max_interest_rate" class="form-control decimal-2-places" id="inputBranchMaxLoanInterest" placeholder="Number or decimal only" value="">
                            </div>

                        </div>
                        <hr>
                        <div class="panel panel-default">
                            <div class="panel-body bg-gray text-bold">Optional Fields: Branch Holidays</div>
                        </div>
                        <!-- <p>Branch Holidays have been moved to <a href="/admin/index" target="_blank">Admin</a>(top menu) → <b><a href="/admin/view_branch_holidays" target="_blank">Branch Holidays</a></b>.</p> -->
                        <div id="generate_unique_loan_numbers">&nbsp;</div>
                        <div class="panel panel-default">
                            <div class="panel-body bg-gray text-bold">Optional Fields: Generate custom <u>Borrower Unique Numbers</u> and <u>Loan Unique Numbers</u></div>
                        </div>
                        <p class="margin">Below, you can generate a <b><u>Borrower Unique Number</u></b> on the <a href="/borrowers/add_borrower" target="_blank">Add Borrower</a> page and a unique <b><u>Loan #</u></b> on the <a href="/loans/add_loan" target="_blank">Add Loan</a> page. If you do not set the below, for borrowers, the system leaves the <b>Borrower Unique Number</b> field empty. For loans, the system generates a unique 7 digit <b>Loan #</b>. But you might want a different format or a branch code in that number. You can use the below placeholders to force the system into generating borrower unique numbers and loan numbers based on the below patterns.</p>
                        <div class="box-header with-border">
                            <h3 class="box-title">Examples</h3>
                        </div>
                        <ul>
                            <li>To generate BR-10001, BR-10002 and so on, you would type <b>BR-{U10001}</b> below.</li>
                            <li>To generate LR-Year-Month-10001, LR-Year-Month-10002 and so on, you would type <b>LR-{yyyy}-{mm}-{U10001}</b> below.</li>
                            <li>To generate 10001-YearMonthDay, 10002-YearMonthDay and so on, you would type <b>{U10001}-{yyyymmdd}</b> or <b>{U10001}-{yymmdd}</b> below.</li>
                            <li>To generate LRO-10-BR-11111, LRO-10-BR-11112 and so on, you would type <b>LRO-10-BR-{U11111}</b> below.</li>
                            <li>To generate LRO10BR11111, LRO10BR11112 and so on, you would type <b>LRO10BR{U11111}</b> below.</li>
                        </ul>
                        <br>
                        <b></b><br>
                        <div class="form-group">
                            <label class="col-sm-3 control-label text-red">Enter the placeholders for:</label>
                        </div>
                        <div class="form-group">
                            <label for="inputGenerateBorrowerUniqueNumbers" class="col-sm-3 control-label">Borrower Unique Number (optional)</label>
                            <div class="col-sm-9">
                                <input type="text" class="form-control" placeholder="" name="borrower_num_placeholder" id="inputGenerateBorrowerUniqueNumbers" value="">
                                Leave it empty if you do not need a Borrower Unique Number
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputGenerateLoanUniqueNumbers" class="col-sm-3 control-label">Loan Unique Number (optional)</label>
                            <div class="col-sm-9">
                                <input type="text" class="form-control" placeholder="" name="loan_num_placeholder" id="inputGenerateLoanUniqueNumbers" value="">
                                Leave it empty if you would like the system to auto generate this
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-sm-12">
                                <table class="table table-bordered table-hover">
                                    <tbody>
                                        <tr class="active">
                                            <th></th>
                                            <th>Placeholder</th>
                                            <th>Description</th>
                                            <th>Examples</th>
                                        </tr>
                                        <tr>
                                            <td class="active">Any Fixed Value</td>
                                            <td><b>Any Value</b></td>
                                            <td>Type any fixed value. This value will remain the same for each loan.</td>
                                            <td>For example you may want a specific prefix or branch code like LR or BR in each loan unique number</td>
                                        </tr>
                                        <tr>
                                            <td class="active">System Generated Unique Value</td>
                                            <td><b>{U<i>TypeFirstNumberInSeries</i>}</b></td>
                                            <td>Type U and then the first number in the series. The system will add 1 to each value to make the numbers unique for each loan. So if you type {U1001}, the first loan will have 1001, second loan will have 1002, third loan will have 1003, 1004 and so on.</td>
                                            <td>{U1001} will become 1001, 1002, 1003, {U8229} will become 8229, 8330, 8331, and {U100000} will become 100000, 100001, 100002</td>
                                        </tr>
                                        <tr>
                                            <td class="active">Borrower Unique Number</td>
                                            <td><b>{BowUniqueNumber}</b></td>
                                            <td>Valid only for Loan Unique Number. This will be replaced with the unique number of the borrower who is selected when adding a new loan. The borrower unique number is specified on the Add Borrower page.</td>
                                            <td>If the borrower's unique number is 80008, the {BowUniqueNumber} on the Add Loan page will be replaced by 8008</td>
                                        </tr>
                                        <tr>
                                            <td class="active">Year</td>
                                            <td><b>{yyyy}</b></td>
                                            <td>This will be replaced with the current year when you are adding a loan in yyyy format</td>
                                            <td>If today's date is 31st January 2018, the Loan # field will contain 2018</td>
                                        </tr>
                                        <tr>
                                            <td class="active">Month</td>
                                            <td><b>{mm}</b></td>
                                            <td>This will be replaced with the current month when you are adding a loan in mm format</td>
                                            <td>If today's date is 31st January 2018, the Loan # field will contain 01</td>
                                        </tr>
                                        <tr>
                                            <td class="active">Day</td>
                                            <td><b>{dd}</b></td>
                                            <td>This will be replaced with the current day when you are adding a loan in dd format</td>
                                            <td>If today's date is 31st January 2018, the Loan # field will contain 31</td>
                                        </tr>
                                        <tr>
                                            <td class="active">Date</td>
                                            <td><b>{dd/mm/yyyy}</b></td>
                                            <td>This will be replaced with the current date when you are adding a loan in dd/mm/yyyy format</td>
                                            <td>If today's date is 31st January 2018, the Loan # field will contain 31/01/2018</td>
                                        </tr>
                                        <tr>
                                            <td class="active">Date</td>
                                            <td><b>{dd/mm/yy}</b></td>
                                            <td>This will be replaced with the current date when you are adding a loan in dd/mm/yy format</td>
                                            <td>If today's date is 31st January 2018, the Loan # field will contain 31/01/18</td>
                                        </tr>
                                        <tr>
                                            <td class="active">Date</td>
                                            <td><b>{ddmmyyyy}</b></td>
                                            <td>This will be replaced with the current date when you are adding a loan in ddmmyyyy format</td>
                                            <td>If today's date is 31st January 2018, the Loan # field will contain 31012018</td>
                                        </tr>
                                        <tr>
                                            <td class="active">Date</td>
                                            <td><b>{ddmmyy}</b></td>
                                            <td>This will be replaced with the current date when you are adding a loan in ddmmyy format</td>
                                            <td>If today's date is 31st January 2018, the Loan # field will contain 310118</td>
                                        </tr>
                                        <tr>
                                            <td class="active">Date</td>
                                            <td><b>{mm/dd/yyyy}</b></td>
                                            <td>This will be replaced with the current date when you are adding a loan in mm/dd/yyyy format</td>
                                            <td>If today's date is 31st January 2018, the Loan # field will contain 01/31/2018</td>
                                        </tr>
                                        <tr>
                                            <td class="active">Date</td>
                                            <td><b>{mm/dd/yy}</b></td>
                                            <td>This will be replaced with the current date when you are adding a loan in mm/dd/yy format</td>
                                            <td>If today's date is 31st January 2018, the Loan # field will contain 01/31/18</td>
                                        </tr>
                                        <tr>
                                            <td class="active">Date</td>
                                            <td><b>{mmddyyyy}</b></td>
                                            <td>This will be replaced with the current date when you are adding a loan in mmddyyyy format</td>
                                            <td>If today's date is 31st January 2018, the Loan # field will contain 01312018</td>
                                        </tr>
                                        <tr>
                                            <td class="active">Date</td>
                                            <td><b>{mmddyy}</b></td>
                                            <td>This will be replaced with the current date when you are adding a loan in mmddyy format</td>
                                            <td>If today's date is 31st January 2018, the Loan # field will contain 013118</td>
                                        </tr>
                                        <tr>
                                            <td class="active">Date</td>
                                            <td><b>{yyyy/mm/dd}</b></td>
                                            <td>This will be replaced with the current date when you are adding a loan in yyyy/mm/dd format</td>
                                            <td>If today's date is 31st January 2018, the Loan # field will contain 2018/01/31</td>
                                        </tr>
                                        <tr>
                                            <td class="active">Date</td>
                                            <td><b>{yy/mm/dd}</b></td>
                                            <td>This will be replaced with the current date when you are adding a loan in yy/mm/dd format</td>
                                            <td>If today's date is 31st January 2018, the Loan # field will contain 18/01/31</td>
                                        </tr>
                                        <tr>
                                            <td class="active">Date</td>
                                            <td><b>{yyyymmdd}</b></td>
                                            <td>This will be replaced with the current date when you are adding a loan in yyyymmdd format</td>
                                            <td>If today's date is 31st January 2018, the Loan # field will contain 20180131</td>
                                        </tr>
                                        <tr>
                                            <td class="active">Date</td>
                                            <td><b>{yymmdd}</b></td>
                                            <td>This will be replaced with the current date when you are adding a loan in yymmdd format</td>
                                            <td>If today's date is 31st January 2018, the Loan # field will contain 180131</td>
                                        </tr>
                                        <tr>
                                            <td class="active">Staff Id</td>
                                            <td><b>{StaffId}</b></td>
                                            <td>This will be replaced with the Staff Id of the staff member who is currently adding the loan</td>
                                            <td>
                                                <table class="table table-bordered">
                                                    <thead>
                                                        <tr class="bg-gray">
                                                            <th>Staff Id</th>
                                                            <th>Staff Name</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <tr>
                                                            <td>69207</td>
                                                            <td>Ope Yemi</td>
                                                        </tr>
                                                        <tr>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <!-- <div class="panel panel-default">
                                <div class="panel-body bg-gray text-bold">Select the loan products that should be accessible in this branch</div>
                            </div>
                            <p class="margin">Below, you can select the loan products for which you can add loans at <a href="/loans/add_loan" target="_blank">Add Loan</a> in this branch. You can also add new loan products for this branch at <a href="/admin/index" target="_blank">Admin</a>(top menu) → <b>Loans</b> → <a href="/admin/view_loan_products" target="_blank">Loan Products</a> → <a href="/admin/add_loan_product" target="_blank">Add Loan Product</a>.</p>

                            <div class="form-group">
                                <label for="inputLoanProducts" class="col-sm-3 control-label">Loan Products</label>
                                <div class="col-sm-9">
                                    <select class="form-control loan_products_select select2-hidden-accessible" name="loan_products_ids[]" id="inputLoanProducts" multiple="" data-select2-id="inputLoanProducts" tabindex="-1" aria-hidden="true">
                                        <option value="250144" selected="" data-select2-id="2">Business Loan</option>
                                        <option value="250146" selected="" data-select2-id="3">Overseas Worker Loan</option>
                                        <option value="250147" selected="" data-select2-id="4">Pensioner Loan</option>
                                        <option value="250143" selected="" data-select2-id="5">Personal Loan</option>
                                        <option value="250145" selected="" data-select2-id="6">Student Loan</option>
                                    </select><span class="select2 select2-container select2-container--default" dir="ltr" data-select2-id="1" style="width: 824px;"><span class="selection"><span class="select2-selection select2-selection--multiple" role="combobox" aria-haspopup="true" aria-expanded="false" tabindex="-1">
                                                <ul class="select2-selection__rendered"><span class="select2-selection__clear" data-select2-id="12">×</span>
                                                    <li class="select2-selection__choice" title="Business Loan" data-select2-id="7"><span class="select2-selection__choice__remove" role="presentation">×</span>Business Loan</li>
                                                    <li class="select2-selection__choice" title="Overseas Worker Loan" data-select2-id="8"><span class="select2-selection__choice__remove" role="presentation">×</span>Overseas Worker Loan</li>
                                                    <li class="select2-selection__choice" title="Pensioner Loan" data-select2-id="9"><span class="select2-selection__choice__remove" role="presentation">×</span>Pensioner Loan</li>
                                                    <li class="select2-selection__choice" title="Personal Loan" data-select2-id="10"><span class="select2-selection__choice__remove" role="presentation">×</span>Personal Loan</li>
                                                    <li class="select2-selection__choice" title="Student Loan" data-select2-id="11"><span class="select2-selection__choice__remove" role="presentation">×</span>Student Loan</li>
                                                    <li class="select2-search select2-search--inline"><input class="select2-search__field" type="search" tabindex="0" autocomplete="off" autocorrect="off" autocapitalize="none" spellcheck="false" role="textbox" aria-autocomplete="list" placeholder="" style="width: 0.75em;"></li>
                                                </ul>
                                            </span></span><span class="dropdown-wrapper" aria-hidden="true"></span></span>
                                    Click in the box above to select multiple loan products.
                                </div>
                            </div> -->
                        <!-- <div class="panel panel-default">
                                <div class="panel-body bg-gray text-bold">Select the loan officers that should be accessible in this branch</div>
                            </div>
                            <p class="margin">Below, you can select the loan officers who can be assigned to borrowers at <a href="/borrowers/add_borrower" target="_blank">Add Borrower</a> in this branch. You can also add new loan officers for this branch at <a href="/admin/index" target="_blank">Admin</a>(top menu) → <b>Borrowers</b> → <a href="/admin/view_loan_officers" target="_blank">Manage Loan Officers</a> → <a href="/admin/add_loan_officer" target="_blank">Add Loan Officer</a>.</p>

                            <div class="form-group" data-select2-id="17">
                                <label for="inputLoanOfficers" class="col-sm-3 control-label">Loan Officers</label>
                                <div class="col-sm-9" data-select2-id="16">
                                    <select class="form-control loan_officers_select select2-hidden-accessible" name="loan_officers_ids[]" id="inputLoanOfficers" multiple="" data-select2-id="inputLoanOfficers" tabindex="-1" aria-hidden="true">
                                        <option value="80944" data-select2-id="20">Ope Yemi</option>
                                    </select><span class="select2 select2-container select2-container--default select2-container--below" dir="ltr" data-select2-id="13" style="width: 824px;"><span class="selection"><span class="select2-selection select2-selection--multiple" role="combobox" aria-haspopup="true" aria-expanded="false" tabindex="-1">
                                                <ul class="select2-selection__rendered">
                                                    <li class="select2-search select2-search--inline"><input class="select2-search__field" type="search" tabindex="0" autocomplete="off" autocorrect="off" autocapitalize="none" spellcheck="false" role="textbox" aria-autocomplete="list" placeholder="Select a value" style="width: 822px;"></li>
                                                </ul>
                                            </span></span><span class="dropdown-wrapper" aria-hidden="true"></span></span>
                                    Click in the box above to select multiple loan officers.
                                </div>
                            </div> -->
                        <!-- <div class="panel panel-default">
                                <div class="panel-body bg-gray text-bold">Select the repayment collectors that should be accessible in this branch</div>
                            </div>
                            <p class="margin">Below, you can select the collectors who can be assigned to payments made by borrowers in this branch. You can also add new collectors for this branch at <a href="/admin/index" target="_blank">Admin</a>(top menu) → <b>Repayments</b> → <a href="/admin/view_collectors" target="_blank">Manage Collectors</a> → <a href="/admin/add_collector" target="_blank">Add Collector</a>.</p>

                            <div class="form-group" data-select2-id="23">
                                <label for="inputRepaymentCollectors" class="col-sm-3 control-label">Repayment Collectors</label>
                                <div class="col-sm-9" data-select2-id="22">
                                    <select class="form-control repayment_collector_select select2-hidden-accessible" name="repayment_collector_ids[]" id="inputRepaymentCollectors" multiple="" data-select2-id="inputRepaymentCollectors" tabindex="-1" aria-hidden="true">
                                        <option value="80927" data-select2-id="24">Ope Yemi</option>
                                    </select><span class="select2 select2-container select2-container--default select2-container--above" dir="ltr" data-select2-id="14" style="width: 824px;"><span class="selection"><span class="select2-selection select2-selection--multiple" role="combobox" aria-haspopup="true" aria-expanded="false" tabindex="-1">
                                                <ul class="select2-selection__rendered">
                                                    <li class="select2-search select2-search--inline"><input class="select2-search__field" type="search" tabindex="0" autocomplete="off" autocorrect="off" autocapitalize="none" spellcheck="false" role="textbox" aria-autocomplete="list" placeholder="Select a value" style="width: 822px;"></li>
                                                </ul>
                                            </span></span><span class="dropdown-wrapper" aria-hidden="true"></span></span>
                                    Click in the box above to select multiple repayment collectors.
                                </div>
                            </div> -->
                        <!-- <p style="text-align:center; font-weight:bold;"><small><a href="/admin/view_custom_fields" target="_blank">Click here to add custom fields on this page</a></small></p> -->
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


    @push("script")
    <script>
        $("body").on("change", "#inputAccountSettingsOverride", function() {
            if ($(this).prop("checked")) {
                $(".disabled_controls").prop("disabled", false)
            } else {
                $(".disabled_controls").prop("disabled", true)
            }
        })
    </script>
    @endpush