@extends('site.loans.public.layout')
@php $stepTitle = 'Documents & Declaration'; @endphp

@section('content')
<form method="POST" action="{{ route('public-loan.store') }}"
    enctype="multipart/form-data"
    x-data="{ hdyk: '{{ old('how_did_you_know', $draft['how_did_you_know'] ?? '') }}', photoName: '', idName: '', statementName: '', payslipName: '', sigName: '', extraName: '', confirmed: false }"
    novalidate>
    @csrf

    {{-- All draft fields as hidden inputs --}}
    @foreach([
        'title','first_name','middle_name','last_name','bvn','nin','date_of_birth','mobile_number','home_address','state','lga',
        'kin_first_name','kin_last_name','kin_mobile_number','kin_email','kin_home_address',
        'date_of_employment','employee_type','employer','command_unit','ippis_number','grade_level','last_month_net_pay',
        'loan_amount_requested','loan_tenure_months','purpose_of_loan','salary_account_number','salary_bank',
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
                    <input type="file" name="passport_photograph" accept=".jpg,.jpeg,.png,.pdf" class="hidden" required
                        @change="photoName = $event.target.files[0]?.name || ''">
                    <div class="w-9 h-9 rounded-lg bg-[#dbe8ff] flex items-center justify-center">
                        <svg class="w-5 h-5 text-rexBlue" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v12m0 0l-4-4m4 4l4-4M4 20h16"/></svg>
                    </div>
                    <span class="text-sm font-semibold text-slate-700" x-text="photoName || 'Passport Photo'"></span>
                    <span class="text-xs text-slate-400">JPG, PNG or PDF — max 5 MB</span>
                </label>
                @error('passport_photograph')<p class="err mt-1">{{ $message }}</p>@enderror
            </div>

            {{-- Work ID Card --}}
            <div>
                <label class="block text-sm font-semibold text-slate-800 mb-1.5">Work ID Card <span class="text-red-500">*</span></label>
                <label class="cursor-pointer flex flex-col items-center justify-center gap-2 border-2 border-dashed border-[#c3d9ff] bg-[#eef4ff] rounded-xl px-4 py-8 text-center hover:bg-[#e4eeff] transition">
                    <input type="file" name="work_id_card" accept=".jpg,.jpeg,.png,.pdf" class="hidden" required
                        @change="idName = $event.target.files[0]?.name || ''">
                    <div class="w-9 h-9 rounded-lg bg-[#dbe8ff] flex items-center justify-center">
                        <svg class="w-5 h-5 text-rexBlue" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v12m0 0l-4-4m4 4l4-4M4 20h16"/></svg>
                    </div>
                    <span class="text-sm font-semibold text-slate-700" x-text="idName || 'Work ID Card'"></span>
                    <span class="text-xs text-slate-400">JPG, PNG or PDF — max 5 MB</span>
                </label>
                @error('work_id_card')<p class="err mt-1">{{ $message }}</p>@enderror
            </div>

            {{-- Bank Statement --}}
            <div>
                <label class="block text-sm font-semibold text-slate-800 mb-1.5">Bank Statement <span class="text-red-500">*</span></label>
                <label class="cursor-pointer flex flex-col items-center justify-center gap-2 border-2 border-dashed border-[#c3d9ff] bg-[#eef4ff] rounded-xl px-4 py-8 text-center hover:bg-[#e4eeff] transition">
                    <input type="file" name="bank_statement" accept=".jpg,.jpeg,.png,.pdf" class="hidden" required
                        @change="statementName = $event.target.files[0]?.name || ''">
                    <div class="w-9 h-9 rounded-lg bg-[#dbe8ff] flex items-center justify-center">
                        <svg class="w-5 h-5 text-rexBlue" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v12m0 0l-4-4m4 4l4-4M4 20h16"/></svg>
                    </div>
                    <span class="text-sm font-semibold text-slate-700" x-text="statementName || 'Bank Statement'"></span>
                    <span class="text-xs text-slate-400">JPG, PNG or PDF — max 10 MB</span>
                </label>
                @error('bank_statement')<p class="err mt-1">{{ $message }}</p>@enderror
            </div>

            {{-- Last Payslip --}}
            <div>
                <label class="block text-sm font-semibold text-slate-800 mb-1.5">Last Payslip <span class="text-red-500">*</span></label>
                <label class="cursor-pointer flex flex-col items-center justify-center gap-2 border-2 border-dashed border-[#c3d9ff] bg-[#eef4ff] rounded-xl px-4 py-8 text-center hover:bg-[#e4eeff] transition">
                    <input type="file" name="last_payslip" accept=".jpg,.jpeg,.png,.pdf" class="hidden" required
                        @change="payslipName = $event.target.files[0]?.name || ''">
                    <div class="w-9 h-9 rounded-lg bg-[#dbe8ff] flex items-center justify-center">
                        <svg class="w-5 h-5 text-rexBlue" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v12m0 0l-4-4m4 4l4-4M4 20h16"/></svg>
                    </div>
                    <span class="text-sm font-semibold text-slate-700" x-text="payslipName || 'Last Payslip'"></span>
                    <span class="text-xs text-slate-400">JPG, PNG or PDF — max 5 MB</span>
                </label>
                @error('last_payslip')<p class="err mt-1">{{ $message }}</p>@enderror
            </div>
        </div>

        {{-- Signature / Loan Form --}}
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1.5">Signature / Signed Loan Form <span class="text-red-500">*</span></label>
            <label class="cursor-pointer flex flex-col items-center justify-center gap-2 border-2 border-dashed border-[#c3d9ff] bg-[#eef4ff] rounded-xl px-4 py-8 text-center hover:bg-[#e4eeff] transition">
                <input type="file" name="signature" accept=".jpg,.jpeg,.png,.pdf" class="hidden" required
                    @change="sigName = $event.target.files[0]?.name || ''">
                <div class="w-9 h-9 rounded-lg bg-[#dbe8ff] flex items-center justify-center">
                    <svg class="w-5 h-5 text-rexBlue" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v12m0 0l-4-4m4 4l4-4M4 20h16"/></svg>
                </div>
                <span class="text-sm font-semibold text-slate-700" x-text="sigName || 'Signature or Signed Loan Form'"></span>
                <span class="text-xs text-slate-400">JPG, PNG or PDF — max 5 MB</span>
            </label>
            @error('signature')<p class="err mt-1">{{ $message }}</p>@enderror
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
                <span class="text-xs text-slate-400">Utility bills, offer letter, etc.</span>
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
    <input type="hidden" name="terms_accepted" value="1">

    <div class="flex justify-between">
        <a href="{{ route('public-loan.step', 'step-four') }}" class="px-6 py-3 rounded-xl text-sm font-semibold bg-[#dbe8ff] text-rexNavy hover:bg-[#c3d9ff] transition">← Back</a>
        <button type="submit"
            :disabled="!confirmed"
            :class="confirmed ? 'bg-rexNavy hover:bg-blue-900 cursor-pointer shadow' : 'bg-slate-300 cursor-not-allowed'"
            class="px-8 py-3 rounded-xl text-sm font-semibold text-white transition">
            Submit Application
        </button>
    </div>
</form>
@endsection
