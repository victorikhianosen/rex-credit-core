@extends('portal.layouts.app')
@section('title', 'Dashboard')

@section('content')
@php
    $gradients = [
        'from-[#20206f] to-[#3027b9]', 'from-[#0754df] to-[#3027b9]', 'from-[#a448ff] to-[#3027b9]',
        'from-[#12b76a] to-[#0a8a4f]', 'from-[#c44a00] to-[#8a3300]',
    ];
    // $viewingAccount/$totalCredit/$totalDebit come from the controller, scoped to whichever
    // account the header's business switcher (session) currently points at.
    $accountHolder = $viewingAccount
        ? ($viewingAccount->account_name ?: trim($borrower->first_name.' '.$borrower->last_name))
        : trim($borrower->first_name.' '.$borrower->last_name);
@endphp

<div class="mb-6">
    <h1 class="text-[22px] font-bold">Welcome,</h1>
    <p class="text-xs text-[#9a9a9a] mt-1">View and manage your dashboard overview</p>
</div>

<div class="relative overflow-hidden mb-6 pb-3" id="card-strip-wrapper">
    <div class="dashboard-account-strip flex gap-4" id="card-strip">
        @php
            $cardItems = $accountsList->count() ? $accountsList : collect([null]);
        @endphp
        @foreach ($cardItems as $i => $account)
            @php
                $isBusiness = $account && (bool) $account->business_id;
                $name = $account
                    ? ($isBusiness ? ($account->business?->business_name ?: 'Business') : ($account->account_name ?: $borrower->first_name.' '.$borrower->last_name))
                    : 'Open your wallet';
                $isPrimary = $account && $viewingAccount && $account->id === $viewingAccount->id;
            @endphp
            <div class="min-w-[340px] w-[340px] shrink-0 flex flex-col bg-gradient-to-r {{ $gradients[$i % count($gradients)] }} text-white rounded-2xl p-6 min-h-[270px] shadow-sm {{ $isPrimary ? 'ring-2 ring-[#182c74] ring-offset-2' : '' }}">
                <div class="flex justify-between items-start">
                    <div>
                        <h3 class="font-bold text-[16px]">{{ $name }} @if ($isPrimary)<span class="bg-white/20 text-[10px] px-2 py-1 rounded-full">✓ Viewing</span>@endif</h3>
                        @if ($account)
                            <p x-data="{ copied: false }"
                               @click.stop="navigator.clipboard.writeText('{{ $account->account_number }}').then(() => { copied = true; setTimeout(() => copied = false, 2000) })"
                               class="text-xs text-indigo-200 mt-2 inline-flex items-center gap-1.5 cursor-pointer select-none group"
                               title="Click to copy">
                                {{ $account->account_number ?? '—' }} - {{ strtoupper($account->status ?? 'active') }}
                                <i x-show="!copied" data-lucide="copy" class="w-3 h-3 opacity-50 group-hover:opacity-100 transition"></i>
                                <i x-show="copied" data-lucide="check" class="w-3 h-3 text-green-300" x-cloak></i>
                            </p>
                        @else
                            <p class="text-xs text-indigo-200 mt-2">Verify your BVN to open a Rex Channels wallet.</p>
                        @endif
                    </div>
                    @if ($account)
                        <a href="{{ route('portal.transactions', $account->account_number) }}" class="text-[11px] underline underline-offset-2 opacity-80 hover:opacity-100">View Transaction History</a>
                    @endif
                </div>
                @if ($account)
                    <div class="flex items-center gap-3 mt-8">
                        <span class="text-[32px] font-extrabold">₦{{ number_format((float) $account->ledger_balance, 0) }}</span>
                        <button class="bg-white/15 rounded-lg p-2"><i data-lucide="eye" class="w-5 h-5"></i></button>
                    </div>
                @endif
                <a href="{{ $account ? route('portal.transfer.account', $account->account_number) : route('portal.transfer') }}" class="block w-full text-center bg-white text-[#062967] rounded-xl py-3 mt-auto font-bold text-sm">Transfer</a>
            </div>
        @endforeach
    </div>
</div>

