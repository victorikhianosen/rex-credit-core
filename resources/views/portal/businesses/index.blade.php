@extends('portal.layouts.app')
@section('title', 'Businesses')

@section('content')
@php
    $accentCycle = [
        ['bg' => '#062967', 'tint' => '#e0eaff', 'badge-bg' => 'bg-blue-100', 'badge-text' => 'text-[#062967]', 'border' => 'border-[#062967]'],
        ['bg' => '#0754df', 'tint' => '#eff4ff', 'badge-bg' => 'bg-blue-50', 'badge-text' => 'text-blue-600', 'border' => 'border-blue-600'],
        ['bg' => '#a448ff', 'tint' => '#f0e3ff', 'badge-bg' => 'bg-purple-100', 'badge-text' => 'text-purple-600', 'border' => 'border-purple-500'],
        ['bg' => '#12b76a', 'tint' => '#eafbf2', 'badge-bg' => 'bg-green-50', 'badge-text' => 'text-green-600', 'border' => 'border-green-500'],
        ['bg' => '#c44a00', 'tint' => '#ffe8dc', 'badge-bg' => 'bg-orange-100', 'badge-text' => 'text-orange-700', 'border' => 'border-orange-600'],
    ];
    $totalBalance = collect($wallets)->filter()->sum(fn ($w) => (float) $w->ledger_balance);
    $typeRoutes = collect($types)->mapWithKeys(fn ($type) => [$type => route('portal.businesses.create.type', ['type' => Str::slug($type)])]);
    $pickerOrder = ['Cooperative', 'Business Name', 'Not Registered', 'Limited Liability'];
    $orderedTypes = collect($pickerOrder)->filter(fn ($t) => in_array($t, $types, true))->values();
@endphp

<div
    x-data="{
        showPicker: false,
        selected: '',
        routes: @js($typeRoutes),
        proceed() { if (this.selected && this.routes[this.selected]) window.location.href = this.routes[this.selected]; },
    }"
>
<div class="flex justify-between items-start mb-8">
    <div>
        <h1 class="text-[22px] font-bold text-[#4a5874]">Businesses</h1>
        <p class="text-xs text-[#60799f] mt-1">Manage your registered businesses</p>
    </div>
    @if ($canAdd)
        <button type="button" @click="showPicker = true" class="btn-primary flex items-center gap-2">
            <i data-lucide="plus" class="w-4 h-4"></i>Add Business
        </button>
    @endif
</div>

<template x-teleport="body">
    <div x-show="showPicker" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg max-h-[90vh] overflow-y-auto">
            <div class="flex items-start justify-between p-6 border-b">
                <div>
                    <h2 class="text-xl font-bold text-[#062967]">Select Business Type</h2>
                    <p class="text-sm text-gray-500 mt-1">Update your account to access more features</p>
                </div>
                <button type="button" class="text-gray-400 hover:text-gray-600" @click="showPicker = false">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <div class="p-6 space-y-3">
                @foreach ($orderedTypes as $type)
                    <label class="flex items-center justify-between gap-3 rounded-xl border px-4 py-3.5 cursor-pointer"
                           :class="selected === @js($type) ? 'border-[#062967] bg-[#eef2fb]' : 'border-gray-200 hover:bg-gray-50'">
                        <span>
                            <span class="block font-semibold text-[#062967]">{{ $type }}</span>
                            <span class="block text-xs text-gray-500 mt-0.5">{{ implode(', ', $requirementsByType[$type] ?? []) ?: 'No extra documents required' }}</span>
                        </span>
                        <input type="radio" name="business_type_pick" value="{{ $type }}" x-model="selected" class="shrink-0 w-4 h-4">
                    </label>
                @endforeach
            </div>

            <div class="p-6 pt-0">
                <button type="button" class="w-full rounded-xl px-4 py-3 text-sm font-semibold text-white"
                        :class="selected ? 'bg-[#062967] hover:bg-[#0a3988]' : 'bg-gray-300 cursor-not-allowed'"
                        :disabled="! selected" @click="proceed()">Continue</button>
            </div>
        </div>
    </div>
</template>

