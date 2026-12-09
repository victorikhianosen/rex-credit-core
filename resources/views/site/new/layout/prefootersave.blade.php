<section class="w-full bg-[#0047cc] text-white pt-12 sm:pt-16 lg:pt-20 pb-0 px-4 sm:px-6 lg:px-12 relative overflow-hidden bg-cover bg-center" style="background-image: url('/site/images/home/bank-background.svg');">
        <div class="max-w-7xl mx-auto grid grid-cols-1 lg:grid-cols-12 gap-8 items-end">

            <!-- Left Copy & Download Badges -->
            <div class="lg:col-span-6 space-y-6 z-10 text-center lg:text-left pb-10 lg:pb-16">
                <h2 class="text-3xl sm:text-4xl lg:text-5xl font-semibold tracking-tight text-white leading-[1.2]">
                    {{ $title }}
                </h2>
                <p class="text-[#F9F9FA] text-base sm:text-lg font-normal">
                      {!! $description !!}
                </p>

                <!-- Download buttons -->
                <div class="flex flex-wrap items-center justify-center lg:justify-start gap-3 sm:gap-4 pt-2">
                    <!-- Google Play White Pill -->
                    <a href="{{ config('site.mobile_app.play_store_url') }}" target="_blank" rel="noopener noreferrer" class="bg-white text-slate-900 px-5 py-2.5 rounded-[12px] flex items-center gap-3 hover:bg-slate-100 transition shadow-md">
                        <img src="{{ asset('site/images/home/playstore.svg') }}" class="w-6 h-6 sm:w-7 sm:h-7 shrink-0" alt="Google Play" />
                        <div class="text-left">
                            <div class="text-[9px] uppercase tracking-wider font-semibold text-slate-500">Download on</div>
                            <div class="text-xs font-semibold text-slate-900 -mt-0.5">Google Play</div>
                        </div>
                    </a>
                    
                    <!-- App Store White Pill -->
                    <a href="{{ config('site.mobile_app.app_store_url') }}" target="_blank" rel="noopener noreferrer" class="bg-white text-slate-900 px-5 py-2.5 rounded-[12px] flex items-center gap-3 hover:bg-slate-100 transition shadow-md">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6 fill-current text-slate-900 shrink-0" viewBox="0 0 24 24"><path d="M18.71 19.5c-.83 1.24-1.71 2.45-3.05 2.47-1.34.03-1.77-.79-3.29-.79-1.53 0-2 .77-3.27.82-1.31.05-2.3-1.32-3.14-2.53C4.25 17 2.94 12.45 4.7 9.39c.87-1.52 2.43-2.48 4.12-2.51 1.28-.02 2.5.87 3.29.87.78 0 2.26-1.07 3.81-.91.65.03 2.47.26 3.64 1.98-.09.06-2.17 1.28-2.15 3.81.03 3.02 2.65 4.03 2.68 4.04-.03.07-.42 1.44-1.38 2.83M15.97 6.32c.62-.75 1.04-1.8 0.93-2.85-.9.04-2 .6-2.65 1.36-.58.68-1.09 1.76-.95 2.8 1.01.08 2.05-.56 2.67-1.31z"/></svg>
                        <div class="text-left">
                            <div class="text-[9px] uppercase tracking-wider font-semibold text-slate-500">Download on</div>
                            <div class="text-xs font-semibold text-slate-900 -mt-0.5">Appstore</div>
                        </div>
                    </a>
                </div>
            </div>

            
            <!-- Right Phone Mockup Display -->
            <div class="lg:col-span-6 relative flex justify-center lg:justify-end items-end">
                <div class="relative w-full max-w-xs sm:max-w-md lg:max-w-lg">
                    <img
                        src="{{ asset('site/images/home/phone-16-save.webp') }}"
                        alt="RexSave App Interface Mockup"
                        class="w-full h-auto object-contain block mx-auto"
                    />
                </div>
            </div>

        </div>
    </section>