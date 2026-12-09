@extends('layouts.public-loan')

@section('title', 'Verify your email')

@section('benefits')
    <span class="benefit-pill">Takes a minute</span>
@endsection

@section('page_title', 'Verify your email')
@section('page_subtitle', 'We send a six-digit code to the email you will apply with, so we know the application is yours.')

@section('content')
<div class="max-w-md mx-auto pt-8">
    <div class="section-card">
        @if ($sent)
            <p class="text-sm text-gray-600 mb-4">We sent a code to <strong>{{ $email }}</strong>. It is valid for 10 minutes.</p>
            <form method="POST" action="{{ route('loans.verify.confirm') }}" id="verify-form">
                @csrf
                <input type="hidden" name="email" value="{{ $email }}">
                <input type="hidden" name="next" value="{{ $next }}">
                <input type="hidden" name="code" id="code-hidden">
                <label class="form-label">Verification code</label>
                <div style="display:flex;gap:10px;justify-content:center;margin:12px 0 4px" id="code-boxes">
                    @for ($i = 0; $i < 6; $i++)
                        <input type="text" inputmode="numeric" maxlength="1" autocomplete="off"
                               style="width:52px;height:56px;border:1.5px solid #e4e9f0;border-radius:12px;background:#f7f9fc;text-align:center;font-size:22px;font-weight:700;color:#002766;font-family:inherit;outline:none;transition:border-color .2s">
                    @endfor
                </div>
                @error('code') <p class="text-red-600 text-sm mt-2 text-center">{{ $message }}</p> @enderror
                <button type="submit" class="btn-primary mt-4" id="code-submit" disabled>Continue</button>
            </form>
            <form method="POST" action="{{ route('loans.verify.send') }}" class="mt-4">
                @csrf
                <input type="hidden" name="email" value="{{ $email }}">
                <input type="hidden" name="next" value="{{ $next }}">
                <button type="submit" class="text-sm text-[#5b89e5] underline">Send a new code</button>
            </form>
        @else
            <form method="POST" action="{{ route('loans.verify.send') }}">
                @csrf
                <input type="hidden" name="next" value="{{ $next }}">
                <label class="form-label">Your email address</label>
                <input type="email" name="email" class="form-input" value="{{ old('email', $email) }}" required autofocus>
                @error('email') <p class="text-red-600 text-sm mt-2">{{ $message }}</p> @enderror
                <button type="submit" class="btn-primary mt-4">Send code</button>
            </form>
        @endif
    </div>
</div>
@endsection

@section('scripts')
<script>
(function () {
    const boxes  = Array.from(document.querySelectorAll('#code-boxes input'));
    const hidden = document.getElementById('code-hidden');
    const submit = document.getElementById('code-submit');
    if (!boxes.length) return;

    function sync() {
        hidden.value = boxes.map(b => b.value).join('');
        submit.disabled = hidden.value.length < 6;
    }

    boxes.forEach((box, i) => {
        box.addEventListener('focus', () => box.style.borderColor = '#5b89e5');
        box.addEventListener('blur',  () => box.style.borderColor = box.value ? '#5b89e5' : '#e4e9f0');
        box.addEventListener('input', () => {
            box.value = box.value.replace(/\D/g, '').slice(0, 1);
            sync();
            if (box.value && i < boxes.length - 1) boxes[i + 1].focus();
        });
        box.addEventListener('keydown', e => {
            if (e.key === 'Backspace' && !box.value && i > 0) {
                boxes[i - 1].value = '';
                boxes[i - 1].focus();
                sync();
            }
        });
        box.addEventListener('paste', e => {
            e.preventDefault();
            const digits = (e.clipboardData.getData('text') || '').replace(/\D/g, '').slice(0, 6);
            digits.split('').forEach((d, j) => { if (boxes[j]) boxes[j].value = d; });
            sync();
            const next = boxes[Math.min(digits.length, boxes.length - 1)];
            if (next) next.focus();
        });
    });

    boxes[0].focus();
})();
</script>
@endsection
