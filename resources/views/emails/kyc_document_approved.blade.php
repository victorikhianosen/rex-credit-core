@extends('layouts.email')

@section('title', 'KYC Document Approved')

@section('body')
    <p>Dear {{ $customerName }},</p>

    <p>We have reviewed the <strong>{{ $documentLabel }}</strong> you submitted for KYC (Know Your Customer)
        verification, and it has been <strong>approved</strong>.</p>

    @include('emails.partials.info_box', [
        'rows' => [
            ['label' => 'Document', 'value' => $documentLabel],
            ['label' => 'Status', 'value' => 'Approved'],
            ['label' => 'Reviewed On', 'value' => $reviewedAt],
        ],
    ])

    <p>No further action is needed for this document.</p>

    <p>If you have any questions, please contact our support team.</p>
@endsection
