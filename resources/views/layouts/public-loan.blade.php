<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Loan Application') — Rex Africa</title>
    <meta name="description" content="@yield('meta_description', 'Apply for a loan with Rex Africa. Fast, flexible, and transparent.')">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Work+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="/favicon.ico">
    <style>
        body { font-family: 'Work Sans', sans-serif; }
        .form-input {
            width: 100%;
            border: 1px solid #d1d5db;
            border-radius: 0.5rem;
            padding: 0.65rem 0.875rem;
            font-size: 0.875rem;
            color: #111827;
            background: #fff;
            transition: border-color 0.15s, box-shadow 0.15s;
            outline: none;
        }
        .form-input:focus {
            border-color: #5b89e5;
            box-shadow: 0 0 0 3px rgba(91, 137, 229, 0.15);
        }
        .form-input::placeholder { color: #9ca3af; }
        .form-label {
            display: block;
            font-size: 0.8125rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.375rem;
        }
        .form-label .req { color: #ef4444; margin-left: 2px; }
        .section-card {
            background: #fff;
            border-radius: 1rem;
            border: 1px solid #e5e7eb;
            padding: 1.5rem;
            margin-bottom: 1.25rem;
        }
        .section-header {
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: #5b89e5;
            margin-bottom: 1.25rem;
            padding-bottom: 0.625rem;
            border-bottom: 1px solid #e8edf8;
        }
        .field-group { margin-bottom: 1rem; }
        .btn-primary {
            width: 100%;
            background: #002766;
            color: #fff;
            padding: 0.875rem 2rem;
            border-radius: 0.75rem;
            font-weight: 700;
            font-size: 1rem;
            border: none;
            cursor: pointer;
            transition: background 0.2s;
        }
        .btn-primary:hover { background: #001a4d; }
        .btn-primary:disabled { background: #6b7280; cursor: not-allowed; }
        .file-upload-area {
            border: 2px dashed #d1d5db;
            border-radius: 0.5rem;
            padding: 1.25rem;
            text-align: center;
            cursor: pointer;
            transition: border-color 0.15s, background 0.15s;
        }
        .file-upload-area:hover { border-color: #5b89e5; background: #f0f4ff; }
        .file-upload-area input[type="file"] {
            position: absolute;
            inset: 0;
            opacity: 0;
            cursor: pointer;
            width: 100%;
            height: 100%;
        }
        .benefit-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            background: rgba(255,255,255,0.12);
            color: rgba(255,255,255,0.9);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 2rem;
            padding: 0.375rem 0.875rem;
            font-size: 0.8125rem;
            font-weight: 500;
        }
        .error-msg { color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; }
    </style>
    @yield('styles')
</head>
<body class="bg-[#f0f4ff] min-h-screen flex flex-col">

    {{-- Nav --}}
    <nav class="bg-[#002766] sticky top-0 z-50 shadow-md">
        <div class="max-w-5xl mx-auto px-5 py-4 flex items-center justify-between">
            <a href="{{ url('/credit') }}">
                <img src="/rex-logo-light.svg" alt="Rex Africa" class="h-7" onerror="this.style.display='none'">
            </a>
            <a href="{{ url('/credit') }}"
               class="text-white/70 hover:text-white text-sm font-medium flex items-center gap-1.5 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                Back to the website
            </a>
        </div>
    </nav>

    {{-- Page header --}}
    <div class="bg-[#002766] pb-10 pt-10">
        <div class="max-w-5xl mx-auto px-5">
            <div class="flex flex-wrap gap-2 mb-5">
                @yield('benefits')
            </div>
            <h1 class="text-3xl sm:text-4xl font-bold text-white mb-3">@yield('page_title')</h1>
            <p class="text-white/60 text-base max-w-xl">@yield('page_subtitle')</p>
        </div>
    </div>

    {{-- Form area --}}
    <div class="flex-1 max-w-5xl w-full mx-auto px-5 -mt-4 pb-16">

        @if($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-700 rounded-xl px-5 py-4 mb-6 text-sm">
            <p class="font-semibold mb-1">Please fix the following errors:</p>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        @yield('content')

    </div>

    {{-- Footer --}}
    <footer class="bg-[#0a1628] text-white/40 text-sm py-8">
        <div class="max-w-5xl mx-auto px-5 flex flex-col sm:flex-row items-center justify-between gap-3">
            <p>© {{ date('Y') }} Rex Microfinance Bank Limited. All rights reserved.</p>
            <div class="flex gap-5">
                <a href="{{ url('/') }}" class="hover:text-white/70 transition-colors">Home</a>
                <a href="{{ route('portal.login') }}" class="hover:text-white/70 transition-colors">Customer portal</a>
            </div>
        </div>
    </footer>

    @yield('scripts')
    <script src="{{ asset('site/js/quick-form-check.js') }}"></script>
</body>
</html>
