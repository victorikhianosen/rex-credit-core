@extends('portal.layouts.app')
@section('title', 'Apply for Working Capital')
@section('main_class', 'flex-1 min-h-0 overflow-hidden')

@php
    $existingLetter = $files->has($fileKey('board_resolution_letter'));
    $stepWords      = ['one','two','three','four','five','six','seven','eight','nine','ten'];
    $prevStepWord   = $stepWords[($currentStep ?? 4) - 2] ?? 'three';
    $currentStepWord = $stepWords[($currentStep ?? 4) - 1] ?? 'four';
@endphp

@section('content')
<style>
    .wc-workspace { display:grid; grid-template-columns:minmax(600px,1fr) 465px; height:100%; min-height:0; overflow:hidden; }
    .wc-step { height:100%; overflow-y:auto; background:#fff; padding:60px 40px 55px; }
    .wc-form { width:min(100%,575px); margin:0 auto; }
    .wc-title { margin:0 0 7px; font-size:21px; line-height:1.25; font-weight:750; color:#080808; }
    .wc-subtitle { margin:0 0 20px; color:#9a9a9a; font-size:12px; }
    .wc-step-label { margin-bottom:8px; color:#5978ad; font-size:14px; }
    .wc-progress { height:6px; margin-bottom:28px; display:flex; gap:2px; }
    .wc-progress span { flex:1; border-radius:6px; background:#ededed; }
    .wc-progress span.active { background:#a9c9ff; }
    .wc-section-title { margin:0 0 20px; color:#080808; font-size:18px; font-weight:750; }
    .wc-instructions { display:flex; gap:12px; background:#fffbea; border:1px solid #f5e49a; border-radius:10px; padding:16px 18px; margin-bottom:20px; }
    .wc-instructions-icon { font-size:18px; flex:none; margin-top:1px; }
    .wc-instructions-body { font-size:13px; color:#5a4a00; line-height:1.6; }
    .wc-instructions-body strong { display:block; margin-bottom:3px; color:#3d3200; font-size:13px; }
    .wc-sample-card { display:flex; align-items:center; gap:14px; border-radius:10px; background:#fff7f0; border:1px solid #f5dbc8; padding:18px 20px; margin-bottom:28px; }
    .wc-sample-icon { width:46px; height:46px; border-radius:50%; background:#f5dbc8; display:grid; place-items:center; flex:none; color:#c46a1a; }
    .wc-sample-copy { flex:1; min-width:0; }
    .wc-sample-copy strong { display:block; color:#1d2b47; font-size:14px; font-weight:700; }
    .wc-sample-copy small { display:block; margin-top:3px; color:#9a7050; font-size:12px; }
    .wc-sample-btn { border:0; border-radius:8px; background:#062b70; color:#fff; padding:10px 22px; cursor:pointer; font:inherit; font-size:13px; font-weight:600; white-space:nowrap; text-decoration:none; }
    .wc-sample-btn:hover { background:#0b3a8e; }
    .wc-upload-label-row { display:flex; align-items:baseline; gap:6px; margin-bottom:10px; }
    .wc-upload-label-row span { font-size:14px; color:#101010; }
    .wc-upload { display:flex; align-items:center; gap:14px; min-height:74px; border-radius:8px; background:#f0f4ff; padding:12px 18px; }
    .wc-upload-icon { width:34px; height:34px; flex:none; color:#83aaf1; }
    .wc-upload-copy { flex:1; min-width:0; }
    .wc-upload-copy strong { display:block; color:#66718e; font-size:13px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .wc-upload-copy small { display:block; margin-top:3px; color:#8296bd; font-size:11px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .wc-upload-button { border:0; border-radius:7px; background:#d7e4ff; color:#082e70; padding:8px 17px; cursor:pointer; font:inherit; font-size:13px; }
    .wc-upload-button:hover { background:#c7d9fb; }
    .wc-upload-name { margin:7px 0 0; color:#16834a; font-size:13px; }
    .wc-actions { display:flex; gap:16px; margin-top:32px; padding-bottom:20px; }
    .wc-button { min-width:0; height:auto; border:0; border-radius:8px; cursor:pointer; font:inherit; font-size:14px; padding:11px 24px; }
    .wc-button.previous { background:#b3d0ff; color:#082e70; text-decoration:none; display:grid; place-items:center; }
    .wc-button.proceed { background:#062b70; color:#fff; }
    .wc-error { margin-top:7px; color:#df1f28; font-size:14px; }
    .wc-checklist { background:#f1f5ff; padding:148px 32px 40px; height:100%; min-height:0; overflow-y:auto; box-sizing:border-box; }
    .checklist-art { margin-bottom:10px; }
    .checklist-title { margin:0 0 10px; color:#080808; font-size:20px; font-weight:750; }
    .checklist-desc { margin-bottom:32px; color:#a0a0a0; font-size:12px; }
    .checklist { list-style:none; padding:0; margin:0; }
    .checklist li { display:flex; align-items:center; gap:13px; min-height:45px; position:relative; color:#151515; font-size:14px; }
    .checklist li:not(:last-child):after { content:''; position:absolute; left:10px; top:31px; height:26px; width:3px; background:#d7e4ff; }
    .checklist li.done:not(:last-child):after { background:#092e71; }
    .check { width:21px; height:21px; border-radius:5px; background:#d7e4ff; color:#092e71; display:grid; place-items:center; font-weight:800; font-size:13px; z-index:1; flex:none; }
    .check.done-check { background:#092e71; color:#fff; }
    @media (max-width:850px) {
        .wc-workspace { height:auto; overflow:visible; display:flex; flex-direction:column; }
        .wc-step { padding:35px 20px 40px; }
        .wc-checklist { height:auto; overflow:visible; padding:35px 24px; }
        .wc-sample-card { flex-wrap:wrap; }
        .wc-button { flex:1; }
    }
</style>

<div class="wc-workspace">
<main class="wc-step" x-data="{ fileName: '', fileNote: '', fileError: '' }">
    <div class="wc-form">
        <h1 class="wc-title">Apply for Working Capital</h1>
        <p class="wc-subtitle">For regulatory compliance, please provide accurate information</p>

        <div class="wc-step-label">Step {{ $currentStep ?? 4 }}</div>
        <div class="wc-progress" aria-label="Application progress">
            @for ($i = 1; $i <= 4; $i++)<span class="{{ $i <= ($currentStep ?? 4) ? 'active' : '' }}"></span>@endfor
        </div>

        <h2 class="wc-section-title">Board Resolution Letter</h2>

        <div class="wc-sample-card">
            <div class="wc-sample-icon">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <rect x="4" y="2" width="16" height="20" rx="3" stroke="currentColor" stroke-width="2"/>
                    <path d="M8 7h8M8 11h8M8 15h5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
            </div>
            <div class="wc-sample-copy">
                <strong>Board Resolution Letter Template</strong>
                <small>Download, sign, and upload the completed letter below.</small>
            </div>
            <a href="{{ asset('assets/sample_board_resolution_letter.pdf') }}" class="wc-sample-btn" download>Download</a>
        </div>

        <form method="POST" action="{{ route('portal.applications.section.save', [$loanType, $currentStepWord]) }}"
              enctype="multipart/form-data">
            @csrf

            <div class="wc-upload-label-row">
                <span>Upload Signed Board Resolution Letter</span>
                <span style="font-size:12px;color:#9a9a9a">(optional)</span>
            </div>

            <div class="wc-upload">
                <svg class="wc-upload-icon" viewBox="0 0 72 72" fill="none" aria-hidden="true">
                    <rect x="10" y="8" width="52" height="56" rx="11" stroke="currentColor" stroke-width="5"/>
                    <path d="M24 36h24M24 48h16M24 24h24" stroke="currentColor" stroke-width="4.5" stroke-linecap="round"/>
                </svg>
                <div class="wc-upload-copy">
                    <strong x-text="fileName || 'Board Resolution Letter (.pdf or .jpeg)'"></strong>
                    <small x-text="fileNote || 'Signed by your board of directors'"></small>
                </div>
                <label class="wc-upload-button">Upload
                    <input type="file" name="board_resolution_letter" accept=".jpg,.jpeg,.png,.pdf"
                           style="position:absolute;width:1px;height:1px;opacity:0;overflow:hidden;"
                           @change="
                               const f = $event.target.files[0];
                               if (!f) return;
                               fileError = '';
                               if (f.size > 10 * 1024 * 1024) { fileError = 'File too large (maximum 10MB).'; return; }
                               fileName = f.name; fileNote = 'File selected';
                           ">
                </label>
            </div>

            @if ($existingLetter)
                <div class="wc-upload-name">Document uploaded ✓</div>
            @endif
            <div x-show="fileError" x-text="fileError" class="wc-error" x-cloak></div>
            @error('board_resolution_letter') <div class="wc-error">{{ $message }}</div> @enderror

            <div class="wc-actions">
                <a href="{{ route('portal.applications.section', [$loanType, $prevStepWord]) }}" class="wc-button previous">Previous</a>
                <button type="submit" class="wc-button proceed">Proceed</button>
            </div>
        </form>
    </div>
</main>

<aside class="wc-checklist">
    <div class="checklist-art">
        <svg width="80" height="80" viewBox="0 0 80 80" fill="none" aria-hidden="true">
            <rect x="12" y="8" width="56" height="64" rx="12" fill="#d7e4ff"/>
            <rect x="20" y="22" width="30" height="5" rx="2.5" fill="#a9c9ff"/>
            <rect x="20" y="33" width="40" height="5" rx="2.5" fill="#a9c9ff"/>
            <rect x="20" y="44" width="24" height="5" rx="2.5" fill="#a9c9ff"/>
            <circle cx="60" cy="60" r="16" fill="#062b70"/>
            <path d="M53 60l5 5 9-9" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    </div>
    <h2 class="checklist-title">Application Checklist</h2>
    <p class="checklist-desc">For regulatory compliance, please provide accurate information</p>
    <ul class="checklist">
        <li class="done"><span class="check done-check">✓</span><span>Basic Loan Details</span></li>
        <li class="done"><span class="check done-check">✓</span><span>Financial Info</span></li>
        <li class="done"><span class="check done-check">✓</span><span>Guarantees Personal / Corporate</span></li>
        <li class="current"><span class="check done-check">✓</span><span style="font-weight:750">Board Resolution Letter</span></li>
    </ul>
</aside>
</div>
@endsection
