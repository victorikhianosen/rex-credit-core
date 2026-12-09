<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">

<head>
    <link rel="icon" href="{{ asset('site/favicon.ico') }}" sizes="any">
    <link rel="icon" href="{{ asset('site/favicon.svg') }}" type="image/svg+xml">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Rex Africa - Credit that fits your life and your business.</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter-tight:400,500,600,700,800" rel="stylesheet" />

    <!-- Alpine.js Core + Collapse Plugin (plugin must load BEFORE core) -->
    <script defer src="https://cdn.jsdelivr.net/npm/@alpinejs/collapse@3.x.x/dist/cdn.min.js"></script>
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
                        rexNavy: '#031540',
                        rexBlue: '#0066ff',
                        rexSky: '#38bdf8',
                    }
                }
            }
        }
    </script>

    <style>
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }

        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }

        [x-cloak] {
            display: none !important;
        }

        input[type="range"] {
            -webkit-appearance: none;
            appearance: none;
            height: 8px;
            border-radius: 9999px;
            outline: none;
        }

        input[type="range"]::-webkit-slider-thumb {
            -webkit-appearance: none;
            appearance: none;
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background: #FFA412;
            cursor: pointer;
            border: 3px solid #ffffff;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.3);
        }

        input[type="range"]::-moz-range-thumb {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background: #FFA412;
            cursor: pointer;
            border: 3px solid #ffffff;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.3);
        }
    </style>
    @include('site.new.layout.appsflyer')
</head>

