<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RExBank Merchant Onboarding | Become a Payment Agent Today</title>
    <meta name="description"
        content="Join RExBank as a merchant agent. Complete our quick onboarding form to start accepting payments, growing your business, and earning commissions.">

    <!-- Canonical URL -->
    <link rel="canonical" href="https://rexmfbank.com/index.html" />

    <!-- Open Graph / Social Media Meta Tags -->
    <meta property="og:title" content="RExBank Merchant Onboarding | Become a Payment Agent Today">
    <meta property="og:description"
        content="Join RExBank's merchant network. Complete our onboarding form to start accepting payments and growing your business.">
    <meta property="og:url" content="https://rexmfbank.com/index.html">
    <meta property="og:type" content="website">
    <meta property="og:image" content="https://rexmfbank.com/assets/images/logo.png">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:site_name" content="REx Microfinance Bank">

    <!-- Twitter Card Meta Tags -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="RExBank Merchant Onboarding | Become a Payment Agent Today">
    <meta name="twitter:description"
        content="Join RExBank as a merchant agent. Complete our quick onboarding form to start accepting payments and earning commissions.">
    <meta name="twitter:image" content="https://rexmfbank.com/assets/images/logo.png">

    <!-- Favicon -->
    <link rel="icon" href="https://rexmfbank.com/assets/images/logo.png" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>

