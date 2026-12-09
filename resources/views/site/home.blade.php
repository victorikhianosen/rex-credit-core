<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth overflow-x-hidden">

<head>
    <link rel="icon" href="{{ asset('site/favicon.ico') }}" sizes="any">
    <link rel="icon" href="{{ asset('site/favicon.svg') }}" type="image/svg+xml">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Rex Africa - Nigeria's first AI-native bank</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter-tight:400,500,600,700,800" rel="stylesheet" />

    <!-- Alpine.js (Required for mobile menu & submenu toggles) -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter Tight', 'sans-serif'],
                    },
                    colors: {
                        rexDark: '#0b0f19',
                        rexNavy: '#1e293b',
                        rexBlue: '#0066ff',
                        rexSky: '#38bdf8',
                    }
                }
            }
        }
    </script>

    <style>
        [x-cloak] {
            display: none !important;
        }

        .rex-hero-bg {
            background: radial-gradient(circle at 80% 20%, rgba(56, 189, 248, 0.15) 0%, transparent 50%),
                radial-gradient(circle at 20% 80%, rgba(0, 102, 255, 0.15) 0%, transparent 60%),
                #0b0f19;
        }

        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }

        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
    </style>
    @include('site.new.layout.appsflyer')
</head>

<body class="text-slate-200 antialiased font-sans min-h-screen w-full bg-white overflow-x-hidden">

    {{-- IPO Popup Modal (disabled along with the dangote-ipo routes)
    <div
        x-data="{ open: false }"
        x-init="setTimeout(() => { open = true }, 600)"
        x-show="open"
        x-cloak
        @keydown.escape.window="open = false"
        class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-sm"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
    >
        <div class="relative w-full max-w-[360px] sm:max-w-[840px] mx-auto" @click.outside="open = false">

            <!-- Close button -->
            <button
                type="button"
                @click="open = false"
                aria-label="Close"
                class="absolute top-3 right-3 sm:-top-3 sm:-right-3 z-20 w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-white text-slate-900 shadow-lg flex items-center justify-center hover:bg-slate-100 transition"
            >
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18" />
                </svg>
            </button>

            <!-- Web / tablet layout -->
            <div
                class="hidden sm:block relative overflow-hidden rounded-[24px] border-[6px] border-slate-300/70 shadow-2xl bg-cover bg-center aspect-[840/525]"
                style="background-image: url('{{ asset('site/images/home/ipo_web_bg.webp') }}');"
            >
                <img
                    src="{{ asset('site/images/home/ipo_web_person.webp') }}"
                    alt=""
                    class="absolute right-0 bottom-0 h-full w-auto object-contain object-right-bottom pointer-events-none select-none"
                />
                <div class="relative z-10 h-full flex flex-col justify-center max-w-[60%] px-8 md:px-12">
                    <h2 class="text-white font-semibold leading-[112%] tracking-[-0.03em] text-3xl md:text-[40px]">
                        Own a Piece of Africa's Biggest IPO.
                    </h2>
                    <p class="mt-4 text-white/90 text-base md:text-lg leading-snug">
                        Dangote Refinery, from &#8358;5,250 through Rex.
                    </p>
                    <a
                        href="{{ route('dangote-ipo') }}"
                        class="mt-7 inline-flex items-center justify-center w-max bg-[#0b2b6b] hover:bg-[#092253] text-white font-semibold text-sm md:text-base px-7 py-3.5 rounded-xl shadow-lg transition"
                    >
                        Buy Dangote IPO
                    </a>
                </div>
            </div>

            <!-- Mobile layout -->
            <div
                class="sm:hidden relative overflow-hidden rounded-[28px] border-[6px] border-slate-300/70 shadow-2xl bg-cover bg-top aspect-[380/560] max-w-[360px] mx-auto"
                style="background-image: url('{{ asset('site/images/home/ipo_mobile_bg.webp') }}');"
            >
                <img
                    src="{{ asset('site/images/home/ipo_mobile_person.webp') }}"
                    alt=""
                    class="absolute left-1/2 -translate-x-1/2 bottom-0 w-full h-auto object-contain object-bottom pointer-events-none select-none"
                />
                <div class="relative z-10 flex flex-col items-center text-center px-6 pt-9">
                    <h2 class="text-white font-semibold leading-[112%] tracking-[-0.03em] text-[28px]">
                        Own a Piece of Africa's Biggest IPO.
                    </h2>
                    <p class="mt-3 text-white/90 text-base leading-snug">
                        Dangote Refinery, from &#8358;5,250 through Rex.
                    </p>
                    <a
                        href="{{ route('dangote-ipo') }}"
                        class="mt-6 inline-flex items-center justify-center bg-[#0b2b6b] hover:bg-[#092253] text-white font-semibold text-base px-8 py-3.5 rounded-xl shadow-lg transition"
                    >
                        Buy Dangote IPO
                    </a>
                </div>
            </div>

        </div>
    </div>
    --}}

    <!-- Hero Wrapper: gradient scoped to navbar + hero only, so it doesn't bleed into later sections -->
    <!-- <div class="bg-[linear-gradient(0deg,#FFFFFF_0%,#528DFF_21.15%,#003B99_45.19%,#00162E_70.19%,#000814_100%)] bg-cover bg-center" style="background-image: url('{{ asset('site/images/home/top-bg.svg') }}'), linear-gradient(0deg,#FFFFFF_0%,#528DFF_21.15%,#003B99_45.19%,#00162E_70.19%,#000814_100%);"> -->

    <div class="bg-cover bg-center" style="background-image: url('{{ asset('site/images/home/homebg.jpg') }}');">

        <!-- Unified Header Container with Alpine State -->
        @include('site.new.layout.home_navbar')

        <main
            class="max-w-7xl mx-auto px-4 sm:px-6 pt-12 md:pt-24 pb-20 flex flex-col items-center text-center relative">

            <!-- Badge -->
            <div
                class="inline-flex items-center gap-2 bg-slate-900/80 border border-slate-800 rounded-full px-4 py-1.5 mb-6 md:mb-8 backdrop-blur-sm">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>

                <span class="text-[10px] sm:text-xs font-semibold tracking-wide text-slate-300 uppercase">
                    Nigeria's first AI-native bank
                </span>
            </div>

            <!-- Main Heading -->
            <h1 class="text-4xl sm:text-4xl lg:text-5xl font-semibold leading-[120%] tracking-[-0.04em] text-center">
                Your money has a <span class="text-rexBlue">story.</span><br>

                <span class="text-slate-100">
                    Rex is the <span class="text-rexSky">only bank</span> that knows it.
                </span>
            </h1>

            <!-- Subheading -->
            <p class="mt-6 md:mt-8 text-sm sm:text-base text-slate-400 max-w-2xl leading-relaxed">
                Send money, save, invest, pay bills, and access credit — through our conversational AI Interface,
                Atlas, which guides you to smarter financial decisions.
            </p>

            <!-- App Store Badges -->
            <div id="download"
                class="mt-8 md:mt-10 flex flex-col sm:flex-row items-center gap-4 z-10 w-full sm:w-auto px-4 sm:px-0">

                <!-- Google Play -->
                <a href="{{ config('site.mobile_app.play_store_url') }}" target="_blank" rel="noopener noreferrer"
                    class="flex items-center gap-3 bg-white text-slate-950 px-6 py-3 rounded-[12px] hover:bg-slate-100 transition shadow-lg w-full sm:w-52 justify-center">
                    <img src="{{ asset('site/images/home/playstore.svg') }}" class="w-6 h-6 sm:w-7 sm:h-7 shrink-0"
                        alt="Google Play" />
                    <div class="text-left">
                        <p class="text-[9px] uppercase font-semibold tracking-wider text-slate-500 leading-none">
                            Download on</p>
                        <div class="text-sm text-[#1E2022] font-semibold leading-tight">
                            Google Play
                        </div>
                    </div>
                </a>

                <!-- Apple App Store -->
                <a href="{{ config('site.mobile_app.app_store_url') }}" target="_blank" rel="noopener noreferrer"
                    class="flex items-center gap-3 bg-white text-slate-950 px-6 py-3 rounded-[12px] hover:bg-slate-100 transition shadow-lg w-full sm:w-52 justify-center">
                    <svg class="w-6 h-6 text-slate-900 shrink-0" viewBox="0 0 24 24" fill="currentColor">
                        <path
                            d="M18.71,19.5C17.88,20.74 17,21.95 15.66,21.97C14.32,22 13.89,21.18 12.37,21.18C10.84,21.18 10.37,21.95 9.1,22C7.79,22.05 6.8,20.68 5.96,19.47C4.25,17 2.94,12.45 4.7,9.39C5.57,7.87 7.13,6.91 8.82,6.88C10.1,6.86 11.32,7.75 12.11,7.75C12.89,7.75 14.37,6.68 15.92,6.84C16.57,6.87 18.39,7.1 19.56,8.82C19.47,8.88 17.39,10.1 17.41,12.63C17.44,15.65 20.06,16.66 20.1,16.67C20.08,16.74 19.67,18.11 18.71,19.5M15.97,4.17C16.63,3.37 17.07,2.28 16.95,1C16,1.04 14.9,1.6 14.24,2.38C13.68,3.04 13.19,4.14 13.34,5.39C14.39,5.47 15.4,4.88 15.97,4.17Z" />
                    </svg>

                    <div class="text-left">
                        <p class="text-[9px] uppercase font-semibold tracking-wider text-slate-500 leading-none">
                            Download on</p>
                        <div class="text-sm font-semibold leading-tight">
                            Appstore
                        </div>
                    </div>
                </a>

            </div>

            <!-- Phone & UI Elements Mockup -->
            <div class="mt-12 md:mt-20 w-full max-w-6xl relative flex flex-col items-center px-2 sm:px-0">

                <!-- Phone Container -->
                <div class="relative mx-auto flex items-center justify-center w-full">

                    <!-- Phone -->
                    <img src="{{ asset('site/images/home/hand-phone.svg') }}" alt="Rex app preview"
                        class="w-full max-w-4xl h-auto relative z-0" />

                    <!-- Full viewport-width fade overlay -->
                    <div
                        class="pointer-events-none absolute left-1/2 -translate-x-1/2 bottom-0 w-screen h-24 sm:h-40 bg-gradient-to-b from-transparent to-white z-10">
                    </div>

                </div>

            </div>

        </main>

    </div>

    <!-- SECTION 1: See Rex in Action -->
    <section class="bg-[#FFFFFF] text-slate-900 pt-16 md:pt-20 pb-20 md:pb-28 w-full">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 text-center">
            <h2 class="text-3xl sm:text-4xl md:text-5xl font-semibold leading-[120%] tracking-[-0.04em] text-center"
                style="color: #1E2022;">
                See Rex in action.
            </h2>
            <p class="text-base sm:text-[18px] font-normal leading-[140%] tracking-[-0.02em] text-center mt-4"
                style="color: #36393F;">
                Watch how Rex makes banking intelligent; from onboarding to your first transfer in under 3 minutes.
            </p>

            <div x-data="{ playing: false }"
                class="mt-8 md:mt-12 relative rounded-[12px] sm:rounded-[12px] overflow-hidden shadow-2xl group aspect-video"
                :class="!playing && 'cursor-pointer'">
                <video x-ref="rexVideo" class="w-full h-full object-cover transition duration-500"
                    :class="!playing && 'group-hover:scale-105'" preload="metadata" playsinline :controls="playing"
                    @click="if (!playing) { playing = true; $refs.rexVideo.play() }">
                    <source src="{{ asset('site/images/rex-ai-video.mp4') }}" type="video/mp4">
                    Your browser does not support the video tag.
                </video>

                <div x-show="!playing" class="absolute inset-0 pointer-events-none">
                    <div class="absolute inset-0 bg-slate-950/20 group-hover:bg-slate-950/35 transition duration-300">
                    </div>

                    <div class="absolute inset-0 flex items-center justify-center">
                        <button type="button" aria-label="Play video" @click="playing = true; $refs.rexVideo.play()"
                            class="pointer-events-auto w-14 h-14 sm:w-20 sm:h-20 rounded-full bg-white/30 backdrop-blur-md flex items-center justify-center border border-white/40 shadow-xl group-hover:scale-110 group-hover:bg-white transition duration-300">
                            <svg class="w-6 h-6 sm:w-8 sm:h-8 text-slate-950 fill-current translate-x-0.5"
                                viewBox="0 0 24 24">
                                <path d="M8 5v14l11-7z" />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 1.5: Meet RexAtlas -->
    <section class="w-full text-slate-900 pt-16 md:pt-20 pb-20 md:pb-28 px-4 sm:px-6"
        style="background: linear-gradient(180deg, #FFFFFF 0%, #DCE6FF 55%, #A9C1FF 100%);" x-data="{ active: 0 }"
        x-init="setInterval(() => { active = (active + 1) % 3 }, 4000)">
        <div class="max-w-6xl mx-auto">
            <div class="max-w-2xl mx-auto text-center">
                <h2 class="text-3xl sm:text-4xl md:text-5xl font-semibold leading-[120%] tracking-[-0.04em]"
                    style="color: #1E2022;">
                    RexAtlas: Your AI Financial Assistant
                </h2>
                <p class="text-base sm:text-[18px] font-normal leading-[140%] tracking-[-0.02em] mt-4"
                    style="color: #36393F;">
                    Our intelligence layer studies how you spend, shows you the fastest way to reach your money goals,
                    and handles tasks the moment you ask via chat.
                </p>
            </div>

            <div class="mt-12 md:mt-16 grid grid-cols-1 lg:grid-cols-2 gap-6 lg:gap-8 items-stretch">

                <!-- Left: Feature Cards -->
                <div class="flex flex-col gap-5">
                    <button type="button" @click="active = 0"
                        class="text-left rounded-[12px] p-6 sm:p-8 border-l-4 transition duration-300"
                        :class="active === 0 ? 'bg-gradient-to-r from-[#e4ebff] to-[#f3f6ff] border-[#3b6fed] shadow-sm' :
                            'bg-white border-transparent'">
                        <h3
                            style="font-family: 'Inter Tight', sans-serif; font-weight: 600; font-size: 32px; leading-trim: none; line-height: 120%; letter-spacing: -0.02em; color: #000000;">
                            Just tell it what you need</h3>
                        <p class="mt-2"
                            style="font-family: 'Inter Tight', sans-serif; font-weight: 400; font-size: 20px; leading-trim: none; line-height: 140%; letter-spacing: -0.02em; color: #666D80;">
                            Transfer money, buy airtime, or pay a bill all from a single chat.
                        </p>
                    </button>

                    <button type="button" @click="active = 1"
                        class="text-left rounded-[12px] p-6 sm:p-8 border-l-4 transition duration-300"
                        :class="active === 1 ? 'bg-gradient-to-r from-[#e4ebff] to-[#f3f6ff] border-[#3b6fed] shadow-sm' :
                            'bg-white border-transparent'">
                        <h3
                            style="font-family: 'Inter Tight', sans-serif; font-weight: 600; font-size: 32px; leading-trim: none; line-height: 120%; letter-spacing: -0.02em; color: #000000;">
                            It notices what you miss</h3>
                        <p class="mt-2"
                            style="font-family: 'Inter Tight', sans-serif; font-weight: 400; font-size: 20px; leading-trim: none; line-height: 140%; letter-spacing: -0.02em; color: #666D80;">
                            RexAtlas tracks your spending and flags patterns before you even think to check.
                        </p>
                    </button>

                    <button type="button" @click="active = 2"
                        class="text-left rounded-[12px] p-6 sm:p-8 border-l-4 transition duration-300"
                        :class="active === 2 ? 'bg-gradient-to-r from-[#e4ebff] to-[#f3f6ff] border-[#3b6fed] shadow-sm' :
                            'bg-white border-transparent'">
                        <h3
                            style="font-family: 'Inter Tight', sans-serif; font-weight: 600; font-size: 32px; leading-trim: none; line-height: 120%; letter-spacing: -0.02em; color: #000000;">
                            It works toward your goals</h3>
                        <p class="mt-2"
                            style="font-family: 'Inter Tight', sans-serif; font-weight: 400; font-size: 20px; leading-trim: none; line-height: 140%; letter-spacing: -0.02em; color: #666D80;">
                            Tell RexAtlas what you are saving for. It shows you the fastest way there.
                        </p>
                    </button>
                </div>

                <!-- Right: Orbiting Phone Preview -->
                <style>
                    @keyframes rexatlas-orbit-spin {
                        from {
                            transform: rotate(0deg);
                        }

                        to {
                            transform: rotate(360deg);
                        }
                    }

                    @keyframes rexatlas-orbit-counter-spin {
                        from {
                            transform: rotate(0deg);
                        }

                        to {
                            transform: rotate(-360deg);
                        }
                    }

                    .rexatlas-orbit-track {
                        animation: rexatlas-orbit-spin 22s linear infinite;
                    }

                    .rexatlas-orbit-badge {
                        animation: rexatlas-orbit-counter-spin 22s linear infinite;
                    }
                </style>
                <div
                    class="relative flex items-center justify-center aspect-square max-w-[520px] mx-auto w-full h-full">

                    <!-- State 0: Just tell it what you need -->
                    <div class="absolute inset-0 flex items-center justify-center" x-show="active === 0"
                        x-transition:enter="transition ease-out duration-500" x-transition:enter-start="opacity-0"
                        x-transition:enter-end="opacity-100">
                        <div class="absolute inset-0 rounded-full border border-dashed border-[#8fa9e0]/60"></div>
                        <div class="absolute inset-[6%] rounded-full border border-dashed border-[#8fa9e0]/60"></div>

                        <span class="absolute rounded-full bg-orange-400 shadow"
                            style="width:10px;height:10px; top:22%; left:2%;"></span>
                        <span class="absolute rounded-full bg-blue-500 shadow"
                            style="width:10px;height:10px; top:12%; right:6%;"></span>
                        <span class="absolute rounded-full bg-green-500 shadow"
                            style="width:10px;height:10px; bottom:8%; left:15%;"></span>
                        <span class="absolute rounded-full bg-fuchsia-500 shadow"
                            style="width:10px;height:10px; bottom:9%; right:16%;"></span>
                        <span class="absolute rounded-full bg-white shadow"
                            style="width:10px;height:10px; top:6%; left:57%;"></span>
                        <span class="absolute rounded-full bg-white shadow"
                            style="width:10px;height:10px; top:38%; left:-2%;"></span>
                        <span class="absolute rounded-full bg-white shadow"
                            style="width:10px;height:10px; top:40%; right:-2%;"></span>
                        <span class="absolute rounded-full bg-white shadow"
                            style="width:10px;height:10px; bottom:22%; right:2%;"></span>

                        <div class="absolute inset-[10%] rounded-full overflow-hidden shadow-2xl">
                            <img src="{{ asset('site/images/home/rexatlas-1.webp') }}"
                                alt="Just tell it what you need preview" class="w-full h-full object-cover" />
                        </div>

                        <div class="rexatlas-orbit-track absolute inset-0">
                            <div class="absolute top-[2%] left-1/2 -translate-x-1/2">
                                <div class="rexatlas-orbit-badge">
                                    <img src="{{ asset('site/images/home/rexatlas-1-icon1.png') }}" alt="Buy Electricity"
                                        class="h-9 sm:h-10 w-auto shadow-lg rounded-full" />
                                </div>
                            </div>
                            <div class="absolute top-1/2 -translate-y-1/2 left-[2%]">
                                <div class="rexatlas-orbit-badge">
                                    <img src="{{ asset('site/images/home/rexatlas-1-icon2.png') }}" alt="Buy Data"
                                        class="h-9 sm:h-10 w-auto shadow-lg rounded-full" />
                                </div>
                            </div>
                            <div class="absolute top-1/2 -translate-y-1/2 right-[2%]">
                                <div class="rexatlas-orbit-badge">
                                    <img src="{{ asset('site/images/home/rexatlas-1-icon4.png') }}" alt="Buy Airtime"
                                        class="h-9 sm:h-10 w-auto shadow-lg rounded-full" />
                                </div>
                            </div>
                            <div class="absolute bottom-[2%] left-1/2 -translate-x-1/2">
                                <div class="rexatlas-orbit-badge">
                                    <img src="{{ asset('site/images/home/rexatlas-1-icon3.png') }}" alt="Send Money"
                                        class="h-9 sm:h-10 w-auto shadow-lg rounded-full" />
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- State 1: It notices what you miss -->
                    <div class="absolute inset-0 flex items-center justify-center" x-show="active === 1"
                        x-transition:enter="transition ease-out duration-500" x-transition:enter-start="opacity-0"
                        x-transition:enter-end="opacity-100">
                        <div
                            class="relative flex items-center justify-center aspect-square max-w-[520px] mx-auto w-full">
                            <div class="absolute inset-0 rounded-full border border-dashed border-[#8fa9e0]/60"></div>
                            <div class="absolute inset-[6%] rounded-full border border-dashed border-[#8fa9e0]/60">
                            </div>

                            <span class="absolute rounded-full bg-blue-500 shadow"
                                style="width:10px;height:10px; top:8%; right:26%;"></span>
                            <span class="absolute rounded-full bg-green-500 shadow"
                                style="width:10px;height:10px; bottom:16%; left:16%;"></span>
                            <span class="absolute rounded-full bg-fuchsia-500 shadow"
                                style="width:10px;height:10px; bottom:12%; right:24%;"></span>
                            <span class="absolute rounded-full bg-white shadow"
                                style="width:10px;height:10px; top:38%; left:-2%;"></span>
                            <span class="absolute rounded-full bg-white shadow"
                                style="width:10px;height:10px; top:38%; right:-2%;"></span>

                            <div class="absolute inset-[10%] rounded-full overflow-hidden shadow-2xl">
                                <img src="{{ asset('site/images/home/rexatlas-it-notices.webp') }}"
                                    alt="It notices what you miss preview" class="w-full h-full object-cover" />
                            </div>

                            <div class="rexatlas-orbit-track absolute inset-0">
                                <div class="absolute top-1/2 -translate-y-1/2 left-[-2%]">
                                    <div
                                        class="rexatlas-orbit-badge w-12 h-12 sm:w-14 sm:h-14 rounded-full bg-white shadow-lg flex items-center justify-center">
                                        <img src="{{ asset('site/images/home/rexatlas-2-icon1.png') }}" alt=""
                                            class="w-7 h-7 sm:w-8 sm:h-8 object-contain" />
                                    </div>
                                </div>
                                <div class="absolute top-1/2 -translate-y-1/2 right-[-2%]">
                                    <div
                                        class="rexatlas-orbit-badge w-12 h-12 sm:w-14 sm:h-14 rounded-full bg-white shadow-lg flex items-center justify-center">
                                        <img src="{{ asset('site/images/home/rexatlas-2-icon2.png') }}" alt=""
                                            class="w-7 h-7 sm:w-8 sm:h-8 object-contain" />
                                    </div>
                                </div>
                            </div>

                            <div
                                class="absolute top-[6%] left-[6%] sm:left-[-6%] w-[62%] max-w-[260px] bg-white rounded-[12px] shadow-xl p-3 sm:p-4 flex gap-2.5 items-start">
                                <div
                                    class="w-8 h-8 rounded-full bg-[#0b1f6a] flex items-center justify-center shrink-0">
                                    <span class="text-white text-[9px] font-bold tracking-widest">X{ }</span>
                                </div>
                                <div>
                                    <p class="text-[9px] font-semibold tracking-wide text-slate-400">TOP SPEND</p>
                                    <p class="text-xs sm:text-sm font-semibold text-slate-900 mt-0.5">You spent ₦120k
                                        on Food</p>
                                    <p class="text-[10px] text-slate-500 mt-1 leading-snug">That's your biggest
                                        category this month — 18% of all spend.</p>
                                </div>
                            </div>

                            <div
                                class="absolute bottom-[8%] right-[6%] sm:right-[-6%] w-[62%] max-w-[260px] bg-white rounded-[12px] shadow-xl p-3 sm:p-4 flex gap-2.5 items-start">
                                <div
                                    class="w-8 h-8 rounded-full bg-[#0b1f6a] flex items-center justify-center shrink-0">
                                    <span class="text-white text-[9px] font-bold tracking-widest">X{ }</span>
                                </div>
                                <div>
                                    <p class="text-[9px] font-semibold tracking-wide text-slate-400">SAVINGS</p>
                                    <p class="text-xs sm:text-sm font-semibold text-slate-900 mt-0.5">You saved ₦60k
                                        this month</p>
                                    <p class="text-[10px] text-slate-500 mt-1 leading-snug">This is a great step
                                        towards your financial goals.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- State 2: It works toward your goals -->
                    <div class="absolute inset-0 flex items-center justify-center" x-show="active === 2"
                        x-transition:enter="transition ease-out duration-500" x-transition:enter-start="opacity-0"
                        x-transition:enter-end="opacity-100">
                        <div
                            class="relative flex items-center justify-center aspect-square max-w-[520px] mx-auto w-full">
                            <div class="absolute inset-0 rounded-full border border-dashed border-[#8fa9e0]/60"></div>
                            <div class="absolute inset-[6%] rounded-full border border-dashed border-[#8fa9e0]/60">
                            </div>

                            <span class="absolute rounded-full bg-orange-400 shadow"
                                style="width:10px;height:10px; top:24%; left:6%;"></span>
                            <span class="absolute rounded-full bg-green-500 shadow"
                                style="width:10px;height:10px; bottom:14%; left:22%;"></span>
                            <span class="absolute rounded-full bg-fuchsia-500 shadow"
                                style="width:10px;height:10px; bottom:16%; right:22%;"></span>
                            <span class="absolute rounded-full bg-white shadow"
                                style="width:10px;height:10px; top:34%; left:-2%;"></span>
                            <span class="absolute rounded-full bg-white shadow"
                                style="width:10px;height:10px; top:34%; right:-2%;"></span>

                            <div class="absolute inset-[10%] rounded-full overflow-hidden shadow-2xl">
                                <img src="{{ asset('site/images/home/rexatlas-it-works.webp') }}"
                                    alt="It works toward your goals preview" class="w-full h-full object-cover" />
                            </div>

                            <div class="rexatlas-orbit-track absolute inset-0">
                                <div class="absolute top-[2%] left-1/2 -translate-x-1/2">
                                    <div
                                        class="rexatlas-orbit-badge w-11 h-11 sm:w-12 sm:h-12 rounded-full bg-white shadow-lg flex items-center justify-center">
                                        <img src="{{ asset('site/images/home/rexatlas-3-icon2.png') }}" alt=""
                                            class="w-7 h-7 sm:w-8 sm:h-8 object-contain" />
                                    </div>
                                </div>
                                <div class="absolute top-1/2 -translate-y-1/2 left-[-2%]">
                                    <div
                                        class="rexatlas-orbit-badge w-12 h-12 sm:w-14 sm:h-14 rounded-full bg-white shadow-lg flex items-center justify-center">
                                        <img src="{{ asset('site/images/home/rexatlas-3-icon1.png') }}" alt=""
                                            class="w-7 h-7 sm:w-8 sm:h-8 object-contain" />
                                    </div>
                                </div>
                                <div class="absolute top-1/2 -translate-y-1/2 right-[-2%]">
                                    <div
                                        class="rexatlas-orbit-badge w-12 h-12 sm:w-14 sm:h-14 rounded-full bg-white shadow-lg flex items-center justify-center">
                                        <img src="{{ asset('site/images/home/rexatlas-3-icon3.png') }}" alt=""
                                            class="w-7 h-7 sm:w-8 sm:h-8 object-contain" />
                                    </div>
                                </div>
                                <div class="absolute bottom-[2%] left-1/2 -translate-x-1/2">
                                    <div
                                        class="rexatlas-orbit-badge w-11 h-11 sm:w-12 sm:h-12 rounded-full bg-white shadow-lg flex items-center justify-center">
                                        <img src="{{ asset('site/images/home/rexatlas-3-icon4.png') }}" alt=""
                                            class="w-7 h-7 sm:w-8 sm:h-8 object-contain" />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

            </div>
        </div>
    </section>
    <!-- SECTION 2: Full Picture / Features (Gradient Blue Section) -->
    <section
        class="w-full bg-[linear-gradient(0deg,#000814_0%,#00162E_29.81%,#003B99_54.81%,#528DFF_100%)] text-white pt-16 md:pt-24 pb-20 md:pb-32 relative overflow-hidden -mt-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 text-center relative z-10">
            <!-- Headers -->
            <h2
                class="font-tight font-semibold text-center max-w-4xl mx-auto text-3xl sm:text-4xl md:text-[48px] leading-[120%] tracking-[-0.04em]">
                Most banks show you a statement.</h2>
            <h2
                class="font-tight font-semibold text-center max-w-4xl mx-auto text-3xl sm:text-4xl md:text-[48px] leading-[120%] tracking-[-0.04em] mt-4">
                Rex shows you the <span class="underline decoration-sky-300 underline-offset-4">full picture.</span>
            </h2>
            <p
                class="font-['Inter_Tight'] text-sky-100 max-w-2xl mx-auto text-center mt-4 text-sm sm:text-[18px] leading-[140%] tracking-[-0.02em]">
                AI isn't a bolted on feature. It's the architecture Rex is built on; across every segment, product, and
                recommendation.
            </p>

            <!-- Grid Layout (3-Column Layout on lg Screens) -->
            <div
                class="mt-12 md:mt-16 max-w-6xl mx-auto grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2 sm:gap-3 text-left">

                <!-- Card 1: Conversational Banking -->
                <div
                    class="bg-white text-slate-900 rounded-[12px] sm:rounded-[12px] p-6 sm:p-8 shadow-xl flex flex-col justify-between hover:translate-y-[-4px] transition duration-300 min-h-[380px]">
                    <img src="{{ asset('site/images/home/conversation-bank.svg') }}" alt="Conversational Banking"
                        class="w-full h-auto rounded-[12px]" />
                    <div class="mt-6">
                        <h3
                            class="text-xl sm:text-2xl font-semibold leading-[120%] tracking-[-0.02em] text-black rounded-lg py-1 inline-block">
                            Conversational Banking
                        </h3>
                        <p
                            class="mt-2 font-['Inter_Tight'] text-sm sm:text-base font-normal leading-[140%] tracking-[-0.02em] text-[#666D80]">
                            From instant balance updates to live transaction alerts, we keep your finances up to speed —
                            no delays, no surprises.
                        </p>
                    </div>
                </div>

                <!-- Card 2: Tailored for Everyone -->
                <div
                    class="bg-white text-slate-900 rounded-[12px] sm:rounded-[12px] p-6 sm:p-8 shadow-xl flex flex-col justify-between hover:translate-y-[-4px] transition duration-300 min-h-[380px]">
                    <img src="{{ asset('site/images/home/tailored-for-everyone.svg') }}" alt="Tailored for Everyone"
                        class="w-full h-auto rounded-[12px]" />
                    <div class="mt-6">
                        <h3
                            class="text-xl sm:text-2xl font-semibold leading-[120%] tracking-[-0.02em] text-black rounded-lg py-1 inline-block">
                            Tailored for Everyone
                        </h3>
                        <p
                            class="mt-2 font-['Inter_Tight'] text-sm sm:text-base font-normal leading-[140%] tracking-[-0.02em] text-[#666D80]">
                            Whether you're managing personal money, running a business, or budgeting with a partner —
                            we've got you covered.
                        </p>
                    </div>
                </div>

                <!-- Card 3: Become a Merchant -->
                <div
                    class="bg-white text-slate-900 rounded-[12px] sm:rounded-[12px] p-6 sm:p-8 shadow-xl flex flex-col justify-between hover:translate-y-[-4px] transition duration-300 min-h-[380px]">
                    <img src="{{ asset('site/images/home/b-merchant.svg') }}" alt="Become a Merchant"
                        class="w-full h-auto rounded-[12px]" />
                    <div class="mt-6">
                        <h3
                            class="text-xl sm:text-2xl font-semibold leading-[120%] tracking-[-0.02em] text-black rounded-lg py-1 inline-block">
                            Become a Merchant in Minutes
                        </h3>
                        <p
                            class="mt-2 font-['Inter_Tight'] text-sm sm:text-base font-normal leading-[140%] tracking-[-0.02em] text-[#666D80]">
                            Open your merchant account yourself. No branch visits, paperwork, or waiting for an agent.
                        </p>
                    </div>
                </div>

                <!-- Card 4: Build with Rex APIs -->
                <div
                    class="bg-white text-slate-900 rounded-[12px] sm:rounded-[12px] p-6 sm:p-8 shadow-xl flex flex-col justify-between hover:translate-y-[-4px] transition duration-300 min-h-[380px]">
                    <img src="{{ asset('site/images/home/build-rex.svg') }}" alt="Build with Rex APIs"
                        class="w-full h-auto rounded-[12px]" />
                    <div class="mt-6">
                        <h3
                            class="text-xl sm:text-2xl font-semibold leading-[120%] tracking-[-0.02em] text-black rounded-lg py-1 inline-block">
                            Build with Rex APIs
                        </h3>
                        <p
                            class="mt-2 font-['Inter_Tight'] text-sm sm:text-base font-normal leading-[140%] tracking-[-0.02em] text-[#666D80]">
                            Get instant sandbox access and start integrating with our developer platform right away.
                        </p>
                    </div>
                </div>

                <!-- Card 5: Debit Cards Stack Mockup -->
                <div
                    class="bg-white text-slate-900 rounded-[12px] sm:rounded-[12px] p-6 sm:p-8 shadow-xl flex flex-col justify-between hover:translate-y-[-4px] transition duration-300 min-h-[380px]">
                    <img src="{{ asset('site/images/home/cards-content.svg') }}" alt="Rex Cards"
                        class="w-full h-auto rounded-[12px]" />
                </div>

                <!-- Card 6: Licensed & Secure -->
                <div
                    class="bg-white text-slate-900 rounded-[12px] sm:rounded-[12px] p-6 sm:p-8 shadow-xl flex flex-col justify-between hover:translate-y-[-4px] transition duration-300 min-h-[380px]">
                    <img src="{{ asset('site/images/home/bank-confidence.svg') }}" alt="Bank with confidence"
                        class="w-full h-auto rounded-[12px]" />
                    <div class="mt-6">
                        <h3
                            class="text-xl sm:text-2xl font-semibold leading-[120%] tracking-[-0.02em] text-black rounded-lg py-1 inline-block">
                            Licensed & Secure
                        </h3>
                        <p
                            class="mt-2 font-['Inter_Tight'] text-sm sm:text-base font-normal leading-[140%] tracking-[-0.02em] text-[#666D80]">
                            Fully regulated and insured, ensuring that your savings and active investments remain
                            protected at all times.
                        </p>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- SECTION 3: Everything your money needs (Dark Section) -->
    <section class="w-full bg-[#000814] text-white pt-20 md:pt-28 pb-24 md:pb-32 relative overflow-hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6">

            <!-- Header Group -->
            <div class="flex flex-col gap-6 md:gap-8 pb-8 md:pb-12">
                <div class="space-y-4 md:space-y-6">
                    <h2
                        class="text-3xl sm:text-4xl md:text-[48px] font-semibold tracking-tight leading-[120%] text-white">
                        <p class="mt-2">Everything your money needs.</p>

                    </h2>
                    <h2>
                        <p> <span class="text-2xl sm:text-3xl md:text-[48px] font-semibold leading-[120%]">For every
                                kind of user.</span></p>
                    </h2>
                    <p class="text-sm sm:text-base md:text-lg text-white/80 max-w-3xl leading-relaxed">
                        One Rex account. All the tools to send, save, spend, accept payments, borrow, and build.
                    </p>
                </div>

                <!-- Carousel Controls -->
                <div class="flex items-center gap-4 pt-2">
                    <button id="carousel-prev"
                        class="w-12 h-12 sm:w-14 sm:h-14 rounded-full bg-white flex items-center justify-center hover:bg-slate-100 active:scale-95 transition-all shadow-md cursor-pointer"
                        aria-label="Previous slide">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6 text-slate-950" fill="none" stroke="currentColor"
                            stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                    </button>
                    <button id="carousel-next"
                        class="w-12 h-12 sm:w-14 sm:h-14 rounded-full bg-white flex items-center justify-center hover:bg-slate-100 active:scale-95 transition-all shadow-md cursor-pointer"
                        aria-label="Next slide">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6 text-slate-950" fill="none" stroke="currentColor"
                            stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Horizontal Carousel -->
            <div id="carousel-container"
                class="mt-8 md:mt-12 flex gap-2 sm:gap-3 overflow-x-auto no-scrollbar pb-6 snap-x snap-mandatory scroll-smooth">

                <!-- Slide Card 1: Spend & Pay -->
                <div
                    class="w-full min-w-[280px] sm:min-w-[320px] md:min-w-[500px] max-w-[500px] bg-white text-slate-900 rounded-[12px] sm:rounded-[12px] p-6 sm:p-8 pb-0 shadow-xl flex flex-col justify-between hover:translate-y-[-4px] transition duration-300 snap-start overflow-hidden shrink-0">
                    <div>
                        <h3 class="text-2xl sm:text-[32px] font-semibold leading-[120%] tracking-[-0.02em] text-black">
                            Spend & Pay</h3>
                        <p class="mt-3 text-sm text-[#666D80] leading-relaxed">
                            From transfers and bill payments to cards and everyday spending, Rex gives you everything
                            you need to move money quickly, securely, and effortlessly.
                        </p>

                        <div class="flex flex-wrap gap-2.5 mt-6 mb-8">
                            <a href="#"
                                class="inline-flex items-center gap-1 bg-[#E0ECFF] hover:bg-[#cbe0ff] text-[#003B99] font-semibold text-xs px-4 py-2.5 rounded-lg transition">
                                Payments <span class="text-[14px]">→</span>
                            </a>
                            <a href="#"
                                class="inline-flex items-center gap-1 bg-[#A175FF33] hover:bg-[#f3e8ff] text-[#59359C] font-semibold text-xs px-4 py-2.5 rounded-lg transition">
                                Bills <span class="text-[14px]">→</span>
                            </a>
                            <a href="#"
                                class="inline-flex items-center gap-1 bg-[#34C75933] hover:bg-[#dcfce7] text-[#158348] font-semibold text-xs px-4 py-2.5 rounded-lg transition">
                                Rex Card <span class="text-[14px]">→</span>
                            </a>
                        </div>
                    </div>

                    <div class="h-auto overflow-hidden">
                        <img src="{{ asset('site/images/home/Content.webp') }}" alt="Rex Spend and Pay Preview"
                            class="w-full h-auto object-contain translate-y-1" />
                    </div>
                </div>

                <!-- Slide Card 2: Save & Invest -->
                <div
                    class="w-full min-w-[280px] sm:min-w-[320px] md:min-w-[500px] max-w-[500px] bg-white text-slate-900 rounded-[12px] sm:rounded-[12px] p-6 sm:p-8 pb-0 shadow-xl flex flex-col justify-between hover:translate-y-[-4px] transition duration-300 snap-start overflow-hidden shrink-0">
                    <div>
                        <h3 class="text-2xl sm:text-[32px] font-semibold leading-[120%] tracking-[-0.02em] text-black">
                            Save & Invest</h3>
                        <p class="mt-3 text-sm text-[#666D80] leading-relaxed">
                            Save for tomorrow, lock funds, or put your cash to work automatically with high-interest
                            yields and customized automated savings targets.
                        </p>

                        <div class="flex flex-wrap gap-2.5 mt-6 mb-8">
                            <a href="#"
                                class="inline-flex items-center gap-1 bg-[#E0ECFF] hover:bg-[#cbe0ff] text-indigo-600 font-semibold text-xs px-4 py-2.5 rounded-lg transition">
                                RexSave <span class="text-[14px]">→</span>
                            </a>
                            <a href="#"
                                class="inline-flex items-center gap-1 bg-[#A175FF33] hover:bg-[#f3e8ff] text-[#59359C] font-semibold text-xs px-4 py-2.5 rounded-lg transition">
                                RexVault <span class="text-[14px]">→</span>
                            </a>
                        </div>
                    </div>

                    <div class="h-auto overflow-hidden">
                        <img src="{{ asset('site/images/home/save-invest.svg') }}" alt="Save and Invest Preview"
                            class="w-full h-auto object-contain translate-y-1" />
                    </div>
                </div>

                <!-- Slide Card 3: Access Credit -->
                <div
                    class="w-full min-w-[280px] sm:min-w-[320px] md:min-w-[500px] max-w-[500px] bg-white text-slate-900 rounded-[12px] sm:rounded-[12px] p-6 sm:p-8 pb-0 shadow-xl flex flex-col justify-between hover:translate-y-[-4px] transition duration-300 snap-start overflow-hidden shrink-0">
                    <div>
                        <h3 class="text-2xl sm:text-[32px] font-semibold leading-[120%] tracking-[-0.02em] text-black">
                            Access Credit</h3>
                        <p class="mt-3 text-sm text-[#666D80] leading-relaxed">
                            Access dynamic overdraft lines, personal emergency cash loans, and flexible BNPL financing
                            solutions completely stress-free.
                        </p>

                        <div class="flex flex-wrap gap-2.5 mt-6 mb-8">
                            <a href="#"
                                class="inline-flex items-center gap-1 bg-[#A175FF33] hover:bg-[#f3e8ff] text-[#59359C] font-semibold text-xs px-4 py-2.5 rounded-lg transition">
                                RexFlex <span class="text-[14px]">→</span>
                            </a>
                            <a href="#"
                                class="inline-flex items-center gap-1 bg-[#E0ECFF] hover:bg-[#cbe0ff] text-[#003B99] font-semibold text-xs px-4 py-2.5 rounded-lg transition">
                                BNPL <span class="text-[14px]">→</span>
                            </a>
                        </div>
                    </div>

                    <div class="h-auto overflow-hidden">
                        <img src="{{ asset('site/images/home/access-credit.svg') }}" alt="Access Credit Preview"
                            class="w-full h-auto object-contain translate-y-1" />
                    </div>
                </div>

                <!-- Slide Card 4: For Business -->
                <div
                    class="w-full min-w-[280px] sm:min-w-[320px] md:min-w-[500px] max-w-[500px] bg-white text-slate-900 rounded-[12px] sm:rounded-[12px] p-6 sm:p-8 pb-0 shadow-xl flex flex-col justify-between hover:translate-y-[-4px] transition duration-300 snap-start overflow-hidden shrink-0">
                    <div>
                        <h3 class="text-2xl sm:text-[32px] font-semibold leading-[120%] tracking-[-0.02em] text-black">
                            For Business</h3>
                        <p class="mt-3 text-sm text-[#666D80] leading-relaxed">
                            Power up your business operations. Issue employee cards, accept global payments seamlessly,
                            and run payroll on autopilot.
                        </p>

                        <div class="flex flex-wrap gap-2.5 mt-6 mb-8">
                            <a href="#"
                                class="inline-flex items-center gap-1 bg-[#E0ECFF] hover:bg-[#cbe0ff] text-[#003B99] font-semibold text-xs px-4 py-2.5 rounded-lg transition">
                                Merchant Onboarding <span class="text-[14px]">→</span>
                            </a>
                            <a href="#"
                                class="inline-flex items-center gap-1 bg-[#A175FF33] hover:bg-[#f3e8ff] text-[#59359C] font-semibold text-xs px-4 py-2.5 rounded-lg transition">
                                Merchant POS <span class="text-[14px]">→</span>
                            </a>
                        </div>
                    </div>

                    <div class="h-auto overflow-hidden">
                        <img src="{{ asset('site/images/home/business.svg') }}" alt="Business Preview"
                            class="w-full h-auto object-contain translate-y-1" />
                    </div>
                </div>

                <!-- Slide Card 5: Build with Rex -->
                <div
                    class="w-full min-w-[280px] sm:min-w-[320px] md:min-w-[500px] max-w-[500px] bg-white text-slate-900 rounded-[12px] sm:rounded-[12px] p-6 sm:p-8 pb-0 shadow-xl flex flex-col justify-between hover:translate-y-[-4px] transition duration-300 snap-start overflow-hidden shrink-0">
                    <div>
                        <h3 class="text-2xl sm:text-[32px] font-semibold leading-[120%] tracking-[-0.02em] text-black">
                            Build with Rex</h3>
                        <p class="mt-3 text-sm text-[#666D80] leading-relaxed">
                            Integrate state-of-the-art payment processing, dynamic virtual wallets, and secure financial
                            features using our clean developer API suite.
                        </p>

                        <div class="flex flex-wrap gap-2.5 mt-6 mb-8">
                            <a href="#"
                                class="inline-flex items-center gap-1 bg-[#E0ECFF] hover:bg-[#cbe0ff] text-[#003B99] font-semibold text-xs px-4 py-2.5 rounded-lg transition">
                                Rex BaaS <span class="text-[14px]">→</span>
                            </a>
                            <a href="#"
                                class="inline-flex items-center gap-1 bg-[#A175FF33] hover:bg-[#f3e8ff] text-[#59359C] font-semibold text-xs px-4 py-2.5 rounded-lg transition">
                                Rex APIs <span class="text-[14px]">→</span>
                            </a>
                        </div>
                    </div>

                    <div class="h-auto overflow-hidden">
                        <img src="{{ asset('site/images/home/for-rex.svg') }}" alt="Build with Rex Preview"
                            class="w-full h-auto object-contain translate-y-1" />
                    </div>
                </div>

                <!-- Slide Card 6: Money Intelligence -->
                <div
                    class="w-full min-w-[280px] sm:min-w-[320px] md:min-w-[500px] max-w-[500px] bg-white text-slate-900 rounded-[12px] sm:rounded-[12px] p-6 sm:p-8 pb-0 shadow-xl flex flex-col justify-between hover:translate-y-[-4px] transition duration-300 snap-start overflow-hidden shrink-0">
                    <div>
                        <h3 class="text-2xl sm:text-[32px] font-semibold leading-[120%] tracking-[-0.02em] text-black">
                            Money Intelligence</h3>
                        <p class="mt-3 text-sm text-[#666D80] leading-relaxed">
                            Launch financial products faster with Rex's Banking-as-a-Service platform. Get instant
                            sandbox access, powerful APIs, and the tools developers need.
                        </p>

                        <div class="flex flex-wrap gap-2.5 mt-6 mb-8">
                            <a href="#"
                                class="inline-flex items-center gap-1 bg-[#E0ECFF] hover:bg-[#cbe0ff] text-[#003B99] font-semibold text-xs px-4 py-2.5 rounded-lg transition">
                                Budgeting <span class="text-[14px]">→</span>
                            </a>
                            <a href="#"
                                class="inline-flex items-center gap-1 bg-[#A175FF33] hover:bg-[#f3e8ff] text-[#59359C] font-semibold text-xs px-4 py-2.5 rounded-lg transition">
                                Cashflow Intelligence <span class="text-[14px]">→</span>
                            </a>
                        </div>
                    </div>

                    <div class="h-auto overflow-hidden">
                        <img src="{{ asset('site/images/home/coming-soon.svg') }}" alt="Money Intelligence Preview"
                            class="w-full h-auto object-contain translate-y-1" />
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- SECTION 4: Onboarding Flow (Up and running in minutes) -->
    <section
        class="w-full bg-[linear-gradient(0deg,#FFFFFF_0%,#528DFF_21.15%,#003B99_45.19%,#00162E_70.19%,#000814_100%)] text-white pt-20 md:pt-28 pb-24 md:pb-36 relative overflow-hidden">
        <div
            class="absolute right-0 top-1/2 -translate-y-1/2 w-[300px] sm:w-[600px] h-[300px] sm:h-[600px] bg-blue-600/10 rounded-full blur-[150px] -z-10">
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            <div class="max-w-3xl mb-12 sm:mb-16">
                <h2
                    class="text-3xl sm:text-4xl md:text-5xl lg:text-[48px] font-semibold tracking-[-0.04em] leading-[120%] text-white">
                    Up and running in minutes.
                </h2>
                <p class="mt-4 sm:mt-6 text-base sm:text-lg text-white font-normal leading-[140%] tracking-[-0.02em]">
                    No branch. No queue. No long forms. Under 3 minutes from download to first transaction.
                </p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">

                <div class="lg:col-span-6 grid grid-cols-1 sm:grid-cols-2 gap-6">

                    <div
                        class="bg-white text-slate-900 rounded-[12px] p-6 sm:p-8 flex flex-col justify-between shadow-xl min-h-[220px] sm:min-h-[240px] hover:translate-y-[-4px] transition duration-300">
                        <div
                            class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center mb-6">
                            <img src="{{ asset('site/images/home/download.svg') }}" alt="Download icon"
                                class="w-24 h-24" />
                        </div>
                        <div>
                            <h3
                                class="font-sans font-semibold text-xl sm:text-2xl leading-[120%] tracking-[-0.04em] text-black">
                                Download RexAfrica</h3>
                            <p
                                class="mt-2.5 text-sm font-sans font-normal leading-[140%] tracking-[-0.02em] text-[#666D80]">
                                Get started in minutes with the Rex app, available free on the App Store and Google
                                Play.
                            </p>
                        </div>
                    </div>

                    <div
                        class="bg-white text-slate-900 rounded-[12px] p-6 sm:p-8 flex flex-col justify-between shadow-xl min-h-[220px] sm:min-h-[240px] hover:translate-y-[-4px] transition duration-300">
                        <div
                            class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center mb-6">
                            <img src="{{ asset('site/images/home/account.svg') }}" alt="Account icon"
                                class="w-12 h-12" />
                        </div>
                        <div>
                            <h3
                                class="font-sans font-semibold text-xl sm:text-2xl leading-[120%] tracking-[-0.04em] text-black">
                                Create Account</h3>
                            <p
                                class="mt-2.5 text-sm font-sans font-normal leading-[140%] tracking-[-0.02em] text-[#666D80]">
                                Sign up with your phone number or email and verify your OTP in under two minutes.
                            </p>
                        </div>
                    </div>

                    <div
                        class="bg-white text-slate-900 rounded-[12px] p-6 sm:p-8 flex flex-col justify-between shadow-xl min-h-[220px] sm:min-h-[240px] hover:translate-y-[-4px] transition duration-300">
                        <div
                            class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center mb-6">
                            <img src="{{ asset('site/images/home/identity.svg') }}" alt="Identity icon"
                                class="w-12 h-12" />
                        </div>
                        <div>
                            <h3
                                class="font-sans font-semibold text-xl sm:text-2xl leading-[120%] tracking-[-0.04em] text-black">
                                Verify Identity</h3>
                            <p
                                class="mt-2.5 text-sm font-sans font-normal leading-[140%] tracking-[-0.02em] text-[#666D80]">
                                Complete a quick BVN or NIN verification with a selfie to secure your account.
                            </p>
                        </div>
                    </div>

                    <div
                        class="bg-white text-slate-900 rounded-[12px] p-6 sm:p-8 flex flex-col justify-between shadow-xl min-h-[220px] sm:min-h-[240px] hover:translate-y-[-4px] transition duration-300">
                        <div
                            class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center mb-6">
                            <img src="{{ asset('site/images/home/bank.svg') }}" alt="Bank icon" class="w-12 h-12" />
                        </div>
                        <div>
                            <h3
                                class="font-sans font-semibold text-xl sm:text-2xl leading-[120%] tracking-[-0.04em] text-black">
                                Start banking</h3>
                            <p
                                class="mt-2.5 text-sm font-sans font-normal leading-[140%] tracking-[-0.02em] text-[#666D80]">
                                Send money, save, pay bills—or onboard as a merchant or developer and unlock even more
                                with Rex.
                            </p>
                        </div>
                    </div>

                </div>

                <div class="lg:col-span-6 flex justify-center relative mt-8 lg:mt-0">
                    <div class="absolute inset-0 bg-blue-600/25 blur-[130px] rounded-full"></div>

                    <img src="{{ asset('site/images/home/phone-image-balance.svg') }}" alt="Create Account Phone Mockup"
                        class="w-full max-w-[360px] sm:max-w-lg md:max-w-xl lg:max-w-[540px] h-auto max-h-[800px] object-contain relative z-10" />
                </div>

            </div>

        </div>
    </section>

    <!-- SECTION 5: Rex for Business (Light Section) -->
    <section class="w-full bg-white text-slate-900 pt-16 md:pt-24 pb-24 md:pb-32 relative overflow-hidden">
        <div
            class="absolute -left-[10%] top-[20%] w-[300px] sm:w-[500px] h-[300px] sm:h-[500px] bg-blue-100/40 rounded-full blur-[120px] -z-10">
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-16 items-center">

                <div class="lg:col-span-6 flex justify-center lg:justify-start relative">
                    <div class="relative w-full max-w-[320px] sm:max-w-[380px] md:max-w-[420px]">
                        <img src="{{ asset('site/images/home/phone.svg') }}" alt="Businesses Screen"
                            class="w-full h-auto object-contain" />
                    </div>
                </div>

                <div class="lg:col-span-6 space-y-6 md:space-y-8 text-left">
                    <h2
                        class="text-3xl sm:text-4xl lg:text-[48px] font-semibold leading-[120%] tracking-[-0.04em] text-[#1E2022]">
                        Running a business?<br>
                        <span>Rex handles both.</span>
                    </h2>

                    <p class="text-base sm:text-lg font-normal leading-[140%] tracking-[-0.02em] text-[#36393F]">
                        Stop switching between banking apps. With Rex, your personal and business accounts live under
                        one login, making it easy to stay in control of your finances. Every transfer is protected with
                        account name confirmation, and when it's time to grow, you can access business financing—from
                        working capital to invoice discounting and contract financing.
                    </p>

                    <div class="pt-2">
                    </div>
                </div>

            </div>
        </div>
    </section>



    @include('site.new.layout.prefooterbank', [
        'title' => 'The bank that thinks with you.',
        'description' =>
            'Free to open. No monthly fees. No hidden charges.<br class="hidden sm:inline" /> Smarter banking built for how Nigerians actually live and work.',
    ])

    <!-- SECTION 7: Footer -->
    @include('site.new.layout.footer')

    <!-- Interactive Carousel Script -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const container = document.getElementById('carousel-container');
            const prevBtn = document.getElementById('carousel-prev');
            const nextBtn = document.getElementById('carousel-next');

            if (container && prevBtn && nextBtn) {
                const scrollAmount = 520;
                let autoScrollInterval;

                // Manual controls
                prevBtn.addEventListener('click', () => {
                    container.scrollBy({
                        left: -scrollAmount,
                        behavior: 'smooth'
                    });
                    resetAutoScroll();
                });

                nextBtn.addEventListener('click', () => {
                    scrollNextCard();
                    resetAutoScroll();
                });

                // Auto-scroll logic
                function scrollNextCard() {
                    // If it reaches the end, loop back to the start
                    if (container.scrollLeft + container.clientWidth >= container.scrollWidth - 10) {
                        container.scrollTo({
                            left: 0,
                            behavior: 'smooth'
                        });
                    } else {
                        container.scrollBy({
                            left: scrollAmount,
                            behavior: 'smooth'
                        });
                    }
                }

                function startAutoScroll() {
                    autoScrollInterval = setInterval(scrollNextCard, 6000); // Changes card every 4 seconds
                }

                function resetAutoScroll() {
                    clearInterval(autoScrollInterval);
                    startAutoScroll();
                }

                // Pause auto-scroll when user hovers over the carousel section
                container.addEventListener('mouseenter', () => clearInterval(autoScrollInterval));
                container.addEventListener('mouseleave', () => startAutoScroll());

                // Initialize auto-scroll
                startAutoScroll();
            }
        });
    </script>
</body>

</html>
