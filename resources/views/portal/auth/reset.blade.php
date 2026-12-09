@extends('portal.layouts.guest')
@section('title', 'Set your passcode')

@section('content')
<h1 class="text-xl font-bold text-[#002766] mb-1">Set your passcode</h1>
<p class="text-sm text-gray-500 mb-6">Enter the code sent to
    @php $resetEmail = session('portal_reset')['email'] ?? null; @endphp
    @if($resetEmail && !str_starts_with($resetEmail, 'phone:'))
        <span class="font-semibold text-[#002766]">{{ $resetEmail }}</span>
    @else
        your email or phone
    @endif
    and choose a passcode.</p>

<form method="POST" action="{{ route('portal.password.update') }}" class="space-y-4">
    @csrf
    <div x-data="otpBoxes()">
        <label class="form-label mb-3 block">Verification code</label>
        <div class="flex gap-2 justify-between">
            <template x-for="(_, i) in digits" :key="i">
                <input
                    type="text"
                    inputmode="numeric"
                    maxlength="1"
                    x-model="digits[i]"
                    @input="onInput($event, i)"
                    @keydown="onKeydown($event, i)"
                    @paste="onPaste($event)"
                    @focus="$event.target.select()"
                    class="w-full aspect-square text-center text-xl font-bold rounded-xl border-2 border-slate-200 bg-[#f8f9ff] outline-none transition focus:border-[#3027b9] focus:bg-white"
                    :class="digits[i] ? 'border-[#3027b9]' : ''"
                    autocomplete="one-time-code"
                    :autofocus="i === 0"
                >
            </template>
        </div>
        <input type="hidden" name="code" :value="digits.join('')">
    </div>
    <div x-data="passcodeGroup()">
        {{-- New passcode --}}
        <div class="mb-4">
            <label class="form-label mb-3 block">New passcode</label>
            <div class="flex gap-2 justify-between">
                <template x-for="(_, i) in newDigits" :key="'n'+i">
                    <input
                        type="text"
                        inputmode="numeric"
                        maxlength="1"
                        x-model="newDigits[i]"
                        @input="onInput($event, i, 'new')"
                        @keydown="onKeydown($event, i, 'new')"
                        @paste="onPaste($event, 'new')"
                        @focus="$event.target.select()"
                        class="w-full aspect-square text-center text-xl font-bold rounded-xl border-2 bg-[#f8f9ff] outline-none transition focus:bg-white"
                        :class="newDigits[i] ? 'border-[#3027b9]' : 'border-slate-200'"
                        autocomplete="new-password"
                    >
                </template>
            </div>
            <input type="hidden" name="password" :value="newDigits.join('')">
        </div>

        {{-- Confirm passcode --}}
        <div>
            <label class="form-label mb-3 block">Confirm passcode</label>
            <div class="flex gap-2 justify-between">
                <template x-for="(_, i) in confirmDigits" :key="'c'+i">
                    <input
                        type="text"
                        inputmode="numeric"
                        maxlength="1"
                        x-model="confirmDigits[i]"
                        @input="onInput($event, i, 'confirm')"
                        @keydown="onKeydown($event, i, 'confirm')"
                        @paste="onPaste($event, 'confirm')"
                        @focus="$event.target.select()"
                        class="w-full aspect-square text-center text-xl font-bold rounded-xl border-2 bg-[#f8f9ff] outline-none transition focus:bg-white"
                        :class="confirmDigits[i]
                            ? (mismatch ? 'border-red-400' : 'border-emerald-500')
                            : 'border-slate-200'"
                        autocomplete="new-password"
                    >
                </template>
            </div>
            <input type="hidden" name="password_confirmation" :value="confirmDigits.join('')">

            {{-- Real-time feedback --}}
            <p x-show="mismatch" x-cloak class="text-xs text-red-500 mt-2 flex items-center gap-1">
                <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                Passcodes do not match
            </p>
            <p x-show="matched" x-cloak class="text-xs text-emerald-600 mt-2 flex items-center gap-1">
                <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                Passcodes match
            </p>
        </div>
    </div>

    <button class="btn-primary w-full" :disabled="mismatch" :class="mismatch ? 'opacity-50 cursor-not-allowed' : ''">Set passcode</button>
