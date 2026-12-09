<!-- SECTION 7: Footer (Dark Section matching Figma Mockup) -->
<footer class="w-full bg-[#010915] text-white pt-24 pb-12 relative">

    <!-- Main Footer Content Container -->
    <div class="max-w-7xl mx-auto px-6 sm:px-8 lg:px-16 relative z-10">

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-12 pb-16">

            <!-- Left Column: Branding & License -->
            <div class="lg:col-span-4 space-y-6">

                <!-- Logo -->
                <div class="flex items-center gap-1.5 text-3xl font-black tracking-tight text-white">
                    <img
                        src="{{ asset('site/images/home/rexicon.svg') }}"
                        alt="Rex Africa"
                    />
                </div>

                <!-- Description -->
                <p class="font-geist font-normal text-sm leading-[170%] tracking-[-0.3px] text-white">
                    Nigeria's first AI Native Bank. Powered by Rex Microfinance Bank,
                    a CBN licensed financial institution. All deposits are insured by NDIC.
                </p>

                <!-- NDIC -->
                <p>
                    <img
                        src="{{ asset('site/images/home/ndic.svg') }}"
                        alt="NDIC"
                        class="w-[115px] h-[45.36px] rounded-[6.09px]"
                    />
                </p>

                <!-- Social Icons -->
                <div class="flex items-center gap-3 pt-2">

                    <a
                        href="https://www.instagram.com/rex.africa_?igsi=MXRmd244eXN3b28wcA=="
                        class="w-8 h-8 rounded-full bg-slate-900 border border-slate-800 hover:border-slate-700 flex items-center justify-center text-xs text-slate-400 hover:text-white transition"
                    >
                        <img
                            class="w-4 h-4"
                            src="{{ asset('site/images/home/instagram.svg') }}"
                            alt="Instagram"
                        />
                    </a>

                    <a
                        href="https://www.facebook.com/share/1CVmBrm4ha/?mibextid=wwXIfr"
                        class="w-8 h-8 rounded-full bg-slate-900 border border-slate-800 hover:border-slate-700 flex items-center justify-center text-xs text-slate-400 hover:text-white transition"
                    >
                        <img
                            class="w-4 h-4"
                            src="{{ asset('site/images/home/facebook.svg') }}"
                            alt="Facebook"
                        />
                    </a>

                    <a
                        href="https://www.tiktok.com/@rexafrica_?_r=1&_t=ZS-994R543YgCb"
                        class="w-8 h-8 rounded-full bg-slate-900 border border-slate-800 hover:border-slate-700 flex items-center justify-center text-xs text-slate-400 hover:text-white transition"
                    >
                        <img
                            class="w-4 h-4"
                            src="{{ asset('site/images/home/twitter.svg') }}"
                            alt="TikTok"
                        />
                    </a>

                    <a
                        href="https://www.linkedin.com/company/rexafrica/"
                        class="w-8 h-8 rounded-full bg-slate-900 border border-slate-800 hover:border-slate-700 flex items-center justify-center text-xs text-slate-400 hover:text-white transition"
                    >
                        <img
                            class="w-4 h-4"
                            src="{{ asset('site/images/home/linkedin.svg') }}"
                            alt="LinkedIn"
                        />
                    </a>

                </div>
            </div>


            <!-- Right Columns: Navigation Grid -->
            <div class="lg:col-span-8 grid grid-cols-2 sm:grid-cols-3 gap-8">

                <!-- Business -->
                <div class="space-y-4">
                    <h4 class="font-['Inter_Tight'] font-medium text-lg leading-[140%] tracking-[-0.3px] text-white">
                        Business
                    </h4>

                    <ul class="space-y-2.5 font-['Inter_Tight'] font-normal text-xs leading-[170%] tracking-[-0.3px]">
                        <li>
                            <a href="{{ url('rexcredit/business') }}" class="hover:text-white transition">
                                RexCredit
                            </a>
                        </li>

                    </ul>
                </div>


                <!-- Developers -->
                <div class="space-y-4">
                    <h4 class="font-['Inter_Tight'] font-medium text-lg leading-[140%] tracking-[-0.3px] text-white">
                        Developers
                    </h4>

                    <ul class="space-y-2.5 font-['Inter_Tight'] font-normal text-xs leading-[170%] tracking-[-0.3px]">
                        <li>
                            <a href="#" class="hover:text-white transition">
                                Rex BaaS
                            </a>
                        </li>

                        <li>
                            <a href="#" class="hover:text-white transition">
                                Sandbox access
                            </a>
                        </li>
                    </ul>

                    <h4 class="font-['Inter_Tight'] font-medium text-lg leading-[140%] tracking-[-0.3px] text-white pt-4">
                        Log in
                    </h4>

                    <ul class="space-y-2.5 font-['Inter_Tight'] font-normal text-xs leading-[170%] tracking-[-0.3px]">
                        <li>
                            <a href="{{ route('portal.login') }}" class="hover:text-white transition">
                                Customer portal
                            </a>
                        </li>

                        <li>
                            <a href="{{ route('login') }}" class="hover:text-white transition">
                                Admin login
                            </a>
                        </li>
                    </ul>
                </div>


                <!-- Contact Us -->
                <div class="space-y-4">
                    <h4 class="font-['Inter_Tight'] font-medium text-lg leading-[140%] tracking-[-0.3px] text-white">
                        Contact Us
                    </h4>

                    <ul class="space-y-2.5 font-['Inter_Tight'] font-normal text-xs leading-[170%] tracking-[-0.3px]">

                        <li>
                            <a
                                href="mailto:contact@rexmfbank.com"
                                class="hover:text-white transition underline break-all"
                            >
                                contact@rexmfbank.com
                            </a>
                        </li>

                        <li class="leading-relaxed text-xs">
                            8 Asaba Close, Off Emeka Anyaoku Street, Area 11, Garki, Abuja
                            · 0702 502 7000
                        </li>

                    </ul>
                </div>

            </div>
        </div>


        <!-- ========================================================= -->
        <!-- REXAFRICA WATERMARK -->
        <!-- ========================================================= -->

       
<!-- REXAFRICA WATERMARK -->
<div 
    class=" relative w-full h-[100px] sm:h-[115px] md:h-[130px] lg:h-[145px] xl:h-[165px] mt-0 overflow-visible " > 
    <div class=" absolute inset-x-0 bottom-0 flex justify-center items-end pointer-events-none select-none overflow-visible " aria-hidden="true" > 
        <span class=" whitespace-nowrap font-black leading-[0.72] tracking-[0.035em] text-[#0c1322] text-[clamp(5.5rem,11vw,14rem)] " > 
            REXAFRICA 
        </span> 
    </div> 
</div>



        <!-- Copyright -->
        <div class="w-full text-center text-xs text-white/90 pt-6">
            &copy; {{ date('Y') }} Powered by Rex Microfinance Bank.
        </div>

    </div>
</footer>
