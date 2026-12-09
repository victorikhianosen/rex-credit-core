@extends('site.loans.personal.layout')
@php
$stepTitle = 'Education & Employment Details';
$fv = fn($k) => old($k, $draft[$k] ?? '');
@endphp

@section('content')
<form method="POST" action="{{ route('personal-loan.step.save', 'step-four') }}"
    x-data="step4Form()"
    x-init="init()"
    @submit.prevent="trySubmit"
    novalidate>
    @csrf

    {{-- Education --}}
    <div class="mb-6">
        <label class="block text-sm font-semibold text-rexNavy mb-3">Educational Status <span class="text-red-500">*</span></label>
        <div class="flex flex-wrap gap-2">
            @foreach(['Primary School Cert.','Secondary School Cert.','Graduate','Post Graduate'] as $opt)
                <button type="button" @click="f.educational_status = '{{ $opt }}'; touch('educational_status')"
                    :class="f.educational_status === '{{ $opt }}' ? 'active' : ''"
                    class="pill-btn">{{ $opt }}</button>
            @endforeach
        </div>
        <input type="hidden" name="educational_status" :value="f.educational_status">
        <p class="err mt-1" x-show="hasErr('educational_status')" x-text="errs.educational_status"></p>
    </div>

    <hr class="border-slate-100 mb-6">

    <p class="text-sm font-semibold text-rexNavy mb-4">Employment Details</p>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-5">
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Employment Status <span class="text-red-500">*</span></label>
            <select name="employment_status" x-model="f.employment_status" @change="touch('employment_status')"
                :class="hasErr('employment_status') ? 'inp inp-err' : 'inp'">
                <option value="">Select</option>
                @foreach(['Salaried','Self-Employed','Business Owner'] as $es)
                    <option value="{{ $es }}" @selected($fv('employment_status') === $es)>{{ $es }}</option>
                @endforeach
            </select>
            <p class="err" x-show="hasErr('employment_status')" x-text="errs.employment_status"></p>
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Company Name <span class="text-red-500">*</span></label>
            <input name="company_name" x-model="f.company_name" @blur="touch('company_name')"
                :class="hasErr('company_name') ? 'inp inp-err' : 'inp'"
                placeholder="Employer / company name" value="{{ $fv('company_name') }}">
            <p class="err" x-show="hasErr('company_name')" x-text="errs.company_name"></p>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-5">
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Industry <span class="text-red-500">*</span></label>
            <select name="industry" x-model="f.industry" @change="touch('industry')"
                :class="hasErr('industry') ? 'inp inp-err' : 'inp'">
                <option value="">Select</option>
                @foreach(['Agric','Military','Banking','Retail/Sales','Oil/Gas','Construction/Engineering','Real Estate','Telecoms','Power','Manufacturing','Health/Education/Govt','Media/Entertainment','Other'] as $ind)
                    <option value="{{ $ind }}" @selected($fv('industry') === $ind)>{{ $ind }}</option>
                @endforeach
            </select>
            <p class="err" x-show="hasErr('industry')" x-text="errs.industry"></p>
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Employment Month & Year</label>
            <input type="month" name="employment_month_year" x-model="f.employment_month_year"
                class="inp" value="{{ $fv('employment_month_year') }}">
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-5">
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Monthly Net Salary (₦) <span class="text-red-500">*</span></label>
            <input type="text" inputmode="decimal" x-ref="salary"
                :class="hasErr('monthly_net_salary') ? 'inp inp-err' : 'inp'"
                placeholder="e.g. 200,000.00"
                :value="salaryDisplay"
                @focus="$event.target.value = f.monthly_net_salary"
                @input="f.monthly_net_salary = $event.target.value.replace(/[^\d.]/g,''); $event.target.value = formatLive($event.target.value)"
                @blur="touch('monthly_net_salary'); $event.target.value = formatCurrency(f.monthly_net_salary)">
            <input type="hidden" name="monthly_net_salary" :value="f.monthly_net_salary">
            <p class="err" x-show="hasErr('monthly_net_salary')" x-text="errs.monthly_net_salary"></p>
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Monthly Net Expenses (₦)</label>
            <input type="text" inputmode="decimal"
                class="inp"
                placeholder="e.g. 80,000.00"
                :value="expensesDisplay"
                @focus="$event.target.value = f.monthly_net_expenses"
                @input="f.monthly_net_expenses = $event.target.value.replace(/[^\d.]/g,''); $event.target.value = formatLive($event.target.value)"
                @blur="$event.target.value = formatCurrency(f.monthly_net_expenses)">
            <input type="hidden" name="monthly_net_expenses" :value="f.monthly_net_expenses">
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-5">
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Salary Pay Dates</label>
            <input name="salary_pay_dates" x-model="f.salary_pay_dates" class="inp"
                placeholder="e.g. 25th of every month" value="{{ $fv('salary_pay_dates') }}">
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Work Address</label>
            <input name="work_address" x-model="f.work_address" class="inp"
                placeholder="Place of work address" value="{{ $fv('work_address') }}">
        </div>
    </div>

    <div class="bg-[#eef4ff] rounded-xl p-5 mb-8">
        <p class="text-xs font-semibold text-rexBlue uppercase tracking-wider mb-4">Fill at least one of the following</p>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-slate-800 mb-1.5">Official Work Email</label>
                <input type="email" name="work_email" x-model="f.work_email" class="inp bg-white"
                    placeholder="you@company.com" value="{{ $fv('work_email') }}">
                <p class="text-xs text-slate-400 mt-1">Your personal company email, not a general inbox.</p>
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-800 mb-1.5">Company Phone Number</label>
                <input type="tel" name="company_phone" x-model="f.company_phone"
                    @input="f.company_phone=f.company_phone.replace(/\D/g,'')"
                    class="inp bg-white" inputmode="numeric" maxlength="11"
                    placeholder="Company phone" value="{{ $fv('company_phone') }}">
            </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
            <div>
                <label class="block text-sm font-semibold text-slate-800 mb-1.5">Colleague's Name</label>
                <input name="colleague_name" x-model="f.colleague_name" class="inp bg-white"
                    placeholder="Colleague at workplace" value="{{ $fv('colleague_name') }}">
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-800 mb-1.5">Colleague's Phone Number</label>
                <input type="tel" name="colleague_phone" x-model="f.colleague_phone"
                    @input="f.colleague_phone=f.colleague_phone.replace(/\D/g,'')"
                    class="inp bg-white" inputmode="numeric" maxlength="11"
                    placeholder="Colleague's phone" value="{{ $fv('colleague_phone') }}">
            </div>
        </div>
    </div>

    <div class="flex justify-between">
        <a href="{{ route('personal-loan.step', 'step-three') }}" class="px-6 py-3 rounded-xl text-sm font-semibold bg-[#dbe8ff] text-rexNavy hover:bg-[#c3d9ff] transition">← Back</a>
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
$s4Data = [
    'educational_status'   => old('educational_status',   $draft['educational_status']   ?? ''),
    'employment_status'    => old('employment_status',    $draft['employment_status']    ?? ''),
    'company_name'         => old('company_name',         $draft['company_name']         ?? ''),
    'industry'             => old('industry',             $draft['industry']             ?? ''),
    'employment_month_year'=> old('employment_month_year',$draft['employment_month_year']?? ''),
    'monthly_net_salary'   => old('monthly_net_salary',   $draft['monthly_net_salary']   ?? ''),
    'monthly_net_expenses' => old('monthly_net_expenses', $draft['monthly_net_expenses'] ?? ''),
    'salary_pay_dates'     => old('salary_pay_dates',     $draft['salary_pay_dates']     ?? ''),
    'work_address'         => old('work_address',         $draft['work_address']         ?? ''),
    'work_email'           => old('work_email',           $draft['work_email']           ?? ''),
    'company_phone'        => old('company_phone',        $draft['company_phone']        ?? ''),
    'colleague_name'       => old('colleague_name',       $draft['colleague_name']       ?? ''),
    'colleague_phone'      => old('colleague_phone',      $draft['colleague_phone']      ?? ''),
];
@endphp
@push('scripts')
<script>
const s4ServerErrors = @json($errors->toArray());
const s4Init = @json($s4Data);

function step4Form() {
    return {
        f: { ...s4Init },
        salaryDisplay: '',
        expensesDisplay: '',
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
            this.salaryDisplay   = this.formatCurrency(this.f.monthly_net_salary);
            this.expensesDisplay = this.formatCurrency(this.f.monthly_net_expenses);
            Object.entries(s4ServerErrors).forEach(([k, msgs]) => {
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
            if (field === 'educational_status' && !v) msg = 'Please select your educational status.';
            else if (field === 'employment_status' && !v) msg = 'Please select your employment status.';
            else if (field === 'company_name' && !v) msg = 'Company name is required.';
            else if (field === 'industry' && !v) msg = 'Please select an industry.';
            else if (field === 'monthly_net_salary' && !v) msg = 'Monthly net salary is required.';
            if (msg) this.errs[field] = msg;
            else delete this.errs[field];
        },

        get canProceed() {
            const f = this.f;
            return !!(f.educational_status && f.employment_status && (f.company_name||'').trim() && f.industry && (f.monthly_net_salary||'').toString().trim());
        },

        trySubmit() {
            ['educational_status','employment_status','company_name','industry','monthly_net_salary'].forEach(k => {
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
