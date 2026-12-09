@extends('portal.layouts.base')

@section('body')
@php
    $navItems = collect([
        ['route' => 'portal.dashboard', 'label' => 'My Dashboard', 'icon' => 'layout-dashboard'],
        ['route' => 'portal.businesses.index', 'label' => 'Businesses', 'icon' => 'building-2'],
        ['route' => 'portal.applications.index', 'label' => 'Loan Applications', 'icon' => 'briefcase-business'],
        ['route' => 'portal.loans.index', 'label' => 'Active Loans', 'icon' => 'briefcase-business'],
    ])->filter(fn ($item) => \Illuminate\Support\Facades\Route::has($item['route']))->values();

    $borrower = auth()->user();
    $personalAccount = \App\Models\Savings::where('borrower_id', $borrower->id)->whereNull('business_id')->first();
    $businesses = \App\Models\BusinessApplication::where('borrower_id', $borrower->id)->where('status', '!=', 'draft')->latest('id')->get();
    $allAccounts = \App\Models\Savings::where('borrower_id', $borrower->id)->with('business')->get();

    // The header's "Account No" badge and the business switcher's label both follow whichever
    // account is actually being viewed right now, not always the personal one — previously the
    // badge was hardcoded to $personalAccount and the switcher button always showed the first
    // business, so switching businesses never visibly changed anything in the header.
    // On the business-show page itself the URL's {id} is the source of truth; everywhere else
    // (dashboard, loans, applications...) it's whatever was last picked from the switcher, kept
    // in session so picking a business doesn't navigate the borrower away from their page.
    $viewingBusinessId = request()->routeIs('portal.businesses.show')
        ? request()->route('id')
        : session('portal.viewing_business_id');
    $viewingBusiness = $viewingBusinessId ? $businesses->firstWhere('id', (int) $viewingBusinessId) : null;
    $viewingAccount = $viewingBusiness
        ? $allAccounts->firstWhere('business_id', $viewingBusiness->id)
        : $personalAccount;
@endphp
<div x-data="{ open: false, switcher: false, userMenu: false }" class="portal-shell flex h-screen overflow-hidden bg-white text-slate-900">
    {{-- Sidebar --}}
    <aside class="sidebar h-full shrink-0 overflow-y-auto bg-[#f1f4ff] border-r border-[#cfd7e8] flex-col hidden md:flex" style="width:250px">
        <div class="h-[76px] px-6 flex items-center border-b border-[#cfd7e8]">
            <a href="{{ route('portal.dashboard') }}" class="leading-none select-none">
                <img src="{{ asset('site/images/logo-business.svg') }}" alt="Rex Business" style="height:44px;width:auto">
            </a>
        </div>
        <div class="px-6 pt-6 pb-3 text-[13px] text-[#969ba5]">Main Menu</div>
        <nav class="px-4 space-y-3 flex-1">
            @foreach ($navItems as $item)
                @php
                    $prefix = \Illuminate\Support\Str::beforeLast($item['route'], '.');
                    $active = $prefix !== 'portal'
                        ? request()->routeIs($prefix . '.*')
                        : request()->routeIs($item['route']);
                @endphp
                <a href="{{ route($item['route']) }}"
                   class="nav-item w-full {{ $active ? 'active' : '' }}">
                    <i data-lucide="{{ $item['icon'] }}" class="w-5 h-5"></i>
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>
        </nav>

        <div class="h-[65px] border-t border-[#cfd7e8] px-5 flex items-center gap-3 text-[#4b5b78] text-[13px]">
            <i data-lucide="shield-check" class="w-5 h-5"></i><span>HELP CENTER</span>
        </div>
    </aside>

    <div class="main-area h-full min-h-0 flex-1 min-w-0 flex flex-col">
        {{-- Topbar --}}
        <header class="h-[76px] border-b border-[#d7deeb] flex items-center justify-end gap-4 px-6 sticky top-0 bg-white z-20">
            <button class="md:hidden mr-auto" @click="open = !open" aria-label="Menu">☰</button>

            @if ($viewingAccount)
                <div x-data="{ copied: false }"
                     @click="navigator.clipboard.writeText('{{ $viewingAccount->account_number }}').then(() => { copied = true; setTimeout(() => copied = false, 2000) })"
                     class="border-2 border-[#d6dced] rounded-lg px-4 py-2 text-[12px] font-bold text-[#062967] items-center gap-3 hidden sm:flex cursor-pointer select-none"
                     title="Click to copy">
                    <i data-lucide="landmark" class="w-4 h-4"></i>Account No: {{ $viewingAccount->account_number }}
                    <i x-show="!copied" data-lucide="copy" class="w-3 h-3 text-slate-400"></i>
                    <i x-show="copied" data-lucide="check" class="w-3 h-3 text-green-500" x-cloak></i>
                </div>
            @endif

            @if ($businesses->isNotEmpty())
                <div class="relative" @click.outside="switcher = false">
                    <button @click="switcher = !switcher" class="border-2 border-[#d6dced] rounded-lg px-4 py-2 text-[12px] font-semibold text-[#475673] flex items-center gap-2">
                        <i data-lucide="building" class="w-4 h-4"></i>{{ $viewingBusiness->business_name ?? trim($borrower->first_name . ' ' . $borrower->last_name) }}
                        <i data-lucide="chevron-down" class="w-3 h-3"></i>
                    </button>
                    <div x-show="switcher" x-cloak x-transition class="absolute right-0 mt-2 w-56 bg-white rounded-xl border border-slate-100 shadow-xl p-2 z-30">
                        <a href="{{ route('portal.switch-business') }}" class="block p-3 text-sm font-medium hover:bg-slate-50 rounded-lg {{ ! $viewingBusiness ? 'bg-slate-50' : '' }}">{{ trim($borrower->first_name . ' ' . $borrower->last_name) }}</a>
                        @foreach ($businesses as $business)
                            <a href="{{ route('portal.switch-business', $business->id) }}" class="block p-3 text-sm font-medium hover:bg-slate-50 rounded-lg {{ $viewingBusiness?->id === $business->id ? 'bg-slate-50' : '' }}">{{ $business->business_name }}</a>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="relative">
                <button @click="userMenu = !userMenu" class="bg-[#d8ddef] rounded-lg px-4 py-2.5 flex items-center gap-2 text-sm font-bold">
                    <span class="w-5 h-5 rounded-full bg-[#8b8ce8] text-white flex items-center justify-center text-xs">{{ Str::upper(Str::substr($borrower->first_name, 0, 1)) }}</span>
                    {{ $borrower->first_name }}
                    <i data-lucide="chevron-down" class="w-3 h-3"></i>
                </button>
                <div x-show="userMenu" x-cloak x-transition @click.outside="userMenu = false" class="absolute right-0 top-12 w-48 bg-white rounded-xl shadow-xl border border-slate-100 p-2 z-30">
                    <a href="{{ route('portal.profile') }}" class="w-full text-left p-3 text-sm text-gray-700 hover:bg-slate-50 rounded-lg flex items-center">
                        <i data-lucide="user-round" class="w-4 h-4 mr-2"></i>Profile
                    </a>
                    <form method="POST" action="{{ route('portal.logout') }}">
                        @csrf
                        <button class="w-full text-left p-3 text-sm text-red-500 hover:bg-slate-50 rounded-lg flex items-center">
                            <i data-lucide="log-out" class="w-4 h-4 mr-2"></i>Logout
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <nav x-show="open" x-cloak class="md:hidden px-4 pb-3 grid gap-1 text-sm border-t border-gray-100 pt-3">
            @foreach ($navItems as $item)
                <a href="{{ route($item['route']) }}" class="px-3 py-2 rounded-md text-gray-700 hover:bg-gray-50">{{ $item['label'] }}</a>
            @endforeach
        </nav>

        <main class="@yield('main_class', 'page-shell min-h-0 overflow-y-auto px-8 py-8 flex-1')">
            @yield('content')
        </main>

        <footer class="@yield('footer_class', 'h-[65px] border-t border-[#d7deeb] flex items-center justify-center px-4 text-center text-[11px] text-[#596985] bg-white shrink-0 mt-auto')">
            <span>Rex Business is a product of RexCredit Limited <strong>(RC 1640088)</strong>. Banking services are provided by our affiliate, Rex Microfinance Bank <strong>(RC 1640088)</strong>.</span>
        </footer>
    </div>
