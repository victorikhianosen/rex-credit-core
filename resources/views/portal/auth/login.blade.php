@extends('portal.layouts.guest', ['hideErrors' => false])
@section('title', 'Log in')

@section('content')
<h1 class="auth-card-title">Login to your account</h1>
<p class="auth-card-sub">Enter your details</p>

<form method="POST" action="{{ route('portal.login.store') }}">
    @csrf

    <div class="auth-field">
        <label class="auth-label" for="identifier">Email</label>
        <div class="auth-input-wrap">
            <input class="auth-input" id="identifier" name="identifier"
                   type="email" value="{{ old('identifier') }}"
                   autocomplete="username" placeholder="you@example.com" required autofocus>
        </div>
    </div>

    <div class="auth-field" x-data="{ show: false, err: '' }">
        <label class="auth-label" for="password">Passcode</label>
        <div class="auth-input-wrap">
            <input class="auth-input" id="password" name="password"
                   :type="show ? 'text' : 'password'"
                   autocomplete="current-password"
                   inputmode="numeric" maxlength="6"
                   @input="$event.target.value = $event.target.value.replace(/\D/g,'').slice(0,6); err = ''"
                   @blur="err = $event.target.value.length > 0 && $event.target.value.length < 6 ? 'Passcode must be 6 digits' : ''"
                   placeholder="••••••" required>
            <button type="button" class="auth-input-toggle" @click="show = !show" :aria-label="show ? 'Hide passcode' : 'Show passcode'">
                <svg x-show="!show" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg x-show="show" x-cloak width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19m-6.72-1.07a3 3 0 11-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
            </button>
        </div>
        <p x-show="err" x-cloak class="text-xs text-red-500 mt-1" x-text="err"></p>
        <a href="{{ route('portal.password.forgot') }}" class="auth-forgot">Forgot Passcode?</a>
    </div>

    <button type="submit" class="auth-btn"
        x-data
        @click.prevent="
            const p = document.getElementById('password');
            if (p.value.length < 6) {
                p.dispatchEvent(new Event('blur'));
                p.focus();
            } else {
                p.closest('form').submit();
            }
        ">Login</button>
</form>

<p class="auth-signup">Don't have an account? <a href="{{ route('portal.register') }}">Sign up</a></p>
@endsection
