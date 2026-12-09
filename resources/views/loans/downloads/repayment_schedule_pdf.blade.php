<!DOCTYPE html>
<html>

<head>
  <title>Repayment Schedule</title>
  <style>
    table {
      width: 100%;
      border-collapse: collapse;
    }

    table,
    th,
    td {
      border: 1px solid black;
    }

    th,
    td {
      padding: 8px;
      text-align: left;
    }
  </style>
</head>

<body>
  <h3>Loan Repayment Schedule</h3>
  <table>
    <thead>
      <tr>
        <th>Repayment Date</th>
        <th>Amount Due</th>
        <th>Interest</th>
        <th>Principal</th>
        <th>Loan Balance</th>
      </tr>
    </thead>
    <tbody>

      @foreach ($schedules['schedules'] as $schedule)
      <tr>
        <td>{{ $schedule['repayment_date'] }}</td>
        <td>{{ number_format($schedule['due_amount'], 2) }}</td>
        <td>{{ number_format($schedule['interest_repayment'], 2) }}</td>
        <td>{{ number_format($schedule['loan_amount'], 2) }}</td>
        <td>{{ number_format($schedule['principal_balance'], 2) }}</td>
      </tr>
      @endforeach
    </tbody>
  </table>
</body>

</html>