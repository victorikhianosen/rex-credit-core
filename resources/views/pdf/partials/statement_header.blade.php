@php
    $__logoPath = $logoPath ?? public_path('images/rex-logo-dark.svg');
    if (empty($__logoPath) || (!str_starts_with($__logoPath, 'data:') && !file_exists($__logoPath))) {
        $__logoPath = public_path('images/rex-logo-dark.svg');
    }
@endphp
<div class="statement-banner">
    <img src="{{ $__logoPath }}" alt="{{ $companyName ?? 'Rex Microfinance Bank' }}">
    <div class="bank-name">{{ strtoupper($companyName ?? 'Rex Microfinance Bank') }}</div>
    <div class="doc-title">{{ strtoupper($statementTitle ?? 'Account Statement') }}</div>
</div>
