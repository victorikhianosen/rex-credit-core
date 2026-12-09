@extends('portal.layouts.app')
@section('title', 'Apply for Invoice Discounting')
@section('main_class', 'flex-1 min-h-0 overflow-hidden')

@php
    $sectionFields = $section['groups']['_'] ?? [];
    $existingInvoice = $files->has($fileKey('invoice_upload'));
    $answer = fn (string $key) => old($key, $answers[$key] ?? '');
    $counterparty = $answer('counterparty') ?: 'Private Company';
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
    .invoice-section-title { margin:0 0 27px; color:#080808; font-size:18px; font-weight:750; }
    .invoice-field { margin-top:26px; }
    .invoice-label { display:block; margin-bottom:7px; color:#101010; font-size:14px; line-height:1.2; }
    .invoice-required { color:#df1f28; }
    .invoice-control { box-sizing:border-box; width:100%; height:45px; border:1px solid transparent; border-radius:11px; background:#f0f4ff; padding:0 12px; color:#1d2b47; font:inherit; font-size:14px; outline:none; }
    .invoice-control:focus { box-shadow:0 0 0 3px #c6dafe; }
    .invoice-control::placeholder { color:#8a9cb7; opacity:1; }
    .invoice-select { appearance:none; background-image:linear-gradient(45deg,transparent 50%,#7988a2 50%),linear-gradient(135deg,#7988a2 50%,transparent 50%); background-position:calc(100% - 20px) 20px,calc(100% - 14px) 20px; background-size:6px 6px,6px 6px; background-repeat:no-repeat; }
    .invoice-upload { display:flex; align-items:center; gap:14px; min-height:74px; border-radius:8px; background:#f0f4ff; padding:12px 18px; }
    .invoice-upload-icon { width:34px; height:34px; flex:none; color:#83aaf1; }
    .invoice-upload-copy { flex:1; min-width:0; }
    .invoice-upload-copy strong { display:block; color:#66718e; font-size:13px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .invoice-upload-copy small { display:block; margin-top:3px; color:#8296bd; font-size:11px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .invoice-upload-button { border:0; border-radius:7px; background:#d7e4ff; color:#082e70; padding:8px 17px; cursor:pointer; font:inherit; font-size:13px; }
    .invoice-upload-button:hover { background:#c7d9fb; }
    .invoice-upload-name { margin:7px 0 0 99px; color:#16834a; font-size:15px; }
    .invoice-currency { position:relative; }
    .invoice-currency:before { content:'₦'; position:absolute; z-index:1; left:12px; top:12px; color:#8a9cb7; font-size:14px; }
    .invoice-currency input { padding-left:30px; }
    .invoice-actions { display:flex; gap:16px; margin-top:32px; padding-bottom:20px; }
    .invoice-button { min-width:0; height:auto; border:0; border-radius:8px; cursor:pointer; font:inherit; font-size:14px; padding:11px 24px; }
    .invoice-button.previous { background:#b3d0ff; color:#082e70; }
    .invoice-button.proceed { background:#8195bb; color:#fff; }
    .invoice-button.proceed:not(:disabled) { background:#062b70; }
    .invoice-button:disabled { cursor:not-allowed; opacity:.7; }
    .invoice-error { margin-top:7px; color:#df1f28; font-size:14px; }
    .invoice-checklist { background:#f1f5ff; padding:148px 32px 40px; height:100%; min-height:0; overflow-y:auto; box-sizing:border-box; }
    .checklist-art { font-size:65px; line-height:1; margin-bottom:10px; }
    .checklist-title { margin:0 0 10px; color:#080808; font-size:20px; font-weight:750; }
    .checklist-desc { margin-bottom:32px; color:#a0a0a0; font-size:12px; }
    .checklist { list-style:none; padding:0; margin:0; }
    .checklist li { display:flex; align-items:center; gap:13px; min-height:45px; position:relative; color:#151515; font-size:14px; }
    .checklist li:not(:last-child):after { content:''; position:absolute; left:10px; top:31px; height:26px; width:3px; background:#d7e4ff; }
    .checklist li.done:not(:last-child):after,.checklist li.current:not(:last-child):after { background:#092e71; }
    .check { width:21px; height:21px; border-radius:5px; background:#d7e4ff; color:#092e71; display:grid; place-items:center; font-weight:800; font-size:13px; z-index:1; flex:none; }
    .check.done-check,.check.current-check { background:#092e71; color:#fff; }
    @media (max-width:850px) {
        .invoice-workspace { height:auto; overflow:visible; display:flex; flex-direction:column; }
        .invoice-step { padding:35px 20px 40px; }
        .invoice-checklist { height:auto; overflow:visible; padding:35px 24px; }
        .invoice-upload { gap:14px; padding:14px 18px; }
        .invoice-upload-name { margin-left:65px; }
        .invoice-button { min-width:0; flex:1; }
    }
</style>

<div class="invoice-workspace">
<main class="invoice-step" x-data="invoiceDiscountingStep({{ $existingInvoice ? 'true' : 'false' }}, @js($answer('invoice_value')))" x-init="init()">
    <div class="invoice-form">
        <h1 class="invoice-title">Apply for Invoice Discounting</h1>
        <p class="invoice-subtitle">For regulatory compliance, please provide accurate information</p>

        <div class="invoice-step-label">Step {{ $currentStep ?? 2 }}</div>
        <div class="invoice-progress" aria-label="Application progress">
            @for ($i = 1; $i <= 5; $i++) <span class="{{ $i <= ($currentStep ?? 2) ? 'active' : '' }}"></span> @endfor
        </div>

        <h2 class="invoice-section-title">Select Counterparty</h2>
        <form method="POST" action="{{ route('portal.applications.section.save', [$loanType, 'two']) }}" enctype="multipart/form-data">
            @csrf
            <select name="counterparty" class="invoice-control invoice-select" required>
                <option value="">Select Counterparty</option>
                @foreach (['Private Company', 'Public Company', 'Government Agency', 'Other'] as $counterpartyOption)
                    <option value="{{ $counterpartyOption }}" @selected($counterparty === $counterpartyOption)>{{ $counterpartyOption }}</option>
                @endforeach
            </select>
            @error('counterparty') <div class="invoice-error">{{ $message }}</div> @enderror

            <div class="invoice-field" style="margin-top:26px">
                <label class="invoice-label" for="buyer_name">Buyer Name <span class="invoice-required">*</span></label>
                <input id="buyer_name" name="buyer_name" class="invoice-control" value="{{ $answer('buyer_name') }}" placeholder="Enter buyer name" required
                       pattern="[a-zA-Z' -]+" title="Letters only — no numbers" oninput="this.value = this.value.replace(/[^a-zA-Z' -]/g, '')">
                @error('buyer_name') <div class="invoice-error">{{ $message }}</div> @enderror
            </div>

            <div class="invoice-field" style="margin-top:26px">
                <label class="invoice-label" for="invoice_number">Invoice Number <span class="invoice-required">*</span></label>
                <input id="invoice_number" name="invoice_number" class="invoice-control" value="{{ $answer('invoice_number') }}" placeholder="Enter invoice number" required>
                @error('invoice_number') <div class="invoice-error">{{ $message }}</div> @enderror
            </div>

            <div class="invoice-field">
                <label class="invoice-label" for="invoice_file">Commercial Invoice Upload <span class="invoice-required">*</span></label>
                <div class="invoice-upload">
                    <svg class="invoice-upload-icon" viewBox="0 0 72 72" fill="none" aria-hidden="true"><rect x="10" y="8" width="52" height="56" rx="11" stroke="currentColor" stroke-width="5"/><circle cx="27" cy="26" r="6" fill="currentColor"/><path d="M14 54l16-15 11 9 8-7 13 12" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <div class="invoice-upload-copy">
                        <strong x-text="fileName || 'Upload Commercial Invoice'"></strong>
                        <small x-text="fileNote">Original will be verified</small>
                    </div>
                    <label class="invoice-upload-button">Upload
                        <input id="invoice_file" type="file" name="invoice_upload" accept=".jpg,.jpeg,.png,.pdf" style="position:absolute;width:1px;height:1px;opacity:0;overflow:hidden;" aria-describedby="invoice-file-error" @change="selectFile($event)">
                    </label>
                </div>
                @if ($existingInvoice)<div class="invoice-upload-name">Document uploaded ✓</div>@endif
                <div id="invoice-file-error" x-show="fileError" x-text="fileError" class="invoice-error"></div>
                @error('invoice_upload') <div id="invoice-file-error" class="invoice-error">{{ $message }}</div> @enderror
                @error('invoice_file') <div id="invoice-file-error" class="invoice-error">{{ $message }}</div> @enderror
            </div>

            <div class="invoice-field">
                <label class="invoice-label" for="invoice_value">Invoice Value</label>
                <div class="invoice-currency">
                    <input id="invoice_value" class="invoice-control" inputmode="decimal" x-model="invoiceValueDisplay" placeholder="0.00" required @input="formatValue($event)">
                    <input type="hidden" name="invoice_value" :value="invoiceValue">
                </div>
                @error('invoice_value') <div class="invoice-error">{{ $message }}</div> @enderror
            </div>

            <div class="invoice-field">
                <label class="invoice-label" for="invoice_date">Invoice Date</label>
                <input id="invoice_date" name="invoice_date" type="date" class="invoice-control" value="{{ $answer('invoice_date') }}" required>
                @error('invoice_date') <div class="invoice-error">{{ $message }}</div> @enderror
            </div>

            <div class="invoice-field">
                <label class="invoice-label" for="due_date">Due Date</label>
                <input id="due_date" name="due_date" type="date" class="invoice-control" value="{{ $answer('due_date') }}" required>
                @error('due_date') <div class="invoice-error">{{ $message }}</div> @enderror
            </div>

            <div class="invoice-actions pb-24">
                <a href="{{ route('portal.applications.section', [$loanType, 'one'], ['resume' => $application->id]) }}" class="invoice-button previous" style="display:grid;place-items:center;text-decoration:none">Previous</a>
                <button type="submit" class="invoice-button proceed" :disabled="!ready">Proceed</button>
            </div>
        </form>
    </div>
</main>

<aside class="invoice-checklist">
    <div class="checklist-art">📋</div>
    <h2 class="checklist-title">Application Checklist</h2>
    <p class="checklist-desc">For regulatory compliance, please provide accurate information</p>
    <ul class="checklist">
        <li class="done"><span class="check done-check">✓</span><span style="font-weight:750">Basic Loan Details</span></li>
        <li class="current"><span class="check current-check">✓</span><span style="font-weight:750">Invoice Details</span></li>
        <li><span class="check done-check">✓</span><span>Financial Info</span></li>
        <li><span class="check done-check">✓</span><span>Guarantees Personal / Corporate</span></li>
        <li><span class="check done-check">✓</span><span>Domiciliation Letter</span></li>
    </ul>
</aside>
</div>

@push('scripts')
<script>
function invoiceDiscountingStep(existingInvoice, initialInvoiceValue) {
    return {
        fileName: '', fileNote: 'Original will be verified', fileError: '', uploading: false,
        invoiceValue: initialInvoiceValue || '', invoiceValueDisplay: '',
        init() {
            this.formatValue({ target: { value: this.invoiceValue } });
        },
        get ready() {
            return existingInvoice || this.fileName !== '';
        },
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
        formatValue(event) {
            const raw = event.target.value.replace(/[^\d.]/g, '');
            const parts = raw.split('.');
            const integer = parts[0] ? String(parseInt(parts[0], 10)) : '';
            const decimals = parts.length > 1 ? '.' + parts[1].slice(0, 2) : '';
            this.invoiceValue = integer + decimals;
            this.invoiceValueDisplay = integer ? Number(integer).toLocaleString('en-NG') + decimals : decimals;
        }
    };
}
</script>
@endpush
@endsection
