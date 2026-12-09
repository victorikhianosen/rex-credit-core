@extends('portal.layouts.app')
@section('title', 'Loans')

@php
    $badge = fn ($s) => match (strtolower((string) $s)) {
        'open' => 'bg-green-50 text-green-700',
        'fully paid', 'closed' => 'bg-gray-100 text-gray-600',
        'due today' => 'bg-yellow-50 text-yellow-700',
        'missed repayment', 'arrears', 'past maturity', 'defaulted' => 'bg-red-50 text-red-700',
        'not taken up', 'denied' => 'bg-orange-50 text-orange-700',
        default => 'bg-gray-100 text-gray-600',
    };
    $dot = fn ($s) => match (strtolower((string) $s)) {
        'open' => 'bg-green-500',
        'fully paid', 'closed' => 'bg-gray-400',
        'due today' => 'bg-yellow-500',
        'missed repayment', 'arrears', 'past maturity', 'defaulted' => 'bg-red-500',
        'not taken up', 'denied' => 'bg-orange-500',
        default => 'bg-gray-400',
    };
    $types = \App\Services\Portal\BusinessLoanService::TYPES;
    $totalAmount = $loans->sum(fn ($l) => (float) $l->loan_amount);
    $totalPaid = $loans->sum(fn ($l) => (float) $l->paid_repayments());
    $monthlyRate = fn ($l) => match (strtolower((string) $l->loan_interest_period)) {
        'years', 'year' => (float) $l->loan_interest_rate / 12,
        'weeks', 'week' => (float) $l->loan_interest_rate * 4,
        'days', 'day' => (float) $l->loan_interest_rate * 30,
        default => (float) $l->loan_interest_rate,
    };
@endphp

@section('content')
<div class="flex justify-between items-start mb-7">
    <div>
        <h1 class="text-[28px] font-bold">Loans</h1>
        <p class="text-sm text-[#60708c] mt-1">Apply, track, and manage all your business loan types in one place.</p>
    </div>
    <div class="relative" x-data="{ applyMenu: false }" @click.outside="applyMenu = false">
        <button type="button" @click="applyMenu = !applyMenu" class="btn-primary flex items-center gap-2">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>Apply Now
            <i data-lucide="chevron-down" class="w-3 h-3 ml-1"></i>
        </button>
        <div x-show="applyMenu" x-cloak x-transition
             class="absolute right-0 mt-2 w-80 bg-white rounded-2xl shadow-2xl border border-slate-100 p-2 z-30">
            @foreach ($types as $key => $label)
                <a href="{{ route('portal.applications.section', [$key, 'one'], ['new' => 1]) }}"
                   class="block w-full text-left px-4 py-3.5 rounded-xl hover:bg-slate-50 transition">
                    <div class="font-semibold text-sm text-[#062967]">{{ $label }}</div>
                </a>
            @endforeach
        </div>
    </div>
</div>

<div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mb-8">
    <div class="bg-[#f2f5ff] rounded-xl p-5">
        <p class="text-xs text-[#4d5b75]">Total Loan Amount</p>
        <b class="text-2xl mt-2 block">₦{{ number_format($totalAmount, 2) }}</b>
    </div>
    <div class="bg-[#eaf8ef] rounded-xl p-5">
        <p class="text-xs text-[#4d5b75]">Total Repayments</p>
        <b class="text-2xl mt-2 block">₦{{ number_format($totalPaid, 2) }}</b>
    </div>
    <div class="bg-[#f0f5ff] rounded-xl p-5">
        <p class="text-xs text-[#4d5b75]">No. of Loans</p>
        <b class="text-2xl mt-2 block">{{ $loans->count() }}</b>
    </div>
</div>

<div class="soft-card" x-data="{ statusFilter: '', filterMenu: false }" @click.outside="filterMenu = false">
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
                    @foreach (['Open', 'Due Today', 'Missed Repayment', 'Arrears', 'Past Maturity', 'Fully Paid'] as $label)
                        <button type="button" @click="statusFilter = '{{ $label }}'; filterMenu = false"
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

    <div class="grid grid-cols-8 bg-[#f7f8fa] px-6 py-4 text-[11px] font-extrabold text-slate-600">
        <span>#ID</span><span>PRINCIPAL AMOUNT</span><span>TENOR</span><span>INTEREST RATE (MONTHLY)</span><span>PAID AMOUNT</span><span>STATUS</span><span>SUBMITTED ON</span><span>ACTION</span>
    </div>
    @forelse ($loans as $loan)
        <div x-show="statusFilter === '' || statusFilter === '{{ $loan->loan_status_name }}'"
             class="grid grid-cols-8 px-6 py-4 text-sm border-t border-slate-100 items-center">
            <span>#{{ $loan->id }}</span>
            <span class="font-medium">₦{{ number_format((float) $loan->loan_amount, 2) }}</span>
            <span>{{ $loan->loan_duration }} {{ \Illuminate\Support\Str::plural('month', $loan->loan_duration) }}</span>
            <span>{{ number_format($monthlyRate($loan), 2) }}</span>
            <span>₦{{ number_format((float) $loan->paid_repayments(), 2) }}</span>
            <span>
                <span class="inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1 rounded-full {{ $badge($loan->loan_status_name) }}">
                    <span class="w-1.5 h-1.5 rounded-full {{ $dot($loan->loan_status_name) }}"></span>
                    {{ $loan->loan_status_name ?: '—' }}
                </span>
            </span>
            <span>{{ $loan->created_at?->format('j M Y') }}</span>
            <span x-data="{ open: false, up: false }" class="relative" @click.outside="open = false">
                <button @click="up = $el.getBoundingClientRect().bottom > window.innerHeight - 120; open = !open"
                        class="p-1.5 rounded-lg hover:bg-slate-100 transition">
                    <i data-lucide="more-vertical" class="w-4 h-4 text-slate-500"></i>
                </button>
                <div x-show="open" x-cloak x-transition
                     :class="up ? 'bottom-full mb-1' : 'top-full mt-1'"
                     class="absolute right-0 w-48 bg-white rounded-xl shadow-lg border border-slate-100 py-1 z-50">
                    <a href="{{ route('portal.loans.show', $loan->id) }}"
                       class="block px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50 transition">View Loan</a>
                </div>
            </span>
        </div>
    @empty
        <div class="h-[290px] flex flex-col items-center justify-center text-center">
            <svg width="80" height="80" viewBox="0 0 80 80" fill="none" class="mb-4 opacity-40"><rect x="12" y="8" width="44" height="56" rx="4" fill="#b0c4f0"/><rect x="18" y="20" width="28" height="4" rx="2" fill="#7fa8e8"/><rect x="18" y="30" width="20" height="4" rx="2" fill="#7fa8e8"/><rect x="18" y="40" width="24" height="4" rx="2" fill="#7fa8e8"/><rect x="44" y="44" width="22" height="22" rx="4" fill="#4a90e2"/><path d="M55 50 L55 60 M50 55 L60 55" stroke="white" stroke-width="2.5" stroke-linecap="round"/></svg>
            <b class="text-sm">You have no loans yet.</b>
            <p class="text-sm text-slate-500 mt-1">Approved applications will show up here once disbursed. Applications still under review are under <a class="text-[#5b89e5] hover:underline" href="{{ route('portal.applications.index') }}">Applications</a>.</p>
        </div>
    @endforelse
</div>
@endsection
