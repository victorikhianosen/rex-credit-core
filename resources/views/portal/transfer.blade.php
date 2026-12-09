@extends('portal.layouts.app')
@section('title', 'Cash Transfer')

@section('content')
@php
    $rawBalance = $savings ? (float) $savings->ledger_balance : 0;
    $balance    = number_format($rawBalance, 2);
    $acctName   = $savings ? ($savings->account_name ?: trim($borrower->first_name . ' ' . $borrower->last_name)) : trim($borrower->first_name . ' ' . $borrower->last_name);
    $acctNo     = $savings->account_number ?? '—';
    $enquiryUrl = route('portal.transfer.name-enquiry');
    $sendUrl    = route('portal.transfer.send');
    $csrfToken  = csrf_token();
@endphp

<div class="max-w-xl mx-auto" x-data="transferForm('{{ $acctNo }}', {{ $rawBalance }})">

    {{-- Back --}}
    <a href="{{ route('portal.dashboard') }}"
       class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-800 bg-slate-100 hover:bg-slate-200 px-3 py-1.5 rounded-lg mb-6 transition">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
        </svg>
        Back
    </a>

    {{-- Title --}}
    <h1 class="text-2xl font-bold text-slate-900 mb-1">
        Cash <span class="bg-[#f5a623] text-white px-3 py-1 rounded-xl text-xl font-bold">Transfer</span>
    </h1>
    <p class="text-sm text-slate-400 mb-6">Send money to rex or other banks</p>

    {{-- Balance card --}}
    <div class="rounded-2xl bg-gradient-to-r from-[#5b6fe6] to-[#3027b9] text-white px-8 py-7 mb-8 text-center">
        <p class="text-xs font-medium text-white/60 uppercase tracking-wider mb-1">Total Balance</p>
        <p class="text-4xl font-extrabold mb-2">₦{{ $balance }}</p>
        <p class="text-sm text-white/70">{{ $acctName }} · {{ $acctNo }}</p>
    </div>

    {{-- Form --}}
    <form @submit.prevent="trySubmit">
        @csrf
        <input type="hidden" name="savings_id" value="{{ $savings->id ?? '' }}">

        {{-- Transfer Type --}}
        <div class="mb-5">
            <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                <span class="bg-[#f5a623] text-white text-xs font-bold px-2 py-0.5 rounded-lg mr-1">Transfer</span> Type <span class="text-red-500">*</span>
            </label>
            <select name="transfer_type" x-model="type" @change="resetEnquiry"
                class="w-full rounded-xl border-0 bg-[#f1f4ff] px-4 py-3 text-sm text-slate-800 focus:ring-2 focus:ring-[#3027b9] outline-none">
                <option value="">Select transfer type</option>
                <option value="rex">Transfer to a Rex</option>
                <option value="other">Transfer to other banks</option>
            </select>
        </div>

        {{-- Bank Name (other banks only) --}}
        <div class="mb-5 relative" x-show="type === 'other'" x-cloak
             x-data="bankPicker({{ json_encode($banks) }})"
             @bank-selected.window="if($event.detail.code !== undefined){ selectedBankCode = $event.detail.code; resetEnquiry(); }"
             @click.outside="open = false" @keydown.escape.window="open = false">

            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Bank Name <span class="text-red-500">*</span></label>

            {{-- Trigger button --}}
            <button type="button" @click="toggle"
                class="w-full rounded-xl bg-[#f1f4ff] px-4 py-3 text-sm text-left flex items-center justify-between gap-2 outline-none transition"
                :class="open ? 'ring-2 ring-[#3027b9]' : ''">
                <div class="flex items-center gap-2.5 min-w-0">
                    <template x-if="selectedName">
                        <span class="w-7 h-7 rounded-lg bg-[#dde3ff] flex items-center justify-center text-xs font-bold text-[#3027b9] shrink-0"
                              x-text="selectedName.charAt(0)"></span>
                    </template>
                    <span :class="selectedName ? 'text-slate-800 font-medium truncate' : 'text-slate-400'"
                          x-text="selectedName || 'Select a bank'"></span>
                </div>
                <svg class="w-4 h-4 text-slate-400 shrink-0 transition-transform duration-200" :class="open ? 'rotate-180' : ''"
                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>

            {{-- Inline dropdown --}}
            <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-100"
                 x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 -translate-y-1"
                 class="absolute left-0 right-0 z-30 mt-2 bg-white border border-slate-100 rounded-2xl shadow-xl overflow-hidden">

                {{-- Search --}}
                <div class="p-3 border-b border-slate-100">
                    <div class="flex items-center gap-2 bg-[#f1f4ff] rounded-xl px-3 py-2.5">
                        <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11A6 6 0 1 1 5 11a6 6 0 0 1 12 0z"/>
                        </svg>
                        <input x-ref="searchInput" x-model="query" type="text" placeholder="Search bank…"
                               class="bg-transparent flex-1 text-sm text-slate-800 placeholder-slate-400 outline-none">
                        <button x-show="query" @click.stop="query = ''; $refs.searchInput.focus()" class="text-slate-400 hover:text-slate-600">
                            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/>
                            </svg>
                        </button>
                    </div>
                </div>

                {{-- List --}}
                <ul class="overflow-y-auto py-1.5" style="max-height:220px">
                    <template x-for="bank in filtered" :key="bank.code">
                        <li>
                            <button type="button" @click="pick(bank)"
                                class="w-full text-left px-4 py-2.5 text-sm flex items-center gap-3 transition"
                                :class="bank.code === selectedCode ? 'bg-[#eef1ff] text-[#3027b9] font-semibold' : 'text-slate-700 hover:bg-slate-50'">
                                <span class="w-7 h-7 rounded-lg bg-[#f1f4ff] flex items-center justify-center text-xs font-bold text-[#3027b9] shrink-0"
                                      x-text="bank.name.charAt(0)"></span>
                                <span class="flex-1 truncate" x-text="bank.name"></span>
                                <svg x-show="bank.code === selectedCode" class="w-4 h-4 text-[#3027b9] shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                </svg>
                            </button>
                        </li>
                    </template>
                    <li x-show="filtered.length === 0" class="px-4 py-5 text-center text-sm text-slate-400">No banks found</li>
                </ul>
            </div>
        </div>

        {{-- Account Number --}}
        <div class="mb-5">
            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Account Number <span class="text-red-500">*</span></label>
            <input type="text" inputmode="numeric" maxlength="10"
                x-model="accountNumber"
                @input="onAccountInput"
                placeholder="Enter Account Number"
                class="w-full rounded-xl border-0 bg-[#f1f4ff] px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:ring-2 focus:ring-[#3027b9] outline-none">

            {{-- Name enquiry states --}}
            <div x-show="enquiryLoading" class="mt-2 text-xs text-slate-500 flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                Verifying account…
            </div>
            <div x-show="resolvedName" x-cloak
                class="mt-2 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-lg px-3 py-2 text-sm font-semibold flex items-center gap-2">
                <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                <span x-text="resolvedName"></span>
            </div>
            <div x-show="enquiryError" x-cloak
                class="mt-2 bg-red-50 border border-red-200 text-red-600 rounded-lg px-3 py-2 text-xs flex items-center gap-2">
                <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                <span x-text="enquiryError"></span>
            </div>
        </div>

        {{-- Amount --}}
        <div class="mb-5">
            <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                <span class="bg-[#f5a623] text-white text-xs font-bold px-2 py-0.5 rounded-lg mr-1">Transfer</span> Amount <span class="text-red-500">*</span>
            </label>
            <input type="text" inputmode="decimal"
                x-model="displayAmount"
                @input="onAmountInput"
                @blur="formatAmountOnBlur"
                placeholder="0.00"
                :class="insufficientBalance ? 'ring-2 ring-red-400' : ''"
                class="w-full rounded-xl border-0 bg-[#f1f4ff] px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:ring-2 focus:ring-[#3027b9] outline-none">
            <p x-show="insufficientBalance" x-cloak class="text-xs text-red-500 mt-1">
                Insufficient balance. Available: ₦{{ $balance }}
            </p>
        </div>

        {{-- Narration (optional, both Rex-to-Rex and other banks) --}}
        <div class="mb-8" x-show="type !== ''" x-cloak>
            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Narration <span class="font-normal text-slate-400">(optional)</span></label>
            <input type="text" x-model="narration" placeholder="Add a narration" maxlength="200"
                class="w-full rounded-xl border-0 bg-[#f1f4ff] px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:ring-2 focus:ring-[#3027b9] outline-none">
        </div>

        <button type="submit"
            :disabled="submitting || !canSubmit"
            :class="(submitting || !canSubmit) ? 'opacity-60 cursor-not-allowed' : 'hover:bg-[#3027b9]'"
            class="w-full bg-[#5b6fe6] text-white font-bold text-sm rounded-xl py-4 transition">
            Transfer
        </button>
    </form>

    {{-- ── PIN Modal ──────────────────────────────────────────────────────── --}}
    <div x-show="showPinModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4"
         style="background:rgba(0,0,0,0.55)">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm p-8 relative" @click.stop>

            {{-- Close --}}
            <button @click="closePinModal" class="absolute top-4 right-4 text-slate-400 hover:text-slate-700">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>

            <div class="text-center mb-6">
                <div class="w-14 h-14 rounded-full bg-[#eef1ff] flex items-center justify-center mx-auto mb-4">
                    <svg class="w-7 h-7 text-[#5b6fe6]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                </div>
                <h2 class="text-xl font-bold text-slate-900">Enter Transfer PIN</h2>
                <p class="text-sm text-slate-500 mt-1">Confirm your identity to complete this transfer</p>
            </div>

            {{-- Transfer summary --}}
            <div class="bg-[#f1f4ff] rounded-xl px-4 py-3 mb-5 text-sm">
                <div class="flex justify-between mb-1">
                    <span class="text-slate-500">To</span>
                    <span class="font-semibold text-slate-800" x-text="resolvedName"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Amount</span>
                    <span class="font-bold text-[#3027b9]">₦<span x-text="displayAmount"></span></span>
                </div>
            </div>

            {{-- PIN input: 4 separate boxes --}}
            <div class="flex justify-center gap-3" @keydown.enter.prevent="submitWithPin">
                @for ($i = 1; $i <= 4; $i++)
                    <input type="password" inputmode="numeric" maxlength="1" autocomplete="one-time-code"
                           @if ($i === 1) x-ref="pinInput" @endif
                           :value="pin[{{ $i - 1 }}] || ''"
                           @input="
                               let v = $event.target.value.replace(/\D/g, '').slice(-1);
                               let arr = pin.split(''); arr[{{ $i - 1 }}] = v; pin = arr.join('').slice(0, 4);
                               $event.target.value = v;
                               pinError = '';
                               if (v && $event.target.nextElementSibling) $event.target.nextElementSibling.focus();
                           "
                           @keydown.backspace="
                               if (!$event.target.value && $event.target.previousElementSibling) { $event.target.previousElementSibling.focus(); }
                           "
                           class="w-14 h-14 text-center text-2xl font-bold border-2 rounded-xl outline-none transition focus:border-[#5b6fe6] bg-[#f8f9ff]"
                           :class="pinError ? 'border-red-400' : 'border-slate-200'"
                    />
                @endfor
            </div>

            {{-- PIN error --}}
            <p x-show="pinError" x-cloak class="text-center text-xs text-red-500 mt-2" x-text="pinError"></p>

            <button type="button" @click="submitWithPin" :disabled="pin.length < 4 || pinSubmitting"
                    :class="(pin.length < 4 || pinSubmitting) ? 'opacity-50 cursor-not-allowed' : ''"
                    class="btn-primary w-full mt-5">Confirm &amp; Transfer</button>

            {{-- Processing indicator (shown while submitting) --}}
            <div x-show="pinSubmitting" class="flex justify-center mt-5">
                <svg class="w-6 h-6 animate-spin text-[#5b6fe6]" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
            </div>
        </div>
    </div>

    {{-- ── Success Modal ──────────────────────────────────────────────────── --}}
    <div x-show="showSuccessModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4"
         style="background:rgba(0,0,0,0.55)">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm p-8 text-center relative" @click.stop>

            <div class="w-16 h-16 rounded-full bg-emerald-50 flex items-center justify-center mx-auto mb-5">
                <svg class="w-8 h-8 text-emerald-500" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                </svg>
            </div>

            <h2 class="text-2xl font-extrabold text-slate-900 mb-1">Transfer Successful!</h2>
            <p class="text-sm text-slate-500 mb-6">Your money is on its way</p>

            <div class="bg-[#f1f4ff] rounded-xl px-5 py-4 text-left mb-6 space-y-2 text-sm">
                <div class="flex justify-between">
                    <span class="text-slate-500">Amount Sent</span>
                    <span class="font-bold text-[#3027b9]">₦<span x-text="successData.amount"></span></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Recipient</span>
                    <span class="font-semibold text-slate-800" x-text="successData.receiver"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Reference</span>
                    <span class="font-mono text-xs text-slate-600" x-text="successData.reference"></span>
                </div>
            </div>

            <button type="button" @click="closeSuccessModal"
                class="w-full bg-[#001a4d] text-white font-bold text-sm rounded-xl py-4 hover:bg-[#002766] transition">
                Done
            </button>
        </div>
    </div>

