@extends('layouts.public-loan')

@section('title', 'Personal Loan Application')
@section('meta_description', 'Apply for a personal loan with Rex Africa. Fast, flexible and competitive rates.')

@section('benefits')
    <span class="benefit-pill">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        No collateral required
    </span>
    <span class="benefit-pill">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        24hr approval
    </span>
    <span class="benefit-pill">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"/></svg>
        Competitive rates
    </span>
@endsection

@section('page_title', 'Personal Loan Application')
@section('page_subtitle', 'For salaried individuals, self-employed, and business owners seeking personal financing.')

@section('content')
<form action="{{ url('/loans/personal') }}" method="POST" enctype="multipart/form-data" id="loan-form">
@include('loans.partials.guard')
@csrf

{{-- ── Personal Details ── --}}
<div class="section-card">
    <p class="section-header">Personal Details</p>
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
        <div class="field-group">
            <label class="form-label">First Name <span class="req">*</span></label>
            <input type="text" name="first_name" class="form-input" value="{{ old('first_name') }}" placeholder="First name" required>
        </div>
        <div class="field-group">
            <label class="form-label">Middle Name</label>
            <input type="text" name="middle_name" class="form-input" value="{{ old('middle_name') }}" placeholder="Middle name">
        </div>
        <div class="field-group">
            <label class="form-label">Last Name <span class="req">*</span></label>
            <input type="text" name="last_name" class="form-input" value="{{ old('last_name') }}" placeholder="Last name" required>
        </div>
    </div>
    <div class="grid sm:grid-cols-3 gap-4 mb-4">
        <div class="field-group">
            <label class="form-label">Bank Verification Number (BVN)</label>
            <input type="text" name="bvn" class="form-input" value="{{ old('bvn') }}" placeholder="11-digit BVN" maxlength="11">
        </div>
        <div class="field-group">
            <label class="form-label">National Identity Number (NIN)</label>
            <input type="text" name="nin" class="form-input" value="{{ old('nin') }}" placeholder="11-digit NIN" maxlength="11">
        </div>
        <div class="field-group">
            <label class="form-label">Date of Birth</label>
            <input type="date" name="dob" class="form-input" value="{{ old('dob') }}">
        </div>
    </div>
    <div class="grid sm:grid-cols-3 gap-4 mb-4">
        <div class="field-group">
            <label class="form-label">Gender</label>
            <select name="gender" class="form-input">
                <option value="">Select</option>
                <option value="male" {{ old('gender') === 'male' ? 'selected' : '' }}>Male</option>
                <option value="female" {{ old('gender') === 'female' ? 'selected' : '' }}>Female</option>
            </select>
        </div>
        <div class="field-group">
            <label class="form-label">Mobile Number <span class="req">*</span></label>
            <input type="tel" name="phone" class="form-input" value="{{ old('phone') }}" placeholder="e.g. 08012345678" required>
        </div>
        <div class="field-group">
            <label class="form-label">Other Number</label>
            <input type="tel" name="other_phone" class="form-input" value="{{ old('other_phone') }}" placeholder="Alternative number">
        </div>
    </div>
    <div class="grid sm:grid-cols-2 gap-4 mb-4">
        <div class="field-group">
            <label class="form-label">Social Media Handle</label>
            <input type="text" name="social_media" class="form-input" value="{{ old('social_media') }}" placeholder="LinkedIn, Facebook, Twitter">
        </div>
        <div class="field-group">
            <label class="form-label">Email Address <span class="req">*</span></label>
            <input type="email" name="email" class="form-input" value="{{ old('email', session('loan_verified.email')) }}" readonly placeholder="you@example.com" required>
        </div>
    </div>
    <div class="field-group mb-4">
        <label class="form-label">Home Address</label>
        <input type="text" name="address" class="form-input" value="{{ old('address') }}" placeholder="Street address">
    </div>
    <div class="grid sm:grid-cols-3 gap-4 mb-4">
        <div class="field-group">
            <label class="form-label">State</label>
            <input type="text" name="state" class="form-input" value="{{ old('state') }}" placeholder="State">
        </div>
        <div class="field-group">
            <label class="form-label">City</label>
            <input type="text" name="city" class="form-input" value="{{ old('city') }}" placeholder="City">
        </div>
        <div class="field-group">
            <label class="form-label">LGA</label>
            <input type="text" name="lga" class="form-input" value="{{ old('lga') }}" placeholder="Local Govt. Area">
        </div>
    </div>
    <div class="grid sm:grid-cols-2 gap-4 mb-4">
        <div class="field-group">
            <label class="form-label">Landmark</label>
            <input type="text" name="landmark" class="form-input" value="{{ old('landmark') }}" placeholder="Nearest landmark">
        </div>
        <div class="field-group">
            <label class="form-label">Residential Status</label>
            <select name="residential_status" class="form-input">
                <option value="">Select</option>
                <option value="Rented" {{ old('residential_status') === 'Rented' ? 'selected' : '' }}>Rented</option>
                <option value="Owned" {{ old('residential_status') === 'Owned' ? 'selected' : '' }}>Owned</option>
                <option value="Stay with family" {{ old('residential_status') === 'Stay with family' ? 'selected' : '' }}>Stay with family</option>
            </select>
        </div>
    </div>
    <div class="grid sm:grid-cols-2 gap-4 mb-4">
        <div class="field-group">
            <label class="form-label">When did you start living here</label>
            <input type="month" name="when_moved_in" class="form-input" value="{{ old('when_moved_in') }}">
        </div>
        <div class="field-group">
            <label class="form-label">Living with</label>
            <select name="living_with" class="form-input">
                <option value="">Select</option>
                @foreach(['Parents','Children','Spouse','Relatives','Friends','Living alone'] as $lw)
                <option value="{{ $lw }}" {{ old('living_with') === $lw ? 'selected' : '' }}>{{ $lw }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="grid sm:grid-cols-2 gap-4">
        <div class="field-group">
            <label class="form-label">Means of Identification</label>
            <select name="means_of_id" class="form-input">
                <option value="">Select</option>
                @foreach(['International Passport','Drivers Licence','Voter\'s Card','National ID'] as $id)
                <option value="{{ $id }}" {{ old('means_of_id') === $id ? 'selected' : '' }}>{{ $id }}</option>
                @endforeach
            </select>
        </div>
        <div class="field-group">
            <label class="form-label">ID Number</label>
            <input type="text" name="id_number" class="form-input" value="{{ old('id_number') }}" placeholder="ID document number">
        </div>
    </div>
</div>

{{-- ── Marital Status ── --}}
<div class="section-card">
    <p class="section-header">Marital Status & Dependants</p>
    <div class="grid sm:grid-cols-3 gap-4">
        <div class="field-group">
            <label class="form-label">Marital Status</label>
            <select name="marital_status" class="form-input">
                <option value="">Select</option>
                @foreach(['Single','Married','Separated','Divorced','Widowed'] as $ms)
                <option value="{{ $ms }}" {{ old('marital_status') === $ms ? 'selected' : '' }}>{{ $ms }}</option>
                @endforeach
            </select>
        </div>
        <div class="field-group">
            <label class="form-label">Number of Children</label>
            <input type="number" name="num_children" class="form-input" value="{{ old('num_children') }}" placeholder="0" min="0">
        </div>
        <div class="field-group">
            <label class="form-label">Number of Dependants</label>
            <input type="number" name="num_dependants" class="form-input" value="{{ old('num_dependants') }}" placeholder="0" min="0">
        </div>
    </div>
</div>

{{-- ── Next of Kin ── --}}
<div class="section-card">
    <p class="section-header">Next of Kin Details</p>
    <div class="grid sm:grid-cols-2 gap-4 mb-4">
        <div class="field-group">
            <label class="form-label">Full Name</label>
            <input type="text" name="next_of_kin_name" class="form-input" value="{{ old('next_of_kin_name') }}" placeholder="Full name">
        </div>
        <div class="field-group">
            <label class="form-label">Phone Number</label>
            <input type="tel" name="next_of_kin_phone" class="form-input" value="{{ old('next_of_kin_phone') }}" placeholder="Phone number">
        </div>
    </div>
    <div class="grid sm:grid-cols-2 gap-4">
        <div class="field-group">
            <label class="form-label">Home Address</label>
            <input type="text" name="next_of_kin_address" class="form-input" value="{{ old('next_of_kin_address') }}" placeholder="Address">
        </div>
        <div class="field-group">
            <label class="form-label">Relationship</label>
            <select name="next_of_kin_relationship" class="form-input">
                <option value="">Select</option>
                @foreach(['Parent','Sibling','Spouse','Child','Friend','Other'] as $rel)
                <option value="{{ $rel }}" {{ old('next_of_kin_relationship') === $rel ? 'selected' : '' }}>{{ $rel }}</option>
                @endforeach
            </select>
        </div>
    </div>
</div>

{{-- ── Education ── --}}
<div class="section-card">
    <p class="section-header">Educational Status</p>
    <div class="flex flex-wrap gap-3">
        @foreach(['Primary','Secondary','Graduate','Post Graduate'] as $edu)
        <label class="flex items-center gap-2 cursor-pointer">
            <input type="radio" name="education" value="{{ $edu }}" {{ old('education') === $edu ? 'checked' : '' }} class="accent-[#002766]">
            <span class="text-sm text-gray-600">{{ $edu }}</span>
        </label>
        @endforeach
    </div>
</div>

{{-- ── Employment ── --}}
<div class="section-card">
    <p class="section-header">Employment Details</p>
    <div class="grid sm:grid-cols-2 gap-4 mb-4">
        <div class="field-group">
            <label class="form-label">Employment Status <span class="req">*</span></label>
            <select name="employment_type" class="form-input" required>
                <option value="">Select</option>
                @foreach(['Full Time','Part Time','Self-Employed','Business Owner','Outsourced','Contract Staff'] as $es)
                <option value="{{ $es }}" {{ old('employment_type') === $es ? 'selected' : '' }}>{{ $es }}</option>
                @endforeach
            </select>
        </div>
        <div class="field-group">
            <label class="form-label">Company Name <span class="req">*</span></label>
            <input type="text" name="employer" class="form-input" value="{{ old('employer') }}" placeholder="Employer / company name" required>
        </div>
    </div>
    <div class="grid sm:grid-cols-2 gap-4 mb-4">
        <div class="field-group">
            <label class="form-label">Industry</label>
            <select name="industry" class="form-input">
                <option value="">Select industry</option>
                @foreach(['Agric','Military','Banking','Retail/Sales','Oil/Gas','Construction/Engineering','Real Estate','Telecoms','Power','Manufacturing','Health/Education/Govt','Media/Entertainment','Other'] as $ind)
                <option value="{{ $ind }}" {{ old('industry') === $ind ? 'selected' : '' }}>{{ $ind }}</option>
                @endforeach
            </select>
        </div>
        <div class="field-group">
            <label class="form-label">Employment Month & Year</label>
            <input type="month" name="employment_date" class="form-input" value="{{ old('employment_date') }}">
        </div>
    </div>
    <div class="grid sm:grid-cols-2 gap-4 mb-4">
        <div class="field-group">
            <label class="form-label">Monthly Net Salary (₦) <span class="req">*</span></label>
            <input type="number" name="net_pay" class="form-input" value="{{ old('net_pay') }}" placeholder="e.g. 200000" required>
        </div>
        <div class="field-group">
            <label class="form-label">Monthly Net Expenses (₦)</label>
            <input type="number" name="monthly_expenses" class="form-input" value="{{ old('monthly_expenses') }}" placeholder="e.g. 80000">
        </div>
    </div>
    <div class="grid sm:grid-cols-2 gap-4 mb-4">
        <div class="field-group">
            <label class="form-label">Current Salary Pay Dates</label>
            <input type="text" name="salary_pay_dates" class="form-input" value="{{ old('salary_pay_dates') }}" placeholder="e.g. 25th of every month">
        </div>
        <div class="field-group">
            <label class="form-label">Head Office / Work Address</label>
            <input type="text" name="work_address" class="form-input" value="{{ old('work_address') }}" placeholder="Place of work address">
        </div>
    </div>
    <div class="bg-[#f8faff] border border-[#e8edf8] rounded-xl p-4 mb-4">
        <p class="text-xs font-semibold text-[#5b89e5] uppercase tracking-wider mb-3">Fill at least one of the following</p>
        <div class="grid sm:grid-cols-2 gap-4">
            <div class="field-group">
                <label class="form-label">Official Work Email</label>
                <input type="email" name="official_work_email" class="form-input" value="{{ old('official_work_email') }}" placeholder="you@company.com">
                <p class="text-xs text-gray-400 mt-1">Should be your personal company email, not a general company inbox.</p>
            </div>
            <div class="field-group">
                <label class="form-label">Company Phone Number</label>
                <input type="tel" name="company_phone" class="form-input" value="{{ old('company_phone') }}" placeholder="Company phone">
            </div>
        </div>
        <div class="grid sm:grid-cols-2 gap-4 mt-2">
            <div class="field-group">
                <label class="form-label">Colleague's Name</label>
                <input type="text" name="colleague_name" class="form-input" value="{{ old('colleague_name') }}" placeholder="Colleague at workplace">
            </div>
            <div class="field-group">
                <label class="form-label">Colleague's Phone Number</label>
                <input type="tel" name="colleague_phone" class="form-input" value="{{ old('colleague_phone') }}" placeholder="Colleague's phone">
            </div>
        </div>
    </div>
</div>

{{-- ── Loan Details ── --}}
<div class="section-card">
    <p class="section-header">Loan Details</p>
    <div class="grid sm:grid-cols-3 gap-4">
        <div class="field-group">
            <label class="form-label">Required Loan Amount (₦) <span class="req">*</span></label>
            <input type="number" name="loan_amount" class="form-input" value="{{ old('loan_amount') }}" placeholder="e.g. 300000" required>
        </div>
        <div class="field-group">
            <label class="form-label">Loan Tenure (months) <span class="req">*</span></label>
            <input type="number" name="tenor" class="form-input" value="{{ old('tenor') }}" placeholder="e.g. 12" min="1" max="60" required>
        </div>
        <div class="field-group">
            <label class="form-label">Purpose of Loan</label>
            <input type="text" name="purpose" class="form-input" value="{{ old('purpose') }}" placeholder="Purpose">
        </div>
    </div>
</div>

{{-- ── Disbursement ── --}}
<div class="section-card">
    <p class="section-header">Disbursement Details</p>
    <div class="grid sm:grid-cols-3 gap-4">
        <div class="field-group">
            <label class="form-label">Bank Name <span class="req">*</span></label>
            <input type="text" name="bank_name" class="form-input" value="{{ old('bank_name') }}" placeholder="e.g. GTBank" required>
        </div>
        <div class="field-group">
            <label class="form-label">Account Name</label>
            <input type="text" name="account_name" class="form-input" value="{{ old('account_name') }}" placeholder="Account name">
        </div>
        <div class="field-group">
            <label class="form-label">Account Number <span class="req">*</span></label>
            <input type="text" name="account_number" class="form-input" value="{{ old('account_number') }}" placeholder="10-digit account number" maxlength="10" required>
        </div>
    </div>
</div>

{{-- ── Referral ── --}}
<div class="section-card">
    <p class="section-header">How Did You Know About Us?</p>
    <div class="flex flex-wrap gap-3">
        @foreach(['SMS','Email','Radio','Flyers','Social Media','Bill Board','Website','Referral','Sales Person'] as $src)
        <label class="flex items-center gap-2 cursor-pointer">
            <input type="radio" name="referral_source" value="{{ $src }}" {{ old('referral_source') === $src ? 'checked' : '' }} class="accent-[#002766]">
            <span class="text-sm text-gray-600">{{ $src }}</span>
        </label>
        @endforeach
    </div>
</div>

{{-- ── Documents ── --}}
<div class="section-card">
    <p class="section-header">Documents</p>
    <div class="grid sm:grid-cols-2 gap-5">
        <div class="field-group">
            <label class="form-label">Passport Photograph <span class="req">*</span></label>
            <div class="relative file-upload-area">
                <input type="file" name="photo" accept="image/*,.pdf" required>
                <svg class="w-7 h-7 text-gray-400 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                <p class="text-sm text-gray-500">Passport photo — <span class="text-[#5b89e5]">browse</span></p>
                <p class="text-xs text-gray-400 mt-1">JPG, PNG or PDF — max 5MB</p>
            </div>
        </div>
        <div class="field-group">
            <label class="form-label">Payslip or Employment Letter</label>
            <div class="relative file-upload-area">
                <input type="file" name="payslip" accept="image/*,.pdf">
                <svg class="w-7 h-7 text-gray-400 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <p class="text-sm text-gray-500">Payslip or employment letter — <span class="text-[#5b89e5]">browse</span></p>
                <p class="text-xs text-gray-400 mt-1">JPG, PNG or PDF — max 5MB</p>
            </div>
        </div>
        <div class="field-group sm:col-span-2">
            <label class="form-label">Additional Documents</label>
            <div class="relative file-upload-area">
                <input type="file" name="other_files[]" accept="image/*,.pdf" multiple>
                <svg class="w-7 h-7 text-gray-400 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                <p class="text-sm text-gray-500">Select multiple files — <span class="text-[#5b89e5] font-medium">browse</span></p>
                <p class="text-xs text-gray-400 mt-1">Utility bills, bank statements, ID card etc. — max 10MB each</p>
            </div>
        </div>
    </div>
</div>

{{-- ── Submit ── --}}
<div class="section-card">
    <label class="flex items-start gap-3 cursor-pointer mb-6">
        <input type="checkbox" class="w-4 h-4 mt-0.5 accent-[#002766]" required>
        <span class="text-sm text-gray-600">I confirm that all information provided is true, complete and accurate. I authorise Rex to make enquiries necessary to evaluate my application.</span>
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
document.querySelectorAll('.file-upload-area input[type="file"]').forEach(function(input) {
    input.addEventListener('change', function() {
        var label = this.closest('.file-upload-area').querySelector('p.text-sm');
        if (this.files.length > 0) {
            label.textContent = Array.from(this.files).map(f => f.name).join(', ');
        }
    });
});
</script>
@endsection
