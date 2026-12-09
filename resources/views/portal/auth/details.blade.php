@extends('portal.layouts.guest', ['wide' => true])
@section('title', 'Your Details')
@php $step = 3; $totalSteps = 3; @endphp

@section('content')
<h1 class="auth-card-title">Get Started on Rex</h1>
<p class="auth-card-sub">Provide your account details to get started</p>

<div style="background:#f7f9fc;border:1px solid #e4e9f0;border-radius:12px;padding:12px 16px;display:flex;gap:10px;align-items:center;margin-bottom:24px;font-size:13px;color:#374151">
    <span style="width:12px;height:12px;border-radius:50%;background:#001a4d;flex-shrink:0"></span>
    Please ensure the name entered is attached to your NIN or BVN
</div>

<form method="POST" action="{{ route('portal.register.details.store') }}" id="details-form" style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
    @csrf
    <div class="auth-field" style="margin:0">
        <label class="auth-label" for="first_name">First Name</label>
        <input class="auth-input" id="first_name" name="first_name" value="{{ old('first_name') }}" placeholder="e.g John" required>
        @error('first_name')<p style="color:#c0392b;font-size:12px;margin-top:4px">{{ $message }}</p>@enderror
    </div>
    <div class="auth-field" style="margin:0">
        <label class="auth-label" for="last_name">Last Name</label>
        <input class="auth-input" id="last_name" name="last_name" value="{{ old('last_name') }}" placeholder="e.g Doe" required>
        @error('last_name')<p style="color:#c0392b;font-size:12px;margin-top:4px">{{ $message }}</p>@enderror
    </div>
    <div class="auth-field" style="margin:0">
        <label class="auth-label" for="passcode">Passcode</label>
        <div class="auth-input-wrap">
            <input class="auth-input" :type="showP ? 'text' : 'password'" id="passcode" name="passcode"
                   placeholder="Enter passcode" inputmode="numeric" maxlength="6" autocomplete="new-password" required x-data>
            <button type="button" class="auth-input-toggle" @click="showP = !showP" x-data="{ showP: false }">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/></svg>
            </button>
        </div>
        @error('passcode')<p style="color:#c0392b;font-size:12px;margin-top:4px">{{ $message }}</p>@enderror
    </div>
    <div class="auth-field" style="margin:0">
        <label class="auth-label" for="passcode_confirmation">Confirm Passcode</label>
        <div class="auth-input-wrap">
            <input class="auth-input" :type="showPC ? 'text' : 'password'" id="passcode_confirmation" name="passcode_confirmation"
                   placeholder="Confirm passcode" inputmode="numeric" maxlength="6" autocomplete="new-password" required x-data>
            <button type="button" class="auth-input-toggle" @click="showPC = !showPC" x-data="{ showPC: false }">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/></svg>
            </button>
        </div>
    </div>
    <div class="auth-field" style="margin:0;grid-column:1/-1">
        <label class="auth-label" for="referral_code">Referral code <span style="font-weight:400;color:#9aabb7">(optional)</span></label>
        <input class="auth-input" id="referral_code" name="referral_code" value="{{ old('referral_code') }}" placeholder="Enter referral code">
    </div>
    <div class="auth-field" style="margin:0;grid-column:1/-1">
        <label class="auth-label" for="id_type">Means of Identification</label>
        <select class="auth-input" id="id_type" name="id_type" style="padding-right:16px;cursor:pointer">
            <option value="">Select</option>
            <option value="bvn" @selected(old('id_type') === 'bvn')>BVN</option>
            <option value="nin" @selected(old('id_type') === 'nin')>NIN</option>
        </select>
        @error('id_type')<p style="color:#c0392b;font-size:12px;margin-top:4px">{{ $message }}</p>@enderror
    </div>
    <div class="auth-field" style="margin:0;grid-column:1/-1;display:none" id="id-number-wrap">
        <label class="auth-label" for="id_number" id="id-number-label">ID Number</label>
        <input class="auth-input" id="id_number" name="id_number" value="{{ old('id_number') }}"
               inputmode="numeric" maxlength="11" placeholder="Enter 11-digit number" required>
        <p style="font-size:12px;color:#9aabb7;margin-top:4px" id="id-number-hint"></p>
        @error('id_number')<p style="color:#c0392b;font-size:12px;margin-top:4px">{{ $message }}</p>@enderror
    </div>
    <div style="grid-column:1/-1;display:flex;align-items:flex-start;gap:10px;font-size:13px;color:#374151">
        <input type="checkbox" name="terms" value="1" id="terms" style="margin-top:2px;width:16px;height:16px;flex-shrink:0" required>
        <label for="terms">I accept Rex's <a href="#" style="color:#001a4d;font-weight:600">Terms of Use</a> and <a href="#" style="color:#001a4d;font-weight:600">Privacy Policy</a></label>
    </div>
    @error('terms')<p style="color:#c0392b;font-size:12px;grid-column:1/-1;margin-top:-8px">{{ $message }}</p>@enderror
    <div style="grid-column:1/-1">
        <button class="auth-btn" id="details-submit" type="submit" style="margin-top:8px" disabled>Next</button>
    </div>
</form>

@push('scripts')
<script>
(function () {
    function sanitize(el, len) {
        var c = el.value.replace(/\D/g, '').slice(0, len);
        if (c !== el.value) el.value = c;
    }

    var idType  = document.getElementById('id_type');
    var idWrap  = document.getElementById('id-number-wrap');
    var idLabel = document.getElementById('id-number-label');
    var idHint  = document.getElementById('id-number-hint');
    var idInput = document.getElementById('id_number');
    var submit  = document.getElementById('details-submit');

    var hints = {
        bvn: { label: 'BVN', hint: 'Dial *565*0# to retrieve your BVN.' },
        nin: { label: 'NIN', hint: 'Dial *346# to retrieve your NIN.' },
    };

    function check() {
        var firstName = document.getElementById('first_name').value.trim();
        var lastName  = document.getElementById('last_name').value.trim();
        var passcode  = document.getElementById('passcode').value;
        var confirm   = document.getElementById('passcode_confirmation').value;
        var idTypeVal = idType.value;
        var idNum     = idInput.value;
        var terms     = document.getElementById('terms').checked;

        var ok = firstName.length > 0
            && lastName.length > 0
            && passcode.length === 6
            && confirm.length === 6
            && passcode === confirm
            && idTypeVal !== ''
            && idNum.length === 11
            && terms;

        submit.disabled = !ok;
    }

    function updateIdField() {
        var val = idType.value;
        if (val && hints[val]) {
            idLabel.textContent = hints[val].label;
            idHint.textContent  = hints[val].hint;
            idWrap.style.display = '';
            idInput.required = true;
        } else {
            idWrap.style.display = 'none';
            idInput.required = false;
        }
    }

    idType.addEventListener('change', function(){ updateIdField(); check(); });
    updateIdField();

    idInput.addEventListener('input', function(){ sanitize(idInput, 11); check(); });
    document.querySelectorAll('#passcode, #passcode_confirmation').forEach(function(el){
        el.addEventListener('input', function(){ sanitize(el, 6); check(); });
    });
    document.getElementById('first_name').addEventListener('input', check);
    document.getElementById('last_name').addEventListener('input', check);
    document.getElementById('terms').addEventListener('change', check);

    // set initial state
    submit.disabled = true;
    check();
})();
</script>
@endpush
@endsection