<div class="rounded-[22px] bg-gradient-to-r from-[#062967] via-[#0646b4] to-[#0759dc] text-white px-6 py-7 mb-8 flex justify-between items-center shadow-lg">
    <div>
        <p class="text-xs tracking-widest text-blue-100">TOTAL PORTFOLIO BALANCE</p>
        <div class="text-[30px] font-extrabold mt-2">₦{{ number_format($totalBalance, 2) }}</div>
        <p class="text-xs text-blue-100 mt-2">Across <b>{{ $businesses->count() }}</b> {{ Str::plural('business', $businesses->count()) }}</p>
    </div>
    <div class="w-24 h-20 bg-white/15 rounded-2xl flex flex-col items-center justify-center">
        <b class="text-2xl">{{ $businesses->count() }}</b>
        <span class="text-[11px] mt-1">Businesses</span>
    </div>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
    @foreach ($drafts as $draft)
        <div class="rounded-[22px] p-6 text-white shadow-lg" style="background:linear-gradient(135deg,#1a1f8f,#2a2fb8)">
            <h3 class="font-bold text-lg">{{ $draft->business_name ?: 'Untitled business' }}</h3>
            <p class="text-[11px] tracking-widest text-blue-200 mt-1">— · SETUP INCOMPLETE</p>
            <p class="font-bold mt-6">No account yet</p>
            <p class="text-xs text-blue-100 mt-1">This application was never completed, so no account was opened.</p>
            <a href="{{ route('portal.businesses.onboarding.continue', $draftSlugs[$draft->id]) }}"
               class="block text-center w-full rounded-lg py-3 mt-6 text-sm font-bold bg-white text-[#1a1f8f]">Continue setup</a>
        </div>
    @endforeach
    @forelse ($businesses as $i => $business)
        @php
            $accent = $accentCycle[$i % count($accentCycle)];
            $wallet = $wallets[$business->id] ?? null;
            $initial = Str::upper(Str::substr($business->business_name ?: '?', 0, 1));
        @endphp
        <div class="business-card" style="--accent:{{ $accent['bg'] }};--tint:{{ $accent['tint'] }}">
            <div class="accent" style="background:{{ $accent['bg'] }}"></div>
            <div class="p-5">
                <div class="flex justify-between">
                    <div class="w-12 h-12 rounded-xl text-white flex items-center justify-center text-xl font-bold" style="background:{{ $accent['bg'] }}">{{ $initial }}</div>
                    <span class="{{ $accent['badge-bg'] }} {{ $accent['badge-text'] }} text-[10px] rounded-full px-3 py-1 h-fit">● Active</span>
                </div>
                <h3 class="font-bold text-[#4a5874] mt-4">{{ $business->business_name }}</h3>
                <div class="rounded-xl p-3 mt-4" style="background:{{ $accent['tint'] }}">
                    <p class="text-[10px] {{ $accent['badge-text'] }}">AVAILABLE BALANCE</p>
                    <b class="text-xl {{ $accent['badge-text'] }}">₦{{ number_format((float) ($wallet->ledger_balance ?? 0), 2) }}</b>
                </div>
                <div class="flex justify-between text-[11px] text-[#60799f] mt-4"><span>Account No.</span><b class="text-[#4a5874]">{{ $wallet->account_number ?? 'Pending' }}</b></div>
                <div class="flex justify-between text-[11px] text-[#60799f] mt-2"><span>Account Name</span><b class="text-[#4a5874]">{{ $wallet->account_name ?? $business->business_name }}</b></div>
                <a href="{{ route('portal.businesses.show', $business->id) }}" class="view-business block text-center w-full rounded-lg py-2.5 mt-5 text-xs font-bold">View Business&nbsp; →</a>
            </div>
        </div>
    @empty
        @if ($drafts->isEmpty())
            <p class="text-sm text-gray-500 py-2 col-span-full">You have not added a business yet.</p>
        @endif
    @endforelse

</div>
</div>

<style>
    .business-card { border:1px solid #e8edf5; border-radius:22px; overflow:hidden; box-shadow:0 1px 2px #0b2b6010; background:white; }
    .business-card .accent { height:6px; }
    .business-card { transition: transform .2s ease, box-shadow .2s ease; }
    .business-card:hover { transform: translateY(-6px); box-shadow: 0 14px 30px #0b2b6022; }
    .view-business { border:1px solid var(--accent); background:var(--tint); color:var(--accent); transition: background .2s ease, color .2s ease; }
    .business-card:hover .view-business { background:var(--accent); color:#fff; }
</style>
@endsection
