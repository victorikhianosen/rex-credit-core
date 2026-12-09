@extends('layouts.admin')

@section('page-title', $exitRequest->productLabel() . ' Payout Approval #' . $exitRequest->id)

@section('content')
    <div class="content-wrapper">
        @include('partials.search_bar')

        <section class="content-header">
            <h1>
                {{ $exitRequest->isTargetSavings() ? 'RexSave' : 'RexVault' }}
                {{ ucfirst($exitRequest->request_type) }} Request #{{ $exitRequest->id }}
                <small>{{ $exitRequest->productLabel() }}</small>
            </h1>
        </section>

        <section class="content">
            <div class="box box-default">
                <div class="box-body">

                    @if (session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif
                    @if (session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif

                    @php
                        $cls = match ($exitRequest->status) {
                            'pending' => 'warning',
                            'approved' => 'success',
                            'rejected' => 'danger',
                            default => 'default',
                        };
                    @endphp

                    @php
                        $fd = $exitRequest->fixedDeposit;
                        $isTs = $exitRequest->isTargetSavings();
                        $targetAmount = $fd?->targetAmount();
                        $durationDays = $fd?->duration_days;
                        $durationMonths = $durationDays && $durationDays % 30 === 0 ? $durationDays / 30 : null;
                        // Rates are stored decimal:4, so trim the trailing zeros 20.0000 would show.
                        $rate = fn ($value) => rtrim(rtrim(number_format((float) $value, 2), '0'), '.') . '%';
                    @endphp

                    <div class="row">
                        <div class="col-md-6">
                            <h4>Customer</h4>
                            <table class="table table-condensed">
                                <tr>
                                    <th>Name</th>
                                    <td>{{ trim(($exitRequest->borrower->first_name ?? '') . ' ' . ($exitRequest->borrower->last_name ?? '')) ?: '—' }}</td>
                                </tr>
                                <tr>
                                    <th>Email</th>
                                    <td>{{ $exitRequest->borrower->email ?? '—' }}</td>
                                </tr>
                                <tr>
                                    <th>Phone</th>
                                    <td>{{ $exitRequest->borrower->phone ?? '—' }}</td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h4>{{ $exitRequest->productLabel() }}</h4>
                            <table class="table table-condensed">
                                <tr>
                                    <th>{{ $isTs ? 'Plan Name' : 'Deposit Name' }}</th>
                                    <td><strong>{{ $fd?->planName() ?? '—' }}</strong></td>
                                </tr>
                                <tr>
                                    <th>{{ $isTs ? 'Plan #' : 'FD #' }}</th>
                                    <td>{{ $fd->id ?? '—' }}</td>
                                </tr>
                                <tr>
                                    <th>Account No.</th>
                                    {{-- Target savings plans are never issued an fd_account_no, so they
                                         show the savings account the plan was opened from instead. --}}
                                    <td>{{ ($fd?->fd_account_no ?: $fd?->fundingAccountNumber()) ?? '—' }}</td>
                                </tr>
                                <tr>
                                    <th>Product</th>
                                    <td>{{ $exitRequest->productFullName() }}</td>
                                </tr>
                                @if ($isTs)
                                    <tr>
                                        <th>Targeted Amount</th>
                                        <td>{{ $targetAmount !== null ? '₦' . number_format($targetAmount, 2) : '—' }}</td>
                                    </tr>
                                @endif
                                <tr>
                                    <th>{{ $isTs ? 'Plan Status' : 'FD Status' }}</th>
                                    <td>{{ $fd->status ?? '—' }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <h4>Plan Terms</h4>
                            <table class="table table-condensed table-bordered">
                                <tr>
                                    <th>{{ $isTs ? 'Amount Saved' : 'Deposit Amount' }}</th>
                                    <td>{{ $fd ? '₦' . number_format($fd->amount, 2) : '—' }}</td>
                                </tr>
                                <tr>
                                    <th>Interest Rate</th>
                                    <td>{{ $fd ? $rate($fd->interest_rate) . ' p.a.' : '—' }}</td>
                                </tr>
                                <tr>
                                    <th>Duration</th>
                                    <td>
                                        @if ($durationDays)
                                            {{ $durationDays }} days{{ $durationMonths ? ' (' . $durationMonths . ' month' . ($durationMonths > 1 ? 's' : '') . ')' : '' }}
                                        @else
                                            —
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th>Start Date</th>
                                    <td>{{ $fd?->start_date?->format('M j, Y') ?? '—' }}</td>
                                </tr>
                                <tr>
                                    <th>Maturity Date</th>
                                    <td>{{ $fd?->maturity_date?->format('M j, Y') ?? '—' }}</td>
                                </tr>
                                <tr>
                                    <th>Accrued Interest to Date</th>
                                    <td>{{ $fd ? '₦' . number_format($fd->total_interest_accrued, 2) : '—' }}</td>
                                </tr>
                                <tr>
                                    <th>Penalty Rate</th>
                                    {{-- The rate termination actually charges: plans booked with a literal
                                         0 fall back to the default (see FixedDeposit::terminationPenaltyRate). --}}
                                    <td>{{ $fd ? $rate($fd->terminationPenaltyRate()) : '—' }}</td>
                                </tr>
                                <tr>
                                    <th>Withholding Tax Rate</th>
                                    <td>{{ $fd ? $rate($fd->withholding_tax_rate) : '—' }}</td>
                                </tr>
                            </table>
                        </div>

                        <div class="col-md-6">
                            <h4>Requested Breakdown</h4>
                            <table class="table table-condensed table-bordered">
                                <tr>
                                    <th>Request Type</th>
                                    <td>{{ ucfirst($exitRequest->request_type) }}</td>
                                </tr>
                                <tr>
                                    <th>Status</th>
                                    <td><span class="label label-{{ $cls }}">{{ ucfirst($exitRequest->status) }}</span></td>
                                </tr>
                                <tr>
                                    <th>Principal</th>
                                    <td>₦{{ number_format($exitRequest->principal_amount, 2) }}</td>
                                </tr>
                                <tr>
                                    <th>Accrued Interest</th>
                                    <td>₦{{ number_format($exitRequest->interest_amount, 2) }}</td>
                                </tr>
                                <tr>
                                    <th>Penalty</th>
                                    <td>₦{{ number_format($exitRequest->penalty_amount, 2) }}</td>
                                </tr>
                                <tr>
                                    <th>Withholding Tax</th>
                                    <td>₦{{ number_format($exitRequest->withholding_tax_amount, 2) }}</td>
                                </tr>
                                <tr>
                                    <th>Net Payout</th>
                                    <td><strong>₦{{ number_format($exitRequest->net_payout, 2) }}</strong></td>
                                </tr>
                                {{-- Where approval will credit the money: the account named on
                                     the request, else the account the plan was funded from. --}}
                                <tr>
                                    <th>Credit To</th>
                                    <td>{{ $exitRequest->savings_account_number ?? $fd?->fundingAccountNumber() ?? '—' }}</td>
                                </tr>
                                <tr>
                                    <th>Requested At</th>
                                    <td>{{ $exitRequest->requested_at?->format('M j, Y H:i') }}</td>
                                </tr>
                                @if ($exitRequest->status !== 'pending')
                                    <tr>
                                        <th>Reviewed By</th>
                                        <td>{{ $exitRequest->reviewer->name ?? '—' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Reviewed At</th>
                                        <td>{{ $exitRequest->reviewed_at?->format('M j, Y H:i') }}</td>
                                    </tr>
                                @endif
                                @if ($exitRequest->status === 'rejected')
                                    <tr>
                                        <th>Rejection Reason</th>
                                        <td>{{ $exitRequest->rejection_reason }}</td>
                                    </tr>
                                @endif
                            </table>
                        </div>
                    </div>

                    @if ($exitRequest->status === 'pending')
                        <div style="margin-top:20px;">
                            <form method="POST" action="{{ route('admin.operations.exit_requests.approve', $exitRequest->id) }}"
                                style="display:inline-block;"
                                onsubmit="return confirm('Approve this request? Principal and interest will be credited to the customer immediately.');">
                                @csrf
                                <button type="submit" class="btn btn-success">
                                    <i class="fa fa-check"></i> Approve
                                </button>
                            </form>

                            <button type="button" class="btn btn-danger" data-toggle="modal" data-target="#modal-reject">
                                <i class="fa fa-times"></i> Reject
                            </button>
                        </div>
                    @endif

                </div>
            </div>
        </section>
    </div>

    {{-- Reject Modal --}}
    <div class="modal fade" id="modal-reject" tabindex="-1">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('admin.operations.exit_requests.reject', $exitRequest->id) }}">
                @csrf
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title">Reject Request #{{ $exitRequest->id }}</h4>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Reason for rejection</label>
                            <textarea name="reason" class="form-control" rows="3" required maxlength="500"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Reject Request</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection
