@extends('portal.layouts.app')
@section('title', $business->business_name)
@section('main_class', 'business-page-shell flex-1 min-h-0 p-0')
@section('footer_class', 'hidden')

@php
    $section = request('section', request()->routeIs('portal.businesses.document') ? 'documents' : (request()->routeIs('portal.businesses.director') ? 'directors' : (request()->routeIs('portal.businesses.account.show') ? 'account' : 'details')));
    $hasDirectors = $directors->isNotEmpty();
    $infoRows = [
        'Business Name' => $business->business_name,
        'Registered By' => trim(($business->borrower?->first_name ?? '') . ' ' . ($business->borrower?->last_name ?? '')),
        'Phone Number' => $business->business_phone,
        'Business Registration Number' => $business->cac_regno,
        'Business Type' => $business->business_type,
        'Industry' => $business->industry,
        'Business Address' => $business->business_address,
        'Business State' => $business->state,
        'No. of Years at Office Location' => $business->years_at_office_location,
        'Business LGA' => $business->lga,
        'City' => $business->city,
        'Nature of Business' => $business->nature_of_business,
        'Years in Business' => $business->years_in_business,
        'Tax ID' => $business->tax_id,
        'Website' => $business->website,
        'Date of Incorporation' => optional($business->date_of_incorporation)->format('d/m/Y'),
    ];
    $settingsLinks = [
        ['section' => 'details', 'icon' => 'file-text', 'title' => 'Business Details', 'desc' => 'View your business information'],
        ['href' => route('portal.businesses.representative', $business->id), 'icon' => 'user-round-check', 'title' => 'Representative', 'desc' => 'View the person who registered this business'],
        ['section' => 'account', 'icon' => 'landmark', 'title' => 'Business Account', 'desc' => 'Account number and balance'],
        ['href' => route('portal.businesses.document', $business->id), 'section' => 'documents', 'icon' => 'file-text', 'title' => 'Documents', 'desc' => 'View your business documents'],
    ];
    if ($hasDirectors) {
        $settingsLinks[] = ['href' => route('portal.businesses.director', $business->id), 'section' => 'directors', 'icon' => 'users', 'title' => 'Business Directors', 'desc' => 'View your business directors'];
    }
    $documentRows = $documents->mapWithKeys(function ($doc) use ($documentTypes) {
        return [$doc->document_type => $documentTypes[$doc->document_type] ?? ucwords(str_replace('_', ' ', $doc->document_type))];
    });
@endphp