<body>

    <style>
        .container,
        .container-lg,
        .container-md,
        .container-sm,
        .container-xl,
        .container-xxl {
            max-width: 760px !important;
        }
    </style>
    <div class="container mt-5">
        <div class="">
            <div class="card-header">
                <h4 class="text-center">RexBank Merchant Onboarding Form</h4>
            </div>
            <div class="">
                <div id="wizard">

                    <!-- Display Success or Error Messages -->
                    @if (session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif

                    <!-- Display Success or Error Messages -->
                    @if (session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif

                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif


                    <!-- Step 1 -->
                    <!-- Step 1: Personal Details -->
                    <!-- Bootstrap 5 CSS -->
                    <link rel="stylesheet"
                        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">

                    <div class="step {{ $page != 'step1' ? 'd-none' : '' }}" id="step1">
                        <div class="container mt-4">
                            <div class="card shadow-lg border-0">
                                <div class="card-header bg-primary text-white text-center">
                                    <h4 class="mb-0">Merchant Details</h4>
                                </div>
                                <div class="card-body">
                                    <form
                                        action="{{ isset($business) ? url('/wizard/step1/' . base64_encode($business->id)) : url('/wizard/step1') }}"
                                        method="POST" id="formStep1" enctype="multipart/form-data">
                                        @csrf
                                        <input type="hidden" name="application_id" value="{{ $business->id ?? '' }}">

                                        {{-- First/Last Name --}}
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-floating mb-3">
                                                    <input maxlength="50" type="text" name="firstname"
                                                        class="form-control" id="firstname" placeholder="First Name"
                                                        value="{{ old('firstname', $borrower->first_name ?? '') }}"
                                                        required>
                                                    <label for="firstname"><i class="bi bi-person"></i> First
                                                        Name</label>
                                                    <span class="text-danger">{{ $errors->first('firstname') }}</span>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-floating mb-3">
                                                    <input maxlength="50" type="text" name="lastname"
                                                        class="form-control" id="lastname" placeholder="Last Name"
                                                        value="{{ old('lastname', $borrower->last_name ?? '') }}"
                                                        required>
                                                    <label for="lastname"><i class="bi bi-person"></i> Last Name</label>
                                                    <span class="text-danger">{{ $errors->first('lastname') }}</span>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- Phone / Email --}}
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-floating mb-3">
                                                    <input maxlength="11" type="text" name="phone"
                                                        class="form-control" id="phone" placeholder="Phone"
                                                        value="{{ old('phone', $borrower->phone ?? '') }}" required>
                                                    <label for="phone"><i class="bi bi-telephone"></i> Phone</label>
                                                    <span class="text-danger">{{ $errors->first('phone') }}</span>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-floating mb-3">
                                                    <input maxlength="50" type="email" name="email"
                                                        class="form-control" id="email" placeholder="Email"
                                                        value="{{ old('email', $borrower->email ?? '') }}" required>
                                                    <label for="email"><i class="bi bi-envelope"></i> Email</label>
                                                    <span class="text-danger">{{ $errors->first('email') }}</span>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- <div class="row">
                                            <div class="col-md-12">
                                                <div class="form-floating mb-3">
                                                    <input maxlength="100" type="text" name="serial_number"
                                                        class="form-control" id="serial_number"
                                                        placeholder="Serial Number"
                                                        value="{{ old('serial_number', $business->serial_number ?? '') }}"
                                                        required>
                                                    <label for="serial_number"><i class="bi bi-upc"></i> Serial
                                                        Number</label>
                                                    <span
                                                        class="text-danger">{{ $errors->first('serial_number') }}</span>
                                                </div>
                                            </div>
                                        </div> --}}

                                        {{-- Gender / DOB --}}
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-floating mb-3">
                                                    <select name="gender" class="form-select" id="gender"
                                                        required>
                                                        <option value="">Select Gender</option>
                                                        <option value="Male"
                                                            {{ old('gender', $borrower->gender ?? '') == 'Male' ? 'selected' : '' }}>
                                                            Male</option>
                                                        <option value="Female"
                                                            {{ old('gender', $borrower->gender ?? '') == 'Female' ? 'selected' : '' }}>
                                                            Female</option>
                                                    </select>
                                                    <label for="gender"><i class="bi bi-gender-ambiguous"></i>
                                                        Gender</label>
                                                    <span class="text-danger">{{ $errors->first('gender') }}</span>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-floating mb-3">
                                                    <input type="date" name="dob" class="form-control"
                                                        id="dob" value="{{ old('dob', $borrower->dob ?? '') }}"
                                                        max="{{ now()->subYears(18)->format('Y-m-d') }}" required>
                                                    <label for="dob"><i class="bi bi-calendar"></i> Date of
                                                        Birth</label>
                                                    <span class="text-danger">{{ $errors->first('dob') }}</span>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- BVN / NIN --}}
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-floating mb-3">
                                                    <input maxlength="11" type="text" name="bvn"
                                                        class="form-control numbers-only" id="bvn"
                                                        placeholder="BVN"
                                                        value="{{ old('bvn', $borrower->bvn ?? '') }}" required>
                                                    <label for="bvn"><i class="bi bi-credit-card"></i>
                                                        BVN</label>
                                                    <span class="text-danger">{{ $errors->first('bvn') }}</span>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-floating mb-3">
                                                    <input maxlength="11" type="text" name="nin"
                                                        class="form-control numbers-only" id="nin"
                                                        placeholder="NIN"
                                                        value="{{ old('nin', $borrower->nin ?? '') }}" required>
                                                    <label for="nin"><i class="bi bi-person-badge"></i>
                                                        NIN</label>
                                                    <span class="text-danger">{{ $errors->first('nin') }}</span>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- Passport / NIN Slip / Signature --}}
                                        <div class="row">
                                            <div class="col-md-4">
                                                <div class="form-floating mb-3">
                                                    <input type="file" name="passport_photo" class="form-control"
                                                        id="passport_photo" accept="image/*">
                                                    <label for="passport_photo"><i class="bi bi-image"></i> Passport
                                                        Photograph</label>
                                                    @if (isset($borrower->passport_photo))
                                                        <small>Current:<a
                                                                href="{{ app(\App\Services\FileUploadService::class)->displayUrl($borrower->passport_photo) }}">View</a></small>
                                                    @endif
                                                    <span
                                                        class="text-danger">{{ $errors->first('passport_photo') }}</span>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-floating mb-3">
                                                    <input type="file" name="nin_slip_image" class="form-control"
                                                        id="nin_slip_image" accept="image/*">
                                                    <label for="nin_slip_image"><i
                                                            class="bi bi-file-earmark-image"></i> NIN Slip
                                                        Image</label>
                                                    @if (isset($borrower->nin_slip_image))
                                                        <small>Current: <a
                                                                href="{{ app(\App\Services\FileUploadService::class)->displayUrl($borrower->nin_slip_image) }}">View</a></small>
                                                    @endif
                                                    <span
                                                        class="text-danger">{{ $errors->first('nin_slip_image') }}</span>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-floating mb-3">
                                                    <input type="file" name="sign" class="form-control"
                                                        id="sign" accept="image/*">
                                                    <label for="sign"><i class="bi bi-file-earmark-image"></i>
                                                        Signature</label>
                                                    @if (isset($borrower->sign))
                                                        <small>Current: <a
                                                                href="{{ app(\App\Services\FileUploadService::class)->displayUrl($borrower->sign) }}">View</a></small>
                                                    @endif
                                                    <span class="text-danger">{{ $errors->first('sign') }}</span>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- Residential Address / State / LGA --}}
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-floating mb-3">
                                                    <input type="text" name="residential_address"
                                                        class="form-control" id="residential_address"
                                                        placeholder="Residential Address"
                                                        value="{{ old('residential_address', $borrower->address ?? '') }}"
                                                        required>
                                                    <label for="residential_address"><i class="bi bi-house"></i>
                                                        Residential Address</label>
                                                    <span class="text-danger">{{ $errors->first('address') }}</span>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="form-floating mb-3">
                                                    <select name="state" id="state" class="form-select"
                                                        required>
                                                        <option value="">Select State</option>
                                                        @foreach ($states as $state)
                                                            <option value="{{ $state['alias'] }}"
                                                                {{ old('state', $borrower->state ?? '') == $state['alias'] ? 'selected' : '' }}>
                                                                {{ $state['state'] }}</option>
                                                        @endforeach
                                                    </select>
                                                    <label for="state"><i class="bi bi-geo-alt"></i> State</label>
                                                    <span class="text-danger">{{ $errors->first('state') }}</span>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="form-floating mb-3">
                                                    <select name="lga" id="lga" class="form-select"
                                                        required>
                                                        <option value="">
                                                            {{ old('lga', $borrower->city ?? 'Select LGA') }}</option>
                                                    </select>
                                                    <label for="lga"><i class="bi bi-map"></i> LGA</label>
                                                    <span class="text-danger">{{ $errors->first('lga') }}</span>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- Populate LGAs --}}
                                        <script>
                                            document.addEventListener('input', function(e) {
                                                if (e.target.classList.contains('numbers-only')) {
                                                    e.target.value = e.target.value.replace(/\D/g, '');
                                                }
                                            });
                                        </script>

                                        <script>
                                            const statesData = @json($states);
                                            const oldState = "{{ old('state', $borrower->state ?? '') }}";
                                            const oldLga = "{{ old('lga', $borrower->city ?? '') }}";

                                            document.addEventListener('DOMContentLoaded', function() {
                                                const stateSelect = document.getElementById('state');
                                                const lgaSelect = document.getElementById('lga');

                                                function populateLgas(selectedAlias) {
                                                    lgaSelect.innerHTML = '<option value="">Select LGA</option>';
                                                    const state = statesData.find(s => s.alias === selectedAlias);
                                                    if (state) {
                                                        state.lgas.forEach(lga => {
                                                            const option = document.createElement('option');
                                                            option.value = lga;
                                                            option.text = lga;
                                                            if (lga === oldLga) option.selected = true;
                                                            lgaSelect.appendChild(option);
                                                        });
                                                    }
                                                }

                                                if (oldState) populateLgas(oldState);

                                                stateSelect.addEventListener('change', function() {
                                                    populateLgas(this.value);
                                                });
                                            });
                                        </script>

                                        <hr class="my-4">

                                        <h5 class="mb-3"><i class="bi bi-people"></i> Next of Kin Information</h5>

                                        {{-- Next of Kin Fields --}}
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-floating mb-3">
                                                    <input type="text" name="nok_first_name" class="form-control"
                                                        placeholder="First Name"
                                                        value="{{ old('nok_first_name', $nextOfKin->first_name ?? '') }}"
                                                        required>
                                                    <label>First Name</label>
                                                    <span
                                                        class="text-danger">{{ $errors->first('nok_first_name') }}</span>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-floating mb-3">
                                                    <input type="text" name="nok_last_name" class="form-control"
                                                        placeholder="Last Name"
                                                        value="{{ old('nok_last_name', $nextOfKin->last_name ?? '') }}"
                                                        required>
                                                    <label>Last Name</label>
                                                    <span
                                                        class="text-danger">{{ $errors->first('nok_last_name') }}</span>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-floating mb-3">
                                                    <select name="nok_relationship" class="form-select" required>
                                                        @php
                                                            $relationships = [
                                                                'Father',
                                                                'Mother',
                                                                'Brother',
                                                                'Sister',
                                                                'Husband',
                                                                'Wife',
                                                                'Son',
                                                                'Daughter',
                                                                'Uncle',
                                                                'Aunt',
                                                                'Cousin',
                                                                'Nephew',
                                                                'Niece',
                                                                'Friend',
                                                                'Guardian',
                                                            ];
                                                        @endphp

                                                        <option value="">Select Relationship</option>

                                                        @foreach ($relationships as $rel)
                                                            <option value="{{ $rel }}"
                                                                {{ old('nok_relationship', $nextOfKin->relationship ?? '') == $rel ? 'selected' : '' }}>
                                                                {{ $rel }}
                                                            </option>
                                                        @endforeach
                                                    </select>

                                                    <label>Relationship</label>

                                                    <span
                                                        class="text-danger">{{ $errors->first('nok_relationship') }}</span>
                                                </div>

                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-floating mb-3">
                                                    <input type="text" name="nok_phone"
                                                        class="form-control numbers-only" placeholder="Phone Number"
                                                        maxlength="11" minlength="11" inputmode="numeric"
                                                        pattern="\d{11}"
                                                        value="{{ old('nok_phone', $nextOfKin->phone ?? '') }}"
                                                        required>
                                                    <label>Phone Number</label>
                                                    <span class="text-danger">{{ $errors->first('nok_phone') }}</span>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-floating mb-3">
                                                    <input type="date" name="nok_dob" class="form-control"
                                                        value="{{ old('nok_dob', $nextOfKin->dob ?? '') }}"
                                                        max="{{ now()->subYears(18)->format('Y-m-d') }}" required>
                                                    <label>Date of Birth</label>
                                                    <span class="text-danger">{{ $errors->first('nok_dob') }}</span>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-floating mb-3">
                                                    <input type="email" name="nok_email" class="form-control"
                                                        placeholder="Email"
                                                        value="{{ old('nok_email', $nextOfKin->email ?? '') }}">
                                                    <label>Email</label>
                                                    <span class="text-danger">{{ $errors->first('nok_email') }}</span>
                                                </div>
                                            </div>
                                            <div class="col-md-12">
                                                <div class="form-floating mb-3">
                                                    <input type="text" name="nok_address" class="form-control"
                                                        placeholder="Email"
                                                        value="{{ old('nok_address', $nextOfKin->address ?? '') }}">
                                                    <label>Address</label>
                                                    <span
                                                        class="text-danger">{{ $errors->first('nok_address') }}</span>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="text-end">
                                            <button type="submit" class="btn btn-primary btn-lg">
                                                Next <i class="bi bi-arrow-right"></i>
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Bootstrap Icons -->
                    <link rel="stylesheet"
                        href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">



                    <!-- Step 2  Business Type -->
                    <div class="step {{ $page != 'step2' ? 'd-none' : '' }}" id="step2">
                        <div class="card shadow-sm border-0">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0">Business Type</h5>
                            </div>
                            <div class="card-body">
                                <form
                                    action="/wizard/step2/{{ isset($application) ? base64_encode($application->id) : '' }}"
                                    method="POST" id="formStep2Kyc" enctype="multipart/form-data">
                                    @csrf

                                    <div class="mb-3">
                                        <label class="fw-bold">Type of Business</label>
                                        <select name="business_type" class="form-control" id="businessType"
                                            onchange="toggleKYCFields()">
                                            <option value="">Select Business Type</option>
                                            @php
                                                $businessType = old('business_type', $application->business_type ?? '');
                                            @endphp
                                            <option value="Not Registered"
                                                {{ $businessType == 'Not Registered' ? 'selected' : '' }}>Not A
                                                Registered Business</option>
                                            <option value="Business Name"
                                                {{ $businessType == 'Business Name' ? 'selected' : '' }}>Business Name
                                                Registration</option>
                                            <option value="Limited Liability"
                                                {{ $businessType == 'Limited Liability' ? 'selected' : '' }}>Limited
                                                Liability Company</option>
                                            <option value="Cooperative"
                                                {{ $businessType == 'Cooperative' ? 'selected' : '' }}>Cooperative
                                                License</option>
                                        </select>
                                        <span class="text-danger">{{ $errors->first('business_type') }}</span>
                                    </div>

                                    <!-- KYC DOCUMENTS -->
                                    <div id="kycFields"
                                        style="display: none; padding:15px; border:1px solid #ddd; border-radius:5px; background:#f8f9fa;">
                                        <!-- Company/Business Name -->
                                        <div class="col-md-12 mb-3">
                                            <label class="form-label fw-bold">Company/Business Name</label>
                                            <input type="text" name="bis_name[name]" class="form-control"
                                                value="{{ old('bis_name.name', $application->business_name ?? '') }}"
                                                placeholder="Enter business name" required>
                                            <span class="text-danger">{{ $errors->first('bis_name.name') }}</span>
                                        </div>

                                        <!-- Not Registered -->
                                        <div id="notRegisteredDocs" class="kyc-group" style="display: none;">
                                            <div class="mb-3">
                                                <label class="fw-bold">Utility Bill</label>
                                                <input type="file" name="not_registered[utility_bill]"
                                                    class="form-control" accept="image/*,.pdf"
                                                    data-required-for="Not Registered">
                                                <span
                                                    class="text-danger">{{ $errors->first('not_registered.utility_bill') }}</span>
                                            </div>
                                        </div>

                                        <!-- Business Name -->
                                        <div id="businessNameDocs" class="kyc-group" style="display: none;">
                                            <div class="mb-3">
                                                <label class="form-label fw-bold">CAC Registration Number</label>
                                                <input type="text" name="bis_name[cac_regno]" class="form-control"
                                                    value="{{ old('bis_name.cac_regno', $application->cac_regno ?? '') }}"
                                                    placeholder="Enter CAC number">
                                                <span
                                                    class="text-danger">{{ $errors->first('bis_name.cac_regno') }}</span>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-bold">Date of Incorporation</label>
                                                <input type="date" name="bis_name[date_of_incorporation]"
                                                    class="form-control"
                                                    value="{{ old('bis_name.date_of_incorporation', $application->date_of_incorporation ?? '') }}"
                                                    max="{{ now()->toDateString() }}">
                                                <span
                                                    class="text-danger">{{ $errors->first('bis_name.date_of_incorporation') }}</span>
                                            </div>
                                            <div class="mb-3">
                                                <label class="fw-bold">CAC Certificate</label>
                                                <input type="file" name="bis_name[cac_cert]" class="form-control"
                                                    accept="image/*,.pdf" data-required-for="Business Name">
                                                <span
                                                    class="text-danger">{{ $errors->first('bis_name.cac_cert') }}</span>
                                            </div>
                                            <div class="mb-3">
                                                <label class="fw-bold">Application for Registration</label>
                                                <input type="file" name="bis_name[application_doc]"
                                                    class="form-control" accept="image/*,.pdf"
                                                    data-required-for="Business Name">
                                                <span
                                                    class="text-danger">{{ $errors->first('bis_name.application_doc') }}</span>
                                            </div>
                                            <div class="mb-3">
                                                <label class="fw-bold">Utility Bill</label>
                                                <input type="file" name="bis_name[utility_bill]"
                                                    class="form-control" accept="image/*,.pdf"
                                                    data-required-for="Business Name">
                                                <span
                                                    class="text-danger">{{ $errors->first('bis_name.utility_bill') }}</span>
                                            </div>
                                        </div>

                                        <!-- Limited Liability -->
                                        <div id="limitedLiabilityDocs" class="kyc-group" style="display: none;">
                                            <div class="mb-3">
                                                <label class="form-label fw-bold">CAC Registration Number</label>
                                                <input type="text" name="limited_liability[cac_regno]"
                                                    class="form-control"
                                                    value="{{ old('limited_liability.cac_regno', $application->cac_regno ?? '') }}"
                                                    placeholder="Enter CAC number">
                                                <span
                                                    class="text-danger">{{ $errors->first('limited_liability.cac_regno') }}</span>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-bold">Date of Incorporation</label>
                                                <input type="date" name="limited_liability[date_of_incorporation]"
                                                    class="form-control"
                                                    value="{{ old('limited_liability.date_of_incorporation', $application->date_of_incorporation ?? '') }}"
                                                    max="{{ now()->toDateString() }}">
                                                <span
                                                    class="text-danger">{{ $errors->first('limited_liability.date_of_incorporation') }}</span>
                                            </div>

                                            <div class="mb-3">
                                                <label class="fw-bold">CAC Certificate</label>
                                                <input type="file" name="limited_liability[cac_cert]"
                                                    class="form-control" accept="image/*,.pdf"
                                                    data-required-for="Limited Liability">
                                                <span
                                                    class="text-danger">{{ $errors->first('limited_liability.cac_cert') }}</span>
                                            </div>
                                            <div class="mb-3">
                                                <label class="fw-bold">Form CO2</label>
                                                <input type="file" name="limited_liability[form_c02]"
                                                    class="form-control" accept="image/*,.pdf">
                                                <span
                                                    class="text-danger">{{ $errors->first('limited_liability.form_c02') }}</span>
                                            </div>
                                            <div class="mb-3">
                                                <label class="fw-bold">Form CO7</label>
                                                <input type="file" name="limited_liability[form_c07]"
                                                    class="form-control" accept="image/*,.pdf">
                                                <span
                                                    class="text-danger">{{ $errors->first('limited_liability.form_c07') }}</span>
                                            </div>
                                            <div class="mb-3">
                                                <label class="fw-bold">Status Report</label>
                                                <input type="file" name="limited_liability[status_report]"
                                                    class="form-control" accept="image/*,.pdf">
                                                <span
                                                    class="text-danger">{{ $errors->first('limited_liability.status_report') }}</span>
                                            </div>
                                            <div class="mb-3">
                                                <label class="fw-bold">Memorandum / Articles of Association</label>
                                                <input type="file" name="limited_liability[memart]"
                                                    class="form-control" accept="image/*,.pdf"
                                                    data-required-for="Limited Liability">
                                                <span
                                                    class="text-danger">{{ $errors->first('limited_liability.memart') }}</span>
                                            </div>
                                            <div class="mb-3">
                                                <label class="fw-bold">Board Resolution to Open Account</label>
                                                <input type="file" name="limited_liability[board_resolution]"
                                                    class="form-control" accept="image/*,.pdf"
                                                    data-required-for="Limited Liability">
                                                <span
                                                    class="text-danger">{{ $errors->first('limited_liability.board_resolution') }}</span>
                                            </div>
                                            <div class="mb-3">
                                                <label class="fw-bold">Utility Bill</label>
                                                <input type="file" name="limited_liability[utility_bill]"
                                                    class="form-control" accept="image/*,.pdf"
                                                    data-required-for="Limited Liability">
                                                <span
                                                    class="text-danger">{{ $errors->first('limited_liability.utility_bill') }}</span>
                                            </div>

                                            <div class="mb-3">
                                                <span id="limitedLiabilityDocError" class="text-danger"></span>
                                            </div>

                                            <!-- Directors Section -->
                                            <div id="directorsList">
                                                @if (isset($application) && !empty($application->directors))
                                                    @foreach ($application->directors as $director)
                                                        <div class="director-entry">
                                                            <hr>
                                                            <div class="mb-3"><label>First Name</label><input
                                                                    type="text" name="director_firstname[]"
                                                                    class="form-control"
                                                                    value="{{ $director->first_name }}"></div>
                                                            <div class="mb-3"><label>Last Name</label><input
                                                                    type="text" name="director_lastname[]"
                                                                    class="form-control"
                                                                    value="{{ $director->last_name }}"></div>
                                                            <div class="mb-3"><label>Date of Birth</label><input
                                                                    type="date" name="director_dob[]"
                                                                    class="form-control"
                                                                    value="{{ $director->dob }}"></div>
                                                            <div class="mb-3"><label>Address</label><input
                                                                    type="text" name="director_address[]"
                                                                    class="form-control"
                                                                    value="{{ $director->address }}"></div>
                                                            <div class="mb-3"><label>BVN</label><input
                                                                    type="text" name="director_bvn[]"
                                                                    class="form-control numbers-only"
                                                                    value="{{ $director->bvn }}" maxlength="11">
                                                            </div>
                                                            <div class="mb-3"><label>Shares in Company</label><input
                                                                    type="number" name="director_shares[]"
                                                                    class="form-control"
                                                                    value="{{ $director->shares }}"></div>
                                                            <div class="mb-3"><label>Gender</label>
                                                                <select name="director_gender[]" class="form-control">
                                                                    <option value="Male"
                                                                        {{ $director->gender == 'Male' ? 'selected' : '' }}>
                                                                        Male</option>
                                                                    <option value="Female"
                                                                        {{ $director->gender == 'Female' ? 'selected' : '' }}>
                                                                        Female</option>
                                                                </select>
                                                            </div>
                                                            <div class="mb-3"><label>Nationality</label><input
                                                                    type="text" name="director_nationality[]"
                                                                    class="form-control"
                                                                    value="{{ $director->nationality }}"></div>
                                                            <div class="mb-3"><label>Phone No</label><input
                                                                    type="text" name="director_phone[]"
                                                                    class="form-control"
                                                                    value="{{ $director->phone }}"></div>
                                                            <button type="button" class="btn btn-danger"
                                                                onclick="removeDirector(this)">Remove Director</button>
                                                        </div>
                                                    @endforeach
                                                @endif
                                            </div>
                                            <button type="button" class="btn btn-secondary mb-3"
                                                onclick="addDirector()">Add Director</button>
                                        </div>

                                        <!-- Cooperative -->
                                        <div id="cooperativeDocs" class="kyc-group" style="display: none;">
                                            <div class="mb-3">
                                                <label class="form-label fw-bold">CAC Registration Number</label>
                                                <input type="text" name="cooperative[cac_regno]"
                                                    class="form-control"
                                                    value="{{ old('cooperative.cac_regno', $application->cac_regno ?? '') }}"
                                                    placeholder="Enter CAC number">
                                                <span
                                                    class="text-danger">{{ $errors->first('cooperative.cac_regno') }}</span>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-bold">Date of Incorporation</label>
                                                <input type="date" name="cooperative[date_of_incorporation]"
                                                    class="form-control"
                                                    value="{{ old('cooperative.date_of_incorporation', $application->date_of_incorporation ?? '') }}"
                                                    max="{{ now()->toDateString() }}">
                                                <span
                                                    class="text-danger">{{ $errors->first('cooperative.date_of_incorporation') }}</span>
                                            </div>
                                            <div class="mb-3">
                                                <label class="fw-bold">Cooperative Certificate</label>
                                                <input type="file" name="cooperative[cac_cert]"
                                                    class="form-control" accept="image/*,.pdf"
                                                    data-required-for="Cooperative">
                                                <span
                                                    class="text-danger">{{ $errors->first('cooperative.cac_cert') }}</span>
                                            </div>
                                            <div class="mb-3">
                                                <label class="fw-bold">Utility Bill</label>
                                                <input type="file" name="cooperative[utility_bill]"
                                                    class="form-control" accept="image/*,.pdf"
                                                    data-required-for="Cooperative">
                                                <span
                                                    class="text-danger">{{ $errors->first('cooperative.utility_bill') }}</span>
                                            </div>
                                            <div class="mb-3">
                                                <label class="fw-bold">Cooperative Constitution</label>
                                                <input type="file" name="cooperative[constitution]"
                                                    class="form-control" accept="image/*,.pdf"
                                                    data-required-for="Cooperative">
                                                <span
                                                    class="text-danger">{{ $errors->first('cooperative.constitution') }}</span>
                                            </div>
                                            <div class="mb-3">
                                                <label class="fw-bold">Cooperative Board Resolution</label>
                                                <input type="file" name="cooperative[board_resolution]"
                                                    class="form-control" accept="image/*,.pdf"
                                                    data-required-for="Cooperative">
                                                <span
                                                    class="text-danger">{{ $errors->first('cooperative.board_resolution') }}</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="d-flex justify-content-between mt-3">
                                        <a class="btn btn-secondary"
                                            href="/wizard/step1/{{ isset($application) ? base64_encode($application->id) : '' }}">Previous</a>
                                        <button type="submit" class="btn btn-primary">Next</button>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <script>
                            document.addEventListener("DOMContentLoaded", function() {
                                toggleKYCFields(); // Show KYC fields based on selected business type
                                showDirectorsIfLLC(); // Show directors section if Limited Liability
                            });

                            document.getElementById("formStep2Kyc").addEventListener("submit", function(event) {
                                if (!validateLimitedLiabilityDocs()) {
                                    event.preventDefault();
                                }
                            });

                            function toggleKYCFields() {
                                let businessType = document.getElementById("businessType").value;

                                document.getElementById("kycFields").style.display = businessType ? "block" : "none";

                                document.getElementById("notRegisteredDocs").style.display = (businessType === "Not Registered") ? "block" :
                                    "none";
                                document.getElementById("businessNameDocs").style.display = (businessType === "Business Name") ? "block" :
                                    "none";
                                document.getElementById("limitedLiabilityDocs").style.display = (businessType === "Limited Liability") ?
                                    "block" : "none";
                                document.getElementById("cooperativeDocs").style.display = (businessType === "Cooperative") ? "block" : "none";

                                const requiredDocsByType = {
                                    "Not Registered": [
                                        "not_registered.utility_bill",
                                    ],
                                    "Business Name": [
                                        "bis_name.cac_cert",
                                        "bis_name.application_doc",
                                        "bis_name.utility_bill",
                                    ],
                                    "Limited Liability": [
                                        "limited_liability.cac_cert",
                                        "limited_liability.utility_bill",
                                        "limited_liability.memart",
                                        "limited_liability.board_resolution",
                                    ],
                                    "Cooperative": [
                                        "cooperative.cac_cert",
                                        "cooperative.utility_bill",
                                        "cooperative.constitution",
                                        "cooperative.board_resolution",
                                    ],
                                };

                                const requiredInputs = requiredDocsByType[businessType] || [];
                                document.querySelectorAll("input[type='file']").forEach((input) => {
                                    const name = input.getAttribute("name") || "";
                                    const normalized = name.replace(/\[(.*?)\]/g, ".$1");
                                    input.required = requiredInputs.includes(normalized);
                                });

                                updateLimitedLiabilityRequirements();
                            }

                            function updateLimitedLiabilityRequirements() {
                                let businessType = document.getElementById("businessType").value;
                                if (businessType !== "Limited Liability") {
                                    return;
                                }

                                const formC02 = document.querySelector("input[name='limited_liability[form_c02]']");
                                const formC07 = document.querySelector("input[name='limited_liability[form_c07]']");
                                const statusReport = document.querySelector("input[name='limited_liability[status_report]']");

                                if (!formC02 || !formC07 || !statusReport) {
                                    return;
                                }

                                formC02.required = false;
                                formC07.required = false;
                                statusReport.required = false;
                            }

                            function validateLimitedLiabilityDocs() {
                                let businessType = document.getElementById("businessType").value;
                                if (businessType !== "Limited Liability") {
                                    return true;
                                }

                                const formC02 = document.querySelector("input[name='limited_liability[form_c02]']");
                                const formC07 = document.querySelector("input[name='limited_liability[form_c07]']");
                                const statusReport = document.querySelector("input[name='limited_liability[status_report]']");

                                const hasStatusReport = statusReport && statusReport.files.length > 0;
                                const hasFormC02 = formC02 && formC02.files.length > 0;
                                const hasFormC07 = formC07 && formC07.files.length > 0;

                                if (hasStatusReport || (hasFormC02 && hasFormC07)) {
                                    const errorEl = document.getElementById("limitedLiabilityDocError");
                                    if (errorEl) {
                                        errorEl.textContent = "";
                                    }
                                    return true;
                                }

                                const errorEl = document.getElementById("limitedLiabilityDocError");
                                if (errorEl) {
                                    errorEl.textContent =
                                        "Upload a Status Report or both Form CO2 and Form CO7 before proceeding.";
                                }
                                return false;
                            }

                            function showDirectorsIfLLC() {
                                let businessType = document.getElementById("businessType").value;
                                if (businessType === "Limited Liability") {
                                    // Ensure directors section container is visible
                                    document.getElementById("directorsList").style.display = "block";
                                } else {
                                    document.getElementById("directorsList").style.display = "none";
                                }
                            }

                            document.getElementById("businessType").addEventListener("change", function() {
                                toggleKYCFields();
                                showDirectorsIfLLC();
                            });

                            document.addEventListener("change", function(event) {
                                const name = event.target.getAttribute("name") || "";
                                if (
                                    name === "limited_liability[form_c02]" ||
                                    name === "limited_liability[form_c07]" ||
                                    name === "limited_liability[status_report]"
                                ) {
                                    updateLimitedLiabilityRequirements();
                                }
                            });

                            function addDirector() {
                                let directorHtml = `
                                        <div class="director-entry">
                                            <hr>
                                            <div class="mb-3"><label>First Name</label><input type="text" name="director_firstname[]" class="form-control"></div>
                                            <div class="mb-3"><label>Last Name</label><input type="text" name="director_lastname[]" class="form-control"></div>
                                            <div class="mb-3"><label>Date of Birth</label><input type="date" name="director_dob[]" class="form-control"></div>
                                            <div class="mb-3"><label>Address</label><input type="text" name="director_address[]" class="form-control"></div>
                                            <div class="mb-3"><label>BVN</label><input type="text" name="director_bvn[]" class="form-control numbers-only"  maxlength="11"></div>
                                            <div class="mb-3"><label>Shares in Company</label><input type="number" name="director_shares[]" class="form-control"></div>
                                            <div class="mb-3"><label>Gender</label>
                                                <select name="director_gender[]" class="form-control">
                                                    <option value="Male">Male</option>
                                                    <option value="Female">Female</option>
                                                </select>
                                            </div>
                                            <div class="mb-3"><label>Nationality</label><input type="text" name="director_nationality[]" class="form-control"></div>
                                            <div class="mb-3"><label>Phone No</label><input type="text" name="director_phone[]" class="form-control"></div>
                                            <button type="button" class="btn btn-danger" onclick="removeDirector(this)">Remove Director</button>
                                        </div>
                                    `;
                                document.getElementById("directorsList").insertAdjacentHTML('beforeend', directorHtml);
                            }

                            function removeDirector(button) {
                                button.closest(".director-entry").remove();
                            }
                        </script>

                    </div>




                    <!-- Step 3 -->
                    <!-- Step 3: Business Details -->
                    <div class="step {{ $page != 'step3' ? 'd-none' : '' }}" id="step3">
                        <div class="card shadow-lg p-4">
                            <h4 class="text-primary mb-4">Business Details</h4>

                            <form
                                action="/wizard/step3/{{ isset($application) ? base64_encode($application->id) : '' }}"
                                method="POST" id="formStep3Details">
                                @csrf

                                <div class="row">

                                    <!-- BUSINESS CATEGORY -->
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold">Business Category</label>
                                        <select name="nature_of_business" id="nature_of_business" class="form-select"
                                            required>
                                            <option value="">Select Business Category</option>

                                            @php
                                                $categories = [
                                                    'Agriculture',
                                                    'Art and Creatives',
                                                    'Banking',
                                                    'Beauty and Personal Care',
                                                    'Betting and Lottery',
                                                    'Casual Use',
                                                    'Charities and Membership',
                                                    'Construction',
                                                    'Education',
                                                    'Energy',
                                                    'Events and Entertainment',
                                                    'Fashion',
                                                    'Fitness',
                                                    'Food and Drinks',
                                                    'Governmental Collections',
                                                    'Health Care',
                                                    'Home and Repair',
                                                    'Insurance and Lending',
                                                    'IT/Electronics',
                                                    'Manufacturing',
                                                    'Non-Profit',
                                                    'Oil and Gas',
                                                    'Payment Processing',
                                                    'Pet Care',
                                                    'POS / Agency Banking',
                                                    'Professional Services',
                                                    'Religious Institutions',
                                                    'Retail and General Trade',
                                                    'Savings and Investments',
                                                    'Transportation',
                                                    'Travel and Leisure',
                                                ];

                                                $selectedCategory = old(
                                                    'nature_of_business',
                                                    $application->nature_of_business ?? '',
                                                );
                                            @endphp

                                            @foreach ($categories as $cat)
                                                <option value="{{ $cat }}"
                                                    {{ $selectedCategory == $cat ? 'selected' : '' }}>
                                                    {{ $cat }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <span class="text-danger">{{ $errors->first('nature_of_business') }}</span>
                                    </div>

                                    <!-- INDUSTRY -->
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold">Sub Category / Industry</label>
                                        <select name="industry" id="industry" class="form-select" required>
                                            <option value="">Select Industry</option>
                                        </select>
                                        <span class="text-danger">{{ $errors->first('industry') }}</span>
                                    </div>

                                    <!-- SUB CATEGORY LOADER -->
                                    <script>
                                        const subCategories = {
                                            "Agriculture": ["Farming", "Agricultural Supply", "Agro Processing", "Livestock", "Poultry"],
                                            "Art and Creatives": ["Graphic Design", "Photography", "Videography", "Handicrafts", "Painting"],
                                            "Banking": ["Commercial Bank", "Microfinance", "Investment Bank", "Digital Bank"],
                                            "Beauty and Personal Care": ["Salon", "Spa", "Cosmetics Retail", "Skincare Products"],
                                            "Betting and Lottery": ["Betting Shop", "Lottery Sales", "Online Gaming"],
                                            "Casual Use": ["Freelancer", "Small Trader", "Hobbyist"],
                                            "Charities and Membership": ["NGO", "Community Club", "Social Organization"],
                                            "Construction": ["Building Contractor", "Masonry", "Electrical Works", "Plumbing",
                                                "Real Estate Development"
                                            ],
                                            "Education": ["Primary School", "Secondary School", "Tutoring Center", "Technical Institute"],
                                            "Energy": ["Solar Energy", "Fuel Distribution", "Energy Consulting", "Power Generation"],
                                            "Events and Entertainment": ["Event Planning", "Concerts", "DJ Services", "Rental Services"],
                                            "Fashion": ["Clothing", "Accessories", "Footwear", "Tailoring", "Fashion Design"],
                                            "Fitness": ["Gym", "Fitness Trainer", "Yoga Studio", "Sports Club"],
                                            "Food and Drinks": ["Restaurant", "Catering", "Bakery", "Bar", "Fast Food"],
                                            "Governmental Collections": ["Tax Collection", "Government Fees", "Municipal Services"],
                                            "Health Care": ["Pharmacy", "Clinic", "Hospital", "Medical Equipment", "Laboratory"],
                                            "Home and Repair": ["Electrician", "Plumber", "Carpenter", "Home Cleaning", "Interior Design"],
                                            "Insurance and Lending": ["Insurance Company", "Loan Services", "Credit Union"],
                                            "IT/Electronics": ["Software Development", "Hardware Sales", "Tech Support", "Cybersecurity",
                                                "Web Hosting"
                                            ],
                                            "Manufacturing": ["Textile", "Food Processing", "Furniture", "Packaging", "Machinery"],
                                            "Non-Profit": ["Charity", "Community Development", "Relief Services"],
                                            "Oil and Gas": ["Petrol Station", "Gas Distribution", "Oil Servicing", "Lubricants"],
                                            "Payment Processing": ["Payment Gateway", "Fintech Services", "Virtual Cards"],
                                            "Pet Care": ["Veterinary Clinic", "Pet Grooming", "Pet Food", "Pet Accessories"],
                                            "POS / Agency Banking": ["POS Agent", "Mobile Money Operator", "Remittance Agent", "Bank Agent"],
                                            "Professional Services": ["Legal Services", "Accounting", "Consulting", "Engineering"],
                                            "Religious Institutions": ["Church", "Mosque", "Ministry", "Religious NGO"],
                                            "Retail and General Trade": ["Supermarket", "Grocery Store", "Boutique", "Electronics Shop",
                                                "Stationery Store"
                                            ],
                                            "Savings and Investments": ["Cooperative", "Investment Club", "Savings Group", "Stock Brokerage"],
                                            "Transportation": ["Logistics", "Taxi Services", "Bike Courier", "Haulage"],
                                            "Travel and Leisure": ["Travel Agency", "Tourism Services", "Hotel", "Resort"]
                                        };

                                        document.addEventListener('DOMContentLoaded', function() {
                                            const categorySelect = document.getElementById('nature_of_business');
                                            const subCategorySelect = document.getElementById('industry');
                                            const selectedIndustry = "{{ old('industry', $application->industry ?? '') }}";

                                            function populateSubCategories(cat) {
                                                subCategorySelect.innerHTML = '<option value="">Select Industry</option>';
                                                if (subCategories[cat]) {
                                                    subCategories[cat].forEach(sub => {
                                                        const sel = sub === selectedIndustry ? 'selected' : '';
                                                        subCategorySelect.innerHTML += `<option value="${sub}" ${sel}>${sub}</option>`;
                                                    });
                                                }
                                            }

                                            // Load on page load
                                            if (categorySelect.value) {
                                                populateSubCategories(categorySelect.value);
                                            }

                                            categorySelect.addEventListener('change', function() {
                                                populateSubCategories(this.value);
                                            });
                                        });
                                    </script>


                                    <!-- BUSINESS ADDRESS -->
                                    <div class="col-md-12 mb-3">
                                        <label class="form-label fw-bold">Business Address</label>
                                        <input type="text" name="business_address" class="form-control"
                                            value="{{ old('business_address', $application->business_address ?? '') }}"
                                            required>
                                        <span class="text-danger">{{ $errors->first('business_address') }}</span>
                                    </div>

                                    <div class="col-md-12">
                                        <label class="form-label fw-bold">Terminal Details</label>
                                        <div id="terminalList">
                                            @php
                                                $terminalIds = old('terminal_id');
                                                $terminalSerials = old('terminal_serial_no');

                                                if ($terminalIds === null && $terminalSerials === null) {
                                                    $terminalIds = isset($terminals)
                                                        ? $terminals->pluck('terminal_id')->toArray()
                                                        : $application->terminal_ids ?? [''];
                                                    $terminalSerials = isset($terminals)
                                                        ? $terminals->pluck('serial_no')->toArray()
                                                        : $application->terminal_serial_nos ?? [''];
                                                }

                                                $terminalIds = $terminalIds ?: [''];
                                                $terminalSerials = $terminalSerials ?: [''];
                                                $terminalCount = max(count($terminalIds), count($terminalSerials), 1);
                                            @endphp
                                            @for ($i = 0; $i < $terminalCount; $i++)
                                                <div class="row terminal-entry mb-3">
                                                    <div class="col-md-6">
                                                        <input type="text" name="terminal_id[]"
                                                            class="form-control" placeholder="Terminal ID"
                                                            value="{{ $terminalIds[$i] ?? '' }}">
                                                        <span
                                                            class="text-danger">{{ $errors->first('terminal_id.' . $i) }}</span>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <input type="text" name="terminal_serial_no[]"
                                                            class="form-control" placeholder="Terminal Serial Number"
                                                            value="{{ $terminalSerials[$i] ?? '' }}">
                                                        <span
                                                            class="text-danger">{{ $errors->first('terminal_serial_no.' . $i) }}</span>
                                                    </div>
                                                </div>
                                            @endfor
                                        </div>
                                        <div class="mb-3">
                                            <button type="button" class="btn btn-outline-secondary btn-sm"
                                                onclick="addTerminal()">Add Another Terminal</button>
                                        </div>
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold">Years in Business</label>
                                        <input type="number" name="years_in_business" class="form-control"
                                            min="0"
                                            value="{{ old('years_in_business', $application->years_in_business ?? '') }}"
                                            required>
                                        <span class="text-danger">{{ $errors->first('years_in_business') }}</span>
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold">Years at Office Location</label>
                                        <input type="number" name="years_at_office_location" class="form-control"
                                            value="{{ old('years_at_office_location', $application->years_at_office_location ?? '') }}">
                                        <span
                                            class="text-danger">{{ $errors->first('years_at_office_location') }}</span>
                                    </div>

                                    <!-- WEBSITE + TAX ID -->
                                    @if (isset($application) && $application->business_type != 'Not Registered')
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label fw-bold">Website</label>
                                            <input type="url" name="website" class="form-control"
                                                value="{{ old('website', $application->website ?? '') }}">
                                            <span class="text-danger">{{ $errors->first('website') }}</span>
                                        </div>

                                        <div class="col-md-6 mb-3">
                                            <label class="form-label fw-bold">Tax ID</label>
                                            <input type="text" name="tax_id" class="form-control"
                                                value="{{ old('tax_id', $application->tax_id ?? '') }}">
                                            <span class="text-danger">{{ $errors->first('tax_id') }}</span>
                                        </div>
                                    @endif

                                    <script>
                                        function addTerminal() {
                                            const terminalHtml = `
                                                <div class="row terminal-entry mb-3">
                                                    <div class="col-md-6">
                                                        <input type="text" name="terminal_id[]" class="form-control"
                                                            placeholder="Terminal ID">
                                                    </div>
                                                    <div class="col-md-6">
                                                        <input type="text" name="terminal_serial_no[]" class="form-control"
                                                            placeholder="Terminal Serial Number" required>
                                                    </div>
                                                </div>
                                            `;
                                            document
                                                .getElementById('terminalList')
                                                .insertAdjacentHTML('beforeend', terminalHtml);
                                        }
                                    </script>

                                </div>

                                <div class="mb-3">
                                    <label for="caution_fee_paid" class="form-label fw-bold">Caution Fee Paid</label>
                                    <select name="caution_fee_paid" id="caution_fee_paid" class="form-select" required>
                                        <option value="" disabled {{ old('caution_fee_paid', $application->caution_fee_paid ?? '') === '' ? 'selected' : '' }}>-- Select --</option>
                                        <option value="YES" {{ old('caution_fee_paid', $application->caution_fee_paid ?? '') === 'YES' ? 'selected' : '' }}>YES</option>
                                        <option value="NO" {{ old('caution_fee_paid', $application->caution_fee_paid ?? '') === 'NO' ? 'selected' : '' }}>NO</option>
                                    </select>
                                </div>

                                <div class="form-check mb-3">
                                    <input type="checkbox" class="form-check-input" id="confirm_caution_debit" name="{{ \App\Services\CautionFeeGate::CONFIRM_FIELD }}" value="1" {{ old(\App\Services\CautionFeeGate::CONFIRM_FIELD) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="confirm_caution_debit">Confirm caution fee</label>
                                    <div class="form-text">If the caution fee is not marked paid and the merchant's account is funded, it is debited (or, for a lock-mode fee, locked in the account) when a new terminal is added here.</div>
                                </div>

                                <div class="d-flex justify-content-between mt-4">
                                    <a class="btn btn-outline-secondary px-4"
                                        href="/wizard/step2/{{ isset($application) ? base64_encode($application->id) : '' }}">←
                                        Previous</a>
                                    <button type="submit" class="btn btn-primary px-5">Next →</button>
                                </div>

                            </form>
                        </div>
                    </div>






                    <!-- Step 4 -->
                    <div class="step {{ $page != 'step4' ? 'd-none' : '' }}" id="step4">
                        <h2 class="text-center text-primary fw-bold">🔎 Review & Submit</h2>
                        <p class="text-center text-muted">Please review the details below before final submission.</p>

                        @if (isset($application))
                            <!-- Personal Details Section -->
                            @if (isset($borrower))
                                <div class="card shadow-lg border-primary mb-4">
                                    <div class="card-header bg-primary text-white fw-bold"><i class="fas fa-user"></i>
                                        Personal Details</div>
                                    <div class="card-body">
                                        <p><strong>Full Name:</strong> {{ ucwords($borrower->first_name) }}
                                            {{ ucwords($borrower->last_name) }}</p>
                                        <p><strong>Phone:</strong> {{ $borrower->phone }}</p>
                                        <p><strong>Email:</strong> {{ $borrower->email }}</p>
                                        <p><strong>Gender:</strong> {{ ucfirst($borrower->gender) }}</p>
                                        <p><strong>Date of Birth:</strong> {{ $borrower->dob }}</p>
                                        <p><strong>BVN:</strong> {{ $borrower->bvn }}</p>
                                        <p><strong>NIN:</strong> {{ $borrower->nin }}</p>
                                        <p><strong>Residential Address:</strong> {{ ucwords($borrower->address) }}</p>
                                        <p><strong>State:</strong> {{ ucwords($application->state) }}</p>
                                        <p><strong>LGA:</strong> {{ ucwords($application->lga) }}</p>
                                    </div>
                                </div>
                            @endif

                            <!-- Business Details Section -->
                            <div class="card shadow-lg border-success mb-4">
                                <div class="card-header bg-success text-white fw-bold"><i
                                        class="fas fa-briefcase"></i> Business Details</div>
                                <div class="card-body">
                                    <p><strong>Business Name:</strong> {{ $application->business_name }}</p>
                                    <p><strong>BDO Name:</strong> {{ $application->staff_name ?? 'N/A' }}</p>

                                    @if (isset($application) && $application->business_type != 'Not Registered')
                                        <p><strong>CAC Registration No:</strong> {{ $application->cac_regno }}</p>
                                        <p><strong>Date of Incorporation:</strong>
                                            {{ $application->date_of_incorporation }}</p>
                                    @endif

                                    <p><strong>Nature of Business:</strong> {{ $application->nature_of_business }}</p>
                                    <p><strong>Industry:</strong> {{ $application->industry }}</p>
                                    <p><strong>Business Address:</strong> {{ $application->business_address }}</p>
                                    <p><strong>Years in Business:</strong> {{ $application->years_in_business }}</p>
                                    <p><strong>Years at Office Location:</strong>
                                        {{ $application->years_at_office_location }}</p>

                                    @if (isset($application) && $application->business_type != 'Not Registered')
                                        <p><strong>Website:</strong> {{ $application->website }}</p>
                                        <p><strong>Tax ID:</strong> {{ $application->tax_id }}</p>
                                    @endif
                                </div>
                            </div>

                            @if (isset($terminals))
                                <div class="card shadow-lg border-dark mb-4">
                                    <div class="card-header bg-dark text-white fw-bold"><i class="fas fa-th"></i>
                                        Terminal Details</div>
                                    <div class="card-body">
                                        @if ($terminals->isEmpty())
                                            <p class="text-muted">No terminals assigned to this business yet.</p>
                                        @else
                                            <div class="table-responsive">
                                                <table class="table table-striped table-hover">
                                                    <thead class="table-dark">
                                                        <tr>
                                                            <th>Serial No</th>
                                                            <th>Terminal ID</th>
                                                            <th>Status</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach ($terminals as $terminal)
                                                            <tr>
                                                                <td>{{ $terminal->serial_no ?? 'N/A' }}</td>
                                                                <td>{{ $terminal->terminal_id ?? 'N/A' }}</td>
                                                                <td>{{ ucfirst($terminal->status ?? 'N/A') }}</td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endif

                            <!-- Next of Kin Section -->
                            @if (isset($nextOfKin) && $nextOfKin)
                                <div class="card shadow-lg border-secondary mb-4">
                                    <div class="card-header bg-secondary text-white fw-bold">
                                        <i class="fas fa-user-friends"></i> Next of Kin
                                    </div>
                                    <div class="card-body">
                                        <p><strong>Name:</strong> {{ $nextOfKin->first_name }}
                                            {{ $nextOfKin->middle_name ?? '' }} {{ $nextOfKin->last_name }}</p>
                                        <p><strong>Relationship:</strong> {{ $nextOfKin->relationship }}</p>
                                        <p><strong>Date of Birth:</strong>
                                            {{ $nextOfKin->dob ? \Carbon\Carbon::parse($nextOfKin->dob)->format('Y-m-d') : 'N/A' }}
                                        </p>
                                        <p><strong>Phone:</strong> {{ $nextOfKin->phone ?? 'N/A' }}</p>
                                        <p><strong>Email:</strong> {{ $nextOfKin->email ?? 'N/A' }}</p>
                                        <p><strong>Address:</strong> {{ $nextOfKin->address ?? 'N/A' }}</p>
                                    </div>
                                </div>
                            @endif

                            <!-- Business Type Section -->
                            <div class="card shadow-lg border-warning mb-4">
                                <div class="card-header bg-warning text-dark fw-bold"><i class="fas fa-building"></i>
                                    Business Type</div>
                                <div class="card-body">
                                    <p><strong>Type of Business:</strong> {{ $application->business_type }}</p>
                                    <p><strong>Caution Fee Paid:</strong> {{ $application->caution_fee_paid ?? 'N/A' }}</p>
                                </div>
                            </div>

                            @if (isset($kycDocuments) && $kycDocuments->count() > 0)
                                <!-- Uploaded Documents Section -->
                                <div class="card shadow-lg border-info mb-4">
                                    <div class="card-header bg-info text-white fw-bold">
                                        <i class="fas fa-file-alt"></i> Uploaded Documents
                                    </div>
                                    <div class="card-body">
                                        @forelse($kycDocuments as $doc)
                                            <p>
                                                <strong>{{ $doc->description ?: ucfirst(str_replace('_', ' ', $doc->document_type)) }}:</strong>
                                                <a href="{{ app(\App\Services\FileUploadService::class)->displayUrl($doc->file_path) }}" target="_blank"
                                                    class="text-primary">
                                                    View <i class="fas fa-external-link-alt"></i>
                                                </a>
                                            </p>
                                        @empty
                                            <p class="text-muted">No documents uploaded yet.</p>
                                        @endforelse
                                    </div>
                                </div>
                            @endif

                        @endif

                        <!-- Directors Section (For Limited Liability) -->
                        @if (isset($application) && $application->business_type === 'Limited Liability' && $application->directors->count() > 0)
                            <div class="card shadow-lg border-secondary mb-4">
                                <div class="card-header bg-secondary text-white fw-bold"><i class="fas fa-users"></i>
                                    Directors</div>
                                <div class="card-body">
                                    <table class="table table-striped table-hover">
                                        <thead class="table-dark">
                                            <tr>
                                                <th>Full Name</th>
                                                <th>Date of Birth</th>
                                                <th>Address</th>
                                                <th>BVN</th>
                                                <th>Gender</th>
                                                <th>Nationality</th>
                                                <th>Phone</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($application->directors as $director)
                                                <tr>
                                                    <td>{{ $director->first_name }} {{ $director->last_name }}</td>
                                                    <td>{{ $director->dob }}</td>
                                                    <td>{{ $director->address }}</td>
                                                    <td>{{ $director->bvn }}</td>
                                                    <td>{{ ucfirst($director->gender) }}</td>
                                                    <td>{{ $director->nationality }}</td>
                                                    <td>{{ $director->phone }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endif

                        <!-- Action Buttons -->
                        <div class="text-center mt-4">
                            <a href="/wizard/step3/{{ isset($application) ? base64_encode($application->id) : '' }}"
                                class="btn btn-outline-secondary btn-lg px-4"><i class="fas fa-arrow-left"></i>
                                Back</a>
                            <form
                                action="/wizard/step4/{{ isset($application) ? base64_encode($application->id) : '' }}"
                                method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-primary btn-lg px-4"><i
                                        class="fas fa-check-circle"></i> Confirm & Submit</button>
                            </form>
                        </div>
                    </div>

                </div>
            </div>
        </div>




        <script>
            $(document).on("submit", "#wizard form", function(event) {
                const $form = $(this);
                if ($form.attr("id") === "formStep2Kyc" && typeof validateLimitedLiabilityDocs === "function") {
                    if (!validateLimitedLiabilityDocs()) {
                        event.preventDefault();
                        $form.find('button[type="submit"]').prop("disabled", false).removeClass("disabled");
                        return;
                    }
                }
                $form.find('button[type="submit"]').prop("disabled", true).addClass("disabled");
            });

            // Handle LGA update based on State selection
            $("#state").change(function() {
                let state = $(this).val();
                let lgaOptions = {
                    "Lagos": ["Ikeja", "Surulere", "Epe"],
                    "Ogun": ["Abeokuta", "Ijebu Ode"]
                };
                $("#lga").html('<option value="">Select LGA</option>');
                if (lgaOptions[state]) {
                    lgaOptions[state].forEach(lga => {
                        $("#lga").append(`<option value="${lga}">${lga}</option>`);
                    });
                }
            });

            function toggleKYCFields() {
                let businessType = $("#businessType").val();
                $(".kyc-group").hide();
                $("#kycFields").show();

                if (businessType === "Not Registered") {
                    $("#notRegisteredDocs").show();
                } else if (businessType === "Business Name") {
                    $("#businessNameDocs").show();
                } else if (businessType === "Limited Liability") {
                    $("#limitedLiabilityDocs").show();
                } else if (businessType === "Cooperative") {
                    $("#cooperativeDocs").show();
                }

                const requiredDocsByType = {
                    "Not Registered": [
                        "not_registered.utility_bill",
                    ],
                    "Business Name": [
                        "bis_name.cac_cert",
                        "bis_name.application_doc",
                        "bis_name.utility_bill",
                    ],
                    "Limited Liability": [
                        "limited_liability.cac_cert",
                        "limited_liability.utility_bill",
                        "limited_liability.memart",
                        "limited_liability.board_resolution",
                    ],
                    "Cooperative": [
                        "cooperative.cac_cert",
                        "cooperative.utility_bill",
                        "cooperative.constitution",
                        "cooperative.board_resolution",
                    ],
                };

                const requiredInputs = requiredDocsByType[businessType] || [];
                document.querySelectorAll("input[type='file']").forEach((input) => {
                    const name = input.getAttribute("name") || "";
                    const normalized = name.replace(/\[(.*?)\]/g, ".$1");
                    input.required = requiredInputs.includes(normalized);
                });

                updateLimitedLiabilityRequirements();
            }

            function updateLimitedLiabilityRequirements() {
                let businessType = $("#businessType").val();
                if (businessType !== "Limited Liability") {
                    return;
                }

                const formC02 = document.querySelector("input[name='limited_liability[form_c02]']");
                const formC07 = document.querySelector("input[name='limited_liability[form_c07]']");
                const statusReport = document.querySelector("input[name='limited_liability[status_report]']");

                if (!formC02 || !formC07 || !statusReport) {
                    return;
                }

                formC02.required = false;
                formC07.required = false;
                statusReport.required = false;
            }

            $(document).on(
                "change",
                "input[name='limited_liability[form_c02]'], input[name='limited_liability[form_c07]'], input[name='limited_liability[status_report]']",
                function() {
                    updateLimitedLiabilityRequirements();
                }
            );

            function addDirector() {
                let directorHtml = `
            <div class="director-entry">
                <hr>
                <div class="mb-3"><label>First Name</label><input type="text" name="director_firstname[]" class="form-control"></div>
                <div class="mb-3"><label>Last Name</label><input type="text" name="director_lastname[]" class="form-control"></div>
                <div class="mb-3"><label>Date of Birth</label><input type="date" name="director_dob[]" class="form-control"></div>
                <div class="mb-3"><label>Address</label><input type="text" name="director_address[]" class="form-control"></div>
                <div class="mb-3"><label>BVN</label><input type="text" name="director_bvn[]" class="form-control numbers-only"  maxlength="11"></div>
                <div class="mb-3"><label>Shares in Company</label><input type="number" name="director_shares[]" class="form-control"></div>
                <div class="mb-3"><label>Gender</label>
                    <select name="director_gender[]" class="form-control">
                        <option value="Male">Male</option><option value="Female">Female</option>
                    </select>
                </div>
                <div class="mb-3"><label>Nationality</label><input type="text" name="director_nationality[]" class="form-control"></div>
                <div class="mb-3"><label>Phone No</label><input type="text" name="director_phone[]" class="form-control"></div>
                <button type="button" class="btn btn-danger" onclick="removeDirector(this)">Remove Director</button>
                <br>
            </div>
        `;
                $("#directorsList").append(directorHtml);
            }

            function removeDirector(button) {
                $(button).closest(".director-entry").remove();
            }
        </script>

</body>

</html>
