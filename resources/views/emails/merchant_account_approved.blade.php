@extends('layouts.email')

@section('title', 'Merchant Account Approved')

@section('body')
    <p>Dear {{ $customerName }},</p>

    <p>Your Rex Merchant Account has been <strong>approved</strong> and is now active. You can sign in
        using the details below:</p>

    @include('emails.partials.info_box', [
        'rows' => [
            ['label' => 'Username', 'value' => $username],
            ['label' => 'Temporary Password', 'value' => $tempPassword],
        ],
    ])

    <p>For your security, please change your password after your first login.</p>

    <p>Thank you for choosing Rex.</p>
@endsection
