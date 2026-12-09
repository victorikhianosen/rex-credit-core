@extends('portal.layouts.app')
@section('title', $section['label'])
@section('main_class', 'flex-1 min-h-0 overflow-hidden')

@php
    $stepNum = $currentStep ?? 2;
    $totalSteps = count($progress) + 1;
    $stepPct = round($stepNum * 100 / $totalSteps);
    $stepWords = ['one','two','three','four','five','six','seven','eight','nine','ten'];
    $stepWord = fn(int $n) => $stepWords[$n - 1] ?? (string)$n;
    $loanTypeSlug = $loanType ?? $application->loan_type;
    $fields = $section['groups']['_'] ?? [];
    // 'RCnumber' (exact case) is the schema's actual key for this loan type — kept alongside
    // the generic rc_number/rcnumber aliases so this still works if another loan type's
    // schema uses a different casing/underscore convention for the same field.
    $corporateKeys = ['company_name', 'RCnumber', 'rc_number', 'rcnumber', 'tax_id', 'tax', 'business_address', 'director_name', 'director_email'];
    $old = fn (string $key, $default = null) => $errors->any() ? old($key, $default) : $default;
    $initialGtype = $old('guarantee_type', $answers['guarantee_type'] ?? 'personal');
    // Fields required regardless of schema's required flag
    $personalReqKeys  = ['full_name', 'email', 'phone', 'role', 'valid_id', 'valid_id_value', 'guarantee_letter', 'signed_gurantee_letter'];
    $corporateReqKeys = ['company_name', 'RCnumber', 'rc_number', 'rcnumber', 'tax_id', 'tax', 'business_address', 'director_name', 'director_email', 'guarantee_letter', 'signed_gurantee_letter'];
    $forceReq = fn(string $key, string $gtype) => $gtype === 'personal'
        ? in_array($key, $personalReqKeys)
        : in_array($key, $corporateReqKeys);
@endphp

