@extends('layouts.email')

@section('title', 'Subscription Received')

@section('body')
    <p>Dear {{ $borrower->first_name }},</p>

    <p>
        Thank you for subscribing to <strong>{{ $subscription->offer_name ?? 'the offer' }}</strong>.
        Your subscription has been received and is currently being processed.
    </p>

    <p>
        As a new investor, your <strong>CSCS Number (CSCN)</strong> will be assigned to you by the Nigerian
        Exchange Group (NGX) once your account is set up. You will receive a separate email notification
        as soon as your CSCN is available.
    </p>

    @include('emails.partials.info_box', [
        'rows' => array_filter([
            ['label' => 'Reference', 'value' => $subscription->reference],
            ['label' => 'Offer', 'value' => $subscription->offer_name ?? 'N/A'],
            ['label' => 'Units Subscribed', 'value' => number_format($subscription->units)],
            $subscription->amount
                ? ['label' => 'Amount', 'value' => '₦' . number_format($subscription->amount, 2)]
                : null,
            ['label' => 'Status', 'value' => $subscription->status_label],
        ]),
    ])

    <p>
        If you have any questions, please contact our support team and quote your reference number
        <strong>{{ $subscription->reference }}</strong>.
    </p>

    <p>Best regards,<br>The Rex Team</p>
@endsection
