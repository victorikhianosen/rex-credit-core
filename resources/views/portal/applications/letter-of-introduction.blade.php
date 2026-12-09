<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Letter of Introduction — Application #{{ $application->id }}</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; color: #1a1a2e; max-width: 720px; margin: 40px auto; line-height: 1.6; font-size: 14px; }
        h1 { font-size: 20px; color: #062967; margin-bottom: 0; }
        .muted { color: #6480b2; font-size: 12px; margin-top: 4px; }
        .sign { margin-top: 60px; }
        .sign div { border-top: 1px solid #1a1a2e; width: 240px; padding-top: 6px; font-size: 12px; color: #6480b2; }
    </style>
</head>
<body onload="window.print()">
    <h1>Letter of Introduction</h1>
    <p class="muted">Application #{{ $application->id }} · {{ $label }} · Issued {{ now()->format('F j, Y') }}</p>

    <p>To Whom It May Concern,</p>

    <p>
        This letter confirms that Rex Credit (RexCredit Limited, RC 1640088) is financing a {{ strtolower($label) }}
        facility of ₦{{ number_format((float) ($application->approved_amount ?: $application->loan_amount), 2) }} for
        {{ $borrower->first_name }} {{ $borrower->last_name }}@if ($application->purpose) in respect of: {{ $application->purpose }}@endif.
    </p>

    <p>
        Please direct any enquiries relating to this transaction to Rex Credit's support team. This letter may be
        presented to the relevant buyer, project owner, or third party as evidence of financing.
    </p>

    <div class="sign">
        <div>Authorized Signatory — Rex Credit</div>
    </div>
</body>
</html>