<body
    class="text-slate-200 antialiased font-sans min-h-screen w-full bg-gradient-to-b from-white via-[#e8f1ff] to-[#cbe0ff]">

    <!-- ============================= -->
    <!-- HERO: Credit that fits your life and your business -->
    <!-- ============================= -->
    <div class="bg-gradient-to-b from-[#eaf2ff] via-[#dbe8ff] to-[#c8dcff]">

        <!-- Navigation Bar -->
        @include('site.new.layout.navbar')

        <section class="max-w-7xl mx-auto px-4 sm:px-6 pt-8 sm:pt-12 pb-16 lg:pt-16 lg:pb-24 relative">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">

                <!-- Left Column: Copy & CTAs -->
                <div class="lg:col-span-6 space-y-5 sm:space-y-6 text-left z-10">

                    <!-- Badge -->
                    <span
                        class="inline-block bg-white/80 backdrop-blur-sm text-slate-600 text-xs font-semibold px-4 py-1.5 rounded-full border border-slate-200/80 shadow-xs">
                        RexCredit
                    </span>

                    <!-- Main Heading -->
                    <h1
                        class="text-4xl sm:text-4xl lg:text-5xl font-semibold text-[#031c4f] tracking-tight leading-[1.15]">
                        Credit that fits your life<br class="hidden sm:inline" />
                        and <span class="text-[#0066ff]">your business.</span>
                    </h1>

                    <!-- Subtitle -->
                    <p class="text-[#36393F] text-sm sm:text-base font-normal max-w-md leading-relaxed">
                        Whether you need financing for yourself or funding to keep your business moving, Rex Credit
                        gives you access to financing options designed around your needs.
                    </p>

                    <!-- CTA Buttons -->
                    <div class="flex flex-wrap items-center gap-3 sm:gap-4 pt-2">
                        <a href="#"
                            class="bg-[#031c4f] text-white text-sm font-semibold px-5 py-3 rounded-xl hover:bg-[#052161] transition shadow-md">
                            I Need Personal Credit
                        </a>
                        <a href="{{ url('/rexcredit/business') }}"
                            class="bg-white text-[#031c4f] text-sm font-semibold px-5 py-3 rounded-xl border border-slate-200 hover:bg-slate-50 transition shadow-xs">
                            I Need Business Credit
                        </a>
                    </div>
                </div>

                <!-- Right Column: Two Person Images + Chat Bubbles -->
                <div
                    class="lg:col-span-6 relative flex justify-center lg:justify-end items-start mt-10 lg:mt-0 min-h-[280px] sm:min-h-[340px]">

                    <!-- Image 1: Business Owner (top-left, smaller) -->
                    <div class="absolute top-0 left-0 sm:left-4 lg:left-8 w-32 sm:w-40 lg:w-44 z-10">
                        <img src="{{ asset('site/images/home/rexcredit2.png') }}" alt="Salary Earner"
                            class="w-full h-full object-cover rounded-[12px] overflow-hidden shadow-xl border-4 border-white aspect-[4/5] bg-slate-100 flex items-center justify-center" />

                        <!-- Chat Bubble: Business Loans -->
                        <div
                            class="absolute -right-36 sm:-right-36 top-4 bg-white rounded-xl shadow-lg px-3 py-2 flex items-center gap-1.5 border border-slate-100 whitespace-nowrap">
                            <div
                                class="w-4 h-4 sm:w-5 sm:h-5 rounded-full bg-emerald-500 flex items-center justify-center shrink-0">
                                <svg class="w-3 h-3 sm:w-4 sm:h-4 text-white" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3"
                                        d="M5 13l4 4L19 7" />
                                </svg>
                            </div>
                            <div>
                                <div class="text-[9px] sm:text-[10px] font-semibold text-slate-900">Business Loans</div>
                                <div class="text-[7px] sm:text-[8px] font-medium text-slate-500">Funds have been sent to
                                    your account.</div>
                            </div>
                        </div>
                    </div>

                    <!-- Image 2: Salary Earner (bottom-right, larger) -->
                    <div class="absolute top-16 sm:top-20 right-0 sm:right-2 lg:right-4 w-40 sm:w-48 lg:w-56 z-20">
                        <!--<div class="rounded-[12px] overflow-hidden shadow-xl border-4 border-white aspect-[4/5] bg-slate-100 flex items-center justify-center">
                            <span class="text-4xl" aria-hidden="true">
                                <img src="{{ asset('site/images/home/rexcredit1.png') }}" alt="Salary Earner" class="w-full h-full object-cover" />
                            </span>
                        </div>-->

                        <img src="{{ asset('site/images/home/rexcredit1.png') }}" alt="Salary Earner"
                            class="w-full h-full object-cover rounded-[12px] overflow-hidden shadow-xl border-4 border-white aspect-[4/5] bg-slate-100 flex items-center justify-center" />
                        <!-- Chat Bubble: Personal Loans -->
                        <div
                            class="absolute -left-16 sm:-left-10 top-24 sm:top-24 bg-white rounded-xl shadow-lg px-3 py-2 flex items-center gap-1.5 border border-slate-100 whitespace-nowrap">
                            <div
                                class="w-4 h-4 sm:w-5 sm:h-5 rounded-full bg-emerald-500 flex items-center justify-center shrink-0">
                                <svg class="w-3 h-3 sm:w-4 sm:h-4 text-white" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3"
                                        d="M5 13l4 4L19 7" />
                                </svg>
                            </div>
                            <div>
                                <div class="text-[9px] sm:text-[10px] font-semibold text-slate-900">Personal Loans</div>
                                <div class="text-[7px] sm:text-[8px] font-medium text-slate-500">₦2,500,000 successfully
                                    disbursed.</div>
                            </div>
                        </div>
                    </div>

                    <!-- Small Circular Avatar Overlapping -->


                    <!-- Spacer to size the relative container -->
                    <div class="w-full h-[280px] sm:h-[340px]" aria-hidden="true"></div>
                </div>

            </div>
        </section>
    </div>


    <!-- ============================= -->
    <!-- SECTION: Financing that works for you -->
    <!-- ============================= -->
    <section class="w-full bg-white py-16 sm:py-24 px-4 sm:px-6 text-slate-900">
        <div class="max-w-6xl mx-auto">

            <!-- Header -->
            <div class="text-center max-w-2xl mx-auto space-y-2 mb-10 sm:mb-14">
                <h2 class="text-4xl sm:text-4xl lg:text-5xl font-semibold tracking-tight text-[#1E2022]">
                    Financing that works for you.
                </h2>
                <p class="text-[#36393F] text-sm sm:text-base font-normal">
                    Choose the financing option that fits what your business needs right now.
                </p>
            </div>

            <!-- 3-Column Financing Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-6">

                <!-- Card 1: Public & Private Sector Loan -->
                <div class="bg-[#dbe8ff] rounded-[12px] p-6 sm:p-7 flex flex-col space-y-5">
                    <div>
                        <span
                            class="inline-block bg-white/70 text-[#1e40af] text-[10px] font-semibold tracking-wider uppercase px-3 py-1.5 rounded-md">
                            Public &amp; Private Sector Loan
                        </span>
                    </div>
                    <div class="w-11 h-11 rounded-full bg-white flex items-center justify-center shadow-xs">
                        <span class="text-lg" aria-hidden="true">
                            <img src="{{ asset('site/images/home/interest.png') }}" alt="Working Capital Icon"
                                class="w-6 h-6 object-contain" />
                        </span>
                    </div>
                    <div class="space-y-1 flex-1">
                        <h3 class="text-lg sm:text-xl font-semibold text-slate-900 tracking-tight">Built for public
                            &amp; private sector workers.</h3>
                        <p class="text-xs sm:text-sm text-slate-600 font-medium leading-relaxed">
                            For eligible government employees, civil servants, MDAs and public sector workers looking
                            for personal financing.
                        </p>
                    </div>
                    <a href="{{ url('rexcredit/public-loan') }}"
                        class="inline-block bg-[#031c4f] text-white text-xs sm:text-sm font-semibold px-4 py-2.5 rounded-xl hover:bg-[#052161] transition text-center">
                        Apply for Private/Public Sector Loan
                    </a>
                </div>

                <!-- Card 2: Personal Loan -->
                <div class="bg-[#e9dfff] rounded-[12px] p-6 sm:p-7 flex flex-col space-y-5">
                    <div>
                        <span
                            class="inline-block bg-white/70 text-[#6b21a8] text-[10px] font-semibold tracking-wider uppercase px-3 py-1.5 rounded-md">
                            Personal Loan
                        </span>
                    </div>
                    <div class="w-11 h-11 rounded-full bg-white flex items-center justify-center shadow-xs">
                        <span class="text-lg" aria-hidden="true">
                            <img src="{{ asset('site/images/home/rupee.png') }}" alt="Working Capital Icon"
                                class="w-6 h-6 object-contain" />
                        </span>
                    </div>
                    <div class="space-y-1 flex-1">
                        <h3 class="text-lg sm:text-xl font-semibold text-slate-900 tracking-tight">When you need extra
                            financial room.</h3>
                        <p class="text-xs sm:text-sm text-slate-600 font-medium leading-relaxed">
                            For eligible private-sector employees, salaried individuals and self-employed professionals
                            who need financing for their personal needs.
                        </p>
                    </div>
                    <a href="{{ url('rexcredit/personal-loan') }}"
                        class="inline-block bg-[#6b21a8] text-white text-xs sm:text-sm font-semibold px-4 py-2.5 rounded-xl hover:bg-[#581c87] transition text-center">
                        Apply for Personal Loan
                    </a>
                </div>

                <!-- Card 3: Buy Now, Pay Later -->
                <div class="bg-[#fdead0] rounded-[12px] p-6 sm:p-7 flex flex-col space-y-5">
                    <div>
                        <span
                            class="inline-block bg-white/70 text-[#92400e] text-[10px] font-semibold tracking-wider uppercase px-3 py-1.5 rounded-md">
                            Buy Now, Pay Later
                        </span>
                    </div>
                    <div class="w-11 h-11 rounded-full bg-white flex items-center justify-center shadow-xs">
                        <span class="text-lg" aria-hidden="true">
                            <img src="{{ asset('site/images/home/money.png') }}" alt="Working Capital Icon"
                                class="w-6 h-6 object-contain" />
                        </span>
                    </div>
                    <div class="space-y-1 flex-1">
                        <h3 class="text-lg sm:text-xl font-semibold text-slate-900 tracking-tight">Get what you need
                            today. Pay over time.</h3>
                        <p class="text-xs sm:text-sm text-slate-600 font-medium leading-relaxed">
                            If you've secured a qualifying contract or LPO but need capital to fulfil it, RexCredit can
                            provide financing designed to help you purchase, produce and deliver.
                        </p>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- ============================= -->
    <!-- SECTION: When life happens, you have options -->
    <!-- ============================= -->
    <section
        class="w-full bg-gradient-to-b from-[#eaf2ff] via-[#c3d9ff] to-[#a9c6ff] py-16 sm:py-24 px-4 sm:px-6 text-slate-900">
        <div class="max-w-5xl mx-auto">

            <!-- Header -->
            <div class="text-center max-w-2xl mx-auto space-y-2 mb-10 sm:mb-14">
                <h2 class="text-3xl sm:text-4xl lg:text-5xl font-semibold tracking-tight text-[#1E2022]">
                    When life happens, you have options.
                </h2>
                <p class="text-[#36393F] text-sm sm:text-base font-normal">
                    Whatever the need, choose the financing option that works for you.
                </p>
            </div>

            <!-- 2x3 Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">

                <!-- Card 1: Unexpected Expenses -->
                <div
                    class="bg-white rounded-[12px] p-6 sm:p-7 text-center space-y-3 shadow-xs hover:shadow-md transition duration-200">
                    <div class="flex items-center justify-center text-3xl sm:text-4xl" aria-hidden="true">
                        <img src="{{ asset('site/images/home/Travel.webp') }}" alt="Travel Icon"
                            class="w-12 h-12 object-contain" />
                    </div>
                    <div class="space-y-1">
                        <h3 class="text-base sm:text-lg font-semibold text-slate-900 tracking-tight">Unexpected
                            Expenses</h3>
                        <p class="text-xs sm:text-sm text-slate-500 font-medium leading-relaxed">
                            Handle an expense that wasn't in the plan.
                        </p>
                    </div>
                </div>

                <!-- Card 2: Bills -->
                <div
                    class="bg-white rounded-[12px] p-6 sm:p-7 text-center space-y-3 shadow-xs hover:shadow-md transition duration-200">
                    <div class="flex items-center justify-center text-3xl sm:text-4xl" aria-hidden="true">
                        <img src="{{ asset('site/images/home/Bill.webp') }}" alt="Bills Icon"
                            class="w-12 h-12 object-contain" />
                    </div>
                    <div class="space-y-1">
                        <h3 class="text-base sm:text-lg font-semibold text-slate-900 tracking-tight">Bills</h3>
                        <p class="text-xs sm:text-sm text-slate-500 font-medium leading-relaxed">
                            Take care of important bills without putting everything else on hold.
                        </p>
                    </div>
                </div>

                <!-- Card 3: Education -->
                <div
                    class="bg-white rounded-[12px] p-6 sm:p-7 text-center space-y-3 shadow-xs hover:shadow-md transition duration-200">
                    <div class="flex items-center justify-center text-3xl sm:text-4xl" aria-hidden="true">
                        <img src="{{ asset('site/images/home/School.webp') }}" alt="Bills Icon"
                            class="w-12 h-12 object-contain" />
                    </div>
                    <div class="space-y-1">
                        <h3 class="text-base sm:text-lg font-semibold text-slate-900 tracking-tight">Education</h3>
                        <p class="text-xs sm:text-sm text-slate-500 font-medium leading-relaxed">
                            Manage school fees and other education-related expenses.
                        </p>
                    </div>
                </div>

                <!-- Card 4: Shopping -->
                <div
                    class="bg-white rounded-[12px] p-6 sm:p-7 text-center space-y-3 shadow-xs hover:shadow-md transition duration-200">
                    <div class="flex items-center justify-center text-3xl sm:text-4xl" aria-hidden="true">
                        <img src="{{ asset('site/images/home/Shopping.webp') }}" alt="Bills Icon"
                            class="w-12 h-12 object-contain" />
                    </div>
                    <div class="space-y-1">
                        <h3 class="text-base sm:text-lg font-semibold text-slate-900 tracking-tight">Shopping</h3>
                        <p class="text-xs sm:text-sm text-slate-500 font-medium leading-relaxed">
                            Get what you need when you need it.
                        </p>
                    </div>
                </div>

                <!-- Card 5: Travel -->
                <div
                    class="bg-white rounded-[12px] p-6 sm:p-7 text-center space-y-3 shadow-xs hover:shadow-md transition duration-200">
                    <div class="flex items-center justify-center text-3xl sm:text-4xl" aria-hidden="true">
                        <img src="{{ asset('site/images/home/Plane.webp') }}" alt="Travel Icon"
                            class="w-12 h-12 object-contain" />
                    </div>
                    <div class="space-y-1">
                        <h3 class="text-base sm:text-lg font-semibold text-slate-900 tracking-tight">Travel</h3>
                        <p class="text-xs sm:text-sm text-slate-500 font-medium leading-relaxed">
                            Fund an important trip without disrupting your plans.
                        </p>
                    </div>
                </div>

                <!-- Card 6: Personal Projects -->
                <div
                    class="bg-white rounded-[12px] p-6 sm:p-7 text-center space-y-3 shadow-xs hover:shadow-md transition duration-200">
                    <div class="flex items-center justify-center text-3xl sm:text-4xl" aria-hidden="true">
                        <img src="{{ asset('site/images/home/Maze.webp') }}" alt="Personal Projects Icon"
                            class="w-12 h-12 object-contain" />
                    </div>
                    <div class="space-y-1">
                        <h3 class="text-base sm:text-lg font-semibold text-slate-900 tracking-tight">Personal Projects
                        </h3>
                        <p class="text-xs sm:text-sm text-slate-500 font-medium leading-relaxed">
                            Put funds toward something you've been planning.
                        </p>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- ============================= -->
    <!-- SECTION: Simple financing. Built around your business. -->
    <!-- ============================= -->
    <section class="w-full bg-rexNavy py-16 sm:py-24 px-4 sm:px-6">
        <div class="max-w-5xl mx-auto">

            <!-- Header -->
            <div class="text-center max-w-2xl mx-auto space-y-2 mb-10 sm:mb-14">
                <h2 class="text-2xl sm:text-3xl lg:text-4xl font-semibold tracking-tight text-white leading-tight">
                    Apply in a few simple steps.
                </h2>
                <p class="text-slate-300 text-sm sm:text-base font-normal leading-relaxed">
                    No instant decisions. Every application is reviewed by a real Rex team.
                </p>
            </div>

            <!-- 2x2 Process Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5">

                <!-- Card 1: Choose your financing -->
                <div class="bg-white/[0.06] border border-white/10 rounded-[12px] p-5 sm:p-6 flex items-start gap-4">
                    <div class="w-10 h-10 rounded-full bg-white flex items-center justify-center shrink-0 text-base">
                        <img src="{{ asset('site/images/home/money.png') }}" alt="Working Capital Icon"
                            class="w-6 h-6 object-contain" />
                    </div>
                    <div class="space-y-1">
                        <h3 class="text-sm sm:text-base font-semibold text-white tracking-tight">Choose your loan</h3>
                        <p class="text-xs sm:text-sm text-slate-300 font-medium leading-relaxed">
                            Select the Personal Credit option that best fits your needs
                        </p>
                    </div>
                </div>

                <!-- Card 2: Complete the application -->
                <div class="bg-white/[0.06] border border-white/10 rounded-[12px] p-5 sm:p-6 flex items-start gap-4">

                    <img src="{{ asset('site/images/home/rexcredit7.png') }}" alt="Working Capital Icon"
                        class="w-10 h-10 rounded-full bg-white flex items-center justify-center shrink-0 text-base" />
                    <div class="space-y-1">
                        <h3 class="text-sm sm:text-base font-semibold text-white tracking-tight">Fill in the
                            application</h3>
                        <p class="text-xs sm:text-sm text-slate-300 font-medium leading-relaxed">
                            Provide the required business, invoice or contract information for assessment.
                        </p>
                    </div>
                </div>

                <!-- Card 3: Submit your application -->
                <div class="bg-white/[0.06] border border-white/10 rounded-[12px] p-5 sm:p-6 flex items-start gap-4">
                    <img src="{{ asset('site/images/home/rexcredit8.png') }}" alt="Working Capital Icon"
                        class="w-10 h-10 rounded-full bg-white flex items-center justify-center shrink-0 text-base" />
                    <div class="space-y-1">
                        <h3 class="text-sm sm:text-base font-semibold text-white tracking-tight">Get assessed.</h3>
                        <p class="text-xs sm:text-sm text-slate-300 font-medium leading-relaxed">
                            We'll review your business activity, transaction value and supporting documentation.
                        </p>
                    </div>
                </div>

                <!-- Card 4: Hear from Rex -->
                <div class="bg-white/[0.06] border border-white/10 rounded-[12px] p-5 sm:p-6 flex items-start gap-4">
                    <img src="{{ asset('site/images/home/rexcredit9.png') }}" alt="Working Capital Icon"
                        class="w-10 h-10 rounded-full bg-white flex items-center justify-center shrink-0 text-base" />
                    <div class="space-y-1">
                        <h3 class="text-sm sm:text-base font-semibold text-white tracking-tight">Hear from Rex</h3>
                        <p class="text-xs sm:text-sm text-slate-300 font-medium leading-relaxed">
                            Our team will review your application and contact your through the email address you
                            provided with an update and next steps
                        </p>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- ============================= -->
    <!-- SECTION: Still wondering how it works? (FAQ) -->
    <!-- ============================= -->
    <section class="w-full bg-white py-16 sm:py-24 px-4 sm:px-6 text-slate-900" x-data="{
        open: 0,
        faqs: [{
                q: 'What happens after I submit my application?',
                a: `Your application is submitted to Rex. Our team reviews the information you provided and contacts you through the email address on your application with an update and next steps.`
            },
            {
                q: 'Is my application approved automatically?',
                a: `No. RexCredit is designed to be collateral-free. Eligibility is based on your account activity, business performance, invoices, or contracts, depending on the financing option you choose.`
            },
            {
                q: 'What is the difference between Personal and Business Credit?',
                a: `You submit an eligible outstanding invoice, and RexCredit advances a portion of its value upfront. Once your customer pays the invoice, the advance and any fees are settled.`
            },
            {
                q: `How does Buy Now, Pay Later work?`,
                a: `You'll need a confirmed contract or Local Purchase Order (LPO) from a credible buyer. RexCredit reviews the contract terms and provides financing to help you deliver on it.`
            },
            {
                q: 'Do I need documents to apply?',
                a: `Our team reviews your application and supporting documents, then contacts you by email with a decision and next steps — typically within a few business days.`
            },
            {
                q: 'How will Rex contact me?',
                a: `Our team reviews your application and supporting documents, then contacts you by email with a decision and next steps — typically within a few business days.`
            },
        ]
    }">
        <div class="max-w-3xl mx-auto">

            <!-- Header -->
            <div class="text-center max-w-2xl mx-auto space-y-2 mb-8 sm:mb-12">
                <h2 class="text-3xl sm:text-4xl lg:text-5xl font-semibold tracking-tight text-[#1E2022]">
                    Still wondering how it works?
                </h2>
                <p class="text-[#36393F] text-sm sm:text-base font-normal">
                    Everything you need to know about applying for Rex Credit
                </p>
            </div>

            <!-- Accordion -->
            <div class="space-y-3 sm:space-y-4">
                <template x-for="(faq, i) in faqs" :key="i">
                    <div class="bg-[#dbe8ff] rounded-[12px] overflow-hidden transition-all duration-200">

                        <!-- Question Row -->
                        <button type="button" @click="open = (open === i ? null : i)"
                            class="w-full flex items-center justify-between gap-4 text-left px-5 py-4 sm:px-7 sm:py-5 cursor-pointer"
                            :aria-expanded="open === i">
                            <span class="text-base sm:text-lg font-semibold text-slate-900" x-text="faq.q"></span>
                            <svg class="w-5 h-5 shrink-0 text-slate-700 transition-transform duration-200"
                                :class="{ 'rotate-180': open === i }" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <!-- Answer Panel -->
                        <div x-show="open === i" x-collapse class="px-5 sm:px-7">
                            <div class="border-t border-slate-300/50 pt-3 pb-5 sm:pb-6">
                                <p class="text-sm sm:text-base text-slate-600 font-medium leading-relaxed"
                                    x-text="faq.a"></p>
                            </div>
                        </div>

                    </div>
                </template>
            </div>

        </div>
    </section>

    <!-- SECTION 7: Final CTA -->
    <section id="download"
        class="w-full bg-gradient-to-b from-blue-900 to-slate-950 text-white py-20 sm:py-28 px-4 sm:px-6 relative overflow-hidden text-center"
        style="background-image: url('{{ asset('site/images/home/bank-background.svg') }}'); background-size: cover; background-position: center;">
        <div
            class="absolute inset-0 bg-[radial-gradient(circle_at_center,rgba(59,130,246,0.15)_0%,transparent_70%)] pointer-events-none">
        </div>

        <div class="max-w-7xl mx-auto relative z-10">
            <div class="max-w-3xl mx-auto space-y-6 sm:space-y-8">
                <h2
                    class="text-3xl sm:text-4xl lg:text-5xl font-inter-tight font-semibold text-white tracking-tight leading-tight">
                    Financing designed <br /> around real needs.
                </h2>

                <p class="text-sm sm:text-base lg:text-lg text-slate-200 max-w-2xl mx-auto leading-relaxed">
                    Tell us what you need and submit your application. Our team will review your <br /> details and get
                    back to you via email.
                </p>

                <div class="flex flex-col sm:flex-row items-center justify-center gap-4 pt-4">
                    <a href="#"
                        class="inline-flex items-center justify-center gap-3 bg-white hover:bg-slate-100 text-slate-900 px-6 py-3.5 rounded-[12px] w-full sm:w-auto min-w-[200px] text-left transition duration-200 shadow-xl">
                        <p class="text-sm font-semibold text-[#003B99] mt-1 leading-none">Get a Personal Loan</p>
                    </a>


                </div>
            </div>
        </div>
    </section>

    @include('site.new.layout.footer')
</body>

</html>
