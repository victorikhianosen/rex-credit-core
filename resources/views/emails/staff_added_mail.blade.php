@extends('layouts.email')

@section('title', 'Welcome to RexCore')

@section('body')
    <p>Hi {{ $name }},</p>
    <p>We are excited to inform you that your account has been created on RexCore {{ website() }}. </p>
    <p>See your login details below:</p>
    <hr />
    <p><strong>Email</strong> : {{ $email }}</p>
    <p><strong>Password</strong> : {{ $password }}</p>
    <a class="btn" href="{{ website() }}/login?t=staff&token={{ $token }}">Login to your Account</a>
    <p>You will be asked to scan a QR code upon first login. Download an authenticator app (like Google Authenticator or
        Authy) on your phone to complete this step.</p>
    <p>If you have any questions or need assistance getting started, please don't hesitate to reach out.</p>
@endsection
