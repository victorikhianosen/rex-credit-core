@extends('layouts.admin')

@section('page-title')
{{__('Home Branch')}}
@endsection


@push('page-script')
<link href="/s3_uploader/file-uploader/file-uploader-gallery.min.css" rel="stylesheet">
<script src="/s3_uploader/file-uploader/file-uploader.min.js"></script>
<link rel="stylesheet" type="text/css" href="/css/jquery.datepick_v2.css">
<script type="text/javascript" src="/include/js/jquery.plugin.js"></script>
<script type="text/javascript" src="/include/js/jquery.datepick.min.js"></script>
<script type="text/javascript" src="/include/js/jquery.numeric.js"></script>
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.css" />

<script type="text/javascript" src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.js"></script>
<script src="/include/js/cleave.min.js"></script>
@endpush

@section('content')

<style>
    .card-body, .card-header {
    padding: 20px;
}
</style>
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    @include('partials.search_bar')
    <!-- Content Header (Page header) -->
    <section class="content-header mb-4">
        <h1 class="fw-bold text-primary">
            Fixed Deposit - {{ ucwords($fd->deposit_description) }}
        </h1>
    </section>

    <section class="content">

        @if(session('success'))
            <div class="alert alert-success alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                {{ session('error') }}
            </div>
        @endif

        <div class="box box-info">
            <div class="box-body p-3">

                <div class="card shadow-sm mb-4 border-0 rounded-3">
                    <div class="card-body p-4">
                        <div class="d-flex flex-wrap align-items-start justify-content-between gap-3">
                            <div>
                                <div class="text-muted text-uppercase small">Fixed Deposit</div>
                                <h3 class="mb-1 text-dark">💰 #{{ $fd->id }}</h3>
                                <div class="text-muted">
                                    Owner: <strong>{{ ucfirst($fd->owner) }}</strong>
                                    @if($ownerName)
                                        —
                                        @if($ownerSavingsUrl ?? null)
                                            <a href="{{ $ownerSavingsUrl }}">{{ $ownerName }}</a>
                                        @else
                                            <span>{{ $ownerName }}</span>
                                        @endif
                                    @endif
                                </div>
                            </div>
                            <div class="text-end">
                                <div class="mb-2">
                                    <span class="badge
                    @if($fd->status == 'active') bg-success
                    @elseif($fd->status == 'closed') bg-secondary
                    @else bg-warning text-dark @endif">
                                        {{ ucfirst($fd->status ?? '-') }}
                                    </span>
                                </div>
                                <br>
                                <a href="{{ route('fixed_deposits.edit', $fd->id) }}" class="btn btn-default btn-sm mb-1">
                                    <i class="fa fa-pencil"></i> Edit Details
                                </a>
                                <br>
                                @if(!in_array($fd->status ?? '', ['matured', 'terminated']))
                                <button type="button" class="btn btn-danger btn-sm" data-toggle="modal" data-target="#liquidateModal">
                                    Liquidate Fixed Deposit
                                </button>
                                @else
                                <span class="badge bg-warning text-dark" style="font-size:13px;padding:6px 12px;">
                                    <i class="fa fa-lock"></i> {{ ucfirst($fd->status) }} — Cannot be Liquidated
                                </span>
                                @endif
                            </div>
                        </div>

                        <hr class="my-3">

                        <div class="row g-3">
                            <div class="col-md-4">
                                <div class="text-muted small">Principal</div>
                                <div class="fw-bold">₦{{ number_format($fd->amount, 2,".",",") }}</div>
                            </div>
                            <div class="col-md-4">
                                <div class="text-muted small">Interest Rate</div>
                                <div class="fw-bold">{{ $fd->interest_rate }}%</div>
                            </div>
                            <div class="col-md-4">
                                <div class="text-muted small">Interest Payment Type</div>
                                <div class="fw-bold text-success">{{ ucwords(str_replace('_'," ",$fd->interest_payment_type)) }}</div>
                            </div>
                            <div class="col-md-4">
                                <div class="text-muted small">Total Interest Payable</div>
                                <div class="fw-bold">₦{{ number_format($fd->total_interest_payable,2,".",",") }}</div>
                            </div>
                            <div class="col-md-4">
                                <div class="text-muted small">Total Interest Accrued</div>
                                <div class="fw-bold">₦{{ number_format($fd->total_interest_accrued,2,".",",") }}</div>
                            </div>
                            <div class="col-md-4">
                                <div class="text-muted small">Roll Over Option</div>
                                <div class="fw-bold">{{ ucwords(str_replace('_',' ',$fd->roll_over_option)) }}</div>
                            </div>
                            <div class="col-md-4">
                                <div class="text-muted small">Start Date</div>
                                <div class="fw-bold">{{ $fd->start_date ? \Carbon\Carbon::parse($fd->start_date)->format('d/m/Y') : '-' }}</div>
                            </div>
                            <div class="col-md-4">
                                <div class="text-muted small">Maturity Date</div>
                                <div class="fw-bold">{{ $fd->maturity_date ? \Carbon\Carbon::parse($fd->maturity_date)->format('d/m/Y') : '-' }}</div>
                            </div>
                            <div class="col-md-4">
                                <div class="text-muted small">Duration</div>
                                <div class="fw-bold">{{ $fd->duration_days ?? '-' }} Days</div>
                            </div>
                        </div>
                    </div>
                </div>



                {{-- Interest accruals table --}}
                <hr>
                <div class="card shadow-sm border-0 rounded-3">
                    <div class="card-header bg-light fw-bold d-flex align-items-center justify-content-between p-4">
                        <h3 class="mb-0">Interest Accruals Details</h3>
                        <span class="text-muted small">Daily breakdown</span>
                    </div>

                    <div class="card-body p-4 table-responsive">

                        @if(count($result['daily_breakdown']) > 0)
                        <!-- <h4>Total Accrued Interest Till Date: ₦{{ number_format($result['total_accrued'], 2) }}</h4>
                        <h4>Days Counted: {{ ($result['days_counted']) }}</h4>

                        <table class="table table-bordered mt-3">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Day #</th>
                                    <th>Interest for Day (₦)</th>
                                    <th>Cumulative Interest (₦)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($result['daily_breakdown'] as $row)
                                <tr>
                                    <td>{{ $row['date'] }}</td>
                                    <td>{{ $row['day_number'] }}</td>
                                    <td style="text-align: right;">{{ number_format($row['interest_for_day'], 2) }}</td>
                                    <td style="text-align: right;">{{ number_format($row['cumulative_interest'], 2) }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table> -->
                        @endif

                        @if($details->isNotEmpty())

                        <table class="table table-hover table-striped mb-0 align-middle">
                            <thead class="table-primary">
                                <tr>
                                    <th>#</th>
                                    <th>Date</th>
                                    <th>Day</th>
                                    <th class="text-end">Amount</th>
                                    <th class="text-end">Cumulative</th>
                                </tr>
                            </thead>
                            <tbody>

                                @php $running = 0; @endphp
                                @foreach($details as $k=>$detail)
                                <tr>
                                    <td>{{ $k+1 }}</td>
                                    <td>{{ $detail->accrual_date }}</td>
                                    <td>{{ $detail->no_of_days }}</td>
                                    <td class="text-end">₦{{ number_format($detail->daily_accrued_interest, 2, ".",",") }}</td>
                                    <td class="text-end fw-semibold">₦{{ number_format($detail->total_accrued_interest, 2, ".",",") }}</td>
                                </tr>
                                @endforeach
                            </tbody>

                        </table>

                        @else

                        <div class="p-4 text-center text-muted">No interest accrual records found for this fixed deposit.</div>

                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="modal fade" id="liquidateModal" tabindex="-1" role="dialog" aria-labelledby="liquidateModalLabel">
        <div class="modal-dialog" role="document">
            <div class="modal-content">

                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h4 class="modal-title" id="liquidateModalLabel">Liquidate Fixed Deposit</h4>
                </div>

                <form id="liquidateForm" method="GET">
                    <div class="modal-body">
                        <p>Select liquidation options:</p>

                        <div class="checkbox">
                            <label>
                                <input type="checkbox" id="disableWHT" name="disable_wht" value="0">
                                Apply Withholding Tax (WHT)
                            </label>
                        </div>

                        <div class="checkbox">
                            <label>
                                <input type="checkbox" id="preLiquidationCharge" name="pre_liquidation_charge" value="0">
                                Apply Pre-Liquidation Charge
                            </label>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Proceed to Liquidate</button>
                    </div>
                </form>
            </div>
        </div>
    </div>



    <script>
  document.getElementById('liquidateForm').addEventListener('submit', function (e) {
      e.preventDefault();

      var disableWHT = document.getElementById('disableWHT').checked ? 1 : 0;
      var preCharge = document.getElementById('preLiquidationCharge').checked ? 1 : 0;

      // Replace this with your actual deposit ID (e.g., from your page or data attribute)
      var depositId = "{{ $fd->id ?? '' }}";

      // Redirect to Laravel route with query parameters
      var url = `/liquidate-fixed-deposits/${depositId}?disable_wht=${disableWHT}&pre_liquidation_charge=${preCharge}`;

      window.location.href = url;
  });
</script>

</div>
@endsection

@push('script')
<script src="/plugins/select2/select2.full.min.js"></script>
@endpush
