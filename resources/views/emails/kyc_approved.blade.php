@extends('layouts.email')

@section('title', 'KYC Approved')

@section('body')
    <p>Dear {{ $customerName }},</p>

    <p>We have reviewed the KYC (Know Your Customer) details you submitted, and we are pleased to let you
        know that your verification has been <strong>approved</strong>.</p>

    @include('emails.partials.info_box', [
        'rows' => [
            ['label' => 'Status', 'value' => 'Approved'],
            ['label' => 'Reviewed On', 'value' => $approvedAt],
        ],
    ])

    <p>Your account now has access to the features available at your verified level. You can continue
        using the app as normal.</p>

    <p>If you have any questions, please contact our support team.</p>
@endsection
