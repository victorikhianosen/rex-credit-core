@extends('layouts.admin')

@section('page-title')
    {{ __('Home Branch') }}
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
        <section class="content-header mb-4">
            <h1 class="fw-bold text-primary">
                Target Savings - {{ ucwords($fd->deposit_description) }}
            </h1>
        </section>

        <section class="content">
            <div class="box box-info">
                <div class="box-body">

                    <div class="card shadow-sm mb-4 border-0 rounded-3">
                        <div class="card-body" style="padding: 10px !important;">
                            <div class="clearfix mb-3">
                                <h4 class="text-dark pull-left">💰 Target Savings #{{ $fd->id }}</h4>
                                @if ($fd->status === 'active')
                                    <button type="button" class="btn btn-danger pull-right ml-2" data-toggle="modal"
                                        data-target="#liquidateTargetSavingsModal" style="margin-left: 10px;">
                                        <i class="fa fa-money"></i> Liquidate
                                    </button>
                                @endif
                                <button type="button" class="btn btn-primary pull-right" data-toggle="modal"
                                    data-target="#topupTargetSavingsModal">
                                    Top Up
                                </button>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <strong>Owner:</strong> {{ ucfirst($fd->owner) }}
                                    @if ($ownerName)
                                        — <span class="text-muted">{{ $ownerName }}</span>
                                    @endif
                                </div>
                                <div class="col-md-4"><strong>Principal:</strong> ₦{{ number_format($fd->amount, 2) }}</div>
                                <div class="col-md-4"><strong>Interest rate:</strong> {{ $fd->interest_rate }}%</div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-4"><strong>Start date:</strong>
                                    {{ $fd->start_date ? \Carbon\Carbon::parse($fd->start_date)->format('d/m/Y') : '-' }}
                                </div>
                                <div class="col-md-4"><strong>Maturity date:</strong>
                                    {{ $fd->maturity_date ? \Carbon\Carbon::parse($fd->maturity_date)->format('d/m/Y') : '-' }}
                                </div>
                                <div class="col-md-4"><strong>Duration:</strong>
                                    @if ($fd->duration_months)
                                        {{ $fd->duration_months }} month{{ $fd->duration_months > 1 ? 's' : '' }}
                                    @elseif ($fd->duration_days)
                                        {{ $fd->duration_days }} day{{ $fd->duration_days > 1 ? 's' : '' }}
                                    @else
                                        -
                                    @endif
                                </div>
                            </div>

                            <div class="row align-items-center">
                                <div class="col-md-4">
                                    <strong>Status:</strong>
                                    <span
                                        class="badge
                    @if ($fd->status == 'active') bg-success
                    @elseif($fd->status == 'closed') bg-secondary
                    @else bg-warning text-dark @endif">
                                        {{ ucfirst($fd->status ?? '-') }}
                                    </span>
                                </div>
                                <div class="col-md-8">
                                    <strong>Interest accrued (till date):</strong>
                                    <span class="text-success fw-bold">₦{{ number_format($totalAccrued, 2) }}</span>
                                    @if ($interestRecord)
                                        <small class="text-muted">(summary record id: {{ $interestRecord->id }})</small>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Plan settings & auto-save --}}
                    @php
                        $fmtDate = fn($d) => $d ? $d->format('d/m/Y') : '-';
                        $fmtDateTime = fn($d) => $d ? $d->format('d/m/Y H:i') : 'Never';
                    @endphp
                    <div class="card shadow-sm border-0 rounded-3"
                        style="padding: 10px !important; margin-top: 20px !important;">
                        <div class="card-header bg-light fw-bold">
                            🎯 Plan &amp; Auto-Save
                        </div>

                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-4"><strong>Product:</strong> {{ $fd->productLabel() }}</div>
                                <div class="col-md-4"><strong>Category:</strong>
                                    {{ $autoSave['category'] ? ucwords(str_replace('_', ' ', $autoSave['category'])) : '-' }}
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-4"><strong>Target amount:</strong>
                                    {{ $autoSave['target_amount'] !== null ? '₦' . number_format($autoSave['target_amount'], 2) : '-' }}
                                </div>
                                <div class="col-md-4"><strong>Saved so far:</strong> ₦{{ number_format($fd->amount, 2) }}
                                    @if ($autoSave['progress'] !== null)
                                        <span class="text-muted">({{ $autoSave['progress'] }}% of target)</span>
                                    @endif
                                </div>
                                <div class="col-md-4"><strong>Funding account:</strong>
                                    {{ $autoSave['funding_account'] ?? '-' }}
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-4"><strong>Penalty rate:</strong>
                                    {{ rtrim(rtrim(number_format($fd->terminationPenaltyRate(), 2), '0'), '.') }}%
                                </div>
                                <div class="col-md-4"><strong>WHT rate:</strong>
                                    {{ $fd->withholding_tax_rate !== null ? rtrim(rtrim(number_format($fd->withholding_tax_rate, 2), '0'), '.') . '%' : '-' }}
                                </div>
                                <div class="col-md-4"><strong>Created:</strong> {{ $fmtDateTime($fd->created_at) }}</div>
                            </div>

                            <hr>

                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <strong>Auto-save:</strong>
                                    @if ($autoSave['enabled'])
                                        <span class="badge bg-success">On</span>
                                    @else
                                        <span class="badge bg-secondary">Off</span>
                                    @endif
                                </div>
                                <div class="col-md-4"><strong>Frequency:</strong>
                                    {{ $autoSave['frequency'] ? ucfirst($autoSave['frequency']) : '-' }}
                                </div>
                                <div class="col-md-4"><strong>Amount per debit:</strong>
                                    {{ $autoSave['amount'] ? '₦' . number_format($autoSave['amount'], 2) : '-' }}
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-4"><strong>Auto-save start date:</strong> {{ $fmtDate($autoSave['start_date']) }}</div>
                                <div class="col-md-4"><strong>Last auto-save:</strong> {{ $fmtDateTime($autoSave['last_saved_at']) }}</div>
                                <div class="col-md-4"><strong>Next auto-save:</strong>
                                    {{ $autoSave['next_due'] ? $autoSave['next_due']->format('d/m/Y') : '-' }}
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-4"><strong>Last reminder sent:</strong> {{ $fmtDateTime($autoSave['last_reminder_at']) }}</div>
                                <div class="col-md-4"><strong>Consecutive failures:</strong>
                                    <span class="{{ $autoSave['failed_attempts'] > 0 ? 'text-danger fw-bold' : '' }}">
                                        {{ $autoSave['failed_attempts'] }} / {{ $autoSave['max_failed_attempts'] }}
                                    </span>
                                </div>
                            </div>

                            @if ($autoSave['enabled'] && ! $autoSave['configured'])
                                <div class="alert alert-warning mb-0">
                                    Auto-save is switched on but its settings are incomplete (amount, frequency or start
                                    date is missing), so the scheduler will skip this plan.
                                </div>
                            @elseif ($autoSave['configured'] && ! $autoSave['eligible'])
                                <div class="alert alert-info mb-0">
                                    Auto-save is on, but this plan is {{ $fd->status }}
                                    {{ $fd->status === 'active' ? 'and past its maturity date' : '' }}, so no further
                                    debits will run.
                                </div>
                            @elseif (! $autoSave['enabled'] && $autoSave['frequency'])
                                <div class="text-muted small">
                                    Auto-save was set up on this plan but is currently off — turned off by the customer,
                                    or automatically after {{ $autoSave['max_failed_attempts'] }} consecutive failed debits.
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Interest accruals table --}}
                    <div class="card shadow-sm border-0 rounded-3"
                        style="padding: 10px !important; margin-top: 20px !important;">
                        <div class="card-header bg-light fw-bold">
                            📊 Interest Accruals Details
                        </div>

                        <div class="card-body p-0">
                            @if ($details->isEmpty())
                                <div class="p-4 text-center text-muted">No interest accrual records found for this fixed
                                    deposit.</div>
                            @else
                                <table class="table table-hover table-striped mb-0 align-middle">
                                    <thead class="table-primary">
                                        <tr>
                                            <th>#</th>
                                            <th>Date</th>
                                            <th>Description</th>
                                            <th class="text-end">Amount</th>
                                            <th class="text-end">Cumulative</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @php $running = 0; @endphp
                                        @foreach ($details as $detail)
                                            @php
                                                $amount = isset($detail->daily_accrued_interest)
                                                    ? (float) $detail->daily_accrued_interest
                                                    : 0;
                                                $running += $amount;

                                                $date =
                                                    $detail->accrued_at ??
                                                    ($detail->accrual_date ??
                                                        ($detail->date ?? ($detail->created_at ?? null)));
                                                if ($date) {
                                                    try {
                                                        $date = \Carbon\Carbon::parse($date)->format('d/m/Y');
                                                    } catch (\Exception $e) {
                                                    }
                                                }
                                                $desc = $detail->description ?? ($detail->narration ?? '-');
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
                                            <td class="text-end">₦{{ number_format($details->sum('amount'), 2) }}</td>
                                            <td class="text-end">₦{{ number_format($running, 2) }}</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </section>

    </div>

    <!-- Liquidate Modal -->
    @if ($fd->status === 'active')
        <div class="modal fade" id="liquidateTargetSavingsModal" tabindex="-1" role="dialog"
            aria-labelledby="liquidateTargetSavingsLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form action="/target-savings/liquidate/{{ base64_encode($fd->id) }}" method="POST">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title" id="liquidateTargetSavingsLabel">Liquidate Target Savings</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <div class="alert alert-warning">
                                <strong>Warning:</strong> This action will terminate this target savings and return the
                                principal and accrued interest (minus any applicable penalties) to the customer's savings
                                account. This cannot be undone.
                            </div>

                            <table class="table table-bordered">
                                <tr>
                                    <td><strong>Principal</strong></td>
                                    <td class="text-end">₦{{ number_format($fd->amount, 2) }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Accrued Interest</strong></td>
                                    <td class="text-end">₦{{ number_format($totalAccrued, 2) }}</td>
                                </tr>
                                {{-- The rate liquidation actually charges: plans booked with a literal 0
                                     fall back to the default (see FixedDeposit::terminationPenaltyRate). --}}
                                @php $penaltyRate = $fd->terminationPenaltyRate(); @endphp
                                <tr>
                                    <td><strong>Penalty Rate</strong></td>
                                    <td class="text-end">{{ rtrim(rtrim(number_format($penaltyRate, 2), '0'), '.') }}%</td>
                                </tr>
                                <tr>
                                    <td><strong>Estimated Penalty</strong></td>
                                    <td class="text-end text-danger">
                                        ₦{{ number_format($totalAccrued * ($penaltyRate / 100), 2) }}</td>
                                </tr>
                                @if (($fd->withholding_tax_rate ?? 0) > 0)
                                    <tr>
                                        <td><strong>WHT Rate</strong></td>
                                        <td class="text-end">{{ $fd->withholding_tax_rate }}%</td>
                                    </tr>
                                @endif
                            </table>

                            {{-- @if (($fd->penalty_rate ?? 0) > 0)
                                <div class="form-check mt-3">
                                    <input class="form-check-input" type="checkbox" name="apply_penalty" value="1"
                                        id="applyPenaltyCheck" checked>
                                    <label class="form-check-label" for="applyPenaltyCheck">
                                        Apply pre-liquidation penalty ({{ $fd->penalty_rate }}%)
                                    </label>
                                </div>
                            @endif --}}
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-danger"
                                onclick="return confirm('Are you sure you want to liquidate this target savings?')">
                                Confirm Liquidation
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <!-- Top Up Modal -->
    <div class="modal fade" id="topupTargetSavingsModal" tabindex="-1" role="dialog"
        aria-labelledby="topupTargetSavingsLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="topupTargetSavingsLabel">Top Up Target Savings</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div id="topupAlert" class="alert d-none" role="alert"></div>
                    <div class="mb-3">
                        <label for="topupAmount" class="form-label">Top Up Amount</label>
                        <input type="text" class="form-control numeral" id="topupAmount" placeholder="Enter amount">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="topupSubmit">Submit</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script')
    <script src="/plugins/select2/select2.full.min.js"></script>
    <script>
        (function() {
            var submitBtn = document.getElementById('topupSubmit');
            var amountInput = document.getElementById('topupAmount');
            var alertBox = document.getElementById('topupAlert');

            if (!submitBtn) {
                return;
            }

            submitBtn.addEventListener('click', function() {
                var rawAmount = (amountInput.value || '').replace(/,/g, '').trim();
                var topupAmount = Number(rawAmount);

                alertBox.classList.add('d-none');
                alertBox.classList.remove('alert-success', 'alert-danger');

                if (!rawAmount || Number.isNaN(topupAmount) || topupAmount <= 0) {
                    alertBox.textContent = 'Please enter a valid amount.';
                    alertBox.classList.remove('d-none');
                    alertBox.classList.add('alert-danger');
                    return;
                }

                submitBtn.disabled = true;
                submitBtn.textContent = 'Processing...';

                fetch('/target-savings/topup/{{ base64_encode($fd->id) }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({
                            topup_amount: topupAmount
                        })
                    })
                    .then(function(response) {
                        return response.json().then(function(data) {
                            return {
                                ok: response.ok,
                                data: data
                            };
                        });
                    })
                    .then(function(result) {
                        if (!result.ok || !result.data || result.data.success === false) {
                            var message = (result.data && (result.data.message || result.data.error)) ||
                                'Top up failed.';
                            throw new Error(message);
                        }

                        alertBox.textContent = result.data.message || 'Top up successful.';
                        alertBox.classList.remove('d-none');
                        alertBox.classList.add('alert-success');

                        setTimeout(function() {
                            window.location.reload();
                        }, 800);
                    })
                    .catch(function(error) {
                        alertBox.textContent = error.message || 'Top up failed.';
                        alertBox.classList.remove('d-none');
                        alertBox.classList.add('alert-danger');
                    })
                    .finally(function() {
                        submitBtn.disabled = false;
                        submitBtn.textContent = 'Submit';
                    });
            });
        })();
    </script>
@endpush
