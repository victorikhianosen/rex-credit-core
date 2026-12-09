@extends('layouts.admin')

@section('page-title')
{{ __('Transaction Detail') }}
@endsection

@push('page-script')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
<style>
    .channel-badge { font-size: 12px; padding: 4px 10px; border-radius: 10px; font-weight: 600; }
    .ch-admin    { background:#3498db; color:#fff; }
    .ch-mobile   { background:#2ecc71; color:#fff; }
    .ch-pos      { background:#e67e22; color:#fff; }
    .ch-whatsapp { background:#25D366; color:#fff; }
    .ch-system   { background:#95a5a6; color:#fff; }
    .ch-web      { background:#9b59b6; color:#fff; }
    .detail-label { font-weight:600; width:200px; }
</style>
@endpush

@section('content')
<div class="wrapper">
    <div class="content-wrapper">
        <section class="content-header">
            <h1>
                <i class="fa fa-exchange"></i> Transaction Detail
                <small>
                    <a href="/transactions/global" class="btn btn-default btn-xs" style="margin-left:10px;">
                        <i class="fa fa-arrow-left"></i> Back to All Transactions
                    </a>
                </small>
            </h1>
        </section>
        <section class="content">
            <div class="row">

                {{-- Header Card --}}
                <div class="col-md-12">
                    <div class="box box-primary">
                        <div class="box-header with-border">
                            <h3 class="box-title">
                                {{ $transaction->reference }}
                                &nbsp;
                                <span class="channel-badge ch-{{ $transaction->channel ?? 'system' }}">
                                    {{ ucfirst($transaction->channel ?? 'system') }}
                                </span>
                                &nbsp;
                                <span class="label label-{{ $transaction->transaction_type == 'credit' ? 'success' : 'danger' }}">
                                    {{ ucfirst($transaction->transaction_type) }}
                                </span>
                                &nbsp;
                                <span class="label label-default">{{ $transaction->status_id }}</span>
                            </h3>
                        </div>
                        <div class="box-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <table class="table table-condensed table-bordered">
                                        <tr><th class="detail-label">Date</th><td>{{ \Carbon\Carbon::parse($transaction->transaction_date)->format('d M Y') }}</td></tr>
                                        <tr><th class="detail-label">Time</th><td>{{ $transaction->transaction_time }}</td></tr>
                                        <tr><th class="detail-label">Effective At</th><td>{{ $transaction->effective_at ?? '-' }}</td></tr>
                                        <tr><th class="detail-label">Posted At</th><td>{{ $transaction->posted_at ?? '-' }}</td></tr>
                                        <tr><th class="detail-label">Receipt</th><td>{{ $transaction->receipt ?? '-' }}</td></tr>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <table class="table table-condensed table-bordered">
                                        <tr><th class="detail-label">Amount</th><td><strong>&#8358;{{ number_format((float)$transaction->transaction_amount, 2) }}</strong></td></tr>
                                        <tr><th class="detail-label">Debit</th><td>{{ $transaction->debit ? '&#8358;'.number_format((float)$transaction->debit, 2) : '-' }}</td></tr>
                                        <tr><th class="detail-label">Credit</th><td>{{ $transaction->credit ? '&#8358;'.number_format((float)$transaction->credit, 2) : '-' }}</td></tr>
                                        <tr><th class="detail-label">Balance After</th><td>&#8358;{{ number_format((float)($transaction->balance_after ?? $transaction->balance ?? 0), 2) }}</td></tr>
                                        <tr><th class="detail-label">Staff ID</th><td>{{ $transaction->staff_id ?? '-' }}</td></tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Customer Block --}}
                <div class="col-md-6">
                    <div class="box box-default">
                        <div class="box-header with-border"><h3 class="box-title">Customer</h3></div>
                        <div class="box-body">
                            <table class="table table-condensed table-bordered">
                                <tr><th class="detail-label">Name</th><td>{{ $transaction->first_name }} {{ $transaction->last_name }}</td></tr>
                                <tr><th class="detail-label">Account No</th><td>{{ $transaction->account_number }}</td></tr>
                                <tr><th class="detail-label">Phone</th><td>{{ $transaction->borrower_phone ?? '-' }}</td></tr>
                                <tr><th class="detail-label">Email</th><td>{{ $transaction->borrower_email ?? '-' }}</td></tr>
                                <tr>
                                    <th class="detail-label">Borrower</th>
                                    <td>
                                        <a href="/savings/view_savings_account?savings_id={{ $transaction->savings_id }}" target="_blank">
                                            View Account
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- Description + Comment --}}
                <div class="col-md-6">
                    <div class="box box-default">
                        <div class="box-header with-border"><h3 class="box-title">Description</h3></div>
                        <div class="box-body">
                            <p>{{ $transaction->transaction_description }}</p>
                            @if(!empty($transaction->comment))
                            <hr>
                            <p class="text-muted" style="font-size:12px;"><strong>Comment:</strong><br>{{ $transaction->comment }}</p>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Journal Entries --}}
                <div class="col-md-12">
                    <div class="box box-info">
                        <div class="box-header with-border"><h3 class="box-title">Journal Entries</h3></div>
                        <div class="box-body table-responsive" style="padding:0;">
                            @php
                                $displayJournals = $journals->isNotEmpty() ? $journals : collect($embeddedJournals)->map(fn($j) => (object)$j);
                            @endphp
                            @if($displayJournals->isEmpty())
                            <p class="text-muted text-center" style="padding:15px;">No journal entries found.</p>
                            @else
                            <table class="table table-bordered table-condensed" style="font-size:12px; margin:0;">
                                <thead style="background:#d9edf7;">
                                    <tr>
                                        <th>GL Account</th>
                                        <th>Type</th>
                                        <th class="text-right">Debit</th>
                                        <th class="text-right">Credit</th>
                                        <th>Narration</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($displayJournals as $j)
                                    <tr>
                                        <td>
                                            @if(isset($j->coa) && $j->coa)
                                                {{ $j->coa->name ?? '-' }}
                                            @elseif(isset($j->coa_id))
                                                COA #{{ $j->coa_id }}
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td>{{ ucfirst($j->type ?? '-') }}</td>
                                        <td class="text-right">{{ $j->debit_amount  ? number_format((float)$j->debit_amount,  2) : '-' }}</td>
                                        <td class="text-right">{{ $j->credit_amount ? number_format((float)$j->credit_amount, 2) : '-' }}</td>
                                        <td>{{ $j->narration ?? '-' }}</td>
                                        <td>{{ isset($j->journal_date) ? \Carbon\Carbon::parse($j->journal_date)->format('d M Y') : '-' }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Repayment Holds --}}
                @if($holds->isNotEmpty())
                <div class="col-md-12">
                    <div class="box box-warning">
                        <div class="box-header with-border"><h3 class="box-title">Repayment Holds Affected</h3></div>
                        <div class="box-body table-responsive" style="padding:0;">
                            <table class="table table-bordered table-condensed" style="font-size:12px; margin:0;">
                                <thead style="background:#fcf8e3;">
                                    <tr>
                                        <th>ID</th>
                                        <th>Status</th>
                                        <th class="text-right">Paid Interest</th>
                                        <th class="text-right">Paid Principal</th>
                                        <th class="text-right">Total Paid</th>
                                        <th>Loan ID</th>
                                        <th>Schedule ID</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($holds as $hold)
                                    <tr>
                                        <td>{{ $hold->id }}</td>
                                        <td>{{ $hold->status }}</td>
                                        <td class="text-right">{{ number_format((float)($hold->paid_interest ?? 0), 2) }}</td>
                                        <td class="text-right">{{ number_format((float)($hold->paid_principal ?? 0), 2) }}</td>
                                        <td class="text-right">{{ number_format((float)($hold->total_amount_paid ?? 0), 2) }}</td>
                                        <td>{{ $hold->loan_id ?? '-' }}</td>
                                        <td>{{ $hold->schedule_id ?? '-' }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                @endif

                {{-- Raw Data --}}
                @if(!empty($transaction->data))
                <div class="col-md-12">
                    <div class="box box-default collapsed-box">
                        <div class="box-header with-border">
                            <h3 class="box-title">Raw Data</h3>
                            <div class="box-tools pull-right">
                                <button type="button" class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-plus"></i></button>
                            </div>
                        </div>
                        <div class="box-body" style="display:none;">
                            <pre style="font-size:11px; max-height:300px; overflow:auto;">{{ json_encode(json_decode($transaction->data), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                        </div>
                    </div>
                </div>
                @endif

            </div>
        </section>
    </div>
</div>
@endsection
