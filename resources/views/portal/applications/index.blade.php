@extends('portal.layouts.app')
@section('title', 'Loan Applications')

@php
    $badge = fn ($s) => match ($s) {
        'draft' => 'bg-gray-100 text-gray-600', 'pending', 'in_progress' => 'bg-yellow-50 text-yellow-700',
        'update_required' => 'bg-orange-50 text-orange-700', 'approved' => 'bg-green-50 text-green-700',
        'rejected', 'cancelled' => 'bg-red-50 text-red-700', default => 'bg-gray-100 text-gray-600',
    };
    $dot = fn ($s) => match ($s) {
        'draft' => 'bg-gray-400', 'pending', 'in_progress' => 'bg-yellow-500',
        'update_required' => 'bg-orange-500', 'approved' => 'bg-green-500',
        'rejected', 'cancelled' => 'bg-red-500', default => 'bg-gray-400',
    };
    $totalAmount = $applications->sum(fn ($a) => (float) $a->loan_amount);
    $totalRepayments = $applications->sum(fn ($a) => (float) ($a->amount_repaid ?? 0));
    $byType = $applications->groupBy('loan_type');
    $borrower = auth()->user();
    $savings = \App\Models\Savings::where('borrower_id', $borrower->id)->whereNull('business_id')->first();
    $balance = $savings ? (float) $savings->available_balance : 0;
    $minBalance = (float) config('loans.min_start_balance', 5000);
    $accountNumber = $savings?->account_number ?? '—';
@endphp

@section('content')
<div
    x-data="{
        applyMenu: false,
        balanceModal: false,
        balanceOk: {{ $balance >= $minBalance ? 'true' : 'false' }},
        targetHref: '',
        checkBalance(href) {
            this.targetHref = href;
            this.applyMenu = false;
            this.balanceModal = true;
        },
        goApply() { window.location.href = this.targetHref; },
    }"
    @click.outside="applyMenu = false"
>

<div class="flex justify-between items-start mb-7">
    <div>
        <h1 class="text-[28px] font-bold">Loan Applications</h1>
        <p class="text-sm text-[#60708c] mt-1">Apply, track, and manage all your business loan types in one place.</p>
    </div>
    <div class="relative">
        <button type="button" @click="applyMenu = !applyMenu"
                class="btn-primary flex items-center gap-2">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>Apply Now
            <i data-lucide="chevron-down" class="w-3 h-3 ml-1"></i>
        </button>
        <div x-show="applyMenu" x-cloak x-transition
             class="absolute right-0 mt-2 w-80 bg-white rounded-2xl shadow-2xl border border-slate-100 p-2 z-30">
            @foreach ($types as $key => $label)
                @php
                    $desc = match ($key) {
                        'contract_financing' => 'For project execution or supplier payments e.g LPOs, POs, Import Finance etc.',
                        'invoice_discounting' => 'For cashing in pending receivables',
                        'working_capital' => 'For operational cash needs like payroll or stock restock',
                        default => '',
                    };
                @endphp
                <button type="button"
                        @click="checkBalance(@js(route('portal.applications.section', [$key, 'one'], ['new' => 1])))"
                        class="w-full text-left px-4 py-3.5 rounded-xl hover:bg-slate-50 transition">
                    <div class="font-semibold text-sm text-[#062967]">{{ $label }}</div>
                    @if ($desc)<div class="text-xs text-slate-500 mt-0.5">{{ $desc }}</div>@endif
                </button>
            @endforeach
        </div>
    </div>
</div>