<style>
    #card-strip-wrapper { cursor: grab; user-select: none; }
    #card-strip-wrapper.is-dragging { cursor: grabbing; }
    #card-strip-wrapper.is-dragging * { pointer-events: none; }
    #card-strip { will-change: transform; }
</style>

<script>
(function () {
    const wrapper = document.getElementById('card-strip-wrapper');
    const strip   = document.getElementById('card-strip');
    if (!strip || !wrapper) return;

    let maxScroll  = Math.max(0, strip.scrollWidth - wrapper.clientWidth);
    let pos        = 0;

    function recalc() { maxScroll = Math.max(0, strip.scrollWidth - wrapper.clientWidth); }
    window.addEventListener('load', recalc);
    window.addEventListener('resize', recalc);

    // ── Mouse drag ────────────────────────────────────────────────────────
    let mouseDown   = false;
    let startX      = 0;
    let startPos    = 0;
    let didDrag     = false;

    wrapper.addEventListener('mousedown', (e) => {
        // only primary button
        if (e.button !== 0) return;
        mouseDown = true;
        didDrag   = false;
        startX    = e.clientX;
        startPos  = pos;
    });

    window.addEventListener('mousemove', (e) => {
        if (!mouseDown) return;
        const delta = e.clientX - startX;
        if (Math.abs(delta) > 3) {
            didDrag = true;
            wrapper.classList.add('is-dragging');
        }
        if (!didDrag) return;
        pos = Math.min(maxScroll, Math.max(0, startPos - delta));
        strip.style.transform = `translateX(-${pos}px)`;
    });

    window.addEventListener('mouseup', (e) => {
        if (!mouseDown) return;
        mouseDown = false;
        wrapper.classList.remove('is-dragging');
        if (didDrag) {
            // swallow the click so links don't fire after a drag
            e.stopPropagation();
        }
    }, true); // capture so we beat link handlers

    // prevent click on child links/buttons after a drag
    wrapper.addEventListener('click', (e) => {
        if (didDrag) {
            e.preventDefault();
            e.stopPropagation();
            didDrag = false;
        }
    }, true);

    // ── Touch drag ────────────────────────────────────────────────────────
    let touchStartX   = 0;
    let touchStartPos = 0;

    wrapper.addEventListener('touchstart', (e) => {
        touchStartX   = e.touches[0].clientX;
        touchStartPos = pos;
    }, { passive: true });

    wrapper.addEventListener('touchmove', (e) => {
        const delta = touchStartX - e.touches[0].clientX;
        pos = Math.min(maxScroll, Math.max(0, touchStartPos + delta));
        strip.style.transform = `translateX(-${pos}px)`;
    }, { passive: true });

    // ── Mouse wheel / trackpad ───────────────────────────────────────────────
    wrapper.addEventListener('wheel', (e) => {
        if (maxScroll <= 0) return;
        // Trackpads report horizontal intent as deltaX; a plain vertical wheel also
        // scrolls the strip sideways, since there's nothing to scroll vertically here.
        const delta = Math.abs(e.deltaX) > Math.abs(e.deltaY) ? e.deltaX : e.deltaY;
        pos = Math.min(maxScroll, Math.max(0, pos + delta));
        strip.style.transform = `translateX(-${pos}px)`;
        e.preventDefault();
    }, { passive: false });
})();
</script>


@if ($viewingAccount)
    <div class="text-xs text-[#999] flex items-center gap-2 mb-4">
        <i data-lucide="house" class="w-4 h-4 text-[#062967]"></i>Showing figures for <b class="text-[#27324d]">{{ $accountHolder }}</b> · {{ $viewingAccount->account_number }}
    </div>
@endif

<div class="grid grid-cols-2 gap-6 mb-8">
    <div class="rounded-xl bg-[#f1f5ff] p-6 h-32">
        <p class="text-sm text-[#999]">Total Credit</p>
        <p class="text-[30px] font-extrabold text-[#202b48] mt-3">₦{{ number_format($totalCredit, 2) }}</p>
    </div>
    <div class="rounded-xl bg-[#fff4f4] p-6 h-32">
        <p class="text-sm text-[#999]">Total Debit</p>
        <p class="text-[30px] font-extrabold text-[#202b48] mt-3">₦{{ number_format($totalDebit, 2) }}</p>
    </div>
