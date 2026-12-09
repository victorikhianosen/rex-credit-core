@extends('site.layouts.app')

@section('title', 'Personal Loans & Credit in Nigeria | RexFlex')
@section('meta_description', 'Rex Credit is built on your financial behaviour, not just your credit score. Borrow what you have earned and repay on your terms.')
@section('og_title', 'Personal Loans & Credit in Nigeria | RexFlex')
@section('og_description', 'Rex Credit is built on your financial behaviour, not just your credit score. Borrow what you have earned and repay on your terms.')

@section('styles')
    body { background: #fff; }
    .text-navy { color: #081540; }
    .accent-blue { color: #7ab0e8; }
    .section-label {
    font-size: 13px;
    font-weight: 600;
    letter-spacing: 0.04em;
    color: #5b89e5;
    margin-bottom: 12px;
    display: block;
    text-transform: uppercase;
    }
    .cta-section { background: #7399ef; }
    .store-btn {
    display: inline-flex;
    align-items: center;
    gap: 12px;
    background: #111827;
    color: #fff;
    padding: 10px 18px;
    border-radius: 12px;
    text-decoration: none;
    border: 1px solid rgba(255,255,255,0.12);
    transition: background 0.2s;
    }
    .store-btn:hover { background: #1f2937; }
    .store-btn .label-sm { font-size: 11px; color: rgba(255,255,255,0.55); text-transform: uppercase; letter-spacing: 0.5px;
    line-height: 1; margin-bottom: 3px; }
    .store-btn .label-lg { font-size: 17px; font-weight: 600; line-height: 1; }

    .step-item { cursor: pointer; }
    .step-item.active .step-bar { background: #5b89e5; }
    .step-bar { width: 3px; height: 100%; background: #e5e7eb; border-radius: 2px; }

    .faq-item { border-bottom: 1px solid #f0f0f0; }
    .faq-item:first-child { border-top: 1px solid #f0f0f0; }
    .faq-answer { display: none; }
    .faq-item.open .faq-answer { display: block; }
    .faq-item.open .faq-icon { transform: rotate(45deg); }
    .faq-icon { transition: transform 0.2s ease; display: inline-block; }

    .feature-icon {
    width: 44px;
    height: 44px;
    border-radius: 10px;
    background: #e8edf8;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    }

    /* Phone mockup shared styles */
    .phone-shell {
    background: #1a1a2e;
    border-radius: 36px;
    padding: 10px;
    box-shadow: 0 24px 60px rgba(0,0,0,0.18);
    display: inline-block;
    }
    .phone-screen {
    background: #f5f7ff;
    border-radius: 28px;
    overflow: hidden;
    position: relative;
    }
    .phone-notch {
    width: 80px;
    height: 24px;
    background: #1a1a2e;
    border-radius: 0 0 16px 16px;
    margin: 0 auto 0;
    position: relative;
    z-index: 2;
    }
@endsection

@section('content')

    {{-- ===== HERO ===== --}}
    <section style="background: #eef2fb;" class="pt-24 pb-0">

        <div class="max-w-7xl mx-auto px-5 sm:px-8 w-full flex-1 flex items-end">

            <div class="grid lg:grid-cols-2 gap-12 lg:gap-16 items-end w-full">

                {{-- Left: Copy --}}
                <div class="pb-16">
                    <span class="inline-block px-4 py-1.5 rounded-full text-sm font-semibold mb-6"
                        style="background: #7399ef; color: #fff;">Credit</span>
                    <h1 class="text-4xl sm:text-5xl lg:text-[54px] font-bold leading-[1.12] tracking-tight mb-6">
                        <span class="accent-blue">Quick loans</span>
                        <span class="text-navy"> when you<br>need them</span>
                    </h1>
                    <p class="text-gray-500 text-base leading-relaxed mb-10 max-w-md">
                        Get a loan for your personal and business needs today. Rex
                        offers flexible loans to help you make that payment, acquire that
                        asset, and solve your financial needs
                    </p>
                    <p class="text-sm font-semibold text-navy mb-5">Get started on rex</p>
                    <div class="mt-5 flex flex-wrap gap-6">
                        <a href="{{ config('site.mobile_app.play_store_url') }}" target="_blank" rel="noopener noreferrer">
                            <img src="/site/images/playstore.png" alt="Google Play Store" style="height:48px"
                                onerror="this.style.display='none'" />
                        </a>
                        <a href="{{ config('site.mobile_app.app_store_url') }}" target="_blank" rel="noopener noreferrer">
                            <img src="/site/images/appstore.png" alt="App Store" style="height:48px"
                                onerror="this.style.display='none'" />
                        </a>
                    </div>
                </div>

                {{-- Right: Phone mockup --}}
                <div class="flex justify-center lg:justify-end">
                    <div class="">
                        <img src="/site/images/credit/hero.png" alt="Credit feature preview" class=""
                            style="width:300px;" />
                    </div>
                </div>

            </div>
        </div>
    </section>

    {{-- ===== LOAN PRODUCTS ===== --}}
    <section class="py-20" style="background: #f0f4ff;">
        <div class="max-w-7xl mx-auto px-5 sm:px-8">

            <div class="text-center mb-12">
                <span class="section-label">Loan Products</span>
                <h2 class="text-3xl sm:text-4xl font-bold text-navy leading-snug mb-3">Choose your loan type</h2>
                <p class="text-gray-400 text-base max-w-lg mx-auto">Select the product that fits your situation and apply directly — no app download required.</p>
            </div>

            @php
            $loanProducts = [
                [
                    'name'     => 'Public Sector Loan',
                    'tag'      => 'Government employees',
                    'desc'     => 'For MDAs, security agencies, police, military, and civil servants. Repayment via salary deduction (IPPIS).',
                    'features' => ['IPPIS-based repayment', 'Up to 24 months tenure', 'Competitive rates'],
                    'url'      => route('public-loan.show'),
                    'color'    => '#002766',
                    'icon'     => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"/>',
                ],
                [
                    'name'     => 'Corporate Loan',
                    'tag'      => 'Registered businesses',
                    'desc'     => 'Business financing for limited companies, partnerships, and SMEs seeking capital for growth.',
                    'features' => ['For registered businesses', 'Flexible loan amounts', 'Quick disbursement'],
                    'url'      => route('corporate-loan.show'),
                    'color'    => '#5b89e5',
                    'icon'     => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>',
                ],
                [
                    'name'     => 'Personal Loan',
                    'tag'      => 'Individuals',
                    'desc'     => 'Fast personal financing for salaried workers and self-employed individuals. No collateral required.',
                    'features' => ['No collateral', '24-hour approval', 'Flexible repayment'],
                    'url'      => route('personal-loan.show'),
                    'color'    => '#7399ef',
                    'icon'     => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>',
                ],
                [
                    'name'     => 'Loan Top-up / Renewal',
                    'tag'      => 'Existing borrowers',
                    'desc'     => 'Already a Rex borrower? Extend or top-up your facility quickly with minimal paperwork.',
                    'features' => ['For existing customers', 'Faster processing', 'Minimal documents'],
                    'url'      => route('loans.top-up'),
                    'color'    => '#3b6cd4',
                    'icon'     => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>',
                ],
            ];
            @endphp

            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach($loanProducts as $product)
                <a href="{{ $product['url'] }}"
                   class="group block bg-white rounded-[12px] p-6 border border-gray-100 hover:border-[#5b89e5]/40 hover:shadow-lg transition-all duration-200">
                    <div class="w-11 h-11 rounded-xl flex items-center justify-center mb-5"
                         style="background: {{ $product['color'] }}15;">
                        <svg class="w-5 h-5" fill="none" stroke="{{ $product['color'] }}" viewBox="0 0 24 24">
                            {!! $product['icon'] !!}
                        </svg>
                    </div>
                    <span class="inline-block text-xs font-semibold px-2.5 py-1 rounded-full mb-3"
                          style="background: {{ $product['color'] }}15; color: {{ $product['color'] }};">
                        {{ $product['tag'] }}
                    </span>
                    <h3 class="text-navy font-bold text-base mb-2 group-hover:text-[#002766]">{{ $product['name'] }}</h3>
                    <p class="text-gray-400 text-sm leading-relaxed mb-5">{{ $product['desc'] }}</p>
                    <ul class="space-y-1.5 mb-6">
                        @foreach($product['features'] as $feature)
                        <li class="flex items-center gap-2 text-xs text-gray-500">
                            <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" stroke="{{ $product['color'] }}" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                            {{ $feature }}
                        </li>
                        @endforeach
                    </ul>
                    <span class="inline-flex items-center gap-1.5 text-sm font-semibold transition-colors"
                          style="color: {{ $product['color'] }};">
                        Apply now
                        <svg class="w-4 h-4 group-hover:translate-x-0.5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/>
                        </svg>
                    </span>
                </a>
                @endforeach
            </div>

            {{-- Business loans are applied for in the customer portal --}}
            <div class="mt-10 rounded-[16px] bg-[#002766] text-white p-8 sm:p-10 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
                <div class="max-w-2xl">
                    <span class="text-xs font-semibold uppercase tracking-wider text-[#9db8f5]">For businesses</span>
                    <h3 class="text-2xl font-bold mt-2">Working capital, LPO finance and invoice discounting</h3>
                    <p class="text-[#c9d6f3] text-sm mt-2 leading-relaxed">Open a Rex account, add your business and apply online. Save as you go, upload your documents and follow your application in the customer portal.</p>
                </div>
                <div class="flex flex-wrap gap-3 shrink-0">
                    <a href="{{ route('portal.register') }}" class="bg-white text-[#002766] font-semibold text-sm px-6 py-3 rounded-lg hover:bg-[#eef2fb] transition-colors">Create an account</a>
                    <a href="{{ route('portal.login') }}" class="border border-white/40 text-white font-semibold text-sm px-6 py-3 rounded-lg hover:bg-white/10 transition-colors">Log in</a>
                </div>
            </div>

        </div>
    </section>

    {{-- ===== HOW IT WORKS ===== --}}
    <section class="py-24 bg-white">
        <div class="max-w-7xl mx-auto px-5 sm:px-8">

            <div class="text-center mb-16">
                <span class="section-label">How it works</span>
                <h2 class="text-3xl sm:text-4xl lg:text-[42px] font-bold text-navy leading-snug mb-4">
                    Getting a loan on Rex is as easy as A, B, C
                </h2>
                <p class="text-gray-400 text-base">Download the app and follow the steps below to secure a loan</p>
            </div>

            <div class="grid lg:grid-cols-2 gap-12 lg:gap-20 items-center">

                {{-- Left: Step image --}}
                <div class="flex justify-center">
                    <img id="steps-phone" src="/site/images/credit/create-account.png" alt="Rex Credit App"
                        class="w-full max-w-sm h-auto rounded-[12px] transition-opacity duration-300"
                        onerror="this.style.display='none'" />
                </div>

                {{-- Right: Steps --}}
                <div class="flex flex-col gap-6" id="steps-list">

                    {{-- Step 1 --}}
                    <div class="step-item active flex gap-5 p-5 rounded-[12px] transition-all duration-200" data-step="0"
                        data-image="/site/images/credit/create-account.png"
                        style="background:#eef2fb;border-left:3px solid #5b89e5;">
                        <div>
                            <h3 class="font-bold text-navy text-lg mb-1">Create an account on Rex</h3>
                            <p class="text-gray-500 text-[15px] leading-relaxed">Add your email and other necessary details,
                                and log in to the app.</p>
                        </div>
                    </div>

                    {{-- Step 2 --}}
                    <div class="step-item flex gap-5 p-5 rounded-[12px] transition-all duration-200" data-step="1"
                        data-image="/site/images/credit/start-loan.png">
                        <div>
                            <h3 class="font-semibold text-gray-400 text-lg mb-1">Start your loan application</h3>
                            <p class="text-gray-400 text-[15px] leading-relaxed">Choose the amount you need and for how long
                            </p>
                        </div>
                    </div>

                    {{-- Step 3 --}}
                    <div class="step-item flex gap-5 p-5 rounded-[12px] transition-all duration-200" data-step="2"
                        data-image="/site/images/credit/provide-bank-statement.png">
                        <div>
                            <h3 class="font-semibold text-gray-400 text-lg mb-1">Provide your bank statement</h3>
                            <p class="text-gray-400 text-[15px] leading-relaxed">Submit your account statement to allow us
                                determine your eligibility.</p>
                        </div>
                    </div>

                    {{-- Step 4 --}}
                    <div class="step-item flex gap-5 p-5 rounded-[12px] transition-all duration-200" data-step="3"
                        data-image="/site/images/credit/submit-application.png">
                        <div>
                            <h3 class="font-semibold text-gray-400 text-lg mb-1">Submit your application</h3>
                            <p class="text-gray-400 text-[15px] leading-relaxed">Review the offer and accept</p>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </section>

    {{-- ===== LOANS FOR EVERYDAY NEEDS ===== --}}
    <section style="background:#f4f6fb;" class="py-24">
        <div class="max-w-7xl mx-auto px-5 sm:px-8">
            <div class="grid lg:grid-cols-2 gap-12 lg:gap-20 items-center">

                {{-- Left: Copy --}}
                <div>
                    <h2 class="text-3xl sm:text-4xl font-bold text-navy leading-snug mb-4">
                        Loans for your everyday needs
                    </h2>
                    <p class="text-gray-500 text-base leading-relaxed mb-12">
                        Our quick and flexible loan helps you to meet your financial needs.
                    </p>

                    {{-- Feature 1 --}}
                    <div class="flex items-start gap-5 mb-8">
                        <div class="feature-icon">
                            <svg width="22" height="22" fill="none" stroke="#5b89e5" stroke-width="1.8"
                                viewBox="0 0 24 24">
                                <rect x="2" y="5" width="20" height="14" rx="2" />
                                <path stroke-linecap="round" d="M2 10h20" />
                                <path stroke-linecap="round" d="M6 15h4" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="font-semibold text-navy text-lg mb-1">Get Loans 24/7</h3>
                            <p class="text-gray-500 text-[15px] leading-relaxed">
                                Click a button and get the loan you need anytime any day. Download the app,
                                apply, share the required documents and get a loan offer.
                            </p>
                        </div>
                    </div>

                    {{-- Feature 2 --}}
                    <div class="flex items-start gap-5 mb-8">
                        <div class="feature-icon">
                            <svg width="22" height="22" fill="none" stroke="#5b89e5" stroke-width="1.8"
                                viewBox="0 0 24 24">
                                <circle cx="12" cy="12" r="10" />
                                <line x1="4.93" y1="4.93" x2="19.07" y2="19.07" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="font-semibold text-navy text-lg mb-1">No Collaterals</h3>
                            <p class="text-gray-500 text-[15px] leading-relaxed">
                                You don't need collateral to get a loan on Rex. Our loans are flexible
                            </p>
                        </div>
                    </div>

                    {{-- Feature 3 --}}
                    <div class="flex items-start gap-5">
                        <div class="feature-icon">
                            <svg width="22" height="22" fill="none" stroke="#5b89e5" stroke-width="1.8"
                                viewBox="0 0 24 24">
                                <circle cx="12" cy="12" r="10" />
                                <path stroke-linecap="round" d="M12 6v6l4 2" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="font-semibold text-navy text-lg mb-1">Improve your credit score</h3>
                            <p class="text-gray-500 text-[15px] leading-relaxed">
                                Get a loan on Rex app, pay on time and improve your credit score. This helps you
                                access higher loan amounts when next you apply.
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Right: Phone mockups stacked --}}
                <div class="flex justify-center lg:justify-end relative" style="min-height:480px;">
                    <img src="/site/images/credit/everyday-needs.png" alt="Rex Credit App"
                        class="w-full max-w-sm h-auto rounded-[12px] transition-opacity duration-300"
                        onerror="this.style.display='none'" />
                </div>

            </div>
        </div>
    </section>

    {{-- ===== FAQS ===== --}}
    <section class="py-24 bg-white">
        <div class="max-w-3xl mx-auto px-5 sm:px-8">

            <div class="text-center mb-14">
                <span class="section-label">Frequently asked questions</span>
                <h2 class="text-3xl sm:text-4xl font-bold text-navy leading-snug">
                    Let's answer some of your questions
                </h2>
            </div>

            <div id="faq-list">

                <div class="faq-item py-5">
                    <button class="w-full flex items-center justify-between text-left gap-4 faq-toggle">
                        <span class="font-semibold text-[#5b89e5] text-base">How can I get a loan?</span>
                        <span class="faq-icon text-gray-400 text-xl font-light shrink-0">+</span>
                    </button>
                    <div class="faq-answer pt-3 text-gray-500 text-[15px] leading-relaxed">
                        Create an account on Rex, click on loans; select how much you need and accept the loan offer.
                    </div>
                </div>

                <div class="faq-item py-5 open">
                    <button class="w-full flex items-center justify-between text-left gap-4 faq-toggle">
                        <span class="font-semibold text-[#5b89e5] text-base">What is the interest rate for loans?</span>
                        <span class="faq-icon text-gray-400 text-xl font-light shrink-0">−</span>
                    </button>
                    <div class="faq-answer pt-3 text-gray-500 text-[15px] leading-relaxed" style="display:block;">
                        The interest rate is calculated based on the tenure and amount selected. Our loans are competitive.
                    </div>
                </div>

                <div class="faq-item py-5">
                    <button class="w-full flex items-center justify-between text-left gap-4 faq-toggle">
                        <span class="font-semibold text-[#5b89e5] text-base">How does taking a loan improve my credit
                            score?</span>
                        <span class="faq-icon text-gray-400 text-xl font-light shrink-0">+</span>
                    </button>
                    <div class="faq-answer pt-3 text-gray-500 text-[15px] leading-relaxed">
                        Taking a loan and paying on time improves your credit rating, and this helps you access higher
                        amounts subsequently.
                    </div>
                </div>

            </div>

        </div>
    </section>

    {{-- ===== CTA ===== --}}
    <section class="py-20 cta-section relative overflow-hidden">
        <div class="max-w-7xl mx-auto px-5 sm:px-8">
            <div class="grid lg:grid-cols-2 gap-12 items-center">
                <div>
                    <h2 class="text-3xl sm:text-4xl font-bold text-white leading-snug mb-4">
                        Take charge with Rex.<br>
                        Africa's financial super app
                    </h2>
                    <p class="text-white/70 text-base leading-relaxed mb-8 max-w-sm">
                        Our mission is to uplift the financial well being of individuals
                        and small businesses across Africa.
                    </p>
                    <a href="#" class="text-sm font-semibold hover:underline" style="color:#002766">Get started
                        today</a>
                    <div class="mt-10 flex flex-wrap gap-6">
                        <a href="{{ config('site.mobile_app.play_store_url') }}" target="_blank" rel="noopener noreferrer">
                            <img src="/site/images/playstore.png" alt="Google Play Store" style="height:48px"
                                onerror="this.style.display='none'" />
                        </a>
                        <a href="{{ config('site.mobile_app.app_store_url') }}" target="_blank" rel="noopener noreferrer">
                            <img src="/site/images/appstore.png" alt="App Store" style="height:48px"
                                onerror="this.style.display='none'" />
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <img src="/site/images/bg-img.png" alt=""
            class="absolute right-0 top-0 h-full w-auto object-cover opacity-20 pointer-events-none select-none"
            onerror="this.style.display='none'" />
    </section>

@endsection

@push('scripts')
    <script>
        // FAQ accordion
        document.querySelectorAll('.faq-toggle').forEach(btn => {
            btn.addEventListener('click', () => {
                const item = btn.closest('.faq-item');
                const isOpen = item.classList.contains('open');
                // Close all
                document.querySelectorAll('.faq-item').forEach(el => {
                    el.classList.remove('open');
                    const icon = el.querySelector('.faq-icon');
                    if (icon) icon.textContent = '+';
                    const answer = el.querySelector('.faq-answer');
                    if (answer) answer.style.display = '';
                });
                // Open clicked if it was closed
                if (!isOpen) {
                    item.classList.add('open');
                    const icon = item.querySelector('.faq-icon');
                    if (icon) icon.textContent = '−';
                    const answer = item.querySelector('.faq-answer');
                    if (answer) answer.style.display = 'block';
                }
            });
        });

        // How it works steps
        const steps = document.querySelectorAll('.step-item');
        const stepsPhone = document.getElementById('steps-phone');
        steps.forEach(step => {
            step.addEventListener('click', () => {
                steps.forEach(s => {
                    s.classList.remove('active');
                    s.style.background = '';
                    s.style.borderLeft = '';
                    const h = s.querySelector('h3');
                    h.classList.remove('font-bold', 'text-navy');
                    h.classList.add('font-semibold', 'text-gray-400');
                    const p = s.querySelector('p');
                    p.classList.remove('text-gray-500');
                    p.classList.add('text-gray-400');
                });
                step.classList.add('active');
                step.style.background = '#eef2fb';
                step.style.borderLeft = '3px solid #5b89e5';
                const h = step.querySelector('h3');
                h.classList.remove('font-semibold', 'text-gray-400');
                h.classList.add('font-bold', 'text-navy');
                const p = step.querySelector('p');
                p.classList.remove('text-gray-400');
                p.classList.add('text-gray-500');

                const newSrc = step.getAttribute('data-image');
                if (newSrc && stepsPhone) {
                    stepsPhone.style.opacity = '0';
                    setTimeout(() => {
                        stepsPhone.src = newSrc;
                        stepsPhone.style.opacity = '1';
                    }, 200);
                }
            });
        });
    </script>
@endpush
