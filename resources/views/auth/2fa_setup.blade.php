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
    max-width: 460px;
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
    margin-bottom: 1.5rem;
    text-align: center;
  }

  /* QR code */
  .qr-wrap {
    background: #fff;
    border: 2px solid #e5e7eb;
    border-radius: 14px;
    padding: 1.1rem;
    margin-bottom: 1rem;
    display: flex;
    justify-content: center;
  }
  .qr-wrap svg, .qr-wrap img { width: 160px !important; height: 160px !important; }

  /* Manual key */
  .secret-box {
    background: #f0f3ff;
    border: 1.5px solid #d0d8f8;
    border-radius: 10px;
    padding: .7rem 1rem;
    margin-bottom: 1.5rem;
    text-align: center;
    width: 100%;
  }
  .secret-box small { font-size: .78rem; color: #6b7280; display: block; margin-bottom: 3px; }
  .secret-box strong { font-family: monospace; font-size: .95rem; color: #0B1D6E; word-break: break-all; letter-spacing: 1px; }

  /* 6-box OTP */
  .otp-boxes {
    display: flex;
    gap: 10px;
    justify-content: center;
    margin-bottom: 1.75rem;
    width: 100%;
  }
  .otp-boxes input {
    width: 58px;
    height: 62px;
    border: 2px solid #e5e7eb;
    border-radius: 12px;
    background: #fff;
    text-align: center;
    font-size: 1.5rem;
    font-weight: 700;
    color: #0B1D6E;
    outline: none;
    transition: border-color .15s, box-shadow .15s;
    box-shadow: 0 1px 4px rgba(0,0,0,0.05);
  }
  .otp-boxes input:focus {
    border-color: #0B1D6E;
    box-shadow: 0 0 0 3px rgba(11,29,110,0.12);
  }
  .otp-boxes input.filled { border-color: #0B1D6E; }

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
    transition: background-color .2s, opacity .2s;
    letter-spacing: .3px;
  }
  .btn-signin:hover { background-color: #0d2382; }
  .btn-signin:disabled { opacity: .6; cursor: not-allowed; }

  .info-tip {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    background: #fffbeb;
    border: 1.5px solid #fde68a;
    border-radius: 10px;
    padding: .75rem 1rem;
    margin-top: 1.25rem;
    font-size: .82rem;
    color: #92400e;
    width: 100%;
  }
  .info-tip i { margin-top: 2px; flex-shrink: 0; }
  .info-tip a { color: #0B1D6E; font-weight: 600; }

  /* Success modal */
  .success-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(11,29,110,0.45);
    z-index: 9999;
    align-items: center;
    justify-content: center;
  }
  .success-overlay.show { display: flex; }
  .success-modal {
    background: #fff;
    border-radius: 20px;
    padding: 2.5rem 2.25rem;
    text-align: center;
    max-width: 340px;
    width: 90%;
    box-shadow: 0 24px 60px rgba(11,29,110,0.18);
  }
  .success-modal .check-circle {
    width: 72px; height: 72px;
    background: #eef8f0;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    margin: 0 auto 1.25rem;
  }
  .success-modal .check-circle i { font-size: 2rem; color: #22c55e; }
  .success-modal h3 { font-size: 1.25rem; font-weight: 800; color: #0B1D6E; margin-bottom: .5rem; }
  .success-modal p  { font-size: .9rem; color: #6b7280; margin-bottom: 1.5rem; }
  .success-modal .btn-ok {
    width: 100%;
    padding: .8rem;
    background-color: #0B1D6E;
    color: #fff;
    border: none;
    border-radius: 12px;
    font-size: 1rem;
    font-weight: 700;
    cursor: pointer;
    transition: background-color .2s;
  }
  .success-modal .btn-ok:hover { background-color: #0d2382; }
</style>

<div class="login-panel">
  <div class="login-card">

    <div class="logo-top">
      <img src="{{ asset('images/rex-logo-dark.svg') }}" alt="{{ config('app.name') }}" style="height: 40px;">
    </div>

    <h2>Set Up Two-Factor Auth</h2>
    <p class="subtitle">Scan the QR code with Google Authenticator, then confirm with the 6-digit code.</p>

    @if ($errors->any())
      <div class="alert alert-danger py-2 px-3 mb-3 w-100" style="border-radius:10px; font-size:.875rem;">
        {{ $errors->first() }}
      </div>
    @endif

    <div class="qr-wrap">
      {!! $qrSvg !!}
    </div>

    <div class="secret-box">
      <small>Can't scan? Enter this key manually in your app:</small>
      <strong>{{ $secret }}</strong>
    </div>

    <form action="/2fa/setup" method="POST" id="setup-form" style="width:100%;">
      @csrf
      <input type="hidden" name="otp" id="otp-combined">

      <div class="otp-boxes">
        <input type="text" class="otp-digit" maxlength="1" inputmode="numeric" pattern="[0-9]" autocomplete="one-time-code">
        <input type="text" class="otp-digit" maxlength="1" inputmode="numeric" pattern="[0-9]">
        <input type="text" class="otp-digit" maxlength="1" inputmode="numeric" pattern="[0-9]">
        <input type="text" class="otp-digit" maxlength="1" inputmode="numeric" pattern="[0-9]">
        <input type="text" class="otp-digit" maxlength="1" inputmode="numeric" pattern="[0-9]">
        <input type="text" class="otp-digit" maxlength="1" inputmode="numeric" pattern="[0-9]">
      </div>

      <button type="submit" class="btn-signin" id="setup-btn">Confirm &amp; Activate</button>
    </form>

    <div class="info-tip">
      <i class="fa fa-info-circle"></i>
      <span>
        Install <strong>Google Authenticator</strong> from the
        <a href="https://play.google.com/store/apps/details?id=com.google.android.apps.authenticator2" target="_blank" rel="noopener noreferrer">Play Store</a>
        or <a href="https://apps.apple.com/app/google-authenticator/id388497605" target="_blank" rel="noopener noreferrer">App Store</a>,
        tap <strong>+</strong> and scan the QR code above.
      </span>
    </div>

  </div>
</div>

{{-- Success modal --}}
<div class="success-overlay" id="successOverlay">
  <div class="success-modal">
    <div class="check-circle">
      <i class="fa fa-check"></i>
    </div>
    <h3>2FA Activated!</h3>
    <p>Two-factor authentication is now active on your account. You're all set.</p>
    <button class="btn-ok" onclick="window.location.href='/dashboard'">OK</button>
  </div>
</div>

<script>
  const digits = document.querySelectorAll('.otp-digit');

  digits.forEach((box, i) => {
    box.addEventListener('input', function () {
      this.value = this.value.replace(/[^0-9]/g, '').slice(-1);
      this.classList.toggle('filled', this.value !== '');
      if (this.value && i < digits.length - 1) digits[i + 1].focus();
    });

    box.addEventListener('keydown', function (e) {
      if (e.key === 'Backspace' && !this.value && i > 0) digits[i - 1].focus();
    });

    box.addEventListener('paste', function (e) {
      e.preventDefault();
      const pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '');
      [...pasted].slice(0, 6).forEach((ch, j) => {
        if (digits[j]) { digits[j].value = ch; digits[j].classList.add('filled'); }
      });
      const next = Math.min(pasted.length, 5);
      digits[next].focus();
    });
  });

  $('#setup-form').on('submit', function () {
    const code = [...digits].map(d => d.value).join('');
    if (code.length < 6) { digits[0].focus(); return false; }
    document.getElementById('otp-combined').value = code;
    $('#setup-btn').prop('disabled', true).html("<i class='fa fa-spinner fa-spin'></i> Activating…");
    return true;
  });

  digits[0].focus();

  @if(session('2fa_setup_complete'))
    document.getElementById('successOverlay').classList.add('show');
  @endif
</script>

@endsection
