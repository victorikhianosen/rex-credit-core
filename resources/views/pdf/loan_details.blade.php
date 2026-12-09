<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loan Details</title>
    <style>
        body {
            font-family: Arial, sans-serif;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        table, th, td {
            border: 1px solid black;
        }
        th, td {
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
        }
    </style>
</head>
<body>

    <h2>Loan Repayment Schedule</h2>

    <p><strong>Borrower Name:</strong> {{ $borrowerName }}</p>

    <h4>Loan Details</h4>
    <table>
        <thead>
            <tr>
                <th>Principal Amount</th>
                <th>Maturity Date</th>
                <th>Repayment Plan</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ number_format(str_replace(',', '', $loan_principal_amount), 0) }}</td>
                <td>{{ $loan_due_date }}</td>
                <td>{{ $loan_payment_scheme_id }}</td>
            </tr>
        </tbody>
    </table>

    <h4>Payment Details</h4>
    <table>
        <thead>
            <tr>
                <th>Released Date</th>
                <th>Maturity Date</th>
                <th>Repayment Plan</th>
                <th>Interest %</th>
                <th>Principal</th>
                <th>Interest in Amount</th>
                <th>Due Fees</th>
                <th>Total Due</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $loan_released_date }}</td>
                <td>{{ $loan_due_date }}</td>
                <td>{{ $loan_payment_scheme_id }}</td>
                <td>{{ $loan_interest }}%</td>
                <td>{{ $loan_principal_amount }}</td>
                <td>{{ $loan_interest_amount }}</td>
                <td>{{ $loan_total_fees_amount }}</td>
                <td>{{ $loan_due_amount }}</td>

            </tr>
        </tbody>
    </table>

    <h4>Repayment Schedule</h4>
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
            @foreach($schedules as $key => $schedule)
                <tr>
                    <td>{{ $key + 1 }}</td>
                    <td>{{ $schedule['repayment_date'] }}</td>
                    <td>{{ $key + 1 == count($schedules) ? 'Maturity' : 'Repayment' }}</td>
                    <td>{{ number_format((float)$schedule['loan_amount'], 2) }}</td>
                    <td>{{ number_format((float)$schedule['interest_repayment'], 2) }}</td>
                    <td>{{ number_format((float)($schedule['fee_amount'] ?? 0), 2) }}</td>
                    <td>{{ number_format((float)($schedule['penalty_amount'] ?? 0), 2) }}</td>
                    <td>{{ number_format((float)$schedule['due_amount'], 2) }}</td>

                </tr>
            @endforeach
        </tbody>
    </table>

    <h4>Bank Details for All Repayment</h4>
    <p>Bank: </p>
    <p>Account Name: </p>
    <p>Account Number: </p>

</body>
</html>
