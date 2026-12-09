@extends('layouts.admin')

@section('page-title')
{{__('Project Dashboard')}}
@endsection

@push('page-script')
<link href="/s3_uploader/file-uploader/file-uploader-gallery.min.css" rel="stylesheet">
<script src="/s3_uploader/file-uploader/file-uploader.min.js"></script>
<link rel="stylesheet" type="text/css" href="/css/jquery.datepick_v2.css">
<script type="text/javascript" src="/include/js/jquery.plugin.js"></script>
<!-- <script type="text/javascript" src="/include/js/jquery.datepick.min.js"></script> -->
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
        <h1>{{isset($staff) ? "Edit Staff" : "Add Staff"}} <small><a href="/staff/view_staff_account" >back</a></small></h1>
    </section>

    <!-- Main content -->
    <section class="content">

        @include('partials.flash')

        @if(session('error'))
            <div class="alert alert-danger">
                {{ session('error') }}
            </div>
        @endif

        <div class="box box-info" data-select2-id="7">
            <form class="form-horizontal" method="post" enctype="multipart/form-data" id="form" action="/staff/add_staff_account{{isset($staff) ? '/'.$staff->id : ''}}" data-select2-id="form">
                @csrf()
                <input type="hidden" name="back_url" value="/staff/view_staff_account">
                <input type="hidden" name="add_staff" value="1">
                <div class="box-body" data-select2-id="6">
                    <div class="panel panel-default">
                        <div class="panel-body bg-gray text-bold">Required Fields:</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="inputRoleId" class="col-sm-3 control-label">Staff Role</label>
                        <div class="col-sm-5">
                            <select class="form-control" name="staff_role_id" id="inputRoleId">
                                @foreach(CompanyRoles() as $r)
                                <option @if(old('staff_role_id') == $r->id or (isset($staff) and $staff->role_id) == $r->id ) selected @endif value="{{$r->id}}">{{$r->role_name}}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-3">
                            <div class="pull-left" style="margin-top:5px">
                                <a href="/admin/view_staff_roles_account" target="_blank">Add/Edit Staff Roles</a>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputBranch" class="col-sm-3 control-label">Access to Branches</label>
                        <div class="col-sm-9">
                            <select class="form-control" id="HomeBranchSelect" name="access_branches" required="">
                                @foreach(getBranchesByCompany() as $bra)
                                <option @if(isset($staff) and hasBranch($bra->id, $staff->id)) selected @endif value="{{$bra->id}}">{{$bra->branch_name}}</option>
                                @endforeach
                            </select>
                            <br>
                            Click in the box above to select multiple branches. To remove all branches with a single click, click on the <b>x</b> button on top right of the above box.
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="inputBranch" class="col-sm-3 control-label">Payroll Branch</label>
                        <div class="col-sm-5">
                            <select class="form-control" name="staff_payroll_branch_id" id="inputBranch">
                                @foreach(getBranchesByCompany() as $bra)
                                <option @if(isset($staff) and $staff->payroll_branch_id == $bra->id) Selected @endif value="{{$bra->id}}">{{$bra->branch_name}}</option>
                                @endforeach
                            </select>
                            You can enter payroll for this staff member in this branch only
                        </div>
                    </div>

                    <div class="form-group">

                        <label for="inputStaffFirstName" class="col-sm-3 control-label">First Name</label>
                        <div class="col-sm-9">
                            <input type="text" name="staff_firstname" class="form-control" id="inputStaffFirstName" placeholder="First Name" value="{{old('staff_first_name') ? old('staff_first_name') : (isset($staff) ? $staff->first_name : '')}}" required="">
                        </div>

                    </div>
                    <div class="form-group">

                        <label for="inputStaffLastName" class="col-sm-3 control-label">Middle / Last Name</label>
                        <div class="col-sm-9">
                            <input type="text" name="staff_lastname" class="form-control" id="inputStaffLastName" placeholder="Last Name" value="{{old('staff_last_name') ? old('staff_last_name') : (isset($staff) ? $staff->last_name : '')}}" required="">
                        </div>

                    </div>
                    @if(!isset($staff))
                    <div class="form-group">
                        <label for="inputStaffEmail" class="col-sm-3 control-label">Email</label>
                        <div class="col-sm-9">
                            <input type="email" name="staff_email" class="form-control" id="inputStaffEmail" placeholder="Email" value="{{old('staff_email') ? old('staff_email') : (isset($staff) ? $staff->email : '')}}" required="">
                            <div id="hint"></div>
                        </div>
                    </div>
                    @endif


                    <div class="form-group">
                        <label for="inputStaffGender" class="col-sm-3 control-label">Gender</label>
                        <div class="col-sm-4">
                            <select class="form-control" name="staff_gender" required>
                                <option value="Male" {{ old('staff_gender', $staff->gender ?? '') == 'Male' ? 'selected' : '' }}>Male</option>
                                <option value="Female" {{ old('staff_gender', $staff->gender ?? '') == 'Female' ? 'selected' : '' }}>Female</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputCountry" class="col-sm-3 control-label">Country</label>
                        <div class="col-sm-9">
                            <select class="form-control" name="staff_country" id="inputCountry" required>
                                <option value="">Select Country</option>
                             <option value="Nigeria">Nigeria</option>
                            </select>
                        </div>
                    </div>

                    <hr>
                    <div class="panel panel-default">
                        <div class="panel-body bg-gray text-bold">Optional Fields:</div>
                    </div>

                    <div class="form-group">
                        <label for="inputStaffMobile" class="col-sm-3 control-label">Mobile</label>
                        <div class="col-sm-9">
                            <input type="text" name="staff_mobile" class="form-control positive-integer" id="inputStaffMobile"
                                placeholder="Numbers only" value="{{ old('staff_mobile', $staff->mobile ?? '') }}">
                            <b><u>Do not</u> put country code, spaces, or characters</b> in mobile otherwise you won't be able to send SMS.
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputStaffDob" class="col-sm-3 control-label">Date of Birth</label>
                        <div class="col-sm-9">
                            <input type="date" name="staff_dob" class="form-control is-datepick" id="inputStaffDob"
                                placeholder="dd/mm/yyyy" value="{{ old('staff_dob', $staff->dob ?? '') }}">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputStaffAddress" class="col-sm-3 control-label">Address</label>
                        <div class="col-sm-9">
                            <input type="text" name="staff_address" class="form-control" id="inputStaffAddress"
                                placeholder="Address" value="{{ old('staff_address', $staff->address ?? '') }}">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputStaffCity" class="col-sm-3 control-label">City</label>
                        <div class="col-sm-9">
                            <input type="text" name="staff_city" class="form-control" id="inputStaffCity"
                                placeholder="City" value="{{ old('staff_city', $staff->city ?? '') }}">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputStaffProvince" class="col-sm-3 control-label">Province / State</label>
                        <div class="col-sm-9">
                            <select class="form-control" name="staff_province" id="inputStaffProvince">
                                <option value="">Select State</option>
                                {{-- Populate states dynamically if needed --}}
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputStaffZipcode" class="col-sm-3 control-label">Zipcode</label>
                        <div class="col-sm-9">
                            <input type="text" name="staff_zipcode" class="form-control" id="inputStaffZipcode"
                                placeholder="Zipcode" value="{{ old('staff_zipcode', $staff->zipcode ?? '') }}">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputStaffOfficePhone" class="col-sm-3 control-label">Office Phone</label>
                        <div class="col-sm-9">
                            <input type="text" name="staff_office_phone" class="form-control" id="inputStaffOfficePhone"
                                placeholder="Office Phone" value="{{ old('staff_office_phone', $staff->phone ?? '') }}">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputStaffSkype" class="col-sm-3 control-label">Skype</label>
                        <div class="col-sm-9">
                            <input type="text" name="staff_skype" class="form-control" id="inputStaffSkype"
                                placeholder="Skype" value="{{ old('staff_skype', $staff->skype ?? '') }}">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="photo_file" class="col-sm-3 control-label">Picture</label>
                        <div class="col-sm-9">
                            <div class="single_file_uploader">
                                <input type="text" hidden id="uploaded_file" name="profile_image" value="{{ old('profile_image', $staff->picture ?? '') }}">
                                <div id="my-dropzonesingle" class="dropzone">
                                    <div class="dz-message clickable">
                                        <button class="btn btn-primary" type="button">Select image to upload</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr>
                    <div class="panel panel-default">
                        <div class="panel-body bg-gray text-bold">Set Default View (Optional): <a href="#" class="show_hide_advance_settings">Show</a></div>
                    </div>
                    <div class="slidingDivAdvanceSettings" style="display: none;">
                        <div class="well">
                            The <b>Loans</b>(left menu) → <b>View All Loans</b> page shows all the loans that you have in the branch. But if you want to view loans with a specific loan status, you can set it below. For example, if you select <b>Open</b>, only the open loans will show when you visit <b>Loans</b>(left menu) and click on <b>View All Loans</b> page.<br><br>
                            If you leave the below empty, then all loans will be visible.
                        </div>
                        <div class="form-group">

                            <label for="inputDefaultViewAllLoanStatus" data-class="loan_checkbox" class="viewAll col-sm-3 control-label">View All Loans</label>
                            <div class="col-sm-4">
                                @foreach(Permissions("loans") as $loanPermission)
                                <div class="checkbox">
                                    <label>
                                        <input class="loan_checkbox" @if(isset($staff) and hasPermission($staff->id, $loanPermission->value)) checked @endif type="checkbox" name="loan_view_all_loans_default_status_ids[]" value="{{$loanPermission->value}}"> {{$loanPermission->description}}<br>
                                    </label>
                                </div>
                                @endforeach
                            </div>
                        </div>
                        <div class="well">
                            The <b>Repayments</b>(left menu) → <b>View Repayments</b> page shows all the repayments that you have in the branch. But if you want to view repayments with a specific loan status, you can set it below. For example, if you select <b>Open</b>, only repayments made for open loans will show when you visit <b>Repayments</b>(left menu) and click on <b>View Repayments</b> page.<br><br>
                            If you leave the below empty, then all repayments will be visible.
                        </div>
                        <div class="form-group">

                            <label for="inputDefaultViewRepaymentsLoanStatus" data-class="repayments_checkbox" class="viewAll col-sm-3 control-label">View All Repayments</label>
                            <div class="col-sm-4">
                                @foreach(Permissions("repayments") as $loanPermission)
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox" class="repayments_checkbox" @if(isset($staff) and hasPermission($staff->id, $loanPermission->value)) checked @endif name="loan_view_all_repayments_default_status_ids[]" value="{{$loanPermission->value}}"> {{$loanPermission->description}}<br>
                                    </label>
                                </div>
                                @endforeach
                            </div>

                        </div>
                        <div class="well">
                            The <b>Savings</b>(left menu) → <b>View Savings Accounts</b> page shows all the savings accounts that you have in the branch. But if you want to view savings accounts with a specific status, you can set it below. For example, if you select <b>Active</b>, only active savings accounts will show when you visit <b>Savings</b>(left menu) and click on <b>View Savings Accounts</b> page.<br><br>
                            If you leave the below empty, then all savings accounts will be visible.
                        </div>
                        <div class="form-group">

                            <label for="inputDefaultViewSavingsAccountsStatus" data-class="savings_acct_checkbox" class="viewAll col-sm-3 control-label">View All Savings Accounts</label>
                            <div class="col-sm-4">
                                @foreach(Permissions("savings accounts") as $loanPermission)
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox" class="savings_acct_checkbox" name="view_all_savings_accounts_default_status_ids[]" @if(isset($staff) and hasPermission($staff->id, $loanPermission->value)) checked @endif value="{{$loanPermission->value}}"> {{$loanPermission->description}}<br>
                                    </label>
                                </div>
                                @endforeach
                            </div>

                        </div>
                        <div class="well">
                            The <b>Savings Transactions</b>(left menu) → <b>View Savings Transactions</b> page shows all the savings transactions that you have in the branch. But if you want to view savings transactions with a specific status, you can set it below. For example, if you select <b>Active</b>, only active savings transactions made for active savings accounts will show when you visit <b>Savings Transactions</b>(left menu) and click on <b>View Savings Transactions</b> page.<br><br>
                            If you leave the below empty, then all savings transactions will be visible.
                        </div>
                        <div class="form-group">

                            <label for="inputDefaultViewSavingsTransactionsStatus" data-class="savings_trans_checkbox" class="viewAll col-sm-3 control-label">View All Savings Transactions</label>

                            <div class="col-sm-4">
                                @foreach(Permissions("savings transactions") as $loanPermission)
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox" class="savings_trans_checkbox" name="view_all_savings_transactions_default_status_ids[]" @if(isset($staff) and hasPermission($staff->id, $loanPermission->value)) checked @endif value="{{$loanPermission->value}}"> {{$loanPermission->description}}<br>
                                    </label>
                                </div>
                                @endforeach
                            </div>

                        </div>
                    </div>
                    <div class="" style="display: none;">
                        <hr>
                        <div class="panel panel-default">
                            <div class="panel-body bg-gray text-bold">Login Restrictions (Optional):</div>
                        </div>

                        <div class="well">You can place login restrictions on this staff below. For example:
                            <ul>
                                <li>You may not want this staff to login <b>outside of work timings</b>.</li>
                                <li>If your office uses a <b>static IP address</b>, you may want to restrict logins by this staff via IP Address.</li>
                                <li>Prevent this staff from logging in <b>outside of your country</b>. For example if your staff is on holiday in another country, you may want to restrict their login.</li>
                            </ul>
                        </div>
                        <div class="form-group">
                            <label for="inputStaffRestrictCountry" class="col-sm-3 control-label">Restrict by Day of Week:</label>
                            <div class="col-sm-9">
                                <i>Timezone</i>
                                @include("partials.timezone_select")
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox" name="restrict_week_days[]" value="1">Monday of every week
                                    </label>
                                </div>
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox" name="restrict_week_days[]" value="2">Tuesday of every week
                                    </label>
                                </div>
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox" name="restrict_week_days[]" value="3">Wednesday of every week
                                    </label>
                                </div>
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox" name="restrict_week_days[]" value="4">Thursday of every week
                                    </label>
                                </div>
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox" name="restrict_week_days[]" value="5">Friday of every week
                                    </label>
                                </div>
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox" name="restrict_week_days[]" value="6">Saturday of every week
                                    </label>
                                </div>
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox" name="restrict_week_days[]" value="7">Sunday of every week
                                    </label>
                                </div>
                            </div>
                            <div class="col-sm-offset-3 col-sm-9">
                                <br>If you do not check any day above, this staff can login on any day of the week.
                            </div>
                        </div>

                        <div class="form-group">

                            <label for="inputStaffMobile" class="col-sm-3 control-label">Restrict Login Timings:</label>
                            <div class="col-sm-2">
                                <div class="bootstrap-timepicker">
                                    <div class="bootstrap-timepicker-widget dropdown-menu">
                                        <table>
                                            <tbody>
                                                <tr>
                                                    <td><a href="#" data-action="incrementHour"><i class="fa fa-chevron-up"></i></a></td>
                                                    <td class="separator">&nbsp;</td>
                                                    <td><a href="#" data-action="incrementMinute"><i class="fa fa-chevron-up"></i></a></td>
                                                    <td class="separator">&nbsp;</td>
                                                    <td class="meridian-column"><a href="#" data-action="toggleMeridian"><i class="fa fa-chevron-up"></i></a></td>
                                                </tr>
                                                <tr>
                                                    <td><span class="bootstrap-timepicker-hour"></span></td>
                                                    <td class="separator">:</td>
                                                    <td><span class="bootstrap-timepicker-minute"></span></td>
                                                    <td class="separator">&nbsp;</td>
                                                    <td><span class="bootstrap-timepicker-meridian"></span></td>
                                                </tr>
                                                <tr>
                                                    <td><a href="#" data-action="decrementHour"><i class="fa fa-chevron-down"></i></a></td>
                                                    <td class="separator"></td>
                                                    <td><a href="#" data-action="decrementMinute"><i class="fa fa-chevron-down"></i></a></td>
                                                    <td class="separator">&nbsp;</td>
                                                    <td><a href="#" data-action="toggleMeridian"><i class="fa fa-chevron-down"></i></a></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                    <i>From Time</i>
                                    <input type="text" name="restrict_login_from_time" class="form-control timepicker" value="">
                                </div>
                            </div>
                            <div class="col-sm-1">
                                <div class="text-center text-bold margin"><i>till</i></div>
                            </div>
                            <div class="col-sm-2">
                                <div class="bootstrap-timepicker">
                                    <div class="bootstrap-timepicker-widget dropdown-menu">
                                        <table>
                                            <tbody>
                                                <tr>
                                                    <td><a href="#" data-action="incrementHour"><i class="fa fa-chevron-up"></i></a></td>
                                                    <td class="separator">&nbsp;</td>
                                                    <td><a href="#" data-action="incrementMinute"><i class="fa fa-chevron-up"></i></a></td>
                                                    <td class="separator">&nbsp;</td>
                                                    <td class="meridian-column"><a href="#" data-action="toggleMeridian"><i class="fa fa-chevron-up"></i></a></td>
                                                </tr>
                                                <tr>
                                                    <td><span class="bootstrap-timepicker-hour"></span></td>
                                                    <td class="separator">:</td>
                                                    <td><span class="bootstrap-timepicker-minute"></span></td>
                                                    <td class="separator">&nbsp;</td>
                                                    <td><span class="bootstrap-timepicker-meridian"></span></td>
                                                </tr>
                                                <tr>
                                                    <td><a href="#" data-action="decrementHour"><i class="fa fa-chevron-down"></i></a></td>
                                                    <td class="separator"></td>
                                                    <td><a href="#" data-action="decrementMinute"><i class="fa fa-chevron-down"></i></a></td>
                                                    <td class="separator">&nbsp;</td>
                                                    <td><a href="#" data-action="toggleMeridian"><i class="fa fa-chevron-down"></i></a></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                    <i>To Time</i>
                                    <input type="text" name="restrict_login_to_time" class="form-control timepicker" value="">
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <i>Timezone</i>
                                <select class="form-control" name="restrict_account_timezone" id="inputStaffRestrictTimezone">
                                    <option value=""></option>
                                    <option value="Pacific/Midway">Pacific/Midway</option>
                                    <option value="Pacific/Niue">Pacific/Niue</option>
                                    <option value="Pacific/Pago_Pago">Pacific/Pago_Pago</option>
                                    <option value="Pacific/Honolulu">Pacific/Honolulu</option>
                                    <option value="Pacific/Rarotonga">Pacific/Rarotonga</option>
                                    <option value="Pacific/Tahiti">Pacific/Tahiti</option>
                                    <option value="Pacific/Marquesas">Pacific/Marquesas</option>
                                    <option value="America/Adak">America/Adak</option>
                                    <option value="Pacific/Gambier">Pacific/Gambier</option>
                                    <option value="America/Anchorage">America/Anchorage</option>
                                    <option value="America/Juneau">America/Juneau</option>
                                    <option value="America/Metlakatla">America/Metlakatla</option>
                                    <option value="America/Nome">America/Nome</option>
                                    <option value="America/Sitka">America/Sitka</option>
                                    <option value="America/Yakutat">America/Yakutat</option>
                                    <option value="Pacific/Pitcairn">Pacific/Pitcairn</option>
                                    <option value="America/Creston">America/Creston</option>
                                    <option value="America/Dawson">America/Dawson</option>
                                    <option value="America/Dawson_Creek">America/Dawson_Creek</option>
                                    <option value="America/Fort_Nelson">America/Fort_Nelson</option>
                                    <option value="America/Hermosillo">America/Hermosillo</option>
                                    <option value="America/Los_Angeles">America/Los_Angeles</option>
                                    <option value="America/Mazatlan">America/Mazatlan</option>
                                    <option value="America/Phoenix">America/Phoenix</option>
                                    <option value="America/Tijuana">America/Tijuana</option>
                                    <option value="America/Vancouver">America/Vancouver</option>
                                    <option value="America/Whitehorse">America/Whitehorse</option>
                                    <option value="America/Bahia_Banderas">America/Bahia_Banderas</option>
                                    <option value="America/Belize">America/Belize</option>
                                    <option value="America/Boise">America/Boise</option>
                                    <option value="America/Cambridge_Bay">America/Cambridge_Bay</option>
                                    <option value="America/Chihuahua">America/Chihuahua</option>
                                    <option value="America/Costa_Rica">America/Costa_Rica</option>
                                    <option value="America/Denver">America/Denver</option>
                                    <option value="America/Edmonton">America/Edmonton</option>
                                    <option value="America/El_Salvador">America/El_Salvador</option>
                                    <option value="America/Guatemala">America/Guatemala</option>
                                    <option value="America/Inuvik">America/Inuvik</option>
                                    <option value="America/Managua">America/Managua</option>
                                    <option value="America/Merida">America/Merida</option>
                                    <option value="America/Mexico_City">America/Mexico_City</option>
                                    <option value="America/Monterrey">America/Monterrey</option>
                                    <option value="America/Ojinaga">America/Ojinaga</option>
                                    <option value="America/Regina">America/Regina</option>
                                    <option value="America/Swift_Current">America/Swift_Current</option>
                                    <option value="America/Tegucigalpa">America/Tegucigalpa</option>
                                    <option value="America/Yellowknife">America/Yellowknife</option>
                                    <option value="Pacific/Easter">Pacific/Easter</option>
                                    <option value="Pacific/Galapagos">Pacific/Galapagos</option>
                                    <option value="America/Atikokan">America/Atikokan</option>
                                    <option value="America/Bogota">America/Bogota</option>
                                    <option value="America/Cancun">America/Cancun</option>
                                    <option value="America/Cayman">America/Cayman</option>
                                    <option value="America/Chicago">America/Chicago</option>
                                    <option value="America/Eirunepe">America/Eirunepe</option>
                                    <option value="America/Guayaquil">America/Guayaquil</option>
                                    <option value="America/Indiana/Knox">America/Indiana/Knox</option>
                                    <option value="America/Indiana/Tell_City">America/Indiana/Tell_City</option>
                                    <option value="America/Jamaica">America/Jamaica</option>
                                    <option value="America/Lima">America/Lima</option>
                                    <option value="America/Matamoros">America/Matamoros</option>
                                    <option value="America/Menominee">America/Menominee</option>
                                    <option value="America/North_Dakota/Beulah">America/North_Dakota/Beulah</option>
                                    <option value="America/North_Dakota/Center">America/North_Dakota/Center</option>
                                    <option value="America/North_Dakota/New_Salem">America/North_Dakota/New_Salem</option>
                                    <option value="America/Panama">America/Panama</option>
                                    <option value="America/Rankin_Inlet">America/Rankin_Inlet</option>
                                    <option value="America/Resolute">America/Resolute</option>
                                    <option value="America/Rio_Branco">America/Rio_Branco</option>
                                    <option value="America/Winnipeg">America/Winnipeg</option>
                                    <option value="America/Anguilla">America/Anguilla</option>
                                    <option value="America/Antigua">America/Antigua</option>
                                    <option value="America/Aruba">America/Aruba</option>
                                    <option value="America/Asuncion">America/Asuncion</option>
                                    <option value="America/Barbados">America/Barbados</option>
                                    <option value="America/Blanc-Sablon">America/Blanc-Sablon</option>
                                    <option value="America/Boa_Vista">America/Boa_Vista</option>
                                    <option value="America/Campo_Grande">America/Campo_Grande</option>
                                    <option value="America/Caracas">America/Caracas</option>
                                    <option value="America/Cuiaba">America/Cuiaba</option>
                                    <option value="America/Curacao">America/Curacao</option>
                                    <option value="America/Detroit">America/Detroit</option>
                                    <option value="America/Dominica">America/Dominica</option>
                                    <option value="America/Grand_Turk">America/Grand_Turk</option>
                                    <option value="America/Grenada">America/Grenada</option>
                                    <option value="America/Guadeloupe">America/Guadeloupe</option>
                                    <option value="America/Guyana">America/Guyana</option>
                                    <option value="America/Havana">America/Havana</option>
                                    <option value="America/Indiana/Indianapolis">America/Indiana/Indianapolis</option>
                                    <option value="America/Indiana/Marengo">America/Indiana/Marengo</option>
                                    <option value="America/Indiana/Petersburg">America/Indiana/Petersburg</option>
                                    <option value="America/Indiana/Vevay">America/Indiana/Vevay</option>
                                    <option value="America/Indiana/Vincennes">America/Indiana/Vincennes</option>
                                    <option value="America/Indiana/Winamac">America/Indiana/Winamac</option>
                                    <option value="America/Iqaluit">America/Iqaluit</option>
                                    <option value="America/Kentucky/Louisville">America/Kentucky/Louisville</option>
                                    <option value="America/Kentucky/Monticello">America/Kentucky/Monticello</option>
                                    <option value="America/Kralendijk">America/Kralendijk</option>
                                    <option value="America/La_Paz">America/La_Paz</option>
                                    <option value="America/Lower_Princes">America/Lower_Princes</option>
                                    <option value="America/Manaus">America/Manaus</option>
                                    <option value="America/Marigot">America/Marigot</option>
                                    <option value="America/Martinique">America/Martinique</option>
                                    <option value="America/Montserrat">America/Montserrat</option>
                                    <option value="America/Nassau">America/Nassau</option>
                                    <option value="America/New_York">America/New_York</option>
                                    <option value="America/Pangnirtung">America/Pangnirtung</option>
                                    <option value="America/Port-au-Prince">America/Port-au-Prince</option>
                                    <option value="America/Port_of_Spain">America/Port_of_Spain</option>
                                    <option value="America/Porto_Velho">America/Porto_Velho</option>
                                    <option value="America/Puerto_Rico">America/Puerto_Rico</option>
                                    <option value="America/Santiago">America/Santiago</option>
                                    <option value="America/Santo_Domingo">America/Santo_Domingo</option>
                                    <option value="America/St_Barthelemy">America/St_Barthelemy</option>
                                    <option value="America/St_Kitts">America/St_Kitts</option>
                                    <option value="America/St_Lucia">America/St_Lucia</option>
                                    <option value="America/St_Thomas">America/St_Thomas</option>
                                    <option value="America/St_Vincent">America/St_Vincent</option>
                                    <option value="America/Toronto">America/Toronto</option>
                                    <option value="America/Tortola">America/Tortola</option>
                                    <option value="America/Araguaina">America/Araguaina</option>
                                    <option value="America/Argentina/Buenos_Aires">America/Argentina/Buenos_Aires</option>
                                    <option value="America/Argentina/Catamarca">America/Argentina/Catamarca</option>
                                    <option value="America/Argentina/Cordoba">America/Argentina/Cordoba</option>
                                    <option value="America/Argentina/Jujuy">America/Argentina/Jujuy</option>
                                    <option value="America/Argentina/La_Rioja">America/Argentina/La_Rioja</option>
                                    <option value="America/Argentina/Mendoza">America/Argentina/Mendoza</option>
                                    <option value="America/Argentina/Rio_Gallegos">America/Argentina/Rio_Gallegos</option>
                                    <option value="America/Argentina/Salta">America/Argentina/Salta</option>
                                    <option value="America/Argentina/San_Juan">America/Argentina/San_Juan</option>
                                    <option value="America/Argentina/San_Luis">America/Argentina/San_Luis</option>
                                    <option value="America/Argentina/Tucuman">America/Argentina/Tucuman</option>
                                    <option value="America/Argentina/Ushuaia">America/Argentina/Ushuaia</option>
                                    <option value="America/Bahia">America/Bahia</option>
                                    <option value="America/Belem">America/Belem</option>
                                    <option value="America/Cayenne">America/Cayenne</option>
                                    <option value="America/Fortaleza">America/Fortaleza</option>
                                    <option value="America/Glace_Bay">America/Glace_Bay</option>
                                    <option value="America/Goose_Bay">America/Goose_Bay</option>
                                    <option value="America/Halifax">America/Halifax</option>
                                    <option value="America/Maceio">America/Maceio</option>
                                    <option value="America/Moncton">America/Moncton</option>
                                    <option value="America/Montevideo">America/Montevideo</option>
                                    <option value="America/Paramaribo">America/Paramaribo</option>
                                    <option value="America/Punta_Arenas">America/Punta_Arenas</option>
                                    <option value="America/Recife">America/Recife</option>
                                    <option value="America/Santarem">America/Santarem</option>
                                    <option value="America/Sao_Paulo">America/Sao_Paulo</option>
                                    <option value="America/Thule">America/Thule</option>
                                    <option value="Antarctica/Palmer">Antarctica/Palmer</option>
                                    <option value="Antarctica/Rothera">Antarctica/Rothera</option>
                                    <option value="Atlantic/Bermuda">Atlantic/Bermuda</option>
                                    <option value="Atlantic/Stanley">Atlantic/Stanley</option>
                                    <option value="America/St_Johns">America/St_Johns</option>
                                    <option value="America/Miquelon">America/Miquelon</option>
                                    <option value="America/Noronha">America/Noronha</option>
                                    <option value="America/Nuuk">America/Nuuk</option>
                                    <option value="Atlantic/South_Georgia">Atlantic/South_Georgia</option>
                                    <option value="Atlantic/Cape_Verde">Atlantic/Cape_Verde</option>
                                    <option value="Africa/Abidjan">Africa/Abidjan</option>
                                    <option value="Africa/Accra">Africa/Accra</option>
                                    <option value="Africa/Bamako">Africa/Bamako</option>
                                    <option value="Africa/Banjul">Africa/Banjul</option>
                                    <option value="Africa/Bissau">Africa/Bissau</option>
                                    <option value="Africa/Conakry">Africa/Conakry</option>
                                    <option value="Africa/Dakar">Africa/Dakar</option>
                                    <option value="Africa/Freetown">Africa/Freetown</option>
                                    <option value="Africa/Lome">Africa/Lome</option>
                                    <option value="Africa/Monrovia">Africa/Monrovia</option>
                                    <option value="Africa/Nouakchott">Africa/Nouakchott</option>
                                    <option value="Africa/Ouagadougou">Africa/Ouagadougou</option>
                                    <option value="Africa/Sao_Tome">Africa/Sao_Tome</option>
                                    <option value="America/Danmarkshavn">America/Danmarkshavn</option>
                                    <option value="America/Scoresbysund">America/Scoresbysund</option>
                                    <option value="Atlantic/Azores">Atlantic/Azores</option>
                                    <option value="Atlantic/Reykjavik">Atlantic/Reykjavik</option>
                                    <option value="Atlantic/St_Helena">Atlantic/St_Helena</option>
                                    <option value="Africa/Algiers">Africa/Algiers</option>
                                    <option value="Africa/Bangui">Africa/Bangui</option>
                                    <option value="Africa/Brazzaville">Africa/Brazzaville</option>
                                    <option value="Africa/Casablanca">Africa/Casablanca</option>
                                    <option value="Africa/Douala">Africa/Douala</option>
                                    <option value="Africa/El_Aaiun">Africa/El_Aaiun</option>
                                    <option value="Africa/Kinshasa">Africa/Kinshasa</option>
                                    <option value="Africa/Lagos" selected="">Africa/Lagos</option>
                                    <option value="Africa/Libreville">Africa/Libreville</option>
                                    <option value="Africa/Luanda">Africa/Luanda</option>
                                    <option value="Africa/Malabo">Africa/Malabo</option>
                                    <option value="Africa/Ndjamena">Africa/Ndjamena</option>
                                    <option value="Africa/Niamey">Africa/Niamey</option>
                                    <option value="Africa/Porto-Novo">Africa/Porto-Novo</option>
                                    <option value="Africa/Tunis">Africa/Tunis</option>
                                    <option value="Atlantic/Canary">Atlantic/Canary</option>
                                    <option value="Atlantic/Faroe">Atlantic/Faroe</option>
                                    <option value="Atlantic/Madeira">Atlantic/Madeira</option>
                                    <option value="Europe/Dublin">Europe/Dublin</option>
                                    <option value="Europe/Guernsey">Europe/Guernsey</option>
                                    <option value="Europe/Isle_of_Man">Europe/Isle_of_Man</option>
                                    <option value="Europe/Jersey">Europe/Jersey</option>
                                    <option value="Europe/Lisbon">Europe/Lisbon</option>
                                    <option value="Europe/London">Europe/London</option>
                                    <option value="Africa/Blantyre">Africa/Blantyre</option>
                                    <option value="Africa/Bujumbura">Africa/Bujumbura</option>
                                    <option value="Africa/Cairo">Africa/Cairo</option>
                                    <option value="Africa/Ceuta">Africa/Ceuta</option>
                                    <option value="Africa/Gaborone">Africa/Gaborone</option>
                                    <option value="Africa/Harare">Africa/Harare</option>
                                    <option value="Africa/Johannesburg">Africa/Johannesburg</option>
                                    <option value="Africa/Juba">Africa/Juba</option>
                                    <option value="Africa/Khartoum">Africa/Khartoum</option>
                                    <option value="Africa/Kigali">Africa/Kigali</option>
                                    <option value="Africa/Lubumbashi">Africa/Lubumbashi</option>
                                    <option value="Africa/Lusaka">Africa/Lusaka</option>
                                    <option value="Africa/Maputo">Africa/Maputo</option>
                                    <option value="Africa/Maseru">Africa/Maseru</option>
                                    <option value="Africa/Mbabane">Africa/Mbabane</option>
                                    <option value="Africa/Tripoli">Africa/Tripoli</option>
                                    <option value="Africa/Windhoek">Africa/Windhoek</option>
                                    <option value="Antarctica/Troll">Antarctica/Troll</option>
                                    <option value="Europe/Amsterdam">Europe/Amsterdam</option>
                                    <option value="Europe/Andorra">Europe/Andorra</option>
                                    <option value="Europe/Belgrade">Europe/Belgrade</option>
                                    <option value="Europe/Berlin">Europe/Berlin</option>
                                    <option value="Europe/Bratislava">Europe/Bratislava</option>
                                    <option value="Europe/Brussels">Europe/Brussels</option>
                                    <option value="Europe/Budapest">Europe/Budapest</option>
                                    <option value="Europe/Busingen">Europe/Busingen</option>
                                    <option value="Europe/Copenhagen">Europe/Copenhagen</option>
                                    <option value="Europe/Gibraltar">Europe/Gibraltar</option>
                                    <option value="Europe/Kaliningrad">Europe/Kaliningrad</option>
                                    <option value="Europe/Ljubljana">Europe/Ljubljana</option>
                                    <option value="Europe/Luxembourg">Europe/Luxembourg</option>
                                    <option value="Europe/Madrid">Europe/Madrid</option>
                                    <option value="Europe/Malta">Europe/Malta</option>
                                    <option value="Europe/Monaco">Europe/Monaco</option>
                                    <option value="Europe/Oslo">Europe/Oslo</option>
                                    <option value="Europe/Paris">Europe/Paris</option>
                                    <option value="Europe/Podgorica">Europe/Podgorica</option>
                                    <option value="Europe/Prague">Europe/Prague</option>
                                    <option value="Europe/Rome">Europe/Rome</option>
                                    <option value="Europe/San_Marino">Europe/San_Marino</option>
                                    <option value="Europe/Sarajevo">Europe/Sarajevo</option>
                                    <option value="Europe/Skopje">Europe/Skopje</option>
                                    <option value="Europe/Stockholm">Europe/Stockholm</option>
                                    <option value="Europe/Tirane">Europe/Tirane</option>
                                    <option value="Europe/Vaduz">Europe/Vaduz</option>
                                    <option value="Europe/Vatican">Europe/Vatican</option>
                                    <option value="Europe/Vienna">Europe/Vienna</option>
                                    <option value="Europe/Warsaw">Europe/Warsaw</option>
                                    <option value="Europe/Zagreb">Europe/Zagreb</option>
                                    <option value="Europe/Zurich">Europe/Zurich</option>
                                    <option value="Africa/Addis_Ababa">Africa/Addis_Ababa</option>
                                    <option value="Africa/Asmara">Africa/Asmara</option>
                                    <option value="Africa/Dar_es_Salaam">Africa/Dar_es_Salaam</option>
                                    <option value="Africa/Djibouti">Africa/Djibouti</option>
                                    <option value="Africa/Kampala">Africa/Kampala</option>
                                    <option value="Africa/Mogadishu">Africa/Mogadishu</option>
                                    <option value="Africa/Nairobi">Africa/Nairobi</option>
                                    <option value="Antarctica/Syowa">Antarctica/Syowa</option>
                                    <option value="Asia/Aden">Asia/Aden</option>
                                    <option value="Asia/Amman">Asia/Amman</option>
                                    <option value="Asia/Baghdad">Asia/Baghdad</option>
                                    <option value="Asia/Bahrain">Asia/Bahrain</option>
                                    <option value="Asia/Beirut">Asia/Beirut</option>
                                    <option value="Asia/Damascus">Asia/Damascus</option>
                                    <option value="Asia/Famagusta">Asia/Famagusta</option>
                                    <option value="Asia/Gaza">Asia/Gaza</option>
                                    <option value="Asia/Hebron">Asia/Hebron</option>
                                    <option value="Asia/Jerusalem">Asia/Jerusalem</option>
                                    <option value="Asia/Kuwait">Asia/Kuwait</option>
                                    <option value="Asia/Nicosia">Asia/Nicosia</option>
                                    <option value="Asia/Qatar">Asia/Qatar</option>
                                    <option value="Asia/Riyadh">Asia/Riyadh</option>
                                    <option value="Europe/Athens">Europe/Athens</option>
                                    <option value="Europe/Bucharest">Europe/Bucharest</option>
                                    <option value="Europe/Chisinau">Europe/Chisinau</option>
                                    <option value="Europe/Helsinki">Europe/Helsinki</option>
                                    <option value="Europe/Istanbul">Europe/Istanbul</option>
                                    <option value="Europe/Kirov">Europe/Kirov</option>
                                    <option value="Europe/Kyiv">Europe/Kyiv</option>
                                    <option value="Europe/Mariehamn">Europe/Mariehamn</option>
                                    <option value="Europe/Minsk">Europe/Minsk</option>
                                    <option value="Europe/Moscow">Europe/Moscow</option>
                                    <option value="Europe/Riga">Europe/Riga</option>
                                    <option value="Europe/Simferopol">Europe/Simferopol</option>
                                    <option value="Europe/Sofia">Europe/Sofia</option>
                                    <option value="Europe/Tallinn">Europe/Tallinn</option>
                                    <option value="Europe/Vilnius">Europe/Vilnius</option>
                                    <option value="Europe/Volgograd">Europe/Volgograd</option>
                                    <option value="Indian/Antananarivo">Indian/Antananarivo</option>
                                    <option value="Indian/Comoro">Indian/Comoro</option>
                                    <option value="Indian/Mayotte">Indian/Mayotte</option>
                                    <option value="Asia/Tehran">Asia/Tehran</option>
                                    <option value="Asia/Baku">Asia/Baku</option>
                                    <option value="Asia/Dubai">Asia/Dubai</option>
                                    <option value="Asia/Muscat">Asia/Muscat</option>
                                    <option value="Asia/Tbilisi">Asia/Tbilisi</option>
                                    <option value="Asia/Yerevan">Asia/Yerevan</option>
                                    <option value="Europe/Astrakhan">Europe/Astrakhan</option>
                                    <option value="Europe/Samara">Europe/Samara</option>
                                    <option value="Europe/Saratov">Europe/Saratov</option>
                                    <option value="Europe/Ulyanovsk">Europe/Ulyanovsk</option>
                                    <option value="Indian/Mahe">Indian/Mahe</option>
                                    <option value="Indian/Mauritius">Indian/Mauritius</option>
                                    <option value="Indian/Reunion">Indian/Reunion</option>
                                    <option value="Asia/Kabul">Asia/Kabul</option>
                                    <option value="Antarctica/Mawson">Antarctica/Mawson</option>
                                    <option value="Asia/Aqtau">Asia/Aqtau</option>
                                    <option value="Asia/Aqtobe">Asia/Aqtobe</option>
                                    <option value="Asia/Ashgabat">Asia/Ashgabat</option>
                                    <option value="Asia/Atyrau">Asia/Atyrau</option>
                                    <option value="Asia/Dushanbe">Asia/Dushanbe</option>
                                    <option value="Asia/Karachi">Asia/Karachi</option>
                                    <option value="Asia/Oral">Asia/Oral</option>
                                    <option value="Asia/Qyzylorda">Asia/Qyzylorda</option>
                                    <option value="Asia/Samarkand">Asia/Samarkand</option>
                                    <option value="Asia/Tashkent">Asia/Tashkent</option>
                                    <option value="Asia/Yekaterinburg">Asia/Yekaterinburg</option>
                                    <option value="Indian/Kerguelen">Indian/Kerguelen</option>
                                    <option value="Indian/Maldives">Indian/Maldives</option>
                                    <option value="Asia/Colombo">Asia/Colombo</option>
                                    <option value="Asia/Kolkata">Asia/Kolkata</option>
                                    <option value="Asia/Kathmandu">Asia/Kathmandu</option>
                                    <option value="Antarctica/Vostok">Antarctica/Vostok</option>
                                    <option value="Asia/Almaty">Asia/Almaty</option>
                                    <option value="Asia/Bishkek">Asia/Bishkek</option>
                                    <option value="Asia/Dhaka">Asia/Dhaka</option>
                                    <option value="Asia/Omsk">Asia/Omsk</option>
                                    <option value="Asia/Qostanay">Asia/Qostanay</option>
                                    <option value="Asia/Thimphu">Asia/Thimphu</option>
                                    <option value="Asia/Urumqi">Asia/Urumqi</option>
                                    <option value="Indian/Chagos">Indian/Chagos</option>
                                    <option value="Asia/Yangon">Asia/Yangon</option>
                                    <option value="Indian/Cocos">Indian/Cocos</option>
                                    <option value="Antarctica/Davis">Antarctica/Davis</option>
                                    <option value="Asia/Bangkok">Asia/Bangkok</option>
                                    <option value="Asia/Barnaul">Asia/Barnaul</option>
                                    <option value="Asia/Ho_Chi_Minh">Asia/Ho_Chi_Minh</option>
                                    <option value="Asia/Hovd">Asia/Hovd</option>
                                    <option value="Asia/Jakarta">Asia/Jakarta</option>
                                    <option value="Asia/Krasnoyarsk">Asia/Krasnoyarsk</option>
                                    <option value="Asia/Novokuznetsk">Asia/Novokuznetsk</option>
                                    <option value="Asia/Novosibirsk">Asia/Novosibirsk</option>
                                    <option value="Asia/Phnom_Penh">Asia/Phnom_Penh</option>
                                    <option value="Asia/Pontianak">Asia/Pontianak</option>
                                    <option value="Asia/Tomsk">Asia/Tomsk</option>
                                    <option value="Asia/Vientiane">Asia/Vientiane</option>
                                    <option value="Indian/Christmas">Indian/Christmas</option>
                                    <option value="Asia/Brunei">Asia/Brunei</option>
                                    <option value="Asia/Choibalsan">Asia/Choibalsan</option>
                                    <option value="Asia/Hong_Kong">Asia/Hong_Kong</option>
                                    <option value="Asia/Irkutsk">Asia/Irkutsk</option>
                                    <option value="Asia/Kuala_Lumpur">Asia/Kuala_Lumpur</option>
                                    <option value="Asia/Kuching">Asia/Kuching</option>
                                    <option value="Asia/Macau">Asia/Macau</option>
                                    <option value="Asia/Makassar">Asia/Makassar</option>
                                    <option value="Asia/Manila">Asia/Manila</option>
                                    <option value="Asia/Shanghai">Asia/Shanghai</option>
                                    <option value="Asia/Singapore">Asia/Singapore</option>
                                    <option value="Asia/Taipei">Asia/Taipei</option>
                                    <option value="Asia/Ulaanbaatar">Asia/Ulaanbaatar</option>
                                    <option value="Australia/Perth">Australia/Perth</option>
                                    <option value="Australia/Eucla">Australia/Eucla</option>
                                    <option value="Asia/Chita">Asia/Chita</option>
                                    <option value="Asia/Dili">Asia/Dili</option>
                                    <option value="Asia/Jayapura">Asia/Jayapura</option>
                                    <option value="Asia/Khandyga">Asia/Khandyga</option>
                                    <option value="Asia/Pyongyang">Asia/Pyongyang</option>
                                    <option value="Asia/Seoul">Asia/Seoul</option>
                                    <option value="Asia/Tokyo">Asia/Tokyo</option>
                                    <option value="Asia/Yakutsk">Asia/Yakutsk</option>
                                    <option value="Pacific/Palau">Pacific/Palau</option>
                                    <option value="Australia/Adelaide">Australia/Adelaide</option>
                                    <option value="Australia/Broken_Hill">Australia/Broken_Hill</option>
                                    <option value="Australia/Darwin">Australia/Darwin</option>
                                    <option value="Antarctica/DumontDUrville">Antarctica/DumontDUrville</option>
                                    <option value="Antarctica/Macquarie">Antarctica/Macquarie</option>
                                    <option value="Asia/Ust-Nera">Asia/Ust-Nera</option>
                                    <option value="Asia/Vladivostok">Asia/Vladivostok</option>
                                    <option value="Australia/Brisbane">Australia/Brisbane</option>
                                    <option value="Australia/Hobart">Australia/Hobart</option>
                                    <option value="Australia/Lindeman">Australia/Lindeman</option>
                                    <option value="Australia/Melbourne">Australia/Melbourne</option>
                                    <option value="Australia/Sydney">Australia/Sydney</option>
                                    <option value="Pacific/Chuuk">Pacific/Chuuk</option>
                                    <option value="Pacific/Guam">Pacific/Guam</option>
                                    <option value="Pacific/Port_Moresby">Pacific/Port_Moresby</option>
                                    <option value="Pacific/Saipan">Pacific/Saipan</option>
                                    <option value="Australia/Lord_Howe">Australia/Lord_Howe</option>
                                    <option value="Antarctica/Casey">Antarctica/Casey</option>
                                    <option value="Asia/Magadan">Asia/Magadan</option>
                                    <option value="Asia/Sakhalin">Asia/Sakhalin</option>
                                    <option value="Asia/Srednekolymsk">Asia/Srednekolymsk</option>
                                    <option value="Pacific/Bougainville">Pacific/Bougainville</option>
                                    <option value="Pacific/Efate">Pacific/Efate</option>
                                    <option value="Pacific/Guadalcanal">Pacific/Guadalcanal</option>
                                    <option value="Pacific/Kosrae">Pacific/Kosrae</option>
                                    <option value="Pacific/Norfolk">Pacific/Norfolk</option>
                                    <option value="Pacific/Noumea">Pacific/Noumea</option>
                                    <option value="Pacific/Pohnpei">Pacific/Pohnpei</option>
                                    <option value="Antarctica/McMurdo">Antarctica/McMurdo</option>
                                    <option value="Asia/Anadyr">Asia/Anadyr</option>
                                    <option value="Asia/Kamchatka">Asia/Kamchatka</option>
                                    <option value="Pacific/Auckland">Pacific/Auckland</option>
                                    <option value="Pacific/Fiji">Pacific/Fiji</option>
                                    <option value="Pacific/Funafuti">Pacific/Funafuti</option>
                                    <option value="Pacific/Kwajalein">Pacific/Kwajalein</option>
                                    <option value="Pacific/Majuro">Pacific/Majuro</option>
                                    <option value="Pacific/Nauru">Pacific/Nauru</option>
                                    <option value="Pacific/Tarawa">Pacific/Tarawa</option>
                                    <option value="Pacific/Wake">Pacific/Wake</option>
                                    <option value="Pacific/Wallis">Pacific/Wallis</option>
                                    <option value="Pacific/Chatham">Pacific/Chatham</option>
                                    <option value="Pacific/Apia">Pacific/Apia</option>
                                    <option value="Pacific/Fakaofo">Pacific/Fakaofo</option>
                                    <option value="Pacific/Kanton">Pacific/Kanton</option>
                                    <option value="Pacific/Tongatapu">Pacific/Tongatapu</option>
                                    <option value="Pacific/Kiritimati">Pacific/Kiritimati</option>
                                </select>
                            </div>

                            <div class="col-sm-offset-3 col-sm-9">
                                Leave the above empty if you want this staff to login at any time.
                            </div>
                        </div>

                        <div class="form-group">

                            <label for="inputStaffRestrictIpAddress" class="col-sm-3 control-label">Restrict by IP Address:</label>
                            <div class="col-sm-3">
                                <input type="text" id="inputStaffRestrictIpAddress" name="restrict_ip_address" class="form-control" value="">
                            </div>
                            <div class="col-sm-offset-3 col-sm-9">
                                If this staff needs to login from outside of office or your office has a dynamic IP Address, leave the above empty.
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="inputStaffRestrictCountry" class="col-sm-3 control-label">Restrict by Country</label>
                            <div class="col-sm-7">
                                <select class="form-control" name="restrict_country" id="inputStaffRestrictCountry">
                                    <option value="0"></option>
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
                                    <option value="NG">Nigeria</option>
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
                                </select>
                            </div>
                            <div class="col-sm-offset-3 col-sm-9">
                                If you leave the above empty, this staff can login from any country.
                            </div>
                        </div>
                        <hr>
                        <div class="panel panel-default">
                            <div class="panel-body bg-gray text-bold">Posting Restrictions (Optional):</div>
                        </div>
                        <div class="form-group">
                            <label for="inputStaffRestrictBackdating" class="col-sm-3 control-label">Restrict Backdating or Postdating?<br>(loans, repayments, and savings transactions)</label>
                            <div class="col-sm-9" style="margin-top: 10px">
                                <div class="radio">

                                    <label>
                                        <input type="radio" name="restrict_backdating" id="inputStaffRestrictBackdatingNo" value="No" checked=""> No
                                    </label>

                                    &nbsp;&nbsp;&nbsp;&nbsp;

                                    <label>
                                        <input type="radio" name="restrict_backdating" id="inputStaffRestrictBackdatingYes" value="Yes"> Yes
                                    </label>
                                </div>
                            </div>
                            <div class="col-sm-offset-3 col-sm-9">
                                If you select <b>Yes</b> above, this staff will not be able to backdate or postdate loans, repayments, and savings transactions. For example, while adding a repayment, only today's date can be selected. Any date before or after today will give an error. Similarly, only repayments with today's date can be edited.
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputStaffRestrictAddRepayments" class="col-sm-3 control-label">Restrict Add/Edit Repayments for Approval?</label>
                            <div class="col-sm-9">
                                <div class="radio">
                                    <label>
                                        <input type="radio" name="restrict_add_repayments" id="inputStaffRestrictAddRepaymentsNo" value="No" checked=""> No
                                    </label>

                                    &nbsp;&nbsp;&nbsp;&nbsp;

                                    <label>
                                        <input type="radio" name="restrict_add_repayments" id="inputStaffRestrictAddRepaymentsYes" value="Yes"> Yes
                                    </label>
                                </div>
                            </div>
                            <div class="col-sm-offset-3 col-sm-9">
                                -If you select <b>Yes</b> above, any repayments that are added or edited by this staff, will go into the approval stage. Then, you can login and approve or delete the payments by visiting <b>Repayments</b>(left menu) → <b><a href="/repayments/approve_repayments_branch" target="_blank">Approve Repayments</a>.</b><br>
                                -If you select <b>Yes</b> above and would like to receive email notifications when repayments are added for approval, please visit <b>Admin</b>(top menu) → <b>Manage Staff</b>(top menu) → <b><a href="/staff/staff_email_notifications" target="_blank">Staff Email Notifications</a>.</b>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputStaffRestrictAddSavingsTransactions" class="col-sm-3 control-label">Restrict Add/Edit Savings Transactions for Approval?</label>
                            <div class="col-sm-9">
                                <div class="radio">
                                    <label>
                                        <input type="radio" name="restrict_add_savings_transactions" id="inputStaffRestrictAddSavingsTransactionsNo" value="No" checked=""> No
                                    </label>

                                    &nbsp;&nbsp;&nbsp;&nbsp;

                                    <label>
                                        <input type="radio" name="restrict_add_savings_transactions" id="inputStaffRestrictAddSavingsTransactionsYes" value="Yes"> Yes
                                    </label>
                                </div>
                            </div>
                            <div class="col-sm-offset-3 col-sm-9">
                                -If you select <b>Yes</b> above, any savings transactions that are added or edited by this staff, will go into the approval stage. Then, you can login and approve or delete the transactions by visiting <b>Savings Transactions</b>(left menu) → <b><a href="/savings_transactions/approve_savings_transactions_branch" target="_blank">Approve Savings Transactions</a>.</b><br>
                                -If you select <b>Yes</b> above and would like to receive email notifications when savings transactions are added for approval, please visit <b>Admin</b>(top menu) → <b>Manage Staff</b>(top menu) → <b><a href="/staff/staff_email_notifications" target="_blank">Staff Email Notifications</a>.</b>
                            </div>
                        </div>

                    </div>
                </div>
                <div class="box-footer">
                    <button type="button" class="btn btn-default" onclick="parent.location='/staff/view_staff_account'">Back</button>
                    <button type="submit" class="btn btn-info pull-right submit-button">Submit</button>
                </div><!-- /.box-footer -->
            </form>
            <script src="/include/js/mailcheck.min.js"></script>
            <script type="text/javascript">
                var $email = $('#inputStaffEmail');
                var $hint = $("#hint");

                $email.on('blur', function() {
                    $hint.css('display', 'none').empty();
                    $(this).mailcheck({
                        suggested: function(element, suggestion) {
                            if (!$hint.html()) {
                                // First error - fill in/show entire hint element
                                var suggestion = "Did you mean <span class='suggestion'>" +
                                    "<span class='address'>" + suggestion.address + "</span>" +
                                    "@<a href='#' class='domain'>" + suggestion.domain +
                                    "</a></span>?";

                                $hint.html(suggestion).fadeIn(150);
                            } else {
                                // Subsequent errors
                                $(".address").html(suggestion.address);
                                $(".domain").html(suggestion.domain);
                            }
                        }
                    });
                });

                $hint.on('click', '.domain', function() {
                    // On click, fill in the field with the suggestion and remove the hint
                    $email.val($(".suggestion").text());
                    $hint.fadeOut(200, function() {
                        $(this).empty();
                    });
                    return false;
                });
            </script>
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
    $(function() {
        $('#add_form').on('submit', function(e) {

            var borrower_firstname = $.trim($('#inputBorrowerFirstName').val());
            var borrower_business_name = $.trim($('#inputBorrowerBusinessName').val());
            // Check if empty of not
            if (((borrower_firstname === '')) && (borrower_business_name === '')) {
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
        $('#inputBorrowerDob').datepick({
            maxDate: '2010-04-22',
            defaultDate: '1990-04-02',
            showTrigger: '#calImg',
            yearRange: 'c-20:c+20',
            showTrigger: '#calImg',
            dateFormat: 'yyyy-mm-dd',
            minDate: '1960-01-01'
        });

        $("body").on("change", "#inputCountry", function() {
            var selected = $(this).val();
            var stateSelect = $("#inputStaffProvince");
            if (selected != "") {
                var option = document.createElement("option");
                option.title = "Select";
                option.value = "";
                option.text = "Select"
                stateSelect.html(option)
                $.get("/country/" + selected).then((d) => {
                    for (let i = 0; i < d.length; i++) {
                        const state = d[i];
                        var option1 = document.createElement("option");
                        option1.title = state.name;
                        option1.value = state.name;
                        option1.text = state.name
                        stateSelect.append(option1)
                    }
                })
            } else {
                var option = document.createElement("option");
                option.title = "Select";
                option.value = "";
                option.disabled = true;
                option.text = "Select"
                stateSelect.html(option)
            }
        })
    })
</script>
<script>
    $(document).ready(function() {
        // Fetch and populate countries on page load
        $.get('/countries', function(countries) {
            $.each(countries, function(index, country) {
                var selected = country.name === 'Nigeria' ? 'selected' : ''; // Default Nigeria as selected
                $('#inputCountry').append('<option value="' + country.id + '" ' + selected + '>' + country.name + '</option>');
            });

            // Automatically trigger change event to load the states for Nigeria
            $('#inputCountry').trigger('change');
        });

        // Populate states based on selected country
        $('#inputCountry').on('change', function() {
            var countryId = $(this).val();

            if (countryId) {
                $.get('/states/' + countryId, function(states) {
                    $('#inputStaffProvince').empty().append('<option value="">Select State</option>'); // Clear previous options
                    $.each(states, function(index, state) {
                        $('#inputStaffProvince').append('<option value="' + state.name + '">' + state.name + '</option>');
                    });
                });
            } else {
                $('#inputStaffProvince').empty().append('<option value="">Select State</option>'); // If no country is selected, reset the state dropdown
            }
        });
    });
</script>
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
        $(".show_hide_advance_settings").on("click", function(e) {
            e.preventDefault()
            if ($(this).text() == "Hide") {
                $(this).text("Show")
            } else $(this).text("Hide")
            $(".slidingDivAdvanceSettings").toggle(100)
        })

        $(".viewAll").on("click", function(e) {
            $(`input:checkbox.${$(this).attr("data-class")}`).prop('checked', true);
        })

        $('#add_form').on('submit', function(e) {

            var borrower_firstname = $.trim($('#inputBorrowerFirstName').val());
            var borrower_business_name = $.trim($('#inputBorrowerBusinessName').val());
            // Check if empty of not
            if (((borrower_firstname === '')) && (borrower_business_name === '')) {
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
        $('#inputBorrowerDob').datepick({
            maxDate: '2004-04-22',
            defaultDate: '22/04/2004',
            showTrigger: '#calImg',
            yearRange: 'c-20:c+20',
            showTrigger: '#calImg',

            dateFormat: 'dd/mm/yyyy',
            minDate: '01/01/1920'
        });

        $("#datepicker").datepicker({
            autoclose: true,
            todayHighlight: true,
        });

    })
</script>
<script>
    $(function() {
        $('#inputStaffDob').datepick({
            maxDate: '2004-07-22',
            defaultDate: '22/07/2004',
            showTrigger: '#calImg',
            yearRange: 'c-20:c+20',
            showTrigger: '#calImg',

            dateFormat: 'dd/mm/yyyy',
            minDate: '01/01/1920'
        });


    });
</script>

@endpush