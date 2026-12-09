@extends('portal.layouts.guest')
@section('title', 'Create PIN')
@php $step = 4; $totalSteps = 4; @endphp

@section('content')
<h1 class="auth-card-title">Create Your Transaction PIN</h1>
<p class="auth-card-sub">Create a 4-digit PIN to authorize transactions on your account.</p>

<form method="POST" action="{{ route('portal.register.pin.store') }}" id="pin-form">
    @csrf

    <div style="margin-bottom:32px">
        <label class="auth-label" style="margin-bottom:16px">Enter PIN</label>
        <div style="display:flex;gap:12px;justify-content:center" id="pin-boxes">
            @for ($i = 0; $i < 4; $i++)
                <input type="password" inputmode="numeric" maxlength="1" class="pin-box"
                       style="width:64px;height:64px;border:1.5px solid #e4e9f0;border-radius:14px;background:#f7f9fc;text-align:center;font-size:24px;font-weight:700;color:#001a4d;font-family:inherit;outline:none;transition:border-color .2s"
                       autocomplete="off">
            @endfor
        </div>
        <input type="hidden" name="pin" id="pin-hidden">
        @error('pin')<p style="color:#c0392b;font-size:12px;margin-top:12px;text-align:center">{{ $message }}</p>@enderror
    </div>

    <div style="margin-bottom:32px">
        <label class="auth-label" style="margin-bottom:16px">Confirm PIN</label>
        <div style="display:flex;gap:12px;justify-content:center" id="confirm-boxes">
            @for ($i = 0; $i < 4; $i++)
                <input type="password" inputmode="numeric" maxlength="1" class="confirm-box"
                       style="width:64px;height:64px;border:1.5px solid #e4e9f0;border-radius:14px;background:#f7f9fc;text-align:center;font-size:24px;font-weight:700;color:#001a4d;font-family:inherit;outline:none;transition:border-color .2s"
                       autocomplete="off">
            @endfor
        </div>
        <input type="hidden" name="pin_confirmation" id="confirm-hidden">
        <p id="pin-mismatch" style="color:#c0392b;font-size:12px;margin-top:12px;text-align:center;display:none">PINs do not match</p>
    </div>

    <button class="auth-btn" id="pin-submit" disabled type="submit" style="margin-top:0">Create PIN</button>
</form>

@push('scripts')
<script>
(function () {
    const pinBoxes     = Array.from(document.querySelectorAll('.pin-box'));
    const confirmBoxes = Array.from(document.querySelectorAll('.confirm-box'));
    const pinHidden    = document.getElementById('pin-hidden');
    const confirmHidden= document.getElementById('confirm-hidden');
    const submit       = document.getElementById('pin-submit');
    const mismatch     = document.getElementById('pin-mismatch');

    function wireBoxes(boxes, hidden, onFull) {
        boxes.forEach((box, i) => {
            box.addEventListener('focus', () => box.style.borderColor = '#3b6def');
            box.addEventListener('blur',  () => box.style.borderColor = '#e4e9f0');
            box.addEventListener('input', () => {
                box.value = box.value.replace(/\D/g, '').slice(0, 1);
                hidden.value = boxes.map(b => b.value).join('');
                if (box.value && i < boxes.length - 1) boxes[i + 1].focus();
                onFull();
            });
            box.addEventListener('keydown', e => {
                if (e.key === 'Backspace' && !box.value && i > 0) {
                    boxes[i - 1].focus();
                    hidden.value = boxes.map(b => b.value).join('');
                    onFull();
                }
            });
        });
    }

    function check() {
        const pin     = pinHidden.value;
        const confirm = confirmHidden.value;
        const full    = pin.length === 4 && confirm.length === 4;
        const match   = pin === confirm;
        mismatch.style.display = (full && !match) ? '' : 'none';
        submit.disabled = !(full && match);
    }

    wireBoxes(pinBoxes,     pinHidden,     check);
    wireBoxes(confirmBoxes, confirmHidden, check);
    pinBoxes[0].focus();
})();
</script>
@endpush
@endsection
