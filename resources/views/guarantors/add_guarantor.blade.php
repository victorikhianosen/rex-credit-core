@extends('layouts.admin')

@section('page-title')
{{__('Project Dashboard')}}
@endsection

@push('page-script')
<link href="/s3_uploader/file-uploader/file-uploader-gallery.min.css" rel="stylesheet">
<script src="/s3_uploader/file-uploader/file-uploader.min.js"></script>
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

    <!-- Content Header (Page header) -->
    <section class="content-header">
        <h1>Add Guarantor
            <!-- <small><a href="" target="_blank">Help</a></small> -->
        </h1>
    </section>

    <!-- Main content -->
    <section class="content">

        @include('partials.flash')

        <div class="box box-info">
            <div class="box-body">
                <form action="{{$url}}" class="form-horizontal" method="post" enctype="multipart/form-data" name="form" id="add_form">
                    @csrf
                    <div class="panel panel-default">
                        <div class="panel-body bg-gray text-bold">Required Fields: </div>
                    </div>
                    <div class="form-group"><label form="" class="col-sm-3 control-label">Country</label>
                        <div class="col-sm-9"><select class="form-control" name="guarantor_country" id="inputCountry" required>
                                <option value=""></option>
                                <option value="AF">Afghanistan</option>
                                <option value="AX">Aland Islands</option>
                                <option value="AL">Albania</option>
                                <option value="DZ">Algeria</option>
                                <option value="AS">American Samoa</option>
                                <option value="AD">Andorra</option>
                                <option value="AO">Angola</option>
                                <option value="AI">Anguilla</option>
                                <option value="AQ">Antarctica</option>
                                <option value="AG">Antigua and Barbuda</option>
                                <option value="AR">Argentina</option>
                                <option value="AM">Armenia</option>
                                <option value="AW">Aruba</option>
                                <option value="AU">Australia</option>
                                <option value="AT">Austria</option>
                                <option value="AZ">Azerbaijan</option>
                                <option value="BS">Bahamas</option>
                                <option value="BH">Bahrain</option>
                                <option value="BD">Bangladesh</option>
                                <option value="BB">Barbados</option>
                                <option value="BY">Belarus</option>
                                <option value="BE">Belgium</option>
                                <option value="BZ">Belize</option>
                                <option value="BJ">Benin</option>
                                <option value="BM">Bermuda</option>
                                <option value="BT">Bhutan</option>
                                <option value="BO">Bolivia</option>
                                <option value="BQ">Bonaire</option>
                                <option value="BA">Bosnia and Herzegovina</option>
                                <option value="BW">Botswana</option>
                                <option value="BV">Bouvet Island</option>
                                <option value="BR">Brazil</option>
                                <option value="IO">British Indian Ocean Territory</option>
                                <option value="BN">Brunei Darussalam</option>
                                <option value="BG">Bulgaria</option>
                                <option value="BF">Burkina Faso</option>
                                <option value="BI">Burundi</option>
                                <option value="KH">Cambodia</option>
                                <option value="CM">Cameroon</option>
                                <option value="CA">Canada</option>
                                <option value="CV">Cape Verde</option>
                                <option value="KY">Cayman Islands</option>
                                <option value="CF">Central African Republic</option>
                                <option value="TD">Chad</option>
                                <option value="CL">Chile</option>
                                <option value="CN">China</option>
                                <option value="CX">Christmas Island</option>
                                <option value="CC">Cocos (Keeling) Islands</option>
                                <option value="CO">Colombia</option>
                                <option value="KM">Comoros</option>
                                <option value="CG">Congo</option>
                                <option value="CD">Congo, The Democratic Republic of the</option>
                                <option value="CK">Cook Islands</option>
                                <option value="CR">Costa Rica</option>
                                <option value="CI">Cote dIvoire</option>
                                <option value="HR">Croatia</option>
                                <option value="CU">Cuba</option>
                                <option value="CW">Curacao</option>
                                <option value="CY">Cyprus</option>
                                <option value="CZ">Czech Republic</option>
                                <option value="DK">Denmark</option>
                                <option value="DJ">Djibouti</option>
                                <option value="DM">Dominica</option>
                                <option value="DO">Dominican Republic</option>
                                <option value="EC">Ecuador</option>
                                <option value="EG">Egypt</option>
                                <option value="SV">El Salvador</option>
                                <option value="GQ">Equatorial Guinea</option>
                                <option value="ER">Eritrea</option>
                                <option value="EE">Estonia</option>
                                <option value="ET">Ethiopia</option>
                                <option value="FK">Falkland Islands (Malvinas)</option>
                                <option value="FO">Faroe Islands</option>
                                <option value="FJ">Fiji</option>
                                <option value="FI">Finland</option>
                                <option value="FR">France</option>
                                <option value="GF">French Guiana</option>
                                <option value="PF">French Polynesia</option>
                                <option value="TF">French Southern Territories</option>
                                <option value="GA">Gabon</option>
                                <option value="GM">Gambia</option>
                                <option value="GE">Georgia</option>
                                <option value="DE">Germany</option>
                                <option value="GH">Ghana</option>
                                <option value="GI">Gibraltar</option>
                                <option value="GR">Greece</option>
                                <option value="GL">Greenland</option>
                                <option value="GD">Grenada</option>
                                <option value="GP">Guadeloupe</option>
                                <option value="GU">Guam</option>
                                <option value="GT">Guatemala</option>
                                <option value="GG">Guernsey</option>
                                <option value="GN">Guinea</option>
                                <option value="GW">Guinea-Bissau</option>
                                <option value="GY">Guyana</option>
                                <option value="HT">Haiti</option>
                                <option value="HM">Heard Island and McDonald Islands</option>
                                <option value="VA">Holy See (Vatican City State)</option>
                                <option value="HN">Honduras</option>
                                <option value="HK">Hong Kong</option>
                                <option value="HU">Hungary</option>
                                <option value="IS">Iceland</option>
                                <option value="IN">India</option>
                                <option value="ID">Indonesia</option>
                                <option value="IR">Iran, Islamic Republic of</option>
                                <option value="IQ">Iraq</option>
                                <option value="IE">Ireland</option>
                                <option value="IM">Isle of Man</option>
                                <option value="IL">Israel</option>
                                <option value="IT">Italy</option>
                                <option value="JM">Jamaica</option>
                                <option value="JP">Japan</option>
                                <option value="JE">Jersey</option>
                                <option value="JO">Jordan</option>
                                <option value="KZ">Kazakhstan</option>
                                <option value="KE">Kenya</option>
                                <option value="KI">Kiribati</option>
                                <option value="KP">Korea, Democratic People's Republic of</option>
                                <option value="KR">Korea, Republic of</option>
                                <option value="KW">Kuwait</option>
                                <option value="KG">Kyrgyzstan</option>
                                <option value="LA">Lao PDR</option>
                                <option value="LV">Latvia</option>
                                <option value="LB">Lebanon</option>
                                <option value="LS">Lesotho</option>
                                <option value="LR">Liberia</option>
                                <option value="LY">Libya</option>
                                <option value="LI">Liechtenstein</option>
                                <option value="LT">Lithuania</option>
                                <option value="LU">Luxembourg</option>
                                <option value="MO">Macao</option>
                                <option value="MK">Macedonia, Republic of</option>
                                <option value="MG">Madagascar</option>
                                <option value="MW">Malawi</option>
                                <option value="MY">Malaysia</option>
                                <option value="MV">Maldives</option>
                                <option value="ML">Mali</option>
                                <option value="MT">Malta</option>
                                <option value="MH">Marshall Islands</option>
                                <option value="MQ">Martinique</option>
                                <option value="MR">Mauritania</option>
                                <option value="MU">Mauritius</option>
                                <option value="YT">Mayotte</option>
                                <option value="MX">Mexico</option>
                                <option value="FM">Micronesia, Federated States of</option>
                                <option value="MD">Moldova, Republic of</option>
                                <option value="MC">Monaco</option>
                                <option value="MN">Mongolia</option>
                                <option value="ME">Montenegro</option>
                                <option value="MS">Montserrat</option>
                                <option value="MA">Morocco</option>
                                <option value="MZ">Mozambique</option>
                                <option value="MM">Myanmar</option>
                                <option value="NA">Namibia</option>
                                <option value="NR">Nauru</option>
                                <option value="NP">Nepal</option>
                                <option value="NL">Netherlands</option>
                                <option value="NC">New Caledonia</option>
                                <option value="NZ">New Zealand</option>
                                <option value="NI">Nicaragua</option>
                                <option value="NE">Niger</option>
                                <option value="NG" selected>Nigeria</option>
                                <option value="NU">Niue</option>
                                <option value="NF">Norfolk Island</option>
                                <option value="MP">Northern Mariana Islands</option>
                                <option value="NO">Norway</option>
                                <option value="OM">Oman</option>
                                <option value="PK">Pakistan</option>
                                <option value="PW">Palau</option>
                                <option value="PS">Palestine</option>
                                <option value="PA">Panama</option>
                                <option value="PG">Papua New Guinea</option>
                                <option value="PY">Paraguay</option>
                                <option value="PE">Peru</option>
                                <option value="PH">Philippines</option>
                                <option value="PN">Pitcairn</option>
                                <option value="PL">Poland</option>
                                <option value="PT">Portugal</option>
                                <option value="PR">Puerto Rico</option>
                                <option value="QA">Qatar</option>
                                <option value="RE">Reunion</option>
                                <option value="RO">Romania</option>
                                <option value="RU">Russian Federation</option>
                                <option value="RW">Rwanda</option>
                                <option value="BL">Saint Barthelemy</option>
                                <option value="SH">Saint Helena, Ascension and Tristan da Cunha</option>
                                <option value="KN">Saint Kitts and Nevis</option>
                                <option value="LC">Saint Lucia</option>
                                <option value="MF">Saint Martin (French part)</option>
                                <option value="PM">Saint Pierre and Miquelon</option>
                                <option value="VC">Saint Vincent and the Grenadines</option>
                                <option value="WS">Samoa</option>
                                <option value="SM">San Marino</option>
                                <option value="ST">Sao Tome and Principe</option>
                                <option value="SA">Saudi Arabia</option>
                                <option value="SN">Senegal</option>
                                <option value="RS">Serbia</option>
                                <option value="SC">Seychelles</option>
                                <option value="SL">Sierra Leone</option>
                                <option value="SG">Singapore</option>
                                <option value="SX">Sint Maarten (Dutch part)</option>
                                <option value="SK">Slovakia</option>
                                <option value="SI">Slovenia</option>
                                <option value="SB">Solomon Islands</option>
                                <option value="SO">Somalia</option>
                                <option value="ZA">South Africa</option>
                                <option value="GS">South Georgia and the South Sandwich Islands</option>
                                <option value="SS">South Sudan</option>
                                <option value="ES">Spain</option>
                                <option value="LK">Sri Lanka</option>
                                <option value="SD">Sudan</option>
                                <option value="SR">Suriname</option>
                                <option value="SJ">Svalbard and Jan Mayen</option>
                                <option value="SZ">Swaziland</option>
                                <option value="SE">Sweden</option>
                                <option value="CH">Switzerland</option>
                                <option value="SY">Syrian Arab Republic</option>
                                <option value="TW">Taiwan</option>
                                <option value="TJ">Tajikistan</option>
                                <option value="TZ">Tanzania, United Republic of</option>
                                <option value="TH">Thailand</option>
                                <option value="TL">Timor-Leste</option>
                                <option value="TG">Togo</option>
                                <option value="TK">Tokelau</option>
                                <option value="TO">Tonga</option>
                                <option value="TT">Trinidad and Tobago</option>
                                <option value="TN">Tunisia</option>
                                <option value="TR">Turkey</option>
                                <option value="TM">Turkmenistan</option>
                                <option value="TC">Turks and Caicos Islands</option>
                                <option value="TV">Tuvalu</option>
                                <option value="UG">Uganda</option>
                                <option value="UA">Ukraine</option>
                                <option value="AE">United Arab Emirates</option>
                                <option value="GB">United Kingdom</option>
                                <option value="US">United States</option>
                                <option value="UM">United States Minor Outlying Islands</option>
                                <option value="UY">Uruguay</option>
                                <option value="UZ">Uzbekistan</option>
                                <option value="VU">Vanuatu</option>
                                <option value="VE">Venezuela, Bolivarian Republic of</option>
                                <option value="VN">Vietnam</option>
                                <option value="VG">Virgin Islands, British</option>
                                <option value="VI">Virgin Islands, U.S.</option>
                                <option value="WF">Wallis and Futuna</option>
                                <option value="EH">Western Sahara</option>
                                <option value="YE">Yemen</option>
                                <option value="ZM">Zambia</option>
                                <option value="ZW">Zimbabwe</option>
                            </select></div>
                    </div>
                    <div class="panel panel-default">
                        <div class="panel-body bg-gray text-bold">Optional Fields: </div>
                    </div>
                    <div class="form-group">
                        <div class="col-sm-12">
                            <p><u>All fields are optional</u> but you must type at least <b>First Name</b> <u>or</u> <b>Business Name</b>.</p>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="inputGuarantorFirstName" class="col-sm-3 control-label">First Name</label>
                        <div class="col-sm-9">
                            <input type="text" class="form-control" name="guarantor_firstname" id="inputGuarantorFirstName" placeholder="Enter First Name Only" value="{{ old('guarantor_firstname', optional($guarantor)->first_name) }}">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="inputGuarantorLastName" class="col-sm-3 control-label">Last Name</label>
                        <div class="col-sm-9">
                            <input type="text" class="form-control" name="guarantor_lastname" id="inputGuarantorLastName" placeholder="Middle and Last Name" value="{{ old('guarantor_lastname', optional($guarantor)->last_name) }}">
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="col-sm-offset-3 col-sm-9"><i>AND/OR</i></div>
                    </div>
                    <div class="form-group">
                        <label for="inputGuarantorBusinessName" class="col-sm-3 control-label">Business Name</label>
                        <div class="col-sm-9">
                            <input type="text" class="form-control" name="guarantor_business_name" id="inputGuarantorBusinessName" placeholder="Business Name" value="{{ old('guarantor_business_name', optional($guarantor)->business_name) }}">
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="col-sm-12">
                            <hr>
                            <p class="text-blue"><b>All of the below fields are optional:</b></p>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="inputGuarantorUniqueNumber" class="col-sm-3 control-label">Unique Number</label>
                        <div class="col-sm-6">
                            <input type="text" class="form-control" name="guarantor_unique_number" id="inputGuarantorUniqueNumber" placeholder="Unique Number" value="{{ old('guarantor_unique_number', optional($guarantor)->unique_number ?? uniqid()) }}">
                            <p>You can enter unique number to identify the guarantor such as Social Security Number, License #, Registration Id....</p>
                        </div>
                        <div class="col-sm-3">
                            <div class="pull-left" style="margin-top:5px">
                                <a href="#generate_unique_loan_numbers" target="_blank">Set Custom Unique Number</a>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="inputGuarantorGender" class="col-sm-3 control-label">Gender</label>
                        <div class="col-sm-9">
                            <select class="form-control" name="guarantor_gender" id="inputGuarantorGender">
                                <option value="" {{ old('guarantor_gender', optional($guarantor)->gender) == '' ? 'selected' : '' }}></option>
                                <option value="Male" {{ old('guarantor_gender', optional($guarantor)->gender) == 'Male' ? 'selected' : '' }}>Male</option>
                                <option value="Female" {{ old('guarantor_gender', optional($guarantor)->gender) == 'Female' ? 'selected' : '' }}>Female</option>
                                <option value="Nonbinary" {{ old('guarantor_gender', optional($guarantor)->gender) == 'Nonbinary' ? 'selected' : '' }}>Nonbinary</option>
                                <option value="Other" {{ old('guarantor_gender', optional($guarantor)->gender) == 'Other' ? 'selected' : '' }}>Other</option>
                                <option value="Decline to state" {{ old('guarantor_gender', optional($guarantor)->gender) == 'Decline to state' ? 'selected' : '' }}>Decline to state</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="inputGuarantorTitle" class="col-sm-3 control-label">Title</label>
                        <div class="col-sm-9">
                            <select class="form-control" name="guarantor_title" id="inputGuarantorTitle">
                                <option value="" {{ old('guarantor_title', optional($guarantor)->title) == '' ? 'selected' : '' }}></option>
                                <option value="Mr." {{ old('guarantor_title', optional($guarantor)->title) == 'Mr.' ? 'selected' : '' }}>Mr.</option>
                                <option value="Mrs." {{ old('guarantor_title', optional($guarantor)->title) == 'Mrs.' ? 'selected' : '' }}>Mrs.</option>
                                <option value="Miss" {{ old('guarantor_title', optional($guarantor)->title) == 'Miss' ? 'selected' : '' }}>Miss</option>
                                <option value="Ms." {{ old('guarantor_title', optional($guarantor)->title) == 'Ms.' ? 'selected' : '' }}>Ms.</option>
                                <option value="Dr." {{ old('guarantor_title', optional($guarantor)->title) == 'Dr.' ? 'selected' : '' }}>Dr.</option>
                                <option value="Prof." {{ old('guarantor_title', optional($guarantor)->title) == 'Prof.' ? 'selected' : '' }}>Prof.</option>
                                <option value="Rev." {{ old('guarantor_title', optional($guarantor)->title) == 'Rev.' ? 'selected' : '' }}>Rev.</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="col-sm-offset-3 col-sm-12"><b><u>Do not</u> put country code, spaces, or characters</b> in the below mobile otherwise you won't be able to send SMS to the mobile.</div>
                    </div>
                    <div class="form-group">
                        <label for="inputGuarantorMobile" class="col-sm-3 control-label">Mobile</label>
                        <div class="col-sm-9">
                            <input type="text" class="form-control positive-integer" name="guarantor_mobile" id="inputGuarantorMobile" placeholder="Numbers Only" value="{{ old('guarantor_mobile', optional($guarantor)->mobile) }}">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="inputGuarantorEmail" class="col-sm-3 control-label">Email</label>
                        <div class="col-sm-9">
                            <input type="text" class="form-control" name="guarantor_email" id="inputGuarantorEmail" placeholder="Email" value="{{ old('guarantor_email', optional($guarantor)->email) }}">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="inputGuarantorDob" class="col-sm-3 control-label">Date of Birth</label>
                        <div class="col-sm-9">
                            <input type="text" class="form-control" name="guarantor_dob" id="inputGuarantorDob" placeholder="dd/mm/yyyy" value="{{ old('guarantor_dob', optional($guarantor)->dob) }}">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="inputGuarantorAddress" class="col-sm-3 control-label">Address</label>
                        <div class="col-sm-9">
                            <input type="text" class="form-control" name="guarantor_address" id="inputGuarantorAddress" placeholder="Address" value="{{ old('guarantor_address', optional($guarantor)->address) }}">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputGuarantorCity" class="col-sm-3 control-label">City</label>
                        <div class="col-sm-9">
                            <input type="text" class="form-control" name="guarantor_city" id="inputGuarantorCity" placeholder="City" value="{{ old('guarantor_city', optional($guarantor)->city) }}">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputGuarantorProvince" class="col-sm-3 control-label">Province / State</label>
                        <div class="col-sm-9">
                            <input type="text" class="form-control" name="guarantor_province" id="inputGuarantorProvince" placeholder="Province or State" value="{{ old('guarantor_province', optional($guarantor)->state) }}">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputGuarantorZipcode" class="col-sm-3 control-label">Zipcode</label>
                        <div class="col-sm-9">
                            <input type="text" class="form-control" name="guarantor_zipcode" id="inputGuarantorZipcode" placeholder="Zipcode" value="{{ old('guarantor_zipcode', optional($guarantor)->zipcode) }}">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputGuarantorLandline" class="col-sm-3 control-label">Landline Phone</label>
                        <div class="col-sm-9">
                            <input type="text" class="form-control" name="guarantor_landline" id="inputGuarantorLandline" placeholder="Landline Phone" value="{{ old('guarantor_landline', optional($guarantor)->landline_phone) }}">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputGuarantorWorkingStatus" class="col-sm-3 control-label">Working Status</label>
                        <div class="col-sm-9">
                            <select class="form-control" name="guarantor_working_status" id="inputGuarantorWorkingStatus">
                                <option value="" {{ old('guarantor_working_status', optional($guarantor)->working_status) == '' ? 'selected' : '' }}></option>
                                <option value="Employee" {{ old('guarantor_working_status', optional($guarantor)->working_status) == 'Employee' ? 'selected' : '' }}>Employee</option>
                                <option value="Government Employee" {{ old('guarantor_working_status', optional($guarantor)->working_status) == 'Government Employee' ? 'selected' : '' }}>Government Employee</option>
                                <option value="Private Sector Employee" {{ old('guarantor_working_status', optional($guarantor)->working_status) == 'Private Sector Employee' ? 'selected' : '' }}>Private Sector Employee</option>
                                <option value="Owner" {{ old('guarantor_working_status', optional($guarantor)->working_status) == 'Owner' ? 'selected' : '' }}>Owner</option>
                                <option value="Student" {{ old('guarantor_working_status', optional($guarantor)->working_status) == 'Student' ? 'selected' : '' }}>Student</option>
                                <option value="Overseas Worker" {{ old('guarantor_working_status', optional($guarantor)->working_status) == 'Overseas Worker' ? 'selected' : '' }}>Overseas Worker</option>
                                <option value="Pensioner" {{ old('guarantor_working_status', optional($guarantor)->working_status) == 'Pensioner' ? 'selected' : '' }}>Pensioner</option>
                                <option value="Unemployed" {{ old('guarantor_working_status', optional($guarantor)->working_status) == 'Unemployed' ? 'selected' : '' }}>Unemployed</option>
                            </select>
                        </div>
                    </div>

                    <div class=" form-group"><label form="" class="col-sm-3 control-label">Guarantor Photo</label>
                        <div class="col-sm-9">
                            @include("partials.uploader_single", ["name" => "guarantor_photo", "description" => "Select image to upload"])
                            @if(isset($guarantor))
                            @if($guarantor->photo)
                            <div class="p-2">
                                <img src="{{$guarantor->photo}}" alt="guarantor photo" height="100">
                                <p class="alert text-info alert-default text-sm m-0">Upload new file to replace this image</p>
                            </div>
                            @endif
                            @endif
                        </div>
                    </div>
            </div>
            <div class="form-group">
                <label for="inputGuarantorDescription" class="col-sm-3 control-label">Description</label>
                <div class="col-sm-9">
                    <textarea class="form-control" name="guarantor_description" id="inputGuarantorDescription" rows="5">{{ old('guarantor_description', optional($guarantor)->description) }}</textarea>
                </div>
            </div>
            <div class="form-group mt-3"><label form="" class="col-sm-3 control-label">Guarantor Files</label>
                <div class="col-sm-9">
                    @include("partials.uploader_multi", ["name" => "guarantor_files", "description" => "Select files to upload"])
                </div>
            </div>
            <!-- <div class="form-group"><label form="" class="col-sm-3 control-label">Loan Officer Access</label>
                <div class="col-sm-9">
                    <div class="checkbox">
                        <label>
                            <input type="checkbox" name="guarantor_access_ids[]" value="77028">ope emma
                        </label>
                    </div>
                    <p>- <a href="/admin/view_loan_officers" target="_blank">Add/Edit Loan Officers</a><br>
                        - <small><a href="/guarantors/bulk_update_guarantors_with_loan_officers" target="_blank">Bulk Update Guarantors With Loan Officers</a></small></p>

                    <p><small>You can assign guarantor to the above loan officers. This guarantor will appear in the <b><a href="/collection_sheets/manage_daily_collection_sheet?view_daily_collection=1" target="_blank">Daily Collection Sheet</a></b> and the <b><a href="/collection_sheets/manage_daily_collection_sheet?view_past_maturity_date=1" target="_blank">Past Maturity Date Loans Sheet</a></b> of the staff. This will allow you to download the daily collection sheet for each staff and the staff will know which guarantor to chase for payment.</small></p>
                </div>
            </div><input type="hidden" name="add_record" value="1"><input type="hidden" name="back_url" value="/guarantors/view_guarantors_branch">
            <!-- <p style="text-align:center; font-weight:bold;"><small><a href="/admin/view_custom_fields" target="_blank">Click here to add custom fields on this page</a></small></p> -->
            <div class="box-footer">
                <button type="button" class="btn btn-default" onClick="parent.location='/guarantors/view_guarantors_branch'">Back</button>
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
<script>
    $('.delete_file').unbind().click(function(e) {
        e.preventDefault();
        var id_val = $(this).attr('id');
        $.confirm({
            title: 'Please Confirm',
            content: 'Do you want to delete?',
            type: 'green',
            buttons: {
                confirm: function() {
                    var split_id = id_val.split("_");
                    var file_id = split_id[1];
                    $('#list_' + file_id).html('<i class="fa fa-spinner fa-spin"></i> Please wait..');
                    var delete_file = 1;
                    $.ajax({
                        url: '/uploads/index.php',
                        type: 'POST',
                        data: {
                            'file_id': file_id,
                            'delete_file': delete_file
                        },
                        success: function(response) {
                            if (response == 1) {
                                $('#list_' + file_id).css('font-weight', 'bold');
                                $('#list_' + file_id).text('File Deleted');
                                return true;
                            }
                        }
                    });
                },
                cancel: function() {
                    return true;
                }
            }
        });
    });
    $('.delete_file_form_error').unbind().click(function(e) {
        e.preventDefault();
        var id_val = $(this).attr('id');
        $.confirm({
            title: 'Please Confirm',
            content: 'Do you want to delete?',
            type: 'green',
            buttons: {
                confirm: function() {
                    $('#divdeletefileerror_' + id_val).html('<i class="fa fa-spinner fa-spin"></i> Please wait..');
                    $.ajax({
                        url: '/s3_uploader/delete_file_form_error.php',
                        type: 'POST',
                        data: {
                            'file_id': id_val
                        },
                        success: function(response) {
                            if (response == 1) {
                                $('#divdeletefileerror_' + id_val).css('font-weight', 'bold');
                                $('#divdeletefileerror_' + id_val).text('File Deleted!');
                                return true;
                            }
                        }
                    });
                },
                cancel: function() {
                    return true;
                }
            }
        });
    });

    function makeid(filename) {
        var unique_id_str = '3434asdf';
        // jQuery.ajax({
        //     url: '/s3_uploader/generate_unique_id.php',
        //     type: 'post',
        //     data: {
        //         filename: filename
        //     },
        //     success: function(data) {
        //         data = JSON.parse(data);
        //         if (data !== null) {
        //             unique_id_str = data.unique_filename;
        //         }
        //     },
        //     async: false
        // });
        return unique_id_str;
    }

    function storetemp(filename) {
        $.post('/uploader/save_temp_files', {
                filename: filename
            })
            .done(function(data) {});
    }
</script>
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
        $('#add_form').on('submit', function(e) {

            var guarantor_firstname = $.trim($('#inputGuarantorFirstName').val());
            var guarantor_business_name = $.trim($('#inputGuarantorBusinessName').val());
            // Check if empty of not
            if (((guarantor_firstname === '')) && (guarantor_business_name === '')) {
                $.alert({
                    title: "Error",
                    content: "You must type at least <b>First Name</b> <u>And/Or</u> <b>Business Name</b>.",
                    type: "red"
                });
                return false;
            }
            $('.submit-button').prop('disabled', true);
            $('.submit-button').html('<i class="fa fa-spinner fa-spin"></i> Please wait..');
            return true;
        });
        $('#inputGuarantorDob').datepick({
            maxDate: '2004-04-22',
            defaultDate: '22/04/2004',
            showTrigger: '#calImg',
            yearRange: 'c-20:c+20',
            showTrigger: '#calImg',

            dateFormat: 'dd/mm/yyyy',
            minDate: '01/01/1920'
        });
    })
</script>
@endpush