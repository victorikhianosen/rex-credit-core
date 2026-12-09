@props(['active' => '', 'theme' => 'dark'])

@php
    $isDark = $theme === 'dark';
    $navBg = $isDark ? 'navbar-blur' : 'bg-white border-b border-gray-100';
    $activeLink = $isDark ? 'text-white' : 'text-[#081540]';
    $inactiveLink = $isDark ? 'text-white/60 hover:text-white' : 'text-gray-500 hover:text-[#081540]';
    $mobileBorder = $isDark ? 'border-white/10' : 'border-gray-100';
    $mobileBg = $isDark ? 'navbar-blur' : 'bg-white';
@endphp

<nav class="{{ $navBg }} fixed top-0 left-0 right-0 z-50">
    <div class="max-w-7xl mx-auto px-5 sm:px-8 h-16 flex items-center justify-between">

        <a href="/" class="flex items-center gap-2 shrink-0">
            @if ($isDark)
                <img src="/site/images/logo.png" alt="Rex" class="h-7" onerror="this.style.display='none'" />
            @else
                <img src="/site/images/logo-dark.png" alt="Rex" class="h-7" onerror="this.style.display='none'" />
            @endif
        </a>

        <div class="hidden md:flex items-center gap-8 text-[15px] font-medium">

            {{-- For Individuals dropdown --}}
            <div class="relative" id="individuals-dropdown-wrapper">
                <button id="individuals-trigger"
                    class="{{ $active === 'for-individual' ? $activeLink : $inactiveLink }} transition-colors flex items-center gap-1 focus:outline-none"
                    aria-expanded="false" aria-haspopup="true">
                    For Individuals
                    <svg id="individuals-chevron" class="w-4 h-4 transition-transform duration-200" fill="none"
                        stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>

                {{-- Mega dropdown panel --}}
                <div id="individuals-menu"
                    class="absolute left-1/2 -translate-x-1/2 top-full mt-4 w-160 bg-white rounded-[12px] shadow-2xl border border-gray-100 opacity-0 invisible translate-y-2 transition-all duration-200 ease-out z-50"
                    role="menu">

                    {{-- Arrow pointer --}}
                    <div
                        class="absolute -top-2 left-1/2 -translate-x-1/2 w-4 h-4 bg-white border-l border-t border-gray-100 rotate-45">
                    </div>

                    <div class="p-6">
                        <p class="text-sm font-semibold text-gray-400 uppercase tracking-widest mb-4">Products</p>
                        <div class="grid grid-cols-2 gap-2">

                            {{-- Payments --}}

                            {{-- Credit --}}
                            <a href="/credit" role="menuitem"
                                class="flex items-center gap-4 p-3 rounded-xl hover:bg-gray-50 transition-colors group">
                                <div
                                    class="w-12 h-12 rounded-full bg-green-100 flex items-center justify-center shrink-0">
                                    <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor"
                                        stroke-width="1.8" viewBox="0 0 24 24">
                                        <circle cx="12" cy="12" r="10" />
                                        <path stroke-linecap="round" d="M12 6v6l4 2" />
                                        <path stroke-linecap="round" d="M8 14s1 2 4 2 4-2 4-2" />
                                    </svg>
                                </div>
                                <div>
                                    <p
                                        class="font-semibold text-[#081540] text-[15px] group-hover:text-blue-700 transition-colors">
                                        Credit</p>
                                    <p class="text-sm text-gray-400 leading-snug mt-0.5">Flexible loans, fast approval
                                    </p>
                                </div>
                            </a>

                            {{-- Buy Now Pay Later --}}

                            {{-- Savings --}}

                            {{-- Fixed Deposit --}}

                        </div>
                    </div>

                    {{-- Footer CTA --}}
                    {{-- <div class="border-t border-gray-100 px-6 py-4 flex items-center justify-between bg-gray-50 rounded-b-2xl">
                        <p class="text-xs text-gray-400">Ready to get started?</p>
                        <a href="/" class="text-xs font-semibold text-blue-700 hover:underline flex items-center gap-1">
                            Open an account
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                            </svg>
                        </a>
                    </div> --}}

                </div>
            </div>

        </div>

        {{-- Hamburger button (mobile only) --}}
        <button id="mobile-menu-btn" class="md:hidden flex flex-col justify-center gap-1.5 w-8 h-8 focus:outline-none"
            aria-label="Toggle menu">
            <span
                class="hamburger-line block h-0.5 w-6 {{ $isDark ? 'bg-white' : 'bg-[#081540]' }} transition-all duration-200 origin-center"></span>
            <span
                class="hamburger-line block h-0.5 w-6 {{ $isDark ? 'bg-white' : 'bg-[#081540]' }} transition-all duration-200"></span>
            <span
                class="hamburger-line block h-0.5 w-6 {{ $isDark ? 'bg-white' : 'bg-[#081540]' }} transition-all duration-200 origin-center"></span>
        </button>

    </div>

    <!-- Mobile menu -->
    <div id="mobile-menu" class="md:hidden hidden {{ $mobileBg }} border-t {{ $mobileBorder }}">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 py-4 flex flex-col gap-1 text-[15px] font-medium">

            {{-- For Individuals accordion --}}
            <button id="mobile-individuals-trigger"
                class="{{ $active === 'for-individual' ? $activeLink : $inactiveLink }} transition-colors flex items-center justify-between w-full py-2 focus:outline-none">
                For Individuals
                <svg id="mobile-individuals-chevron" class="w-4 h-4 transition-transform duration-200" fill="none"
                    stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </button>
            <div id="mobile-individuals-menu" class="hidden flex-col gap-1 pl-4 pb-2">
                <a href="/credit"
                    class="flex items-center gap-3 py-2 text-gray-500 hover:text-[#081540] transition-colors">
                    <span class="w-7 h-7 rounded-full bg-green-100 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4 text-green-600" fill="none" stroke="currentColor" stroke-width="2"
                            viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="10" />
                            <path d="M8 14s1 2 4 2 4-2 4-2" />
                        </svg>
                    </span>
                    Credit
                </a>
            </div>

        </div>
    </div>
