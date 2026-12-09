@extends('portal.layouts.app')
@section('title', 'Apply for Invoice Discounting')
@section('main_class', 'flex-1 min-h-0 overflow-hidden')

@php
    $fileKey         = $fileKey ?? fn (string $k) => $k;
    $existingLetter  = $files->has($fileKey('domiciliation_letter_upload'));
@endphp

@section('content')
<style>
    .invoice-workspace { display:grid; grid-template-columns:minmax(600px,1fr) 465px; height:100%; min-height:0; overflow:hidden; }
    .invoice-step { height:100%; overflow-y:auto; background:#fff; padding:60px 40px 55px; }
    .invoice-form { width:min(100%,575px); margin:0 auto; }
    .invoice-title { margin:0 0 7px; font-size:21px; line-height:1.25; font-weight:750; color:#080808; }
    .invoice-subtitle { margin:0 0 20px; color:#9a9a9a; font-size:12px; }
    .invoice-step-label { margin-bottom:8px; color:#5978ad; font-size:14px; }
    .invoice-progress { height:6px; margin-bottom:28px; display:flex; gap:2px; }
    .invoice-progress span { flex:1; border-radius:6px; background:#ededed; }
    .invoice-progress span.active { background:#a9c9ff; }
    .invoice-section-title { margin:0 0 20px; color:#080808; font-size:18px; font-weight:750; }
    .invoice-instructions { display:flex; gap:12px; background:#fffbea; border:1px solid #f5e49a; border-radius:10px; padding:16px 18px; margin-bottom:20px; }
    .invoice-instructions-icon { font-size:18px; flex:none; margin-top:1px; }
    .invoice-instructions-body { font-size:13px; color:#5a4a00; line-height:1.6; }
    .invoice-instructions-body strong { display:block; margin-bottom:3px; color:#3d3200; font-size:13px; }
    .invoice-sample-card { display:flex; align-items:center; gap:14px; border-radius:10px; background:#fff7f0; border:1px solid #f5dbc8; padding:18px 20px; margin-bottom:28px; }
    .invoice-sample-icon { width:46px; height:46px; border-radius:50%; background:#f5dbc8; display:grid; place-items:center; flex:none; color:#c46a1a; }
    .invoice-sample-copy { flex:1; min-width:0; }
    .invoice-sample-copy strong { display:block; color:#1d2b47; font-size:14px; font-weight:700; }
    .invoice-sample-copy small { display:block; margin-top:3px; color:#9a7050; font-size:12px; }
    .invoice-sample-btn { border:0; border-radius:8px; background:#062b70; color:#fff; padding:10px 22px; cursor:pointer; font:inherit; font-size:13px; font-weight:600; white-space:nowrap; }
    .invoice-sample-btn:hover { background:#0b3a8e; }
    .invoice-upload-label-row { display:flex; align-items:baseline; gap:6px; margin-bottom:10px; }
    .invoice-upload-label-row span { font-size:14px; color:#101010; }
    .invoice-upload-label-row .optional { font-size:12px; color:#9a9a9a; }
    .invoice-upload { display:flex; align-items:center; gap:14px; min-height:74px; border-radius:8px; background:#f0f4ff; padding:12px 18px; }
    .invoice-upload-icon { width:34px; height:34px; flex:none; color:#83aaf1; }
    .invoice-upload-copy { flex:1; min-width:0; }
    .invoice-upload-copy strong { display:block; color:#66718e; font-size:13px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .invoice-upload-copy small { display:block; margin-top:3px; color:#8296bd; font-size:11px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .invoice-upload-button { border:0; border-radius:7px; background:#d7e4ff; color:#082e70; padding:8px 17px; cursor:pointer; font:inherit; font-size:13px; }
    .invoice-upload-button:hover { background:#c7d9fb; }
    .invoice-upload-name { margin:7px 0 0; color:#16834a; font-size:13px; }
    .invoice-actions { display:flex; gap:16px; margin-top:32px; padding-bottom:20px; }
    .invoice-button { min-width:0; height:auto; border:0; border-radius:8px; cursor:pointer; font:inherit; font-size:14px; padding:11px 24px; }
    .invoice-button.previous { background:#b3d0ff; color:#082e70; text-decoration:none; display:grid; place-items:center; }
    .invoice-button.skip { background:#e8edf7; color:#4c5b75; text-decoration:none; display:grid; place-items:center; }
    .invoice-button.proceed { background:#062b70; color:#fff; }
    .invoice-error { margin-top:7px; color:#df1f28; font-size:14px; }
    .invoice-checklist { background:#f1f5ff; padding:148px 32px 40px; height:100%; min-height:0; overflow-y:auto; box-sizing:border-box; }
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
        .invoice-workspace { height:auto; overflow:visible; display:flex; flex-direction:column; }
        .invoice-step { padding:35px 20px 40px; }
        .invoice-checklist { height:auto; overflow:visible; padding:35px 24px; }
        .invoice-sample-card { flex-wrap:wrap; }
        .invoice-button { flex:1; }
    }
</style>

<div class="invoice-workspace">
<main class="invoice-step" x-data="domiciliationStep({{ $existingLetter ? 'true' : 'false' }})">
    <div class="invoice-form">
        <h1 class="invoice-title">Apply for Invoice Discounting</h1>
        <p class="invoice-subtitle">For regulatory compliance, please provide accurate information</p>

        <div class="invoice-step-label">Step {{ $currentStep ?? 5 }}</div>
        <div class="invoice-progress" aria-label="Application progress">
            @for ($i = 1; $i <= 5; $i++) <span class="{{ $i <= ($currentStep ?? 5) ? 'active' : '' }}"></span> @endfor
        </div>

        <h2 class="invoice-section-title">Domiciliation Letter (Assignment of Receivables)</h2>

        <div class="invoice-instructions">
            <span class="invoice-instructions-icon">⚠️</span>
            <div class="invoice-instructions-body">
                <strong>Instructions:</strong>
                Sign this document and upload a scanned copy here. It confirms that your receivable will be paid into a designated Rex account.
            </div>
        </div>

        <div class="invoice-sample-card">
            <div class="invoice-sample-icon">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <rect x="4" y="2" width="16" height="20" rx="3" stroke="currentColor" stroke-width="2"/>
                    <path d="M8 7h8M8 11h8M8 15h5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
            </div>
            <div class="invoice-sample-copy">
                <strong>Sample Domiciliation Letter</strong>
                <small>The user downloads, signs, and uploads back.</small>
            </div>
            <a href="{{ asset('assets/sample_domiciliation_letter.pdf') }}" class="invoice-sample-btn" download>Download</a>
        </div>

        <form method="POST" action="{{ route('portal.applications.section.save', [$loanType, 'five']) }}" enctype="multipart/form-data">
            @csrf

            <div class="invoice-upload-label-row">
                <span>Upload Signed Domiciliation Letter</span>
                <span class="optional">(optional)</span>
            </div>

            <div class="invoice-upload">
                <svg class="invoice-upload-icon" viewBox="0 0 72 72" fill="none" aria-hidden="true">
                    <rect x="10" y="8" width="52" height="56" rx="11" stroke="currentColor" stroke-width="5"/>
                    <path d="M24 36h24M24 48h16M24 24h24" stroke="currentColor" stroke-width="4.5" stroke-linecap="round"/>
                </svg>
                <div class="invoice-upload-copy">
                    <strong x-text="fileName || 'Domiciliation Letter pdf. or .jpeg'"></strong>
                    <small x-text="fileNote">This directs the counterparty to pay us directly</small>
                </div>
                <label class="invoice-upload-button">Upload
                    <input type="file" name="domiciliation_letter_upload" accept=".jpg,.jpeg,.png,.pdf" style="position:absolute;width:1px;height:1px;opacity:0;overflow:hidden;" @change="selectFile($event)">
                </label>
            </div>

            @if ($existingLetter)
                <div class="invoice-upload-name">Document uploaded ✓</div>
            @endif
            <div x-show="fileError" x-text="fileError" class="invoice-error"></div>
            @error('domiciliation_letter_upload') <div class="invoice-error">{{ $message }}</div> @enderror

            <div class="invoice-actions pb-24">
                <a href="{{ route('portal.applications.section', [$loanType, 'four']) }}" class="invoice-button previous">Previous</a>
                <a href="{{ route('portal.applications.section.save', [$loanType, 'five']) }}" class="invoice-button skip"
                   onclick="event.preventDefault(); this.closest('form').querySelector('[name=_skip]').value=1; this.closest('form').submit()">Skip</a>
                <input type="hidden" name="_skip" value="0">
                <button type="submit" class="invoice-button proceed">Proceed</button>
            </div>
        </form>
    </div>
</main>

<aside class="invoice-checklist">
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
        <li class="done"><span class="check done-check">✓</span><span>Commercial Invoice Details</span></li>
        <li class="done"><span class="check done-check">✓</span><span>Financial Info</span></li>
        <li class="done"><span class="check done-check">✓</span><span>Guarantees Personal / Corporate</span></li>
        <li class="current"><span class="check done-check">✓</span><span style="font-weight:750">Domiciliation Letter</span></li>
    </ul>
</aside>
</div>

@push('scripts')
<script>
function domiciliationStep(hasExistingDoc) {
    return {
        fileName: '', fileNote: 'This directs the counterparty to pay us directly', fileError: '',
        selectFile(event) {
            const file = event.target.files[0];
            if (!file) return;
            this.fileError = '';
            if (file.size > 10 * 1024 * 1024) {
                this.fileError = 'File too large (maximum 10MB).';
                this.fileName = '';
                return;
            }
            this.fileName = file.name;
            this.fileNote = 'File selected';
        },
    };
}
</script>
@endpush
@endsection
