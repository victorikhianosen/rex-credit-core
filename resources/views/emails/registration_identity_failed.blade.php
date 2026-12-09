@extends('layouts.email')

@section('title', 'Registration Rejected')

@section('body')
    <p>A registration attempt was <strong>rejected</strong> because the submitted identity details did not pass
        verification.</p>

    <table style="width:100%;border-collapse:collapse;margin:16px 0;">
        <tr>
            <td style="padding:6px 12px;font-weight:bold;width:40%;">Applicant Name</td>
            <td style="padding:6px 12px;">{{ $applicantName }}</td>
        </tr>
        <tr style="background:#f9f9f9;">
            <td style="padding:6px 12px;font-weight:bold;">Email</td>
            <td style="padding:6px 12px;">{{ $applicantEmail }}</td>
        </tr>
        <tr>
            <td style="padding:6px 12px;font-weight:bold;">ID Type</td>
            <td style="padding:6px 12px;">{{ $idType }}</td>
        </tr>
        <tr style="background:#f9f9f9;">
            <td style="padding:6px 12px;font-weight:bold;">ID Number</td>
            <td style="padding:6px 12px;">{{ $maskedIdValue }}</td>
        </tr>
        <tr>
            <td style="padding:6px 12px;font-weight:bold;">Failure Reason</td>
            <td style="padding:6px 12px;color:#c0392b;">{{ $failureReason }}</td>
        </tr>
        <tr style="background:#f9f9f9;">
            <td style="padding:6px 12px;font-weight:bold;">Attempted At</td>
            <td style="padding:6px 12px;">{{ $attemptedAt }}</td>
        </tr>
    </table>

    <p>No borrower account was created. If you believe this is an error, please review the identity records in the admin
        panel.</p>
@endsection
