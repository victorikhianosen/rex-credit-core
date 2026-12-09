@extends('portal.layouts.app')
@section('title', 'Change Passcode')

@php
    $business = \App\Models\BusinessApplication::where('borrower_id', auth()->id())->latest('id')->first();
    $directors = $business ? \App\Models\Director::where('business_application_id', $business->id)->exists() : false;
@endphp

@section('content')
<div class="grid lg:grid-cols-[minmax(0,1.8fr)_390px] gap-10">
    <section class="max-w-3xl">
        <a href="{{ $business ? route('portal.businesses.show', $business->id) : route('portal.dashboard') }}" class="text-sm text-[#60799f] hover:underline">← Back</a>
        <div class="flex items-center justify-between mt-5 border-b border-[#d7deeb] pb-6">
            <div>
                <h1 class="text-[30px] font-bold">Change Passcode</h1>
                <p class="text-sm text-[#71809c] mt-1">Set a new 6-digit numeric passcode for your account</p>
            </div>
        </div>

        <form method="POST" action="{{ route('portal.password.change.store') }}" class="max-w-2xl space-y-5 mt-8" x-data="{ showCurrent: false, showNew: false, showConfirm: false }">
            @csrf
            <div>
                <label class="form-label" for="current_password">{{ $forced ? 'Temporary passcode' : 'Current passcode' }} <span class="text-red-500">*</span></label>
                <div class="relative"><input class="form-input pr-12 @error('current_password') border-red-400 @enderror" :type="showCurrent ? 'text' : 'password'" id="current_password" name="current_password" value="{{ old('current_password') }}" inputmode="numeric" maxlength="6" autocomplete="current-password" required autofocus><button type="button" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400" @click="showCurrent = !showCurrent"><i data-lucide="eye" class="w-5 h-5"></i></button></div>
                @error('current_password')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="form-label" for="password">New passcode <span class="text-red-500">*</span></label>
                <div class="relative"><input class="form-input pr-12 @error('password') border-red-400 @enderror" :type="showNew ? 'text' : 'password'" id="password" name="password" value="{{ old('password') }}" inputmode="numeric" maxlength="6" autocomplete="new-password" required><button type="button" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400" @click="showNew = !showNew"><i data-lucide="eye" class="w-5 h-5"></i></button></div>
                @error('password')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @else
                    <p class="text-xs text-gray-500 mt-1">Must be exactly 6 digits. No repeated (222222) or sequential (123456) digits.</p>
                @enderror
            </div>
            <div>
                <label class="form-label" for="password_confirmation">Confirm new passcode <span class="text-red-500">*</span></label>
                <div class="relative"><input class="form-input pr-12 @error('password_confirmation') border-red-400 @enderror" :type="showConfirm ? 'text' : 'password'" id="password_confirmation" name="password_confirmation" value="{{ old('password_confirmation') }}" inputmode="numeric" maxlength="6" autocomplete="new-password" required><button type="button" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400" @click="showConfirm = !showConfirm"><i data-lucide="eye" class="w-5 h-5"></i></button></div>
                @error('password_confirmation')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <button class="btn-primary" type="submit">Update Passcode</button>
        </form>
    </section>

    <aside class="bg-[#f1f4ff] rounded-2xl lg:rounded-none lg:-my-8 lg:-mr-8 p-8">
        <h2 class="text-xl font-bold">Profile Settings</h2>
        <p class="text-xs text-[#71809c] mt-1 mb-6">Manage your account information</p>
        <div class="space-y-3">
            @if ($business)
                <a href="{{ route('portal.businesses.show', $business->id) }}" class="soft-card w-full p-4 flex items-center gap-3 text-left"><span class="bg-[#f0f3ff] p-3 rounded-lg text-[#062967]"><i data-lucide="file-text" class="w-5 h-5"></i></span><span class="flex-1"><b class="text-sm block">Business Details</b><small class="block text-xs text-slate-400 mt-1">View your business information</small></span><i data-lucide="chevron-right" class="text-slate-400 w-4 h-4"></i></a>
                <a href="{{ route('portal.businesses.representative', $business->id) }}" class="soft-card w-full p-4 flex items-center gap-3 text-left"><span class="bg-[#f0f3ff] p-3 rounded-lg text-[#062967]"><i data-lucide="user-round-check" class="w-5 h-5"></i></span><span class="flex-1"><b class="text-sm block">Representative</b><small class="block text-xs text-slate-400 mt-1">Registered person details</small></span><i data-lucide="chevron-right" class="text-slate-400 w-4 h-4"></i></a>
                <a href="{{ route('portal.businesses.account.show', $business->id) }}" class="soft-card w-full p-4 flex items-center gap-3 text-left"><span class="bg-[#f0f3ff] p-3 rounded-lg text-[#062967]"><i data-lucide="landmark" class="w-5 h-5"></i></span><span class="flex-1"><b class="text-sm block">Business Account</b><small class="block text-xs text-slate-400 mt-1">Account number and balance</small></span><i data-lucide="chevron-right" class="text-slate-400 w-4 h-4"></i></a>
                <a href="{{ route('portal.businesses.document', $business->id) }}" class="soft-card w-full p-4 flex items-center gap-3 text-left"><span class="bg-[#f0f3ff] p-3 rounded-lg text-[#062967]"><i data-lucide="file-text" class="w-5 h-5"></i></span><span class="flex-1"><b class="text-sm block">Documents</b><small class="block text-xs text-slate-400 mt-1">View your business documents</small></span><i data-lucide="chevron-right" class="text-slate-400 w-4 h-4"></i></a>
                @if ($directors)<a href="{{ route('portal.businesses.director', $business->id) }}" class="soft-card w-full p-4 flex items-center gap-3 text-left"><span class="bg-[#f0f3ff] p-3 rounded-lg text-[#062967]"><i data-lucide="users" class="w-5 h-5"></i></span><span class="flex-1"><b class="text-sm block">Business Directors</b><small class="block text-xs text-slate-400 mt-1">View your business directors</small></span><i data-lucide="chevron-right" class="text-slate-400 w-4 h-4"></i></a>@endif
            @endif
            <div class="soft-card w-full p-4 flex items-center gap-3 text-left ring-2 ring-[#b9c7ff]"><span class="bg-[#f0f3ff] p-3 rounded-lg text-[#062967]"><i data-lucide="key-round" class="w-5 h-5"></i></span><span class="flex-1"><b class="text-sm block">Change Passcode</b><small class="block text-xs text-slate-400 mt-1">Set a new passcode</small></span></div>
            <a href="{{ route('portal.transaction-pin.show') }}" class="soft-card w-full p-4 flex items-center gap-3 text-left"><span class="bg-[#f0f3ff] p-3 rounded-lg text-[#062967]"><i data-lucide="lock-keyhole" class="w-5 h-5"></i></span><span class="flex-1"><b class="text-sm block">Transaction PIN</b><small class="block text-xs text-slate-400 mt-1">Set or change your transaction PIN</small></span><i data-lucide="chevron-right" class="text-slate-400 w-4 h-4"></i></a>
        </div>
    </aside>
</div>
@endsection
