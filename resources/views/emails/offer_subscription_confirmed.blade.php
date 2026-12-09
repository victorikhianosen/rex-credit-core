@extends('layouts.email')

@section('title', 'Subscription Confirmed')

@section('body')
    <p>Dear {{ $borrower->first_name }},</p>

    <p>
        Great news! Your subscription to <strong>{{ $subscription->offer_name ?? 'the offer' }}</strong>
        has been successfully processed.
    </p>

    @include('emails.partials.info_box', [
        'rows' => array_filter([
            ['label' => 'Reference', 'value' => $subscription->reference],
            ['label' => 'Offer', 'value' => $subscription->offer_name ?? 'N/A'],
            ['label' => 'Units Subscribed', 'value' => number_format($subscription->units)],
            $subscription->amount
                ? ['label' => 'Amount', 'value' => '₦' . number_format($subscription->amount, 2)]
                : null,
            $subscription->chn ? ['label' => 'CSCS Number (CHN)', 'value' => $subscription->chn] : null,
            $subscription->broker_name ? ['label' => 'Broker', 'value' => $subscription->broker_name] : null,
            ['label' => 'Status', 'value' => $subscription->status_label],
        ]),
    ])

    <p>
        Your subscription is now active. You can log in to your Rex account to view the full details
        of your subscription at any time.
    </p>

    <p>
        If you have any questions, please contact our support team and quote your reference number
        <strong>{{ $subscription->reference }}</strong>.
    </p>

    <p>Best regards,<br>The Rex Team</p>
@endsection