@section('content')
<style>
:root{--navy:#062b70;--blue:#a9c9ff;--pale:#eff4ff;--panel:#f1f5ff;--text:#17294c;--muted:#71809b;--border:#d5def1}
.workspace{display:grid;grid-template-columns:minmax(600px,1fr) 465px;height:100%;min-height:0;overflow:hidden}
.main-panel{padding:60px 40px 55px;display:flex;justify-content:center;background:white;height:100%;min-height:0;overflow-y:auto;overscroll-behavior:contain;scrollbar-gutter:stable}
.form-wrap{width:min(100%,575px)}
.right-panel{background:#f1f5ff;padding:148px 32px 40px;height:100%;min-height:0;overflow-y:auto;overscroll-behavior:contain;scrollbar-gutter:stable;position:relative}
.page-title{font-size:21px;line-height:1.25;font-weight:750;color:#080808;margin:0 0 7px}
.sub-title{font-size:12px;color:#9a9a9a;margin:0 0 20px}
.step-label{color:#5978ad;font-size:14px;margin-bottom:8px}
.cf-progress{height:6px;background:#eee;border-radius:10px;overflow:hidden;margin-bottom:28px}
.cf-progress>span{height:100%;display:block;background:#a9c9ff;border-radius:10px;transition:width .25s}
.section-title{font-size:18px;font-weight:750;margin:0 0 27px;color:#080808}
.field{margin-bottom:26px}
.field label{display:block;font-size:14px;color:#101010;margin-bottom:7px}
.req{color:#e11d48}
.control{height:45px;width:100%;border:1px solid transparent;border-radius:11px;background:#f0f4ff;padding:0 12px;color:#1d2b47;outline:none;font:inherit;font-size:14px}
.control:focus{border-color:#9ab9f8;box-shadow:0 0 0 3px #dce8ff}
select.control{appearance:auto}
.hint{font-size:11px;color:#4c5b75;margin-top:6px}
.btn{border:0;border-radius:8px;padding:11px 24px;cursor:pointer;font-weight:600;transition:.15s;font:inherit;font-size:14px}
.btn-primary{background:var(--navy);color:white}
.btn-primary:hover{background:#0b3a8e}
.btn-light{background:#b3d0ff;color:#092d6b}
.btn-light:hover{background:#9fc2ff}
.cf-actions{display:flex;gap:16px;margin-top:32px}
.alert{border-radius:10px;padding:13px 16px;background:#fff3c9;color:#435574;font-size:12px;line-height:1.5;margin:0 0 26px;display:flex;gap:12px;align-items:center}
.alert .symbol{color:#ffb800;font-size:17px}
.upload-box{height:74px;border-radius:8px;background:#f0f4ff;display:flex;align-items:center;padding:12px 18px;gap:14px;margin-top:7px}
.upload-icon{width:34px;height:34px;border-radius:8px;background:#d8e5ff;color:#8baef3;display:flex;align-items:center;justify-content:center;font-size:18px;flex:none}
.upload-copy{flex:1;min-width:0;color:#64718f}
.upload-copy b{display:block;color:#66718e;font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.upload-copy small{font-size:11px;color:#8296bd;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;display:block}
.upload-box .upload-btn{background:white;color:#607195;border-radius:7px;padding:8px 17px;border:0;cursor:pointer;font:inherit;font-size:13px;white-space:nowrap}
.file-name{font-size:11px;color:#16834a;margin-top:5px}
.guarantee-option{border-radius:17px;background:#f5f7ff;padding:18px 21px;display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;cursor:pointer;border:2px solid transparent}
.guarantee-option.selected{border-color:var(--navy)}
.guarantee-option b{color:var(--navy);font-size:14px}
.guarantee-option small{display:block;color:#6c7fa5;margin-top:5px}
.radio{width:21px;height:21px;border:2px solid #bbb;border-radius:50%;display:grid;place-items:center}
.selected .radio{border-color:var(--navy)}
.selected .radio:after{content:'';width:11px;height:11px;background:var(--navy);border-radius:50%}
.checklist-art{font-size:65px;line-height:1;margin-bottom:10px}
.checklist-title{font-size:20px;font-weight:750;margin:0 0 10px;color:#080808}
.checklist-desc{font-size:12px;color:#a0a0a0;margin-bottom:32px}
.checklist{list-style:none;padding:0;margin:0}
.checklist li{display:flex;align-items:center;gap:13px;min-height:45px;position:relative;font-size:14px;color:#151515}
.checklist li:not(:last-child):after{content:'';position:absolute;left:10px;top:31px;height:26px;width:3px;background:transparent}
.checklist li.done:not(:last-child):after,.checklist li.current:not(:last-child):after{background:#092e71}
.check{width:21px;height:21px;background:#d7e4ff;border-radius:5px;color:#092e71;display:grid;place-items:center;font-weight:800;font-size:13px;z-index:1;flex:none}
.check.done-check,.check.current-check{background:#092e71;color:white}
@media(max-width:1150px){.workspace{grid-template-columns:minmax(0,1fr) 340px}.right-panel{padding:100px 24px 35px}.main-panel{padding-left:28px;padding-right:28px}}
@media(max-width:850px){.workspace{height:auto;overflow:visible;display:flex;flex-direction:column}.main-panel,.right-panel{height:auto;overflow:visible}.main-panel{padding:35px 20px 40px;order:1}.right-panel{order:2;padding:35px 24px}}
</style>

<div class="workspace">
    <main class="main-panel">
        <div class="form-wrap">
            <h1 class="page-title">Apply for {{ ucwords(str_replace('_', ' ', $application->loan_type)) }}</h1>
            <p class="sub-title">For regulatory compliance, please provide accurate information</p>

            <div class="step-label">Step {{ $stepNum }}</div>
            <div class="cf-progress"><span style="width:{{ $stepPct }}%"></span></div>

            <h2 class="section-title" style="font-size:16px;margin-bottom:16px">Guarantee Type</h2>

            {{-- Single Alpine scope handles type selection + readiness check --}}
            <div x-data="guaranteeForm(@js($initialGtype))" @cf-file-picked.window="onPick($event)">

                <div class="alert">
                    <span class="symbol">●</span>
                    <span>To complete your approval, we require a guarantee to secure the facility. You can provide either a <strong>Corporate Guarantee</strong> or a <strong>Personal Guarantee</strong>.</span>
                </div>

                <div @click="gtype = 'personal'" :class="gtype === 'personal' ? 'selected' : ''" class="guarantee-option">
                    <div><b>Personal Guarantee</b><small>A director personally guarantees the loan.</small></div>
                    <span class="radio"></span>
                </div>
                <div @click="gtype = 'corporate'" :class="gtype === 'corporate' ? 'selected' : ''" class="guarantee-option">
                    <div><b>Corporate Guarantee</b><small>A registered company guarantees the loan.</small></div>
                    <span class="radio"></span>
                </div>

                <form method="POST" action="{{ route('portal.applications.section.save', [$loanTypeSlug, $stepWord($stepNum)]) }}"
                      enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="guarantee_type" :value="gtype">

                    {{-- Personal Guarantee --}}
                    <div x-show="gtype === 'personal'" x-cloak data-gtype="personal">
                        <h3 style="color:var(--navy);font-weight:750;margin:27px 0 16px">Personal Guarantee</h3>
                        @foreach ($fields as $field)
                            @if (in_array($field['key'], ['guarantee_type', ...$corporateKeys])) @continue @endif
                            @php $name = $field['key']; $ftype = $field['type']; $value = $old($name, $answers[$name] ?? null); $isReq = $forceReq($name, 'personal'); @endphp
                            <div class="field">
                                <label>{{ $field['label'] }} @if($isReq)<span class="req">*</span>@endif</label>
                                @if ($ftype === 'file')
                                    @php $isGuaranteeTemplate = str_contains(strtolower($field['label']), 'guarantee'); @endphp
                                    @if ($isGuaranteeTemplate)
                                        <div class="upload-box" style="background:#fff4e0;margin-bottom:10px">
                                            <div class="upload-icon" style="background:#f3b16d;color:white">📄</div>
                                            <div class="upload-copy">
                                                <b style="color:var(--navy)">Download Template</b>
                                                <small>Once signed, upload the completed guarantee below.</small>
                                            </div>
                                            <a href="{{ asset('assets/sample_guarantor_letter.pdf') }}" download class="btn btn-primary" style="padding:8px 14px;font-size:12px;border-radius:7px;text-decoration:none">Download</a>
                                        </div>
                                    @endif
                                    @php $uploaded = $fileExists($name); $fid = 'pg_'.$name; @endphp
                                    <div class="upload-box" x-data="uploadBox(@js($fid))"
                                         @if($isReq) data-req-file data-file-id="{{ $fid }}" data-prefilled="{{ $uploaded ? '1' : '0' }}" @endif>
                                        <div class="upload-icon">📄</div>
                                        <div class="upload-copy">
                                            <b x-text="fileName || @js($field['label'])"></b>
                                            <small x-text="statusNote || '.pdf or .jpeg'"></small>
                                            @if ($uploaded)<small style="color:#16834a">Uploaded ✓</small>@endif
                                        </div>
                                        <label class="upload-btn">{{ $uploaded ? 'Replace' : 'Upload' }}<input type="file" :name="gtype === 'personal' ? @js($name) : null" accept=".jpg,.jpeg,.png,.pdf" class="hidden" @change="pick($event)"></label>
                                    </div>
                                    <div x-show="uploadOk && !uploading" class="file-name">File selected ✓</div>
                                @elseif ($ftype === 'select')
                                    <select name="{{ $name }}" class="control"
                                            @if($isReq) data-req @endif @change="onInput()">
                                        <option value="">Select</option>
                                        @foreach ($field['options'] ?? [] as $opt)
                                            <option @selected($value === $opt)>{{ $opt }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    @php $isPhone = $field['key'] === 'phone'; $isEmail = $ftype === 'email' || $field['key'] === 'email'; @endphp
                                    <input name="{{ $name }}"
                                           type="{{ $isEmail ? 'email' : ($ftype === 'number' ? 'number' : 'text') }}"
                                           value="{{ $value }}" class="control"
                                           @if($isReq) data-req @endif
                                           @if($isPhone) data-validate="phone11" inputmode="numeric" maxlength="11"
                                               @input="$event.target.value = $event.target.value.replace(/\D/g,'').slice(0,11); onInput()"
                                           @elseif($isEmail) data-validate="email" @input="onInput()"
                                           @elseif($field['key'] === 'full_name') pattern="[a-zA-Z' -]+" title="Letters only — no numbers"
                                               @input="$event.target.value = $event.target.value.replace(/[^a-zA-Z' -]/g,''); onInput()"
                                           @else @input="onInput()" @endif
                                           @if($field['key'] === 'valid_id_value') maxlength="20" @endif
                                           placeholder="{{ match ($field['key']) { 'full_name' => 'e.g. John Doe', 'email' => 'john@gmail.com', 'phone' => '08012345678', 'role' => 'e.g. CEO, Director', default => '' } }}">
                                    @if($isPhone)
                                        <p x-show="!ready || $el.previousElementSibling?.value" x-cloak style="font-size:11px;margin-top:5px"
                                           :style="$el.previousElementSibling?.value?.replace(/\D/g,'').length === 11 ? 'color:#16834a' : 'color:#e11d48'"
                                           x-text="$el.previousElementSibling?.value?.replace(/\D/g,'').length === 11 ? '✓ Valid' : 'Must be 11 digits'"></p>
                                    @endif
                                    @if($isEmail)
                                        <p x-show="!ready || $el.previousElementSibling?.value" x-cloak style="font-size:11px;margin-top:5px"
                                           :style="/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test($el.previousElementSibling?.value||'') ? 'color:#16834a' : 'color:#e11d48'"
                                           x-text="/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test($el.previousElementSibling?.value||'') ? '✓ Valid email' : 'Enter a valid email address'"></p>
                                    @endif
                                @endif
                                @error($name)<p class="hint" style="color:#e11d48">{{ $message }}</p>@enderror
                            </div>
                        @endforeach
                    </div>

                    {{-- Corporate Guarantee --}}
                    <div x-show="gtype === 'corporate'" x-cloak data-gtype="corporate">
                        <h3 style="color:var(--navy);font-weight:750;margin:27px 0 16px">Corporate Guarantee</h3>
                        @foreach (collect($fields)->sortBy(fn ($f) => $f['type'] === 'file' ? 1 : 0) as $field)
                            @if ($field['key'] === 'guarantee_type') @continue @endif
                            @if (!in_array($field['key'], $corporateKeys) && $field['type'] !== 'file') @continue @endif
                            @php $name = $field['key']; $ftype = $field['type']; $value = $old($name, $answers[$name] ?? null); $isReq = $forceReq($name, 'corporate'); @endphp
                            <div class="field">
                                <label>{{ $field['label'] }} @if($isReq)<span class="req">*</span>@endif</label>
                                @if ($ftype === 'file')
                                    @php $isGuaranteeTemplate = str_contains(strtolower($field['label']), 'guarantee'); @endphp
                                    @if ($isGuaranteeTemplate)
                                        <div class="upload-box" style="background:#fff4e0;margin-bottom:10px">
                                            <div class="upload-icon" style="background:#f3b16d;color:white">📄</div>
                                            <div class="upload-copy">
                                                <b style="color:var(--navy)">Download Template</b>
                                                <small>Once signed, upload the completed guarantee below.</small>
                                            </div>
                                            <a href="{{ asset('assets/sample_guarantor_letter.pdf') }}" download class="btn btn-primary" style="padding:8px 14px;font-size:12px;border-radius:7px;text-decoration:none">Download</a>
                                        </div>
                                    @endif
                                    @php $uploaded = $fileExists($name); $fid = 'cg_'.$name; @endphp
                                    <div class="upload-box" x-data="uploadBox(@js($fid))"
                                         @if($isReq) data-req-file data-file-id="{{ $fid }}" data-prefilled="{{ $uploaded ? '1' : '0' }}" @endif>
                                        <div class="upload-icon">📄</div>
                                        <div class="upload-copy">
                                            <b x-text="fileName || @js($field['label'])"></b>
                                            <small x-text="statusNote || '.pdf or .jpeg'"></small>
                                            @if ($uploaded)<small style="color:#16834a">Uploaded ✓</small>@endif
                                        </div>
                                        <label class="upload-btn">{{ $uploaded ? 'Replace' : 'Upload' }}<input type="file" :name="gtype === 'corporate' ? @js($name) : null" accept=".jpg,.jpeg,.png,.pdf" class="hidden" @change="pick($event)"></label>
                                    </div>
                                    <div x-show="uploadOk && !uploading" class="file-name">File selected ✓</div>
                                @else
                                    @php $isRc = in_array($field['key'], ['RCnumber', 'rc_number', 'rcnumber'], true); $isTax = in_array($field['key'], ['tax_id', 'tax'], true); @endphp
                                    <input name="{{ $name }}"
                                           type="{{ match ($ftype) { 'email' => 'email', 'number' => 'number', default => 'text' } }}"
                                           value="{{ $value }}" class="control"
                                           @if($isReq) data-req @endif
                                           @if($field['key'] === 'director_name') pattern="[a-zA-Z' -]+" title="Letters only — no numbers"
                                               @input="$event.target.value = $event.target.value.replace(/[^a-zA-Z' -]/g,''); onInput()"
                                           @elseif($isRc) pattern="[a-zA-Z0-9 ]+" title="Letters, numbers and spaces only"
                                               @input="$event.target.value = $event.target.value.replace(/[^a-zA-Z0-9 ]/g,''); onInput()"
                                           @else @input="onInput()" @endif
                                           @if($isRc) maxlength="10" @elseif($isTax) maxlength="13" @endif
                                           placeholder="{{ match ($field['key']) { 'company_name' => 'e.g. Jumia Ltd', 'RCnumber', 'rc_number', 'rcnumber' => 'RC1234567', 'tax_id', 'tax' => '707398238934', 'business_address' => '775 Rolling Green Rd.', 'director_name' => 'John Doe', 'director_email' => 'john@company.com', default => '' } }}">
                                @endif
                                @error($name)<p class="hint" style="color:#e11d48">{{ $message }}</p>@enderror
                            </div>
                        @endforeach
                    </div>

                    <div class="cf-actions pb-32">
                        <a href="{{ $stepNum > 2 ? route('portal.applications.section', [$loanTypeSlug, $stepWord($stepNum - 1)]) : route('portal.applications.section', [$loanTypeSlug, 'one'], ['resume' => $application->id]) }}" class="btn btn-light">Previous</a>
                        <button type="submit" class="btn btn-primary"
                                :disabled="!ready"
                                :style="ready ? '' : 'opacity:.45;cursor:not-allowed'">Proceed</button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <aside class="right-panel">
        <div class="checklist-art">📋</div>
        <h2 class="checklist-title">Application Checklist</h2>
        <p class="checklist-desc">For regulatory compliance, please provide accurate information</p>
        <ul class="checklist">
            <li class="done">
                <span class="check done-check">✓</span>
                <span style="font-weight:750">Basic Loan Details</span>
            </li>
            @foreach ($progress as $pKey => $pSection)
                @php
                    $pIndex = $loop->index + 2;
                    $isDone = $pIndex < $stepNum;
                    $isCurrent = $pIndex === $stepNum;
                @endphp
                <li class="{{ $isDone ? 'done' : ($isCurrent ? 'current' : '') }}">
                    <span class="check {{ $isDone || $isCurrent ? 'done-check' : '' }}">✓</span>
                    <span style="{{ $isDone || $isCurrent ? 'font-weight:750' : '' }}">{{ $pSection['label'] }}</span>
                </li>
            @endforeach
        </ul>
    </aside>
</div>

@push('scripts')
<script>
function uploadBox(id) {
    return {
        fileName: '', statusNote: '', statusColor: 'color:#8296bd', uploadOk: false, uploading: false,
        pick(e) {
            const file = e.target.files[0];
            if (!file) return;
            this.fileName = file.name;
            const ok = file.size <= 5 * 1024 * 1024;
            this.uploadOk = ok;
            this.statusNote = ok ? 'File selected' : 'File too large (max 5MB)';
            this.statusColor = ok ? 'color:#16834a' : 'color:#e11d48';
            window.dispatchEvent(new CustomEvent('cf-file-picked', {detail: {id, ok}}));
        },
    };
}

function guaranteeForm(initialGtype) {
    return {
        gtype: initialGtype,
        filePicks: {},
        ready: false,

        checkReady() {
            const section = document.querySelector(`[data-gtype="${this.gtype}"]`);
            if (!section) { this.ready = false; return; }

            const textOk = [...section.querySelectorAll('[data-req]')].every(el => {
                const v = (el.value || '').trim();
                if (!v) return false;
                if (el.dataset.validate === 'phone11') return v.replace(/\D/g, '').length === 11;
                if (el.dataset.validate === 'email')   return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v);
                return true;
            });

            const fileOk = [...section.querySelectorAll('[data-req-file]')].every(el => {
                const id = el.dataset.fileId;
                return this.filePicks[id] === true || el.dataset.prefilled === '1';
            });

            this.ready = textOk && fileOk;
        },

        onInput() { this.checkReady(); },

        onPick(e) {
            this.filePicks[e.detail.id] = e.detail.ok;
            this.filePicks = {...this.filePicks};
            this.checkReady();
        },

        init() {
            this.$watch('gtype', () => this.$nextTick(() => this.checkReady()));
            this.$nextTick(() => this.checkReady());
        },
    };
}
</script>
@endpush
@endsection
