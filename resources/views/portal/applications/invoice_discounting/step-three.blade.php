@extends('portal.layouts.app')
@section('title', 'Apply for ' . ucwords(str_replace('_', ' ', $loanType ?? 'invoice_discounting')))
@section('main_class', 'flex-1 min-h-0 overflow-hidden')

@php
    $method       = old('method', $answers['method'] ?? 'mbs');
    $stepWords    = ['one','two','three','four','five','six','seven','eight','nine','ten'];
    $currentStepWord = $stepWords[($currentStep ?? 3) - 1] ?? 'three';
    $previousStepWord = $stepWords[($currentStep ?? 3) - 2] ?? 'one';
    $loanLabel    = \App\Services\Portal\BusinessLoanService::TYPES[$loanType ?? ''] ?? ucwords(str_replace('_', ' ', $loanType ?? 'Invoice Discounting'));
    $nigerianBanks = ['Access Bank','Citibank','Ecobank','Fidelity Bank','First Bank','First City Monument Bank (FCMB)','Guaranty Trust Bank (GTB)','Heritage Bank','Keystone Bank','Polaris Bank','Providus Bank','Stanbic IBTC','Standard Chartered Bank','Sterling Bank','Suntrust Bank','Union Bank','United Bank for Africa (UBA)','Unity Bank','Wema Bank','Zenith Bank'];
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
    .invoice-section-title { margin:0 0 20px; color:#080808; font-size:18px; font-weight:750; }
    .fi-tabs { display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:24px; }
    .fi-tab { height:49px; border-radius:13px; background:#f0f4ff; color:#46536d; font-weight:700; border:0; cursor:pointer; font:inherit; font-size:14px; }
    .fi-tab.active { background:#dce7ff; border:2px solid #062b70; color:#062b70; }
    .fi-alert { display:flex; gap:12px; align-items:flex-start; border-radius:10px; background:#fff3c9; padding:13px 16px; margin-bottom:24px; font-size:12px; color:#435574; line-height:1.5; }
    .fi-alert-dot { color:#ffb800; font-size:17px; flex:none; margin-top:1px; }
    .fi-field { margin-bottom:22px; }
    .fi-label { display:block; font-size:14px; color:#101010; margin-bottom:7px; }
    .fi-req { color:#e11d48; }
    .fi-control { box-sizing:border-box; height:45px; width:100%; border:1px solid transparent; border-radius:11px; background:#f0f4ff; padding:0 12px; color:#1d2b47; font:inherit; font-size:14px; outline:none; }
    .fi-control:focus { border-color:#9ab9f8; box-shadow:0 0 0 3px #dce8ff; }
    .fi-control::placeholder { color:#8a9cb7; opacity:1; }
    .fi-control[readonly] { background:#e8edff; cursor:not-allowed; pointer-events:none; }
    /* Custom bank dropdown */
    .bank-dropdown { position:relative; }
    .bank-trigger { display:flex; align-items:center; justify-content:space-between; width:100%; box-sizing:border-box; height:45px; border-radius:11px; background:#f0f4ff; padding:0 14px; cursor:pointer; font:inherit; font-size:14px; color:#8a9cb7; border:1px solid transparent; }
    .bank-trigger.has-value { color:#1d2b47; }
    .bank-trigger:focus { outline:none; border-color:#9ab9f8; box-shadow:0 0 0 3px #dce8ff; }
    .bank-trigger svg { flex:none; color:#7988a2; }
    .bank-panel { position:absolute; z-index:50; top:calc(100% + 6px); left:0; right:0; border-radius:12px; background:#fff; box-shadow:0 8px 28px rgba(0,0,0,.13); overflow:hidden; }
    .bank-search { display:block; width:100%; box-sizing:border-box; border:0; border-bottom:1px solid #e8edf7; padding:11px 14px; font:inherit; font-size:13px; color:#1d2b47; outline:none; }
    .bank-search::placeholder { color:#9aabca; }
    .bank-list { max-height:210px; overflow-y:auto; }
    .bank-item { padding:11px 16px; font-size:14px; color:#1d2b47; cursor:pointer; }
    .bank-item:hover, .bank-item.focused { background:#f0f4ff; }
    .bank-empty { padding:14px 16px; color:#9aabca; font-size:13px; }
    /* Upload box */
    .fi-upload { display:flex; align-items:center; gap:14px; min-height:74px; border-radius:8px; background:#f0f4ff; padding:12px 18px; }
    .fi-upload-icon { font-size:22px; flex:none; }
    .fi-upload-copy { flex:1; min-width:0; }
    .fi-upload-copy strong { display:block; color:#66718e; font-size:13px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .fi-upload-copy small { display:block; margin-top:3px; color:#8296bd; font-size:11px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .fi-upload-btn { border:0; border-radius:7px; background:white; color:#607195; padding:8px 17px; cursor:pointer; font:inherit; font-size:13px; }
    .fi-upload-name { font-size:11px; color:#16834a; margin-top:5px; }
    .fi-hint { font-size:11px; color:#e11d48; margin-top:6px; }
    .fi-actions { display:flex; gap:16px; margin-top:32px; padding-bottom:20px; }
    .fi-btn { border:0; border-radius:8px; padding:11px 24px; cursor:pointer; font:inherit; font-size:14px; font-weight:600; text-decoration:none; display:grid; place-items:center; }
    .fi-btn.prev { background:#b3d0ff; color:#082e70; }
    .fi-btn.next { background:#062b70; color:#fff; }
    .fi-btn:disabled { opacity:.45; cursor:not-allowed; }
    /* Checklist */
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
    @keyframes spin { to { transform:rotate(360deg); } }
    @media (max-width:850px) {
        .invoice-workspace { height:auto; overflow:visible; display:flex; flex-direction:column; }
        .invoice-step { padding:35px 20px 40px; }
        .invoice-checklist { height:auto; overflow:visible; padding:35px 24px; }
        .fi-btn { flex:1; }
    }
</style>

<div class="invoice-workspace">
<main class="invoice-step">
    <div class="invoice-form">
        <h1 class="invoice-title">Apply for {{ $loanLabel }}</h1>
        <p class="invoice-subtitle">For regulatory compliance, please provide accurate information</p>

        <div class="invoice-step-label">Step {{ $currentStep ?? 3 }}</div>
        <div class="invoice-progress" aria-label="Application progress">
            @for ($i = 1; $i <= 5; $i++) <span class="{{ $i <= ($currentStep ?? 3) ? 'active' : '' }}"></span> @endfor
        </div>

        <h2 class="invoice-section-title">Financial Info</h2>

        <div x-data="{ tab: @js($method) }">
            <div class="fi-tabs">
                <button type="button" class="fi-tab" :class="{ active: tab === 'mbs' }" @click="tab = 'mbs'">Account Details</button>
                <button type="button" class="fi-tab" :class="{ active: tab === 'bank_statement_upload' }" @click="tab = 'bank_statement_upload'">Upload Bank Statement</button>
            </div>

            {{-- Account Details (MBS) --}}
            <form x-show="tab === 'mbs'" x-cloak
                  method="POST" action="{{ route('portal.applications.section.save', [$loanType, $currentStepWord]) }}"
                  enctype="multipart/form-data"
                  x-data="mbsFinancialForm()" x-init="init()">
                @csrf
                <input type="hidden" name="method" value="mbs">

                <div class="fi-alert">
                    <span class="fi-alert-dot">●</span>
                    <span>We'll securely retrieve your bank statements via our partner system (MBS). This helps us verify your financial standing without any extra uploads.</span>
                </div>

                {{-- Bank Name --}}
                <div class="fi-field" x-data="bankSearch(@js($bankList ?? []), @js($nigerianBanks), @js(old('bank_name', $answers['bank_name'] ?? '')), @js(old('bank_code', $answers['bank_code'] ?? '')))">
                    <label class="fi-label">Bank Name <span class="fi-req">*</span></label>
                    <div class="bank-dropdown" @click.outside="open = false">
                        <button type="button" class="bank-trigger" :class="{ 'has-value': selected }" @click="open = !open" @keydown.escape="open = false">
                            <span x-text="selected || 'Select a bank'"></span>
                            <svg width="14" height="14" viewBox="0 0 14 14" fill="none"><path d="M3 5l4 4 4-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                        </button>
                        <div class="bank-panel" x-show="open" x-cloak @keydown.escape.window="open = false">
                            <input class="bank-search" type="text" placeholder="Search bank..." x-model="query" @input="filterBanks()" x-ref="searchInput" x-init="$watch('open', v => v && $nextTick(() => $refs.searchInput.focus()))">
                            <div class="bank-list">
                                <template x-if="filtered.length === 0">
                                    <div class="bank-empty">No bank found</div>
                                </template>
                                <template x-for="bank in filtered" :key="bank.name">
                                    <div class="bank-item" @click="pick(bank)" x-text="bank.name"></div>
                                </template>
                            </div>
                        </div>
                    </div>
                    <input type="hidden" name="bank_name" x-model="selected">
                    <input type="hidden" name="bank_code" x-model="code" @change="$dispatch('bank-changed', { code })">
                    @error('bank_name') <div class="fi-hint">{{ $message }}</div> @enderror
                </div>

                {{-- Account Number --}}
                <div class="fi-field">
                    <label class="fi-label">Account Number <span class="fi-req">*</span></label>
                    <input name="account_number" type="text" inputmode="numeric" maxlength="10"
                           x-model="accountNumber"
                           @input.debounce.600ms="onAccountInput()"
                           value="{{ old('account_number', $answers['account_number'] ?? '') }}"
                           class="fi-control" placeholder="10-digit account number">
                    @error('account_number') <div class="fi-hint">{{ $message }}</div> @enderror
                </div>

                {{-- Account Name (auto-filled) --}}
                <div class="fi-field">
                    <label class="fi-label">Account Name <span class="fi-req">*</span></label>
                    <div style="position:relative">
                        <input type="text" readonly placeholder="Auto-filled" x-model="accountName"
                               class="fi-control" style="padding-right:36px">
                        <input type="hidden" name="account_name" :value="accountName">
                        <span x-show="loading" style="position:absolute;right:12px;top:50%;transform:translateY(-50%)">
                            <svg style="animation:spin .7s linear infinite;width:16px;height:16px;color:#5978ad" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                <circle cx="12" cy="12" r="10" stroke-opacity=".3"/><path d="M12 2a10 10 0 0 1 10 10"/>
                            </svg>
                        </span>
                        <span x-show="accountName && !loading" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);color:#16834a;font-size:16px">✓</span>
                    </div>
                    <p x-show="enquiryError" x-text="enquiryError" class="fi-hint"></p>
                    @error('account_name') <div class="fi-hint">{{ $message }}</div> @enderror
                </div>

                {{-- Phone --}}
                <div class="fi-field">
                    <label class="fi-label">Phone Number Associated with Account <span class="fi-req">*</span></label>
                    <input name="phone" type="tel" x-model="phone"
                           @input="phone = phone.replace(/\D/g,'').slice(0,11); checkReady()"
                           value="{{ old('phone', $answers['phone'] ?? '') }}"
                           maxlength="11" inputmode="numeric"
                           class="fi-control" placeholder="e.g. 08012345678">
                    @error('phone') <div class="fi-hint">{{ $message }}</div> @enderror
                </div>

                <div class="fi-actions">
                    <a href="{{ route('portal.applications.section', [$loanType, $previousStepWord]) }}" class="fi-btn prev">Previous</a>
                    <button type="submit" id="mbs-proceed-btn" class="fi-btn next" style="opacity:.45;cursor:not-allowed" disabled>Proceed</button>
                </div>
            </form>

            {{-- Upload Bank Statement --}}
            @php $bsUploaded = $files->has($fileKey('bank_statement')); @endphp
            <form x-show="tab === 'bank_statement_upload'" x-cloak
                  method="POST" action="{{ route('portal.applications.section.save', [$loanType, $currentStepWord]) }}"
                  enctype="multipart/form-data"
                  x-data="{ fileName: '', fileNote: 'pdf, jpeg or png — max 10MB', fileError: '', fileSelected: @js($bsUploaded) }">
                @csrf
                <input type="hidden" name="method" value="bank_statement_upload">

                <p style="font-size:12px;margin:0 0 20px;color:#64718f">Upload your bank statement directly and skip the account verification step.</p>

                <div class="fi-field">
                    <label class="fi-label">Bank Statement <span class="fi-req">*</span></label>
                    <div class="fi-upload">
                        <span class="fi-upload-icon">📄</span>
                        <div class="fi-upload-copy">
                            <strong x-text="fileName || 'Bank Statement pdf. or .jpeg'"></strong>
                            <small x-text="fileNote"></small>
                            @if ($bsUploaded) <small style="color:#16834a">Document uploaded ✓</small> @endif
                        </div>
                        <label class="fi-upload-btn">{{ $bsUploaded ? 'Replace' : 'Upload' }}
                            <input type="file" name="bank_statement" accept=".jpg,.jpeg,.png,.pdf"
                                   style="position:absolute;width:1px;height:1px;opacity:0;overflow:hidden;"
                                   @change="
                                        const f = $event.target.files[0];
                                        if (!f) return;
                                        if (f.size > 10*1024*1024) { fileError='File too large (max 10MB)'; fileName=''; fileSelected=false; return; }
                                        fileName = f.name; fileNote = 'File selected'; fileError = ''; fileSelected = true;
                                   ">
                        </label>
                    </div>
                    <div x-show="fileError" x-text="fileError" class="fi-hint"></div>
                    @error('bank_statement') <div class="fi-hint">{{ $message }}</div> @enderror
                </div>

                <div class="fi-actions">
                    <a href="{{ route('portal.applications.section', [$loanType, $previousStepWord]) }}" class="fi-btn prev">Previous</a>
                    <button type="submit" class="fi-btn next" :disabled="!fileSelected" :style="!fileSelected ? 'opacity:.45;cursor:not-allowed' : ''">Proceed</button>
                </div>
            </form>
        </div>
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
        <li class="done"><span class="check done-check">✓</span><span>Basic Loan Details</span></li>
        <li class="done"><span class="check done-check">✓</span><span>Invoice Details</span></li>
        <li class="current"><span class="check done-check">✓</span><span style="font-weight:750">Financial Info</span></li>
        <li><span class="check">✓</span><span>Guarantees Personal / Corporate</span></li>
        <li><span class="check">✓</span><span>Domiciliation Letter</span></li>
    </ul>
</aside>
</div>

@push('scripts')
<script>
function bankSearch(bankList, fallback, savedName, savedCode) {
    const all = bankList.length
        ? bankList.map(b => ({ name: b.name, code: b.code }))
        : fallback.map(n => ({ name: n, code: '' }));
    return {
        all, filtered: all, open: false, query: '',
        selected: savedName || '', code: savedCode || '',
        filterBanks() {
            const q = this.query.toLowerCase();
            this.filtered = q ? this.all.filter(b => b.name.toLowerCase().includes(q)) : this.all;
        },
        pick(bank) {
            this.selected = bank.name;
            this.code = bank.code;
            this.open = false;
            this.query = '';
            this.filtered = this.all;
            // Notify mbsForm that bank changed
            document.dispatchEvent(new CustomEvent('bank-code-changed', { detail: { code: bank.code } }));
        },
    };
}

function mbsFinancialForm() {
    return {
        bankCode: @json(old('bank_code', $answers['bank_code'] ?? '')),
        accountNumber: @json(old('account_number', $answers['account_number'] ?? '')),
        accountName: @json(old('account_name', $answers['account_name'] ?? '')),
        phone: @json(old('phone', $answers['phone'] ?? '')),
        loading: false,
        enquiryError: '',
        _token: 0,

        init() {
            document.addEventListener('bank-code-changed', (e) => {
                this.bankCode = e.detail.code;
                this.accountName = '';
                this.enquiryError = '';
                this.checkReady();
                if (this.bankCode && this.accountNumber.length === 10) this.runEnquiry();
            });
            this.checkReady();
        },

        onAccountInput() {
            this.accountName = '';
            this.enquiryError = '';
            this.checkReady();
            if (this.accountNumber.replace(/\D/g, '').length === 10 && this.bankCode) this.runEnquiry();
        },

        async runEnquiry() {
            if (!this.bankCode || this.accountNumber.length !== 10) return;
            const tok = ++this._token;
            this.loading = true; this.accountName = ''; this.enquiryError = ''; this.checkReady();
            try {
                const url = @json(route('portal.applications.name-enquiry'))
                    + '?account_number=' + encodeURIComponent(this.accountNumber)
                    + '&bank_code=' + encodeURIComponent(this.bankCode);
                const r = await fetch(url, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                if (tok !== this._token) return;
                const j = await r.json();
                if (r.ok && j.account_name) { this.accountName = j.account_name; }
                else { this.enquiryError = j.message || 'Could not verify account. Please try again.'; }
            } catch { if (tok === this._token) this.enquiryError = 'Network error. Please try again.'; }
            finally { if (tok === this._token) { this.loading = false; this.checkReady(); } }
        },

        checkReady() {
            const btn = document.getElementById('mbs-proceed-btn');
            if (!btn) return;
            const phone = (this.phone || '').replace(/\D/g, '');
            const ok = this.bankCode && this.accountNumber.length === 10 && this.accountName && !this.loading && phone.length === 11;
            btn.disabled = !ok;
            btn.style.opacity = ok ? '1' : '.45';
            btn.style.cursor = ok ? 'pointer' : 'not-allowed';
        },
    };
}
</script>
@endpush
@endsection
