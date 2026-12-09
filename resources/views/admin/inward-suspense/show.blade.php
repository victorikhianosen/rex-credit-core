@extends('layouts.admin')

@section('page-title', 'Inward Suspense ' . $item->payment_reference)

@section('content')
@php
    $reasonLabels = ['amount_mismatch' => 'Wrong amount for the invoice', 'not_reserved' => 'No live invoice on the account (expired, already paid or never issued)'];
    $typeLabels = ['refund' => 'Refund the sender', 'credit_merchant' => 'Credit the merchant'];
    $userName = fn ($id) => $id ? ($users[$id] ?? "User #{$id}") : '—';
    $isOwnRequest = (int) $item->requested_by === (int) auth()->id();
@endphp
<div class="content-wrapper">
    @include('partials.search_bar')

    <section class="content-header">
        <h1>Inward Suspense <small>{{ $item->payment_reference }}</small></h1>
        <a href="{{ route('admin.inward_suspense.index') }}">&larr; Back to the queue</a>
    </section>

    <section class="content">
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        <div class="row">
            <div class="col-md-6">
                <div class="box box-default">
                    <div class="box-header with-border"><h3 class="box-title">The transfer</h3></div>
                    <div class="box-body">
                        <table class="table table-condensed">
                            <tr><th style="width:40%;">Why it was held</th><td>{{ $reasonLabels[$item->reason] ?? $item->reason }}</td></tr>
                            <tr><th>Amount received</th><td><strong>₦{{ number_format((float) $item->amount, 2) }}</strong></td></tr>
                            <tr><th>Invoice amount</th><td>{{ $item->expected_amount !== null ? '₦' . number_format((float) $item->expected_amount, 2) : '—' }}</td></tr>
                            <tr><th>Received</th><td>{{ $item->created_at?->format('M j, Y H:i:s') }}</td></tr>
                            <tr><th>Payment reference</th><td><code>{{ $item->payment_reference }}</code></td></tr>
                            <tr><th>NIBSS session ID</th><td><code>{{ $item->session_id ?? '—' }}</code></td></tr>
                            <tr><th>Narration</th><td>{{ $item->narration ?: '—' }}</td></tr>
                            <tr><th>Reserved account</th><td>{{ $item->beneficiary_account }}</td></tr>
                            <tr><th>Invoice</th><td>{{ $item->invoice_id ?: '—' }}</td></tr>
                            <tr><th>Merchant</th><td>{{ $merchant ? "{$merchant->account_name} ({$merchant->account_number})" : 'Not on record' }}</td></tr>
                        </table>
                    </div>
                </div>

                <div class="box box-default">
                    <div class="box-header with-border"><h3 class="box-title">Sender — where a refund goes</h3></div>
                    <div class="box-body">
                        <table class="table table-condensed">
                            <tr><th style="width:40%;">Name</th><td>{{ $item->originator_name ?: '—' }}</td></tr>
                            <tr><th>Account number</th><td>{{ $item->originator_account ?: '—' }}</td></tr>
                            <tr><th>Bank</th><td>{{ $item->originator_bank ?: '—' }}</td></tr>
                            <tr><th>Bank institution code</th><td>{{ $item->originator_institution_code ?: '—' }}</td></tr>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="box box-default">
                    <div class="box-header with-border"><h3 class="box-title">Resolution</h3></div>
                    <div class="box-body">
                        <table class="table table-condensed">
                            <tr><th style="width:40%;">Status</th><td>{{ ucfirst(str_replace('_', ' ', $item->status)) }}</td></tr>
                            @if ($item->resolution_type)
                                <tr><th>Requested</th><td>{{ $typeLabels[$item->resolution_type] ?? $item->resolution_type }}</td></tr>
                                @if ($item->resolution_reference)
                                    <tr><th>Refund transfer reference</th><td><code>{{ $item->resolution_reference }}</code></td></tr>
                                @endif
                                <tr><th>Requested by</th><td>{{ $userName($item->requested_by) }} · {{ $item->requested_at?->format('M j, Y H:i') }}</td></tr>
                                <tr><th>Note</th><td>{{ $item->resolution_note }}</td></tr>
                            @endif
                            @if ($item->approved_by)
                                <tr><th>Approved by</th><td>{{ $userName($item->approved_by) }} · {{ $item->approved_at?->format('M j, Y H:i') }}</td></tr>
                            @endif
                        </table>

                        @if (! $item->isPosted())
                            <div class="alert alert-warning">
                                Not on the suspense GL yet. Set <strong>Inward Unmatched Suspense GL</strong>
                                in System Params — it is posted within the hour, and can be resolved after that.
                            </div>
                        @elseif ($item->status === 'open' && $canResolve)
                            <form method="POST" action="{{ route('admin.inward_suspense.request', $item->id) }}">
                                @csrf
                                <div class="form-group">
                                    <label>What should happen?</label>
                                    <div class="radio"><label><input type="radio" name="type" value="refund" required> Refund the sender — I have sent ₦{{ number_format((float) $item->amount, 2) }} back to them</label></div>
                                    <div class="radio"><label><input type="radio" name="type" value="credit_merchant"> Credit the merchant — they accept this amount</label></div>
                                </div>
                                <div class="form-group">
                                    <label>Refund transfer reference <small class="text-muted">(refund only)</small></label>
                                    <input type="text" name="reference" class="form-control" maxlength="100" value="{{ old('reference') }}">
                                </div>
                                @unless ($item->savings_id)
                                    <div class="form-group">
                                        <label>Merchant account number to credit <small class="text-muted">(credit only — no merchant on record)</small></label>
                                        <input type="text" name="merchant_account" class="form-control" maxlength="30" value="{{ old('merchant_account') }}">
                                    </div>
                                @endunless
                                <div class="form-group">
                                    <label>Note (required)</label>
                                    <textarea name="note" class="form-control" rows="3" required placeholder="What did you check? Who did you speak to?">{{ old('note') }}</textarea>
                                </div>
                                <button type="submit" class="btn btn-primary">Send for approval</button>
                            </form>
                        @elseif ($item->status === 'pending_approval' && $canApprove)
                            @if ($isOwnRequest)
                                <p class="text-muted">You requested this — a different person must approve or reject it.</p>
                            @else
                                <form method="POST" action="{{ route('admin.inward_suspense.approve', $item->id) }}" style="display:inline-block;" onsubmit="return confirm('Approve and post this to the ledger?');">
                                    @csrf
                                    <button type="submit" class="btn btn-success">Approve and post</button>
                                </form>
                                <form method="POST" action="{{ route('admin.inward_suspense.reject', $item->id) }}" style="margin-top:12px;">
                                    @csrf
                                    <div class="form-group">
                                        <label>Reason for rejecting (required to reject)</label>
                                        <textarea name="note" class="form-control" rows="2" required></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-danger">Reject</button>
                                </form>
                            @endif
                        @endif
                    </div>
                </div>

                <div class="box box-default">
                    <div class="box-header with-border"><h3 class="box-title">Ledger</h3></div>
                    <div class="box-body">
                        <table class="table table-condensed">
                            <thead><tr><th>Batch</th><th>GL</th><th class="text-right">Debit</th><th class="text-right">Credit</th></tr></thead>
                            <tbody>
                                @forelse ($journals as $line)
                                    <tr>
                                        <td><code>{{ $line->batch_ref }}</code></td>
                                        <td>{{ $gls[$line->coa_id] ?? "GL #{$line->coa_id}" }}</td>
                                        <td class="text-right">{{ (float) $line->debit_amount ? number_format((float) $line->debit_amount, 2) : '' }}</td>
                                        <td class="text-right">{{ (float) $line->credit_amount ? number_format((float) $line->credit_amount, 2) : '' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-muted">Nothing posted yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
