@extends('layouts.email')

@section('title', 'Change of Device')
@section('body')
    <p>Dear {{ $name }},</p>

    <p>We noticed a login attempt from a new device on your {{ env('APP_NAME') }} account.</p>

    @include('emails.partials.info_box', [
        'rows' => [
            ['label' => 'Device', 'value' => $device ?? 'Unknown device'],
            ['label' => 'Date', 'value' => $date ?? now()->format('M jS, Y H:i:s')],
        ],
    ])

    <p>Your one-time code to authorise this new device is:</p>

    <div class="code-box">{{ $otp }}</div>

    <p>This code expires in <strong>10 minutes</strong>. If you did not attempt to log in from a new device, please change
        your password immediately and contact support.</p>

    <p>If you initiated this request, enter the code in the app to continue.</p>
@endsection
