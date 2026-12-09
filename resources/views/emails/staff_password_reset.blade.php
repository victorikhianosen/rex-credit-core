@extends('layouts.email')

@section('title', 'Password Change')

@section('body')
    <p>Hi {{ $name }},</p>
    <p>We wanted to inform you that your password for {{ env('APP_NAME') }} has been reset by an {{ $company }} admin.
        Here is your new password.</p>
    <p><strong>Password</strong> : {{ $password }}</p>
    <a class="btn" href="{{ env('APP_URL') }}/login?t=staff&token={{ $token }}">Login to your Account</a>
    <p>If you have any questions or need assistance getting started, please don't hesitate to reach out.</p>
@endsection
