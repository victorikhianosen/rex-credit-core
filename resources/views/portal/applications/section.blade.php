@extends('portal.layouts.app')
@section('title', $section['label'])
@section('main_class', 'flex-1 min-h-0 overflow-hidden')

@php
    $method = old('method', $answers['method'] ?? array_key_first($section['groups']));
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
.btn-primary:hover:not(:disabled){background:#0b3a8e}
.btn-primary:disabled{background:#8195bb;cursor:not-allowed;opacity:1}
.btn-light{background:#b3d0ff;color:#092d6b}
.btn-light:hover{background:#9fc2ff}
.btn-soft{background:#dce7ff;color:#092d6b}
.cf-actions{display:flex;gap:16px;margin-top:32px}
@keyframes spin{to{transform:rotate(360deg)}}
.alert{border-radius:10px;padding:13px 16px;background:#fff3c9;color:#435574;font-size:12px;line-height:1.5;margin:0 0 26px;display:flex;gap:12px;align-items:center}
.alert .symbol{color:#ffb800;font-size:17px}
.upload-box{height:74px;border-radius:8px;background:#f0f4ff;display:flex;align-items:center;padding:12px 18px;gap:14px;margin-top:7px}
.upload-icon{width:34px;height:34px;border-radius:8px;background:#d8e5ff;color:#8baef3;display:flex;align-items:center;justify-content:center;font-size:18px;flex:none}
.upload-copy{flex:1;min-width:0;color:#64718f}
.upload-copy b{display:block;color:#66718e;font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.upload-copy small{font-size:11px;color:#8296bd;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;display:block}
.upload-box .upload-btn{background:white;color:#607195;border-radius:7px;padding:8px 17px;border:0;cursor:pointer;font:inherit;font-size:13px;white-space:nowrap}
.file-name{font-size:11px;color:#16834a;margin-top:5px}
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
                        @php
                            $groupFileUploaded = collect($fields)->where('type', 'file')
                                ->contains(fn ($f) => $files->has($fileKey($f['key'])));
                            $formXData = $groupKey === 'mbs'
                                ? 'mbsForm(' . json_encode([
                                    'accountName' => old('account_name', $answers['account_name'] ?? ''),
                                    'phone'       => old('phone', $answers['phone'] ?? ''),
                                    'enquiryUrl'  => route('portal.applications.name-enquiry'),
                                  ]) . ')'
                                : 'uploadSection(' . json_encode($groupFileUploaded) . ')';
                        @endphp
                        <form x-show="tab === @js($groupKey)" x-cloak
                              method="POST"
                              action="{{ route('portal.applications.section.save', [$loanTypeSlug, $stepWord($stepNum)]) }}"
                              enctype="multipart/form-data"
                              x-data="{{ $formXData }}"
                              @if ($groupKey === 'mbs') @bank-code.window="onBankCode($event.detail)" @endif
                              @if ($groupKey !== 'mbs') @upload-selected="fileSelected = true" @endif>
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
                                    $value = old($name, $answers[$name] ?? null);
                                    $fid = $groupKey . '_' . $name;
                                @endphp
                                <div class="field">
                                    <label for="{{ $fid }}">{{ $field['label'] }} @if($field['required'] ?? false)<span class="req">*</span>@endif</label>
                                    @if ($ftype === 'file')
                                        @php $uploaded = $files->has($fileKey($name)); @endphp
                                        <div class="upload-box" x-data="uploadBox(@js($fid))">
                                            <div class="upload-icon">📄</div>
                                            <div class="upload-copy">
                                                <b :class="fileName ? (uploadOk ? 'text-green-700' : '') : ''"
                                                   x-text="fileName || @js($field['label'])"></b>
                                                <small x-text="statusNote || '.pdf or .jpeg'"></small>
                                                @if ($uploaded)<small style="color:#16834a">Document uploaded ✓</small>@endif
                                            </div>
                                            <label class="upload-btn">
                                                {{ $uploaded ? 'Replace' : 'Upload' }}
                                                <input type="file" id="{{ $fid }}" name="{{ $name }}" accept=".jpg,.jpeg,.png,.pdf"
                                                       class="hidden" @change="pick($event)" :disabled="uploading">
                                            </label>
                                        </div>
                                        <div x-show="uploadOk && !uploading" class="file-name">File selected ✓</div>
                                    @elseif ($field['key'] === 'bank_name')
                                        @php
                                            $bankObjects = !empty($field['options'])
                                                ? array_map(fn($o) => ['name' => $o, 'code' => ''], $field['options'])
                                                : (!empty($bankList)
                                                    ? collect($bankList)->sortBy('name')->values()->all()
                                                    : array_map(fn($n) => ['name' => $n, 'code' => ''], $nigerianBanks));
                                        @endphp
                                        <div x-data="{
                                            open: false,
                                            search: '',
                                            selected: @js($value ?? ''),
                                            banks: @js($bankObjects),
                                            get filtered() { return this.search.length < 1 ? this.banks : this.banks.filter(b => b.name.toLowerCase().includes(this.search.toLowerCase())); },
                                            pick(b) { this.selected = b.name; this.open = false; this.search = ''; this.$dispatch('bank-code', b.code || ''); },
                                        }" class="relative" @click.outside="open = false">
                                            <button type="button" @click="open = !open"
                                                    class="control flex items-center justify-between text-left"
                                                    :class="selected ? 'text-[#1d2b47]' : 'text-[#8a9cb7]'">
                                                <span x-text="selected || 'Select a bank'"></span>
                                                <svg class="w-4 h-4 text-slate-400 flex-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                            </button>
                                            <input type="hidden" name="{{ $name }}" :value="selected">
                                            <div x-show="open" x-cloak
                                                 class="absolute z-30 w-full mt-1 bg-white border border-slate-200 rounded-xl shadow-lg overflow-hidden">
                                                <div class="p-2 border-b border-slate-100">
                                                    <input type="text" x-model="search" x-ref="searchInput"
                                                           x-init="$watch('open', v => v && $nextTick(() => $refs.searchInput.focus()))"
                                                           placeholder="Search bank..." autocomplete="off"
                                                           class="w-full px-3 py-2 text-sm rounded-lg bg-slate-50 border border-slate-200 outline-none focus:border-blue-300">
                                                </div>
                                                <div class="max-h-52 overflow-y-auto">
                                                    <template x-for="b in filtered" :key="b.name">
                                                        <div @click="pick(b)" x-text="b.name"
                                                             :class="selected === b.name ? 'bg-blue-50 font-semibold text-[#062b70]' : 'text-slate-700'"
                                                             class="px-4 py-2.5 text-sm cursor-pointer hover:bg-slate-50 transition"></div>
                                                    </template>
                                                    <div x-show="filtered.length === 0" class="px-4 py-3 text-sm text-slate-400">No bank found</div>
                                                </div>
                                            </div>
                                        </div>
                                    @elseif ($ftype === 'select')
                                        <select name="{{ $name }}" id="{{ $fid }}" class="control">
                                            <option value="">Select</option>
                                            @foreach ($field['options'] ?? [] as $opt)
                                                <option @selected($value === $opt)>{{ $opt }}</option>
                                            @endforeach
                                        </select>
                                    @else
                                        @if ($field['key'] === 'account_name' && $groupKey === 'mbs')
                                        <input type="hidden" name="{{ $name }}" :value="accountName">
                                        <input id="{{ $fid }}" type="text"
                                               :value="accountName" placeholder="Auto-filled"
                                               readonly style="background:#e8edff;cursor:not-allowed"
                                               class="control">
                                        <div x-show="accountVerified" style="font-size:12px;color:#16834a;margin-top:5px">✓ Account verified</div>
                                        @elseif ($field['key'] === 'account_number' && $groupKey === 'mbs')
                                        <div style="position:relative">
                                            <input id="{{ $fid }}" name="{{ $name }}" type="text"
                                                   value="{{ $value }}" maxlength="10" inputmode="numeric"
                                                   @input.debounce.800ms="onAccountNumber($event.target.value)"
                                                   style="padding-right:40px"
                                                   class="control">
                                            <div x-show="enquiring" style="position:absolute;right:12px;top:50%;transform:translateY(-50%)">
                                                <svg style="width:18px;height:18px;animation:spin 1s linear infinite;color:#5978ad" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg>
                                            </div>
                                        </div>
                                        @elseif ($field['key'] === 'phone' && $groupKey === 'mbs')
                                        <input id="{{ $fid }}" name="{{ $name }}" type="text"
                                               :value="phone" maxlength="11" inputmode="numeric"
                                               placeholder="08XXXXXXXXX"
                                               @input="onPhone($event.target.value)"
                                               class="control">
                                        <div x-show="phoneError" x-text="phoneError" style="font-size:12px;color:#e11d48;margin-top:5px"></div>
                                        @else
                                        <input id="{{ $fid }}" name="{{ $name }}"
                                               type="{{ match ($ftype) { 'number' => 'number', 'date' => 'date', 'email' => 'email', default => 'text' } }}"
                                               value="{{ $value }}"
                                               @if ($ftype === 'number') step="any" @endif
                                               @if ($field['key'] === 'account_name') placeholder="Auto-filled" readonly style="background:#e8edff" @endif
                                               class="control">
                                        @endif
                                    @endif
                                    @error($name)<p class="hint" style="color:#e11d48">{{ $message }}</p>@enderror
                                </div>
                            @endforeach

                            @if ($groupKey === 'mbs')
                                <input type="hidden" name="bank_code" :value="bankCode">
                                <div x-show="enquiryError" x-text="enquiryError" style="font-size:13px;color:#e11d48;background:#fff0f0;border:1px solid #fcc;border-radius:8px;padding:10px 14px;margin-bottom:16px"></div>
                            @endif
                            <div class="cf-actions">
                                <a href="{{ $stepNum > 2 ? route('portal.applications.section', [$loanTypeSlug, $stepWord($stepNum - 1)]) : route('portal.applications.section', [$loanTypeSlug, 'one'], ['resume' => $application->id]) }}" class="btn btn-light">Previous</a>
                                <button type="submit" class="btn btn-primary"
                                    @if ($groupKey === 'mbs') :disabled="!canProceed" style="transition:.15s"
                                    @else :disabled="!fileSelected" :style="!fileSelected ? 'opacity:.45;cursor:not-allowed' : ''" @endif>Proceed</button>
                            </div>
                        </form>
                    @endforeach
                </div>

            @elseif ($section['key'] === 'guarantee_type' || collect($section['groups']['_'] ?? [])->contains(fn ($f) => $f['key'] === 'guarantee_type'))
                {{-- Guarantee Type --}}
                <h2 class="section-title" style="font-size:16px;margin-bottom:16px">Guarantee Type</h2>
                <div x-data="guaranteeForm(@js(old('guarantee_type', $answers['guarantee_type'] ?? 'personal')), @js($answers))">
                    <div class="alert">
                        <span class="symbol">●</span>
                        <span>To complete your approval, we require a guarantee to secure the facility. You can provide either a <strong>Corporate Guarantee</strong> or a <strong>Personal Guarantee</strong>.</span>
                    </div>

                    <div @click="selectType('personal')" :class="gtype === 'personal' ? 'selected' : ''" class="guarantee-option">
                        <div><b>Personal Guarantee</b><small>A director personally guarantees the loan.</small></div>
                        <span class="radio"></span>
                    </div>
                    <div @click="selectType('corporate')" :class="gtype === 'corporate' ? 'selected' : ''" class="guarantee-option">
                        <div><b>Corporate Guarantee</b><small>A registered company guarantees the loan.</small></div>
                        <span class="radio"></span>
                    </div>

                    <form method="POST" action="{{ route('portal.applications.section.save', [$loanTypeSlug, $stepWord($stepNum)]) }}"
                          enctype="multipart/form-data" x-ref="gform"
                          @input="checkReady($refs.gform)" @change="checkReady($refs.gform)">
                        @csrf
                        <input type="hidden" name="guarantee_type" :value="gtype">

                        {{-- Personal Guarantee --}}
                        <div x-show="gtype === 'personal'" x-cloak>
                            <h3 style="color:var(--navy);font-weight:750;margin:27px 0 16px">Personal Guarantee</h3>
                            @foreach ($section['groups']['_'] ?? [] as $field)
                                @if (!in_array($field['key'], ['guarantee_type', 'company_name', 'rc_number', 'tax_id', 'business_address', 'director_name', 'director_email']))
                                    @php $name = $field['key']; $ftype = $field['type']; $value = old($name, $answers[$name] ?? null); @endphp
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
                                            @php $uploaded = $files->has($fileKey($name)); @endphp
                                            <div class="upload-box" x-data="uploadBox(@js('pg_'.$name))">
                                                <div class="upload-icon">📄</div>
                                                <div class="upload-copy">
                                                    <b x-text="fileName || @js($field['label'])"></b>
                                                    <small x-text="statusNote || '.pdf or .jpeg'"></small>
                                                    @if ($uploaded)<small style="color:#16834a">Uploaded ✓</small>@endif
                                                </div>
                                                <label class="upload-btn">Upload<input type="file" name="{{ $name }}" accept=".jpg,.jpeg,.png,.pdf" class="hidden" @change="pick($event)"></label>
                                            </div>
                                            <div x-show="uploadOk && !uploading" class="file-name">File selected ✓</div>
                                        @else
                                            <input name="{{ $name }}"
                                                   type="{{ match ($ftype) { 'email' => 'email', 'number' => 'number', default => 'text' } }}"
                                                   value="{{ $value }}" class="control"
                                                   @if($field['key'] === 'phone') maxlength="11" inputmode="numeric" @input="$event.target.value = $event.target.value.replace(/\D/g,'').slice(0,11)" @endif
                                                   @if($field['key'] === 'full_name') pattern="[a-zA-Z' -]+" title="Letters only — no numbers" @input="$event.target.value = $event.target.value.replace(/[^a-zA-Z' -]/g,'')" @endif
                                                   placeholder="{{ match ($field['key']) { 'full_name' => 'Jumia Athens', 'email' => 'jumia@gmail.com', 'phone' => '08XXXXXXXXX', 'role' => 'e.g. CEO, Director', default => '' } }}">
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
                                    @php $name = $field['key']; $ftype = $field['type']; $value = old($name, $answers[$name] ?? null); @endphp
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
                                            @php $uploaded = $files->has($fileKey($name)); @endphp
                                            <div class="upload-box" x-data="uploadBox(@js('cg_'.$name))">
                                                <div class="upload-icon">📄</div>
                                                <div class="upload-copy">
                                                    <b x-text="fileName || @js($field['label'])"></b>
                                                    <small x-text="statusNote || '.pdf or .jpeg'"></small>
                                                    @if ($uploaded)<small style="color:#16834a">Uploaded ✓</small>@endif
                                                </div>
                                                <label class="upload-btn">Upload<input type="file" name="{{ $name }}" accept=".jpg,.jpeg,.png,.pdf" class="hidden" @change="pick($event)"></label>
                                            </div>
                                            <div x-show="uploadOk && !uploading" class="file-name">File selected ✓</div>
                                        @else
                                            <input name="{{ $name }}"
                                                   type="{{ match ($ftype) { 'email' => 'email', 'number' => 'number', default => 'text' } }}"
                                                   value="{{ $value }}" class="control"
                                                   @if ($field['key'] === 'director_name') pattern="[a-zA-Z' -]+" title="Letters only — no numbers"
                                                       oninput="this.value = this.value.replace(/[^a-zA-Z' -]/g, '')"
                                                   @elseif ($field['key'] === 'rc_number') pattern="[a-zA-Z0-9 ]+" title="Letters, numbers and spaces only" maxlength="10"
                                                       oninput="this.value = this.value.replace(/[^a-zA-Z0-9 ]/g, '')"
                                                   @elseif ($field['key'] === 'tax_id') maxlength="13" @endif
                                                   placeholder="{{ match ($field['key']) { 'company_name' => 'e.g. Jumia Ltd', 'rc_number' => 'RC1234567', 'tax_id' => '707398238934', 'business_address' => '775 Rolling Green Rd.', 'director_name' => 'John Doe', 'director_email' => 'john@company.com', default => '' } }}">
                                        @endif
                                        @error($name)<p class="hint" style="color:#e11d48">{{ $message }}</p>@enderror
                                    </div>
                                @endif
                            @endforeach
                        </div>

                        <div class="cf-actions">
                            <a href="{{ $stepNum > 2 ? route('portal.applications.section', [$loanTypeSlug, $stepWord($stepNum - 1)]) : route('portal.applications.section', [$loanTypeSlug, 'one'], ['resume' => $application->id]) }}" class="btn btn-light">Previous</a>
                            <button type="submit" class="btn btn-primary" :disabled="!canProceed" style="transition:.15s">Proceed</button>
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
                      x-data="uploadSection()">
                    @csrf

                    @foreach ($fields as $field)
                        @php
                            $name = $field['key'];
                            $ftype = $field['type'];
                            $value = old($name, $answers[$name] ?? null);
                            $fid = $section['key'] . '_' . $name;
                        @endphp

                        @if ($ftype === 'checkbox')
                            <div style="display:flex;align-items:flex-start;gap:12px;margin-bottom:26px;background:#f0f4ff;border-radius:10px;padding:13px 16px;font-size:12px;color:#435574">
                                <input type="checkbox" id="{{ $fid }}" name="{{ $name }}" value="1" style="margin-top:3px;width:16px;height:16px"
                                       @checked(old($name, $answers[$name] ?? false))>
                                <label for="{{ $fid }}">By clicking the check box, you agree to the <a href="#" style="text-decoration:underline">Privacy Policy</a> and authorize Rex to securely review and store the uploaded documents for financing evaluation.</label>
                            </div>
                        @elseif ($ftype === 'file')
                            @php $uploaded = $files->has($fileKey($name)); @endphp
                            <div class="field">
                                <label>{{ $field['label'] }} @if($field['required'] ?? false)<span class="req">*</span>@endif</label>
                                @if ($isCollateral && $field['key'] === 'proof_of_collateral')
                                    <div class="alert" style="background:#edfff5;color:#16a05b;margin-bottom:8px">
                                        <span>Our internal valuation partner will assess the value of your collateral.</span>
                                    </div>
                                @endif
                                <div class="upload-box" x-data="uploadBox(@js($fid))">
                                    <div class="upload-icon">📄</div>
                                    <div class="upload-copy">
                                        <b :class="fileName ? (uploadOk ? '' : '') : ''"
                                           x-text="fileName || @js($field['label'])"></b>
                                        <small x-text="statusNote || '.pdf or .jpeg'"></small>
                                        @if ($uploaded)<small style="color:#16834a">Uploaded ✓</small>@endif
                                    </div>
                                    <label class="upload-btn">
                                        {{ $uploaded ? 'Replace' : 'Upload' }}
                                        <input type="file" id="{{ $fid }}" name="{{ $name }}" accept=".jpg,.jpeg,.png,.pdf"
                                               class="hidden" @change="pick($event)" :disabled="uploading">
                                    </label>
                                </div>
                                <div x-show="uploadOk && !uploading" class="file-name">File selected ✓</div>
                            </div>
                            @if ($isContractDetails && $field['key'] === 'contract_agreement')
                                <div class="add-contract">
                                    <button type="button">＋ &nbsp;Add another contract agreement</button>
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
                                    <div style="display:flex;align-items:center;gap:0;background:#f0f4ff;border-radius:11px;overflow:hidden;border:1px solid transparent">
                                        <span style="padding:0 10px;color:#8a9cb7;font-weight:700;font-size:14px">₦</span>
                                        <input id="{{ $fid }}" name="{{ $name }}" type="number" step="0.01" value="{{ $value }}" placeholder="0.00"
                                               style="height:45px;flex:1;border:0;background:transparent;outline:none;color:#1d2b47;font:inherit;font-size:14px;padding:0 12px 0 0">
                                    </div>
                                @else
                                    <input id="{{ $fid }}" name="{{ $name }}"
                                           type="{{ match ($ftype) { 'number' => 'number', 'date' => 'date', 'email' => 'email', default => 'text' } }}"
                                           value="{{ $value }}" class="control"
                                           @if ($ftype === 'number') step="any" @endif
                                           @if ($field['key'] === 'valid_id_value') maxlength="20" @endif
                                           @if (in_array($field['key'], ['RCnumber', 'rc_number', 'rcnumber'], true)) maxlength="10" pattern="[a-zA-Z0-9 ]+" title="Letters, numbers and spaces only"
                                               oninput="this.value = this.value.replace(/[^a-zA-Z0-9 ]/g, '')"
                                           @elseif (in_array($field['key'], ['tax_id', 'tax'], true)) maxlength="13" @endif
                                           @if ($field['key'] === 'director_name') pattern="[a-zA-Z' -]+" title="Letters only — no numbers"
                                               oninput="this.value = this.value.replace(/[^a-zA-Z' -]/g, '')" @endif
                                           placeholder="{{ match ($field['key']) { 'counterparty' => 'Who awarded the contract?', 'contract_type' => 'Enter contract type', 'execution_period' => 'e.g., 3 months', default => '' } }}">
                                @endif
                                @error($name)<p class="hint" style="color:#e11d48">{{ $message }}</p>@enderror
                            </div>
                        @endif
                    @endforeach

                    <div class="cf-actions">
                        <a href="{{ $stepNum > 2 ? route('portal.applications.section', [$loanTypeSlug, $stepWord($stepNum - 1)]) : route('portal.applications.section', [$loanTypeSlug, 'one'], ['resume' => $application->id]) }}" class="btn btn-light">Previous</a>
                        <button type="submit" class="btn btn-primary">Proceed</button>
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
            if (ok) this.$dispatch('upload-selected');
        },
    };
}
function uploadSection(alreadyUploaded) { return { fileSelected: !!alreadyUploaded }; }

function guaranteeForm(gtype, answers) {
    const personalFields  = ['full_name', 'email', 'phone', 'role'];
    const corporateFields = ['company_name', 'rc_number', 'tax_id', 'business_address', 'director_name', 'director_email'];

    return {
        gtype,
        canProceed: false,

        selectType(type) {
            this.gtype = type;
            this.canProceed = false;
            this.$nextTick(() => this.checkReady(this.$refs.gform));
        },

        checkReady(form) {
            if (!form) return;
            const fields = this.gtype === 'personal' ? personalFields : corporateFields;
            this.canProceed = fields.every(name => {
                const el = form.querySelector(`[name="${name}"]`);
                if (!el) return false;
                if (name === 'phone') return el.value.replace(/\D/g, '').length === 11;
                return el.value.trim() !== '';
            });
        },
    };
}

function mbsForm({ accountName, phone, enquiryUrl }) {
    return {
        bankCode: '',
        accountNumber: '',
        accountName: accountName || '',
        accountVerified: false,
        phone: phone || '',
        enquiring: false,
        enquiryError: '',
        phoneError: '',

        get phoneValid() { return this.phone.length === 11; },
        get canProceed() { return this.accountVerified && this.phoneValid && !this.enquiring; },

        onBankCode(code) {
            this.bankCode = code;
            this.accountName = '';
            this.accountVerified = false;
            this.enquiryError = '';
            if (this.accountNumber.length === 10) this.doEnquiry();
        },

        onAccountNumber(val) {
            this.accountNumber = val;
            this.accountName = '';
            this.accountVerified = false;
            this.enquiryError = '';
            if (val.length === 10) this.doEnquiry();
        },

        onPhone(val) {
            this.phone = val.replace(/\D/g, '').slice(0, 11);
            this.phoneError = this.phone.length > 0 && this.phone.length < 11
                ? 'Phone number must be 11 digits.' : '';
        },

        async doEnquiry() {
            if (!this.bankCode || this.accountNumber.length !== 10) return;
            this.enquiring = true;
            this.enquiryError = '';
            try {
                const params = new URLSearchParams({ account_number: this.accountNumber, bank_code: this.bankCode });
                const r = await fetch(enquiryUrl + '?' + params, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                const data = await r.json();
                if (!r.ok) throw new Error(data.message || 'Could not verify account.');
                this.accountName = data.account_name;
                this.accountVerified = true;
            } catch (e) {
                this.enquiryError = e.message;
                this.accountName = '';
                this.accountVerified = false;
            } finally {
                this.enquiring = false;
            }
        },
    };
}
</script>
@endpush
@endsection
