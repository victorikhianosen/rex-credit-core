@extends('site.loans.public.layout')
@php
$stepTitle = 'Next of Kin';
$f = fn($k) => old($k, $draft[$k] ?? '');
@endphp

@section('content')
<form method="POST" action="{{ route('public-loan.step.save', 'step-two') }}"
    x-data="pub2Form()"
    x-init="init()"
    @submit.prevent="trySubmit"
    novalidate>
    @csrf

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-5">
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">First Name <span class="text-red-500">*</span></label>
            <input name="kin_first_name" x-model="f.kin_first_name" @blur="touch('kin_first_name')"
                :class="hasErr('kin_first_name') ? 'inp inp-err' : 'inp'"
                placeholder="First name" value="{{ $f('kin_first_name') }}">
            <p class="err" x-show="hasErr('kin_first_name')" x-text="errs.kin_first_name"></p>
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Last Name <span class="text-red-500">*</span></label>
            <input name="kin_last_name" x-model="f.kin_last_name" @blur="touch('kin_last_name')"
                :class="hasErr('kin_last_name') ? 'inp inp-err' : 'inp'"
                placeholder="Last name" value="{{ $f('kin_last_name') }}">
            <p class="err" x-show="hasErr('kin_last_name')" x-text="errs.kin_last_name"></p>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-5">
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Mobile Number <span class="text-red-500">*</span></label>
            <input type="tel" name="kin_mobile_number" x-model="f.kin_mobile_number"
                @input="f.kin_mobile_number=f.kin_mobile_number.replace(/\D/g,'')"
                @blur="touch('kin_mobile_number')"
                :class="hasErr('kin_mobile_number') ? 'inp inp-err' : 'inp'"
                inputmode="numeric" maxlength="11" placeholder="e.g. 08012345678" value="{{ $f('kin_mobile_number') }}">
            <p class="err" x-show="hasErr('kin_mobile_number')" x-text="errs.kin_mobile_number"></p>
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Email Address <span class="text-red-500">*</span></label>
            <input type="email" name="kin_email" x-model="f.kin_email" @blur="touch('kin_email')"
                :class="hasErr('kin_email') ? 'inp inp-err' : 'inp'"
                placeholder="kin@email.com" value="{{ $f('kin_email') }}">
            <p class="err" x-show="hasErr('kin_email')" x-text="errs.kin_email"></p>
        </div>
    </div>

    <div class="mb-8">
        <label class="block text-sm font-semibold text-slate-800 mb-1.5">Home Address <span class="text-red-500">*</span></label>
        <input name="kin_home_address" x-model="f.kin_home_address" @blur="touch('kin_home_address')"
            :class="hasErr('kin_home_address') ? 'inp inp-err' : 'inp'"
            placeholder="Next of kin home address" value="{{ $f('kin_home_address') }}">
        <p class="err" x-show="hasErr('kin_home_address')" x-text="errs.kin_home_address"></p>
    </div>

    <div class="flex justify-between">
        <a href="{{ route('public-loan.step', 'step-one') }}" class="px-6 py-3 rounded-xl text-sm font-semibold bg-[#dbe8ff] text-rexNavy hover:bg-[#c3d9ff] transition">← Back</a>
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
$p2Data = [
    'kin_first_name'    => $f('kin_first_name'),
    'kin_last_name'     => $f('kin_last_name'),
    'kin_mobile_number' => $f('kin_mobile_number'),
    'kin_email'         => $f('kin_email'),
    'kin_home_address'  => $f('kin_home_address'),
];
@endphp
@push('scripts')
<script>
const p2Init       = @json($p2Data);
const p2ServerErrs = @json($errors->toArray());

function pub2Form() {
    return {
        f: { ...p2Init },
        touched: {},
        errs: {},

        nameRe:       /^[a-zA-Z\s\-]+$/,
        elevenDigits: /^\d{11}$/,

        init() {
            Object.entries(p2ServerErrs).forEach(([k, msgs]) => {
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
            const v = (this.f[field] || '').trim();
            let msg = '';
            if (['kin_first_name','kin_last_name'].includes(field)) {
                if (!v) msg = 'This field is required.';
                else if (!this.nameRe.test(v)) msg = 'Only letters and hyphens allowed.';
            } else if (field === 'kin_mobile_number') {
                if (!v) msg = 'Mobile number is required.';
                else if (!this.elevenDigits.test(v)) msg = 'Mobile number must be exactly 11 digits.';
            } else if (field === 'kin_email') {
                if (!v) msg = 'Email is required.';
                else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) msg = 'Enter a valid email address.';
            } else if (field === 'kin_home_address') {
                if (!v) msg = 'Home address is required.';
            }
            if (msg) this.errs[field] = msg;
            else delete this.errs[field];
        },

        get canProceed() {
            const required = ['kin_first_name','kin_last_name','kin_mobile_number','kin_email','kin_home_address'];
            const allFilled = required.every(k => (this.f[k] || '').trim() !== '');
            if (!allFilled) return false;
            const f = this.f;
            if (!this.nameRe.test((f.kin_first_name||'').trim())) return false;
            if (!this.nameRe.test((f.kin_last_name||'').trim())) return false;
            if (!this.elevenDigits.test((f.kin_mobile_number||'').trim())) return false;
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test((f.kin_email||'').trim())) return false;
            return true;
        },

        trySubmit() {
            const all = ['kin_first_name','kin_last_name','kin_mobile_number','kin_email','kin_home_address'];
            all.forEach(f => { this.touched[f] = true; this.validateField(f); });
            if (!this.canProceed) return;
            this.$el.submit();
        },
    };
}
</script>
@endpush
