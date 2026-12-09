<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Loan Details</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .section-title { font-size: 14px; font-weight: bold; margin-top: 20px; }
    </style>
</head>
<body>
    <h1>Loan Details</h1>

    <p><strong>Borrower's Name:</strong> {{ $borrower_name }}</p>
    <p><strong>Principal Amount:</strong> {{ number_format($loan->loan_amount, 2) }}</p>
    <p><strong>Maturity Date:</strong> {{ $loan->maturity_date }}</p>
    <p><strong>Repayment Plan:</strong> {{ ucfirst($loan->repayment_cycle) }}</p>

    <div class="section-title">Loan Breakdown</div>
    <table>
        <thead>
            <tr>
                <th>Released Date</th>
                <th>Maturity Date</th>
                <th>Repayment Plan</th>
                <th>Interest %</th>
                <th>Principal</th>
                <th>Interest (Amount)</th>
                <th>Due Fees</th>
                <th>Total Due</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $loan->loan_release_date }}</td>
                <td>{{ $loan->maturity_date }}</td>
                <td>{{ ucfirst($loan->repayment_cycle) }}</td>
                <td>{{ $loan->loan_interest_rate }}%</td>
                <td>{{ number_format($loan->loan_amount, 2) }}</td>
                <td>{{ number_format($loan->schedules->sum('interest_repayment'), 2) }}</td>
                <td>{{ number_format($loan->fees_amount, 2) }}</td>
                <td>{{ number_format($loan->DueRepayments()->sum('due_amount'), 2) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="section-title">Repayment Schedule</div>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Date</th>
                <th>Description</th>
                <th>Principal</th>
                <th>Interest</th>
                <th>Fees</th>
                <th>Penalty</th>
                <th>Due</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($schedules as $index => $schedule)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $schedule->repayment_date }}</td>
                    <td>{{ $schedule->description }}</td>
                    <td>{{ number_format($schedule->principal_repayment, 2) }}</td>
                    <td>{{ number_format($schedule->interest_repayment, 2) }}</td>
                    <td>{{ number_format($schedule->fees_repayment, 2) }}</td>
                    <td>{{ number_format($schedule->penalty, 2) }}</td>
                    <td>{{ number_format($schedule->due_amount, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="section-title">Repayment Bank Details</div>
    <p>Bank: [Your Bank Name]</p>
    <p>Account Name: [Your Account Name]</p>
    <p>Account Number: [Your Account Number]</p>
</body>
</html>