@extends('layouts.email')

@section('title', 'Merchant Approved')

@section('body')
    <p>Dear {{ $brmName }},</p>

    <p>A merchant you onboarded has been <strong>approved</strong> and their account is now active.</p>

    @include('emails.partials.info_box', [
        'rows' => array_values(array_filter([
            ['label' => 'Merchant', 'value' => $merchantName],
            ['label' => 'Business Name', 'value' => $businessName],
            $merchantPhone ? ['label' => 'Phone', 'value' => $merchantPhone] : null,
            $accountNumber ? ['label' => 'Account Number', 'value' => $accountNumber] : null,
        ])),
    ])

    <p>Thank you for growing the Rex network.</p>
@endsection
