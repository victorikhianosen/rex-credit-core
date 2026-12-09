@extends('layouts.email')

@section('title', 'Verify Your Email')

@section('body')
    <p>Dear {{ $user }},</p>

    <p>Thank you for registering with {{ env('APP_NAME') }}. To complete your registration and activate your account, please
        verify your email address by clicking the link below:</p>

    <a class="btn"
        href="{{ env('APP_URL') }}/verify?token={{ base64_encode(json_encode(['email' => $email, 'token' => $token])) }}">Verify
        Your Account</a>

    <p>Please note that this link is valid for the next 24 hours.</p>

    <p>Once your email address has been verified, you will be able to access all the features and benefits of your account.
    </p>
    <p>If you didnt submit this request, please ignore it.</p>
@endsection
