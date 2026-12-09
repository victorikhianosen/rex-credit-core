@extends('site.loans.personal.layout')
@php
$stepTitle = 'Loan Details & Disbursement';
$fv = fn($k) => old($k, $draft[$k] ?? '');
@endphp

@section('content')
<form method="POST" action="{{ route('personal-loan.step.save', 'step-five') }}"
    x-data="step5Form()"
    x-init="init()"
    @submit.prevent="trySubmit"
    novalidate>
    @csrf

    <p class="text-sm font-semibold text-rexNavy mb-4">Loan Details</p>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-5">
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Required Loan Amount (₦) <span class="text-red-500">*</span></label>
            <input type="number" name="loan_amount" x-model="f.loan_amount" @blur="touch('loan_amount')"
                :class="hasErr('loan_amount') ? 'inp inp-err' : 'inp'"
                placeholder="e.g. 300000" min="10000" value="{{ $fv('loan_amount') }}">
            <p class="err" x-show="hasErr('loan_amount')" x-text="errs.loan_amount"></p>
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Loan Tenure (Months) <span class="text-red-500">*</span></label>
            <input type="number" name="loan_tenure" x-model="f.loan_tenure" @blur="touch('loan_tenure')"
                :class="hasErr('loan_tenure') ? 'inp inp-err' : 'inp'"
                placeholder="e.g. 12" min="1" max="120" value="{{ $fv('loan_tenure') }}">
            <p class="err" x-show="hasErr('loan_tenure')" x-text="errs.loan_tenure"></p>
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Purpose of Loan</label>
            <input name="loan_purpose" x-model="f.loan_purpose" class="inp"
                placeholder="Purpose" value="{{ $fv('loan_purpose') }}">
        </div>
    </div>

    <hr class="border-slate-100 mb-5">

    <p class="text-sm font-semibold text-rexNavy mb-4">Disbursement Details</p>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-8">
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Bank Name <span class="text-red-500">*</span></label>
            <input name="bank_name" x-model="f.bank_name" @blur="touch('bank_name')"
                :class="hasErr('bank_name') ? 'inp inp-err' : 'inp'"
                placeholder="e.g. GTBank" value="{{ $fv('bank_name') }}">
            <p class="err" x-show="hasErr('bank_name')" x-text="errs.bank_name"></p>
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Account Name <span class="text-red-500">*</span></label>
            <input name="account_name" x-model="f.account_name" @blur="touch('account_name')"
                :class="hasErr('account_name') ? 'inp inp-err' : 'inp'"
                placeholder="Account name" value="{{ $fv('account_name') }}">
            <p class="err" x-show="hasErr('account_name')" x-text="errs.account_name"></p>
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Account Number <span class="text-red-500">*</span></label>
            <input name="account_number" x-model="f.account_number"
                @input="f.account_number=f.account_number.replace(/\D/g,'')" @blur="touch('account_number')"
                :class="hasErr('account_number') ? 'inp inp-err' : 'inp'"
                inputmode="numeric" maxlength="10" placeholder="10-digit account number" value="{{ $fv('account_number') }}">
            <p class="err" x-show="hasErr('account_number')" x-text="errs.account_number"></p>
        </div>
    </div>

    <div class="flex justify-between">
        <a href="{{ route('personal-loan.step', 'step-four') }}" class="px-6 py-3 rounded-xl text-sm font-semibold bg-[#dbe8ff] text-rexNavy hover:bg-[#c3d9ff] transition">← Back</a>
        <button type="submit"
            :disabled="!canProceed"
            :class="canProceed ? 'bg-rexNavy hover:bg-blue-900 cursor-pointer shadow' : 'bg-slate-300 cursor-not-allowed'"
            class="px-8 py-3 rounded-xl text-sm font-semibold text-white transition">
            Proceed →
        </button>
    </div>
</form>
@endsection

@php
$s5Data = [
    'loan_amount'    => old('loan_amount',    $draft['loan_amount']    ?? ''),
    'loan_tenure'    => old('loan_tenure',    $draft['loan_tenure']    ?? ''),
    'loan_purpose'   => old('loan_purpose',   $draft['loan_purpose']   ?? ''),
    'bank_name'      => old('bank_name',      $draft['bank_name']      ?? ''),
    'account_name'   => old('account_name',   $draft['account_name']   ?? ''),
    'account_number' => old('account_number', $draft['account_number'] ?? ''),
];
@endphp
@push('scripts')
<script>
const s5ServerErrors = @json($errors->toArray());
const s5Init = @json($s5Data);

function step5Form() {
    return {
        f: { ...s5Init },
        touched: {},
        errs: {},
        tenDigits: /^\d{10}$/,

        init() {
            Object.entries(s5ServerErrors).forEach(([k, msgs]) => {
                this.errs[k] = msgs[0];
                this.touched[k] = true;
            });
        },

        touch(field) {
            this.touched[field] = true;
            this.validateField(field);
        },

        hasErr(field) {
            return this.touched[field] && !!this.errs[field];
        },

        validateField(field) {
            const v = (this.f[field] ?? '').toString().trim();
            let msg = '';
            if (field === 'loan_amount') {
                if (!v) msg = 'Loan amount is required.';
                else if (Number(v) < 10000) msg = 'Minimum loan amount is ₦10,000.';
            } else if (field === 'loan_tenure') {
                if (!v) msg = 'Loan tenure is required.';
                else if (Number(v) < 1 || Number(v) > 120) msg = 'Tenure must be between 1 and 120 months.';
            } else if (field === 'bank_name') {
                if (!v) msg = 'Bank name is required.';
            } else if (field === 'account_name') {
                if (!v) msg = 'Account name is required.';
            } else if (field === 'account_number') {
                if (!v) msg = 'Account number is required.';
                else if (!this.tenDigits.test(v)) msg = 'Account number must be exactly 10 digits.';
            }
            if (msg) this.errs[field] = msg;
            else delete this.errs[field];
        },

        get canProceed() {
            const f = this.f;
            const amount = (f.loan_amount ?? '').toString().trim();
            const tenure = (f.loan_tenure ?? '').toString().trim();
            const accNum = (f.account_number ?? '').toString().trim();
            if (!amount || Number(amount) < 10000) return false;
            if (!tenure || Number(tenure) < 1 || Number(tenure) > 120) return false;
            if (!(f.bank_name || '').trim()) return false;
            if (!(f.account_name || '').trim()) return false;
            if (!this.tenDigits.test(accNum)) return false;
            return true;
        },

        trySubmit() {
            ['loan_amount','loan_tenure','bank_name','account_name','account_number'].forEach(k => {
                this.touched[k] = true;
                this.validateField(k);
            });
            if (!this.canProceed) return;
            this.$el.submit();
        },
    };
}
</script>
@endpush