{{-- Balance check modal --}}
<template x-teleport="body">
    <div x-show="balanceModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-8 text-center">
            <template x-if="!balanceOk">
                <div>
                    <div class="w-16 h-16 bg-red-50 rounded-full flex items-center justify-center mx-auto mb-5">
                        <i data-lucide="triangle-alert" class="w-8 h-8 text-red-400"></i>
                    </div>
                    <h2 class="text-xl font-bold mb-3">Sorry!</h2>
                    <p class="text-sm text-slate-600 mb-5">Your account must have at least <strong>₦{{ number_format($minBalance) }}</strong> before you can apply for a loan. Please fund your account.</p>
                    <div class="border border-slate-200 rounded-xl px-6 py-4 mb-6 text-center">
                        <p class="text-xs text-slate-500 mb-1">Your Account Number</p>
                        <p class="text-xl font-bold tracking-widest">{{ $accountNumber }}</p>
                    </div>
                    <button @click="balanceModal = false" class="w-full btn-primary">Try Again</button>
                </div>
            </template>
            <template x-if="balanceOk">
                <div>
                    <div class="w-16 h-16 bg-green-50 rounded-full flex items-center justify-center mx-auto mb-5">
                        <i data-lucide="check" class="w-8 h-8 text-green-500"></i>
                    </div>
                    <h2 class="text-xl font-bold mb-3">Congratulations!</h2>
                    <p class="text-sm text-slate-600 mb-6">Your account meets the minimum funding requirement. You can proceed with your loan application.</p>
                    <button @click="goApply()" class="w-full btn-primary">Continue</button>
                </div>
            </template>
        </div>
    </div>
</template>

<div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mb-8">
    <div class="bg-[#f2f5ff] rounded-xl p-5">
        <p class="text-xs text-[#4d5b75]">Total Loan Amount</p>
        <b class="text-2xl mt-2 block">₦{{ number_format($totalAmount, 2) }}</b>
    </div>
    <div class="bg-[#eaf8ef] rounded-xl p-5">
        <p class="text-xs text-[#4d5b75]">Total Repayments</p>
        <b class="text-2xl mt-2 block">₦{{ number_format($totalRepayments, 2) }}</b>
    </div>
    <div class="bg-[#f0f5ff] rounded-xl p-5">
        <p class="text-xs text-[#4d5b75]">No. of Loans</p>
        <b class="text-2xl mt-2 block">{{ $applications->count() }}</b>
    </div>
</div>

