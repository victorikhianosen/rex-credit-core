@extends('layouts.email')

@section('title', $title ?? 'Verification Code')

@section('body')
    <p>Dear {{ $name ?? 'customer' }},</p>
    <p>{!! $message !!}</p>

    <div class="code-box">{{ $code }}</div>

    <p style="font-size:13px;color:#6B7280;">
        This code expires in {{ $expiresIn ?? 10 }} minutes. If you did not request it, you can safely ignore this email.
    </p>
@endsection
