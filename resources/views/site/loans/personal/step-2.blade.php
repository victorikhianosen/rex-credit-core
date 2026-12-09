@extends('site.loans.personal.layout')
@php $stepTitle = 'Marital Status & Dependants'; @endphp

@section('content')
<form method="POST" action="{{ route('personal-loan.step.save', 'step-two') }}"
    x-data="step2Form()"
    x-init="init()"
    @submit.prevent="trySubmit"
    novalidate>
    @csrf

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-5">
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Marital Status <span class="text-red-500">*</span></label>
            <select name="marital_status" x-model="f.marital_status" @change="touch('marital_status')"
                :class="hasErr('marital_status') ? 'inp inp-err' : 'inp'">
                <option value="">Select</option>
                @foreach(['Single','Married','Divorced','Widowed'] as $ms)
                    <option value="{{ $ms }}" @selected(old('marital_status', $draft['marital_status'] ?? '') === $ms)>{{ $ms }}</option>
                @endforeach
            </select>
            <p class="err" x-show="hasErr('marital_status')" x-text="errs.marital_status"></p>
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Number of Children</label>
            <input type="number" name="number_of_children" x-model="f.number_of_children" min="0"
                class="inp" placeholder="0" value="{{ old('number_of_children', $draft['number_of_children'] ?? '') }}">
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Number of Dependants</label>
            <input type="number" name="number_of_dependants" x-model="f.number_of_dependants" min="0"
                class="inp" placeholder="0" value="{{ old('number_of_dependants', $draft['number_of_dependants'] ?? '') }}">
        </div>
    </div>

    <div class="flex justify-between pt-2">
        <a href="{{ route('personal-loan.step', 'step-one') }}" class="px-6 py-3 rounded-xl text-sm font-semibold bg-[#dbe8ff] text-rexNavy hover:bg-[#c3d9ff] transition">← Back</a>
        <button type="submit"
            :disabled="!canProceed"
            :class="canProceed ? 'bg-rexNavy hover:bg-blue-900 cursor-pointer shadow' : 'bg-slate-300 cursor-not-allowed'"
            class="px-8 py-3 rounded-xl text-sm font-semibold text-white transition">
            Proceed →
        </button>
    </div>
</form>
@endsection

@php $s2Data = ['marital_status' => old('marital_status', $draft['marital_status'] ?? '')]; @endphp
@push('scripts')
<script>
const s2ServerErrors = @json($errors->toArray());
const s2Draft = @json($s2Data);

function step2Form() {
    return {
        f: { marital_status: s2Draft.marital_status },
        touched: {},
        errs: {},

        init() {
            Object.entries(s2ServerErrors).forEach(([k, msgs]) => {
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
            if (field === 'marital_status' && !v) msg = 'Please select your marital status.';
            if (msg) this.errs[field] = msg;
            else delete this.errs[field];
        },

        get canProceed() {
            return !!(this.f.marital_status || '').trim();
        },

        trySubmit() {
            this.touched.marital_status = true;
            this.validateField('marital_status');
            if (!this.canProceed) return;
            this.$el.submit();
        },
    };
}
</script>
@endpush