</div>

<div class="soft-card overflow-hidden mb-8">
    @php
        $acctMap = $accountsList->keyBy('id');
        $firstAcct = $accountsList->first();
    @endphp
    <div class="p-5 font-bold text-[#27324d]">
        Recent Transactions <span class="font-normal text-slate-400">— All Accounts</span>
        <a href="{{ route('portal.transactions.all') }}" class="float-right text-xs font-medium text-[#062967] hover:underline">See All</a>
    </div>
    @if ($recentTransactions->isNotEmpty())
        <div class="grid bg-[#f0f1f4] px-4 py-3 text-[11px] font-bold text-slate-500" style="grid-template-columns:50px 90px 1fr 110px 70px 90px 70px">
            <span>#</span><span>Date</span><span>Description</span><span>Account</span><span>Type</span><span>Amount</span><span>Status</span>
        </div>
        @foreach ($recentTransactions as $txn)
            @php
                $isCredit = (float) $txn->credit > 0;
                $amount   = $isCredit ? (float) $txn->credit : (float) $txn->debit;
                $when     = $txn->posted_at ?? $txn->effective_at ?? $txn->transaction_date;
                $txAcct   = $acctMap->get($txn->savings_id);
                $txAcctName = $txAcct?->account_name ?? $txAcct?->account_number ?? '—';
            @endphp
            <a href="{{ $txAcct ? route('portal.transactions', $txAcct->account_number) : '#' }}"
               class="grid px-4 py-3 text-xs border-t border-slate-100 items-center hover:bg-[#f8f9ff] transition"
               style="grid-template-columns:50px 90px 1fr 110px 70px 90px 70px">
                <span class="text-slate-400">{{ $txn->id }}</span>
                <span>{{ is_string($when) ? \Carbon\Carbon::parse($when)->format('j M Y') : ($when?->format('j M Y') ?? '—') }}</span>
                <span class="truncate pr-2">{{ $txn->transaction_description ?: ucfirst(str_replace('_', ' ', (string) $txn->category)) ?: 'Transaction' }}</span>
                <span class="truncate text-slate-500">{{ $txAcctName }}</span>
                <span>{{ $isCredit ? 'Credit' : 'Debit' }}</span>
                <span class="font-semibold {{ $isCredit ? 'text-emerald-600' : 'text-rose-600' }}">{{ $isCredit ? '+' : '-' }}₦{{ number_format($amount, 2) }}</span>
                <span class="text-slate-500">Posted</span>
            </a>
        @endforeach
    @else
        <div class="p-8 text-center text-xs text-slate-400">No transactions found.</div>
    @endif
</div>

<div class="soft-card overflow-hidden">
    <div class="p-5 font-bold text-[#27324d] flex items-center justify-between">
        Recent Applications
        @if (Route::has('portal.applications.index'))
            <a href="{{ route('portal.applications.index') }}" class="text-xs font-medium text-[#062967]">See All</a>
        @endif
    </div>
    @forelse ($applications as $application)
        <div class="flex items-center justify-between px-5 py-3 border-t border-slate-100 text-sm">
            <div>
                <div class="font-medium">{{ implode(' ', array_map('ucfirst', explode('_', $application->loan_type))) }} Loan · ₦{{ number_format((float) $application->loan_amount, 2) }}</div>
                <div class="text-xs text-gray-500">{{ $application->reference }} · {{ $application->created_at?->format('j M Y') }}</div>
            </div>
            <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-gray-100 text-gray-700">{{ ucfirst(str_replace('_', ' ', $application->status)) }}</span>
        </div>
    @empty
        <p class="text-sm text-gray-500 p-5">No applications yet.</p>
    @endforelse
</div>
@endsection

