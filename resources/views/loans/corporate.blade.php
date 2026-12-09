@extends('layouts.public-loan')

@section('title', 'Corporate Loan Application')
@section('meta_description', 'Apply for a corporate business loan with Rex Africa. For SMEs, partnerships, and limited companies.')

@section('benefits')
    <span class="benefit-pill">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
        For registered businesses
    </span>
    <span class="benefit-pill">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        Flexible loan amounts
    </span>
    <span class="benefit-pill">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        Quick disbursement
    </span>
@endsection

@section('page_title', 'Corporate Loan Application')
@section('page_subtitle', 'For limited companies, business names, and partnerships seeking business financing.')

@section('content')
<form action="{{ url('/loans/corporate') }}" method="POST" enctype="multipart/form-data" id="loan-form">
@include('loans.partials.guard')
@csrf

{{-- ── Company Details ── --}}
<div class="section-card">
    <p class="section-header">Company Details</p>
    <div class="grid sm:grid-cols-3 gap-4 mb-4">
        <div class="field-group">
            <label class="form-label">Company Type <span class="req">*</span></label>
            <select name="company_type" class="form-input" required>
                <option value="">Select</option>
                <option value="Limited" {{ old('company_type') === 'Limited' ? 'selected' : '' }}>Limited</option>
                <option value="Business Name" {{ old('company_type') === 'Business Name' ? 'selected' : '' }}>Business Name</option>
                <option value="Partnership" {{ old('company_type') === 'Partnership' ? 'selected' : '' }}>Partnership</option>
            </select>
        </div>
        <div class="field-group sm:col-span-2">
            <label class="form-label">Company Name <span class="req">*</span></label>
            <input type="text" name="company_name" class="form-input" value="{{ old('company_name') }}" placeholder="Registered company name" required>
        </div>
    </div>
    <div class="grid sm:grid-cols-2 gap-4 mb-4">
        <div class="field-group">
            <label class="form-label">RC Number</label>
            <input type="text" name="rc_number" class="form-input" value="{{ old('rc_number') }}" placeholder="CAC registration number">
        </div>
        <div class="field-group">
            <label class="form-label">Official Phone Number 1 <span class="req">*</span></label>
            <input type="tel" name="phone" class="form-input" value="{{ old('phone') }}" placeholder="e.g. 08012345678" required>
        </div>
    </div>
    <div class="grid sm:grid-cols-2 gap-4 mb-4">
        <div class="field-group">
            <label class="form-label">Official Phone Number 2</label>
            <input type="tel" name="other_phone" class="form-input" value="{{ old('other_phone') }}" placeholder="Optional">
        </div>
        <div class="field-group">
            <label class="form-label">Official Email Address <span class="req">*</span></label>
            <input type="email" name="email" class="form-input" value="{{ old('email', session('loan_verified.email')) }}" readonly placeholder="company@example.com" required>
        </div>
    </div>
    <div class="field-group mb-4">
        <label class="form-label">Official Address</label>
        <input type="text" name="address" class="form-input" value="{{ old('address') }}" placeholder="Registered business address">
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
    <div class="grid sm:grid-cols-3 gap-4 mb-4">
        <div class="field-group">
            <label class="form-label">Address Status</label>
            <select name="address_status" class="form-input">
                <option value="">Select</option>
                <option value="Rented" {{ old('address_status') === 'Rented' ? 'selected' : '' }}>Rented</option>
                <option value="Owned" {{ old('address_status') === 'Owned' ? 'selected' : '' }}>Owned</option>
                <option value="Leased" {{ old('address_status') === 'Leased' ? 'selected' : '' }}>Leased</option>
            </select>
        </div>
        <div class="field-group">
            <label class="form-label">Years at Location</label>
            <input type="number" name="years_at_location" class="form-input" value="{{ old('years_at_location') }}" placeholder="e.g. 3" min="0">
        </div>
        <div class="field-group">
            <label class="form-label">Industry</label>
            <select name="industry" class="form-input">
                <option value="">Select industry</option>
                @foreach(['Agric','Military','Banking','Retail / Sales','Oil / Gas','Construction / Engineering','Real Estate','Telecoms','Power','Manufacturing','Health / Education / Govt','Media / Entertainment'] as $ind)
                <option value="{{ $ind }}" {{ old('industry') === $ind ? 'selected' : '' }}>{{ $ind }}</option>
                @endforeach
            </select>
        </div>
    </div>
