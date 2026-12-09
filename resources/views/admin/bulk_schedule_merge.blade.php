@extends('layouts.admin')

@section('page-title')
    {{ __('Bulk Schedule Merge') }}
@endsection

@section('content')
<div class="content-wrapper">
    @include('partials.search_bar')

    <section class="content-header">
        <h1>Bulk Schedule Merge <small>Collapse pre-start schedules into the last installment</small></h1>
    </section>

    <section class="content">

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                {{ session('error') }}
            </div>
        @endif

        {{-- Job queued / running state --}}
        @if ($cacheKey && $jobResult === null)
            <div class="alert alert-info alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                <i class="fa fa-spinner fa-spin"></i>
                <strong>Processing in the background.</strong>
                Refresh this page to check for results.
                <a href="{{ route('admin.bulk-schedule-merge.show', ['key' => $cacheKey]) }}" class="btn btn-xs btn-default" style="margin-left:10px;">
                    <i class="fa fa-refresh"></i> Refresh
                </a>
            </div>
        @endif

        {{-- Job failed entirely (header error, file missing, etc.) --}}
        @if ($jobResult && ($jobResult['status'] ?? '') === 'failed')
            <div class="alert alert-danger alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                <strong>Merge failed:</strong> {{ $jobResult['message'] ?? 'Unknown error.' }}
            </div>
        @endif

        <div class="box box-info">
            <div class="box-header with-border">
                <h3 class="box-title">Upload CSV</h3>
            </div>
            <div class="box-body">

                <p>Upload a CSV with the following two columns. For each row, all schedules whose
                   <code>repayment_date</code> falls <strong>before</strong> the given
                   <code>repayment_start_date</code> will be merged (principal + interest) into the
                   <strong>last installment</strong> of that loan.</p>

                <table class="table table-bordered table-condensed" style="max-width:420px;margin-bottom:16px;">
                    <thead class="bg-light"><tr><th>Column</th><th>Format</th><th>Example</th></tr></thead>
                    <tbody>
                        <tr><td><code>loan_account_number</code></td><td>Text</td><td>LN-0001234</td></tr>
                        <tr><td><code>repayment_start_date</code></td><td>YYYY-MM-DD</td><td>2024-07-01</td></tr>
                    </tbody>
                </table>

                <form action="{{ route('admin.bulk-schedule-merge.process') }}" method="POST"
                      enctype="multipart/form-data" id="mergeForm">
                    @csrf
                    <div class="form-group">
                        <label>CSV File</label>
                        <input type="file" name="csv_file" accept=".csv,.txt" required>
                        @error('csv_file') <span class="text-danger">{{ $message }}</span> @enderror
                    </div>
                    <button type="submit" class="btn btn-primary submit-btn">
                        Process Merge
                    </button>
                    <a href="/admin/index" class="btn btn-default">Back</a>
                </form>

            </div>
        </div>

        {{-- Results table (job finished) --}}
        @if ($jobResult && ($jobResult['status'] ?? '') === 'done')
            @php
                $rows      = $jobResult['rows'] ?? [];
                $succeeded = collect($rows)->where('status', 'success')->count();
                $skipped   = collect($rows)->where('status', 'skipped')->count();
                $failed    = collect($rows)->where('status', 'error')->count();
            @endphp

            <div class="box box-default">
                <div class="box-header with-border">
                    <h3 class="box-title">Results</h3>
                    <div class="box-tools pull-right" style="font-size:13px;padding-top:4px;">
                        <span class="label label-success">{{ $succeeded }} merged</span>
                        <span class="label label-warning">{{ $skipped }} skipped</span>
                        <span class="label label-danger">{{ $failed }} failed</span>
                    </div>
                </div>
                <div class="box-body table-responsive" style="max-height:500px;overflow-y:auto;">
                    <table class="table table-hover table-bordered table-condensed" style="font-size:13px;">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Loan Account</th>
                                <th>Status</th>
                                <th>Detail</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $i => $row)
                                <tr class="{{ $row['status'] === 'success' ? 'success' : ($row['status'] === 'error' ? 'danger' : 'warning') }}">
                                    <td>{{ $i + 1 }}</td>
                                    <td>{{ $row['account'] }}</td>
                                    <td>
                                        @if ($row['status'] === 'success')
                                            <span class="label label-success">Merged</span>
                                        @elseif ($row['status'] === 'error')
                                            <span class="label label-danger">Error</span>
                                        @else
                                            <span class="label label-warning">Skipped</span>
                                        @endif
                                    </td>
                                    <td>{{ $row['reason'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <script>$("#pre_loader").hide();</script>
    </section>
</div>
@endsection

@push('script')
<script>
    $('#mergeForm').on('submit', function () {
        $('.submit-btn').prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Uploading...');
    });

    @if ($cacheKey && $jobResult === null)
    // Auto-refresh every 10 seconds while job is running
    setTimeout(function () {
        window.location.reload();
    }, 10000);
    @endif
</script>
@endpush
