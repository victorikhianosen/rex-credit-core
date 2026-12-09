@extends('portal.layouts.base')

@section('body')
<style>
    * { box-sizing: border-box; margin: 0; padding: 0; }

    .auth-shell {
        display: grid;
        grid-template-columns: 1fr 1fr;
        min-height: 100vh;
        font-family: 'Inter', system-ui, sans-serif;
    }

    /* ── Left panel ── */
    .auth-left {
        background: #001a4d;
        display: flex;
        flex-direction: column;
        position: relative;
        overflow: hidden;
    }

    .auth-left-inner {
        position: relative;
        z-index: 2;
        display: flex;
        flex-direction: column;
        height: 100%;
        padding: 36px 48px 48px;
    }

    .auth-logo-left {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 0;
        flex-shrink: 0;
    }

    .auth-logo-left img { height: 36px; }

    /* Illustration fills space below the text */
    .slide-illustration {
        width: 100%;
        flex: 1;
        display: flex;
        align-items: flex-end;
        justify-content: center;
        margin-top: 24px;
    }

    .slide-illustration svg,
    .slide-illustration img {
        width: 100%;
        max-width: 460px;
        height: auto;
        filter: drop-shadow(0 24px 48px rgba(0,0,0,.25));
    }

    /* Slide indicators */
    .slide-dots {
        display: flex;
        gap: 8px;
        margin-bottom: 20px;
    }

    .slide-dot {
        height: 4px;
        border-radius: 2px;
        background: rgba(255,255,255,0.3);
        transition: width .4s ease, background .4s ease;
        width: 40px;
    }

    .slide-dot.active {
        background: #fff;
        width: 56px;
    }

    /* Slide content */
    .slides-track { position: relative; overflow: hidden; }

    .slide { display: none; }
    .slide.active { display: block; }
    .slide.slide-enter { animation: slideInRight .5s cubic-bezier(.25,.46,.45,.94) forwards; }
    .slide.slide-leave { animation: slideOutLeft .5s cubic-bezier(.25,.46,.45,.94) forwards; position: absolute; top: 0; left: 0; width: 100%; }

    @keyframes slideInRight {
        from { opacity: 0; transform: translateX(60px); }
        to   { opacity: 1; transform: translateX(0); }
    }
    @keyframes slideOutLeft {
        from { opacity: 1; transform: translateX(0); }
        to   { opacity: 0; transform: translateX(-60px); }
    }

    /* Same animation for the illustration */
    .illus-enter { animation: slideInRight .5s cubic-bezier(.25,.46,.45,.94) forwards; }
    .illus-leave { animation: slideOutLeft .5s cubic-bezier(.25,.46,.45,.94) forwards; }

    .slide-eyebrow {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 12px;
        letter-spacing: .04em;
    }

    .slide-heading {
        font-size: clamp(22px, 2.4vw, 32px);
        font-weight: 800;
        line-height: 1.25;
        margin-bottom: 0;
        max-width: 420px;
    }

    /* Light vs dark slide theming */
    .auth-left.theme-dark { background: #001a4d; }
    .auth-left.theme-light { background: #dce8f8; }
    .auth-left.theme-dark .slide-eyebrow { color: rgba(255,255,255,.65); }
    .auth-left.theme-dark .slide-heading { color: #fff; }
    .auth-left.theme-light .slide-eyebrow { color: #001a4d; }
    .auth-left.theme-light .slide-heading { color: #001a4d; }
    .auth-left.theme-dark .auth-logo-left img { filter: brightness(10); }

    /* Step progress on right panel */
    .onboard-steps { display: flex; gap: 6px; margin-bottom: 32px; }
    .onboard-step { height: 4px; border-radius: 2px; flex: 1; background: #e4e9f0; transition: background .3s; }
    .onboard-step.done { background: #001a4d; }

    /* Illustration placeholder SVG when image missing */
    .illus-placeholder { width: 100%; height: 100%; }

    /* ── Right panel ── */
    .auth-right {
        background: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 48px 40px;
    }

    .auth-card {
        width: 100%;
        max-width: 420px;
    }

    .auth-card-logo {
        display: flex;
        justify-content: center;
        margin-bottom: 28px;
    }

    .auth-card-logo img { height: 40px; }

    .auth-card-title {
        text-align: center;
        font-size: 22px;
        font-weight: 800;
        color: #001a4d;
        margin-bottom: 6px;
    }

    .auth-card-sub {
        text-align: center;
        font-size: 13px;
        color: #8898aa;
        margin-bottom: 32px;
    }

    /* Alerts */
    .auth-alert-success {
        background: #edfff4;
        border: 1px solid #a3e4c0;
        color: #15692a;
        font-size: 13px;
        border-radius: 10px;
        padding: 12px 16px;
        margin-bottom: 20px;
    }

    .auth-alert-error {
        background: #fff1f1;
        border: 1px solid #f5c6c6;
        color: #c0392b;
        font-size: 13px;
        border-radius: 10px;
        padding: 12px 16px;
        margin-bottom: 20px;
    }

    /* Form */
    .auth-field { margin-bottom: 20px; }

    .auth-label {
        display: block;
        font-size: 13px;
        font-weight: 600;
        color: #374151;
        margin-bottom: 8px;
    }

    .auth-input-wrap { position: relative; }

    .auth-input {
        width: 100%;
        height: 50px;
        border: 1.5px solid #e4e9f0;
        border-radius: 10px;
        background: #f7f9fc;
        padding: 0 44px 0 16px;
        font-size: 14px;
        color: #1d2b47;
        font-family: inherit;
        outline: none;
        transition: border-color .2s, box-shadow .2s;
    }

    .auth-input:focus {
        border-color: #3b6def;
        background: #fff;
        box-shadow: 0 0 0 3px rgba(59,109,239,.12);
    }

    .auth-input-toggle {
        position: absolute;
        right: 14px;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        cursor: pointer;
        color: #9aabb7;
        display: flex;
        align-items: center;
        padding: 0;
    }

    .auth-input-toggle:hover { color: #374151; }

    .auth-forgot {
        display: block;
        text-align: right;
        font-size: 13px;
        font-weight: 700;
        color: #001a4d;
        text-decoration: none;
        margin-top: 8px;
    }

    .auth-forgot:hover { text-decoration: underline; }

    .auth-btn {
        width: 100%;
        height: 52px;
        border-radius: 12px;
        background: #001a4d;
        color: #fff;
        font-size: 15px;
        font-weight: 700;
        font-family: inherit;
        border: none;
        cursor: pointer;
        margin-top: 28px;
        transition: background .2s, transform .1s;
    }

    .auth-btn:hover:not(:disabled) { background: #002766; }
    .auth-btn:active:not(:disabled) { transform: scale(.99); }
    .auth-btn:disabled { background: #b0bdd4; cursor: not-allowed; }

    .auth-signup {
        text-align: center;
        font-size: 13px;
        color: #6b7280;
        margin-top: 20px;
    }

    .auth-signup a {
        color: #001a4d;
        font-weight: 700;
        text-decoration: none;
    }

    .auth-signup a:hover { text-decoration: underline; }

    /* Wide variant */
    .auth-card.wide { max-width: 580px; }

    /* Mobile */
    @media (max-width: 768px) {
        .auth-shell { grid-template-columns: 1fr; }
        .auth-left { display: none; }
        .auth-right {
            padding: 24px 12px;
            min-height: 100vh;
            align-items: flex-start;
        }
        .auth-card {
            max-width: 100%;
            padding: 0;
        }
        .auth-card.wide { max-width: 100%; }
    }
</style>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<div class="auth-shell">

    {{-- Left panel with feature slides --}}
    <div class="auth-left theme-dark" id="authLeft">
        <div class="auth-left-inner">
            <div class="auth-logo-left">
                <img src="{{ asset('site/images/logo-business.svg') }}" alt="Rex Business">
            </div>

            <div style="margin-top:48px">
                <div class="slide-dots" id="slideDots">
                    <div class="slide-dot active"></div>
                    <div class="slide-dot"></div>
                    <div class="slide-dot"></div>
                    <div class="slide-dot"></div>
                </div>

                <div class="slides-track" id="slidesTrack">
                    {{-- Slide 1: Banking — light --}}
                    <div class="slide active" data-theme="light"
                         data-eyebrow="Banking"
                         data-heading="Enjoy quick transfers and get your account in 5 easy steps"
                         data-illus='<svg viewBox="0 0 320 300" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="40" y="30" width="240" height="210" rx="22" fill="#c8d8ee"/><rect x="58" y="48" width="204" height="175" rx="15" fill="#b0c4de"/><circle cx="160" cy="138" r="68" fill="#8fa8c8"/><circle cx="160" cy="138" r="54" fill="#7090b0"/><circle cx="160" cy="138" r="40" fill="#5a7898"/><circle cx="160" cy="138" r="26" fill="#4a6880" stroke="#3a5870" stroke-width="2"/><circle cx="160" cy="138" r="10" fill="#2a4860"/><line x1="160" y1="112" x2="160" y2="126" stroke="#c8d8ee" stroke-width="3.5" stroke-linecap="round"/><rect x="207" y="132" width="32" height="13" rx="6.5" fill="#8fa8c8"/><rect x="52" y="72" width="12" height="24" rx="5" fill="#6080a0"/><rect x="52" y="192" width="12" height="24" rx="5" fill="#6080a0"/><ellipse cx="108" cy="225" rx="26" ry="9" fill="#f5c518" opacity=".9"/><rect x="82" y="204" width="52" height="22" rx="5" fill="#f5c518" opacity=".9"/><ellipse cx="108" cy="204" rx="26" ry="9" fill="#f7d44c"/><ellipse cx="152" cy="222" rx="24" ry="8" fill="#f5c518" opacity=".8"/><rect x="128" y="203" width="48" height="20" rx="5" fill="#f5c518" opacity=".8"/><ellipse cx="152" cy="203" rx="24" ry="8" fill="#f7d44c"/></svg>'>
                        <div class="slide-eyebrow"></div>
                        <h2 class="slide-heading"></h2>
                    </div>

                    {{-- Slide 2: Savings — dark --}}
                    <div class="slide" data-theme="dark"
                         data-eyebrow="Savings"
                         data-heading="Earn up to 15.5% per annum on your savings plans."
                         data-illus='<svg viewBox="0 0 320 300" fill="none" xmlns="http://www.w3.org/2000/svg"><ellipse cx="155" cy="185" rx="108" ry="96" fill="#f8a0a8"/><ellipse cx="248" cy="195" rx="34" ry="26" fill="#f88090"/><circle cx="238" cy="195" r="7" fill="#c06070"/><circle cx="256" cy="195" r="7" fill="#c06070"/><ellipse cx="112" cy="96" rx="24" ry="31" fill="#f8a0a8"/><ellipse cx="112" cy="96" rx="14" ry="21" fill="#f88090"/><circle cx="210" cy="162" r="10" fill="#fff"/><circle cx="213" cy="162" r="5" fill="#2a3050"/><rect x="136" y="88" width="42" height="9" rx="4.5" fill="#c06070"/><path d="M56 212 Q28 196 38 172 Q50 146 36 132" stroke="#f88090" stroke-width="10" fill="none" stroke-linecap="round"/><circle cx="158" cy="62" r="30" fill="#f5c518"/><circle cx="158" cy="62" r="23" fill="#f7d44c"/><text x="158" y="70" text-anchor="middle" font-size="20" font-weight="800" fill="#c8900a" font-family="serif">₦</text><rect x="102" y="262" width="28" height="36" rx="12" fill="#f88090"/><rect x="146" y="266" width="28" height="33" rx="12" fill="#f88090"/><rect x="178" y="262" width="28" height="36" rx="12" fill="#f88090"/></svg>'>
                        <div class="slide-eyebrow"></div>
                        <h2 class="slide-heading"></h2>
                    </div>

                    {{-- Slide 3: Credit — light --}}
                    <div class="slide" data-theme="light"
                         data-eyebrow="Credit"
                         data-heading="Apply for a loan for your personal and business needs."
                         data-illus='<svg viewBox="0 0 320 300" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="48" y="218" width="224" height="42" rx="9" fill="#86a86e"/><rect x="48" y="196" width="224" height="42" rx="9" fill="#98ba80"/><rect x="48" y="174" width="224" height="42" rx="9" fill="#aacb90"/><rect x="48" y="152" width="224" height="42" rx="9" fill="#bcdc9e"/><rect x="48" y="130" width="224" height="42" rx="9" fill="#ceeda8"/><rect x="48" y="108" width="224" height="42" rx="9" fill="#e0ffb0"/><ellipse cx="160" cy="129" rx="36" ry="26" fill="#b8e888" stroke="#98c868" stroke-width="2"/><text x="160" y="137" text-anchor="middle" font-size="22" font-weight="800" fill="#2a5020" font-family="serif">₦</text><rect x="62" y="113" width="36" height="9" rx="4" fill="#b8e888"/><rect x="222" y="113" width="36" height="9" rx="4" fill="#b8e888"/><rect x="62" y="133" width="36" height="9" rx="4" fill="#b8e888"/><rect x="222" y="133" width="36" height="9" rx="4" fill="#b8e888"/><rect x="128" y="98" width="64" height="166" rx="5" fill="#f5a623" opacity=".55"/></svg>'>
                        <div class="slide-eyebrow"></div>
                        <h2 class="slide-heading"></h2>
                    </div>

                    {{-- Slide 4: Investment — dark --}}
                    <div class="slide" data-theme="dark"
                         data-eyebrow="Investment"
                         data-heading="Let your money earn good returns with our investment plans."
                         data-illus='<svg viewBox="0 0 320 300" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="30" y="20" width="260" height="192" rx="12" fill="#f5c518"/><rect x="40" y="30" width="240" height="172" rx="8" fill="#fffef0"/><line x1="52" y1="192" x2="288" y2="192" stroke="#e0e0e0" stroke-width="1.5"/><line x1="52" y1="156" x2="288" y2="156" stroke="#e0e0e0" stroke-width="1.5"/><line x1="52" y1="120" x2="288" y2="120" stroke="#e0e0e0" stroke-width="1.5"/><line x1="52" y1="84" x2="288" y2="84" stroke="#e0e0e0" stroke-width="1.5"/><polyline points="58,188 96,154 136,170 180,118 220,136 264,86 284,96" stroke="#001a4d" stroke-width="5" fill="none" stroke-linecap="round" stroke-linejoin="round"/><circle cx="96" cy="154" r="6" fill="#001a4d"/><circle cx="180" cy="118" r="6" fill="#001a4d"/><circle cx="264" cy="86" r="6" fill="#001a4d"/><line x1="142" y1="212" x2="108" y2="278" stroke="#c8900a" stroke-width="7" stroke-linecap="round"/><line x1="178" y1="212" x2="212" y2="278" stroke="#c8900a" stroke-width="7" stroke-linecap="round"/><line x1="108" y1="278" x2="212" y2="278" stroke="#c8900a" stroke-width="5" stroke-linecap="round"/></svg>'>
                        <div class="slide-eyebrow"></div>
                        <h2 class="slide-heading"></h2>
                    </div>
                </div>
            </div>

            {{-- Illustration: fills remaining space below the text --}}
            <div class="slide-illustration" id="slideIllustration"></div>

        </div>
    </div>

    {{-- Right panel --}}
    <div class="auth-right">
        <div class="auth-card {{ $wide ?? false ? 'wide' : '' }}">

            @if (isset($step) && isset($totalSteps))
                <div class="onboard-steps">
                    @for ($i = 1; $i <= $totalSteps; $i++)
                        <div class="onboard-step {{ $i <= $step ? 'done' : '' }}"></div>
                    @endfor
                </div>
            @else
                <div class="auth-card-logo">
                    <img src="{{ asset('site/images/logo-business.svg') }}" alt="Rex Business"
                         onerror="this.style.display='none'">
                </div>
            @endif

            @if (session('status'))
                <div class="auth-alert-success">{{ session('status') }}</div>
            @endif

            @if ($errors->any() && ! ($hideErrors ?? false))
                <div class="auth-alert-error">
                    @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                </div>
            @endif

            @yield('content')
        </div>
    </div>
</div>

<script>
(function () {
    const slides  = document.querySelectorAll('.slide');
    const dots    = document.querySelectorAll('.slide-dot');
    const left    = document.getElementById('authLeft');
    const illus   = document.getElementById('slideIllustration');
    const themes  = Array.from(slides).map(s => s.dataset.theme || 'dark');
    let cur = 0;
    let busy = false;

    function populateText(idx) {
        const s  = slides[idx];
        const ew = s.querySelector('.slide-eyebrow');
        const hw = s.querySelector('.slide-heading');
        if (ew) ew.textContent = s.dataset.eyebrow || '';
        if (hw) hw.textContent = s.dataset.heading  || '';
    }

    function applyTheme(idx) {
        if (!left) return;
        left.classList.toggle('theme-dark',  themes[idx] === 'dark');
        left.classList.toggle('theme-light', themes[idx] === 'light');
    }

    function animateIllus(idx) {
        if (!illus) return;
        const s = slides[idx];
        if (!s.dataset.illus) return;

        // fade/slide old illustration out
        illus.classList.remove('illus-enter');
        illus.classList.add('illus-leave');

        setTimeout(() => {
            illus.innerHTML = s.dataset.illus;
            illus.classList.remove('illus-leave');
            illus.classList.add('illus-enter');
        }, 300);
    }

    function goTo(n) {
        if (busy) return;
        busy = true;

        const prev = cur;
        cur = (n + slides.length) % slides.length;

        // dots
        dots[prev].classList.remove('active');
        dots[cur].classList.add('active');

        // outgoing slide
        slides[prev].classList.add('slide-leave');
        setTimeout(() => {
            slides[prev].classList.remove('active', 'slide-leave');
        }, 500);

        // incoming slide
        slides[cur].classList.add('active', 'slide-enter');
        populateText(cur);
        setTimeout(() => {
            slides[cur].classList.remove('slide-enter');
            busy = false;
        }, 500);

        applyTheme(cur);
        animateIllus(cur);
    }

    // init — no animation on first render
    populateText(0);
    applyTheme(0);
    if (illus && slides[0].dataset.illus) {
        illus.innerHTML = slides[0].dataset.illus;
        illus.classList.add('illus-enter');
    }

    setInterval(() => goTo(cur + 1), 4500);
    dots.forEach((d, i) => d.addEventListener('click', () => goTo(i)));
})();
</script>
@endsection
