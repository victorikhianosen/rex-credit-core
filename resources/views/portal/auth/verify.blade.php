@extends('portal.layouts.guest')
@section('title', 'OTP Verification')
@php $step = 2; $totalSteps = 3; @endphp

@section('content')
<a href="{{ route('portal.register') }}" style="display:inline-flex;align-items:center;gap:4px;font-size:13px;color:#374151;text-decoration:none;margin-bottom:20px">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M15.41 7.41 14 6l-6 6 6 6 1.41-1.41L10.83 12z"/></svg>
    Back
</a>

<h1 class="auth-card-title">OTP Verification</h1>
<p class="auth-card-sub">Enter the OTP sent to your email</p>

<div style="background:#f7f9fc;border:1px solid #e4e9f0;border-radius:12px;padding:14px 18px;display:flex;gap:12px;align-items:flex-start;margin-bottom:28px;font-size:13px;color:#374151">
    <span style="font-size:20px;line-height:1">✉️</span>
    <span>We have sent a one-time OTP to this <strong>{{ substr($email, 0, 3) . '***@' . explode('@', $email)[1] }}</strong>.</span>
</div>

<form method="POST" action="{{ route('portal.register.verify.store') }}" id="otp-form">
    @csrf
    <input type="hidden" name="code" id="otp-hidden">

    <label class="auth-label" style="margin-bottom:12px">Enter Pin</label>
    <div style="display:grid;grid-template-columns:repeat(6,1fr);gap:8px;margin-bottom:8px" id="otp-boxes">
        @for ($i = 0; $i < 6; $i++)
            <input type="text" inputmode="numeric" maxlength="1" class="otp-box"
                   style="width:100%;aspect-ratio:1;min-width:0;border:1.5px solid #e4e9f0;border-radius:12px;background:#f7f9fc;text-align:center;font-size:20px;font-weight:700;color:#001a4d;font-family:inherit;outline:none;transition:border-color .2s"
                   autocomplete="off">
        @endfor
    </div>
    @error('code')<p style="color:#c0392b;font-size:12px;margin-bottom:12px">{{ $message }}</p>@enderror

    <button class="auth-btn" id="otp-submit" disabled>Next</button>
</form>

<div style="text-align:center;margin-top:18px">
    <p style="font-size:13px;color:#3b6def;margin-bottom:8px">OTP expires in <span id="otp-timer">10:00</span></p>
    <form method="POST" action="{{ route('portal.register.resend') }}" style="display:inline">
        @csrf
        <button style="background:none;border:none;cursor:pointer;font-size:13px;color:#374151">
            Didn't receive it? <span style="color:#3b6def;font-weight:600">Resend OTP</span>
        </button>
    </form>
</div>

@push('scripts')
<script>
(function () {
    const boxes  = Array.from(document.querySelectorAll('.otp-box'));
    const hidden = document.getElementById('otp-hidden');
    const submit = document.getElementById('otp-submit');

    function sync() {
        const val = boxes.map(b => b.value).join('');
        hidden.value = val;
        submit.disabled = val.length < 6;
    }

    boxes.forEach((box, i) => {
        box.addEventListener('focus', () => box.style.borderColor = '#3b6def');
        box.addEventListener('blur',  () => box.style.borderColor = '#e4e9f0');
        box.addEventListener('input', () => {
            box.value = box.value.replace(/\D/g, '').slice(0, 1);
            sync();
            if (box.value && i < 5) boxes[i + 1].focus();
        });
        box.addEventListener('keydown', e => {
            if (e.key === 'Backspace' && !box.value && i > 0) boxes[i - 1].focus();
            if (e.key === 'ArrowLeft' && i > 0) boxes[i - 1].focus();
            if (e.key === 'ArrowRight' && i < 5) boxes[i + 1].focus();
        });
        box.addEventListener('paste', e => {
            e.preventDefault();
            const digits = (e.clipboardData.getData('text') || '').replace(/\D/g, '').slice(0, 6);
            digits.split('').forEach((d, j) => { if (boxes[j]) boxes[j].value = d; });
            sync();
            const next = Math.min(digits.length, 5);
            boxes[next].focus();
        });
    });
    boxes[0].focus();

    // Countdown timer (10 minutes)
    let secs = 600;
    const timerEl = document.getElementById('otp-timer');
    const tick = setInterval(() => {
        secs--;
        if (secs <= 0) { clearInterval(tick); timerEl.textContent = '00:00'; return; }
        const m = String(Math.floor(secs / 60)).padStart(2, '0');
        const s = String(secs % 60).padStart(2, '0');
        timerEl.textContent = m + ':' + s;
    }, 1000);
})();
</script>
@endpush
@endsection
