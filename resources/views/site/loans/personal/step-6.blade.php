@extends('site.loans.personal.layout')
@php $stepTitle = 'Documents & Declaration'; @endphp

@section('content')
<form method="POST" action="{{ route('personal-loan.store') }}"
    enctype="multipart/form-data"
    x-data="{ hdyk: '{{ old('how_did_you_know', $draft['how_did_you_know'] ?? '') }}', photoName: '', payslipName: '', extraName: '', confirmed: false }"
    novalidate>
    @csrf

    {{-- All draft fields as hidden inputs --}}
    @foreach([
        'title','first_name','middle_name','last_name','bvn','nin','date_of_birth','gender',
        'mobile','other_number','social_media','email','home_address','state','city','lga',
        'landmark','residential_status','living_since','living_with','means_of_id','id_number',
        'marital_status','number_of_children','number_of_dependants',
        'kin_full_name','kin_phone','kin_address','kin_relationship',
        'educational_status','employment_status','company_name','industry',
        'employment_month_year','monthly_net_salary','monthly_net_expenses',
        'salary_pay_dates','work_address','work_email','company_phone',
        'colleague_name','colleague_phone',
        'loan_amount','loan_tenure','loan_purpose',
        'bank_name','account_name','account_number',
    ] as $field)
        <input type="hidden" name="{{ $field }}" value="{{ $draft[$field] ?? '' }}">
    @endforeach
    <input type="hidden" name="email" value="{{ $verifiedEmail }}">

    {{-- Documents --}}
    <div class="space-y-5 mb-8">
        <p class="text-sm font-semibold text-rexNavy">Documents</p>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            {{-- Passport Photo --}}
            <div>
                <label class="block text-sm font-semibold text-slate-800 mb-1.5">Passport Photograph <span class="text-red-500">*</span></label>
                <label class="cursor-pointer flex flex-col items-center justify-center gap-2 border-2 border-dashed border-[#c3d9ff] bg-[#eef4ff] rounded-xl px-4 py-8 text-center hover:bg-[#e4eeff] transition">
                    <input type="file" name="passport_photo" accept=".jpg,.jpeg,.png,.pdf" class="hidden" required
                        @change="photoName = $event.target.files[0]?.name || ''">
                    <div class="w-9 h-9 rounded-lg bg-[#dbe8ff] flex items-center justify-center">
                        <svg class="w-5 h-5 text-rexBlue" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v12m0 0l-4-4m4 4l4-4M4 20h16"/></svg>
                    </div>
                    <span class="text-sm font-semibold text-slate-700" x-text="photoName || 'Passport Photo'"></span>
                    <span class="text-xs text-slate-400">JPG, PNG or PDF — max 5 MB</span>
                </label>
                @error('passport_photo')<p class="err mt-1">{{ $message }}</p>@enderror
            </div>

            {{-- Payslip --}}
            <div>
                <label class="block text-sm font-semibold text-slate-800 mb-1.5">Payslip or Employment Letter <span class="text-red-500">*</span></label>
                <label class="cursor-pointer flex flex-col items-center justify-center gap-2 border-2 border-dashed border-[#c3d9ff] bg-[#eef4ff] rounded-xl px-4 py-8 text-center hover:bg-[#e4eeff] transition">
                    <input type="file" name="payslip" accept=".jpg,.jpeg,.png,.pdf" class="hidden" required
                        @change="payslipName = $event.target.files[0]?.name || ''">
                    <div class="w-9 h-9 rounded-lg bg-[#dbe8ff] flex items-center justify-center">
                        <svg class="w-5 h-5 text-rexBlue" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v12m0 0l-4-4m4 4l4-4M4 20h16"/></svg>
                    </div>
                    <span class="text-sm font-semibold text-slate-700" x-text="payslipName || 'Payslip or employment letter'"></span>
                    <span class="text-xs text-slate-400">JPG, PNG or PDF — max 5 MB</span>
                </label>
                @error('payslip')<p class="err mt-1">{{ $message }}</p>@enderror
            </div>
        </div>

        {{-- Additional Documents --}}
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Additional Documents</label>
            <label class="cursor-pointer flex flex-col items-center justify-center gap-2 border-2 border-dashed border-[#c3d9ff] bg-[#eef4ff] rounded-xl px-4 py-8 text-center hover:bg-[#e4eeff] transition">
                <input type="file" name="additional_documents[]" multiple accept=".jpg,.jpeg,.png,.pdf" class="hidden"
                    @change="extraName = $event.target.files.length ? $event.target.files.length + ' file(s) selected' : ''">
                <div class="w-9 h-9 rounded-lg bg-[#dbe8ff] flex items-center justify-center">
                    <svg class="w-5 h-5 text-rexBlue" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v12m0 0l-4-4m4 4l4-4M4 20h16"/></svg>
                </div>
                <span class="text-sm font-semibold text-slate-700" x-text="extraName || 'Select multiple files'"></span>
                <span class="text-xs text-slate-400">Utility bills, bank statements, ID card etc.</span>
            </label>
        </div>
    </div>

    {{-- How did you know --}}
    <div class="mb-6">
        <label class="block text-sm font-semibold text-rexNavy mb-3">How did you know about us?</label>
        <div class="flex flex-wrap gap-2">
            @foreach(['SMS','Email','Radio','Flyers','Social Media','Bill Board','Website','Referral','Sales Person'] as $src)
                <button type="button" @click="hdyk = '{{ $src }}'"
                    :class="hdyk === '{{ $src }}' ? 'active' : ''"
                    class="pill-btn">{{ $src }}</button>
            @endforeach
        </div>
        <input type="hidden" name="how_did_you_know" :value="hdyk">
    </div>

    {{-- Confirm --}}
    <label class="flex items-start gap-3 bg-[#eef4ff] rounded-xl p-4 cursor-pointer mb-6">
        <input type="checkbox" x-model="confirmed" class="mt-0.5 w-4 h-4 shrink-0">
        <span class="text-sm text-slate-600 leading-relaxed">
            I confirm that all information provided is true, complete and accurate. I authorise Rex to make enquiries necessary to evaluate my application.
        </span>
    </label>
    <input type="hidden" name="confirmed" value="1">

    <div class="flex justify-between">
        <a href="{{ route('personal-loan.step', 'step-five') }}" class="px-6 py-3 rounded-xl text-sm font-semibold bg-[#dbe8ff] text-rexNavy hover:bg-[#c3d9ff] transition">← Back</a>
        <button type="submit"
            :disabled="!confirmed"
            :class="confirmed ? 'bg-rexNavy hover:bg-blue-900 cursor-pointer shadow' : 'bg-slate-300 cursor-not-allowed'"
            class="px-8 py-3 rounded-xl text-sm font-semibold text-white transition">
            Submit Application
        </button>
    </div>
</form>
@endsection
