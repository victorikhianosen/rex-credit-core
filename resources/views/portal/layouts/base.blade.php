<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Customer Portal') — Rex Credit</title>
    <link rel="icon" href="{{ asset('site/favicon.ico') }}" sizes="any">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script defer src="{{ asset('site/js/alpine.min.js') }}"></script>
    <style>
        body { font-family: 'Inter', ui-sans-serif, system-ui, sans-serif; }
        [x-cloak] { display: none !important; }
        .form-input { width: 100%; border: 1px solid #d1d5db; border-radius: .5rem; padding: .65rem .875rem; font-size: .875rem; color: #111827; background: #fff; outline: none; transition: border-color .15s, box-shadow .15s; }
        .form-input:focus { border-color: #5b89e5; box-shadow: 0 0 0 3px rgba(91,137,229,.15); }
        .form-label { display: block; font-size: .8125rem; font-weight: 600; color: #374151; margin-bottom: .375rem; }
        .btn-primary { background: #002766; color: #fff; border-radius: .5rem; padding: .7rem 1.25rem; font-weight: 600; font-size: .875rem; transition: background .15s; }
        .btn-primary:hover { background: #003a94; }
        .btn-ghost { border: 1px solid #d1d5db; border-radius: .5rem; padding: .6rem 1.1rem; font-weight: 600; font-size: .875rem; color: #374151; background: #fff; }
        .card { background: #fff; border: 1px solid #e5e7eb; border-radius: 1rem; padding: 1.5rem; }
        .field-error { color: #dc2626; font-size: .75rem; margin-top: .25rem; }
    </style>
    @stack('head')
</head>
<body class="bg-gray-50 text-gray-900 antialiased">
    @yield('body')
    @stack('scripts')
    <script>
        if (window.lucide) { lucide.createIcons(); }
        document.addEventListener('alpine:initialized', () => window.lucide && lucide.createIcons());
    </script>
</body>
</html>
