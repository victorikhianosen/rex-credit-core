@php
    $__wmLogo = $logoPath ?? public_path('images/rex-logo-dark.svg');
    if (empty($__wmLogo) || !file_exists($__wmLogo)) {
        $__wmLogo = public_path('images/rex-logo-dark.svg');
    }
@endphp
<div class="statement-watermark">
    <img src="{{ $__wmLogo }}" alt="">
</div>
