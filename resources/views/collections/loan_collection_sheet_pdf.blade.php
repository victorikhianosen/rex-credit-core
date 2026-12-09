<!DOCTYPE html>
<html>

<head>
  <meta charset="utf-8">
  <title>Loan Collection Sheet</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      font-size: 12px;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 20px;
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

    th {
      background-color: #f2f2f2;
    }

    h1 {
      text-align: center;
    }
  </style>
</head>

<body>

  <h1>Loan Collection Sheet</h1>

  <table>
    <thead>
      <tr>
        @foreach($columns as $column)
        <th>{{ ucwords(str_replace('_', ' ', $column)) }}</th>
        @endforeach
      </tr>
    </thead>
    <tbody>
      @foreach($loanRepayments as $repayment)
      <tr>
        @foreach($columns as $column)
        <td>{{ $repayment[$column] ?? '-' }}</td>
        @endforeach
      </tr>
      @endforeach
    </tbody>
  </table>

</body>

</html>