</div>

{{-- ── Representative Details ── --}}
<div class="section-card">
    <p class="section-header">Representative Details</p>
    <div class="grid sm:grid-cols-2 gap-4 mb-4">
        <div class="field-group">
            <label class="form-label">Representative First Name <span class="req">*</span></label>
            <input type="text" name="first_name" class="form-input" value="{{ old('first_name') }}" placeholder="First name" required>
        </div>
        <div class="field-group">
            <label class="form-label">Representative Last Name <span class="req">*</span></label>
            <input type="text" name="last_name" class="form-input" value="{{ old('last_name') }}" placeholder="Last name" required>
        </div>
    </div>
    <div class="grid sm:grid-cols-3 gap-4 mb-4">
        <div class="field-group">
            <label class="form-label">Are you a Director?</label>
            <select name="is_director" class="form-input">
                <option value="">Select</option>
                <option value="Yes" {{ old('is_director') === 'Yes' ? 'selected' : '' }}>Yes</option>
                <option value="No" {{ old('is_director') === 'No' ? 'selected' : '' }}>No</option>
            </select>
        </div>
        <div class="field-group">
            <label class="form-label">Rep. BVN</label>
            <input type="text" name="bvn" class="form-input" value="{{ old('bvn') }}" placeholder="BVN" maxlength="11">
        </div>
        <div class="field-group">
            <label class="form-label">Rep. Date of Birth</label>
            <input type="date" name="dob" class="form-input" value="{{ old('dob') }}">
        </div>
    </div>
    <div class="grid sm:grid-cols-3 gap-4 mb-4">
        <div class="field-group">
            <label class="form-label">Rep. Gender</label>
            <select name="gender" class="form-input">
                <option value="">Select</option>
                <option value="male" {{ old('gender') === 'male' ? 'selected' : '' }}>Male</option>
                <option value="female" {{ old('gender') === 'female' ? 'selected' : '' }}>Female</option>
            </select>
        </div>
        <div class="field-group">
            <label class="form-label">Rep. Mobile Number 1</label>
            <input type="tel" name="rep_mobile1" class="form-input" placeholder="Mobile number">
        </div>
        <div class="field-group">
            <label class="form-label">Rep. Mobile Number 2</label>
            <input type="tel" name="rep_mobile2" class="form-input" placeholder="Optional">
        </div>
    </div>
    <div class="grid sm:grid-cols-2 gap-4 mb-4">
        <div class="field-group">
            <label class="form-label">Rep. Home Address</label>
            <input type="text" name="rep_home_address" class="form-input" value="{{ old('rep_home_address') }}" placeholder="Representative's home address">
        </div>
        <div class="field-group">
            <label class="form-label">Rep. State</label>
            <input type="text" name="rep_state" class="form-input" value="{{ old('rep_state') }}" placeholder="State">
        </div>
    </div>
    <div class="grid sm:grid-cols-2 gap-4">
        <div class="field-group">
            <label class="form-label">Rep. City</label>
            <input type="text" name="rep_city" class="form-input" value="{{ old('rep_city') }}" placeholder="City">
        </div>
        <div class="field-group">
            <label class="form-label">Rep. LGA</label>
            <input type="text" name="rep_lga" class="form-input" value="{{ old('rep_lga') }}" placeholder="Local Govt. Area">
        </div>
    </div>
</div>

