@extends('layouts.admin')

@section('page-title')
{{ __('All Transactions') }}
@endsection

@push('page-script')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
<style>
    .channel-badge { font-size: 11px; padding: 3px 8px; border-radius: 10px; font-weight: 600; }
    .ch-admin    { background: #3498db; color: #fff; }
    .ch-mobile   { background: #2ecc71; color: #fff; }
    .ch-pos      { background: #e67e22; color: #fff; }
    .ch-whatsapp { background: #25D366; color: #fff; }
    .ch-system   { background: #95a5a6; color: #fff; }
    .ch-web      { background: #9b59b6; color: #fff; }
    .type-credit { color: #27ae60; font-weight: 600; }
    .type-debit  { color: #e74c3c; font-weight: 600; }
    .comment-text { font-size: 11px; color: #888; display: block; margin-top: 2px; }
</style>
@endpush

@section('content')
<div class="wrapper">
    <div class="content-wrapper">
        <section class="content-header">
            <h1><i class="fa fa-exchange"></i> All Transactions</h1>
        </section>
        <section class="content">
            <div class="box box-default">
                <div class="box-header with-border">
                    <form method="GET" action="/transactions/global" class="form-inline" style="gap:8px; flex-wrap:wrap; display:flex;">
                        <input type="date" name="from_date" class="form-control input-sm" value="{{ request('from_date') }}" placeholder="From">
                        <input type="date" name="to_date"   class="form-control input-sm" value="{{ request('to_date') }}"   placeholder="To">
                        <select name="channel" class="form-control input-sm">
                            <option value="">All Channels</option>
                            @foreach($channels as $ch)
                            <option value="{{ $ch }}" {{ request('channel') == $ch ? 'selected' : '' }}>{{ ucfirst($ch) }}</option>
                            @endforeach
                        </select>
                        <select name="type" class="form-control input-sm">
                            <option value="">All Types</option>
                            <option value="credit" {{ request('type') == 'credit' ? 'selected' : '' }}>Credit</option>
                            <option value="debit"  {{ request('type') == 'debit'  ? 'selected' : '' }}>Debit</option>
                        </select>
                        <select name="branch_id" class="form-control input-sm">
                            <option value="">All Branches</option>
                            @foreach($branches as $br)
                            <option value="{{ $br->id }}" {{ request('branch_id') == $br->id ? 'selected' : '' }}>{{ $br->branch_name }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="search" class="form-control input-sm" value="{{ request('search') }}" placeholder="Ref / Account / Name">
                        <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-search"></i> Filter</button>
                        <a href="/transactions/global" class="btn btn-default btn-sm">Reset</a>
                    </form>
                </div>
                <div class="box-body table-responsive" style="padding:0">
                    <table class="table table-bordered table-hover table-condensed" style="font-size:12px;">
                        <thead style="background:#f5f5f5;">
                            <tr>
                                <th>Date / Time</th>
                                <th>Reference</th>
                                <th>Account No</th>
                                <th>Customer</th>
                                <th>Type</th>
                                <th class="text-right">Amount</th>
                                <th>Description</th>
                                <th>Channel</th>
                                <th>Status</th>
                                <th class="text-center">Journal</th>
                                <th class="text-center">View</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($transactions as $tx)
                            <tr>
                                <td style="white-space:nowrap;">
                                    {{ \Carbon\Carbon::parse($tx->transaction_date)->format('d M Y') }}<br>
                                    <small class="text-muted">{{ $tx->transaction_time }}</small>
                                </td>
                                <td style="max-width:120px; word-break:break-all; font-size:11px;">{{ $tx->reference }}</td>
                                <td>{{ $tx->account_number }}</td>
                                <td>{{ $tx->customer_name }}</td>
                                <td>
                                    <span class="{{ $tx->transaction_type == 'credit' ? 'type-credit' : 'type-debit' }}">
                                        {{ ucfirst($tx->transaction_type) }}
                                    </span>
                                </td>
                                <td class="text-right" style="white-space:nowrap;">
                                    &#8358;{{ number_format((float)$tx->transaction_amount, 2) }}
                                </td>
                                <td style="max-width:200px;">
                                    {{ $tx->transaction_description }}
                                    @if(!empty($tx->comment))
                                    <span class="comment-text">{{ $tx->comment }}</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="channel-badge ch-{{ $tx->channel ?? 'system' }}">
                                        {{ ucfirst($tx->channel ?? 'system') }}
                                    </span>
                                </td>
                                <td>{{ $tx->status_id }}</td>
                                <td class="text-center">
                                    <a href="#" class="btn btn-default btn-xs" data-toggle="modal"
                                       data-target="#journalEntriesModal"
                                       data-transaction-id="{{ $tx->id }}">
                                        <i class="fa fa-book"></i>
                                    </a>
                                </td>
                                <td class="text-center">
                                    <a href="/transactions/view_transaction?transaction_id={{ $tx->id }}"
                                       class="btn btn-info btn-xs">
                                        <i class="fa fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="11" class="text-center text-muted">No transactions found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="box-footer">
                    {{ $transactions->links() }}
                </div>
            </div>
        </section>
    </div>
</div>

{{-- Journal Entries Modal (reuse existing pattern) --}}
<div class="modal fade" id="journalEntriesModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title">Journal Entries</h4>
            </div>
            <div class="modal-body" id="journalEntriesModalBody">
                <p class="text-center"><i class="fa fa-spinner fa-spin"></i> Loading...</p>
            </div>
        </div>
    </div>
</div>
@endsection

@push('script')
<script>
    $('#journalEntriesModal').on('show.bs.modal', function (event) {
        var btn = $(event.relatedTarget);
        var txId = btn.data('transaction-id');
        $('#journalEntriesModalBody').html('<p class="text-center"><i class="fa fa-spinner fa-spin"></i> Loading...</p>');
        $.get('/savings_transactions/journal_entries_modal', { transaction_id: txId }, function (html) {
            $('#journalEntriesModalBody').html(html);
        }).fail(function () {
            $('#journalEntriesModalBody').html('<p class="text-danger text-center">Failed to load journal entries.</p>');
        });
    });
</script>
@endpush
