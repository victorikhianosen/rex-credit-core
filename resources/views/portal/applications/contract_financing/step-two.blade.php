@extends('portal.layouts.app')
@section('title', $section['label'])
@section('main_class', 'flex-1 min-h-0 overflow-hidden')

@php
    $old = fn (string $key, $default = null) => $errors->any() ? old($key, $default) : $default;
    $method = $old('method', $answers['method'] ?? array_key_first($section['groups']));
    $currentSectionKey = $section['key'];
    $completedKeys = collect($progress)->filter(fn ($s) => $s['complete'])->keys()->toArray();
    $stepNum = $currentStep ?? 2;
    $totalSteps = count($progress) + 1;
    $stepPct = round($stepNum * 100 / $totalSteps);
    $stepWords = ['one','two','three','four','five','six','seven','eight','nine','ten'];
    $stepWord = fn(int $n) => $stepWords[$n - 1] ?? (string)$n;
    $loanTypeSlug = $loanType ?? $application->loan_type;
    $groupTabLabels = ['mbs' => 'Account Details', 'bank_statement_upload' => 'Upload Bank Statement'];
    $nigerianBanks = ['Access Bank','Citibank','Ecobank','Fidelity Bank','First Bank','First City Monument Bank (FCMB)','Guaranty Trust Bank (GTB)','Heritage Bank','Keystone Bank','Polaris Bank','Providus Bank','Stanbic IBTC','Standard Chartered Bank','Sterling Bank','Suntrust Bank','Union Bank','United Bank for Africa (UBA)','Unity Bank','Wema Bank','Zenith Bank'];
    $collateralTypes = ['Vehicle (Minimum year model 2008)','Real Estate (C of O, Lagos Only)','Cash Deposit (Rex Bank / RexCredit Only)','Settlement Account'];
    $fileMeta = function ($record) use ($fileUrl) {
        if (! $record || ! $record->file) {
            return [null, null, false];
        }
        $isImage = (bool) preg_match('/\.(jpe?g|png|gif|webp)$/i', $record->file);
        return [basename($record->file), $fileUrl ? $fileUrl($record->file) : null, $isImage];
    };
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
textarea.control{height:80px;padding:12px;resize:vertical}
.hint{font-size:11px;color:#4c5b75;margin-top:6px}
.btn{border:0;border-radius:8px;padding:11px 24px;cursor:pointer;font-weight:600;transition:.15s;font:inherit;font-size:14px}
.btn-primary{background:var(--navy);color:white}
.btn-primary:hover{background:#0b3a8e}
.btn-light{background:#b3d0ff;color:#092d6b}
.btn-light:hover{background:#9fc2ff}
@keyframes spin{to{transform:rotate(360deg)}}
.btn-soft{background:#dce7ff;color:#092d6b}
.cf-actions{display:flex;gap:16px;margin-top:32px}
.alert{border-radius:10px;padding:13px 16px;background:#fff3c9;color:#435574;font-size:12px;line-height:1.5;margin:0 0 26px;display:flex;gap:12px;align-items:center}
.alert .symbol{color:#ffb800;font-size:17px}
.upload-box{min-height:90px;border-radius:16px;background:#eef2ff;display:flex;align-items:center;padding:16px 20px;gap:16px;margin-top:7px}
.upload-icon{width:52px;height:52px;border-radius:10px;background:#d8e5ff;color:#8baef3;display:flex;align-items:center;justify-content:center;font-size:22px;flex:none;overflow:hidden}
.upload-icon img{width:100%;height:100%;object-fit:cover;border-radius:10px}
.upload-copy{flex:1;min-width:0;color:#64718f}
.upload-copy b{display:block;color:#5b6a8f;font-size:14px;font-weight:700;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.upload-copy small{font-size:12px;color:#8296bd;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;display:block;margin-top:2px}
.upload-copy .upload-ok{font-size:12px;color:#16834a;font-weight:600;display:block;margin-top:2px}
.upload-box .upload-btn{background:white;color:#607195;border-radius:8px;padding:9px 19px;border:0;cursor:pointer;font:inherit;font-size:13px;white-space:nowrap;box-shadow:0 1px 2px rgba(0,0,0,.05)}
.file-name{font-size:11px;color:#16834a;margin-top:5px}
.consent-check{appearance:none;-webkit-appearance:none;width:20px;height:20px;border-radius:6px;border:2px solid #b7c4e3;background:white;flex:none;cursor:pointer;display:grid;place-items:center;margin-top:1px}
.consent-check:checked{background:var(--navy);border-color:var(--navy)}
.consent-check:checked:after{content:'';width:11px;height:6px;border:2px solid white;border-top:0;border-right:0;transform:rotate(-45deg) translateY(-1px)}
.add-contract{display:flex;justify-content:flex-end;margin-top:12px}
.add-contract button{border-radius:7px;background:#dce7ff;color:#082c69;padding:10px 17px;border:0;cursor:pointer;font:inherit;font-size:13px}
.tabs{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:24px}
.tab{height:49px;border-radius:13px;background:#f0f4ff;color:#46536d;font-weight:700;border:0;cursor:pointer;font:inherit;font-size:14px}
.tab.active{background:#dce7ff;border:2px solid var(--navy);color:var(--navy)}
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

            @if ($section['grouped'])
                {{-- Grouped: Financial Info with tab switcher --}}
                <h2 class="section-title" style="font-size:16px;margin-bottom:17px">{{ $section['label'] }}</h2>
                <div x-data="{ tab: @js($method) }">
                    <div class="tabs">
                        @foreach ($section['groups'] as $groupKey => $fields)
                            <button type="button"
                                    @click="tab = @js($groupKey)"
                                    :class="tab === @js($groupKey) ? 'active' : ''"
                                    class="tab">{{ $groupTabLabels[$groupKey] ?? ucwords(str_replace('_', ' ', $groupKey)) }}</button>
                        @endforeach
                    </div>

                    @foreach ($section['groups'] as $groupKey => $fields)
                        <form x-show="tab === @js($groupKey)" x-cloak
                              method="POST"
                              action="{{ route('portal.applications.section.save', [$loanTypeSlug, $stepWord($stepNum)]) }}"
                              enctype="multipart/form-data"
                              x-data="uploadSection()">
                            @csrf
                            <input type="hidden" name="method" value="{{ $groupKey }}">

                            @if ($groupKey === 'mbs')
                                <div class="alert">
                                    <span class="symbol">●</span>
                                    <span>We'll securely retrieve your bank statements via our partner system (MBS). This helps us verify your financial standing without any extra uploads.</span>
                                </div>
                            @elseif ($groupKey === 'bank_statement_upload')
                                <p style="font-size:12px;margin:0 0 20px;color:#64718f">Upload your bank statement directly and skip the MBS verification step.</p>
                            @endif

                            @foreach ($fields as $field)
                                @php
                                    $name = $field['key'];
                                    $ftype = $field['type'];
                                    $value = $old($name, $answers[$name] ?? null);
                                    $fid = $groupKey . '_' . $name;
                                @endphp
                                <div class="field">
                                    <label for="{{ $fid }}">{{ $field['label'] }} @if($field['required'] ?? false)<span class="req">*</span>@endif</label>
                                    @if ($ftype === 'file')
                                        @php
                                            $uploadedRecord = $files->get($fileKey($name));
                                            $uploaded = (bool) $uploadedRecord;
                                            [$uploadedName, $uploadedUrl, $uploadedIsImage] = $fileMeta($uploadedRecord);
                                        @endphp
                                        <div class="upload-box" x-data="uploadBox(@js($fid), @js($uploaded), @js($uploadedName), @js($uploadedUrl), @js($uploadedIsImage))">
                                            <div class="upload-icon">
                                                <template x-if="previewUrl"><img :src="previewUrl" alt=""></template>
                                                <template x-if="!previewUrl"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="3"/><circle cx="9" cy="10" r="1.5"/><path d="M4 17l4.5-4.5a2 2 0 0 1 2.8 0L15 16l1.3-1.3a2 2 0 0 1 2.8 0L21 16.5"/></svg></template>
                                            </div>
                                            <div class="upload-copy">
                                                <b x-text="fileName || @js($field['label'])"></b>
                                                <small>.pdf or .jpeg</small>
                                                <span class="upload-ok" x-show="uploadOk && !uploading" x-cloak x-text="statusNote"></span>
                                            </div>
                                            <label class="upload-btn">
                                                {{ $uploaded ? 'Replace' : 'Upload' }}
                                                <input type="file" id="{{ $fid }}" name="{{ $name }}" accept=".jpg,.jpeg,.png,.pdf"
                                                       class="hidden" @change="pick($event)" :disabled="uploading">
                                            </label>
                                        </div>
                                    @elseif ($ftype === 'select' && $field['key'] === 'bank_name')
                                        <select name="{{ $name }}" id="{{ $fid }}" class="control">
                                            <option value="">Select a bank</option>
                                            @foreach ($nigerianBanks as $bank)
                                                <option @selected($value === $bank)>{{ $bank }}</option>
                                            @endforeach
                                        </select>
                                    @elseif ($ftype === 'select')
                                        <select name="{{ $name }}" id="{{ $fid }}" class="control">
                                            <option value="">Select</option>
                                            @foreach ($field['options'] ?? [] as $opt)
                                                <option @selected($value === $opt)>{{ $opt }}</option>
                                            @endforeach
                                        </select>
                                    @else
                                        <input id="{{ $fid }}" name="{{ $name }}"
                                               type="{{ match ($ftype) { 'number' => 'number', 'date' => 'date', 'email' => 'email', default => 'text' } }}"
                                               value="{{ $value }}"
                                               @if ($ftype === 'number') step="any" @endif
                                               @if ($field['key'] === 'account_name') placeholder="Auto-filled" readonly style="background:#e8edff" @endif
                                               class="control">
                                    @endif
                                    @error($name)<p class="hint" style="color:#e11d48">{{ $message }}</p>@enderror
                                </div>
                            @endforeach

                            <div class="cf-actions pb-24">
                                <a href="{{ $stepNum > 2 ? route('portal.applications.section', [$loanTypeSlug, $stepWord($stepNum - 1)]) : route('portal.applications.section', [$loanTypeSlug, 'one'], ['resume' => $application->id]) }}" class="btn btn-light">Previous</a>
                                <button type="submit" class="btn btn-primary">Proceed</button>
                            </div>
                        </form>
                    @endforeach
                </div>

            @elseif ($section['key'] === 'guarantee_type' || collect($section['groups']['_'] ?? [])->contains(fn ($f) => $f['key'] === 'guarantee_type'))
                {{-- Guarantee Type --}}
                <h2 class="section-title" style="font-size:16px;margin-bottom:16px">Guarantee Type</h2>
                <div x-data="{ gtype: @js($old('guarantee_type', $answers['guarantee_type'] ?? 'personal')) }">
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
                          enctype="multipart/form-data" x-data="uploadSection()">
                        @csrf
                        <input type="hidden" name="guarantee_type" :value="gtype">

                        {{-- Personal Guarantee --}}
                        <div x-show="gtype === 'personal'" x-cloak>
                            <h3 style="color:var(--navy);font-weight:750;margin:27px 0 16px">Personal Guarantee</h3>
                            @foreach ($section['groups']['_'] ?? [] as $field)
                                @if (!in_array($field['key'], ['guarantee_type', 'company_name', 'rc_number', 'tax_id', 'business_address', 'director_name', 'director_email']))
                                    @php $name = $field['key']; $ftype = $field['type']; $value = $old($name, $answers[$name] ?? null); @endphp
                                    <div class="field">
                                        <label>{{ $field['label'] }} @if($field['required'] ?? false)<span class="req">*</span>@endif</label>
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
                                            @php
                                                $uploadedRecord = $files->get($fileKey($name));
                                                $uploaded = (bool) $uploadedRecord;
                                                [$uploadedName, $uploadedUrl, $uploadedIsImage] = $fileMeta($uploadedRecord);
                                            @endphp
                                            <div class="upload-box" x-data="uploadBox(@js('pg_'.$name), @js($uploaded), @js($uploadedName), @js($uploadedUrl), @js($uploadedIsImage))">
                                                <div class="upload-icon">
                                                    <template x-if="previewUrl"><img :src="previewUrl" alt=""></template>
                                                    <template x-if="!previewUrl"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="3"/><circle cx="9" cy="10" r="1.5"/><path d="M4 17l4.5-4.5a2 2 0 0 1 2.8 0L15 16l1.3-1.3a2 2 0 0 1 2.8 0L21 16.5"/></svg></template>
                                                </div>
                                                <div class="upload-copy">
                                                    <b x-text="fileName || @js($field['label'])"></b>
                                                    <small>.pdf or .jpeg</small>
                                                    <span class="upload-ok" x-show="uploadOk && !uploading" x-cloak x-text="statusNote"></span>
                                                </div>
                                                <label class="upload-btn">Upload<input type="file" name="{{ $name }}" accept=".jpg,.jpeg,.png,.pdf" class="hidden" @change="pick($event)"></label>
                                            </div>
                                        @else
                                            @php $isPhone = $field['key'] === 'phone'; @endphp
                                            <input name="{{ $name }}"
                                                   type="{{ match ($ftype) { 'email' => 'email', 'number' => 'number', default => 'text' } }}"
                                                   value="{{ $value }}" class="control"
                                                   @if($isPhone) inputmode="numeric" maxlength="11" @input="$event.target.value = $event.target.value.replace(/\D/g,'').slice(0,11)" @endif
                                                   @if($field['key'] === 'full_name') pattern="[a-zA-Z' -]+" title="Letters only — no numbers" @input="$event.target.value = $event.target.value.replace(/[^a-zA-Z' -]/g,'')" @endif
                                                   placeholder="{{ match ($field['key']) { 'full_name' => 'Jumia Athens', 'email' => 'jumia@gmail.com', 'phone' => '08012345678', 'role' => 'e.g. CEO, Director', default => '' } }}">
                                        @endif
                                        @error($name)<p class="hint" style="color:#e11d48">{{ $message }}</p>@enderror
                                    </div>
                                @endif
                            @endforeach
                        </div>

                        {{-- Corporate Guarantee --}}
                        <div x-show="gtype === 'corporate'" x-cloak>
                            <h3 style="color:var(--navy);font-weight:750;margin:27px 0 16px">Corporate Guarantee</h3>
                            @foreach ($section['groups']['_'] ?? [] as $field)
                                @if (in_array($field['key'], ['company_name', 'rc_number', 'tax_id', 'business_address', 'director_name', 'director_email']) || $field['type'] === 'file')
                                    @php $name = $field['key']; $ftype = $field['type']; $value = $old($name, $answers[$name] ?? null); @endphp
                                    <div class="field">
                                        <label>{{ $field['label'] }} @if($field['required'] ?? false)<span class="req">*</span>@endif</label>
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
                                            @php
                                                $uploadedRecord = $files->get($fileKey($name));
                                                $uploaded = (bool) $uploadedRecord;
                                                [$uploadedName, $uploadedUrl, $uploadedIsImage] = $fileMeta($uploadedRecord);
                                            @endphp
                                            <div class="upload-box" x-data="uploadBox(@js('cg_'.$name), @js($uploaded), @js($uploadedName), @js($uploadedUrl), @js($uploadedIsImage))">
                                                <div class="upload-icon">
                                                    <template x-if="previewUrl"><img :src="previewUrl" alt=""></template>
                                                    <template x-if="!previewUrl"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="3"/><circle cx="9" cy="10" r="1.5"/><path d="M4 17l4.5-4.5a2 2 0 0 1 2.8 0L15 16l1.3-1.3a2 2 0 0 1 2.8 0L21 16.5"/></svg></template>
                                                </div>
                                                <div class="upload-copy">
                                                    <b x-text="fileName || @js($field['label'])"></b>
                                                    <small>.pdf or .jpeg</small>
                                                    <span class="upload-ok" x-show="uploadOk && !uploading" x-cloak x-text="statusNote"></span>
                                                </div>
                                                <label class="upload-btn">Upload<input type="file" name="{{ $name }}" accept=".jpg,.jpeg,.png,.pdf" class="hidden" @change="pick($event)"></label>
                                            </div>
                                        @else
                                            <input name="{{ $name }}"
                                                   type="{{ match ($ftype) { 'email' => 'email', 'number' => 'number', default => 'text' } }}"
                                                   value="{{ $value }}" class="control"
                                                   placeholder="{{ match ($field['key']) { 'company_name' => 'e.g. Jumia Ltd', 'rc_number' => 'RC1234567', 'tax_id' => '707398238934', 'business_address' => '775 Rolling Green Rd.', 'director_name' => 'John Doe', 'director_email' => 'john@company.com', default => '' } }}">
                                        @endif
                                        @error($name)<p class="hint" style="color:#e11d48">{{ $message }}</p>@enderror
                                    </div>
                                @endif
                            @endforeach
                        </div>

                        <div class="cf-actions pb-24">
                            <a href="{{ $stepNum > 2 ? route('portal.applications.section', [$loanTypeSlug, $stepWord($stepNum - 1)]) : route('portal.applications.section', [$loanTypeSlug, 'one'], ['resume' => $application->id]) }}" class="btn btn-light">Previous</a>
                            <button type="submit" class="btn btn-primary">Proceed</button>
                        </div>
                    </form>
                </div>

            @else
                {{-- Generic section: contract_details, collateral, domiciliation_letter, etc. --}}
                @php
                    $fields = $section['groups']['_'] ?? [];
                    $isCollateral = $section['key'] === 'collateral';
                    $isContractDetails = str_contains($section['key'], 'contract');
                @endphp
                <h2 class="section-title" style="font-size:16px">{{ $section['label'] }}</h2>

                @if ($isContractDetails)
                    <div class="alert">
                        <span class="symbol">●</span>
                        <span>Your business details will be autofilled from your pre-existing data</span>
                    </div>
                @endif

                @if ($isCollateral)
                    <div class="alert">
                        <span class="symbol">●</span>
                        <span>Upload documents of your proposed tangible collateral (e.g., vehicle, property, equipment). Receivables or LPOs are not accepted. All assets must be tangible and verifiable.</span>
                    </div>
                @endif

                <form method="POST" action="{{ route('portal.applications.section.save', [$loanTypeSlug, $stepWord($stepNum)]) }}"
                      enctype="multipart/form-data"
                      x-data="uploadSection()"
                      x-init="checkForm(); $el.addEventListener('input', () => checkForm()); $el.addEventListener('change', () => checkForm())">
                    @csrf

                    @foreach ($fields as $field)
                        @php
                            $name = $field['key'];
                            $ftype = $field['type'];
                            $value = $old($name, $answers[$name] ?? null);
                            $fid = $section['key'] . '_' . $name;
                        @endphp

                        @if ($ftype === 'checkbox')
                            <div style="display:flex;align-items:flex-start;gap:12px;margin:36px 0 26px;background:#f0f4ff;border-radius:10px;padding:13px 16px;font-size:12px;color:#435574">
                                <input type="checkbox" id="{{ $fid }}" name="{{ $name }}" value="1" class="consent-check"
                                       @checked($old($name, $answers[$name] ?? false))>
                                <label for="{{ $fid }}">By clicking the check box, you agree to the <a href="#" style="text-decoration:underline">Privacy Policy</a> and authorize Rex to securely review and store the uploaded documents for financing evaluation.</label>
                            </div>
                        @elseif ($ftype === 'file')
                            @php
                                $uploadedRecord = $files->get($fileKey($name));
                                $uploaded = (bool) $uploadedRecord;
                                [$uploadedName, $uploadedUrl, $uploadedIsImage] = $fileMeta($uploadedRecord);
                            @endphp
                            <div class="field">
                                <label>{{ $field['label'] }} @if($field['required'] ?? false)<span class="req">*</span>@endif</label>
                                @if ($isCollateral && $field['key'] === 'proof_of_collateral')
                                    <div class="alert" style="background:#edfff5;color:#16a05b;margin-bottom:8px">
                                        <span>Our internal valuation partner will assess the value of your collateral.</span>
                                    </div>
                                @endif
                                <div class="upload-box" x-data="uploadBox(@js($fid), @js($uploaded), @js($uploadedName), @js($uploadedUrl), @js($uploadedIsImage))">
                                    <div class="upload-icon">
                                        <template x-if="previewUrl"><img :src="previewUrl" alt=""></template>
                                        <template x-if="!previewUrl"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="3"/><circle cx="9" cy="10" r="1.5"/><path d="M4 17l4.5-4.5a2 2 0 0 1 2.8 0L15 16l1.3-1.3a2 2 0 0 1 2.8 0L21 16.5"/></svg></template>
                                    </div>
                                    <div class="upload-copy">
                                        <b x-text="fileName || @js($field['label'])"></b>
                                        <small>{{ $field['hint'] ?? '.pdf or .jpeg' }}</small>
                                        <span class="upload-ok" x-show="uploadOk && !uploading" x-cloak x-text="statusNote"></span>
                                    </div>
                                    <label class="upload-btn">
                                        {{ $uploaded ? 'Replace' : 'Upload' }}
                                        <input type="file" id="{{ $fid }}" name="{{ $name }}" accept=".jpg,.jpeg,.png,.pdf"
                                               class="hidden" @change="pick($event)" :disabled="uploading">
                                    </label>
                                </div>
                                @if ($isContractDetails && $field['key'] === 'contract_agreement')
                                    {{-- No real document extraction happens — contract value/period are
                                         always filled in manually below; this just tells the customer why. --}}
                                    <p x-show="uploadOk && !uploading" x-cloak style="font-size:12px;color:#435574;margin-top:7px">Could not read the contract value and period — please enter them below</p>
                                @endif
                            </div>
                            @if ($isContractDetails && $field['key'] === 'contract_agreement')
                                <div id="extra-contracts-container"></div>
                                <div class="add-contract">
                                    <button type="button" onclick="addExtraContract()">＋ &nbsp;Add another contract agreement</button>
                                </div>
                            @endif

                        @elseif ($ftype === 'select' && ($field['key'] === 'collateral_type' || $field['key'] === 'type'))
                            <div class="field">
                                <label for="{{ $fid }}">{{ $field['label'] }} @if($field['required'] ?? false)<span class="req">*</span>@endif</label>
                                <select id="{{ $fid }}" name="{{ $name }}" class="control">
                                    <option value="">e.g., Property, Equipment</option>
                                    @foreach ($collateralTypes as $ct)
                                        <option @selected($value === $ct)>{{ $ct }}</option>
                                    @endforeach
                                    @foreach ($field['options'] ?? [] as $opt)
                                        @if (!in_array($opt, $collateralTypes))
                                            <option @selected($value === $opt)>{{ $opt }}</option>
                                        @endif
                                    @endforeach
                                </select>
                                @error($name)<p class="hint" style="color:#e11d48">{{ $message }}</p>@enderror
                            </div>
                        @elseif ($ftype === 'select')
                            <div class="field">
                                <label for="{{ $fid }}">{{ $field['label'] }} @if($field['required'] ?? false)<span class="req">*</span>@endif</label>
                                <select id="{{ $fid }}" name="{{ $name }}" class="control">
                                    <option value="">Select</option>
                                    @foreach ($field['options'] ?? [] as $opt)
                                        <option @selected($value === $opt)>{{ $opt }}</option>
                                    @endforeach
                                </select>
                                @error($name)<p class="hint" style="color:#e11d48">{{ $message }}</p>@enderror
                            </div>
                        @elseif ($ftype === 'textarea')
                            <div class="field">
                                <label for="{{ $fid }}">{{ $field['label'] }} @if($field['required'] ?? false)<span class="req">*</span>@endif</label>
                                <textarea id="{{ $fid }}" name="{{ $name }}" class="control"
                                          placeholder="{{ $isCollateral ? 'Describe the property, equipment...' : '' }}">{{ $value }}</textarea>
                                @error($name)<p class="hint" style="color:#e11d48">{{ $message }}</p>@enderror
                            </div>
                        @else
                            <div class="field">
                                <label for="{{ $fid }}">{{ $field['label'] }} @if($field['required'] ?? false)<span class="req">*</span>@endif</label>
                                @if ($ftype === 'number' && str_contains(strtolower($field['label']), 'value'))
                                    @php
                                        $rawVal = $old($name, $answers[$name] ?? '');
                                        $displayVal = $rawVal !== '' ? number_format((float) $rawVal, 2) : '';
                                    @endphp
                                    <div style="display:flex;align-items:center;gap:0;background:#f0f4ff;border-radius:11px;overflow:hidden;border:1px solid transparent">
                                        <span style="padding:0 10px;color:#8a9cb7;font-weight:700;font-size:14px">₦</span>
                                        <input id="{{ $fid }}_display" type="text" inputmode="numeric"
                                               value="{{ $displayVal }}" placeholder="0.00"
                                               oninput="formatContractValue(this, '{{ $fid }}_hidden')"
                                               style="height:45px;flex:1;border:0;background:transparent;outline:none;color:#1d2b47;font:inherit;font-size:14px;padding:0 12px 0 0">
                                        <input type="hidden" id="{{ $fid }}_hidden" name="{{ $name }}" value="{{ $rawVal }}">
                                    </div>
                                @else
                                    <input id="{{ $fid }}" name="{{ $name }}"
                                           type="{{ match ($ftype) { 'number' => 'number', 'date' => 'date', 'email' => 'email', default => 'text' } }}"
                                           value="{{ $value }}" class="control"
                                           @if ($ftype === 'number') step="any" @endif
                                           placeholder="{{ match ($field['key']) { 'counterparty' => 'Who awarded the contract?', 'contract_type' => 'Enter contract type', 'execution_period' => 'e.g., 3 months', default => '' } }}">
                                @endif
                                @error($name)<p class="hint" style="color:#e11d48">{{ $message }}</p>@enderror
                            </div>
                        @endif
                    @endforeach

                    <p id="step-two-summary-error" style="display:none;color:#e11d48;font-size:13px;margin:0 0 16px">Please complete all fields, upload required documents and check consent.</p>

                    <div class="cf-actions pb-24" style="margin-top:48px">
                        <a href="{{ $stepNum > 2 ? route('portal.applications.section', [$loanTypeSlug, $stepWord($stepNum - 1)]) : route('portal.applications.section', [$loanTypeSlug, 'one'], ['resume' => $application->id]) }}" class="btn btn-light">Previous</a>
                        <button type="submit" class="btn btn-primary" id="proceed-btn"
                                style="padding:11px 24px;opacity:.45;cursor:not-allowed" disabled>Proceed</button>
                    </div>
                </form>
            @endif
        </div>
    </main>

    {{-- Right: Checklist --}}
    <aside class="right-panel">
        <div class="checklist-art">📋</div>
        <h2 class="checklist-title">Application Checklist</h2>
        <p class="checklist-desc">For regulatory compliance, please provide accurate information</p>
        <ul class="checklist">
            {{-- Step 1 always done when we're on section pages --}}
            <li class="done">
                <span class="check done-check">✓</span>
                <span style="font-weight:750">Basic Loan Details</span>
            </li>
            @foreach ($progress as $pKey => $pSection)
                @php
                    $pIndex = $loop->index + 2; // step index: step2, step3...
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
const _pickedFiles = {};
function uploadBox(id, initialUploaded = false, initialName = '', initialUrl = '', initialIsImage = false) {
    return {
        fileName: initialName, statusNote: initialUploaded ? 'Document uploaded! ✅' : '', statusColor: 'color:#8296bd',
        uploadOk: initialUploaded, uploading: false, previewUrl: initialIsImage ? initialUrl : '',
        pick(e) {
            const file = e.target.files[0];
            if (!file) return;
            this.fileName = file.name;
            const ok = file.size <= 5 * 1024 * 1024;
            this.uploadOk = ok;
            this.statusNote = ok ? 'Document uploaded! ✅' : 'File too large (max 5MB)';
            this.statusColor = ok ? 'color:#16834a' : 'color:#e11d48';
            if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
            this.previewUrl = (ok && file.type.startsWith('image/')) ? URL.createObjectURL(file) : '';
            if (ok) { _pickedFiles[id] = true; checkFormGlobal(); }
        },
    };
}
function checkFormGlobal() {
    const form = document.querySelector('form[enctype]');
    const btn = document.getElementById('proceed-btn');
    if (!btn || !form) return;
    const inputs = form.querySelectorAll(
        'input:not([type=hidden]):not([type=file]):not([type=checkbox]), select, textarea'
    );
    const allFilled = Array.from(inputs).every(el => {
        const v = el.value.trim();
        if (v === '' || v === '0' || v === '0.00') return false;
        return true;
    });
    const checkbox = form.querySelector('input[type=checkbox]');
    const checkboxOk = checkbox ? checkbox.checked : true;
    // Required file inputs must have been picked
    const requiredFileInputs = form.querySelectorAll('input[type=file]');
    const filesOk = Array.from(requiredFileInputs).every(el => {
        // only check inputs that belong to required fields (have an id)
        return el.id ? !!_pickedFiles[el.id] || (el.closest('.upload-box') && el.closest('.upload-box').querySelector('small[style*="16834a"]')) : true;
    });
    const ok = allFilled && checkboxOk && filesOk;
    btn.disabled = !ok;
    btn.style.opacity = ok ? '1' : '.45';
    btn.style.cursor = ok ? 'pointer' : 'not-allowed';
    const summaryError = document.getElementById('step-two-summary-error');
    if (summaryError) summaryError.style.display = ok ? 'none' : 'block';
}
function uploadSection() {
    return {
        checkForm() { checkFormGlobal(); }
    };
}
function formatContractValue(input, hiddenId) {
    const raw = input.value.replace(/[^\d.]/g, '').replace(/^(\d*\.?\d{0,2}).*$/, '$1');
    const parts = raw.split('.');
    parts[0] = parts[0] ? parseInt(parts[0], 10).toLocaleString('en-NG') : '';
    input.value = parts.length > 1 ? parts[0] + '.' + parts[1] : parts[0];
    document.getElementById(hiddenId).value = raw;
}
let _extraContractIdx = 0;
function addExtraContract() {
    _extraContractIdx++;
    const idx = _extraContractIdx;
    const container = document.getElementById('extra-contracts-container');
    const wrap = document.createElement('div');
    wrap.className = 'field';
    wrap.style.marginTop = '12px';
    wrap.id = 'ec-wrap-' + idx;
    wrap.innerHTML = `
        <div class="upload-box">
            <div class="upload-icon">📄</div>
            <div class="upload-copy">
                <b id="ec-name-${idx}">Upload signed contract</b>
                <small id="ec-note-${idx}">.pdf or .jpeg</small>
            </div>
            <label class="upload-btn">Upload
                <input type="file" name="contract_agreement_extra[]" accept=".jpg,.jpeg,.png,.pdf" class="hidden"
                    onchange="(function(e,i){const f=e.target.files[0];if(!f)return;document.getElementById('ec-name-'+i).textContent=f.name;document.getElementById('ec-note-'+i).textContent=f.size<=5*1024*1024?'File selected':'File too large (max 5MB)';})(event,${idx})">
            </label>
            <button type="button" onclick="document.getElementById('ec-wrap-${idx}').remove()"
                style="background:none;border:none;cursor:pointer;padding:4px;color:#e11d48;flex:none" title="Remove">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/>
                </svg>
            </button>
        </div>`;
    container.appendChild(wrap);
}
</script>
@endpush
@endsection
