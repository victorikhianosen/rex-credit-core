@extends('portal.layouts.app')

@section('title', 'Transaction PIN')
@section('main_class', 'business-page-shell flex-1 min-h-0 p-0')
@section('footer_class', 'hidden')

@php
    $settingsLinks = [];
    if ($business) {
        $settingsLinks = [
            ['href' => route('portal.businesses.show', $business->id), 'icon' => 'file-text', 'title' => 'Business Details', 'desc' => 'View your business information'],
            ['href' => route('portal.businesses.representative', $business->id), 'icon' => 'user-round-check', 'title' => 'Representative', 'desc' => 'View the person who registered this business'],
            ['href' => route('portal.businesses.account.show', $business->id), 'icon' => 'landmark', 'title' => 'Business Account', 'desc' => 'Account number and balance'],
            ['href' => route('portal.businesses.document', $business->id), 'icon' => 'file-text', 'title' => 'Documents', 'desc' => 'View your business documents'],
        ];
        if ($hasDirectors) {
            $settingsLinks[] = ['href' => route('portal.businesses.director', $business->id), 'icon' => 'users', 'title' => 'Business Directors', 'desc' => 'View your business directors'];
        }
    }
    $settingsLinks[] = ['href' => route('portal.password.change'), 'icon' => 'key-round', 'title' => 'Change Password', 'desc' => 'Set a new password'];
    $settingsLinks[] = ['href' => route('portal.transaction-pin.show'), 'icon' => 'lock-keyhole', 'title' => 'Transaction PIN', 'desc' => 'Set or change your transaction PIN', 'active' => true];
@endphp

