@extends('layouts.admin')

@section('page-title')
    {{ __('Treasury Bill Details') }}
@endsection

@push('page-script')
    <link rel="stylesheet" type="text/css" href="/css/jquery.datepick_v2.css">
    <script type="text/javascript" src="/include/js/jquery.plugin.js"></script>
    <script type="text/javascript" src="/include/js/jquery.datepick.min.js"></script>
    <script type="text/javascript" src="/include/js/jquery.numeric.js"></script>
    <link rel="stylesheet" type="text/css"
        href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.css" />
    <script type="text/javascript"
        src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.js">
    </script>
@endpush

@section('content')
    <div class="content-wrapper">
        @include('partials.search_bar')

        <section class="content-header mb-4" style="display: flex; justify-content: space-between; align-items: center;">
            <h1 class="fw-bold text-primary">
                Treasury Bill #{{ $tbill->id }}
            </h1>
            <div>
                <a href="{{ route('treasury_bills.index') }}" class="btn btn-default btn-flat">
                    <i class="fa fa-arrow-left"></i> Back to List
                </a>
                @if ($tbill->status === 'active')
                    <a href="{{ route('treasury_bills.edit', $tbill->id) }}" class="btn btn-primary btn-flat">
                        <i class="fa fa-edit"></i> Edit
                    </a>
                    <button type="button" class="btn btn-warning btn-flat" data-toggle="modal"
                        data-target="#liquidateTBillModal">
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

                    {{-- T-Bill Summary Card --}}
                    <div class="card shadow-sm mb-4 border-0 rounded-3">
                        <div class="card-body">
                            <h4 class="mb-3 text-dark">Treasury Bill Details</h4>

                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <strong>Owner:</strong> {{ ucfirst($tbill->owner) }}
                                </div>
                                <div class="col-md-4">
                                    <strong>Owner Name:</strong>
                                    @if ($tbill->owner === 'customer' && $tbill->ownership)
                                        {{ $tbill->ownership->first_name }} {{ $tbill->ownership->last_name }}
                                    @else
                                        -
                                    @endif
                                </div>
                                <div class="col-md-4">
                                    <strong>Status:</strong>
                                    <span
                                        class="badge
                                        @if ($tbill->status == 'active') bg-success
                                        @elseif($tbill->status == 'matured') bg-info
                                        @elseif($tbill->status == 'liquidated' || $tbill->status == 'redeemed') bg-danger
                                        @else bg-warning text-dark @endif">
                                        {{ ucfirst($tbill->status ?? '-') }}
                                    </span>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-4"><strong>Future Value:</strong>
                                    {{ number_format($tbill->face_value, 2) }}</div>
                                <div class="col-md-4"><strong>Discounted Value:</strong>
                                    {{ number_format($tbill->purchase_price, 2) }}</div>
                                <div class="col-md-4"><strong>Discount Rate:</strong>
                                    {{ $tbill->discount_rate ?? $tbill->interest_rate }}%</div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-4"><strong>Duration:</strong> {{ $tbill->duration_days }} days</div>
                                <div class="col-md-4"><strong>Start Date:</strong>
                                    {{ $tbill->start_date ? \Carbon\Carbon::parse($tbill->start_date)->format('d/m/Y') : '-' }}
                                </div>
                                <div class="col-md-4"><strong>Maturity Date:</strong>
                                    {{ $tbill->maturity_date ? \Carbon\Carbon::parse($tbill->maturity_date)->format('d/m/Y') : '-' }}
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <strong>Description:</strong> {{ $tbill->description ?? '-' }}
                                </div>
                                <div class="col-md-4">
                                    <strong>Total Discount Accrued:</strong>
                                    <span class="text-success fw-bold">{{ number_format($totalAccrued, 2) }}</span>
                                </div>
                                <div class="col-md-4">
                                    @php
                                        $totalDiscount =
                                            ($tbill->face_value ?? $tbill->amount) -
                                            ($tbill->purchase_price ?? $tbill->amount);
                                    @endphp
                                    <strong>Total Discount (Face - Purchase):</strong>
                                    <span class="text-muted">{{ number_format($totalDiscount, 2) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Interest accruals table --}}
                    <div class="card shadow-sm border-0 rounded-3 mb-4">
                        <div class="card-header bg-light fw-bold">
                            Discount Amortization Details
                        </div>

                        <div class="card-body p-0">
                            @if ($details->isEmpty())
                                <div class="p-4 text-center text-muted">No discount amortization records found yet.</div>
                            @else
                                <table class="table table-hover table-striped mb-0 align-middle">
                                    <thead class="table-primary">
                                        <tr>
                                            <th>#</th>
                                            <th>Date</th>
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

                                                $date = $detail->accrual_date ?? ($detail->created_at ?? null);
                                                if ($date) {
                                                    try {
                                                        $date = \Carbon\Carbon::parse($date)->format('d/m/Y');
                                                    } catch (\Exception $e) {
                                                    }
                                                }
                                            @endphp
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>{{ $date ?? '-' }}</td>
                                                <td class="text-end">{{ number_format($amount, 2) }}</td>
                                                <td class="text-end fw-semibold">{{ number_format($running, 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot class="fw-bold bg-light">
                                        <tr>
                                            <td colspan="2" class="text-end">Total</td>
                                            <td class="text-end">{{ number_format($running, 2) }}</td>
                                            <td class="text-end">{{ number_format($running, 2) }}</td>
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
                                                    {{ $journal->debit_amount > 0 ? number_format($journal->debit_amount, 2) : '-' }}
                                                </td>
                                                <td class="text-end">
                                                    {{ $journal->credit_amount > 0 ? number_format($journal->credit_amount, 2) : '-' }}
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
    @if ($tbill->status === 'active')
        @php
            $daysElapsed = (int) \Carbon\Carbon::parse($tbill->start_date)->diffInDays(
                \Carbon\Carbon::parse(business_date($tbill->company_id) ?? now()->toDateString()),
                true,
            );
            $liqFaceValue = floatval($tbill->face_value ?? $tbill->amount);
            $liqPurchasePrice = floatval($tbill->purchase_price ?? $tbill->amount);
            $liqTotalDiscount = $liqFaceValue - $liqPurchasePrice;
        @endphp
        <div class="modal fade" id="liquidateTBillModal" tabindex="-1" role="dialog" aria-labelledby="liquidateTBillLabel"
            aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form action="{{ route('treasury_bills.liquidate', $tbill->id) }}" method="POST">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title" id="liquidateTBillLabel">Liquidate Treasury Bill</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <div class="alert alert-warning">
                                <strong>Warning:</strong> This action will terminate this T-Bill early and settle all
                                accrued discount. This cannot be undone.
                            </div>

                            <table class="table table-bordered">
                                <tr>
                                    <td><strong>Discounted Value</strong></td>
                                    <td class="text-end">{{ number_format($liqPurchasePrice, 2) }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Future Value</strong></td>
                                    <td class="text-end">{{ number_format($liqFaceValue, 2) }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Total Discount</strong></td>
                                    <td class="text-end">{{ number_format($liqTotalDiscount, 2) }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Days Elapsed</strong></td>
                                    <td class="text-end">{{ $daysElapsed }} of {{ $tbill->duration_days }} days</td>
                                </tr>
                                <tr>
                                    <td><strong>Accrued Discount (from EOD)</strong></td>
                                    <td class="text-end">{{ number_format($totalAccrued, 2) }}</td>
                                </tr>
                                <tr class="table-success">
                                    <td><strong>Amount to Settle</strong></td>
                                    <td class="text-end fw-bold">{{ number_format($liqPurchasePrice + $totalAccrued, 2) }}
                                    </td>
                                </tr>
                            </table>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-danger"
                                onclick="return confirm('Are you sure you want to liquidate this T-Bill?')">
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