@if (session('account_created'))
@push('scripts')
<script>
(function () {
    var data = @json(session('account_created'));

    // ── confetti ──────────────────────────────────────────────────────────────
    var wrap   = document.createElement('div');
    wrap.style.cssText = 'position:fixed;inset:0;pointer-events:none;z-index:9998;overflow:hidden';
    document.body.appendChild(wrap);
    var colors = ['#001a4d','#3b6def','#dce8f8','#f7c948','#4ade80','#f87171','#a78bfa'];
    for (var i = 0; i < 110; i++) {
        var el   = document.createElement('div');
        var size = 6 + Math.random() * 9;
        var tall = Math.random() > .5;
        el.style.cssText = [
            'position:absolute',
            'left:' + (Math.random()*100) + '%',
            'top:-16px',
            'width:' + size + 'px',
            'height:' + (tall ? size*2.5 : size) + 'px',
            'background:' + colors[Math.floor(Math.random()*colors.length)],
            'border-radius:' + (Math.random()>.5 ? '50%' : '2px'),
            'opacity:.92',
            'animation:cfFall ' + (2.4+Math.random()*2) + 's ' + (Math.random()*1.4) + 's ease-in forwards',
        ].join(';');
        wrap.appendChild(el);
    }
    var sty = document.createElement('style');
    sty.textContent = '@keyframes cfFall{0%{transform:translateY(0) rotate(0deg);opacity:.92}100%{transform:translateY(110vh) rotate(720deg);opacity:0}}';
    document.head.appendChild(sty);
    setTimeout(function(){ wrap.remove(); }, 6000);

    // ── modal ─────────────────────────────────────────────────────────────────
    var overlay = document.createElement('div');
    overlay.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:9999;display:flex;align-items:center;justify-content:center;padding:16px';

    var acctHtml = data.account_number
        ? '<div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:14px;padding:20px;margin-bottom:20px;text-align:center">'
          + '<p style="font-size:11px;font-weight:700;color:#15803d;text-transform:uppercase;letter-spacing:.08em;margin-bottom:8px">Your Account Number</p>'
          + '<p style="font-size:28px;font-weight:800;color:#001a4d;letter-spacing:.1em;font-family:monospace;margin-bottom:12px">' + data.account_number + '</p>'
          + '<button onclick="navigator.clipboard.writeText(\'' + data.account_number + '\').then(function(){var b=document.getElementById(\'copy-btn\');b.textContent=\'Copied!\';setTimeout(function(){b.textContent=\'Copy number\'},1800)})" id="copy-btn" style="display:inline-flex;align-items:center;gap:6px;padding:7px 16px;border:1.5px solid #bbf7d0;border-radius:8px;background:#fff;font-size:13px;font-weight:600;color:#15803d;cursor:pointer">'
          + '<svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M16 1H4c-1.1 0-2 .9-2 2v14h2V3h12V1zm3 4H8c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h11c1.1 0 2-.9 2-2V7c0-1.1-.9-2-2-2zm0 16H8V7h11v14z"/></svg>Copy number</button>'
          + '<p style="font-size:12px;color:#6b7280;margin-top:10px">Save this number — you\'ll need it to receive transfers.</p>'
          + '</div>'
        : '';

    overlay.innerHTML = '<div style="background:#fff;border-radius:24px;padding:36px 28px;max-width:400px;width:100%;text-align:center;position:relative">'
        + '<div style="width:64px;height:64px;border-radius:50%;background:#f0fdf4;display:flex;align-items:center;justify-content:center;margin:0 auto 20px">'
        + '<svg width="30" height="30" viewBox="0 0 24 24" fill="#22c55e"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/></svg>'
        + '</div>'
        + '<h2 style="font-size:22px;font-weight:800;color:#001a4d;margin-bottom:6px">Account Created!</h2>'
        + '<p style="font-size:14px;color:#6b7280;margin-bottom:24px">Welcome, ' + data.name + '. Your Rex Business account is ready.</p>'
        + acctHtml
        + '<button onclick="document.getElementById(\'acct-modal\').remove()" style="width:100%;height:52px;border-radius:12px;background:#001a4d;color:#fff;font-size:15px;font-weight:700;border:none;cursor:pointer">Continue to Dashboard</button>'
        + '</div>';

    overlay.id = 'acct-modal';
    overlay.addEventListener('click', function(e){ if(e.target===overlay) overlay.remove(); });
    document.body.appendChild(overlay);
})();
</script>
@endpush
@endif
