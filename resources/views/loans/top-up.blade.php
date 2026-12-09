@extends('layouts.public-loan')

@section('title', 'Loan Top-up / Renewal Application')
@section('meta_description', 'Top-up or renew your existing Rex loan. Fast processing for existing customers.')

@section('benefits')
    <span class="benefit-pill">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
        For existing customers
    </span>
    <span class="benefit-pill">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
        Faster processing
    </span>
    <span class="benefit-pill">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        No new paperwork needed
    </span>
@endsection

@section('page_title', 'Loan Top-up / Renewal Application')
@section('page_subtitle', 'Already have a Rex loan? Top-up or renew your facility quickly with minimal paperwork.')

@section('content')
<form action="{{ url('/loans/top-up') }}" method="POST" enctype="multipart/form-data" id="loan-form">
@include('loans.partials.guard')
@csrf

{{-- ── Client Identity ── --}}
<div class="section-card">
    <p class="section-header">Client Details</p>
    <div class="bg-[#f8faff] border border-[#e8edf8] rounded-xl p-4 mb-5 text-sm text-gray-600">
        Please provide your details exactly as they appear on your existing Rex account to help us locate your file.
    </div>
    <div class="grid sm:grid-cols-3 gap-4 mb-4">
        <div class="field-group">
            <label class="form-label">Last Name (Surname) <span class="req">*</span></label>
            <input type="text" name="last_name" class="form-input" value="{{ old('last_name') }}" placeholder="Surname" required>
        </div>
        <div class="field-group">
            <label class="form-label">First Name <span class="req">*</span></label>
            <input type="text" name="first_name" class="form-input" value="{{ old('first_name') }}" placeholder="First name" required>
        </div>
        <div class="field-group">
            <label class="form-label">Other Names</label>
            <input type="text" name="middle_name" class="form-input" value="{{ old('middle_name') }}" placeholder="Middle / other names">
        </div>
    </div>
    <div class="grid sm:grid-cols-3 gap-4 mb-4">
        <div class="field-group">
            <label class="form-label">Client ID</label>
            <input type="text" name="client_id" class="form-input" value="{{ old('client_id') }}" placeholder="Your Rex client ID (if known)">
        </div>
        <div class="field-group">
            <label class="form-label">Bank Verification Number (BVN)</label>
            <input type="text" name="bvn" class="form-input" value="{{ old('bvn') }}" placeholder="11-digit BVN" maxlength="11">
        </div>
        <div class="field-group">
            <label class="form-label">National Identity Number (NIN)</label>
            <input type="text" name="nin" class="form-input" value="{{ old('nin') }}" placeholder="11-digit NIN" maxlength="11">
        </div>
    </div>
    <div class="field-group">
        <label class="form-label">Email Address <span class="req">*</span></label>
        <input type="email" name="email" class="form-input" value="{{ old('email', session('loan_verified.email')) }}" readonly placeholder="The email on your Rex account" style="max-width:400px" required>
    </div>
</div>

{{-- ── Loan Request ── --}}
<div class="section-card">
    <p class="section-header">Loan Request</p>
    <div class="grid sm:grid-cols-3 gap-4">
        <div class="field-group">
            <label class="form-label">Request Type <span class="req">*</span></label>
            <select name="loan_type" class="form-input" required>
                <option value="">Select</option>
                <option value="Top-up" {{ old('loan_type') === 'Top-up' ? 'selected' : '' }}>Top-up (increase existing loan)</option>
                <option value="Renewal" {{ old('loan_type') === 'Renewal' ? 'selected' : '' }}>Renewal (extend existing loan)</option>
            </select>
        </div>
        <div class="field-group">
            <label class="form-label">Amount Requested (₦) <span class="req">*</span></label>
            <input type="number" name="loan_amount" class="form-input" value="{{ old('loan_amount') }}" placeholder="e.g. 500000" required>
        </div>
        <div class="field-group">
            <label class="form-label">Tenor (months) <span class="req">*</span></label>
            <input type="number" name="tenor" class="form-input" value="{{ old('tenor') }}" placeholder="e.g. 12" min="1" max="60" required>
        </div>
    </div>
</div>

{{-- ── Documents ── --}}
<div class="section-card">
    <p class="section-header">Supporting Documents</p>
    <p class="text-sm text-gray-500 mb-4">Upload any updated documents to support your application (payslip, bank statement, etc.).</p>
    <div class="field-group">
        <label class="form-label">Additional Documents</label>
        <div class="relative file-upload-area">
            <input type="file" name="other_files[]" accept="image/*,.pdf" multiple>
            <svg class="w-8 h-8 text-gray-400 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
            <p class="text-sm text-gray-500">Select multiple files — Drop files or <span class="text-[#5b89e5] font-medium">browse</span></p>
            <p class="text-xs text-gray-400 mt-1">Recent payslip, bank statement, or any other supporting document — max 10MB each</p>
        </div>
    </div>
</div>

{{-- ── Submit ── --}}
<div class="section-card">
    <label class="flex items-start gap-3 cursor-pointer mb-6">
        <input type="checkbox" class="w-4 h-4 mt-0.5 accent-[#002766]" required>
        <span class="text-sm text-gray-600">I confirm that all information provided is true, complete and accurate, and I agree to the Terms and Conditions.</span>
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
