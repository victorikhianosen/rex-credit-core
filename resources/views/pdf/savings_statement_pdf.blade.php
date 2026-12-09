<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Savings Account Statement</title>
    @include('pdf.partials.statement_styles')
</head>
<body>
<div class="statement-page">

    @include('pdf.partials.statement_watermark', [
        'logoPath' => $logo_path ?? null,
    ])

    @include('pdf.partials.statement_header', [
        'statementTitle' => 'Savings Account Statement',
        'companyName' => $company->company_name ?? null,
        'logoPath' => $logo_path ?? null,
    ])

    <div class="statement-card">
        <table class="statement-grid">
            <tr>
                <td>
                    <div class="label">Account Name</div>
                    <div class="value">{{ $savings->account_name ?? ($savings->borrower?->name() ?? 'N/A') }}</div>
                </td>
                <td>
                    <div class="label">Account Number</div>
                    <div class="value">{{ $savings->account_number }}</div>
                </td>
                <td>
                    <div class="label">Product</div>
                    <div class="value">{{ $savings->savings_product->product_name ?? 'N/A' }}</div>
                </td>
                <td>
                    <div class="label">Statement Period</div>
                    <div class="value">{{ $from_date ?? 'Start' }} to {{ $to_date ?? 'Today' }}</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="statement-card">
        <h3 class="statement-section-title">Summary</h3>
        <table class="statement-grid">
            <tr>
                <td>
                    <div class="label">Total Debit</div>
                    <div class="value">{{ number_format((float) $total_debit, 2) }}</div>
                </td>
                <td>
                    <div class="label">Total Credit</div>
                    <div class="value">{{ number_format((float) $total_credit, 2) }}</div>
                </td>
                <td>
                    <div class="label">Closing Balance</div>
                    <div class="value">{{ number_format((float) $closing_balance, 2) }}</div>
                </td>
                <td>
                    <div class="label">Date Printed</div>
                    <div class="value">{{ $date }}</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="statement-card">
        <table class="statement-table">
            <thead>
                <tr>
                    <th style="width:16%;">Date</th>
                    <th style="width:38%;">Description</th>
                    <th class="num" style="width:15%;">Debit</th>
                    <th class="num" style="width:15%;">Credit</th>
                    <th class="num" style="width:16%;">Balance</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($transactions as $i => $transaction)
                    <tr class="{{ $i % 2 == 1 ? 'odd' : '' }}">
                        <td>{{ $transaction->transaction_date ? \Carbon\Carbon::parse($transaction->transaction_date)->format('Y-m-d') : '' }} {{ $transaction->transaction_time }}</td>
                        <td>{{ $transaction->transaction_description }}</td>
                        <td class="num">{{ $transaction->debit > 0 ? number_format((float) $transaction->debit, 2) : '' }}</td>
                        <td class="num">{{ $transaction->credit > 0 ? number_format((float) $transaction->credit, 2) : '' }}</td>
                        <td class="num">{{ number_format((float) $transaction->balance, 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">No transactions found for this period.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

</div>

@include('pdf.partials.statement_footer', [
    'companyName' => $company->company_name ?? null,
    'companyAddress' => $company->address ?? null,
    'companyRC' => $company->business_reg_number ?? null,
    'logoPath' => $logo_path ?? null,
])
</body>
</html>