@section('content')
<style>
    .business-page-shell { overflow: hidden; }
    .transaction-pin-workspace { height: 100%; min-height: 0; }
    .transaction-pin-main-scroll, .transaction-pin-settings-scroll { min-height: 0; overflow-y: auto; scrollbar-width: thin; }
    .transaction-pin-main-scroll { padding: 34px 56px 56px; }
    .transaction-pin-settings-scroll { background: #f1f4ff; padding: 34px 32px; }
    @media (max-width: 1023px) {
        .business-page-shell { overflow: auto; }
        .transaction-pin-workspace { height: auto; }
        .transaction-pin-main-scroll, .transaction-pin-settings-scroll { overflow: visible; }
        .transaction-pin-main-scroll { padding: 28px 24px; }
    }
</style>

<div class="transaction-pin-workspace grid lg:grid-cols-[minmax(0,1fr)_390px]">
    <section class="transaction-pin-main-scroll">
        <a href="{{ $business ? route('portal.businesses.show', $business->id) : route('portal.dashboard') }}" class="text-sm text-[#60799f] hover:underline">← Back</a>
        <div class="max-w-4xl mx-auto mt-5">
            <h1 class="text-[30px] font-bold text-[#101a35]">Manage your Transaction PIN</h1>
            <p class="text-sm text-[#71809c] mt-1">This PIN will be required for approving payments, transfers, and other sensitive actions.</p>

            <div class="card mt-8 space-y-7" x-data="{
                sending: false,
                showPin: false,
                showConfirmPin: false,
                modalMessage: '',
                modalError: false,
                async sendOtp() {
                    this.sending = true;
                    this.modalMessage = '';
                    this.modalError = false;
                    try {
                        const response = await fetch('{{ route('portal.transaction-pin.otp') }}', {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        });
                        const data = await response.json();
                        if (!response.ok) throw new Error(data.message || 'Unable to send OTP.');
                        this.modalMessage = data.message;
                    } catch (error) {
                        this.modalError = true;
                        this.modalMessage = error.message;
                    } finally {
                        this.sending = false;
                    }
                }
            }">
                <div class="rounded-xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-800">Your PIN should not be easily guessable, such as 1234 or your birth year.</div>
                <form method="POST" action="{{ route('portal.transaction-pin.update') }}" class="space-y-5">
                    @csrf
                    <label class="form-label">OTP <span class="text-red-500">*</span></label>
                    <div class="flex gap-3"><input class="form-input" name="otp" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" placeholder="Enter 6-digit OTP" value="{{ old('otp') }}" oninput="this.value = this.value.replace(/\D/g, '').slice(0, 6)"><button class="btn-primary whitespace-nowrap" type="button" @click="sendOtp()">Send OTP</button></div>
                    @error('otp')<div class="field-error">{{ $message }}</div>@enderror
                    <div class="border-t border-slate-100 pt-6"><label class="form-label">PIN <span class="text-red-500">*</span></label><div class="relative"><input class="form-input pr-12" name="pin" :type="showPin ? 'text' : 'password'" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" placeholder="Enter 4-digit PIN" oninput="this.value = this.value.replace(/\D/g, '').slice(0, 4)"><button type="button" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400" @click="showPin = !showPin" :aria-label="showPin ? 'Hide PIN' : 'Show PIN'"><i data-lucide="eye" class="w-5 h-5"></i></button></div>@error('pin')<div class="field-error">{{ $message }}</div>@enderror</div>
                    <div><label class="form-label">Confirm PIN <span class="text-red-500">*</span></label><div class="relative"><input class="form-input pr-12" name="pin_confirmation" :type="showConfirmPin ? 'text' : 'password'" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" placeholder="Confirm your 4-digit PIN" oninput="this.value = this.value.replace(/\D/g, '').slice(0, 4)"><button type="button" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400" @click="showConfirmPin = !showConfirmPin" :aria-label="showConfirmPin ? 'Hide PIN confirmation' : 'Show PIN confirmation'"><i data-lucide="eye" class="w-5 h-5"></i></button></div>@error('pin_confirmation')<div class="field-error">{{ $message }}</div>@enderror</div>
                    <button class="btn-primary" type="submit">Save PIN</button>
                </form>

                <div x-show="sending || modalMessage" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-5" @click.self="if (!sending) modalMessage = ''" @keydown.escape.window="if (!sending) modalMessage = ''">
                    <div class="w-full max-w-md rounded-2xl bg-white p-8 text-center shadow-2xl" role="dialog" aria-modal="true" aria-label="OTP status">
                        <template x-if="sending">
                            <div><div class="mx-auto h-12 w-12 animate-spin rounded-full border-4 border-[#dce6ff] border-t-[#062967]"></div><h2 class="mt-5 text-xl font-bold text-[#002766]">Sending OTP</h2><p class="mt-2 text-sm text-slate-500">Please wait while we send your verification code.</p></div>
                        </template>
                        <template x-if="!sending && modalMessage">
                            <div><div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full" :class="modalError ? 'bg-red-100 text-red-600' : 'bg-green-100 text-green-600'"><i :data-lucide="modalError ? 'x' : 'check'" class="h-6 w-6"></i></div><h2 class="mt-5 text-xl font-bold text-[#002766]" x-text="modalError ? 'Unable to send OTP' : 'OTP sent'"></h2><p class="mt-2 text-sm text-slate-500" x-text="modalMessage"></p><button type="button" class="btn-primary mt-6" @click="modalMessage = ''">Close</button></div>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <aside class="transaction-pin-settings-scroll">
        <h2 class="text-xl font-bold">Profile Settings</h2>
        <p class="text-xs text-[#71809c] mt-1 mb-6">Manage your account information</p>
        <div class="space-y-3">
            @foreach ($settingsLinks as $link)
                <a href="{{ $link['href'] }}" class="soft-card w-full p-4 flex items-center gap-3 text-left {{ ($link['active'] ?? false) ? 'ring-2 ring-[#b9c7ff]' : '' }}">
                    <span class="bg-[#f0f3ff] p-3 rounded-lg text-[#062967]"><i data-lucide="{{ $link['icon'] }}" class="w-5 h-5"></i></span>
                    <span class="flex-1"><b class="text-sm block">{{ $link['title'] }}</b><small class="block text-xs text-slate-400 mt-1">{{ $link['desc'] }}</small></span>
                    <i data-lucide="chevron-right" class="text-slate-400 w-4 h-4"></i>
                </a>
            @endforeach
        </div>
    </aside>
</div>
@endsection