</div>

<style>[x-cloak]{display:none!important}</style>
<script>
function transferForm(ownAccountNumber, accountBalance) {
    return {
        ownAccountNumber,
        accountBalance,
        type: '',
        submitting: false,
        selectedBankCode: '',
        accountNumber: '',
        narration: '',
        displayAmount: '',
        rawAmount: '',
        resolvedName: '',
        enquiryError: '',
        enquiryLoading: false,
        enquiryTimeout: null,

        // PIN modal
        showPinModal: false,
        pin: '',
        pinError: '',
        pinSubmitting: false,

        // Success modal
        showSuccessModal: false,
        successData: { amount: '', receiver: '', reference: '' },

        get bankCode() {
            return this.type === 'other' ? this.selectedBankCode : 'rex';
        },

        get insufficientBalance() {
            const amt = parseFloat(this.rawAmount);
            return amt > 0 && amt > this.accountBalance;
        },

        get canSubmit() {
            if (!this.type) return false;
            if (!this.accountNumber || this.accountNumber.length !== 10) return false;
            if (!this.rawAmount || parseFloat(this.rawAmount) <= 0) return false;
            if (this.insufficientBalance) return false;
            if (this.type === 'other' && !this.selectedBankCode) return false;
            if (this.enquiryLoading) return false;
            if (!this.resolvedName) return false;
            return true;
        },

        trySubmit() {
            if (!this.canSubmit || this.submitting) return;
            // Show PIN modal instead of submitting directly
            this.pin = '';
            this.pinError = '';
            this.showPinModal = true;
            this.$nextTick(() => this.$refs.pinInput?.focus());
        },

        closePinModal() {
            if (this.pinSubmitting) return;
            this.showPinModal = false;
            this.pin = '';
            this.pinError = '';
        },

        closeSuccessModal() {
            this.showSuccessModal = false;
            // Reset the form after success
            this.type = '';
            this.accountNumber = '';
            this.displayAmount = '';
            this.rawAmount = '';
            this.resolvedName = '';
            this.narration = '';
            this.selectedBankCode = '';
        },

        onKeypad(key) {
            if (key === '⌫') {
                this.pin = this.pin.slice(0, -1);
                this.pinError = '';
                return;
            }
            if (this.pin.length >= 4) return;
            this.pin += key;
            // Auto-submit when 4 digits entered
            if (this.pin.length === 4) {
                this.$nextTick(() => this.submitWithPin());
            }
        },

        async submitWithPin() {
            if (this.pin.length < 4 || this.pinSubmitting) return;
            this.pinSubmitting = true;
            this.pinError = '';

            const savingsId = document.querySelector('[name="savings_id"]').value;

            try {
                const res = await fetch('{{ $sendUrl }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ $csrfToken }}',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        savings_id:     savingsId,
                        transfer_type:  this.type,
                        account_number: this.accountNumber,
                        amount:         this.rawAmount,
                        bank_code:      this.bankCode,
                        narration:      this.narration,
                        pin:            this.pin,
                    }),
                });

                const data = await res.json();

                if (res.ok && data.success) {
                    this.showPinModal = false;
                    this.successData = {
                        amount:    data.amount,
                        receiver:  data.receiver,
                        reference: data.reference,
                    };
                    this.showSuccessModal = true;
                    this.launchConfetti();
                    // Update displayed balance
                    this.accountBalance = Math.max(0, this.accountBalance - parseFloat(this.rawAmount));
                } else {
                    this.pinError = data.message || 'Transfer failed. Please try again.';
                    this.pin = '';
                }
            } catch {
                this.pinError = 'Network error. Please try again.';
                this.pin = '';
            } finally {
                this.pinSubmitting = false;
            }
        },

        launchConfetti() {
            const wrap = document.createElement('div');
            wrap.style.cssText = 'position:fixed;inset:0;pointer-events:none;z-index:9999;overflow:hidden';
            document.body.appendChild(wrap);
            const colors = ['#001a4d','#3b6def','#dce8f8','#f7c948','#4ade80','#f87171','#a78bfa'];
            for (let i = 0; i < 90; i++) {
                const el = document.createElement('div');
                const size = 6 + Math.random() * 9;
                const tall = Math.random() > .5;
                el.style.cssText = [
                    'position:absolute',
                    'left:' + (Math.random()*100) + '%',
                    'top:-16px',
                    'width:' + size + 'px',
                    'height:' + (tall ? size*2.5 : size) + 'px',
                    'background:' + colors[Math.floor(Math.random()*colors.length)],
                    'border-radius:' + (Math.random()>.5 ? '50%' : '2px'),
                    'opacity:.92',
                    'animation:cfFall ' + (2.4+Math.random()*2) + 's ' + (Math.random()*1.2) + 's ease-in forwards',
                ].join(';');
                wrap.appendChild(el);
            }
            const sty = document.createElement('style');
            sty.textContent = '@keyframes cfFall{0%{transform:translateY(0) rotate(0deg);opacity:.92}100%{transform:translateY(110vh) rotate(720deg);opacity:0}}';
            document.head.appendChild(sty);
            setTimeout(() => wrap.remove(), 5500);
        },

        // ── Form helpers ─────────────────────────────────────────────────────

        resetEnquiry() {
            this.resolvedName = '';
            this.enquiryError = '';
            if (this.accountNumber.length === 10) this.triggerEnquiry();
        },

        onAccountInput() {
            this.accountNumber = this.accountNumber.replace(/\D/g, '').slice(0, 10);
            this.resolvedName = '';
            this.enquiryError = '';
            clearTimeout(this.enquiryTimeout);
            if (this.accountNumber.length === 10) {
                this.enquiryTimeout = setTimeout(() => this.triggerEnquiry(), 400);
            }
        },

        async triggerEnquiry() {
            if (this.type === 'other' && !this.selectedBankCode) return;
            if (!this.type) return;
            if (this.accountNumber === this.ownAccountNumber) {
                this.enquiryError = "You can't transfer to your own account.";
                return;
            }
            this.enquiryLoading = true;
            this.resolvedName = '';
            this.enquiryError = '';
            try {
                const params = new URLSearchParams({ account_number: this.accountNumber, transfer_type: this.type });
                if (this.type === 'other') params.set('bank_code', this.selectedBankCode);
                const res = await fetch('{{ $enquiryUrl }}?' + params.toString(), {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                });
                const data = await res.json();
                if (res.ok && data.account_name) {
                    this.resolvedName = data.account_name;
                } else {
                    this.enquiryError = data.message || 'Account not found.';
                }
            } catch {
                this.enquiryError = 'Could not verify account.';
            } finally {
                this.enquiryLoading = false;
            }
        },

        onAmountInput() {
            let v = this.displayAmount.replace(/[^\d.]/g, '');
            const parts = v.split('.');
            if (parts.length > 2) v = parts[0] + '.' + parts.slice(1).join('');
            let [int, dec] = v.split('.');
            if (dec !== undefined) dec = dec.slice(0, 2);
            int = (int || '').replace(/^0+(\d)/, '$1');
            const formatted = int.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
            this.displayAmount = dec !== undefined ? formatted + '.' + dec : formatted;
            this.rawAmount = dec !== undefined ? int + '.' + dec : int;
        },

        formatAmountOnBlur() {
            const num = parseFloat(this.rawAmount);
            if (!isNaN(num) && num > 0) {
                this.displayAmount = num.toLocaleString('en-NG', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                this.rawAmount = num.toFixed(2);
            }
        },
    };
}

function bankPicker(banks) {
    return {
        banks,
        query: '',
        open: false,
        selectedCode: '',
        selectedName: '',

        get filtered() {
            const q = this.query.trim().toLowerCase();
            return q ? this.banks.filter(b => b.name.toLowerCase().includes(q)) : this.banks;
        },

        pick(bank) {
            this.selectedCode = bank.code;
            this.selectedName = bank.name;
            this.open = false;
            this.query = '';
            this.$dispatch('bank-selected', { code: bank.code });
        },

        toggle() {
            this.open = !this.open;
            if (this.open) this.$nextTick(() => this.$refs.searchInput?.focus());
        },

        init() {},
    };
}
</script>
@endsection
