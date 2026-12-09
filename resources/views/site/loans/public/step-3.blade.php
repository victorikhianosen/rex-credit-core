@extends('site.loans.public.layout')
@php
$stepTitle = 'Employment Details';
$f = fn($k) => old($k, $draft[$k] ?? '');
@endphp

@section('content')
<form method="POST" action="{{ route('public-loan.step.save', 'step-three') }}"
    x-data="pub3Form()"
    x-init="init()"
    @submit.prevent="trySubmit"
    novalidate>
    @csrf

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-5">
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Date of Employment <span class="text-red-500">*</span></label>
            <input type="date" name="date_of_employment" x-model="f.date_of_employment" @blur="touch('date_of_employment')"
                :class="hasErr('date_of_employment') ? 'inp inp-err' : 'inp'"
                max="{{ date('Y-m-d') }}" value="{{ $f('date_of_employment') }}">
            <p class="err" x-show="hasErr('date_of_employment')" x-text="errs.date_of_employment"></p>
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Employee Type <span class="text-red-500">*</span></label>
            <select name="employee_type" x-model="f.employee_type" @change="touch('employee_type')"
                :class="hasErr('employee_type') ? 'inp inp-err' : 'inp'">
                <option value="">Select</option>
                @foreach(['Federal','State','Local Government','Paramilitary','Military'] as $et)
                    <option value="{{ $et }}" @selected($f('employee_type') === $et)>{{ $et }}</option>
                @endforeach
            </select>
            <p class="err" x-show="hasErr('employee_type')" x-text="errs.employee_type"></p>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-5">
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Employer / Ministry <span class="text-red-500">*</span></label>
            <input name="employer" x-model="f.employer" @blur="touch('employer')"
                :class="hasErr('employer') ? 'inp inp-err' : 'inp'"
                placeholder="e.g. Ministry of Finance" value="{{ $f('employer') }}">
            <p class="err" x-show="hasErr('employer')" x-text="errs.employer"></p>
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Command / Unit</label>
            <input name="command_unit" x-model="f.command_unit" class="inp"
                placeholder="e.g. Finance Unit" value="{{ $f('command_unit') }}">
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-5">
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">IPPIS Number <span class="text-red-500">*</span></label>
            <input name="ippis_number" x-model="f.ippis_number" @blur="touch('ippis_number')"
                :class="hasErr('ippis_number') ? 'inp inp-err' : 'inp'"
                placeholder="IPPIS / Employee ID" value="{{ $f('ippis_number') }}">
            <p class="err" x-show="hasErr('ippis_number')" x-text="errs.ippis_number"></p>
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Grade Level <span class="text-red-500">*</span></label>
            <input name="grade_level" x-model="f.grade_level" @blur="touch('grade_level')"
                :class="hasErr('grade_level') ? 'inp inp-err' : 'inp'"
                placeholder="e.g. GL 10 Step 3" value="{{ $f('grade_level') }}">
            <p class="err" x-show="hasErr('grade_level')" x-text="errs.grade_level"></p>
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Last Month Net Pay (₦) <span class="text-red-500">*</span></label>
            <input type="text" inputmode="decimal" x-ref="netpay"
                :class="hasErr('last_month_net_pay') ? 'inp inp-err' : 'inp'"
                placeholder="e.g. 150,000.00"
                :value="netPayDisplay"
                @focus="$event.target.value = f.last_month_net_pay"
                @input="f.last_month_net_pay = $event.target.value.replace(/[^\d.]/g,''); $event.target.value = formatLive($event.target.value)"
                @blur="touch('last_month_net_pay'); $event.target.value = formatCurrency(f.last_month_net_pay)">
            <input type="hidden" name="last_month_net_pay" :value="f.last_month_net_pay">
            <p class="err" x-show="hasErr('last_month_net_pay')" x-text="errs.last_month_net_pay"></p>
        </div>
    </div>

    <div class="flex justify-between mt-8">
        <a href="{{ route('public-loan.step', 'step-two') }}" class="px-6 py-3 rounded-xl text-sm font-semibold bg-[#dbe8ff] text-rexNavy hover:bg-[#c3d9ff] transition">← Back</a>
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
$p3Data = [
    'date_of_employment' => $f('date_of_employment'),
    'employee_type'      => $f('employee_type'),
    'employer'           => $f('employer'),
    'command_unit'       => $f('command_unit'),
    'ippis_number'       => $f('ippis_number'),
    'grade_level'        => $f('grade_level'),
    'last_month_net_pay' => $f('last_month_net_pay'),
];
@endphp
@push('scripts')
<script>
const p3Init       = @json($p3Data);
const p3ServerErrs = @json($errors->toArray());

function pub3Form() {
    return {
        f: { ...p3Init },
        netPayDisplay: '',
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
            this.netPayDisplay = this.formatCurrency(this.f.last_month_net_pay);
            Object.entries(p3ServerErrs).forEach(([k, msgs]) => {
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
            if (field === 'date_of_employment' && !v) msg = 'Date of employment is required.';
            else if (field === 'employee_type' && !v) msg = 'Please select an employee type.';
            else if (field === 'employer' && !v) msg = 'Employer / ministry is required.';
            else if (field === 'ippis_number' && !v) msg = 'IPPIS number is required.';
            else if (field === 'grade_level' && !v) msg = 'Grade level is required.';
            else if (field === 'last_month_net_pay' && !v) msg = 'Last month net pay is required.';
            if (msg) this.errs[field] = msg;
            else delete this.errs[field];
        },

        get canProceed() {
            const f = this.f;
            return !!(
                f.date_of_employment &&
                f.employee_type &&
                (f.employer || '').trim() &&
                (f.ippis_number || '').trim() &&
                (f.grade_level || '').trim() &&
                (f.last_month_net_pay || '').toString().trim()
            );
        },

        trySubmit() {
            const req = ['date_of_employment','employee_type','employer','ippis_number','grade_level','last_month_net_pay'];
            req.forEach(k => { this.touched[k] = true; this.validateField(k); });
            if (!this.canProceed) return;
            this.$el.submit();
        },
    };
}
</script>
@endpush
