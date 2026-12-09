@extends('layouts.email')

@section('title', 'CSCS Number Assigned')

@section('body')
    <p>Dear {{ $borrower->first_name }},</p>

    <p>
        We are pleased to inform you that your <strong>CSCS Number (CSCN)</strong> has been assigned
        by the Nigerian Exchange Group (NGX) in connection with your subscription to
        <strong>{{ $subscription->offer_name ?? 'the offer' }}</strong>.
    </p>

    <div class="code-box">{{ $cscn }}</div>

    @include('emails.partials.info_box', [
        'rows' => array_filter([
            ['label' => 'Offer', 'value' => $subscription->offer_name ?? 'N/A'],
            ['label' => 'Subscription Reference', 'value' => $subscription->reference],
            ['label' => 'Units', 'value' => number_format($subscription->units)],
        ]),
    ])

    <p>
        Please keep your CSCN safe — you will need it for future capital market transactions
        such as rights issues, IPO subscriptions, and share transfers.
    </p>

    <p>
        If you did not initiate this subscription or have any concerns, please contact our support
        team immediately and quote reference <strong>{{ $subscription->reference }}</strong>.
    </p>

    <p>Best regards,<br>The Rex Team</p>
@endsection
