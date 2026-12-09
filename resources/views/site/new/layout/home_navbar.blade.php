 <div x-data="{ mobileMenuOpen: false }" class="w-full max-w-7xl mx-auto px-4 sm:px-6 pt-6 relative z-50">
        <header class="w-full bg-[#FFFFFF1C] border border-slate-800/80 rounded-[12px] px-4 sm:px-8 py-3 backdrop-blur-xl mb-8 sm:mb-12 lg:mb-16 shadow-lg relative z-50">
            <div class="flex items-center justify-between">
                
                <!-- Left: Integrated Rex Logo -->
                <a href="{{ url('/') }}" class="flex items-center gap-1.5 group">
                    <img src="{{ asset('site/images/home/rexicon.svg') }}" alt="RexAfrica logo" class="h-7 sm:h-8 w-auto" />
                </a>

                <!-- Middle: Desktop Navigation Links -->
                <nav class="hidden md:flex items-center gap-1 lg:gap-2">
                    <a href="{{ request()->is('/') ? '#' : url('/') }}" class="px-3 lg:px-5 py-2.5 text-sm font-semibold rounded-full text-slate-200 hover:text-white transition">Home</a>
                    
                    <div class="relative group">
                        <button class="px-3 lg:px-5 py-2.5 text-sm font-medium text-slate-400 hover:text-white flex items-center gap-1 transition">
                             Business
                            <svg class="w-4 h-4 text-slate-500 group-hover:text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </button>
                        
                        <!-- Desktop Dropdown Card -->
                        <div class="absolute left-0 mt-2 w-64 rounded-[12px] bg-slate-950 border border-slate-800 p-3 shadow-2xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200 z-50 space-y-1">
                            
                            <!-- Send Money -->
                            <a href="{{ url('rexcredit/business') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-slate-800/80 transition group/item">
                                <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0">
                                    <img src="{{ asset('site/images/home/rexcredit-icon.svg') }}" alt="Send Money Icon" class="w-6 h-6 object-contain" />
                                </div>
                                <span class="text-base font-semibold text-slate-200 group-hover/item:text-white">RexCredit</span>
                            </a>

                            <!-- Bill Payments -->

                         

                        </div>
                    </div>


                    <div class="relative group">
                        <button class="px-3 lg:px-5 py-2.5 text-sm font-medium text-slate-400 hover:text-white flex items-center gap-1 transition">
                            Loans
                            <svg class="w-4 h-4 text-slate-500 group-hover:text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </button>
                        <div class="absolute left-0 mt-2 w-64 rounded-[12px] bg-slate-950 border border-slate-800 p-3 shadow-2xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200 z-50 space-y-1">
                            <a href="{{ route('personal-loan.show') }}" class="block px-3 py-2.5 rounded-xl hover:bg-slate-800/80 text-sm font-semibold text-slate-200 hover:text-white transition">Personal Loan</a>
                            <a href="{{ route('public-loan.show') }}" class="block px-3 py-2.5 rounded-xl hover:bg-slate-800/80 text-sm font-semibold text-slate-200 hover:text-white transition">Public Sector Loan</a>
                            <a href="{{ route('corporate-loan.show') }}" class="block px-3 py-2.5 rounded-xl hover:bg-slate-800/80 text-sm font-semibold text-slate-200 hover:text-white transition">Corporate Loan</a>
                            <a href="{{ route('portal.applications.section', ['type' => 'invoice_discounting', 'step' => 'one'], ['new' => 1]) }}" class="block px-3 py-2.5 rounded-xl hover:bg-slate-800/80 text-sm font-semibold text-slate-200 hover:text-white transition">Invoice Discounting</a>
                            <a href="{{ route('portal.applications.section', ['type' => 'contract_financing', 'step' => 'one'], ['new' => 1]) }}" class="block px-3 py-2.5 rounded-xl hover:bg-slate-800/80 text-sm font-semibold text-slate-200 hover:text-white transition">Contract Financing</a>
                            <a href="{{ route('loans.top-up') }}" class="block px-3 py-2.5 rounded-xl hover:bg-slate-800/80 text-sm font-semibold text-slate-200 hover:text-white transition">Loan Top-up / Renewal</a>
                            <a href="{{ route('loans.track') }}" class="block px-3 py-2.5 rounded-xl hover:bg-slate-800/80 text-sm font-semibold text-slate-200 hover:text-white transition">Track Your Loan</a>
                        </div>
                    </div>
                </nav>

                <!-- Right & Mobile Controls -->
                <div class="flex items-center gap-3">
                    <a href="#download" class="bg-white hover:bg-slate-100 text-blue-950 text-xs sm:text-sm font-semibold px-4 sm:px-6 py-2.5 rounded-full shadow-lg shadow-blue-500/10 hover:shadow-blue-500/20 transition duration-200">
                        Download App
                    </a>

                    <!-- Mobile Hamburger Button -->
                    <button @click="mobileMenuOpen = !mobileMenuOpen" class="md:hidden text-slate-200 p-2 focus:outline-none" aria-label="Toggle Navigation">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path x-show="!mobileMenuOpen" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                            <path x-show="mobileMenuOpen" x-cloak stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Mobile Dropdown Menu -->
            <div x-show="mobileMenuOpen" x-cloak x-transition class="md:hidden pt-4 pb-2 space-y-2 border-t border-slate-800/80 mt-3">
                <a href="{{ request()->is('/') ? '#' : url('/') }}" class="block px-3 py-2 text-sm font-semibold text-white bg-slate-800/60 rounded-xl">Home</a>
                <div x-data="{ open: false }">
                    <button @click="open = !open" class="w-full flex items-center justify-between px-3 py-2 text-sm font-medium text-slate-300 rounded-xl hover:bg-slate-800/50">
                        <span> Business</span>
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <!-- Mobile Submenu Items -->
                    <div x-show="open" class="pl-4 pr-2 py-2 space-y-1">
                        <a href="{{ url('rexcredit/business') }}" class="flex items-center gap-2.5 px-3 py-2 text-xs font-semibold text-slate-300 hover:bg-slate-800/50 rounded-lg">
                            <img src="{{ asset('site/images/home/rexcredit-icon.svg') }}" alt="Send Money" class="w-5 h-5 object-contain" /> RexCredit
                        </a>
                       
                    </div>
                </div>
                <div x-data="{ open: false }">
                    <button @click="open = !open" class="w-full flex items-center justify-between px-3 py-2 text-sm font-medium text-slate-300 rounded-xl hover:bg-slate-800/50">
                        <span>Loans</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div x-show="open" class="pl-4 pr-2 py-2 space-y-1">
                        <a href="{{ route('personal-loan.show') }}" class="block px-3 py-1.5 text-xs font-semibold text-slate-300 hover:bg-slate-800/50 rounded-lg">Personal Loan</a>
                        <a href="{{ route('public-loan.show') }}" class="block px-3 py-1.5 text-xs font-semibold text-slate-300 hover:bg-slate-800/50 rounded-lg">Public Sector Loan</a>
                        <a href="{{ route('corporate-loan.show') }}" class="block px-3 py-1.5 text-xs font-semibold text-slate-300 hover:bg-slate-800/50 rounded-lg">Corporate Loan</a>
                        <a href="{{ route('portal.applications.section', ['type' => 'invoice_discounting', 'step' => 'one'], ['new' => 1]) }}" class="block px-3 py-1.5 text-xs font-semibold text-slate-300 hover:bg-slate-800/50 rounded-lg">Invoice Discounting</a>
                        <a href="{{ route('portal.applications.section', ['type' => 'contract_financing', 'step' => 'one'], ['new' => 1]) }}" class="block px-3 py-1.5 text-xs font-semibold text-slate-300 hover:bg-slate-800/50 rounded-lg">Contract Financing</a>
                        <a href="{{ route('loans.top-up') }}" class="block px-3 py-1.5 text-xs font-semibold text-slate-300 hover:bg-slate-800/50 rounded-lg">Loan Top-up / Renewal</a>
                        <a href="{{ route('loans.track') }}" class="block px-3 py-1.5 text-xs font-semibold text-slate-300 hover:bg-slate-800/50 rounded-lg">Track Your Loan</a>
                    </div>
                </div>
            </div>
        </header>
    </div>