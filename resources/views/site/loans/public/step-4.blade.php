@extends('site.loans.public.layout')
@php
$stepTitle = 'Loan & Account Details';
$f = fn($k) => old($k, $draft[$k] ?? '');
@endphp

@section('content')
<form method="POST" action="{{ route('public-loan.step.save', 'step-four') }}"
    x-data="pub4Form()"
    x-init="init()"
    @submit.prevent="trySubmit"
    novalidate>
    @csrf

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-5">
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Loan Amount Requested (₦) <span class="text-red-500">*</span></label>
            <input type="text" inputmode="decimal"
                :class="hasErr('loan_amount_requested') ? 'inp inp-err' : 'inp'"
                placeholder="e.g. 500,000.00"
                :value="amountDisplay"
                @focus="$event.target.value = f.loan_amount_requested"
                @input="f.loan_amount_requested = $event.target.value.replace(/[^\d.]/g,''); $event.target.value = formatLive($event.target.value)"
                @blur="touch('loan_amount_requested'); $event.target.value = formatCurrency(f.loan_amount_requested)">
            <input type="hidden" name="loan_amount_requested" :value="f.loan_amount_requested">
            <p class="err" x-show="hasErr('loan_amount_requested')" x-text="errs.loan_amount_requested"></p>
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Loan Tenure (months) <span class="text-red-500">*</span></label>
            <input type="number" name="loan_tenure_months" x-model="f.loan_tenure_months" @blur="touch('loan_tenure_months')"
                :class="hasErr('loan_tenure_months') ? 'inp inp-err' : 'inp'"
                min="1" max="120" placeholder="e.g. 12" value="{{ $f('loan_tenure_months') }}">
            <p class="err" x-show="hasErr('loan_tenure_months')" x-text="errs.loan_tenure_months"></p>
        </div>
    </div>

    <div class="mb-5">
        <label class="block text-sm font-semibold text-slate-800 mb-1.5">Purpose of Loan</label>
        <input name="purpose_of_loan" x-model="f.purpose_of_loan" class="inp"
            placeholder="Brief description of loan purpose" value="{{ $f('purpose_of_loan') }}">
    </div>

    <hr class="border-slate-100 mb-6">
    <p class="text-sm font-semibold text-rexNavy mb-4">Salary Account Details</p>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-8">
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Account Number <span class="text-red-500">*</span></label>
            <input name="salary_account_number" x-model="f.salary_account_number"
                @input="f.salary_account_number=f.salary_account_number.replace(/\D/g,'')"
                @blur="touch('salary_account_number')"
                :class="hasErr('salary_account_number') ? 'inp inp-err' : 'inp'"
                inputmode="numeric" maxlength="10" placeholder="10-digit account number" value="{{ $f('salary_account_number') }}">
            <p class="err" x-show="hasErr('salary_account_number')" x-text="errs.salary_account_number"></p>
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Bank Name <span class="text-red-500">*</span></label>
            <select name="salary_bank" x-model="f.salary_bank" @change="touch('salary_bank')"
                :class="hasErr('salary_bank') ? 'inp inp-err' : 'inp'">
                <option value="">Select bank</option>
                @foreach(['Access Bank','Citibank','Ecobank','Fidelity Bank','First Bank','First City Monument Bank (FCMB)','Guaranty Trust Bank (GTB)','Heritage Bank','Keystone Bank','Polaris Bank','Providus Bank','Stanbic IBTC Bank','Standard Chartered','Sterling Bank','SunTrust Bank','Union Bank','United Bank for Africa (UBA)','Unity Bank','Wema Bank','Zenith Bank'] as $bank)
                    <option value="{{ $bank }}" @selected($f('salary_bank') === $bank)>{{ $bank }}</option>
                @endforeach
            </select>
            <p class="err" x-show="hasErr('salary_bank')" x-text="errs.salary_bank"></p>
        </div>
    </div>

    <div class="flex justify-between">
        <a href="{{ route('public-loan.step', 'step-three') }}" class="px-6 py-3 rounded-xl text-sm font-semibold bg-[#dbe8ff] text-rexNavy hover:bg-[#c3d9ff] transition">← Back</a>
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
$p4Data = [
    'loan_amount_requested' => $f('loan_amount_requested'),
    'loan_tenure_months'    => $f('loan_tenure_months'),
    'purpose_of_loan'       => $f('purpose_of_loan'),
    'salary_account_number' => $f('salary_account_number'),
    'salary_bank'           => $f('salary_bank'),
];
@endphp
@push('scripts')
<script>
const p4Init       = @json($p4Data);
const p4ServerErrs = @json($errors->toArray());

function pub4Form() {
    return {
        f: { ...p4Init },
        amountDisplay: '',
        touched: {},
        errs: {},

        formatLive(val) {
            const s = (val || '').toString().replace(/[^\d.]/g, '');
            const parts = s.split('.');
            parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
            return parts.slice(0, 2).join(parts.length > 1 ? '.' : '');
        },
        formatCurrency(val) {
            const n = parseFloat((val || '').toString().replace(/[^\d.]/g, ''));
            if (isNaN(n)) return '';
            return n.toLocaleString('en-NG', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },

        init() {
            this.amountDisplay = this.formatCurrency(this.f.loan_amount_requested);
            Object.entries(p4ServerErrs).forEach(([k, msgs]) => {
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
            if (field === 'loan_amount_requested') {
                if (!v) msg = 'Loan amount is required.';
                else if (parseFloat(v) < 10000) msg = 'Minimum loan amount is ₦10,000.';
            } else if (field === 'loan_tenure_months') {
                if (!v) msg = 'Loan tenure is required.';
                else if (parseInt(v) < 1 || parseInt(v) > 120) msg = 'Tenure must be between 1 and 120 months.';
            } else if (field === 'salary_account_number') {
                if (!v) msg = 'Account number is required.';
                else if (!/^\d{10}$/.test(v)) msg = 'Account number must be exactly 10 digits.';
            } else if (field === 'salary_bank') {
                if (!v) msg = 'Please select a bank.';
            }
            if (msg) this.errs[field] = msg;
            else delete this.errs[field];
        },

        get canProceed() {
            const f = this.f;
            const amt = (f.loan_amount_requested || '').toString().trim();
            const tenure = (f.loan_tenure_months || '').toString().trim();
            const acct = (f.salary_account_number || '').toString().trim();
            if (!amt || parseFloat(amt) < 10000) return false;
            if (!tenure || parseInt(tenure) < 1 || parseInt(tenure) > 120) return false;
            if (!/^\d{10}$/.test(acct)) return false;
            if (!(f.salary_bank || '').trim()) return false;
            return true;
        },

        trySubmit() {
            const req = ['loan_amount_requested','loan_tenure_months','salary_account_number','salary_bank'];
            req.forEach(k => { this.touched[k] = true; this.validateField(k); });
            if (!this.canProceed) return;
            this.$el.submit();
        },
    };
}
</script>
@endpush
