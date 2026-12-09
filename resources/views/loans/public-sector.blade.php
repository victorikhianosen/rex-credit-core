@extends('layouts.public-loan')

@section('title', 'Public Sector Loan Application')
@section('meta_description', 'Apply for a public sector loan with Rex Africa. For government employees, MDAs, and security agencies.')

@section('benefits')
    <span class="benefit-pill">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        No guarantor required
    </span>
    <span class="benefit-pill">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        Fast approval
    </span>
    <span class="benefit-pill">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"/></svg>
        Salary deduction repayment
    </span>
@endsection

@section('page_title', 'Public Sector Loan Application')
@section('page_subtitle', 'For federal and state government employees, MDAs, security agencies, and institutions.')

@section('content')
<form action="{{ url('/loans/public-sector') }}" method="POST" enctype="multipart/form-data" id="loan-form">
@include('loans.partials.guard')
@csrf

{{-- ── Personal Data ── --}}
<div class="section-card">
    <p class="section-header">Personal Data</p>
    <div class="grid sm:grid-cols-4 gap-4 mb-4">
        <div class="field-group">
            <label class="form-label">Title</label>
            <select name="title" class="form-input">
                <option value="">Select</option>
                @foreach(['Mr','Mrs','Ms','Dr','Prof','Engr'] as $t)
                <option value="{{ $t }}" {{ old('title') === $t ? 'selected' : '' }}>{{ $t }}</option>
                @endforeach
            </select>
        </div>
        <div class="field-group sm:col-span-1">
            <label class="form-label">First Name <span class="req">*</span></label>
            <input type="text" name="first_name" class="form-input" value="{{ old('first_name') }}" placeholder="First name" required>
        </div>
        <div class="field-group sm:col-span-1">
            <label class="form-label">Middle Name</label>
            <input type="text" name="middle_name" class="form-input" value="{{ old('middle_name') }}" placeholder="Middle name">
        </div>
        <div class="field-group sm:col-span-1">
            <label class="form-label">Last Name <span class="req">*</span></label>
            <input type="text" name="last_name" class="form-input" value="{{ old('last_name') }}" placeholder="Last name" required>
        </div>
    </div>
    <div class="grid sm:grid-cols-2 gap-4 mb-4">
        <div class="field-group">
            <label class="form-label">Date of Birth</label>
            <input type="date" name="dob" class="form-input" value="{{ old('dob') }}">
        </div>
        <div class="field-group">
            <label class="form-label">Home Address</label>
            <input type="text" name="address" class="form-input" value="{{ old('address') }}" placeholder="Street address">
        </div>
    </div>
    <div class="grid sm:grid-cols-2 gap-4 mb-4">
        <div class="field-group">
            <label class="form-label">Bank Verification Number (BVN)</label>
            <input type="text" name="bvn" class="form-input" value="{{ old('bvn') }}" placeholder="11-digit BVN" maxlength="11">
        </div>
        <div class="field-group">
            <label class="form-label">National Identity Number (NIN)</label>
            <input type="text" name="nin" class="form-input" value="{{ old('nin') }}" placeholder="11-digit NIN" maxlength="11">
        </div>
    </div>
    <div class="grid sm:grid-cols-2 gap-4">
        <div class="field-group">
            <label class="form-label">Phone Number <span class="req">*</span></label>
            <input type="tel" name="phone" class="form-input" value="{{ old('phone') }}" placeholder="e.g. 08012345678" required>
        </div>
        <div class="field-group">
            <label class="form-label">Email Address <span class="req">*</span></label>
            <input type="email" name="email" class="form-input" value="{{ old('email', session('loan_verified.email')) }}" readonly placeholder="you@example.com" required>
        </div>
    </div>
</div>

