@extends('portal.layouts.guest')
@section('title', 'Create an account')
@php $step = 1; $totalSteps = 3; @endphp

@section('content')
<h1 class="auth-card-title">Get Started on Rex</h1>
<p class="auth-card-sub">Create an account in seconds to get started</p>

<form method="POST" action="{{ route('portal.register.store') }}" id="reg-form">
    @csrf
    <div class="auth-field">
        <label class="auth-label" for="phone">Phone Number</label>
        <input class="auth-input" id="phone" name="phone" value="{{ old('phone') }}"
               placeholder="08012345678" inputmode="numeric" maxlength="11" required autofocus>
        @error('phone')<p style="color:#c0392b;font-size:12px;margin-top:6px">{{ $message }}</p>@enderror
    </div>
    <div class="auth-field">
        <label class="auth-label" for="email">Email Address</label>
        <input class="auth-input" type="email" id="email" name="email" value="{{ old('email') }}"
               placeholder="you@example.com" required>
        @error('email')<p style="color:#c0392b;font-size:12px;margin-top:6px">{{ $message }}</p>@enderror
    </div>
    <button class="auth-btn" id="reg-submit" type="submit">Next</button>
</form>

<p class="auth-signup">Already have an account? <a href="{{ route('portal.login') }}">Log in</a></p>

@push('scripts')
<script>
(function () {
    var phone  = document.getElementById('phone');
    var submit = document.getElementById('reg-submit');
    var form   = document.getElementById('reg-form');
    function sanitize() {
        var c = phone.value.replace(/\D/g, '').slice(0, 11);
        if (c !== phone.value) phone.value = c;
    }
    function refresh() { sanitize(); submit.disabled = !form.checkValidity(); }
    phone.addEventListener('input', refresh);
    form.addEventListener('input', refresh);
    refresh();
    var polls = 0, p = setInterval(function(){ refresh(); if(++polls>10) clearInterval(p); }, 300);
})();
</script>
@endpush
@endsection
