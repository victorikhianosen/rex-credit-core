<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Rex Africa — Seamless Payments. Smarter Banking.')</title>
    <link rel="icon" href="{{ asset('site/favicon.ico') }}" sizes="any">
    <link rel="icon" href="{{ asset('site/favicon.svg') }}" type="image/svg+xml">

    {{-- SEO Meta --}}
    <meta name="description" content="@yield('meta_description', 'Rex Africa offers seamless payments, credit, savings, and embedded finance solutions for individuals and businesses across Africa.')">
    <link rel="canonical" href="{{ url()->current() }}">

    {{-- Open Graph --}}
    <meta property="og:site_name" content="Rex Africa">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="@yield('og_title', 'Rex Africa — Seamless Payments. Smarter Banking.')">
    <meta property="og:description" content="@yield('og_description', 'Rex Africa offers seamless payments, credit, savings, and embedded finance solutions across Africa.')">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="@yield('og_image', url('/site/images/logo.png'))">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">

    {{-- Twitter Card --}}
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:site" content="@rexafrica">
    <meta name="twitter:title" content="@yield('og_title', 'Rex Africa — Seamless Payments. Smarter Banking.')">
    <meta name="twitter:description" content="@yield('og_description', 'Rex Africa offers seamless payments, credit, savings, and embedded finance solutions across Africa.')">
    <meta name="twitter:image" content="@yield('og_image', url('/site/images/logo.png'))">

    @stack('head')

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Onest:wght@100..900&display=swap" rel="stylesheet">
    @php
        // The website's Tailwind/JS is copied here already built (public/site/build), not compiled by this app.
        $siteBuild = json_decode(@file_get_contents(public_path('site/build/manifest.json')), true) ?: [];
    @endphp
    @isset($siteBuild['resources/css/app.css'])
        <link rel="stylesheet" href="{{ asset('site/build/' . $siteBuild['resources/css/app.css']['file']) }}">
    @endisset
    @isset($siteBuild['resources/js/app.js'])
        <script type="module" src="{{ asset('site/build/' . $siteBuild['resources/js/app.js']['file']) }}"></script>
    @endisset
    <style>
        body {
            font-family: 'Onest', sans-serif;
        }

        .navbar-blur {
            background: #002766;
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);

        }

        .card-bg {
            background: rgba(255, 255, 255, 0.04);
            /* border: 1px solid rgba(255, 255, 255, 0.08); */
        }

        @yield('styles')
    </style>

</head>

<body class="bg-[#060a18] text-white antialiased">

    <x-site.navbar :active="$active ?? ''" :theme="$theme ?? 'dark'" />

    @yield('content')

    <x-site.footer />

    <script>
        document.querySelectorAll('a[href^="#"]').forEach(a => {
            a.addEventListener('click', e => {
                const t = document.querySelector(a.getAttribute('href'));
                if (t) {
                    e.preventDefault();
                    t.scrollIntoView({
                        behavior: 'smooth'
                    });
                }
            });
        });
    </script>
    @stack('scripts')
</body>

</html>
