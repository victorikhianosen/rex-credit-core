<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>{{ $flow['title'] }} | Rex Business</title>
  <link rel="icon" href="{{ asset('site/favicon.ico') }}" sizes="any">
  <style>
    * { box-sizing: border-box; }
    html, body { height: 100%; }
    body { margin: 0; font-family: Arial, sans-serif; color: #102f58; background: #f1f5ff; overflow: hidden; }
    .onboarding { display: grid; grid-template-columns: 1fr 1fr; height: 100vh; overflow: hidden; }
    .sidebar { background: #c9d9f8; padding: 80px 10%; height: 100vh; position: sticky; top: 0; overflow: hidden; }
    .logo { font-size: 28px; font-weight: 700; margin-bottom: 28px; color: #062d68; display: block; text-decoration: none; }
    .sidebar h1 { font-size: 26px; margin: 18px 0; }
    .sidebar > p { margin: 0 0 18px; line-height: 1.5; font-size: 14px; }
    .sidebar > p.banking { display: flex; align-items: center; gap: 10px; color: #1b3563; font-size: 15px; }
    .sidebar h1, .requirement strong { color: #1b3563; }
    .requirements { background: #fafbfe; padding: 22px; border-radius: 12px; font-size: 14px; }
    .requirement { display: flex; gap: 14px; margin-bottom: 18px; align-items: flex-start; }
    .requirement:last-child { margin-bottom: 0; }
    .number { background: #10365f; color: #fff; border-radius: 50%; width: 30px; height: 30px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-weight: 700; font-size: 13px; }
    .requirement p { margin: 4px 0 0; color: #526987; font-size: 12.5px; }
    .form-section { padding: 80px 18%; height: 100vh; overflow-y: auto; overscroll-behavior: contain; scrollbar-width: thin; scrollbar-color: #a9bde0 transparent; }
    .form-section h2 { text-align: center; font-size: 22px; margin: 0 0 8px; color: #0b2a66; }
    .subtitle { text-align: center; color: #647b9f; margin: 0 0 26px; font-size: 13px; }
    .step-label { color: #647b9f; font-size: 12.5px; }
    .progress { height: 5px; background: #e2e8f0; border-radius: 10px; margin: 9px 0 18px; overflow: hidden; }
    .progress-bar { height: 100%; width: 50%; background: #a9c9ff; border-radius: 10px; }
    .warning { background: #fff3cd; padding: 12px 14px; border-radius: 9px; margin-bottom: 20px; font-size: 12.5px; line-height: 1.5; display: flex; gap: 10px; align-items: flex-start; color: #3f4a63; }
    .warning-icon { flex: 0 0 16px; width: 16px; height: 16px; border-radius: 50%; background: #f5c542; color: #fff; font-size: 11px; font-weight: 700; display: grid; place-items: center; margin-top: 1px; }
    .optional { color: #647b9f; font-size: 12px; }
    .errors { background: #fdecec; border: 1px solid #f5c2c2; color: #b42318; padding: 16px; border-radius: 10px; margin-bottom: 25px; font-size: 14px; line-height: 1.5; }
    .form-group { margin-bottom: 26px; }
    label { display: block; margin-bottom: 7px; font-size: 13.5px; color: #18243a; }
    .required { color: #d11; }
    input, select { width: 100%; min-height: 42px; padding: 9px 12px; border: 1px solid #e1e5ed; border-radius: 9px; background: #fff; font-size: 13.5px; }
    button { width: 100%; padding: 13px; border: 0; border-radius: 9px; background: #062d68; color: #fff; font-size: 14px; font-weight: 700; cursor: pointer; }
    button:hover { background: #10458e; }
    .skip { display: block; text-align: center; margin-top: 18px; color: #526f9c; font-size: 13px; }
    .skip a { color: #062d68; font-weight: 700; }
    .upload-box { background: #fff; border: 1px solid #e1e5ed; border-radius: 12px; min-height: 68px; padding: 12px 16px; margin-bottom: 0; display: flex; align-items: center; gap: 14px; }
    .upload-icon { width: 40px; height: 40px; flex: 0 0 40px; border: 1px solid #e3eafb; border-radius: 9px; display: grid; place-items: center; background: #f5f8ff; overflow: hidden; }
    .upload-icon img { width: 100%; height: 100%; object-fit: cover; }
    .upload-copy { min-width: 0; flex: 1; }
    .upload-copy strong { display: block; color: #18243a; font-size: 14px; font-weight: 500; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .upload-copy small { display: block; color: #647b9f; font-size: 12px; margin-top: 3px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .upload-box input[type=file] { display: none; }
    .modal { position: fixed; inset: 0; background: rgba(8, 28, 72, .48); display: none; align-items: center; justify-content: center; z-index: 15; padding: 18px; }
    .modal.open { display: flex; }
    .modal-card { background: #fff; border-radius: 14px; width: 100%; max-width: 760px; max-height: 92vh; overflow-y: auto; padding: 26px 28px; box-shadow: 0 15px 45px rgba(0,0,0,.18); }
    .modal-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; border-bottom: 1px solid #e6ebf5; padding-bottom: 16px; margin-bottom: 20px; }
    .modal-head h3 { margin: 0 0 6px; font-size: 20px; color: #0b2a66; }
    .modal-head p { margin: 0; font-size: 12.5px; color: #526f9c; }
    .modal-close { width: 34px; height: 34px; flex: 0 0 34px; padding: 0; border-radius: 50%; background: #eef2fb; color: #062d68; font-size: 20px; line-height: 1; }
    .modal-close:hover { background: #dde6f8; }
    .modal-grid { display: grid; grid-template-columns: 1fr 1fr; column-gap: 18px; }
    .modal-grid .form-group { margin-bottom: 18px; }
    .modal-grid .wide { grid-column: 1 / -1; }
    .modal-actions { display: flex; justify-content: flex-end; gap: 12px; margin-top: 6px; }
    button.upload-button { font-weight: 600; }
    @media (max-width: 600px) { .modal-grid { grid-template-columns: 1fr; } }
    .sample-box { background: #fdebd8; border-radius: 12px; min-height: 68px; padding: 12px 16px; margin-bottom: 26px; display: flex; align-items: center; gap: 14px; }
    .sample-icon { width: 40px; height: 40px; flex: 0 0 40px; border-radius: 50%; background: #d99a63; color: #fff; display: grid; place-items: center; font-size: 18px; }
    .sample-download { background: #062d68; color: #fff; text-decoration: none; padding: 10px 16px; border-radius: 8px; font-size: 13px; font-weight: 600; }
    .sample-download:hover { background: #10458e; }
    .upload-button { width: auto; margin: 0; padding: 10px 16px; border: 1px solid #d5e0f5; border-radius: 8px; background: #f1f5ff; color: #062d68; font-size: 13px; font-weight: 500; cursor: pointer; }
    .upload-button:hover { background: #e5edff; }
    
    .loading-overlay { position: fixed; inset: 0; background: rgba(8, 28, 72, .48); display: none; align-items: center; justify-content: center; z-index: 20; }
    .loading-card { width: min(390px, calc(100% - 36px)); background: #fff; border-radius: 14px; padding: 42px 30px; text-align: center; box-shadow: 0 15px 45px rgba(0,0,0,.18); }
    .spinner { width: 54px; height: 54px; margin: 0 auto 20px; border: 5px solid #dce7fb; border-top-color: #062d68; border-radius: 50%; animation: spin .8s linear infinite; }
    @keyframes spin { to { transform: rotate(360deg); } }
    @media (max-width: 850px) {
      html, body { height: auto; }
      body { overflow: auto; }
      .onboarding { grid-template-columns: 1fr; height: auto; min-height: 100vh; overflow: visible; }
      .sidebar { padding: 35px 7%; height: auto; position: relative; overflow: visible; }
      .form-section { padding: 35px 7%; height: auto; min-height: 100vh; overflow: visible; }
      .sidebar h1 { font-size: 28px; }
    }
  </style>
</head>
<body>
@php
    $states = ['Abia','Adamawa','Akwa Ibom','Anambra','Bauchi','Bayelsa','Benue','Borno','Cross River','Delta','Ebonyi','Edo','Ekiti','Enugu','FCT','Gombe','Imo','Jigawa','Kaduna','Kano','Katsina','Kebbi','Kogi','Kwara','Lagos','Nasarawa','Niger','Ogun','Ondo','Osun','Oyo','Plateau','Rivers','Sokoto','Taraba','Yobe','Zamfara'];
    $industries = \App\Services\Portal\BusinessProfileService::INDUSTRIES;
    $saved = $saved ?? [];
    $d = fn ($k) => old($k, $saved[$k] ?? '');
    $steps = $flow['steps'] ?? 2;
    $multi = $steps > 2;
    $screen = $screen ?? ($step === 1 ? 'details' : 'documents');
    $directors = $directors ?? [];
@endphp
<div class="onboarding">
  <aside class="sidebar">
    <a class="logo" href="{{ route('portal.businesses.index') }}"><img src="{{ asset('site/images/logo-business.svg') }}" alt="Rex Business" style="height:34px;width:auto"></a>
    <p class="banking"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18M4 10h16M12 3l9 7H3l9-7zM6 10v8M10 10v8M14 10v8M18 10v8"/></svg><strong>Business Banking</strong></p>
    <h1>{{ $flow['title'] }}</h1>
    <p>Please have the following documents ready before you proceed.</p>
    <div class="requirements">
      @foreach ($flow['requirements'] as $i => [$reqTitle, $reqText])
        <div class="requirement"><div class="number">{{ $i + 1 }}</div><div><strong>{{ $reqTitle }}</strong><p>{{ $reqText }}</p></div></div>
      @endforeach
    </div>
  </aside>

  <main class="form-section">
    @if ($screen === 'details')
      <form id="stepForm" method="POST" action="{{ route('portal.businesses.onboarding.step-one.save', $slug) }}">
        @csrf
        <h2>Business Details</h2>
        <p class="subtitle">Tell us about your business to get started.</p>
        <div class="step-label">Step 1 of {{ $steps }}</div>
        <div class="progress"><div class="progress-bar" style="width:{{ 100 / $steps }}%"></div></div>
        @if ($errors->any())
          <div class="errors">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
        @endif
        <div class="warning"><span class="warning-icon">!</span><span>You cannot complete any transaction without uploading your documents.</span></div>

        <div class="form-group"><label>Enter Business Name <span class="required">*</span></label><input name="business_name" value="{{ $d('business_name') }}" placeholder="Enter Business Name" required></div>
        <div class="form-group"><label>Enter Nature of Business <span class="required">*</span></label><input name="nature_of_business" value="{{ $d('nature_of_business') }}" placeholder="Enter Nature of Business" required></div>
        <div class="form-group"><label>Enter Industry <span class="required">*</span></label>
          <select name="industry" required>
            <option value="">Select Industry</option>
            @foreach ($industries as $industry)<option @selected($d('industry') === $industry)>{{ $industry }}</option>@endforeach
          </select></div>
        <div class="form-group"><label>Enter Business Address <span class="required">*</span></label><input name="business_address" value="{{ $d('business_address') }}" placeholder="e.g. 24 Adeola Street, Ikeja" required></div>
        <div class="form-group"><label>Enter Website <span class="optional">(optional)</span></label><input name="website" value="{{ $d('website') }}" placeholder="Enter Website"></div>
        <div class="form-group"><label>Enter Tax ID <span class="optional">(optional)</span></label><input name="tax_id" id="taxId" value="{{ $d('tax_id') }}" maxlength="13" placeholder="Enter Tax ID"></div>
        <div class="form-group"><label>Enter Years in Business <span class="required">*</span></label><input type="number" min="0" max="100" step="1" name="years_in_business" value="{{ $d('years_in_business') }}" placeholder="Enter No. of years" required></div>
        <div class="form-group"><label>Enter Business Phone <span class="required">*</span></label><input type="tel" name="business_phone" id="businessPhone" value="{{ $d('business_phone') }}" inputmode="numeric" maxlength="11" pattern="{{ $flow['phone_pattern'] }}" title="{{ $flow['phone_title'] }}" placeholder="e.g. 08012345678" required></div>
        <div class="form-group"><label>Enter City <span class="required">*</span></label><input name="city" value="{{ $d('city') }}" placeholder="Enter City" required></div>
        <div class="form-group"><label>Select State <span class="required">*</span></label>
          <select name="state" id="state" required>
            <option value="">Select State</option>
            @foreach ($states as $state)<option @selected($d('state') === $state)>{{ $state }}</option>@endforeach
          </select></div>
        <div class="form-group"><label>Enter LGA <span class="required">*</span></label>
          <select name="lga" id="lga" required data-old="{{ $d('lga') }}"><option value="">Select LGA</option></select></div>
        <div class="form-group"><label>Enter Years at Office Location <span class="optional">(optional)</span></label><input type="number" min="0" max="100" step="1" name="years_at_office_location" value="{{ $d('years_at_office_location') }}" placeholder="Enter No. of years"></div>
        <button type="submit">Save &amp; Proceed</button>
      </form>
    @elseif ($screen === 'registration')
      <form id="stepForm" method="POST" action="{{ route('portal.businesses.onboarding.registration.save', $slug) }}">
        @csrf
        <h2>Business Details</h2>
        <p class="subtitle">Provide your company's registration information to proceed.</p>
        <div class="step-label">Step {{ $step }} of {{ $steps }}</div>
        <div class="progress"><div class="progress-bar" style="width:{{ $step * 100 / $steps }}%"></div></div>
        @if ($errors->any())
          <div class="errors">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
        @endif

        <div class="form-group"><label>Enter CAC Registration Number <span class="required">*</span></label><input name="cac_regno" value="{{ $d('cac_regno') }}" placeholder="Enter 8-digit CAC Registration Number" inputmode="numeric" pattern="\d{8}" maxlength="8" title="Enter an 8-digit number" required></div>
        <div class="form-group"><label>Enter Date of Incorporation <span class="required">*</span></label><input type="date" name="date_of_incorporation" value="{{ $d('date_of_incorporation') }}" max="{{ now()->format('Y-m-d') }}" required></div>
        <div class="form-group"><label>Enter Tax ID <span class="optional">(optional)</span></label><input name="tax_id" id="taxId" value="{{ $d('tax_id') }}" maxlength="13" placeholder="Enter Tax ID"></div>
        <button type="submit">Save &amp; Proceed</button>
        <div class="skip"><a href="{{ route('portal.businesses.index') }}">← Back to business details</a></div>
      </form>
    @elseif ($screen === 'directors')
      @php $ordinals = ['First', 'Second', 'Third', 'Fourth', 'Fifth', 'Sixth', 'Seventh', 'Eighth', 'Ninth', 'Tenth']; @endphp
      <h2>Business Directors</h2>
      <p class="subtitle">For regulatory compliance, please provide accurate information about all current directors.</p>
      <div class="step-label">Step {{ $step }} of {{ $steps }}</div>
      <div class="progress"><div class="progress-bar" style="width:{{ $step * 100 / $steps }}%"></div></div>
      @if ($errors->any() && old('first_name') === null)
        <div class="errors">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
      @endif

      @for ($i = 0; $i < max(2, count($directors)); $i++)
        @php $director = $directors[$i] ?? null; @endphp
        <div class="form-group">
          <label>{{ $ordinals[$i] ?? ('#' . ($i + 1)) }} Business Director @if ($i < 2)<span class="required">*</span>@endif</label>
          <div class="upload-box" @if ($director) style="border-color:#a6e3c1" @endif>
            <div class="upload-icon" style="border-radius:50%"><svg width="24" height="24" viewBox="0 0 24 24" fill="#a9bdf5"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0116 0z"/></svg></div>
            <div class="upload-copy">
              @if ($director)
                <strong>{{ $director['first_name'] }} {{ $director['last_name'] }}</strong><small style="color:#0a9b5a">Added · {{ $director['email'] }} · {{ $director['shares_held'] }}% shares</small>
              @else
                <strong>Add Business Directors</strong><small>Click the button to add</small>
              @endif
            </div>
            @if ($director)
              <form method="POST" action="{{ route('portal.businesses.onboarding.directors.remove', [$slug, $i]) }}" style="margin:0">@csrf<button type="submit" class="upload-button" style="color:#d92d20">Remove</button></form>
              <button type="button" class="upload-button" data-edit="{{ $i }}">Edit</button>
            @else
              <button type="button" class="upload-button" data-add>Add</button>
            @endif
          </div>
        </div>
      @endfor
      <div style="text-align:right;margin-bottom:26px"><a href="#" data-add style="color:#062d68;font-weight:700;font-size:13.5px;text-decoration:none">Add Another Director</a></div>

      <form id="stepForm" method="POST" action="{{ route('portal.businesses.onboarding.directors.proceed', $slug) }}">
        @csrf
        <button type="submit" @if (count($directors) < 2) disabled style="opacity:.5;cursor:not-allowed" @endif>Save &amp; Proceed</button>
      </form>
      <div class="skip"><a href="{{ route('portal.businesses.onboarding.step-two', $slug) }}">← Back to registration details</a></div>

      <div class="modal" id="directorModal">
        <div class="modal-card">
          <div class="modal-head">
            <div><h3 id="directorModalTitle">Add Business Director</h3><p>For regulatory compliance, please provide accurate information about all current directors.</p></div>
            <button type="button" class="modal-close" data-close>&times;</button>
          </div>
          <form id="directorForm" method="POST" action="{{ route('portal.businesses.onboarding.directors.save', $slug) }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="index" value="">
            @if ($errors->any() && old('first_name') !== null)
              <div class="errors">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
            @endif
            <div class="modal-grid">
              <div class="form-group"><label>First Name <span class="required">*</span></label><input name="first_name" placeholder="Enter First Name" maxlength="100" required></div>
              <div class="form-group"><label>Last Name <span class="required">*</span></label><input name="last_name" placeholder="Enter Last Name" maxlength="100" required></div>
              <div class="form-group"><label>Email Address <span class="required">*</span></label><input type="email" name="email" placeholder="Business@example.com" maxlength="100" required></div>
              <div class="form-group"><label>Phone Number <span class="required">*</span></label><input type="tel" name="phone" data-digits="11" data-zero pattern="0\d{10}" title="Enter an 11-digit phone number starting with 0" placeholder="Enter Phone Number" required></div>
              <div class="form-group"><label>Bank Verification Number <span class="required">*</span></label><input name="bvn" data-digits="11" pattern="\d{11}" title="BVN must be exactly 11 digits" placeholder="Enter your BVN" required></div>
              <div class="form-group"><label>% Shares Owned <span class="required">*</span></label><input type="number" name="shares_held" min="1" max="100" step="any" placeholder="1–100" required></div>
              <div class="form-group wide"><label>NIN Number <span class="required">*</span></label><input name="nin" data-digits="11" pattern="\d{11}" title="NIN must be exactly 11 digits" placeholder="Enter your NIN" required></div>
              <div class="form-group wide"><label>Date of Birth <span class="required">*</span></label><input type="date" name="dob" max="{{ now()->subYears(18)->format('Y-m-d') }}" required></div>
              <div class="form-group wide"><label>Gender <span class="required">*</span></label><select name="gender" required><option value="">Select Gender</option><option value="male">Male</option><option value="female">Female</option></select></div>
              <div class="form-group wide"><label>Nationality <span class="required">*</span></label><input name="nationality" value="Nigerian" maxlength="100" required></div>
              <div class="form-group wide"><label>Home Address <span class="required">*</span></label><input name="address" placeholder="Enter Home Address" maxlength="150" required></div>
              <div class="form-group wide"><label>ID card type</label><select name="valid_id_type"><option value="">Select ID type</option><option value="national_id">National ID</option><option value="international_passport">International Passport</option><option value="drivers_license">Driver's License</option><option value="voters_card">Voter's Card</option></select></div>
              <div class="form-group wide">
                <label>Upload ID <span class="required">*</span></label>
                <div class="upload-box">
                  <div class="upload-icon" style="border-radius:50%"><svg width="24" height="24" viewBox="0 0 24 24" fill="#a9bdf5"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0116 0z"/></svg></div>
                  <div class="upload-copy"><strong id="directorFileName">ID Card Upload</strong><small id="directorFileStatus">Click the upload button</small></div>
                  <label class="upload-button" for="directorFile">Upload</label>
                  <input id="directorFile" type="file" name="valid_id_file" accept=".pdf,.jpg,.jpeg,.png">
                </div>
              </div>
            </div>
            <div class="modal-actions">
              <button type="button" class="upload-button" data-close style="padding:12px 22px;font-size:14px">Cancel</button>
              <button type="submit" id="directorSave" style="width:auto;padding:12px 26px">Save</button>
            </div>
          </form>
        </div>
      </div>

      @if (session('director_saved'))
        <div class="modal open" id="savedModal">
          <div class="modal-card" style="max-width:420px;text-align:center;padding:36px 28px">
            <h3 style="margin:0 0 12px;color:#0b2a66">Director Details Saved</h3>
            <p style="margin:0 0 22px;color:#526f9c;font-size:13.5px">Your director's details has been successfully saved</p>
            <button type="button" onclick="document.getElementById('savedModal').classList.remove('open')">Ok</button>
          </div>
        </div>
      @endif
    @else
      <form id="stepForm" method="POST" action="{{ $multi ? route('portal.businesses.onboarding.finish', $slug) : route('portal.businesses.store') }}" enctype="multipart/form-data">
        @csrf
        @unless ($multi)
          <input type="hidden" name="business_type" value="{{ $flow['type'] }}">
          @foreach ($saved as $key => $value)
            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
          @endforeach
        @endunless
        <h2>{{ $flow['step_two_title'] }}</h2>
        <p class="subtitle">{{ $flow['step_two_subtitle'] }}</p>
        <div class="step-label">Step {{ $step }} of {{ $steps }}</div>
        <div class="progress"><div class="progress-bar" style="width:100%"></div></div>
        @if ($errors->any())
          <div class="errors">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
        @endif
        <div class="warning"><span class="warning-icon">!</span><span>You cannot complete any transaction without uploading your documents.</span></div>

        @if ($flow['sample_resolution'] ?? false)
          <div class="sample-box">
            <div class="sample-icon">▤</div>
            <div class="upload-copy"><strong>Sample Board Resolution</strong><small>Note: this is a template to guide you</small></div>
            <a class="sample-download" href="{{ asset('assets/sample_board_resolution_letter.pdf') }}" target="_blank" rel="noopener">Download</a>
          </div>
        @endif
        @if ($flow['registration'] && ! $multi)
          <div class="form-group"><label>Enter CAC Registration Number <span class="required">*</span></label><input name="cac_regno" value="{{ $d('cac_regno') }}" placeholder="Enter 8-digit CAC Registration Number" inputmode="numeric" pattern="\d{8}" maxlength="8" title="Enter an 8-digit number" required></div>
          <div class="form-group"><label>Enter Date of Incorporation <span class="required">*</span></label><input type="date" name="date_of_incorporation" value="{{ $d('date_of_incorporation') }}" max="{{ now()->format('Y-m-d') }}" required></div>
        @endif
        @foreach ($flow['documents'] as $field => [$docLabel, $docRequired])
          @php $already = ($existingDocs ?? [])[$field] ?? null; @endphp
          <div class="form-group">
            <label>{{ $docLabel }} @if ($docRequired)<span class="required">*</span>@else<span class="optional">(optional)</span>@endif</label>
            <div class="upload-box">
              <div class="upload-icon"><svg width="26" height="26" viewBox="0 0 24 24" fill="none"><rect x="3" y="3" width="18" height="18" rx="4" fill="#a9bdf5"/><circle cx="9" cy="9" r="2" fill="#fff"/><path d="M4 18l5-5 3.5 3.5L16 13l4 4.5V18a3 3 0 01-3 3H7a3 3 0 01-3-3z" fill="#dfe8ff"/></svg></div>
              <div class="upload-copy">
                <strong>{{ $already ? 'Already uploaded ✓' : 'No file chosen' }}</strong>
                <small>{{ $already ? 'Choose a file below only if you want to replace it' : 'Click the upload button' }}</small>
              </div>
              <label class="upload-button" for="doc_{{ $field }}">Upload</label>
              <input id="doc_{{ $field }}" type="file" name="{{ $field }}" accept=".pdf,.jpg,.jpeg,.png" data-label="{{ $docLabel }}" @if ($docRequired && ! $already) data-required @endif>
            </div>
          </div>
        @endforeach
        <div class="errors" id="fileError" style="display:none"></div>
        <button type="submit">Save &amp; Proceed</button>
        <div class="skip">Don't have access to documents now?
            {{-- Shows /portal/businesses on hover (where Skip actually lands), but still submits
                 this form — with whatever was typed/uploaded — to the skip endpoint that saves
                 the draft, rather than a plain GET that would throw that away. --}}
            <a href="{{ route('portal.businesses.index') }}"
               onclick="event.preventDefault(); const f = document.getElementById('stepForm'); f.noValidate = true; f.action = @js(route('portal.businesses.onboarding.skip', $slug)); f.submit();"
               style="color:#062d68;font-weight:700;text-decoration:underline;cursor:pointer;">Skip</a>
        </div>
        <div class="skip">
            @if ($multi)
                <a href="{{ route('portal.businesses.onboarding.directors', $slug) }}">← Back to directors</a>
            @else
                <a href="{{ route('portal.businesses.index') }}" style="color:#062d68;font-weight:700;">← Back to business details</a>
            @endif
        </div>
      </form>
    @endif
  </main>
</div>
<div class="loading-overlay" id="loadingOverlay">
  <div class="loading-card"><div class="spinner"></div><h3 style="margin:0;color:#062d68">Loading...</h3></div>
</div>

<script>
  const form = document.getElementById('stepForm');
  const loadingOverlay = document.getElementById('loadingOverlay');

  @if ($screen === 'details')
  const stateSelect = document.getElementById('state');
  const lgaSelect = document.getElementById('lga');
  function digitsOnly(input, max) {
    input.addEventListener('input', () => { input.value = input.value.replace(/\D/g, '').slice(0, max); });
  }
  const phoneInput = document.getElementById('businessPhone');
  phoneInput.addEventListener('input', () => {
    let digits = phoneInput.value.replace(/\D/g, '');
    if (digits && digits[0] !== '0') digits = '0' + digits;
    phoneInput.value = digits.slice(0, 11);
  });
  (function () {
    const taxId = document.getElementById('taxId');
    taxId.addEventListener('input', () => { taxId.value = taxId.value.replace(/[^a-zA-Z0-9]/g, '').slice(0, 13); });
  })();
  document.querySelectorAll('input[name=years_in_business], input[name=years_at_office_location]').forEach(input => {
    input.addEventListener('input', () => {
      const digits = input.value.replace(/\D/g, '').slice(0, 3);
      input.value = digits === '' ? '' : Math.min(parseInt(digits, 10), 100);
    });
  });

  function loadLgas(selected) {
    lgaSelect.innerHTML = '<option value="">Select LGA</option>';
    if (! stateSelect.value) return;
    fetch('/lgas/' + encodeURIComponent(stateSelect.value))
      .then(r => r.json())
      .then(lgas => lgas.forEach(l => {
        const option = document.createElement('option');
        option.value = l; option.textContent = l; option.selected = l === selected;
        lgaSelect.appendChild(option);
      }));
  }
  stateSelect.addEventListener('change', () => loadLgas(''));
  loadLgas(lgaSelect.dataset.old);

  form.addEventListener('submit', () => { loadingOverlay.style.display = 'flex'; });
  @elseif ($screen === 'registration')
  const taxId = document.getElementById('taxId');
  taxId.addEventListener('input', () => { taxId.value = taxId.value.replace(/[^a-zA-Z0-9]/g, '').slice(0, 13); });
  form.addEventListener('submit', () => { loadingOverlay.style.display = 'flex'; });
  @elseif ($screen === 'directors')
  const directors = @json(collect($directors)->map(fn ($x) => \Illuminate\Support\Arr::except($x, ['valid_id_file']))->values());
  const oldDirector = @json($errors->any() && old('first_name') !== null ? session()->getOldInput() : null);
  const modal = document.getElementById('directorModal');
  const directorForm = document.getElementById('directorForm');
  const fileInput = document.getElementById('directorFile');
  const fileName = document.getElementById('directorFileName');
  const fileStatus = document.getElementById('directorFileStatus');
  const fields = ['first_name', 'last_name', 'email', 'phone', 'bvn', 'shares_held', 'nin', 'dob', 'gender', 'nationality', 'address', 'valid_id_type'];

  function openDirector(index, data) {
    directorForm.elements.index.value = index === null ? '' : index;
    fields.forEach(f => { directorForm.elements[f].value = data && data[f] != null ? data[f] : (f === 'nationality' ? 'Nigerian' : ''); });
    fileInput.value = '';
    const kept = index !== null && directors[index];
    fileName.textContent = kept ? (directors[index]._file_name || 'ID on file') : 'ID Card Upload';
    fileStatus.textContent = kept ? 'Upload a new file only to replace it' : 'Click the upload button';
    fileStatus.style.color = '';
    fileInput.required = ! kept;
    document.getElementById('directorModalTitle').textContent = kept ? 'Edit Business Director' : 'Add Business Director';
    modal.classList.add('open');
  }
  document.querySelectorAll('[data-add]').forEach(b => b.addEventListener('click', e => { e.preventDefault(); openDirector(null, null); }));
  document.querySelectorAll('[data-edit]').forEach(b => b.addEventListener('click', () => openDirector(parseInt(b.dataset.edit, 10), directors[b.dataset.edit])));
  modal.querySelectorAll('[data-close]').forEach(b => b.addEventListener('click', () => modal.classList.remove('open')));

  directorForm.querySelectorAll('[data-digits]').forEach(input => input.addEventListener('input', () => {
    let digits = input.value.replace(/\D/g, '');
    if ('zero' in input.dataset && digits && digits[0] !== '0') digits = '0' + digits;
    input.value = digits.slice(0, parseInt(input.dataset.digits, 10));
  }));
  directorForm.elements.shares_held.addEventListener('input', e => { if (parseFloat(e.target.value) > 100) e.target.value = 100; });

  fileInput.addEventListener('change', () => {
    const file = fileInput.files[0];
    let failure = '';
    if (file && ! /\.(pdf|jpe?g|png)$/i.test(file.name)) failure = 'Upload failed — use a PDF, JPG or PNG file';
    else if (file && file.size > 2 * 1024 * 1024) failure = 'Upload failed — file is larger than 2MB';
    fileName.textContent = file ? file.name : 'ID Card Upload';
    fileStatus.textContent = failure || (file ? 'Uploaded successfully ✓' : 'Click the upload button');
    fileStatus.style.color = failure ? '#d92d20' : (file ? '#0a9b5a' : '');
    if (failure) fileInput.value = '';
  });
  directorForm.addEventListener('submit', () => {
    const save = document.getElementById('directorSave');
    save.textContent = 'Saving...';
    save.style.opacity = '.7';
  });
  if (form) form.addEventListener('submit', () => { loadingOverlay.style.display = 'flex'; });
  if (oldDirector) openDirector(oldDirector.index === '' || oldDirector.index == null ? null : parseInt(oldDirector.index, 10), oldDirector);
  @else
  document.querySelectorAll('.upload-box input[type=file]').forEach(input => {
    const box = input.closest('.upload-box');
    const icon = box.querySelector('.upload-icon');
    const placeholder = icon.innerHTML;
    input.addEventListener('change', () => {
      let file = input.files && input.files[0];
      const status = box.querySelector('small');
      let failure = '';
      if (file && ! /\.(pdf|jpe?g|png)$/i.test(file.name)) failure = 'Upload failed — use a PDF, JPG or PNG file';
      else if (file && file.size > 5 * 1024 * 1024) failure = 'Upload failed — file is larger than 5MB';
      box.querySelector('strong').textContent = file ? file.name : 'No file chosen';
      status.textContent = failure || (file ? 'Uploaded successfully ✓' : 'Click the upload button');
      status.style.color = failure ? '#d92d20' : (file ? '#0a9b5a' : '');
      box.style.borderColor = failure ? '#f1a9a0' : (file ? '#a6e3c1' : '');
      if (failure) { input.value = ''; file = null; }
      if (file && file.type.startsWith('image/')) {
        const img = document.createElement('img');
        img.src = URL.createObjectURL(file);
        icon.replaceChildren(img);
      } else {
        icon.innerHTML = placeholder;
      }
    });
  });

  form.addEventListener('submit', function (event) {
    // "Skip" submits this same form (via formnovalidate + formaction) specifically so an
    // incomplete set of documents doesn't block it — only the normal Save & Proceed button
    // should ever be stopped by the required-files check below.
    if (event.submitter && event.submitter.formNoValidate) {
      loadingOverlay.style.display = 'flex';
      return;
    }
    const fileError = document.getElementById('fileError');
    const missing = Array.from(document.querySelectorAll('.upload-box input[data-required]')).filter(i => ! i.files.length);
    if (missing.length) {
      event.preventDefault();
      fileError.textContent = 'Please add: ' + missing.map(i => i.dataset.label.replace(/^Upload /, '')).join(', ') + '.';
      fileError.style.display = 'block';
      return;
    }
    fileError.style.display = 'none';
    loadingOverlay.style.display = 'flex';
  });
  @endif
</script>
</body>
</html>
