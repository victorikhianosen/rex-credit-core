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
                {{ $title }}
            </h2>

            <p class="text-sm sm:text-base lg:text-lg text-slate-200 max-w-2xl mx-auto leading-relaxed">
                {!! $description !!}
            </p>

            <div class="flex flex-col sm:flex-row items-center justify-center gap-4 pt-4">
                <a href="{{ config('site.mobile_app.play_store_url') }}" target="_blank" rel="noopener noreferrer"
                    class="inline-flex items-center justify-center gap-3 bg-white hover:bg-slate-100 text-slate-900 px-6 py-3.5 rounded-[12px] w-full sm:w-auto min-w-[200px] text-left transition duration-200 shadow-xl">
                    <img src="{{ asset('site/images/home/playstore.svg') }}" class="w-7 h-7 shrink-0" alt="Google Play" />
                    <div>
                        <p class="text-[9px] uppercase font-semibold tracking-wider text-slate-500 leading-none">
                            Download on</p>
                        <p class="text-sm font-semibold text-slate-950 mt-1 leading-none">Google Play</p>
                    </div>
                </a>

                <a href="{{ config('site.mobile_app.app_store_url') }}" target="_blank" rel="noopener noreferrer"
                    class="inline-flex items-center justify-center gap-3 bg-white hover:bg-slate-100 text-slate-900 px-6 py-3.5 rounded-[12px] w-full sm:w-auto min-w-[200px] text-left transition duration-200 shadow-xl">
                    <svg class="w-7 h-7 fill-current shrink-0" viewBox="0 0 24 24">
                        <path
                            d="M18.71 19.5c-.83 1.24-1.71 2.45-3.05 2.47-1.34.03-1.77-.79-3.29-.79-1.53 0-2 .77-3.27.82-1.31.05-2.3-1.32-3.14-2.53C4.25 17 2.94 12.45 4.7 9.39c.87-1.52 2.43-2.48 4.12-2.51 1.28-.02 2.5.87 3.29.87.78 0 2.26-1.07 3.81-.91.65.03 2.47.26 3.64 1.98-.09.06-2.17 1.28-2.15 3.81.03 3.02 2.65 4.03 2.68 4.04-.03.07-.42 1.44-1.38 2.83M15.97 6.32c.62-.75 1.04-1.8 0.93-2.85-.9.04-2 .6-2.65 1.36-.58.68-1.09 1.76-.95 2.8 1.01.08 2.05-.56 2.67-1.31z" />
                    </svg>
                    <div>
                        <p class="text-[9px] uppercase font-semibold tracking-wider text-slate-500 leading-none">
                            Download on</p>
                        <p class="text-sm font-semibold text-slate-950 mt-1 leading-none">App Store</p>
                    </div>
                </a>
            </div>
        </div>
    </div>
</section>
