@extends('site.loans.personal.layout')
@php $stepTitle = 'Next of Kin Details'; @endphp

@section('content')
<form method="POST" action="{{ route('personal-loan.step.save', 'step-three') }}"
    x-data="step3Form()"
    x-init="init()"
    @submit.prevent="trySubmit"
    novalidate>
    @csrf

    @php
        $fv = fn($k) => old($k, $draft[$k] ?? '');
    @endphp

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-5">
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Full Name <span class="text-red-500">*</span></label>
            <input name="kin_full_name" x-model="f.kin_full_name" @blur="touch('kin_full_name')"
                :class="hasErr('kin_full_name') ? 'inp inp-err' : 'inp'"
                placeholder="Full name" value="{{ $fv('kin_full_name') }}">
            <p class="err" x-show="hasErr('kin_full_name')" x-text="errs.kin_full_name"></p>
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Phone Number <span class="text-red-500">*</span></label>
            <input type="tel" name="kin_phone" x-model="f.kin_phone"
                @input="f.kin_phone=f.kin_phone.replace(/\D/g,'')" @blur="touch('kin_phone')"
                :class="hasErr('kin_phone') ? 'inp inp-err' : 'inp'"
                inputmode="numeric" maxlength="11" placeholder="11-digit phone number" value="{{ $fv('kin_phone') }}">
            <p class="err" x-show="hasErr('kin_phone')" x-text="errs.kin_phone"></p>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-8">
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Home Address</label>
            <input name="kin_address" x-model="f.kin_address" class="inp"
                placeholder="Street address" value="{{ $fv('kin_address') }}">
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Relationship <span class="text-red-500">*</span></label>
            <select name="kin_relationship" x-model="f.kin_relationship" @change="touch('kin_relationship')"
                :class="hasErr('kin_relationship') ? 'inp inp-err' : 'inp'">
                <option value="">Select</option>
                @foreach(['Parent','Sibling','Spouse','Child','Friend','Other'] as $rel)
                    <option value="{{ $rel }}" @selected($fv('kin_relationship') === $rel)>{{ $rel }}</option>
                @endforeach
            </select>
            <p class="err" x-show="hasErr('kin_relationship')" x-text="errs.kin_relationship"></p>
        </div>
    </div>

    <div class="flex justify-between">
        <a href="{{ route('personal-loan.step', 'step-two') }}" class="px-6 py-3 rounded-xl text-sm font-semibold bg-[#dbe8ff] text-rexNavy hover:bg-[#c3d9ff] transition">← Back</a>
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
$s3Data = [
    'kin_full_name'   => old('kin_full_name',   $draft['kin_full_name']   ?? ''),
    'kin_phone'       => old('kin_phone',       $draft['kin_phone']       ?? ''),
    'kin_address'     => old('kin_address',     $draft['kin_address']     ?? ''),
    'kin_relationship'=> old('kin_relationship',$draft['kin_relationship']?? ''),
];
@endphp
@push('scripts')
<script>
const s3ServerErrors = @json($errors->toArray());
const s3Init = @json($s3Data);

function step3Form() {
    return {
        f: { ...s3Init },
        touched: {},
        errs: {},
        elevenDigits: /^\d{11}$/,
        nameRe: /^[a-zA-Z\s\-]+$/,

        init() {
            Object.entries(s3ServerErrors).forEach(([k, msgs]) => {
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
            if (field === 'kin_full_name') {
                if (!v) msg = 'Full name is required.';
                else if (!this.nameRe.test(v)) msg = 'Only letters and hyphens allowed.';
            } else if (field === 'kin_phone') {
                if (!v) msg = 'Phone number is required.';
                else if (!this.elevenDigits.test(v)) msg = 'Phone number must be exactly 11 digits.';
            } else if (field === 'kin_relationship') {
                if (!v) msg = 'Please select a relationship.';
            }
            if (msg) this.errs[field] = msg;
            else delete this.errs[field];
        },

        get canProceed() {
            const v = this.f;
            if (!(v.kin_full_name || '').trim()) return false;
            if (!this.nameRe.test((v.kin_full_name || '').trim())) return false;
            if (!this.elevenDigits.test((v.kin_phone || '').trim())) return false;
            if (!(v.kin_relationship || '').trim()) return false;
            return true;
        },

        trySubmit() {
            ['kin_full_name','kin_phone','kin_relationship'].forEach(f => { this.touched[f] = true; this.validateField(f); });
            if (!this.canProceed) return;
            this.$el.submit();
        },
    };
}
</script>
@endpush
