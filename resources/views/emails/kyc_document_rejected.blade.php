@extends('layouts.email')

@section('title', 'KYC Document Not Approved')

@section('body')
    <p>Dear {{ $customerName }},</p>

    <p>We have reviewed the <strong>{{ $documentLabel }}</strong> you submitted for KYC (Know Your Customer)
        verification, and unfortunately it was <strong>not approved</strong>.</p>

    @include('emails.partials.info_box', [
        'rows' => [
            ['label' => 'Document', 'value' => $documentLabel],
            ['label' => 'Reason for Rejection', 'value' => $rejectionReason],
            ['label' => 'Reviewed On', 'value' => $reviewedAt],
        ],
    ])

    <p>Please review the reason above and upload a corrected {{ $documentLabel }} from the app. Once
        resubmitted, our team will review it again.</p>

    <p>If you believe this decision was made in error, or you need help with the required documents,
        please contact our support team.</p>
@endsection
