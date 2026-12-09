@extends('layouts.email')

@section('title', 'Electricity Token')

@section('body')
    <p>Dear {{ $firstName }},</p>
    <p>Your electricity purchase was successful. Please find your token details below.</p>

    {{-- Token highlight --}}
    <table border="0" cellpadding="0" cellspacing="0" width="100%"
        style="background-color:#EEF1FC;border:2px dashed #002766;border-radius:6px;margin:20px 0;">
        <tr>
            <td align="center" style="padding:20px;">
                <p style="margin:0;font-size:12px;color:#555;text-transform:uppercase;letter-spacing:1px;">
                    Electricity Token
                </p>
                <p style="margin:10px 0 0;font-size:26px;font-weight:bold;letter-spacing:3px;color:#002766;">
                    {{ $token }}
                </p>
            </td>
        </tr>
    </table>

    {{-- Transaction details --}}
    <table border="0" cellpadding="0" cellspacing="0" width="100%"
        style="font-size:14px;border-top:1px solid #e0e0e0;margin-top:10px;">
        <tr>
            <td style="padding:8px 4px;color:#666;width:45%;">Meter Number</td>
            <td style="padding:8px 4px;font-weight:bold;">{{ $meterNo }}</td>
        </tr>
        <tr style="background-color:#f9f9f9;">
            <td style="padding:8px 4px;color:#666;">Provider</td>
            <td style="padding:8px 4px;font-weight:bold;">{{ $disco }}</td>
        </tr>
        <tr>
            <td style="padding:8px 4px;color:#666;">Amount Paid</td>
            <td style="padding:8px 4px;font-weight:bold;">&#8358;{{ $amount }}</td>
        </tr>
        @if ($units)
            <tr style="background-color:#f9f9f9;">
                <td style="padding:8px 4px;color:#666;">Units</td>
                <td style="padding:8px 4px;font-weight:bold;">{{ $units }} kWh</td>
            </tr>
        @endif
        <tr>
            <td style="padding:8px 4px;color:#666;">Reference</td>
            <td style="padding:8px 4px;">{{ $reference }}</td>
        </tr>
        <tr style="background-color:#f9f9f9;">
            <td style="padding:8px 4px;color:#666;">Date</td>
            <td style="padding:8px 4px;">{{ $responseTime }}</td>
        </tr>
    </table>

    <p style="margin-top:24px;font-size:13px;color:#888;">
        Please keep this token safe &mdash; it is required to load units on your meter.
    </p>
@endsection
