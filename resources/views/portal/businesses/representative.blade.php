@extends('portal.layouts.app')
@section('title', 'Representative')
@section('main_class', 'business-page-shell flex-1 min-h-0 p-0')
@section('footer_class', 'hidden')

@php
    $name = trim(($representative?->first_name ?? '') . ' ' . ($representative?->middle_name ?? '') . ' ' . ($representative?->last_name ?? ''));
    $rows = [
        'First Name' => $representative?->first_name,
        'Middle Name' => $representative?->middle_name,
        'Last Name' => $representative?->last_name,
        'Date of Birth' => filled($representative?->dob) ? \Illuminate\Support\Carbon::parse($representative->dob)->format('d/m/Y') : null,
        'Email Address' => $representative?->email,
        'Phone Number' => $representative?->phone,
        'Residential Address' => $representative?->address,
        'Residential State' => $representative?->state,
        'Residential LGA' => $representative?->lga,
        'BVN' => $representative?->bvn,
        'NIN' => $representative?->nin,
        'Gender' => $representative?->gender,
        'Nationality' => $representative?->nationality,
    ];
    $settingsLinks = [
        ['href' => route('portal.businesses.show', $business->id), 'icon' => 'file-text', 'title' => 'Business Details', 'desc' => 'View your business information'],
        ['href' => route('portal.businesses.representative', $business->id), 'icon' => 'user-round-check', 'title' => 'Representative', 'desc' => 'Registered person details'],
        ['href' => route('portal.businesses.account.show', $business->id), 'icon' => 'landmark', 'title' => 'Business Account', 'desc' => 'Account number and balance'],
        ['href' => route('portal.businesses.document', $business->id), 'icon' => 'file-text', 'title' => 'Documents', 'desc' => 'View your business documents'],
    ];
    if ($directors->isNotEmpty()) {
        $settingsLinks[] = ['href' => route('portal.businesses.director', $business->id), 'icon' => 'users', 'title' => 'Business Directors', 'desc' => 'View your business directors'];
    }
@endphp

@section('content')
<style>
    .business-page-shell { overflow: hidden; }
    .representative-workspace { height: 100%; min-height: 0; }
    .representative-main-scroll, .representative-settings-scroll { min-height: 0; overflow-y: auto; scrollbar-width: thin; }
    .representative-main-scroll { padding: 34px 56px 56px; }
    .representative-settings-scroll { background: #f1f4ff; padding: 34px 32px; }
    @media (max-width: 1023px) {
        .business-page-shell { overflow: auto; }
        .representative-workspace { height: auto; }
        .representative-main-scroll, .representative-settings-scroll { overflow: visible; }
        .representative-main-scroll { padding: 28px 24px; }
    }
</style>
<div class="representative-workspace grid lg:grid-cols-[minmax(0,1fr)_390px]">
    <div class="representative-main-scroll">
        <a href="{{ route('portal.businesses.show', $business->id) }}" class="text-xs text-[#60799f] hover:underline">← Business Information</a>
        <div class="flex justify-between items-center mt-2">
            <div>
                <h1 class="text-[30px] font-bold">Business Representative</h1>
                <p class="text-sm text-[#8b9cb7] mt-1">View the person who registered this business</p>
            </div>
        </div>
        <div class="w-24 h-24 rounded-full bg-gradient-to-br from-[#b9c7ff] to-[#655bd7] mt-8 flex items-center justify-center text-4xl font-bold text-white shadow-inner">
            {{ Str::upper(Str::substr($name ?: '?', 0, 1)) }}
        </div>
        <div class="grid sm:grid-cols-2 gap-x-12 gap-y-7 mt-8">
            @foreach ($rows as $label => $value)
                <div>
                    <span class="block text-[#8a9ab5] text-[13px] mb-2">{{ $label }}</span>
                    <div class="text-[#172033] font-bold text-[15px] leading-6 break-words">{{ $value !== null && $value !== '' ? $value : 'N/A' }}</div>
                </div>
            @endforeach
        </div>
    </div>
    <aside class="representative-settings-scroll">
        <h2 class="text-xl font-bold">Profile Settings</h2>
        <p class="text-xs text-[#71809c] mt-1 mb-6">Manage your account information</p>
        <div class="space-y-3">
            @foreach ($settingsLinks as $link)
                <a href="{{ $link['href'] }}" class="soft-card w-full p-4 flex items-center gap-3 text-left">
                    <span class="bg-[#f0f3ff] p-3 rounded-lg text-[#062967]"><i data-lucide="{{ $link['icon'] }}" class="w-5 h-5"></i></span>
                    <span class="flex-1"><b class="text-sm block">{{ $link['title'] }}</b><small class="block text-xs text-slate-400 mt-1">{{ $link['desc'] }}</small></span>
                    <i data-lucide="chevron-right" class="text-slate-400 w-4 h-4"></i>
                </a>
            @endforeach
        </div>
    </aside>
</div>
@endsection
