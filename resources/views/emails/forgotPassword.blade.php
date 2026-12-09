@extends('layouts.email')

@section('title', 'Reset Password!')

@section('body')
    <p>Dear {{ $user }},</p>
    <p>We received a request to reset your password. Enter the code below on the reset password page to create a new one.
        For your safety, this code will expire in 10 minutes and can only be used once.</p>
    <p style="display:inline-block;background:#002766;color:#ffffff;font-size:28px;font-weight:700;letter-spacing:6px;text-align:center;padding:14px 24px;border-radius:8px;margin:24px 0;">{{ $token }}</p>
    <p>If you didn't request this, kindly ignore this email.</p>
@endsection