</nav>

<script>
    // ── Mobile hamburger ──────────────────────────────────────────────────────
    const btn = document.getElementById('mobile-menu-btn');
    const menu = document.getElementById('mobile-menu');

    if (btn && menu) {
        const lines = btn.querySelectorAll('.hamburger-line');

        btn.addEventListener('click', () => {
            const open = !menu.classList.contains('hidden');
            menu.classList.toggle('hidden', open);
            lines[0].style.transform = open ? '' : 'translateY(8px) rotate(45deg)';
            lines[1].style.opacity = open ? '' : '0';
            lines[2].style.transform = open ? '' : 'translateY(-8px) rotate(-45deg)';
        });

        menu.querySelectorAll('a').forEach(a => a.addEventListener('click', () => {
            menu.classList.add('hidden');
            lines[0].style.transform = '';
            lines[1].style.opacity = '';
            lines[2].style.transform = '';
        }));
    }

    // ── Desktop "For Individuals" dropdown ────────────────────────────────────
    const trigger = document.getElementById('individuals-trigger');
    const dropdown = document.getElementById('individuals-menu');
    const chevron = document.getElementById('individuals-chevron');
    const wrapper = document.getElementById('individuals-dropdown-wrapper');

    function openDropdown() {
        dropdown.classList.remove('opacity-0', 'invisible', 'translate-y-2');
        dropdown.classList.add('opacity-100', 'visible', 'translate-y-0');
        chevron.style.transform = 'rotate(180deg)';
        trigger.setAttribute('aria-expanded', 'true');
    }

    function closeDropdown() {
        dropdown.classList.add('opacity-0', 'invisible', 'translate-y-2');
        dropdown.classList.remove('opacity-100', 'visible', 'translate-y-0');
        chevron.style.transform = '';
        trigger.setAttribute('aria-expanded', 'false');
    }

    wrapper.addEventListener('mouseenter', openDropdown);
    wrapper.addEventListener('mouseleave', closeDropdown);

    trigger.addEventListener('click', () => {
        dropdown.classList.contains('invisible') ? openDropdown() : closeDropdown();
    });

    // Close when clicking outside
    document.addEventListener('click', e => {
        if (!wrapper.contains(e.target)) closeDropdown();
    });

    // ── Mobile "For Individuals" accordion ────────────────────────────────────
    const mTrigger = document.getElementById('mobile-individuals-trigger');
    const mMenu = document.getElementById('mobile-individuals-menu');
    const mChevron = document.getElementById('mobile-individuals-chevron');

    mTrigger.addEventListener('click', () => {
        const open = !mMenu.classList.contains('hidden');
        if (open) {
            mMenu.classList.add('hidden');
            mMenu.classList.remove('flex');
            mChevron.style.transform = '';
        } else {
            mMenu.classList.remove('hidden');
            mMenu.classList.add('flex');
            mChevron.style.transform = 'rotate(180deg)';
        }
    });
</script>
