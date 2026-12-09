<div class="row">
    <div class="col-sm-6">
        <p class="text-muted" style="margin-bottom: 5px;">
            <strong>Transaction</strong><br>
            {{ date('d F, Y', strtotime($transaction->transaction_date)) }}
            {{ date('h:i a', strtotime($transaction->transaction_time)) }}
        </p>
        <p class="text-muted" style="margin-bottom: 5px;">
            <strong>Type:</strong> {{ $transaction->transaction_type ?? 'N/A' }}
            <br>
            <strong>Amount:</strong> {{ number_format($transaction->transaction_amount, 2, '.') }}
        </p>
    </div>
    <div class="col-sm-6">
        <p class="text-muted" style="margin-bottom: 5px;">
            <strong>Reference</strong><br>
            {{ $transaction->reference ?? 'N/A' }}
        </p>
        @if ($matchMode === 'date_amount')
            <p class="text-muted" style="margin-bottom: 5px;">
                Matched by savings account, date, and amount.
            </p>
        @elseif ($matchMode === 'tx_data')
            <p class="text-muted" style="margin-bottom: 5px;">
                Loaded from <code>savings_transactions.data.journal_entries</code>.
            </p>
        @endif
    </div>
</div>

@if ($entries->isEmpty())
    <div class="alert alert-warning" style="margin-top: 10px;">
        No journal entries found for this transaction.
    </div>
@else
    <div class="table-responsive" style="margin-top: 10px;">
        <table class="table table-bordered table-condensed table-hover">
            <thead class="bg-gray">
                <tr>
                    <th>Date</th>
                    <th>Narration</th>
                    <th>GL</th>
                    <th class="text-right">Debit</th>
                    <th class="text-right">Credit</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($entries as $entry)
                    <tr>
                        <td>{{ $entry->journal_date }}</td>
                        <td>{{ $entry->narration }}</td>
                        <td>
                            {{ $entry->gl_name ?? '-' }}
                            @if (!empty($entry->gl_code))
                                ({{ $entry->gl_code }})
                            @endif
                        </td>
                        <td class="text-right">
                            {{ $entry->debit_amount ? number_format($entry->debit_amount, 2, '.') : '' }}
                        </td>
                        <td class="text-right">
                            {{ $entry->credit_amount ? number_format($entry->credit_amount, 2, '.') : '' }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
