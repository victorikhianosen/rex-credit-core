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

  <h1>LOAN STATEMENT</h1>
<div class="d-flex justify-content-between">
    <h3>JobHugz3</h3>
    <div class="text-end">
        <div><strong>Date</strong> 24/09/2024</div>
        <p>Mr. Bayo Bami</p>
    </div>
</div>
  <table>
    <thead>
      <tr>
        <th>Date</th>
        <th>Amount Paid</th>
        <th>Collected By</th>
        <th>Method</th>
        <th>Description</th>
      </tr>
    </thead>
    <tbody>
      @foreach($data as $repayment)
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