@section('content')
<style>
    .business-page-shell { overflow: hidden; }
    .business-workspace { height: 100%; min-height: 0; }
    .business-main-scroll, .business-settings-scroll { min-height: 0; overflow-y: auto; scrollbar-width: thin; }
    .business-main-scroll { padding: 34px 56px 56px; }
    .business-settings-scroll { background: #f1f4ff; padding: 34px 32px; }
    @media (max-width: 1023px) {
        .business-page-shell { overflow: auto; }
        .business-workspace { height: auto; }
        .business-main-scroll, .business-settings-scroll { overflow: visible; }
        .business-main-scroll { padding: 28px 24px; }
    }
</style>

<div class="business-workspace grid lg:grid-cols-[minmax(0,1fr)_390px]">
    <section class="business-main-scroll">
        <a href="{{ route('portal.businesses.index') }}" class="text-sm text-[#60799f] hover:underline">← Businesses</a>

        @if ($section === 'details')
            <div class="flex justify-between items-center mt-5">
                <div><h1 class="text-[30px] font-bold">Business Information</h1><p class="text-sm text-[#8b9cb7] mt-1">View and manage this business's information</p></div>
            </div>
            <div class="w-24 h-24 rounded-full bg-gradient-to-br from-[#b9c7ff] to-[#655bd7] mt-8 flex items-center justify-center text-4xl font-bold text-white shadow-inner">{{ Str::upper(Str::substr($business->business_name ?: '?', 0, 1)) }}</div>
            <div class="grid sm:grid-cols-2 gap-x-12 gap-y-8 mt-8">
                @foreach ($infoRows as $label => $value)<div><span class="block text-[#8a9ab5] text-[13px] mb-2">{{ $label }}</span><div class="text-[#172033] font-bold text-[15px] leading-6 break-words">{{ $value !== null && $value !== '' ? $value : '—' }}</div></div>@endforeach
            </div>
        @elseif ($section === 'documents')
            <h1 class="text-[30px] font-bold mt-5">Business Documents</h1><p class="text-sm text-[#8b9cb7] mt-1 mb-8">Documents submitted for {{ $business->business_name }}</p>
            <div class="card space-y-5">
                @forelse ($documentRows as $type => $label)
                    @php
                        $doc = $documents[$type] ?? null;
                        $fileService = app(\App\Services\FileUploadService::class);
                        $docUrl = $doc ? $fileService->displayUrl($doc->file_path) : null;
                        $mimeType = $doc ? $fileService->mimeType($doc->file_path) : null;
                        $isImage = $doc && (($mimeType && str_starts_with($mimeType, 'image/')) || preg_match('/\.(jpe?g|png|gif|webp)$/i', (string) $doc->file_path));
                    @endphp
                    <div class="border border-[#e1e6f0] rounded-2xl p-5 min-h-[142px] flex items-center gap-5 bg-white">
                        @if ($doc)
                            <a href="{{ $docUrl }}" target="_blank" rel="noopener" class="w-24 h-24 shrink-0 rounded-xl border border-[#dbe3f1] bg-[#f5f7fc] flex items-center justify-center overflow-hidden" aria-label="View {{ $label }}">
                                @if ($isImage)
                                    <img src="{{ $docUrl }}" alt="{{ $label }}" class="w-full h-full object-cover">
                                @else
                                    <i data-lucide="file-text" class="w-10 h-10 text-[#7993c4]"></i>
                                @endif
                            </a>
                            <div class="min-w-0">
                                <div class="text-lg font-semibold text-[#002766]">{{ $label }}</div>
                                <a href="{{ $docUrl }}" target="_blank" rel="noopener" class="text-sm text-[#5b89e5] hover:underline">Click image to view</a>
                                <div class="text-sm text-gray-400 mt-2">Status: {{ ucfirst($doc->status) }}</div>
                            </div>
                        @else
                            <div class="w-24 h-24 shrink-0 rounded-xl border border-[#dbe3f1] bg-[#f5f7fc] flex items-center justify-center"><i data-lucide="image" class="w-10 h-10 text-[#9db1d5]"></i></div>
                            <div><div class="text-lg font-semibold text-[#002766]">{{ $label }}</div><div class="text-sm text-gray-400 mt-1">No document submitted</div></div>
                        @endif
                    </div>
                @empty<p class="text-sm text-gray-500">No documents have been submitted for this business.</p>@endforelse
            </div>
        @elseif ($section === 'directors' && $hasDirectors)
            <h1 class="text-[30px] font-bold mt-5">Business Directors</h1><p class="text-sm text-[#8b9cb7] mt-1 mb-8">Directors registered for {{ $business->business_name }}</p>
            <div class="card space-y-4">
                @foreach ($directors as $director)
                    @php
                        $directorFileService = app(\App\Services\FileUploadService::class);
                        $directorImageUrl = filled($director->valid_id_file) ? $directorFileService->displayUrl($director->valid_id_file) : null;
                        $directorMimeType = filled($director->valid_id_file) ? $directorFileService->mimeType($director->valid_id_file) : null;
                        $directorIsImage = $directorImageUrl && (($directorMimeType && str_starts_with($directorMimeType, 'image/')) || preg_match('/\.(jpe?g|png|gif|webp)$/i', (string) $director->valid_id_file));
                        $directorName = trim($director->first_name . ' ' . ($director->middle_name ?? '') . ' ' . $director->last_name);
                    @endphp
                    <div x-data="{ open: false }" class="border border-[#e1e6f0] rounded-2xl overflow-hidden">
                        <button type="button" @click="open = true" class="w-full flex items-center justify-between gap-5 p-5 text-left hover:bg-[#f8faff]">
                            <span class="w-24 h-24 shrink-0 rounded-xl border border-[#dbe3f1] bg-[#f5f7fc] flex items-center justify-center overflow-hidden">
                                @if ($directorIsImage)
                                    <img src="{{ $directorImageUrl }}" alt="{{ $directorName }}" class="w-full h-full object-cover">
                                @else
                                    <i data-lucide="user-round" class="w-10 h-10 text-[#7993c4]"></i>
                                @endif
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-lg font-semibold text-[#002766]">{{ $directorName }}</span>
                                <span class="block text-sm text-gray-400 mt-1">{{ $director->email ?: 'No email provided' }}</span>
                            </span>
                            <span class="text-sm text-gray-500 shrink-0">{{ rtrim(rtrim((string) $director->shares_held, '0'), '.') }}% shares</span>
                            <i data-lucide="chevron-right" class="w-5 h-5 text-slate-400 shrink-0"></i>
                        </button>

                        <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-5" @click.self="open = false" @keydown.escape.window="open = false">
                            <div class="w-full max-w-5xl max-h-[94vh] overflow-y-auto rounded-2xl bg-white p-8 shadow-2xl" role="dialog" aria-modal="true" aria-label="{{ $directorName }} director details">
                                <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-4">
                                    <div>
                                        <h2 class="text-xl font-bold text-[#002766]">Director Details</h2>
                                        <p class="text-sm text-slate-400 mt-1">{{ $directorName }}</p>
                                    </div>
                                    <button type="button" @click="open = false" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100" aria-label="Close"><i data-lucide="x" class="w-5 h-5"></i></button>
                                </div>
                                <div class="grid sm:grid-cols-[240px_minmax(0,1fr)] gap-8 pt-8">
                                    <div>
                                        <a @if ($directorImageUrl) href="{{ $directorImageUrl }}" target="_blank" rel="noopener" @endif class="block w-full aspect-square rounded-xl border border-[#dbe3f1] bg-[#f5f7fc] overflow-hidden flex items-center justify-center">
                                            @if ($directorIsImage)
                                                <img src="{{ $directorImageUrl }}" alt="{{ $directorName }}" class="w-full h-full object-cover">
                                            @else
                                                <i data-lucide="user-round" class="w-16 h-16 text-[#7993c4]"></i>
                                            @endif
                                        </a>
                                        @if ($directorImageUrl)<p class="text-xs text-center text-slate-400 mt-2">Click image to view</p>@endif
                                    </div>
                                    <div class="grid sm:grid-cols-2 gap-x-6 gap-y-5">
                                        @foreach ([
                                            'First Name' => $director->first_name,
                                            'Middle Name' => $director->middle_name,
                                            'Last Name' => $director->last_name,
                                            'Email Address' => $director->email,
                                            'Phone Number' => $director->phone,
                                            'Date of Birth' => filled($director->dob) ? optional(\Illuminate\Support\Carbon::parse($director->dob))->format('d/m/Y') : null,
                                            'Gender' => $director->gender,
                                            'Nationality' => $director->nationality,
                                            'Shares Held' => filled($director->shares_held) ? $director->shares_held . '%' : null,
                                            'Valid ID Type' => $director->valid_id_type,
                                        ] as $label => $value)
                                            <div><span class="block text-xs text-[#8a9ab5] mb-1">{{ $label }}</span><span class="font-semibold text-[#172033] break-words">{{ $value !== null && $value !== '' ? $value : 'N/A' }}</span></div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @elseif ($section === 'account')
            <h1 class="text-[30px] font-bold mt-5">Business Account</h1><p class="text-sm text-[#8b9cb7] mt-1 mb-8">Account details for {{ $business->business_name }}</p>
            <div class="card">@if ($wallet)<div class="text-2xl font-bold text-[#002766]">{{ $wallet->account_number }}</div><div class="text-gray-500 mt-2">{{ $wallet->account_name }}@if ($wallet->bank_name) · {{ $wallet->bank_name }}@endif</div><div class="mt-5">Balance <strong>₦{{ number_format((float) $wallet->available_balance, 2) }}</strong></div>@else<p class="text-sm text-gray-500">This business does not have an account yet.</p>
                    <form method="POST" action="{{ route('portal.businesses.account', $business->id) }}" class="mt-5" x-data="{ loading: false }" @submit="loading = true">
                        @csrf
                        @error('account')<p class="text-red-500 text-sm mb-3">{{ $message }}</p>@enderror
                        <button type="submit" :disabled="loading" class="inline-flex items-center gap-2 bg-[#062967] hover:bg-[#0a3d8a] text-white text-sm font-semibold px-5 py-3 rounded-xl disabled:opacity-60">
                            <i data-lucide="landmark" class="w-4 h-4" x-show="!loading"></i>
                            <svg x-show="loading" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                            <span x-text="loading ? 'Opening…' : 'Open Account'"></span>
                        </button>
                    </form>
                @endif</div>
        @else
            <h1 class="text-[30px] font-bold mt-5">Business Information</h1>
        @endif
    </section>

    <aside class="business-settings-scroll">
        <h2 class="text-xl font-bold">Profile Settings</h2><p class="text-xs text-[#71809c] mt-1 mb-6">Manage your account information</p>
        <div class="space-y-3">
            @foreach ($settingsLinks as $link)
                @php $href = $link['href'] ?? route('portal.businesses.show', $business->id); @endphp
                <a href="{{ $href }}" class="soft-card w-full p-4 flex items-center gap-3 text-left {{ (($link['section'] ?? null) === $section) ? 'ring-2 ring-[#b9c7ff]' : '' }}"><span class="bg-[#f0f3ff] p-3 rounded-lg text-[#062967]"><i data-lucide="{{ $link['icon'] }}" class="w-5 h-5"></i></span><span class="flex-1"><b class="text-sm block">{{ $link['title'] }}</b><small class="block text-xs text-slate-400 mt-1">{{ $link['desc'] }}</small></span><i data-lucide="chevron-right" class="text-slate-400 w-4 h-4"></i></a>
            @endforeach
        </div>
    </aside>
</div>
@endsection