</form>
<div class="flex items-center justify-between mt-6" x-data="resendTimer()">
    <a href="{{ route('portal.login') }}" class="text-sm text-[#002766] font-semibold hover:underline">← Login</a>

    <div class="text-sm text-right">
        <button type="button" x-show="canResend" @click="resend()"
            class="text-[#3027b9] font-semibold hover:underline">
            Resend code
        </button>
        <span x-show="!canResend" class="text-gray-400">
            Resend in <span class="font-semibold text-slate-600" x-text="formatted"></span>
        </span>
    </div>
</div>

<form id="resend-form" method="POST" action="{{ route('portal.password.send') }}" class="hidden">
    @csrf
    <input type="hidden" name="identifier" value="{{ session('portal_reset.email') ?? session('portal_reset')['email'] ?? '' }}">
</form>

<script>
function otpBoxes() {
    return {
        digits: ['', '', '', '', '', ''],
        siblingInputs: el => Array.from(el.closest('.flex').querySelectorAll('input[maxlength="1"]')),
        onInput(e, i) {
            const val = e.target.value.replace(/\D/g, '').slice(-1);
            this.digits[i] = val; e.target.value = val;
            if (val && i < 5) this.$nextTick(() => this.siblingInputs(e.target)[i + 1]?.focus());
        },
        onKeydown(e, i) {
            if (e.key === 'Backspace' && !this.digits[i] && i > 0) {
                this.digits[i - 1] = '';
                this.$nextTick(() => this.siblingInputs(e.target)[i - 1]?.focus());
            }
        },
        onPaste(e) {
            const text = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6);
            if (!text) return; e.preventDefault();
            text.split('').forEach((ch, i) => { this.digits[i] = ch; });
            this.$nextTick(() => this.siblingInputs(e.target)[Math.min(text.length, 5)]?.focus());
        },
    };
}

function passcodeGroup() {
    return {
        newDigits:     ['', '', '', '', '', ''],
        confirmDigits: ['', '', '', '', '', ''],

        get newVal()     { return this.newDigits.join(''); },
        get confirmVal() { return this.confirmDigits.join(''); },
        get mismatch()   { return this.confirmVal.length > 0 && this.confirmVal !== this.newVal; },
        get matched()    { return this.confirmVal.length === 6 && this.confirmVal === this.newVal; },

        siblingInputs: el => Array.from(el.closest('.flex').querySelectorAll('input[maxlength="1"]')),

        onInput(e, i, group) {
            const arr = group === 'new' ? 'newDigits' : 'confirmDigits';
            const val = e.target.value.replace(/\D/g, '').slice(-1);
            this[arr][i] = val; e.target.value = val;
            if (val && i < 5) this.$nextTick(() => this.siblingInputs(e.target)[i + 1]?.focus());
        },

        onKeydown(e, i, group) {
            const arr = group === 'new' ? 'newDigits' : 'confirmDigits';
            if (e.key === 'Backspace' && !this[arr][i] && i > 0) {
                this[arr][i - 1] = '';
                this.$nextTick(() => this.siblingInputs(e.target)[i - 1]?.focus());
            }
        },

        onPaste(e, group) {
            const arr = group === 'new' ? 'newDigits' : 'confirmDigits';
            const text = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6);
            if (!text) return; e.preventDefault();
            text.split('').forEach((ch, i) => { this[arr][i] = ch; });
            this.$nextTick(() => this.siblingInputs(e.target)[Math.min(text.length, 5)]?.focus());
        },
    };
}

function resendTimer() {
    return {
        seconds: 60,
        timer: null,
        get canResend() { return this.seconds <= 0; },
        get formatted() {
            const m = Math.floor(this.seconds / 60);
            const s = this.seconds % 60;
            return m + ':' + String(s).padStart(2, '0');
        },
        init() {
            this.timer = setInterval(() => {
                if (this.seconds > 0) this.seconds--;
                else clearInterval(this.timer);
            }, 1000);
        },
        resend() {
            document.getElementById('resend-form').submit();
        },
    };
}
</script>
@endsection
