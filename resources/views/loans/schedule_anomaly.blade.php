@extends('layouts.admin')

@section('page-title')
Schedule Anomaly Corrector
@endsection

@section('content')
<div class="content-wrapper">
    @include('partials.search_bar')

    <section class="content-header">
        <h1>Schedule Anomaly Corrector</h1>
    </section>

    <section class="content">

        @if(session('success'))
        <div class="alert alert-success alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            {{ session('success') }}
        </div>
        @endif

        @if($totalLoans === 0)
        <div class="box box-default">
            <div class="box-body text-center" style="padding: 40px;">
                <i class="fa fa-check-circle fa-3x text-green" style="margin-bottom:12px; display:block;"></i>
                <h4>No anomalies detected.</h4>
                <p class="text-muted">All loan schedules sum correctly to their loan amounts.</p>
            </div>
        </div>
        @else

        <div class="box box-warning">
            <div class="box-header with-border">
                <h3 class="box-title">
                    <i class="fa fa-exclamation-triangle"></i>
                    {{ $totalLoans }} loan(s) affected &mdash; {{ $totalSchedules }} schedule(s) will be zeroed
                </h3>
            </div>
            <div class="box-body">
                <p class="text-muted" style="margin-bottom:16px;">
                    The schedules listed below have <code>loan_amount</code>, <code>interest_repayment</code>,
                    and <code>due_amount</code> that will be set to <strong>0</strong>.
                    Review carefully before applying.
                </p>

                <form method="POST" action="{{ route('schedule-anomaly.persist') }}"
                      onsubmit="return confirm('Apply corrections to {{ $totalSchedules }} schedule(s) across {{ $totalLoans }} loan(s)? This cannot be undone.')">
                    @csrf

                    <table class="table table-bordered table-condensed table-hover" style="font-size:13px;">
                        <thead>
                            <tr style="background:#f9fafb;">
                                <th>Loan Account #</th>
                                <th>Borrower</th>
                                <th class="text-right">Loan Amount</th>
                                <th class="text-right">Schedule Sum</th>
                                <th class="text-right">Excess</th>
                                <th>Schedules to Zero</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($results as $row)
                            <tr>
                                <td>
                                    <a href="/loans/view_loan_details?loan_id={{ $row['loan_id'] }}" target="_blank">
                                        {{ $row['loan_account_number'] }}
                                    </a>
                                </td>
                                <td>{{ $row['borrower_name'] }}</td>
                                <td class="text-right">{{ number_format($row['loan_amount'], 2) }}</td>
                                <td class="text-right">{{ number_format($row['schedule_sum'], 2) }}</td>
                                <td class="text-right text-red">{{ number_format($row['excess'], 2) }}</td>
                                <td>
                                    @foreach($row['schedules_to_zero'] as $sch)
                                    <input type="hidden" name="schedule_ids[]" value="{{ $sch['id'] }}">
                                    <span class="label {{ $sch['status'] === 'completed' ? 'label-default' : 'label-warning' }}"
                                          style="margin-right:4px; margin-bottom:2px; display:inline-block;">
                                        {{ \Carbon\Carbon::parse($sch['repayment_date'])->format('d/m/Y') }}
                                        &nbsp;·&nbsp;{{ $sch['status'] }}
                                        &nbsp;·&nbsp;{{ number_format($sch['loan_amount'], 2) }}
                                    </span>
                                    @endforeach
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <div style="margin-top:16px;">
                        <button type="submit" class="btn btn-danger">
                            <i class="fa fa-wrench"></i> Apply Corrections
                        </button>
                        <span class="text-muted" style="margin-left:12px; font-size:12px;">
                            This will zero {{ $totalSchedules }} schedule row(s). The action cannot be undone.
                        </span>
                    </div>
                </form>
            </div>
        </div>

        @endif

    </section>
</div>
@endsection