{{-- ── Next of Kin ── --}}
<div class="section-card">
    <p class="section-header">Next of Kin</p>
    <div class="grid sm:grid-cols-2 gap-4 mb-4">
        <div class="field-group">
            <label class="form-label">First Name</label>
            <input type="text" name="next_of_kin_first" class="form-input" placeholder="First name">
        </div>
        <div class="field-group">
            <label class="form-label">Last Name</label>
            <input type="text" name="next_of_kin_name" class="form-input" value="{{ old('next_of_kin_name') }}" placeholder="Last name">
        </div>
    </div>
    <div class="grid sm:grid-cols-2 gap-4 mb-4">
        <div class="field-group">
            <label class="form-label">Phone Number</label>
            <input type="tel" name="next_of_kin_phone" class="form-input" value="{{ old('next_of_kin_phone') }}" placeholder="Phone number">
        </div>
        <div class="field-group">
            <label class="form-label">Email Address</label>
            <input type="email" name="next_of_kin_email" class="form-input" value="{{ old('next_of_kin_email') }}" placeholder="Email address">
        </div>
    </div>
    <div class="field-group">
        <label class="form-label">Home Address</label>
        <input type="text" name="next_of_kin_address" class="form-input" value="{{ old('next_of_kin_address') }}" placeholder="Next of kin address">
    </div>
</div>

