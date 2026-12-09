<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <link rel="icon" href="{{ asset('site/favicon.ico') }}" sizes="any">
    <link rel="icon" href="{{ asset('site/favicon.svg') }}" type="image/svg+xml">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>RexCredit Public Sector Loan – Step {{ $step }} of 5 · Rex</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter-tight:400,500,600,700,800" rel="stylesheet" />
    <script defer src="{{ asset('site/js/alpine.min.js') }}"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: { extend: { fontFamily: { sans: ['Inter Tight', 'sans-serif'] }, colors: { rexNavy: '#031c4f', rexBlue: '#0066ff' } } }
        }
    </script>
    <style>
        [x-cloak]{display:none!important}
        .inp{width:100%;border-radius:.75rem;border:1px solid #e2e8f0;padding:.625rem 1rem;font-size:.875rem;color:#0f172a;outline:none;font:inherit}
        .inp:focus{border-color:#0066ff;box-shadow:0 0 0 3px rgba(0,102,255,.12)}
        .inp::placeholder{color:#94a3b8}
        .inp-err{border-color:#ef4444!important}
        .err{font-size:.75rem;color:#ef4444;margin-top:.25rem}
        .pill-btn{padding:.5rem 1rem;border-radius:.75rem;font-size:.8125rem;font-weight:600;border:1px solid #e2e8f0;background:#fff;color:#334155;cursor:pointer;transition:.15s}
        .pill-btn.active{background:#031c4f;color:#fff;border-color:#031c4f}
    </style>
    @stack('head')
    @include('site.new.layout.appsflyer')
</head>
<body class="text-slate-900 antialiased font-sans min-h-screen bg-white flex flex-col">

@include('site.new.layout.navbar')

<div class="bg-gradient-to-b from-[#eaf2ff] via-[#dbe8ff] to-white pb-28">
    <div class="max-w-2xl mx-auto px-4 sm:px-6 pt-10 sm:pt-14 text-center space-y-3">
        <span class="inline-block bg-white/80 text-slate-500 text-xs font-semibold px-4 py-1.5 rounded-full border border-slate-200">RexCredit Public Sector Loan</span>
        <h1 class="text-2xl sm:text-3xl font-semibold tracking-tight text-rexNavy">{{ $stepTitle }}</h1>
        <p class="text-slate-500 text-sm">Step {{ $step }} of 5</p>
        <div class="w-full max-w-xs mx-auto h-2 bg-[#dbe8ff] rounded-full overflow-hidden">
            <div class="h-full bg-rexNavy rounded-full transition-all duration-300" style="width:{{ round($step / 5 * 100) }}%"></div>
        </div>
    </div>
</div>

<div class="flex-1 max-w-3xl w-full mx-auto px-4 sm:px-6 -mt-16 pb-24 relative z-10">
    <div class="bg-white rounded-2xl shadow-xl border border-slate-100 p-6 sm:p-10">

        @if ($errors->any())
            <div class="mb-6 bg-red-50 border border-red-200 rounded-xl p-4 text-sm text-red-700 space-y-1">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        @yield('content')

    </div>
</div>

@include('site.new.layout.footer')

@stack('scripts')
</body>
</html>
