@extends('portal.layouts.app')
@section('title', 'Apply for ' . ucwords(str_replace('_', ' ', $loanType ?? 'invoice_discounting')))
@section('main_class', 'flex-1 min-h-0 overflow-hidden')

@php
    $answer        = fn (string $key) => old($key, $answers[$key] ?? '');
    $fileKey       = $fileKey ?? fn (string $k) => $k;
    $hasGuarantee  = $files->has($fileKey('signed_gurantee_letter'));
    $savedType     = $answer('guarantee_type') ?: 'personal';
    $stepWords     = ['one','two','three','four','five','six','seven','eight','nine','ten'];
    $currentStepWord = $stepWords[($currentStep ?? 4) - 1] ?? 'four';
    $prevStepWord  = $stepWords[($currentStep ?? 4) - 2] ?? 'three';
    $loanLabel     = \App\Services\Portal\BusinessLoanService::TYPES[$loanType ?? ''] ?? ucwords(str_replace('_', ' ', $loanType ?? 'Invoice Discounting'));
@endphp

@section('content')
<style>
    .invoice-workspace { display:grid; grid-template-columns:minmax(600px,1fr) 465px; height:100%; min-height:0; overflow:hidden; }
    .invoice-step { height:100%; overflow-y:auto; background:#fff; padding:60px 40px 55px; }
    .invoice-form { width:min(100%,575px); margin:0 auto; }
    .invoice-title { margin:0 0 7px; font-size:21px; line-height:1.25; font-weight:750; color:#080808; }
    .invoice-subtitle { margin:0 0 20px; color:#9a9a9a; font-size:12px; }
    .invoice-step-label { margin-bottom:8px; color:#5978ad; font-size:14px; }
    .invoice-progress { height:6px; margin-bottom:28px; display:flex; gap:2px; }
    .invoice-progress span { flex:1; border-radius:6px; background:#ededed; }
    .invoice-progress span.active { background:#a9c9ff; }
    .invoice-section-title { margin:0 0 8px; color:#080808; font-size:18px; font-weight:750; }
    .invoice-section-desc { margin:0 0 24px; color:#9a9a9a; font-size:12px; }
    .invoice-field { margin-top:22px; }
    .invoice-label { display:block; margin-bottom:7px; color:#101010; font-size:14px; line-height:1.2; }
    .invoice-required { color:#df1f28; }
    .invoice-control { box-sizing:border-box; width:100%; height:45px; border:1px solid transparent; border-radius:11px; background:#f0f4ff; padding:0 12px; color:#1d2b47; font:inherit; font-size:14px; outline:none; }
    .invoice-control:focus { box-shadow:0 0 0 3px #c6dafe; }
    .invoice-control::placeholder { color:#8a9cb7; opacity:1; }
    .invoice-select { appearance:none; background-image:linear-gradient(45deg,transparent 50%,#7988a2 50%),linear-gradient(135deg,#7988a2 50%,transparent 50%); background-position:calc(100% - 20px) 20px,calc(100% - 14px) 20px; background-size:6px 6px,6px 6px; background-repeat:no-repeat; }
    .fi-alert { display:flex; gap:12px; align-items:flex-start; border-radius:10px; background:#fff3c9; padding:13px 16px; font-size:12px; color:#435574; line-height:1.5; }
    .fi-alert-dot { color:#ffb800; font-size:17px; flex:none; margin-top:1px; }
    .guarantee-option { display:flex; align-items:center; justify-content:space-between; border-radius:17px; background:#f5f7ff; padding:18px 21px; margin-bottom:14px; cursor:pointer; border:2px solid transparent; transition:.15s; }
    .guarantee-option.selected { border-color:#062b70; }
    .guarantee-option b { display:block; color:#062b70; font-size:14px; }
    .guarantee-option small { display:block; color:#6c7fa5; margin-top:5px; font-size:13px; }
    .g-radio { width:21px; height:21px; border:2px solid #bbb; border-radius:50%; display:grid; place-items:center; flex:none; transition:.15s; }
    .g-radio.active { border-color:#062b70; }
    .g-radio.active:after { content:''; width:11px; height:11px; background:#062b70; border-radius:50%; display:block; }
    .guarantee-subheading { font-size:16px; font-weight:750; color:#062b70; margin:24px 0 16px; }
    .invoice-upload { display:flex; align-items:center; gap:14px; min-height:74px; border-radius:8px; background:#f0f4ff; padding:12px 18px; }
    .invoice-upload-icon { width:34px; height:34px; flex:none; color:#83aaf1; }
    .invoice-upload-copy { flex:1; min-width:0; }
    .invoice-upload-copy strong { display:block; color:#66718e; font-size:13px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .invoice-upload-copy small { display:block; margin-top:3px; color:#8296bd; font-size:11px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .invoice-upload-button { border:0; border-radius:7px; background:#d7e4ff; color:#082e70; padding:8px 17px; cursor:pointer; font:inherit; font-size:13px; }
    .invoice-upload-button:hover { background:#c7d9fb; }
    .invoice-upload-name { margin:7px 0 0; color:#16834a; font-size:13px; }
    .invoice-actions { display:flex; gap:16px; margin-top:32px; padding-bottom:20px; }
    .invoice-button { min-width:0; height:auto; border:0; border-radius:8px; cursor:pointer; font:inherit; font-size:14px; padding:11px 24px; }
    .invoice-button.previous { background:#b3d0ff; color:#082e70; text-decoration:none; display:grid; place-items:center; }
    .invoice-button.proceed { background:#062b70; color:#fff; }
    .invoice-button:disabled { cursor:not-allowed; opacity:.7; }
    .invoice-error { margin-top:7px; color:#df1f28; font-size:14px; }
    .invoice-checklist { background:#f1f5ff; padding:148px 32px 40px; height:100%; min-height:0; overflow-y:auto; box-sizing:border-box; }
    .checklist-art { margin-bottom:10px; }
    .checklist-title { margin:0 0 10px; color:#080808; font-size:20px; font-weight:750; }
    .checklist-desc { margin-bottom:32px; color:#a0a0a0; font-size:12px; }
    .checklist { list-style:none; padding:0; margin:0; }
    .checklist li { display:flex; align-items:center; gap:13px; min-height:45px; position:relative; color:#151515; font-size:14px; }
    .checklist li:not(:last-child):after { content:''; position:absolute; left:10px; top:31px; height:26px; width:3px; background:#d7e4ff; }
    .checklist li.done:not(:last-child):after { background:#092e71; }
    .check { width:21px; height:21px; border-radius:5px; background:#d7e4ff; color:#092e71; display:grid; place-items:center; font-weight:800; font-size:13px; z-index:1; flex:none; }
    .check.done-check { background:#092e71; color:#fff; }
    @media (max-width:850px) {
        .invoice-workspace { height:auto; overflow:visible; display:flex; flex-direction:column; }
        .invoice-step { padding:35px 20px 40px; }
        .invoice-checklist { height:auto; overflow:visible; padding:35px 24px; }
        .guarantee-tabs { flex-direction:column; }
        .invoice-button { flex:1; }
    }
</style>

<div class="invoice-workspace">
<main class="invoice-step" x-data="guaranteeStep(@js($savedType), {{ $hasGuarantee ? 'true' : 'false' }})">
    <div class="invoice-form">
        <h1 class="invoice-title">Apply for {{ $loanLabel }}</h1>
        <p class="invoice-subtitle">For regulatory compliance, please provide accurate information</p>

        <div class="invoice-step-label">Step {{ $currentStep ?? 4 }}</div>
        <div class="invoice-progress" aria-label="Application progress">
            @for ($i = 1; $i <= 5; $i++) <span class="{{ $i <= ($currentStep ?? 4) ? 'active' : '' }}"></span> @endfor
        </div>

        <h2 class="invoice-section-title">Guarantee Type</h2>

        <form method="POST" action="{{ route('portal.applications.section.save', [$loanType, $currentStepWord]) }}" enctype="multipart/form-data">
            @csrf

            <div class="fi-alert" style="margin-bottom:24px">
                <span class="fi-alert-dot">●</span>
                <span>To complete your approval, we require a guarantee to secure the facility. You can provide either a <strong>Corporate Guarantee</strong> or a <strong>Personal Guarantee</strong>.</span>
            </div>

            <div class="guarantee-option" :class="{ selected: type === 'personal' }" @click="type = 'personal'">
                <div>
                    <b>Personal Guarantee</b>
                    <small>A director personally guarantees the loan.</small>
                </div>
                <span class="g-radio" :class="{ active: type === 'personal' }"></span>
            </div>
            <div class="guarantee-option" :class="{ selected: type === 'corporate' }" @click="type = 'corporate'">
                <div>
                    <b>Corporate Guarantee</b>
                    <small>A registered company guarantees the loan.</small>
                </div>
                <span class="g-radio" :class="{ active: type === 'corporate' }"></span>
            </div>

            <input type="hidden" name="guarantee_type" :value="type">

            <div class="guarantee-subheading" x-text="type === 'personal' ? 'Personal Guarantee' : 'Corporate Guarantee'"></div>

            {{-- Personal Guarantee Fields --}}
            <div x-show="type === 'personal'" x-cloak>
                <div class="invoice-field">
                    <label class="invoice-label" for="full_name">Full Name <span class="invoice-required">*</span></label>
                    <input id="full_name" name="full_name" class="invoice-control" value="{{ $answer('full_name') }}" placeholder="Enter guarantor's full name"
                           pattern="[a-zA-Z' -]+" title="Letters only — no numbers" oninput="this.value = this.value.replace(/[^a-zA-Z' -]/g, '')">
                    @error('full_name') <div class="invoice-error">{{ $message }}</div> @enderror
                </div>
                <div class="invoice-field">
                    <label class="invoice-label" for="email">Email Address <span class="invoice-required">*</span></label>
                    <input id="email" name="email" type="email" class="invoice-control" value="{{ $answer('email') }}" placeholder="Enter email address">
                    @error('email') <div class="invoice-error">{{ $message }}</div> @enderror
                </div>
                <div class="invoice-field">
                    <label class="invoice-label" for="phone">Phone Number <span class="invoice-required">*</span></label>
                    <input id="phone" name="phone" type="tel" inputmode="numeric" maxlength="11" class="invoice-control" value="{{ $answer('phone') }}" placeholder="e.g., 08012345678" @input="$event.target.value = $event.target.value.replace(/\D/g,'').slice(0,11)">
                    @error('phone') <div class="invoice-error">{{ $message }}</div> @enderror
                </div>
                <div class="invoice-field">
                    <label class="invoice-label" for="role">Role / Position <span class="invoice-required">*</span></label>
                    <input id="role" name="role" class="invoice-control" value="{{ $answer('role') }}" placeholder="e.g., Director, Managing Partner">
                    @error('role') <div class="invoice-error">{{ $message }}</div> @enderror
                </div>
                <div class="invoice-field">
                    <label class="invoice-label" for="valid_id_type">Valid ID Type <span class="invoice-required">*</span></label>
                    <select id="valid_id_type" name="valid_id_type" class="invoice-control invoice-select">
                        <option value="">Select ID type</option>
                        @foreach (['NIN', 'Passport', "Driver's License", "Voter's Card"] as $idType)
                            <option value="{{ $idType }}" @selected($answer('valid_id_type') === $idType)>{{ $idType }}</option>
                        @endforeach
                    </select>
                    @error('valid_id_type') <div class="invoice-error">{{ $message }}</div> @enderror
                </div>
                <div class="invoice-field">
                    <label class="invoice-label" for="valid_id_value">ID Number <span class="invoice-required">*</span></label>
                    <input id="valid_id_value" name="valid_id_value" class="invoice-control" maxlength="20" value="{{ $answer('valid_id_value') }}" placeholder="Enter ID number">
                    @error('valid_id_value') <div class="invoice-error">{{ $message }}</div> @enderror
                </div>
            </div>

            {{-- Corporate Guarantee Fields --}}
            <div x-show="type === 'corporate'" x-cloak>
                <div class="invoice-field">
                    <label class="invoice-label" for="company_name">Company Name <span class="invoice-required">*</span></label>
                    <input id="company_name" name="company_name" class="invoice-control" value="{{ $answer('company_name') }}" placeholder="Enter company name">
                    @error('company_name') <div class="invoice-error">{{ $message }}</div> @enderror
                </div>
                <div class="invoice-field">
                    <label class="invoice-label" for="rcnumber">RC Number <span class="invoice-required">*</span></label>
                    <input id="rcnumber" name="rcnumber" class="invoice-control" maxlength="10" pattern="[a-zA-Z0-9 ]+" title="Letters, numbers and spaces only"
                           oninput="this.value = this.value.replace(/[^a-zA-Z0-9 ]/g, '')"
                           value="{{ $answer('rcnumber') }}" placeholder="e.g., RC1234567">
                    @error('rcnumber') <div class="invoice-error">{{ $message }}</div> @enderror
                </div>
                <div class="invoice-field">
                    <label class="invoice-label" for="tax">Tax Identification Number <span class="invoice-required">*</span></label>
                    <input id="tax" name="tax" class="invoice-control" maxlength="13" value="{{ $answer('tax') }}" placeholder="Enter TIN">
                    @error('tax') <div class="invoice-error">{{ $message }}</div> @enderror
                </div>
                <div class="invoice-field">
                    <label class="invoice-label" for="business_address">Business Address <span class="invoice-required">*</span></label>
                    <input id="business_address" name="business_address" class="invoice-control" value="{{ $answer('business_address') }}" placeholder="Enter business address">
                    @error('business_address') <div class="invoice-error">{{ $message }}</div> @enderror
                </div>
                <div class="invoice-field">
                    <label class="invoice-label" for="director_name">Director Name <span class="invoice-required">*</span></label>
                    <input id="director_name" name="director_name" class="invoice-control" value="{{ $answer('director_name') }}" placeholder="Enter director's full name"
                           pattern="[a-zA-Z' -]+" title="Letters only — no numbers"
                           oninput="this.value = this.value.replace(/[^a-zA-Z' -]/g, '')">
                    @error('director_name') <div class="invoice-error">{{ $message }}</div> @enderror
                </div>
                <div class="invoice-field">
                    <label class="invoice-label" for="director_email">Director Email <span class="invoice-required">*</span></label>
                    <input id="director_email" name="director_email" type="email" class="invoice-control" value="{{ $answer('director_email') }}" placeholder="Enter director's email">
                    @error('director_email') <div class="invoice-error">{{ $message }}</div> @enderror
                </div>
            </div>

            {{-- Signed Guarantee Letter --}}
            <div class="invoice-field" style="margin-top:28px">
                <label class="invoice-label">Upload Signed Guarantee Letter <span class="invoice-required">*</span></label>

                {{-- Download template card --}}
                <div style="display:flex;align-items:center;gap:14px;background:#f0f4ff;border-radius:10px;padding:14px 18px;margin-bottom:10px">
                    <div style="width:46px;height:46px;border-radius:50%;background:#e8b97a;display:grid;place-items:center;flex:none">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <rect x="4" y="2" width="16" height="20" rx="3" fill="#fff" fill-opacity=".3" stroke="#fff" stroke-width="1.5"/>
                            <path d="M8 7h8M8 11h8M8 15h5" stroke="#fff" stroke-width="1.8" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <div style="flex:1;min-width:0">
                        <strong style="display:block;color:#062b70;font-size:14px">Download Template</strong>
                        <small style="display:block;margin-top:3px;color:#8296bd;font-size:12px">Once signed, upload the completed guarantee below.</small>
                    </div>
                    <a href="{{ asset('assets/sample_guarantor_letter.pdf') }}" download
                       style="border:0;border-radius:8px;background:#062b70;color:#fff;padding:10px 22px;font-size:13px;font-weight:600;text-decoration:none;white-space:nowrap">
                        Download
                    </a>
                </div>

                <div class="invoice-upload">
                    <svg class="invoice-upload-icon" viewBox="0 0 72 72" fill="none" aria-hidden="true">
                        <rect x="10" y="8" width="52" height="56" rx="11" stroke="currentColor" stroke-width="5"/>
                        <path d="M24 36h24M24 48h16M24 24h24" stroke="currentColor" stroke-width="4.5" stroke-linecap="round"/>
                    </svg>
                    <div class="invoice-upload-copy">
                        <strong x-text="fileName || 'Upload Signed Guarantee Letter'"></strong>
                        <small x-text="fileNote">.pdf or .jpeg</small>
                    </div>
                    <label class="invoice-upload-button">Upload
                        <input type="file" name="signed_gurantee_letter" accept=".jpg,.jpeg,.png,.pdf"
                               style="position:absolute;width:1px;height:1px;opacity:0;overflow:hidden;" @change="selectFile($event)">
                    </label>
                </div>
                @if ($hasGuarantee)
                    <div class="invoice-upload-name">Document uploaded ✓</div>
                @endif
                <div x-show="fileError" x-text="fileError" class="invoice-error"></div>
                @error('signed_gurantee_letter') <div class="invoice-error">{{ $message }}</div> @enderror
            </div>

            <div class="invoice-actions pb-24">
                <a href="{{ route('portal.applications.section', [$loanType, $prevStepWord]) }}" class="invoice-button previous">Previous</a>
                <button type="submit" class="invoice-button proceed" :disabled="!ready">Proceed</button>
            </div>
        </form>
    </div>
</main>

<aside class="invoice-checklist">
    <div class="checklist-art">
        <svg width="80" height="80" viewBox="0 0 80 80" fill="none" aria-hidden="true">
            <rect x="12" y="8" width="56" height="64" rx="12" fill="#d7e4ff"/>
            <rect x="20" y="22" width="30" height="5" rx="2.5" fill="#a9c9ff"/>
            <rect x="20" y="33" width="40" height="5" rx="2.5" fill="#a9c9ff"/>
            <rect x="20" y="44" width="24" height="5" rx="2.5" fill="#a9c9ff"/>
            <circle cx="60" cy="60" r="16" fill="#062b70"/>
            <path d="M53 60l5 5 9-9" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    </div>
    <h2 class="checklist-title">Application Checklist</h2>
    <p class="checklist-desc">For regulatory compliance, please provide accurate information</p>
    <ul class="checklist">
        @php $checkStep = $currentStep ?? 4; @endphp
        <li class="done"><span class="check done-check">✓</span><span>Basic Loan Details</span></li>
        @foreach ($progress as $pKey => $pSection)
            @php
                $pIndex  = $loop->index + 2;
                $isDone  = $pIndex < $checkStep;
                $isCurr  = $pIndex === $checkStep;
            @endphp
            <li class="{{ $isDone ? 'done' : ($isCurr ? 'current' : '') }}">
                <span class="check {{ $isDone || $isCurr ? 'done-check' : '' }}">✓</span>
                <span style="{{ $isDone || $isCurr ? 'font-weight:750' : '' }}">{{ $pSection['label'] }}</span>
            </li>
        @endforeach
    </ul>
</aside>
</div>

@push('scripts')
<script>
function guaranteeStep(savedType, hasExistingDoc) {
    return {
        type: savedType || 'personal',
        fileName: '', fileNote: 'Signed copy of the guarantee letter', fileError: '',
        get ready() { return hasExistingDoc || this.fileName !== ''; },
        selectFile(event) {
            const file = event.target.files[0];
            if (!file) return;
            this.fileError = '';
            if (file.size > 10 * 1024 * 1024) { this.fileError = 'File too large (maximum 10MB).'; this.fileName = ''; return; }
            this.fileName = file.name;
            this.fileNote = 'File selected';
        },
    };
}
</script>
@endpush
@endsection