{{-- ── Directors ── --}}
<div class="section-card">
    <p class="section-header">Directors Details <span class="text-gray-400 font-normal text-xs normal-case">(Total shares should be at least 70%)</span></p>
    <p class="text-xs text-gray-500 mb-4">Director I</p>
    <div class="grid sm:grid-cols-3 gap-4 mb-4">
        <div class="field-group sm:col-span-2"><label class="form-label">Name</label><input type="text" name="dir1_name" class="form-input" value="{{ old('dir1_name') }}" placeholder="Full name"></div>
        <div class="field-group"><label class="form-label">Date of Birth</label><input type="date" name="dir1_dob" class="form-input" value="{{ old('dir1_dob') }}"></div>
    </div>
    <div class="grid sm:grid-cols-4 gap-4 mb-6">
        <div class="field-group"><label class="form-label">Phone</label><input type="tel" name="dir1_phone" class="form-input" placeholder="Phone"></div>
        <div class="field-group"><label class="form-label">Email</label><input type="email" name="dir1_email" class="form-input" placeholder="Email"></div>
        <div class="field-group"><label class="form-label">BVN</label><input type="text" name="dir1_bvn" class="form-input" placeholder="BVN" maxlength="11"></div>
        <div class="field-group"><label class="form-label">% Shares</label><input type="number" name="dir1_shares" class="form-input" placeholder="e.g. 40" min="0" max="100"></div>
    </div>
    <p class="text-xs text-gray-500 mb-4">Director II</p>
    <div class="grid sm:grid-cols-3 gap-4 mb-4">
        <div class="field-group sm:col-span-2"><label class="form-label">Name</label><input type="text" name="dir2_name" class="form-input" value="{{ old('dir2_name') }}" placeholder="Full name"></div>
        <div class="field-group"><label class="form-label">Date of Birth</label><input type="date" name="dir2_dob" class="form-input" value="{{ old('dir2_dob') }}"></div>
    </div>
    <div class="grid sm:grid-cols-4 gap-4 mb-4">
        <div class="field-group"><label class="form-label">Phone</label><input type="tel" name="dir2_phone" class="form-input" placeholder="Phone"></div>
        <div class="field-group"><label class="form-label">Email</label><input type="email" name="dir2_email" class="form-input" placeholder="Email"></div>
        <div class="field-group"><label class="form-label">BVN</label><input type="text" name="dir2_bvn" class="form-input" placeholder="BVN" maxlength="11"></div>
        <div class="field-group"><label class="form-label">% Shares</label><input type="number" name="dir2_shares" class="form-input" placeholder="e.g. 30" min="0" max="100"></div>
    </div>
    <div class="field-group">
        <label class="form-label">Board Resolution Submitted?</label>
        <select name="board_resolution" class="form-input" style="max-width:200px">
            <option value="">Select</option>
            <option value="Yes" {{ old('board_resolution') === 'Yes' ? 'selected' : '' }}>Yes</option>
            <option value="No" {{ old('board_resolution') === 'No' ? 'selected' : '' }}>No</option>
        </select>
    </div>
</div>

{{-- ── Cashflow ── --}}
<div class="section-card">
    <p class="section-header">Cashflow Breakdown</p>
    <div class="grid sm:grid-cols-3 gap-4">
        <div class="field-group">
            <label class="form-label">Average Monthly Turnover (₦)</label>
            <input type="number" name="monthly_turnover" class="form-input" value="{{ old('monthly_turnover') }}" placeholder="e.g. 2000000">
        </div>
        <div class="field-group">
            <label class="form-label">Average Monthly Expenses (₦)</label>
            <input type="number" name="monthly_expenses" class="form-input" value="{{ old('monthly_expenses') }}" placeholder="e.g. 800000">
        </div>
        <div class="field-group">
            <label class="form-label">Average Monthly Income (₦) <span class="req">*</span></label>
            <input type="number" name="net_pay" class="form-input" value="{{ old('net_pay') }}" placeholder="e.g. 1200000" required>
        </div>
    </div>
</div>