</div>

<style>
    .nav-item { display:flex; align-items:center; gap:12px; padding:11px 13px; border-radius:8px; color:#858b96; font-size:14px; font-weight:500; transition:.18s; }
    .nav-item:hover { background:#e7ebf7; color:#062b68; }
    .nav-item.active { background:#d6dced; color:#062b68; }
    .nav-item.active svg { color:#062b68; }
    .soft-card { border:1px solid #e5eaf2; border-radius:13px; background:#fff; }
    .btn-primary { background:#062967; color:#fff; border-radius:10px; padding:12px 19px; font-size:14px; font-weight:600; }
    .btn-primary:hover { background:#0a3988; }
    .tab { border:1px solid #dce3ed; border-radius:9px; padding:8px 14px; font-size:13px; color:#28344a; background:#fff; }
    .tab.active { background:#101f40; color:white; border-color:#101f40; }
</style>

@if (session('status') || ($errors->any() && ! ($hideErrors ?? false)))
    <div class="fixed top-4 right-4 z-50 w-full max-w-sm space-y-3">
        @if (session('status'))
            <div
                x-data="{ show: false }"
                x-init="show = true; setTimeout(() => show = false, 5000)"
                x-show="show"
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-x-8"
                x-transition:enter-end="opacity-100 translate-x-0"
                x-transition:leave="transition ease-in duration-300"
                x-transition:leave-start="opacity-100 translate-x-0"
                x-transition:leave-end="opacity-0 translate-x-8"
                class="rounded-lg bg-green-50 border border-green-200 text-green-800 text-sm px-4 py-3 shadow-lg flex items-start justify-between gap-3"
            >
                <span>{{ session('status') }}</span>
                <button @click="show = false" class="text-green-700/60 hover:text-green-800">&times;</button>
            </div>
        @endif
        @if ($errors->any() && ! ($hideErrors ?? false))
            <div
                x-data="{ show: false }"
                x-init="show = true; setTimeout(() => show = false, 5000)"
                x-show="show"
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-x-8"
                x-transition:enter-end="opacity-100 translate-x-0"
                x-transition:leave="transition ease-in duration-300"
                x-transition:leave-start="opacity-100 translate-x-0"
                x-transition:leave-end="opacity-0 translate-x-8"
                class="rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3 shadow-lg flex items-start justify-between gap-3"
            >
                <div>
                    @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                </div>
                <button @click="show = false" class="text-red-700/60 hover:text-red-800">&times;</button>
            </div>
        @endif
    </div>
@endif
@endsection
