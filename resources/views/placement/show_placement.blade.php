@extends('layouts.admin')

@section('page-title')
    {{ __('Placement Details') }}
@endsection


@push('page-script')
    <link href="/s3_uploader/file-uploader/file-uploader-gallery.min.css" rel="stylesheet">
    <script src="/s3_uploader/file-uploader/file-uploader.min.js"></script>
    <link rel="stylesheet" type="text/css" href="/css/jquery.datepick_v2.css">
    <script type="text/javascript" src="/include/js/jquery.plugin.js"></script>
    <script type="text/javascript" src="/include/js/jquery.datepick.min.js"></script>
    <script type="text/javascript" src="/include/js/jquery.numeric.js"></script>
    <link rel="stylesheet" type="text/css"
        href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.css" />

    <script type="text/javascript"
        src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.js">
    </script>
    <script src="/include/js/cleave.min.js"></script>
@endpush

@section('content')


    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
        @include('partials.search_bar')
        <!-- Content Header (Page header) -->
        <section class="content-header mb-4" style="display: flex; justify-content: space-between; align-items: center;">
            <h1 class="fw-bold text-primary">
                Placement #{{ $fd->fd_account_no ?? $fd->id }}
            </h1>
            <div>
                <a href="{{ route('placement.index') }}" class="btn btn-default btn-flat">
                    <i class="fa fa-arrow-left"></i> Back to List
                </a>
                @if ($fd->status === 'active')
                    <a href="{{ route('placement.edit', $fd->id) }}" class="btn btn-primary btn-flat">
                        <i class="fa fa-edit"></i> Edit
                    </a>
                    <button type="button" class="btn btn-warning btn-flat" data-toggle="modal"
                        data-target="#liquidatePlacementModal">
                        <i class="fa fa-money"></i> Liquidate
                    </button>
                @endif
            </div>
        </section>

        <section class="content">
            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            <div class="box box-info">
                <div class="box-body">

                    {{-- Placement Summary Card --}}
                    <div class="card shadow-sm mb-4 border-0 rounded-3">
                        <div class="card-body">
                            <h4 class="mb-3 text-dark">Placement Details</h4>

                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <strong>Account No:</strong> {{ $fd->fd_account_no ?? 'N/A' }}
                                </div>
                                <div class="col-md-4">
                                    <strong>Placed At:</strong> {{ $ownerName }}
                                </div>
                                <div class="col-md-4">
                                    <strong>Status:</strong>
                                    <span
                                        class="badge
                                    @if ($fd->status == 'active') bg-success
                                    @elseif($fd->status == 'matured') bg-info
                                    @elseif($fd->status == 'terminated') bg-danger
                                    @else bg-warning text-dark @endif">
                                        {{ ucfirst($fd->status ?? '-') }}
                                    </span>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-4"><strong>Principal:</strong> ₦{{ number_format($fd->amount, 2) }}
                                </div>
                                <div class="col-md-4"><strong>Interest Rate:</strong> {{ $fd->interest_rate }}% p.a.</div>
                                <div class="col-md-4"><strong>Duration:</strong> {{ $fd->duration_days }} days</div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-4"><strong>Start Date:</strong>
                                    {{ $fd->start_date ? \Carbon\Carbon::parse($fd->start_date)->format('d/m/Y') : '-' }}
                                </div>
                                <div class="col-md-4"><strong>Maturity Date:</strong>
                                    {{ $fd->maturity_date ? \Carbon\Carbon::parse($fd->maturity_date)->format('d/m/Y') : '-' }}
                                </div>
                                <div class="col-md-4"><strong>Interest Payment:</strong>
                                    {{ ucwords(str_replace('_', ' ', $fd->interest_payment_type ?? '-')) }}</div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-4"><strong>Roll Over:</strong>
                                    {{ ucwords(str_replace('_', ' ', $fd->roll_over_option ?? 'None')) }}</div>
                                <div class="col-md-4"><strong>WHT Rate:</strong> {{ $fd->withholding_tax_rate ?? 0 }}%
                                </div>
                                <div class="col-md-4"><strong>Penalty Rate:</strong> {{ $fd->penalty_rate ?? 0 }}%</div>
                            </div>

                            <div class="row align-items-center">
                                <div class="col-md-4">
                                    <strong>Description:</strong> {{ $fd->deposit_description ?? '-' }}
                                </div>
                                <div class="col-md-4">
                                    <strong>Total Interest Accrued:</strong>
                                    <span class="text-success fw-bold">₦{{ number_format($totalAccrued, 2) }}</span>
                                </div>
                                <div class="col-md-4">
                                    @php
                                        $expectedInterest =
                                            ($fd->amount * $fd->interest_rate * $fd->duration_days) / (100 * 365);
                                    @endphp
                                    <strong>Expected Interest at Maturity:</strong>
                                    <span class="text-muted">₦{{ number_format($expectedInterest, 2) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Interest accruals table --}}
                    <div class="card shadow-sm border-0 rounded-3 mb-4">
                        <div class="card-header bg-light fw-bold">
                            Interest Accruals Details
                        </div>

                        <div class="card-body p-0">
                            @if ($details->isEmpty())
                                <div class="p-4 text-center text-muted">No interest accrual records found yet.</div>
                            @else
                                <table class="table table-hover table-striped mb-0 align-middle">
                                    <thead class="table-primary">
                                        <tr>
                                            <th>#</th>
                                            <th>Date</th>
                                            <th>Description</th>
                                            <th class="text-end">Daily Amount</th>
                                            <th class="text-end">Cumulative</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @php $running = 0; @endphp
                                        @foreach ($details as $detail)
                                            @php
                                                $amount = isset($detail->daily_accrued_interest)
                                                    ? (float) $detail->daily_accrued_interest
                                                    : (isset($detail->amount)
                                                        ? (float) $detail->amount
                                                        : 0);
                                                $running += $amount;

                                                $date =
                                                    $detail->accrual_date ??
                                                    ($detail->accrued_at ??
                                                        ($detail->date ?? ($detail->created_at ?? null)));
                                                if ($date) {
                                                    try {
                                                        $date = \Carbon\Carbon::parse($date)->format('d/m/Y');
                                                    } catch (\Exception $e) {
                                                    }
                                                }
                                                $desc =
                                                    $detail->description ??
                                                    ($detail->narration ?? 'Daily Interest Accrual');
                                            @endphp

                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>{{ $date ?? '-' }}</td>
                                                <td>{{ $desc }}</td>
                                                <td class="text-end">₦{{ number_format($amount, 2) }}</td>
                                                <td class="text-end fw-semibold">₦{{ number_format($running, 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot class="fw-bold bg-light">
                                        <tr>
                                            <td colspan="3" class="text-end">Total</td>
                                            <td class="text-end">₦{{ number_format($running, 2) }}</td>
                                            <td class="text-end">₦{{ number_format($running, 2) }}</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            @endif
                        </div>
                    </div>

                    {{-- Journal Entries --}}
                    @if (isset($journals) && $journals->isNotEmpty())
                        <div class="card shadow-sm border-0 rounded-3">
                            <div class="card-header bg-light fw-bold">
                                Journal Entries
                            </div>
                            <div class="card-body p-0">
                                <table class="table table-hover table-striped mb-0 align-middle">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Date</th>
                                            <th>Narration</th>
                                            <th class="text-end">Debit</th>
                                            <th class="text-end">Credit</th>
                                            <th>Batch Ref</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($journals as $journal)
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>{{ $journal->journal_date ? \Carbon\Carbon::parse($journal->journal_date)->format('d/m/Y') : '-' }}
                                                </td>
                                                <td>{{ $journal->narration ?? '-' }}</td>
                                                <td class="text-end">
                                                    {{ $journal->debit_amount > 0 ? '₦' . number_format($journal->debit_amount, 2) : '-' }}
                                                </td>
                                                <td class="text-end">
                                                    {{ $journal->credit_amount > 0 ? '₦' . number_format($journal->credit_amount, 2) : '-' }}
                                                </td>
                                                <td><small>{{ $journal->batch_ref ?? '-' }}</small></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                </div>
            </div>
        </section>

    </div>

    <!-- Liquidate Modal -->
    @if ($fd->status === 'active')
        @php
            $daysElapsed = (int) \Carbon\Carbon::parse($fd->start_date)->diffInDays(\Carbon\Carbon::parse(business_date($fd->company_id) ?? now()->toDateString()), true);
            $liqAccruedInterest = ($fd->amount * ($fd->interest_rate / 100) * $daysElapsed) / 365;
            $liqTotalInterest = ($fd->amount * ($fd->interest_rate / 100) * $fd->duration_days) / 365;
            $liqPenalty = ($fd->penalty_rate ?? 0) > 0 ? round($liqAccruedInterest * ($fd->penalty_rate / 100), 2) : 0;
            $liqWht = ($fd->withholding_tax_rate ?? 0) > 0 ? round($liqAccruedInterest * ($fd->withholding_tax_rate / 100), 2) : 0;

            if ($fd->interest_payment_type === 'upfront') {
                $liqUnearnedInterest = round($liqTotalInterest - $liqAccruedInterest, 2);
                $liqNetInterest = round($liqAccruedInterest - $liqPenalty - $liqWht, 2);
            } else {
                $liqUnearnedInterest = 0;
                $liqNetInterest = round($liqAccruedInterest - $liqPenalty - $liqWht, 2);
            }
        @endphp
        <div class="modal fade" id="liquidatePlacementModal" tabindex="-1" role="dialog"
            aria-labelledby="liquidatePlacementLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form action="{{ route('placement.liquidate', $fd->id) }}" method="POST">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title" id="liquidatePlacementLabel">Liquidate Placement</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <div class="alert alert-warning">
                                <strong>Warning:</strong> This action will terminate this placement and return the
                                principal and settle accrued interest back to the bank account. This cannot be undone.
                            </div>

                            <table class="table table-bordered">
                                <tr>
                                    <td><strong>Principal</strong></td>
                                    <td class="text-end">₦{{ number_format($fd->amount, 2) }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Days Elapsed</strong></td>
                                    <td class="text-end">{{ $daysElapsed }} of {{ $fd->duration_days }} days</td>
                                </tr>
                                <tr>
                                    <td><strong>Accrued Interest</strong></td>
                                    <td class="text-end">₦{{ number_format($liqAccruedInterest, 2) }}</td>
                                </tr>
                                @if ($fd->interest_payment_type === 'upfront' && $liqUnearnedInterest > 0)
                                    <tr>
                                        <td><strong>Unearned Interest (to reverse)</strong></td>
                                        <td class="text-end text-danger">₦{{ number_format($liqUnearnedInterest, 2) }}</td>
                                    </tr>
                                @endif
                                @if ($liqPenalty > 0)
                                    <tr>
                                        <td><strong>Penalty Rate</strong></td>
                                        <td class="text-end">{{ $fd->penalty_rate }}%</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Estimated Penalty</strong></td>
                                        <td class="text-end text-danger">₦{{ number_format($liqPenalty, 2) }}</td>
                                    </tr>
                                @endif
                                @if ($liqWht > 0)
                                    <tr>
                                        <td><strong>WHT Rate</strong></td>
                                        <td class="text-end">{{ $fd->withholding_tax_rate }}%</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Estimated WHT</strong></td>
                                        <td class="text-end text-danger">₦{{ number_format($liqWht, 2) }}</td>
                                    </tr>
                                @endif
                                <tr class="table-success">
                                    <td><strong>Net Interest Receivable</strong></td>
                                    <td class="text-end fw-bold">₦{{ number_format(max($liqNetInterest, 0), 2) }}</td>
                                </tr>
                            </table>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-danger"
                                onclick="return confirm('Are you sure you want to liquidate this placement?')">
                                Confirm Liquidation
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('script')
    <script src="/plugins/select2/select2.full.min.js"></script>
@endpush
