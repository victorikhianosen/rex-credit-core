@extends('layouts.email')

@section('title', 'KYC Not Approved')

@section('body')
    <p>Dear {{ $customerName }},</p>

    <p>We have reviewed the KYC (Know Your Customer) details you submitted, and unfortunately your
        verification was <strong>not approved</strong> at this time.</p>

    @include('emails.partials.info_box', [
        'rows' => [
            ['label' => 'Reason for Rejection', 'value' => $rejectionReason],
            ['label' => 'Reviewed On', 'value' => $rejectedAt],
        ],
    ])

    <p>Please review the reason above, correct the details concerned, and resubmit your KYC information
        from the app. Once resubmitted, our team will review it again.</p>

    <p>If you believe this decision was made in error, or you need help with the required documents,
        please contact our support team.</p>
@endsection