{{-- ── Loan Details ── --}}
<div class="section-card">
    <p class="section-header">Loan Details</p>
    <div class="grid sm:grid-cols-2 gap-4 mb-4">
        <div class="field-group">
            <label class="form-label">Loan Type <span class="req">*</span></label>
            <select name="customer_status" class="form-input" required>
                <option value="No" {{ old('customer_status', 'No') === 'No' ? 'selected' : '' }}>Cash loan — New</option>
                <option value="Buy Over" {{ old('customer_status') === 'Buy Over' ? 'selected' : '' }}>Cash loan — Buy over</option>
                <option value="Yes" {{ old('customer_status') === 'Yes' ? 'selected' : '' }}>Cash loan — Top up</option>
                <option value="Renewal" {{ old('customer_status') === 'Renewal' ? 'selected' : '' }}>Cash loan — Renewal</option>
            </select>
        </div>
        <div class="field-group">
            <label class="form-label">Required Loan Amount (₦) <span class="req">*</span></label>
            <input type="number" name="loan_amount" class="form-input" value="{{ old('loan_amount') }}" placeholder="e.g. 5000000" required>
        </div>
    </div>
    <div class="grid sm:grid-cols-2 gap-4">
        <div class="field-group">
            <label class="form-label">Loan Tenure (months) <span class="req">*</span></label>
            <input type="number" name="tenor" class="form-input" value="{{ old('tenor') }}" placeholder="e.g. 12" min="1" max="60" required>
        </div>
        <div class="field-group">
            <label class="form-label">Purpose of Loan</label>
            <input type="text" name="purpose" class="form-input" value="{{ old('purpose') }}" placeholder="Brief description">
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
            <label class="form-label">Account Name <span class="req">*</span></label>
            <input type="text" name="account_name" class="form-input" value="{{ old('account_name') }}" placeholder="Account name" required>
        </div>
        <div class="field-group">
            <label class="form-label">Account Number <span class="req">*</span></label>
            <input type="text" name="account_number" class="form-input" value="{{ old('account_number') }}" placeholder="10-digit account number" maxlength="10" required>
        </div>
    </div>
</div>

{{-- ── Referral ── --}}
<div class="section-card">
    <p class="section-header">How Did You Hear About Us?</p>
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
    <div class="grid sm:grid-cols-2 gap-5 mb-4">
        <div class="field-group">
            <label class="form-label">CAC Documents <span class="req">*</span></label>
            <div class="relative file-upload-area">
                <input type="file" name="other_files[]" accept="image/*,.pdf" required>
                <svg class="w-7 h-7 text-gray-400 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <p class="text-sm text-gray-500">CAC certificate — <span class="text-[#5b89e5]">browse</span></p>
            </div>
        </div>
        <div class="field-group">
            <label class="form-label">Office Utility (PHCN, LAWMA)</label>
            <div class="relative file-upload-area">
                <input type="file" name="other_files[]" accept="image/*,.pdf">
                <svg class="w-7 h-7 text-gray-400 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <p class="text-sm text-gray-500">Utility bill — <span class="text-[#5b89e5]">browse</span></p>
            </div>
        </div>
        <div class="field-group">
            <label class="form-label">Representative ID Card</label>
            <div class="relative file-upload-area">
                <input type="file" name="other_files[]" accept="image/*,.pdf">
                <svg class="w-7 h-7 text-gray-400 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0"/></svg>
                <p class="text-sm text-gray-500">Rep. ID card — <span class="text-[#5b89e5]">browse</span></p>
            </div>
        </div>
        <div class="field-group">
            <label class="form-label">Representative Utility (PHCN, LAWMA)</label>
            <div class="relative file-upload-area">
                <input type="file" name="other_files[]" accept="image/*,.pdf">
                <svg class="w-7 h-7 text-gray-400 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <p class="text-sm text-gray-500">Rep. utility bill — <span class="text-[#5b89e5]">browse</span></p>
            </div>
        </div>
    </div>
    <div class="field-group">
        <label class="form-label">Additional Documents</label>
        <div class="relative file-upload-area">
            <input type="file" name="other_files[]" accept="image/*,.pdf" multiple>
            <svg class="w-7 h-7 text-gray-400 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
            <p class="text-sm text-gray-500">Select multiple files — <span class="text-[#5b89e5] font-medium">browse</span></p>
            <p class="text-xs text-gray-400 mt-1">JPG, PNG or PDF — max 10MB each</p>
        </div>
    </div>
</div>

{{-- ── Confirmation & Submit ── --}}
<div class="section-card">
    <p class="section-header">Confirmation & Acceptance</p>
    <p class="text-sm text-gray-500 mb-5">I hereby confirm my application for the above facility and certify that all information provided is correct and complete. I authorise Rex to make any enquiry necessary for evaluating this application.</p>
    <label class="flex items-start gap-3 cursor-pointer mb-6">
        <input type="checkbox" class="w-4 h-4 mt-0.5 accent-[#002766]" required>
        <span class="text-sm text-gray-600">I confirm that all information is true, complete and accurate, and I agree to the Terms and Conditions.</span>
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
