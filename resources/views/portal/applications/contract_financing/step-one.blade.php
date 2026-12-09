@extends('portal.layouts.app')
@section('title', 'Apply: ' . $label)
@section('main_class', 'flex-1 min-h-0 overflow-hidden')

@php
    $checklistItems = collect($sectionLabels ?? [])->prepend('Basic Loan Details')->values();
    $prior = ($existing ?? null)?->data['loan_details'] ?? [];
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
textarea.control{height:62px;padding:12px;resize:vertical}
.hint{font-size:11px;color:#4c5b75;margin-top:6px}
.inline-control{display:flex;align-items:center;gap:8px;background:#f0f4ff;border-radius:11px;padding:6px 8px 6px 12px;height:45px}
.inline-control input{background:transparent;border:0;outline:none;min-width:0;flex:1;color:#1d2b47;font:inherit;font-size:14px}
.btn{border:0;border-radius:8px;padding:11px 24px;cursor:pointer;font-weight:600;transition:.15s;font:inherit}
.btn-primary{background:var(--navy);color:white}
.btn-primary:hover{background:#0b3a8e}
.btn-light{background:#b3d0ff;color:#092d6b}
.btn-light:hover{background:#9fc2ff}
.cf-actions{display:flex;gap:16px;margin-top:32px}
.repayment{background:#edfff5;border:1px solid #b8f0d0;border-radius:12px;padding:20px;margin:30px 0 0;color:#3c4d66}
.repayment strong{display:block;font-size:20px;color:#24334f;margin:7px 0}
.checklist-art{font-size:65px;line-height:1;margin-bottom:10px}
.checklist-title{font-size:20px;font-weight:750;margin:0 0 10px;color:#080808}
.checklist-desc{font-size:12px;color:#a0a0a0;margin-bottom:32px}
.checklist{list-style:none;padding:0;margin:0}
.checklist li{display:flex;align-items:center;gap:13px;min-height:45px;position:relative;font-size:14px;color:#151515}
.checklist li:not(:last-child):after{content:'';position:absolute;left:10px;top:31px;height:26px;width:3px;background:transparent}
.checklist li.done:not(:last-child):after,.checklist li.current:not(:last-child):after{background:#092e71}
.check{width:21px;height:21px;background:#d7e4ff;border-radius:5px;color:#092e71;display:grid;place-items:center;font-weight:800;font-size:13px;z-index:1;flex:none}
@media(max-width:1150px){.workspace{grid-template-columns:minmax(0,1fr) 340px}.right-panel{padding:100px 24px 35px}.main-panel{padding-left:28px;padding-right:28px}}
@media(max-width:850px){.workspace{height:auto;overflow:visible;display:flex;flex-direction:column}.main-panel,.right-panel{height:auto;overflow:visible}.main-panel{padding:35px 20px 40px;order:1}.right-panel{order:2;padding:35px 24px}}
</style>

<div class="workspace">
    <main class="main-panel">
        <div class="form-wrap">
            <h1 class="page-title">Apply for Loan</h1>
            <p class="sub-title">For regulatory compliance, please provide accurate information</p>

            <div class="step-label">Step 1</div>
            <div class="cf-progress"><span style="width:16.6%"></span></div>

            <h2 class="section-title">Apply for Loan</h2>

            <form method="POST" action="{{ route('portal.applications.section.save', [$type, 'one']) }}" x-data="loanCalc()" x-init="init()">
                @csrf
                <input type="hidden" name="loan_type" value="{{ $type }}">
                @if ($wallets->isNotEmpty())
                    <input type="hidden" name="savings_id" value="{{ $wallets->first()->id }}">
                @endif

                @error('loan_type')<p class="text-xs text-red-500 mb-4">{{ $message }}</p>@enderror
                @php
                    // old() is session-global, not scoped per loan type/application, so it must
                    // only be trusted right after this form's own validation failure — otherwise a
                    // stale flash from an unrelated application bleeds into a fresh "Apply" click.
                    $old = fn (string $key, $default = '') => $errors->any() ? old($key, $default) : $default;
                @endphp

                <div class="field">
                    <label>What is the primary purpose of this loan? <span class="req">*</span></label>
                    <textarea name="purpose" class="control" placeholder="e.g., Inventory restocking, payroll, rent, vendor payments"
                              x-model="purpose" required>{{ $old('purpose', $prior['purpose'] ?? '') }}</textarea>
                    @error('purpose')<p class="hint" style="color:#e11d48">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label>Loan Amount <span class="req">*</span></label>
                    <div class="inline-control">
                        <span style="color:#8a9cb7;font-weight:700;font-size:14px">₦</span>
                        <input type="text" inputmode="numeric" placeholder="e.g., 5,000,000"
                               x-model="amountDisplay"
                               @input="formatAmount($event); calcRepayment()"
                               autocomplete="off" required>
                        <input type="hidden" name="loan_amount" :value="amount">
                    </div>
                    <div x-show="amountError" class="hint" style="color:#e11d48" x-text="amountError"></div>
                    @error('loan_amount')<p class="hint" style="color:#e11d48">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label>Duration</label>
                    <div class="inline-control">
                        @if ($tenors['unit'] === 'days')
                            <input name="tenor" type="number" min="1" max="24" step="1"
                                   placeholder="e.g., 12"
                                   x-model="tenor" @input.debounce.500ms="calcRepayment()"
                                   value="{{ $old('tenor', $prior['tenor'] ?? '') }}" required>
                        @else
                            <select name="tenor" style="background:transparent;border:0;outline:none;flex:1;color:#1d2b47;font:inherit;font-size:14px"
                                    x-model="tenor" @change="calcRepayment()">
                                @foreach ($tenors['options'] as $opt)
                                    <option value="{{ $opt }}" @selected($old('tenor', $prior['tenor'] ?? $tenors['options'][0]) === $opt)>{{ $opt }}</option>
                                @endforeach
                            </select>
                        @endif
                        <button type="button" @click="calcRepayment()" class="btn btn-primary" style="padding:8px 16px;font-size:13px;border-radius:7px">Check Repayment</button>
                    </div>
                    @if ($tenors['unit'] === 'days')
                        <div class="hint">Enter a value between 1 and 24</div>
                    @endif
                    @error('tenor')<p class="hint" style="color:#e11d48">{{ $message }}</p>@enderror
                </div>

                <div class="repayment">
                    <span style="font-size:13px">Repayment amount</span>
                    <strong x-text="repayment !== null ? '₦' + repayment.toLocaleString('en-NG', {minimumFractionDigits:2,maximumFractionDigits:2}) : '₦0.00'"></strong>
                    <span style="font-size:12px" x-text="repaymentNote || 'Enter amount and duration to see your repayment.'"></span>
                </div>

                <div class="cf-actions pb-24">
                    <a href="{{ route('portal.applications.index') }}" class="btn btn-light">Previous</a>
                    <button type="submit" class="btn btn-primary"
                            :disabled="!canProceed"
                            :style="!canProceed ? 'opacity:.45;cursor:not-allowed' : ''">Proceed</button>
                </div>
            </form>
        </div>
    </main>

    <aside class="right-panel">
        <div class="checklist-art">📋</div>
        <h2 class="checklist-title">Application Checklist</h2>
        <p class="checklist-desc">For regulatory compliance, please provide accurate information</p>
        <ul class="checklist">
            @foreach ($checklistItems as $i => $item)
                <li class="{{ $i === 0 ? 'current' : '' }}">
                    <span class="check" style="{{ $i === 0 ? 'background:#092e71;color:white' : '' }}">✓</span>
                    <span style="{{ $i === 0 ? 'font-weight:750' : '' }}">{{ $item }}</span>
                </li>
            @endforeach
        </ul>
    </aside>
</div>

@push('scripts')
<script>
function loanCalc() {
    return {
        amount: @json($old('loan_amount', $prior['loan_amount'] ?? '')),
        amountDisplay: '',
        tenor: @json($old('tenor', $prior['tenor'] ?? ($tenors['options'][0] ?? 30))),
        repayment: null,
        repaymentNote: '',
        amountError: '',
        get canProceed() {
            const dur = parseFloat(this.tenor);
            return this.purpose.trim().length > 0
                && parseFloat(this.amount) >= 1000
                && dur >= 1 && dur <= 24
                && this.repayment !== null;
        },
        purpose: @json($old('purpose', $prior['purpose'] ?? '')),
        formatAmount(e) {
            const raw = e.target.value.replace(/[^\d.]/g, '').replace(/^(\d*\.?\d{0,2}).*$/, '$1');
            this.amount = raw;
            const parts = raw.split('.');
            parts[0] = parts[0] ? parseInt(parts[0], 10).toLocaleString('en-NG') : '';
            this.amountDisplay = parts.length > 1 ? parts[0] + '.' + parts[1] : parts[0];
        },
        init() {
            if (this.amount) {
                const parts = String(this.amount).split('.');
                parts[0] = parseInt(parts[0], 10).toLocaleString('en-NG');
                this.amountDisplay = parts.length > 1 ? parts[0] + '.' + parts[1] : parts[0];
                this.calcRepayment();
            }
        },
        async calcRepayment() {
            this.amountError = '';
            const amt = parseFloat(this.amount);
            const dur = parseFloat(this.tenor);
            if (!amt || isNaN(amt) || !dur || isNaN(dur)) { this.repayment = null; return; }
            if (dur > 24) { this.repayment = null; return; }
            if (amt < 1000) { this.amountError = 'Minimum loan amount is ₦1,000.00'; this.repayment = null; return; }
            const q = new URLSearchParams({ loan_type: @json($type), loan_amount: amt, tenor: this.tenor });
            const r = await fetch(@json(route('portal.applications.quote')) + '?' + q, { headers: { Accept: 'application/json' } });
            const j = await r.json();
            if (r.ok) {
                this.repayment = j.total;
                this.repaymentNote = `Your total repayment over ${this.tenor} is ₦${j.total.toLocaleString('en-NG',{minimumFractionDigits:2,maximumFractionDigits:2})}. Interest: ₦${j.interest.toLocaleString('en-NG',{minimumFractionDigits:2,maximumFractionDigits:2})}.`;
            } else {
                this.repayment = null;
                this.repaymentNote = j.message || 'Could not calculate.';
            }
        },
    };
}
</script>
@endpush
@endsection
