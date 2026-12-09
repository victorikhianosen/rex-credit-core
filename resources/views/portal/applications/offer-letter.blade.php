<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Offer Letter — Application #{{ $application->id }}</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; color: #1a1a2e; max-width: 720px; margin: 40px auto; line-height: 1.6; font-size: 14px; }
        h1 { font-size: 20px; color: #062967; margin-bottom: 0; }
        .muted { color: #6480b2; font-size: 12px; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; margin: 24px 0; }
        td { padding: 8px 0; border-bottom: 1px solid #e2e8f5; }
        td:first-child { color: #6480b2; width: 45%; }
        .sign { margin-top: 60px; }
        .sign div { border-top: 1px solid #1a1a2e; width: 240px; padding-top: 6px; font-size: 12px; color: #6480b2; }
    </style>
</head>
<body onload="window.print()">
    <h1>Offer Letter</h1>
    <p class="muted">Application #{{ $application->id }} · {{ $label }} · Issued {{ now()->format('F j, Y') }}</p>

    <p>Dear {{ $borrower->first_name }} {{ $borrower->last_name }},</p>
    <p>We are pleased to confirm that your {{ strtolower($label) }} application has been approved, subject to the terms below.</p>

    <table>
        <tr><td>Approved Amount</td><td>₦{{ number_format((float) ($application->approved_amount ?: $application->loan_amount), 2) }}</td></tr>
        <tr><td>Tenor</td><td>{{ $application->approved_tenor ?: $application->tenor }} {{ \Illuminate\Support\Str::plural('month', $application->approved_tenor ?: $application->tenor) }}</td></tr>
        <tr><td>Purpose</td><td>{{ $application->purpose ?: '—' }}</td></tr>
        <tr><td>Repayment Account</td><td>{{ $application->account_number ?: '—' }}</td></tr>
    </table>

    <p>Please sign below to indicate your acceptance of these terms, then upload the signed copy on your application summary page.</p>

    <div class="sign">
        <div>Signature &amp; Date</div>
    </div>
</body>
</html>
