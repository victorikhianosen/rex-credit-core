<!DOCTYPE html>
<html>

<head>
  <title>Transaction Receipt PDF</title>
  <style>
    body {
      font-family: Arial, sans-serif;
    }

    h2 {
      text-align: center;
    }

    table {
      width: 100%;
      border-collapse: collapse;
    }

    th,
    td {
      padding: 10px;
      border: 1px solid #000;
      text-align: center;
    }
  </style>
</head>

<body>
  <h2>Transaction Receipt</h2>
  <p style="text-align: center;">{{ ucwords(optional(\App\Models\Company::find(auth()->user()?->company_id))->company_name ?? '') }}</p>
  <p style="text-align: center;">Date: {{ now()->format('d/m/Y') }}</p>
  <p style="text-align: center;">{{ $transaction->savings->account_holder_name }}</p>

  <table>
    <thead>
      <tr>
        <th>Date</th>
        <th>Account Number</th>
        <th>Transaction</th>
        <th>Currency</th>
        <th>Amount</th>
        <th>Balance</th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td>{{ $transaction->transaction_date->format('d/m/Y') }}<br>{{ $transaction->transaction_time->format('h:i A') }}</td>
        <td>{{ $transaction->savings->account_number }}</td>
        <td>{{ ucfirst($transaction->transaction_type) }}</td>
        <td>NGN</td>
        <td>{{ number_format($transaction->transaction_amount, 2) }}</td>
        <td>{{ number_format($transaction->balance, 2) }}</td>
      </tr>
    </tbody>
  </table>

  @php
    $meta = json_decode($transaction->data ?? '', true) ?: [];
  @endphp

  <p style="text-align: center;">
    Reference: {{ $transaction->reference }}<br>
    @if ($transaction->transaction_description)
      Narration: {{ $transaction->transaction_description }}<br>
    @endif
    @if (!empty($meta['phone']))
      Recipient: {{ $meta['phone'] }}<br>
    @endif
    @if (!empty($meta['network']))
      Network: {{ $meta['network'] }}
    @endif
  </p>
</body>

</html>