<div class="soft-card" x-data="{ tab: '{{ array_key_first($types) }}', statusFilter: '', filterMenu: false }" @click.outside="filterMenu = false">
    <div class="p-5 flex justify-between items-center border-b border-slate-200 flex-wrap gap-3">
        <h2 class="text-lg font-bold">My Applications</h2>
        <div class="flex items-center gap-2">
            <div class="relative">
                <button type="button" @click="filterMenu = !filterMenu"
                        class="flex items-center gap-2 text-sm font-medium border border-slate-200 rounded-lg px-4 py-2 hover:bg-slate-50 transition">
                    Filter by
                    <i data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
                </button>
                <div x-show="filterMenu" x-cloak x-transition
                     class="absolute right-0 mt-2 w-44 bg-white rounded-xl shadow-lg border border-slate-100 py-1 z-30">
                    <button type="button" @click="statusFilter = ''; filterMenu = false"
                            class="w-full text-left px-4 py-2 text-sm hover:bg-slate-50 transition">All statuses</button>
                    @foreach (['draft' => 'Draft', 'pending' => 'Pending', 'update_required' => 'Update required', 'approved' => 'Approved', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled'] as $value => $label)
                        <button type="button" @click="statusFilter = '{{ $value }}'; filterMenu = false"
                                class="w-full text-left px-4 py-2 text-sm hover:bg-slate-50 transition">{{ $label }}</button>
                    @endforeach
                </div>
            </div>
            <button type="button" onclick="window.print()"
                    class="flex items-center gap-2 text-sm font-medium border border-slate-200 rounded-lg px-4 py-2 hover:bg-slate-50 transition">
                <i data-lucide="download" class="w-3.5 h-3.5"></i>
                Export PDF
            </button>
        </div>
    </div>

    <div class="p-4 flex gap-2 border-b border-slate-100 flex-wrap">
        @foreach ($types as $key => $label)
            <button type="button" @click="tab = '{{ $key }}'"
                    class="text-sm font-medium px-4 py-2 rounded-full border transition"
                    :class="tab === '{{ $key }}' ? 'bg-[#062967] text-white border-[#062967]' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'">{{ $label }}</button>
        @endforeach
    </div>

    @foreach ($types as $key => $label)
        @php $rows = $byType->get($key, collect()); @endphp
        <div x-show="tab === '{{ $key }}'" x-cloak>
            <div class="grid grid-cols-7 bg-[#f7f8fa] px-6 py-4 text-[11px] font-extrabold text-slate-600">
                <span>#ID</span><span>LOAN AMOUNT</span><span>TENOR</span><span>PURPOSE</span><span>STATUS</span><span>SUBMITTED ON</span><span>ACTION</span>
            </div>
            @forelse ($rows as $application)
                <div x-show="statusFilter === '' || statusFilter === '{{ $application->status }}'"
                     class="grid grid-cols-7 px-6 py-4 text-sm border-t border-slate-100 items-center">
                    <span>#{{ $application->id }}</span>
                    <span class="font-medium">₦{{ number_format((float) $application->loan_amount, 2) }}</span>
                    <span>{{ $application->tenor }} {{ Str::plural('month', $application->tenor) }}</span>
                    <span>{{ $application->purpose ?: '—' }}</span>
                    <span>
                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1 rounded-full {{ $badge($application->status) }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $dot($application->status) }}"></span>
                            {{ ucfirst(str_replace('_', ' ', $application->status)) }}
                        </span>
                    </span>
                    <span>{{ $application->created_at?->format('j M Y') }}</span>
                    <span x-data="{ open: false, up: false }" class="relative" @click.outside="open = false">
                        <button @click="up = $el.getBoundingClientRect().bottom > window.innerHeight - 120; open = !open"
                                class="p-1.5 rounded-lg hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4 text-slate-500"></i>
                        </button>
                        <div x-show="open" x-cloak x-transition
                             :class="up ? 'bottom-full mb-1' : 'top-full mt-1'"
                             class="absolute right-0 w-48 bg-white rounded-xl shadow-lg border border-slate-100 py-1 z-50">
                            @if ($application->status === 'draft')
                                <a href="{{ $continueUrls[$application->id] }}"
                                   class="block px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50 transition">Continue</a>
                            @else
                                <a href="{{ route('portal.applications.show', $application->id) }}"
                                   class="block px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50 transition">View Application</a>
                            @endif
                            @if (!in_array($application->status, ['approved', 'rejected', 'cancelled']))
                                <form method="POST" action="{{ route('portal.applications.cancel', $application->id) }}"
                                      onsubmit="return confirm('Cancel this application?')">
                                    @csrf
                                    <button type="submit"
                                            class="w-full text-left px-4 py-2.5 text-sm text-red-600 hover:bg-red-50 transition">Cancel Application</button>
                                </form>
                            @endif
                        </div>
                    </span>
                </div>
            @empty
                <div class="h-[290px] flex flex-col items-center justify-center text-center">
                    <svg width="80" height="80" viewBox="0 0 80 80" fill="none" class="mb-4 opacity-40"><rect x="12" y="8" width="44" height="56" rx="4" fill="#b0c4f0"/><rect x="18" y="20" width="28" height="4" rx="2" fill="#7fa8e8"/><rect x="18" y="30" width="20" height="4" rx="2" fill="#7fa8e8"/><rect x="18" y="40" width="24" height="4" rx="2" fill="#7fa8e8"/><rect x="44" y="44" width="22" height="22" rx="4" fill="#4a90e2"/><path d="M55 50 L55 60 M50 55 L60 55" stroke="white" stroke-width="2.5" stroke-linecap="round"/></svg>
                    <b class="text-sm">No Loan submitted yet.</b>
                    <p class="text-sm text-slate-500 mt-1">Upload a valid invoice from an approved buyer to receive funds in 48 hours.</p>
                </div>
            @endforelse

            @if ($rows->isNotEmpty())
                <div class="flex justify-between items-center px-6 py-4 border-t border-slate-100 text-sm text-slate-500">
                    <span>{{ $label }} — Page 1 of 1 &bull; {{ $rows->count() }} {{ Str::plural('item', $rows->count()) }}</span>
                    <div class="flex gap-2">
                        <button type="button" disabled class="px-4 py-2 rounded-lg border border-slate-200 text-slate-400 cursor-not-allowed">Previous</button>
                        <button type="button" disabled class="px-4 py-2 rounded-lg border border-slate-200 text-slate-400 cursor-not-allowed">Next</button>
                    </div>
                </div>
            @endif
        </div>
    @endforeach
</div>

</div>
@endsection