{{-- ── Employment Details ── --}}
<div class="section-card">
    <p class="section-header">Employment Details</p>
    <div class="grid sm:grid-cols-2 gap-4 mb-4">
        <div class="field-group">
            <label class="form-label">Date of Employment <span class="req">*</span></label>
            <input type="date" name="employment_date" class="form-input" value="{{ old('employment_date') }}" required>
        </div>
        <div class="field-group">
            <label class="form-label">Employee Type <span class="req">*</span></label>
            <select name="employment_type" class="form-input" required>
                <option value="">Select employee type</option>
                @foreach([
                    'FCTA'                => 'FCTA',
                    'MDAs'                => 'MDAs',
                    'Military'            => 'Military',
                    'Paramilitary'        => 'Paramilitary',
                    'Police'              => 'Police',
                    'Tertiary Institution'=> 'Tertiary Institution',
                ] as $val => $label)
                <option value="{{ $val }}" {{ old('employment_type') === $val ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="field-group mb-4">
        <label class="form-label">Employer / Ministry / Agency <span class="req">*</span></label>
        <select name="employer" class="form-input" required>
            <option value="">Select employer</option>
            @foreach([
                'Nigeria Police Force',
                'Nigeria Customs Service',
                'Nigeria Security and Civil Defence Corps',
                'Nigeria Correctional Service',
                'Federal Road Safety Corps',
                'Federal Fire Service',
                'MDAs - Federal Ministries',
                'MDAs - Federal Government College',
                'MDAs - Federal Government Girl\'s College',
                'MDAs - Federal College',
                'MDAs - Federal Technical College',
                'MDAs - Federal Science and Technical College',
                'MDAs - Technology Business Incubator Centre',
                'MDAs - BioResources Development Centre',
                'MDAs - Others',
                'Federal Capital Territory Administration (FCTA)',
                'Universities / Tertiary Institution',
                'Military',
            ] as $emp)
            <option value="{{ $emp }}" {{ old('employer') === $emp ? 'selected' : '' }}>{{ $emp }}</option>
            @endforeach
        </select>
    </div>
    <div class="grid sm:grid-cols-2 gap-4 mb-4">
        <div class="field-group">
            <label class="form-label">Command / Unit</label>
            <input type="text" name="command" class="form-input" value="{{ old('command') }}" placeholder="e.g. Zone 7 Command">
        </div>
        <div class="field-group">
            <label class="form-label">IPPIS Number <span class="req">*</span></label>
            <input type="text" name="ippis" class="form-input" value="{{ old('ippis') }}" placeholder="IPPIS number" required>
        </div>
    </div>
    <div class="grid sm:grid-cols-2 gap-4">
        <div class="field-group">
            <label class="form-label">Grade Level</label>
            <input type="text" name="grade_level" class="form-input" value="{{ old('grade_level') }}" placeholder="e.g. GL 08">
        </div>
        <div class="field-group">
            <label class="form-label">Last Month Net Pay (₦) <span class="req">*</span></label>
            <input type="text" name="net_pay" class="form-input" value="{{ old('net_pay') }}" placeholder="e.g. 150000" required>
        </div>
    </div>
</div>

{{-- ── Loan Details ── --}}
<div class="section-card">
    <p class="section-header">Loan Application Details</p>
    <div class="grid sm:grid-cols-3 gap-4 mb-4">
        <div class="field-group">
            <label class="form-label">Loan Amount Requested (₦) <span class="req">*</span></label>
            <input type="number" name="loan_amount" class="form-input" value="{{ old('loan_amount') }}" placeholder="e.g. 500000" min="50000" required>
        </div>
        <div class="field-group">
            <label class="form-label">Loan Tenure (months) <span class="req">*</span></label>
            <input type="number" name="tenor" class="form-input" value="{{ old('tenor') }}" placeholder="e.g. 12" min="1" max="60" required>
        </div>
        <div class="field-group">
            <label class="form-label">Purpose of Loan</label>
            <select name="purpose" class="form-input">
                <option value="">Select purpose</option>
                @foreach(['Education','Feeding / Family','Healthcare','Housing / Accommodation','Business','Other'] as $p)
                <option value="{{ $p }}" {{ old('purpose') === $p ? 'selected' : '' }}>{{ $p }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="field-group">
        <label class="flex items-center gap-3 cursor-pointer">
            <input type="checkbox" name="customer_status" value="Yes" {{ old('customer_status') === 'Yes' ? 'checked' : '' }}
                   class="w-4 h-4 accent-[#002766]">
            <span class="text-sm text-gray-700">I am an existing customer with a running loan</span>
        </label>
    </div>
</div>

{{-- ── Salary Account ── --}}
<div class="section-card">
    <p class="section-header">Fund Transfer — Salary Account</p>
    <div class="grid sm:grid-cols-2 gap-4">
        <div class="field-group">
            <label class="form-label">Salary Account Number <span class="req">*</span></label>
            <input type="text" name="account_number" class="form-input" value="{{ old('account_number') }}" placeholder="10-digit account number" maxlength="10" required>
        </div>
        <div class="field-group">
            <label class="form-label">Bank <span class="req">*</span></label>
            <input type="text" name="bank_name" class="form-input" value="{{ old('bank_name') }}" placeholder="e.g. First Bank" required>
        </div>
    </div>
</div>

{{-- ── Attachments ── --}}
<div class="section-card">
    <p class="section-header">Attachments</p>
    <div class="grid sm:grid-cols-2 gap-5">
        <div class="field-group">
            <label class="form-label">Passport Photograph <span class="req">*</span></label>
            <div class="relative file-upload-area">
                <input type="file" name="photo" accept="image/*,.pdf" required>
                <svg class="w-8 h-8 text-gray-400 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                <p class="text-sm text-gray-500">Drop file or <span class="text-[#5b89e5] font-medium">browse</span></p>
                <p class="text-xs text-gray-400 mt-1">JPG, PNG or PDF — max 5MB</p>
            </div>
        </div>
        <div class="field-group">
            <label class="form-label">Official Work ID Card <span class="req">*</span></label>
            <div class="relative file-upload-area">
                <input type="file" name="id_card" accept="image/*,.pdf" required>
                <svg class="w-8 h-8 text-gray-400 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2"/></svg>
                <p class="text-sm text-gray-500">Drop file or <span class="text-[#5b89e5] font-medium">browse</span></p>
                <p class="text-xs text-gray-400 mt-1">JPG, PNG or PDF — max 5MB</p>
            </div>
        </div>
        <div class="field-group">
            <label class="form-label">Bank Statement / Other Documents</label>
            <div class="relative file-upload-area">
                <input type="file" name="bank_statement" accept="image/*,.pdf">
                <svg class="w-8 h-8 text-gray-400 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <p class="text-sm text-gray-500">Drop file or <span class="text-[#5b89e5] font-medium">browse</span></p>
                <p class="text-xs text-gray-400 mt-1">JPG, PNG or PDF — max 10MB</p>
            </div>
        </div>
        <div class="field-group">
            <label class="form-label">Last Month Payslip</label>
            <div class="relative file-upload-area">
                <input type="file" name="payslip" accept="image/*,.pdf">
                <svg class="w-8 h-8 text-gray-400 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <p class="text-sm text-gray-500">Drop file or <span class="text-[#5b89e5] font-medium">browse</span></p>
                <p class="text-xs text-gray-400 mt-1">JPG, PNG or PDF — max 5MB</p>
            </div>
        </div>
        <div class="field-group sm:col-span-2">
            <label class="form-label">Signature</label>
            <div class="relative file-upload-area">
                <input type="file" name="loan_form" accept="image/*,.pdf">
                <svg class="w-8 h-8 text-gray-400 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                <p class="text-sm text-gray-500">Upload your signed signature or form — Drop file or <span class="text-[#5b89e5] font-medium">browse</span></p>
                <p class="text-xs text-gray-400 mt-1">JPG, PNG or PDF — max 5MB</p>
            </div>
        </div>
        <div class="field-group sm:col-span-2">
            <label class="form-label">Additional Documents</label>
            <div class="relative file-upload-area">
                <input type="file" name="other_files[]" accept="image/*,.pdf" multiple>
                <svg class="w-8 h-8 text-gray-400 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                <p class="text-sm text-gray-500">Select multiple files — Drop files or <span class="text-[#5b89e5] font-medium">browse</span></p>
                <p class="text-xs text-gray-400 mt-1">JPG, PNG or PDF — max 10MB each</p>
            </div>
        </div>
    </div>
</div>

{{-- ── Account Officer & Terms ── --}}
<div class="section-card">
    <p class="section-header">Other Information</p>
    <div class="field-group mb-5">
        <label class="form-label">Account Officer Email</label>
        <input type="email" name="officer_email" class="form-input" value="{{ old('officer_email') }}" placeholder="officer@rexafrica.com">
    </div>
    <div class="bg-[#f8faff] border border-[#e8edf8] rounded-xl p-4 text-xs text-gray-500 leading-relaxed mb-5" style="max-height:180px;overflow-y:auto;">
        <p class="font-semibold text-gray-700 mb-2">Terms and Conditions</p>
        <p>RexCredit Limited agrees to make available the loan amount shown on the terms set out in this agreement. Interest rate: 3.99% per month fixed for the period of the loan. Repayment will be deducted directly from your salary. A default fee of 7% of outstanding principal applies on any missed repayment. Pre-liquidation penalty: 5% flat on amount to be liquidated plus accrued interest. By submitting this application you confirm that all information provided is true, complete, and accurate, and you authorise Rex to make any enquiry necessary to evaluate your application. Disbursement is subject to availability of funds and CBN Regulations.</p>
    </div>
    <label class="flex items-start gap-3 cursor-pointer mb-6">
        <input type="checkbox" class="w-4 h-4 mt-0.5 accent-[#002766]" required>
        <span class="text-sm text-gray-600">I confirm that the information given in this form is true, complete and accurate. I have read and agree to the Terms and Conditions.</span>
    </label>
    <button type="submit" class="btn-primary" id="submit-btn">Submit Application</button>
</div>

</form>
@endsection

@section('scripts')
<script>
document.getElementById('loan-form').addEventListener('submit', function() {
    document.getElementById('submit-btn').disabled = true;
    document.getElementById('submit-btn').textContent = 'Submitting…';
});
// Show filename when file selected
document.querySelectorAll('.file-upload-area input[type="file"]').forEach(function(input) {
    input.addEventListener('change', function() {
        var area = this.closest('.file-upload-area');
        var label = area.querySelector('p.text-sm');
        if (this.files.length > 0) {
            var names = Array.from(this.files).map(f => f.name).join(', ');
            label.textContent = names;
            area.style.borderColor = '#5b89e5';
            area.style.background = '#f0f4ff';
        }
    });
});
</script>
@endsection
