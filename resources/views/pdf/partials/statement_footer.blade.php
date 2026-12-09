@php
    $__footerLogo = $logoPath ?? public_path('images/rex-logo-dark.svg');
    if (empty($__footerLogo) || !file_exists($__footerLogo)) {
        $__footerLogo = public_path('images/rex-logo-dark.svg');
    }
    $__name = $companyName ?? 'Rex Microfinance Bank';
    $__address = $companyAddress ?? '8 Asaba Close, Area 11, Garki, Abuja.';
    $__rc = $companyRC ?? '1139100';
    $__email = $companyEmail ?? 'Contact@rexmfbank.com';
    $__website = $companyWebsite ?? 'www.rexmfbank.com';
    $__phone = $companyPhone ?? '08067038334, 09021159180';
    $__showStamp = $showStamp ?? true;
@endphp
<div class="statement-footer">
    <table>
        <tr>
            <td class="flogo">
                <img src="{{ $__footerLogo }}" alt="{{ $__name }}">
                <table class="statement-contact-grid">
                    <tr>
                        <td><span class="icon">@include('pdf.icons.home')</span>{{ $__name }}</td>
                        <td><span class="icon">@include('pdf.icons.email')</span>{{ $__email }}</td>
                    </tr>
                    <tr>
                        <td><span class="icon">@include('pdf.icons.address')</span>{{ $__address }}</td>
                        <td><span class="icon">@include('pdf.icons.website')</span>{{ $__website }}</td>
                    </tr>
                    <tr>
                        <td><span class="icon">@include('pdf.icons.rc')</span>RC No: {{ $__rc }}</td>
                        <td><span class="icon">@include('pdf.icons.phone')</span>{{ $__phone }}</td>
                    </tr>
                </table>
            </td>
            @if ($__showStamp)
                <td class="fstamp-cell">
                    <div class="fstamp">
                        <table>
                            <tr>
                                <td class="slogo"><img src="{{ $__footerLogo }}"></td>
                                <td class="stitle">{{ strtoupper($__name) }}<div class="ssub">CERTIFIED TRUE COPY
                                    </div>
                                </td>
                            </tr>
                        </table>
                        {{-- <div class="fstamp-sign">Signature</div> --}}
                    </div>
                </td>
            @endif
        </tr>
    </table>
</div>
