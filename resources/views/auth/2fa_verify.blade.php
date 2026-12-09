@extends('layouts.auth')

@section('auth_content')

<style>
  .login-panel {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 100vh;
    background-color: #eef0f8;
    padding: 2rem;
  }
  .login-card {
    width: 100%;
    max-width: 440px;
    display: flex;
    flex-direction: column;
    align-items: center;
  }
  .logo-top { margin-bottom: 1.75rem; }
  .login-card h2 {
    font-size: 1.5rem;
    font-weight: 800;
    color: #0B1D6E;
    margin-bottom: .35rem;
    text-align: center;
  }
  .login-card .subtitle {
    font-size: .9rem;
    color: #9ca3af;
    margin-bottom: 2rem;
    text-align: center;
  }

  .otp-input {
    width: 100%;
    height: 62px;
    border: 2px solid #e5e7eb;
    border-radius: 12px;
    background: #fff;
    text-align: center;
    font-size: 1.75rem;
    font-weight: 700;
    color: #0B1D6E;
    outline: none;
    letter-spacing: .5rem;
    margin-bottom: 1.75rem;
    box-shadow: 0 1px 4px rgba(0,0,0,0.05);
    transition: border-color .15s, box-shadow .15s;
  }
  .otp-input:focus {
    border-color: #0B1D6E;
    box-shadow: 0 0 0 3px rgba(11,29,110,0.12);
  }

  .btn-signin {
    width: 100%;
    padding: .9rem;
    background-color: #0B1D6E;
    color: #fff;
    border: none;
    border-radius: 12px;
    font-size: 1rem;
    font-weight: 700;
    cursor: pointer;
    transition: background-color .2s;
    letter-spacing: .3px;
  }
  .btn-signin:hover { background-color: #0d2382; }

  .resend-row {
    margin-top: 1.25rem;
    font-size: .875rem;
    color: #9ca3af;
    text-align: center;
  }
</style>

<div class="login-panel">
  <div class="login-card">

    <div class="logo-top">
      <img src="{{ asset('images/rex-logo-dark.svg') }}" alt="{{ config('app.name') }}" style="height: 40px;">
    </div>

    <h2>Two-Factor Authentication</h2>
    <p class="subtitle">Enter the 6-digit code from your Google Authenticator app.</p>

    @if ($errors->any())
      <div class="alert alert-danger py-2 px-3 mb-3 w-100" style="border-radius:10px; font-size:.875rem;">
        {{ $errors->first() }}
      </div>
    @endif

    <form action="/2fa/verify" method="POST" style="width:100%;">
      @csrf
      <input
        type="text"
        name="otp"
        class="otp-input"
        maxlength="6"
        inputmode="numeric"
        pattern="[0-9]{6}"
        placeholder="000000"
        autocomplete="one-time-code"
        autofocus
        required
      >
      <button type="submit" class="btn-signin">Submit</button>
    </form>

    <div class="resend-row">
      Check your Phone's Google Authenticator app or contact support if you need help.
    </div>

  </div>
</div>

@endsection
