<!DOCTYPE html>
<html>

<head>
  <title>Loan Collection Sheet</title>
</head>

<body>
  <h1>Loan Collection Sheet</h1>
  <table border="1">
    <thead>
      <tr>
        @foreach ($selectedColumns as $column)
        <th>{{ ucfirst(str_replace('_', ' ', $column)) }}</th>
        @endforeach
      </tr>
    </thead>
    <tbody>
      @foreach ($data as $row)
      <tr>
        @foreach ($selectedColumns as $column)
        <td>{{ $row[$column] }}</td>
        @endforeach
      </tr>
      @endforeach
    </tbody>
  </table>

  <a href="{{ route('print.sheet', ['show_columns' => $selectedColumns]) }}">Print</a>
  <a href="{{ route('download.csv', ['show_columns' => $selectedColumns]) }}">Download CSV</a>
  <a href="{{ route('download.excel', ['show_columns' => $selectedColumns]) }}">Download Excel</a>
</body>

</html>