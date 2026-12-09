@extends('portal.layouts.guest')
@section('title', 'Welcome to Rex!')

@section('content')
<div style="text-align:center;padding:8px 0">

    <div id="confetti-wrap" style="position:fixed;inset:0;pointer-events:none;z-index:999"></div>

    <div style="width:96px;height:96px;border-radius:50%;background:linear-gradient(135deg,#001a4d 0%,#3b6def 100%);display:flex;align-items:center;justify-content:center;margin:0 auto 24px">
        <svg width="44" height="44" viewBox="0 0 24 24" fill="white"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/></svg>
    </div>

    <h1 class="auth-card-title" style="margin-bottom:8px">Account Created!</h1>
    <p class="auth-card-sub" style="margin-bottom:28px">Welcome to Rex Business. Your account is ready to use.</p>

    @if(!empty($account_number))
    <div style="background:#f7f9fc;border:1px solid #e4e9f0;border-radius:16px;padding:20px;margin-bottom:28px">
        <p style="font-size:12px;color:#9aabb7;margin-bottom:6px;text-transform:uppercase;letter-spacing:.06em;font-weight:600">Your Account Number</p>
        <p style="font-size:28px;font-weight:800;color:#001a4d;letter-spacing:.12em;font-family:monospace">{{ $account_number }}</p>
    </div>
    @endif

    <div style="display:flex;flex-direction:column;gap:12px;margin-bottom:24px">
        <div style="display:flex;align-items:center;gap:12px;background:#f7f9fc;border:1px solid #e4e9f0;border-radius:12px;padding:14px 16px;text-align:left">
            <div style="width:36px;height:36px;border-radius:10px;background:#dce8f8;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="#001a4d"><path d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 14H4V8l8 5 8-5v10zm-8-7L4 6h16l-8 5z"/></svg>
            </div>
            <div>
                <p style="font-size:13px;font-weight:700;color:#001a4d;margin-bottom:2px">Verify your BVN</p>
                <p style="font-size:12px;color:#9aabb7">Complete identity verification to unlock full features</p>
            </div>
        </div>
        <div style="display:flex;align-items:center;gap:12px;background:#f7f9fc;border:1px solid #e4e9f0;border-radius:12px;padding:14px 16px;text-align:left">
            <div style="width:36px;height:36px;border-radius:10px;background:#dce8f8;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="#001a4d"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-7 3c1.93 0 3.5 1.57 3.5 3.5S13.93 13 12 13s-3.5-1.57-3.5-3.5S10.07 6 12 6zm7 13H5v-.23c0-.62.28-1.2.76-1.58C7.47 15.82 9.64 15 12 15s4.53.82 6.24 2.19c.48.38.76.97.76 1.58V19z"/></svg>
            </div>
            <div>
                <p style="font-size:13px;font-weight:700;color:#001a4d;margin-bottom:2px">Complete your profile</p>
                <p style="font-size:12px;color:#9aabb7">Add next of kin and upload ID documents</p>
            </div>
        </div>
    </div>

    <a href="{{ route('portal.dashboard') }}" class="auth-btn" style="display:block;text-decoration:none;text-align:center">Continue to Dashboard</a>
</div>

@push('scripts')
<script>
(function () {
    const wrap  = document.getElementById('confetti-wrap');
    const colors = ['#001a4d','#3b6def','#dce8f8','#f7c948','#4ade80','#f87171'];
    const count  = 90;

    for (let i = 0; i < count; i++) {
        const el = document.createElement('div');
        const size = 6 + Math.random() * 8;
        const color = colors[Math.floor(Math.random() * colors.length)];
        const startX = Math.random() * 100;
        const delay  = Math.random() * 1.2;
        const dur    = 2.2 + Math.random() * 1.8;
        el.style.cssText = `
            position:absolute;
            left:${startX}%;
            top:-10px;
            width:${size}px;
            height:${size * (Math.random() > .5 ? 1 : 2.5)}px;
            background:${color};
            border-radius:${Math.random() > .5 ? '50%' : '2px'};
            opacity:.9;
            animation: confettiFall ${dur}s ${delay}s ease-in forwards;
        `;
        wrap.appendChild(el);
    }

    const style = document.createElement('style');
    style.textContent = `
        @keyframes confettiFall {
            0%   { transform: translateY(0) rotate(0deg); opacity: .9; }
            100% { transform: translateY(110vh) rotate(${Math.random() > .5 ? '' : '-'}720deg); opacity: 0; }
        }
    `;
    document.head.appendChild(style);

    setTimeout(() => { wrap.style.display = 'none'; }, 6000);
})();
</script>
@endpush
@endsection
