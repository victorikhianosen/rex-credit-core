@forelse($transactions as $tx)
<tr data-key="{{ $tx->source }}-{{ $tx->id }}">
    <td style="white-space:nowrap;">
        {{ \Carbon\Carbon::parse($tx->txn_date)->format('d M Y H:i:s') }}
    </td>
    <td>{{ $tx->provider ?? '—' }}</td>
    <td>{{ $tx->customer_name }}</td>
    <td>{{ $tx->account_ref }}</td>
    <td>
        <span class="{{ $tx->direction == 'credit' ? 'type-credit' : 'type-debit' }}">
            {{ ucfirst(str_replace('_', ' ', $tx->transaction_type ?? $tx->direction)) }}
        </span>
    </td>
    <td class="text-right" style="white-space:nowrap;">
        &#8358;{{ number_format((float) $tx->amount, 2) }}
    </td>
    <td>{{ $tx->category ? ucfirst(str_replace('_', ' ', $tx->category)) : '—' }}</td>
    <td>{{ $tx->status ?? '—' }}</td>
    <td style="max-width:220px;">
        {{ $tx->description }}
        @if(! empty($tx->rrn))
            <div class="text-muted" style="font-size:11px;">RRN: {{ $tx->rrn }}</div>
        @elseif(! empty($tx->session_id))
            <div class="text-muted" style="font-size:11px;">Session ID: {{ $tx->session_id }}</div>
        @endif
    </td>
    <td style="white-space:nowrap;">
        @php($awaitingId = $tx->source === 'savings' ? (($awaitingReversal ?? [])[$tx->id] ?? null) : null)
        @php($reversible = ($canReverse ?? false) && $tx->source === 'savings' && ! \App\Services\TransactionReversalService::pendingReversalBlocker($tx->status, $tx->category, $tx->txn_date))
        @if($awaitingId)
            <span class="label label-warning" title="Approval request #{{ $awaitingId }}">Reversal awaiting approval</span>
        @elseif($reversible)
            <button type="button" class="btn btn-danger btn-xs js-reverse-txn"
                data-id="{{ $tx->id }}"
                data-reference="{{ $tx->reference }}"
                data-customer="{{ $tx->customer_name }}"
                data-account="{{ $tx->account_ref }}"
                data-amount="{{ number_format((float) $tx->amount, 2) }}"
                data-category="{{ $tx->category }}"
                data-status="{{ $tx->status }}">
                <i class="fa fa-undo"></i> Reverse
            </button>
        @endif
    </td>
</tr>
@empty
<tr class="no-results"><td colspan="10" class="text-center text-muted">No transactions found.</td></tr>
@endforelse
