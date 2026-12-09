@extends('layouts.admin')

@section('page-title'){{ $borrower ? 'Edit Borrower' : 'Add Borrower' }}@endsection

@push('page-script')
<link rel="stylesheet" type="text/css" href="/css/jquery.datepick_v2.css">
<script type="text/javascript" src="/include/js/jquery.plugin.js"></script>
<script type="text/javascript" src="/include/js/jquery.datepick.min.js"></script>
<script type="text/javascript" src="/include/js/jquery.numeric.js"></script>
@endpush

@section('content')
<div class="content-wrapper">

    @include('partials.search_bar')

    <section class="content-header">
        <h1 style="display:inline-block; margin-right:15px">{{ $borrower ? 'Edit Borrower' : 'Add Borrower' }}</h1>
        @if($borrower)
        <button type="button" id="btnPullBaas" class="btn btn-info btn-sm"
            data-borrower-id="{{ $borrower->id }}">
            <i class="fa fa-cloud-download"></i> Pull from BaaScore
        </button>
        <span id="baasStatusMsg" style="margin-left:10px"></span>
        <div id="baasDocsBox" class="small" style="margin-top:8px"></div>
        @endif
    </section>

    <section class="content">
        @include('partials.flash')

        @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
        @endif

        <div class="box box-info">
            <div class="box-header with-border">
                <ul class="nav nav-tabs" id="borrowerTabs" role="tablist">
                    <li class="active"><a href="#tab-general"    data-toggle="tab">1. General Info</a></li>
                    <li><a href="#tab-personal"   data-toggle="tab">2. Personal Info</a></li>
                    <li><a href="#tab-bvn"        data-toggle="tab">3. BVN</a></li>
                    <li><a href="#tab-nok"        data-toggle="tab">4. Next of Kin</a></li>
                    <li><a href="#tab-work"       data-toggle="tab">5. Work Info</a></li>
                    <li><a href="#tab-utility"    data-toggle="tab">6. Documents &amp; KYC</a></li>
                    <li><a href="#tab-foreign"    data-toggle="tab">7. Foreign / PEP</a></li>
                    @if($borrower)
                    <li><a href="#tab-business"   data-toggle="tab">8. Business</a></li>
                    @endif
                </ul>
            </div>

            <div class="box-body">
                <form action="{{ $url }}" class="form-horizontal" method="post" enctype="multipart/form-data" id="add_form">
                    @csrf

                    <div class="tab-content" style="padding-top:20px">

                        {{-- ===================== TAB 1: GENERAL INFORMATION ===================== --}}
                        <div class="tab-pane active" id="tab-general">
                            <div class="panel panel-default">
                                <div class="panel-body bg-gray text-bold">General Information</div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">Customer ID</label>
                                <div class="col-sm-6">
                                    <input type="text" class="form-control" name="borrower_unique_number"
                                           value="{{ old('borrower_unique_number', optional($borrower)->unique_number ?? generateBorrowerNumber()) }}"
                                           {{ $borrower ? 'readonly' : '' }}>
                                    @if($borrower)
                                    <p class="help-block">Assigned at creation — cannot be changed.</p>
                                    @endif
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">Title</label>
                                <div class="col-sm-9">
                                    <select class="form-control" name="borrower_title">
                                        <option value="">-- Select --</option>
                                        @foreach(['Mr.','Mrs.','Miss','Ms.','Dr.','Prof.','Rev.'] as $t)
                                        <option value="{{ $t }}" {{ old('borrower_title', optional($borrower)->title) == $t ? 'selected' : '' }}>{{ $t }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">Gender</label>
                                <div class="col-sm-9">
                                    <select class="form-control" name="borrower_gender">
                                        <option value="">-- Select --</option>
                                        <option value="Male"   {{ old('borrower_gender', optional($borrower)->gender) == 'Male'   ? 'selected' : '' }}>Male</option>
                                        <option value="Female" {{ old('borrower_gender', optional($borrower)->gender) == 'Female' ? 'selected' : '' }}>Female</option>
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">First Name <span class="text-red">*</span></label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="borrower_firstname" required value="{{ old('borrower_firstname', optional($borrower)->first_name) }}">
                                    @error('borrower_firstname')<span class="text-danger">{{ $message }}</span>@enderror
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">Last Name <span class="text-red">*</span></label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="borrower_lastname" required value="{{ old('borrower_lastname', optional($borrower)->last_name) }}">
                                    @error('borrower_lastname')<span class="text-danger">{{ $message }}</span>@enderror
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">Other Names</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="borrower_middlename" value="{{ old('borrower_middlename', optional($borrower)->middle_name) }}">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">Address <span class="text-red">*</span></label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="borrower_address" required value="{{ old('borrower_address', optional($borrower)->address) }}">
                                    @error('borrower_address')<span class="text-danger">{{ $message }}</span>@enderror
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">Landmark</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="borrower_landmark" value="{{ old('borrower_landmark', optional($borrower)->description) }}">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">Reference No.</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="borrower_referral_code" value="{{ old('borrower_referral_code', optional($borrower)->referral_code) }}">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">District</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="borrower_district" value="{{ old('borrower_district', optional($borrower)->district) }}">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">State</label>
                                <div class="col-sm-9">
                                    <select class="form-control" name="borrower_state" id="borrowerStateSelect">
                                        <option value="">-- Select State --</option>
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">LGA</label>
                                <div class="col-sm-9">
                                    <select class="form-control" name="borrower_lga" id="borrowerLgaSelect">
                                        <option value="">-- Select LGA --</option>
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">Email</label>
                                <div class="col-sm-9">
                                    <input type="email" class="form-control" name="borrower_email" value="{{ old('borrower_email', optional($borrower)->email) }}">
                                    @error('borrower_email')<span class="text-danger">{{ $message }}</span>@enderror
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">Phone No.</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control positive-integer" name="borrower_mobile" id="inputBorrowerMobile"
                                        maxlength="11"
                                        value="{{ old('borrower_mobile', optional($borrower)->phone) }}">
                                    <span id="phoneError" class="text-danger"></span>
                                    @error('borrower_mobile')<span class="text-danger">{{ $message }}</span>@enderror
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">NIN</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="borrower_nin" maxlength="11" value="{{ old('borrower_nin', optional($borrower)->nin) }}">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">ICAD User ID</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="icad_user_id" value="{{ old('icad_user_id', optional($borrower)->icad_user_id) }}">
                                </div>
                            </div>

                            <div class="tab-nav-buttons">
                                <button type="submit" class="btn btn-success pull-right submit-button" style="margin-right:5px"><i class="fa fa-save"></i> Save</button>
                                <button type="button" class="btn btn-primary pull-right btn-next" data-next="tab-personal">Next &raquo;</button>
                            </div>
                        </div>

                        {{-- ===================== TAB 2: PERSONAL INFORMATION ===================== --}}
                        <div class="tab-pane" id="tab-personal">
                            <div class="panel panel-default">
                                <div class="panel-body bg-gray text-bold">Personal Information</div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">Home Town</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="home_town" value="{{ old('home_town', optional($borrower)->home_town) }}">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">Date of Birth</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control date-select" name="borrower_dob" id="inputBorrowerDob" placeholder="yyyy-mm-dd" value="{{ old('borrower_dob', optional($borrower)->dob) }}">
                                    @error('borrower_dob')<span class="text-danger">{{ $message }}</span>@enderror
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">Place of Birth</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="place_of_birth" value="{{ old('place_of_birth', optional($borrower)->place_of_birth) }}">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">Marital Status</label>
                                <div class="col-sm-9">
                                    <select class="form-control" name="marital_status">
                                        <option value="">-- Select --</option>
                                        @foreach(['Single','Married','Divorced','Widowed','Separated'] as $ms)
                                        <option value="{{ $ms }}" {{ old('marital_status', optional($borrower)->marital_status) == $ms ? 'selected' : '' }}>{{ $ms }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">Nationality</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="nationality" id="nationalityField" value="{{ old('nationality', optional($borrower)->nationality ?? 'Nigerian') }}">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">Mother's Maiden Name</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="mothers_maiden_name" value="{{ old('mothers_maiden_name', optional($borrower)->mothers_maiden_name) }}">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">Mother's Name</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="mothers_name" value="{{ old('mothers_name', optional($borrower)->mothers_name) }}">
                                </div>
                            </div>

                            <div class="panel panel-default" style="margin-top:15px">
                                <div class="panel-body bg-gray text-bold">Identification Details</div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">Means of Identification</label>
                                <div class="col-sm-9">
                                    <select class="form-control" name="id_type">
                                        <option value="">-- Select --</option>
                                        @foreach(['Driver License','Passport','Voters Card','National Identity Card'] as $idType)
                                        <option value="{{ $idType }}" {{ old('id_type', optional($borrower)->id_type) == $idType ? 'selected' : '' }}>{{ $idType }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">I.D Number</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="id_value" value="{{ old('id_value', optional($borrower)->id_value) }}">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">Date ID was Issued</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control date-select" name="date_id_issued" placeholder="yyyy-mm-dd" value="{{ old('date_id_issued', optional($borrower)->date_id_issued) }}">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">Place ID was Issued</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="place_id_issued" value="{{ old('place_id_issued', optional($borrower)->place_id_issued) }}">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">ID Expiry Date</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control date-select" name="id_expiry_date" placeholder="yyyy-mm-dd" value="{{ old('id_expiry_date', optional($borrower)->id_expiry_date) }}">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">ID Issuing Authority</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="id_issuing_authority" value="{{ old('id_issuing_authority', optional($borrower)->id_issuing_authority) }}">
                                </div>
                            </div>

                            <div class="panel panel-default" style="margin-top:15px">
                                <div class="panel-body bg-gray text-bold">Security Question</div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">Security Question</label>
                                <div class="col-sm-9">
                                    <select class="form-control" name="security_question_id">
                                        <option value="">-- Select Question --</option>
                                        @foreach($securityQuestions as $sq)
                                        <option value="{{ $sq->id }}"
                                            {{ old('security_question_id', optional($existingSecurityQuestion)->question_id) == $sq->id ? 'selected' : '' }}>
                                            {{ $sq->question }}
                                        </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">Security Answer</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="security_answer" placeholder="Enter answer">
                                    <small class="text-muted">Leave blank to keep existing answer (if editing)</small>
                                </div>
                            </div>

                            <div class="tab-nav-buttons">
                                <button type="button" class="btn btn-default btn-prev" data-prev="tab-general">&laquo; Previous</button>
                                <button type="submit" class="btn btn-success pull-right submit-button" style="margin-right:5px"><i class="fa fa-save"></i> Save</button>
                                <button type="button" class="btn btn-primary pull-right btn-next" data-next="tab-bvn">Next &raquo;</button>
                            </div>
                        </div>

                        {{-- ===================== TAB 3: BVN VERIFICATION ===================== --}}
                        <div class="tab-pane" id="tab-bvn">
                            <div class="panel panel-default">
                                <div class="panel-body bg-gray text-bold">BVN Information</div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">BVN</label>
                                <div class="col-sm-6">
                                    <input type="text" class="form-control positive-integer" name="borrower_bvn" id="bvnInput" maxlength="11" value="{{ old('borrower_bvn', optional($borrower)->bvn) }}">
                                </div>
                                <div class="col-sm-3">
                                    <button type="button" class="btn btn-warning" id="btnPullBvn">
                                        <i class="fa fa-cloud-download"></i> Pull from QoreID
                                    </button>
                                </div>
                            </div>
                            <div id="bvnStatusMsg" class="col-sm-offset-3 col-sm-9" style="margin-bottom:10px"></div>

                            <input type="hidden" name="bvn_verification_id" id="bvnVerificationId" value="{{ old('bvn_verification_id') }}">

                            @php
                            $bvnFields = [
                                'bvn_first_name'        => 'First Name',
                                'bvn_middle_name'       => 'Middle Name',
                                'bvn_last_name'         => 'Last Name',
                                'bvn_phone'             => 'Phone No.',
                                'bvn_dob'               => 'Date of Birth',
                                'bvn_enrollment_bank'   => 'Enrollment Bank',
                                'bvn_enrollment_branch' => 'Enrollment Branch',
                                'bvn_registration_date' => 'Registration Date',
                                'bvn_requested_date'    => 'Requested Date',
                            ];
                            @endphp

                            @foreach($bvnFields as $fieldName => $fieldLabel)
                            <div class="form-group">
                                <label class="col-sm-3 control-label">{{ $fieldLabel }}</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control bvn-field" name="{{ $fieldName }}" id="{{ $fieldName }}" readonly
                                        value="{{ old($fieldName) }}" placeholder="Pulled from QoreID">
                                </div>
                            </div>
                            @endforeach

                            <div class="tab-nav-buttons">
                                <button type="button" class="btn btn-default btn-prev" data-prev="tab-personal">&laquo; Previous</button>
                                <button type="submit" class="btn btn-success pull-right submit-button" style="margin-right:5px"><i class="fa fa-save"></i> Save</button>
                                <button type="button" class="btn btn-primary pull-right btn-next" data-next="tab-nok">Next &raquo;</button>
                            </div>
                        </div>

                        {{-- ===================== TAB 4: NEXT OF KIN ===================== --}}
                        <div class="tab-pane" id="tab-nok">
                            <div class="panel panel-default">
                                <div class="panel-body bg-gray text-bold">Next of Kin Information</div>
                            </div>

                            @php $nok = $existingNok; @endphp

                            <div class="form-group">
                                <label class="col-sm-3 control-label">First Name</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="nok_first_name" value="{{ old('nok_first_name', optional($nok)->first_name) }}">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-3 control-label">Middle Name</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="nok_middle_name" value="{{ old('nok_middle_name', optional($nok)->middle_name) }}">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-3 control-label">Last Name</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="nok_last_name" value="{{ old('nok_last_name', optional($nok)->last_name) }}">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-3 control-label">Relationship</label>
                                <div class="col-sm-9">
                                    <select class="form-control" name="nok_relationship">
                                        <option value="">-- Select --</option>
                                        @foreach(['Father','Mother','Brother','Sister','Spouse','Son','Daughter','Friend','Guardian','Other'] as $rel)
                                        <option value="{{ $rel }}" {{ old('nok_relationship', optional($nok)->relationship) == $rel ? 'selected' : '' }}>{{ $rel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-3 control-label">Address</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="nok_address" value="{{ old('nok_address', optional($nok)->address) }}">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-3 control-label">Phone Number</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="nok_phone" value="{{ old('nok_phone', optional($nok)->phone) }}">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-3 control-label">E-Mail</label>
                                <div class="col-sm-9">
                                    <input type="email" class="form-control" name="nok_email" value="{{ old('nok_email', optional($nok)->email) }}">
                                    @error('nok_email')<span class="text-danger">{{ $message }}</span>@enderror
                                </div>
                            </div>

                            <div class="panel panel-default" style="margin-top:15px">
                                <div class="panel-body bg-gray text-bold">Spouse Information</div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">Spouse's First Name</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="spouse_first_name" value="{{ old('spouse_first_name', optional($nok)->spouse_first_name) }}">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-3 control-label">Spouse's Middle Name</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="spouse_middle_name" value="{{ old('spouse_middle_name', optional($nok)->spouse_middle_name) }}">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-3 control-label">Spouse's Surname</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="spouse_surname" value="{{ old('spouse_surname', optional($nok)->spouse_surname) }}">
                                </div>
                            </div>

                            <div class="tab-nav-buttons">
                                <button type="button" class="btn btn-default btn-prev" data-prev="tab-bvn">&laquo; Previous</button>
                                <button type="submit" class="btn btn-success pull-right submit-button" style="margin-right:5px"><i class="fa fa-save"></i> Save</button>
                                <button type="button" class="btn btn-primary pull-right btn-next" data-next="tab-work">Next &raquo;</button>
                            </div>
                        </div>

                        {{-- ===================== TAB 5: WORK INFORMATION ===================== --}}
                        <div class="tab-pane" id="tab-work">
                            <div class="panel panel-default">
                                <div class="panel-body bg-gray text-bold">Work Information</div>
                            </div>

                            @php $work = $existingWorkInfo; @endphp

                            <div class="form-group">
                                <label class="col-sm-3 control-label">Occupation</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="work_occupation" value="{{ old('work_occupation', optional($work)->occupation) }}">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-3 control-label">Employer's Name</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="work_employer_name" value="{{ old('work_employer_name', optional($work)->employer_name) }}">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-3 control-label">Employer Address</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="work_employer_address" value="{{ old('work_employer_address', optional($work)->employer_address) }}">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-3 control-label">District</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="work_employer_district" value="{{ old('work_employer_district', optional($work)->employer_district) }}">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-3 control-label">Religion</label>
                                <div class="col-sm-9">
                                    <select class="form-control" name="work_religion">
                                        <option value="">-- Select --</option>
                                        @foreach(['Christianity','Islam','Traditional','Other'] as $rel)
                                        <option value="{{ $rel }}" {{ old('work_religion', optional($work)->religion) == $rel ? 'selected' : '' }}>{{ $rel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-3 control-label">State</label>
                                <div class="col-sm-9">
                                    <select class="form-control" name="work_employer_state" id="workStateSelect">
                                        <option value="">-- Select State --</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-3 control-label">LGA</label>
                                <div class="col-sm-9">
                                    <select class="form-control" name="work_employer_lga" id="workLgaSelect">
                                        <option value="">-- Select LGA --</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-3 control-label">Business Sector</label>
                                <div class="col-sm-9">
                                    <select class="form-control" name="work_business_sector">
                                        <option value="">-- Select --</option>
                                        @foreach(['Government/MDAs','Private Sector','Banking & Finance','Agriculture','Education','Health','Technology','Manufacturing','Trading','Transportation','Other'] as $sector)
                                        <option value="{{ $sector }}" {{ old('work_business_sector', optional($work)->business_sector) == $sector ? 'selected' : '' }}>{{ $sector }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-3 control-label">Employer Country</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="work_employer_country" value="{{ old('work_employer_country', optional($work)->employer_country ?? 'Nigeria') }}">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-3 control-label">Phone No.</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="work_employer_phone" value="{{ old('work_employer_phone', optional($work)->employer_phone) }}">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-3 control-label">Annual Income (₦)</label>
                                <div class="col-sm-9">
                                    <input type="number" class="form-control" name="work_annual_income" min="0" step="0.01" value="{{ old('work_annual_income', optional($work)->annual_income) }}">
                                    @error('work_annual_income')<span class="text-danger">{{ $message }}</span>@enderror
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-3 control-label">Bank</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="work_bank_name" value="{{ old('work_bank_name', optional($work)->bank_name) }}">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-3 control-label">Bank Sort Code</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="work_bank_sort_code" value="{{ old('work_bank_sort_code', optional($work)->bank_sort_code) }}">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-3 control-label">Bank Account Number</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="work_bank_account_number" value="{{ old('work_bank_account_number', optional($work)->bank_account_number) }}">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-3 control-label">TIN</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="work_tin" value="{{ old('work_tin', optional($work)->tin) }}">
                                </div>
                            </div>

                            <div class="tab-nav-buttons">
                                <button type="button" class="btn btn-default btn-prev" data-prev="tab-nok">&laquo; Previous</button>
                                <button type="submit" class="btn btn-success pull-right submit-button" style="margin-right:5px"><i class="fa fa-save"></i> Save</button>
                                <button type="button" class="btn btn-primary pull-right btn-next" data-next="tab-utility">Next &raquo;</button>
                            </div>
                        </div>

                        {{-- ===================== TAB 6: DOCUMENTS & KYC ===================== --}}
                        <div class="tab-pane" id="tab-utility">
                            <div class="panel panel-default">
                                <div class="panel-body bg-gray text-bold">Documents</div>
                            </div>

                            {{-- Passport Photo --}}
                            <div class="form-group">
                                <label class="col-sm-3 control-label">Passport Photo</label>
                                <div class="col-sm-9">
                                    @php $oldPassport = old('passport_photo', optional($borrower)->passport_photo); @endphp
                                    @if($oldPassport)
                                    <div class="mb-2">
                                        <img src="{{ app(\App\Services\FileUploadService::class)->displayUrl($oldPassport) }}" alt="Passport Photo" style="max-width:120px;max-height:120px;" class="img-thumbnail">
                                    </div>
                                    @endif
                                    <input type="hidden" name="passport_photo" id="passportPhotoPath" value="{{ $oldPassport }}">
                                    @include('partials.uploader_single', ['name' => 'passport_photo', 'description' => 'Select passport photo'])
                                </div>
                            </div>

                            {{-- Signature --}}
                            <div class="form-group">
                                <label class="col-sm-3 control-label">Signature</label>
                                <div class="col-sm-9">
                                    @php $oldSign = old('borrower_sign', optional($borrower)->sign); @endphp
                                    @if($oldSign)
                                    <div class="mb-2">
                                        <img src="{{ app(\App\Services\FileUploadService::class)->displayUrl($oldSign) }}" alt="Signature" style="max-width:200px;max-height:80px;" class="img-thumbnail">
                                    </div>
                                    @endif
                                    <input type="hidden" name="borrower_sign" id="signPath" value="{{ $oldSign }}">
                                    @include('partials.uploader_single', ['name' => 'borrower_sign', 'description' => 'Select signature image'])
                                </div>
                            </div>

                            <div class="panel panel-default" style="margin-top:15px">
                                <div class="panel-body bg-gray text-bold">Utility Bill Information</div>
                            </div>

                            @php
                            $utilityDesc = $existingUtilityBill
                                ? json_decode(optional($existingUtilityBill)->description ?? '{}', true)
                                : [];
                            @endphp

                            <div class="form-group">
                                <label class="col-sm-3 control-label">Name on Utility Bill</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="utility_bill_name"
                                        value="{{ old('utility_bill_name', $utilityDesc['name'] ?? '') }}">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-3 control-label">Address on Utility Bill</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="utility_bill_address"
                                        value="{{ old('utility_bill_address', $utilityDesc['address'] ?? '') }}">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-3 control-label">Date on Utility Bill</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control date-select" name="utility_bill_date" placeholder="yyyy-mm-dd"
                                        value="{{ old('utility_bill_date', $utilityDesc['date'] ?? '') }}">
                                    @error('utility_bill_date')<span class="text-danger">{{ $message }}</span>@enderror
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-3 control-label">Utility Bill Document</label>
                                <div class="col-sm-9">
                                    @php $oldUtilityFile = old('utility_bill_file', optional($existingUtilityBill)->file_path); @endphp
                                    @if($oldUtilityFile)
                                    <p class="text-success"><i class="fa fa-file"></i> Document already uploaded: {{ optional($existingUtilityBill)->filename ?? basename($oldUtilityFile) }}</p>
                                    @endif
                                    <input type="hidden" name="utility_bill_file" id="utilityBillFilePath" value="{{ $oldUtilityFile }}">
                                    <input type="hidden" name="utility_bill_filename" id="utilityBillFileName" value="{{ optional($existingUtilityBill)->filename ?? '' }}">
                                    @include('partials.uploader_single', ['name' => 'utility_bill_file', 'description' => 'Select utility bill document'])
                                </div>
                            </div>

                            <div class="tab-nav-buttons">
                                <button type="button" class="btn btn-default btn-prev" data-prev="tab-work">&laquo; Previous</button>
                                <button type="submit" class="btn btn-success pull-right submit-button" style="margin-right:5px"><i class="fa fa-save"></i> Save</button>
                                <button type="button" class="btn btn-primary pull-right btn-next" data-next="tab-foreign">Next &raquo;</button>
                            </div>
                        </div>

                        {{-- ===================== TAB 7: FOREIGN NATIONAL / PEP ===================== --}}
                        <div class="tab-pane" id="tab-foreign">
                            <div class="panel panel-default">
                                <div class="panel-body bg-gray text-bold">For Foreign Nationals &amp; Politically Exposed Persons</div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">Resident Permit Number</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="resident_permit_number" value="{{ old('resident_permit_number', optional($borrower)->resident_permit_number) }}">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-3 control-label">Permit Issue Date</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control date-select" name="permit_issue_date" placeholder="yyyy-mm-dd" value="{{ old('permit_issue_date', optional($borrower)->permit_issue_date) }}">
                                    @error('permit_issue_date')<span class="text-danger">{{ $message }}</span>@enderror
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-3 control-label">Permit Expiry Date</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control date-select" name="permit_expiry_date" placeholder="yyyy-mm-dd" value="{{ old('permit_expiry_date', optional($borrower)->permit_expiry_date) }}">
                                    @error('permit_expiry_date')<span class="text-danger">{{ $message }}</span>@enderror
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-3 control-label">Is Customer Politically Exposed?</label>
                                <div class="col-sm-9" style="padding-top:7px">
                                    <label class="radio-inline">
                                        <input type="radio" name="is_politically_exposed" value="1"
                                            {{ old('is_politically_exposed', optional($borrower)->is_politically_exposed ? '1' : '0') == '1' ? 'checked' : '' }}> Yes
                                    </label>
                                    <label class="radio-inline">
                                        <input type="radio" name="is_politically_exposed" value="0"
                                            {{ old('is_politically_exposed', optional($borrower)->is_politically_exposed ? '1' : '0') != '1' ? 'checked' : '' }}> No
                                    </label>
                                </div>
                            </div>

                            <div class="panel panel-default" style="margin-top:15px">
                                <div class="panel-body bg-gray text-bold">Account Setup</div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">Account Officer</label>
                                <div class="col-sm-9">
                                    <select class="form-control" name="loan_officer">
                                        <option value="">-- Select --</option>
                                        @foreach($loan_officers as $officer)
                                        <option value="{{ $officer->id }}" {{ old('loan_officer', optional($borrower)->loan_officer_id) == $officer->id ? 'selected' : '' }}>
                                            {{ $officer->first_name }} {{ $officer->last_name }}
                                        </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            @if($customFields->isNotEmpty())
                            <div class="panel panel-default" style="margin-top:15px">
                                <div class="panel-body bg-gray text-bold">Custom Fields</div>
                            </div>
                            @foreach($customFields as $key => $field)
                            @php
                            $fieldValue = old('custom_fields.'.$field->id)
                                ?? optional(optional($borrower)->customValues[$key] ?? null)->value;
                            @endphp
                            <div class="form-group">
                                <label class="col-sm-3 control-label">{{ $field->field_name }}</label>
                                <div class="col-sm-9">
                                    @if($field->data_type == 'Text Field')
                                    <input type="text" class="form-control" name="custom_fields[{{ $field->id }}]" value="{{ $fieldValue }}">
                                    @elseif($field->data_type == 'Number Field')
                                    <input type="number" class="form-control" name="custom_fields[{{ $field->id }}]" value="{{ $fieldValue }}" step="any">
                                    @elseif($field->data_type == 'Date Field')
                                    <input type="text" class="form-control date-select" name="custom_fields[{{ $field->id }}]" value="{{ $fieldValue }}">
                                    @elseif($field->data_type == 'Dropdown Box' && !empty($field->data_options))
                                    @php
                                    $opts = preg_split('/\r\n|\r|\n/', stripcslashes(trim($field->data_options, " \t\n\r\0\x0B\"")));
                                    @endphp
                                    <select class="form-control" name="custom_fields[{{ $field->id }}]">
                                        <option value="">-- Select --</option>
                                        @foreach($opts as $opt)
                                        <option value="{{ trim($opt) }}" {{ $fieldValue == trim($opt) ? 'selected' : '' }}>{{ trim($opt) }}</option>
                                        @endforeach
                                    </select>
                                    @elseif($field->data_type == 'Checkbox')
                                    <div class="checkbox">
                                        <label>
                                            <input type="checkbox" name="custom_fields[{{ $field->id }}]" value="1" {{ $fieldValue == '1' ? 'checked' : '' }}>
                                            {{ $field->field_name }}
                                        </label>
                                    </div>
                                    @endif
                                </div>
                            </div>
                            @endforeach
                            @endif

                            <div class="tab-nav-buttons" style="margin-top:20px">
                                <button type="button" class="btn btn-default btn-prev" data-prev="tab-utility">&laquo; Previous</button>
                                <button type="submit" class="btn btn-success pull-right submit-button">
                                    <i class="fa fa-save"></i> {{ $borrower ? 'Update Borrower' : 'Save Borrower' }}
                                </button>
                            </div>

                        </div>

                        {{-- ===================== TAB 8: BUSINESS ===================== --}}
                        @if($borrower)
                        <div class="tab-pane" id="tab-business">
                            <div class="panel panel-default">
                                <div class="panel-heading">Link to a Business</div>
                                <div class="panel-body">

                                    @if($borrowerBusiness)
                                    <div class="alert alert-success">
                                        Currently linked as owner of
                                        <strong>#{{ $borrowerBusiness->id }} — {{ $borrowerBusiness->business_name }}</strong>.
                                        <a href="{{ route('businesses.savings', base64_encode($borrowerBusiness->id)) }}" class="alert-link">
                                            Manage its savings account &raquo;
                                        </a>
                                        &nbsp;|&nbsp;
                                        <a href="{{ route('businesses.terminals', base64_encode($borrowerBusiness->id)) }}" class="alert-link">
                                            Manage its terminals &raquo;
                                        </a>
                                    </div>
                                    @else
                                    <div class="alert alert-warning">
                                        This borrower is not linked to a business yet.
                                    </div>
                                    @endif

                                    @if($businesses && $businesses->isEmpty())
                                    <p class="text-muted">No businesses exist for this company yet.</p>
                                    @else
                                    <div class="form-group">
                                        <label class="col-sm-2 control-label">Business</label>
                                        <div class="col-sm-6">
                                            <select name="business_id" class="form-control select-2">
                                                <option value="">-- Select a business --</option>
                                                @foreach($businesses as $biz)
                                                <option value="{{ $biz->id }}" {{ optional($borrowerBusiness)->id == $biz->id ? 'selected' : '' }}>
                                                    #{{ $biz->id }} — {{ $biz->business_name }}
                                                    @if($biz->borrower_id && $biz->borrower_id != $borrower->id) (already owned) @endif
                                                </option>
                                                @endforeach
                                            </select>
                                            <p class="help-block">
                                                Picking a business already owned by another borrower will be refused —
                                                ownership can't be reassigned from this page.
                                            </p>
                                        </div>
                                    </div>

                                    @if($unlinkedTerminals && $unlinkedTerminals->isNotEmpty())
                                    <div class="form-group">
                                        <label class="col-sm-2 control-label">Attach terminals</label>
                                        <div class="col-sm-6">
                                            @foreach($unlinkedTerminals as $terminal)
                                            <div class="checkbox">
                                                <label>
                                                    <input type="checkbox" name="terminal_ids[]" value="{{ $terminal->id }}">
                                                    {{ $terminal->serial_no }}{{ $terminal->terminal_id ? ' - ' . $terminal->terminal_id : '' }}
                                                </label>
                                            </div>
                                            @endforeach
                                            <p class="help-block">Only this borrower's terminals not already linked to a business are listed.</p>
                                        </div>
                                    </div>
                                    @endif

                                    <div class="form-group">
                                        <div class="col-sm-offset-2 col-sm-6">
                                            <button type="submit" class="btn btn-success"
                                                    formaction="{{ route('borrowers.link-business', $borrower->id) }}"
                                                    formmethod="post" formnovalidate>
                                                <i class="fa fa-link"></i> Link Business
                                            </button>
                                            @if($borrowerBusiness)
                                            <button type="submit" class="btn btn-default"
                                                    formaction="{{ route('borrowers.unlink-business', $borrower->id) }}"
                                                    formmethod="post" formnovalidate
                                                    onclick="return confirm('Unlink this borrower from business #{{ $borrowerBusiness->id }}? Its savings account / terminal links are left as-is.');">
                                                <i class="fa fa-unlink"></i> Unlink Business
                                            </button>
                                            <p class="help-block">Unlink uses the "Business" dropdown above — leave it on the currently linked business to unlink it.</p>
                                            @endif
                                        </div>
                                    </div>
                                    @endif

                                </div>
                            </div>

                            <div class="tab-nav-buttons" style="margin-top:20px">
                                <button type="button" class="btn btn-default btn-prev" data-prev="tab-foreign">&laquo; Previous</button>
                            </div>
                        </div>
                        @endif

                    </div>{{-- /tab-content --}}

                </form>
            </div>
        </div>

        <script>$("#pre_loader").hide();</script>
    </section>
</div>
@endsection

@push('script')
<script src="/plugins/select2/select2.full.min.js"></script>
<script src="/include/js/confirm_dialog1.js"></script>
<script>
/* PHP → JS data bridge (Blade-only block, no logic here) */
window.AddBorrowerConfig = {
    savedBorrowerState: @json(old('borrower_state', optional($borrower)->state ?? '')),
    savedBorrowerLga:   @json(old('borrower_lga',   optional($borrower)->lga ?? '')),
    savedWorkState:     @json(old('work_employer_state', optional($existingWorkInfo)->employer_state ?? '')),
    savedWorkLga:       @json(old('work_employer_lga',   optional($existingWorkInfo)->employer_lga ?? '')),
    hasErrors:          {{ $errors->any() ? 'true' : 'false' }},
    errorFields:        @json(array_keys($errors->toArray()))
};
</script>
<script>
$(function () {

    var cfg = window.AddBorrowerConfig;

    // ── Populate state dropdowns from states.json ────────────────────────────
    function populateStates(selectId, savedState, lgaSelectId, savedLga) {
        var $sel = $('#' + selectId);
        $.getJSON('/countries', function(countries) {
            var nigeriaId = null;
            $.each(countries, function(i, c) {
                if (c.name === 'Nigeria') nigeriaId = c.id;
            });
            if (!nigeriaId) return;
            $.get('/states/' + nigeriaId, function(states) {
                $.each(states, function(i, s) {
                    $sel.append('<option value="' + s.name + '">' + s.name + '</option>');
                });
                if (savedState) {
                    var matched = selectSaved($sel, savedState);
                    loadLgas(lgaSelectId, matched, savedLga);
                }
            });
        });
    }

    function loadLgas(lgaSelectId, stateName, savedLga) {
        var $lga = $('#' + lgaSelectId);
        $lga.html('<option value="">-- Select LGA --</option>');
        if (!stateName) return;
        $.get('/lgas/' + encodeURIComponent(stateName), function(lgas) {
            $.each(lgas, function(i, l) {
                $lga.append('<option value="' + l + '">' + l + '</option>');
            });
            if (savedLga) selectSaved($lga, savedLga);
        });
    }

    // Select a stored value even when its case/spacing differs from the list
    // ("LAGOS", "Lagos State"); if it is not in the list at all, keep it as an
    // option so a saved value is never silently dropped from the form.
    function selectSaved($sel, saved) {
        var norm = function (v) { return String(v).toLowerCase().replace(/\s+state$/, '').replace(/[^a-z0-9]/g, ''); };
        var target = norm(saved), found = null;
        $sel.find('option').each(function () {
            if (this.value && norm(this.value) === target) { found = this.value; return false; }
        });
        if (found === null) {
            found = saved;
            $sel.append($('<option>').val(found).text(found));
        }
        $sel.val(found);
        return found;
    }

    populateStates('borrowerStateSelect', cfg.savedBorrowerState, 'borrowerLgaSelect', cfg.savedBorrowerLga);
    populateStates('workStateSelect',     cfg.savedWorkState,     'workLgaSelect',     cfg.savedWorkLga);

    $('#borrowerStateSelect').on('change', function() {
        loadLgas('borrowerLgaSelect', $(this).val(), '');
    });
    $('#workStateSelect').on('change', function() {
        loadLgas('workLgaSelect', $(this).val(), '');
    });

    // ── Tab navigation ───────────────────────────────────────────────────────
    function showTab(tabId) {
        $('#borrowerTabs a[href="#' + tabId + '"]').tab('show');
        $('html, body').animate({ scrollTop: 0 }, 200);
    }
    $('.btn-next').on('click', function() { showTab($(this).data('next')); });
    $('.btn-prev').on('click', function() { showTab($(this).data('prev')); });

    // Re-open the tab that has errors on page reload
    if (cfg.hasErrors) {
        var tabsWithErrors = {
            'tab-general':  ['borrower_firstname','borrower_lastname','borrower_address','borrower_email'],
            'tab-personal': ['borrower_dob','date_id_issued','id_expiry_date'],
            'tab-work':     ['work_annual_income'],
            'tab-utility':  ['utility_bill_date'],
            'tab-foreign':  ['permit_issue_date','permit_expiry_date'],
        };
        $.each(tabsWithErrors, function(tabId, fields) {
            $.each(fields, function(i, f) {
                if (cfg.errorFields.indexOf(f) !== -1) {
                    showTab(tabId);
                    return false;
                }
            });
        });
    }

    // ── Phone validation ─────────────────────────────────────────────────────
    $('#inputBorrowerMobile').on('input', function() {
        var v = this.value, err = document.getElementById('phoneError');
        err.textContent = '';
        if (v.length > 0 && v.length !== 11) { err.textContent = 'Must be exactly 11 digits.'; return; }
        if (v.length === 11 && !['080','081','090','091','070'].includes(v.slice(0,3))) {
            err.textContent = 'Phone number prefix is not valid.';
        }
    });

    // ── Form submit guard ────────────────────────────────────────────────────
    $('#add_form').on('submit', function(e) {
        var fn = $.trim($('input[name=borrower_firstname]').val());
        var ad = $.trim($('input[name=borrower_address]').val());
        if (!fn || !ad) {
            $.alert({ title:'Validation', content:'<b>First Name</b> and <b>Address</b> are required.', type:'red' });
            showTab('tab-general');
            e.preventDefault(); return false;
        }
        $('.submit-button').prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Saving...');
    });

    // ── BVN Pull ─────────────────────────────────────────────────────────────
    $('#btnPullBvn').on('click', function() {
        var bvn = $.trim($('#bvnInput').val());
        if (bvn.length !== 11) {
            $('#bvnStatusMsg').html('<span class="text-danger">BVN must be 11 digits.</span>');
            return;
        }
        var $btn = $(this).prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Fetching...');
        $('#bvnStatusMsg').html('<span class="text-muted">Contacting QoreID...</span>');

        $.ajax({
            url: '/borrowers/add_borrower/verify-bvn',
            type: 'POST',
            data: {
                _token: $('input[name=_token]').val(),
                bvn: bvn,
                firstname: $('input[name=borrower_firstname]').val(),
                lastname:  $('input[name=borrower_lastname]').val(),
                middlename:$('input[name=borrower_middlename]').val(),
                dob:       $('input[name=borrower_dob]').val(),
                phone:     $('input[name=borrower_mobile]').val(),
            },
            success: function(res) {
                if (res.ok && res.response) {
                    var r = res.response;
                    // Try common QoreID BVN response paths
                    var bvnData = r.bvn || r.data || r.applicant || {};
                    $('#bvn_first_name').val(bvnData.firstName || bvnData.firstname || '');
                    $('#bvn_middle_name').val(bvnData.middleName || bvnData.middlename || '');
                    $('#bvn_last_name').val(bvnData.lastName || bvnData.lastname || '');
                    $('#bvn_phone').val(bvnData.phoneNumber1 || bvnData.phone || '');
                    $('#bvn_dob').val(bvnData.dateOfBirth || bvnData.dob || '');
                    $('#bvn_enrollment_bank').val(bvnData.enrollmentBank || '');
                    $('#bvn_enrollment_branch').val(bvnData.enrollmentBranch || '');
                    $('#bvn_registration_date').val(bvnData.registrationDate || '');
                    $('#bvn_requested_date').val(bvnData.requestDate || bvnData.requestedDate || '');
                    if (res.verification_id) $('#bvnVerificationId').val(res.verification_id);
                    $('#bvnStatusMsg').html('<span class="text-success"><i class="fa fa-check"></i> BVN verified successfully.</span>');
                } else {
                    $('#bvnStatusMsg').html('<span class="text-danger"><i class="fa fa-times"></i> ' + (res.message || 'Verification failed.') + '</span>');
                }
            },
            error: function(xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Error contacting verification service.';
                $('#bvnStatusMsg').html('<span class="text-danger">' + msg + '</span>');
            },
            complete: function() {
                $btn.prop('disabled', false).html('<i class="fa fa-cloud-download"></i> Pull from QoreID');
            }
        });
    });

    // ── Pull from BaaScore ───────────────────────────────────────────────────
    $('#btnPullBaas').on('click', function() {
        var $btn = $(this);
        var borrowerId = $btn.data('borrower-id');
        var email = $.trim($('input[name=borrower_email]').val());

        if (!email) {
            $('#baasStatusMsg').html('<span class="text-danger">Enter the customer\'s email first.</span>');
            return;
        }

        $.confirm({
            title: 'Pull from BaaScore',
            content: 'This replaces the form fields below with the customer\'s data from BaaScore. Anything you\'ve typed will be overwritten. Continue?',
            type: 'orange',
            buttons: {
                confirm: { text: 'Pull', btnClass: 'btn-info', action: function() { doBaasPull($btn, borrowerId, email); } },
                cancel: { text: 'Cancel' }
            }
        });
    });

    function doBaasPull($btn, borrowerId, email) {
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Fetching...');
        $('#baasStatusMsg').html('<span class="text-muted">Contacting BaaScore...</span>');
        $('#baasDocsBox').empty();

        $.ajax({
            url: '/borrowers/add_borrower/pull-baas-profile',
            type: 'POST',
            data: { _token: $('input[name=_token]').val(), borrower_id: borrowerId, email: email },
            success: function(res) {
                if (!res.ok || !res.customer) {
                    $('#baasStatusMsg').html('<span class="text-danger"><i class="fa fa-times"></i> ' + (res.message || 'Nothing returned.') + '</span>');
                    return;
                }
                applyBaasCustomer(res.customer);
                $('#baasStatusMsg').html('<span class="text-success"><i class="fa fa-check"></i> Pulled from BaaScore. Review every tab, then Save.</span>');
            },
            error: function(xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Error contacting BaaScore.';
                $('#baasStatusMsg').html('<span class="text-danger">' + msg + '</span>');
            },
            complete: function() {
                $btn.prop('disabled', false).html('<i class="fa fa-cloud-download"></i> Pull from BaaScore');
            }
        });
    }

    function applyBaasCustomer(c) {
        // Only overwrite when BaaScore actually has a value (never blank a field out).
        function set(name, val) { if (val) $('[name="' + name + '"]').val(val).trigger('change'); }

        set('borrower_firstname',  c.first_name);
        set('borrower_middlename', c.middle_name);
        set('borrower_lastname',   c.last_name);
        set('borrower_gender',     c.gender);
        set('borrower_email',      c.email);
        set('borrower_mobile',     c.phone);
        set('borrower_address',    c.address);
        set('borrower_nin',        c.nin);
        set('borrower_bvn',        c.bvn);
        set('borrower_dob',        c.dob);
        set('id_type',             c.id_type);
        set('id_value',            c.id_value);

        // State → LGA: set the state, then load its LGA list and select the pulled LGA.
        if (c.state) {
            $('#borrowerStateSelect').val(c.state);
            if (typeof loadLgas === 'function') {
                loadLgas('borrowerLgaSelect', c.state, c.lga || '');
            }
        } else if (c.lga) {
            $('#borrowerLgaSelect').append('<option value="' + c.lga + '">' + c.lga + '</option>').val(c.lga);
        }

        // Next of kin
        var n = c.next_of_kin || {};
        set('nok_first_name',   n.first_name);
        set('nok_last_name',    n.last_name);
        set('nok_relationship', n.relationship);
        set('nok_phone',        n.phone);
        set('nok_email',        n.email);
        set('nok_address',      n.address);

        // Documents + profile photo — presigned URLs, shown as links only (they expire;
        // not stored). Admin uploads locally on the Documents tab if needed.
        var parts = [];
        if (c.profile_picture_url) {
            parts.push('<a href="' + c.profile_picture_url + '" target="_blank" rel="noopener">'
                + '<img src="' + c.profile_picture_url + '" alt="Photo" style="height:60px;border:1px solid #ccc;vertical-align:middle"></a>');
        }
        (c.documents || []).forEach(function(d) {
            parts.push('<a href="' + d.url + '" target="_blank" rel="noopener"><i class="fa fa-file"></i> '
                + d.type + (d.status ? ' (' + d.status + ')' : '') + '</a>');
        });
        if (parts.length) {
            $('#baasDocsBox').html('<strong>BaaScore documents:</strong> ' + parts.join(' &nbsp;|&nbsp; '));
        }
    }

    // ── Date pickers ─────────────────────────────────────────────────────────
    $('.date-select, #inputBorrowerDob').datepick({
        dateFormat: 'yyyy-mm-dd',
        showTrigger: '#calImg',
        yearRange: 'c-80:c+20',
        maxDate: new Date(),
    });

    // ── Numeric inputs ────────────────────────────────────────────────────────
    $(".positive-integer").numeric({ decimal: false, negative: false });

    // ── Nationality change: show/hide Foreign tab badge ───────────────────────
    $('#nationalityField').on('input', function() {
        var val = $(this).val().toLowerCase();
        var isForeign = val !== '' && val !== 'nigerian' && val !== 'nigeria';
        var $tab = $('#borrowerTabs a[href="#tab-foreign"]');
        if (isForeign) {
            $tab.html('8. Foreign / PEP <span class="badge" style="background:#e67e22">!</span>');
        } else {
            $tab.text('8. Foreign / PEP');
        }
    });

});
</script>
@endpush
