<!DOCTYPE html>
<html>

<head>
  <title>Transaction Receipt</title>
</head>

<body>
  <h2>Transaction Receipt</h2>
  <p>{{ ucwords(optional(\App\Models\Company::find(auth()->user()?->company_id))->company_name ?? '') }}</p>
  <p>Date: {{ now()->format('d/m/Y') }}</p>
  <p>{{ $transaction->savings->account_holder_name }}</p>

  <table border="1" cellpadding="10" cellspacing="0">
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

  <p>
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

  <script>
    window.onload = function() {
      window.print();
    };
  </script>
</body>

</html>
