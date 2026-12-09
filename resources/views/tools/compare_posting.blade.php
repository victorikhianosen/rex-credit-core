@extends('layouts.admin')

@section('page-title')
{{ __('Compare Posting Files') }}
@endsection

@section('content')
<div class="content-wrapper">
    <section class="content-header">
        <h1>Compare Posting Files</h1>
    </section>

    <section class="content">
        @if (session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
        @endif

        <div class="box box-info">
            <div class="box-header with-border">
                <h3 class="box-title">Upload files</h3>
                <div class="pull-right">
                    <a class="btn btn-default btn-sm" href="{{ route('admin.compare-posting.list') }}">Saved comparisons</a>
                </div>
            </div>
            <div class="box-body">
                @if ($errors->any())
                <div class="alert alert-danger">
                    <strong>Validation errors:</strong>
                    <ul>
                        @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif

                @if (!empty($fileErrors))
                <div class="alert alert-warning">
                    <strong>File issues:</strong>
                    <ul>
                        @foreach ($fileErrors as $error)
                        <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif

                <form method="post" enctype="multipart/form-data" action="{{ route('admin.compare-posting') }}">
                    @csrf
                    <div class="row">
                        <div class="col-sm-6 form-group">
                            <label>File A (Excel/CSV)</label>
                            <input type="file" name="file_a" class="form-control" required>
                        </div>
                        <div class="col-sm-6 form-group">
                            <label>File B (Excel/CSV)</label>
                            <input type="file" name="file_b" class="form-control" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Loan Account Regex (optional)</label>
                        <input type="text" name="account_regex" class="form-control" value="{{ old('account_regex', $regex ?? '') }}" placeholder="\b\d{4,}\b">
                        <small class="text-muted">Default matches 4+ digits. Example: <code>\bLN-\d{6}\b</code></small>
                    </div>
                    <button type="submit" class="btn btn-primary">Compare</button>
                </form>
            </div>
        </div>

        @if (!empty($results))
        <div class="box box-success">
            <div class="box-header with-border">
                <h3 class="box-title">Summary</h3>
                <div class="pull-right">
                    <form method="post" action="{{ route('admin.compare-posting.save') }}" onsubmit="return promptSaveComparison();">
                        @csrf
                        <input type="hidden" name="tag" id="compare-save-tag">
                        <button type="submit" class="btn btn-success btn-sm">Save comparison</button>
                    </form>
                </div>
            </div>
            <div class="box-body">
                <div class="row">
                    <div class="col-sm-6">
                        <h4>File A: {{ $results['file_a_label'] }}</h4>
                        <ul>
                            <li>Rows: {{ $results['file_a']['totals']['rows'] }}</li>
                            <li>Accounts: {{ count($results['file_a']['map']) }}</li>
                            <li>Total Debit: {{ number_format($results['file_a']['totals']['debit'], 2) }}</li>
                            <li>Total Credit: {{ number_format($results['file_a']['totals']['credit'], 2) }}</li>
                            <li>Unmatched narrations: {{ count($results['file_a']['unmatched']) }}</li>
                        </ul>
                    </div>
                    <div class="col-sm-6">
                        <h4>File B: {{ $results['file_b_label'] }}</h4>
                        <ul>
                            <li>Rows: {{ $results['file_b']['totals']['rows'] }}</li>
                            <li>Accounts: {{ count($results['file_b']['map']) }}</li>
                            <li>Total Debit: {{ number_format($results['file_b']['totals']['debit'], 2) }}</li>
                            <li>Total Credit: {{ number_format($results['file_b']['totals']['credit'], 2) }}</li>
                            <li>Unmatched narrations: {{ count($results['file_b']['unmatched']) }}</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="box box-default">
            <div class="box-header with-border">
                <h3 class="box-title">Missing records</h3>
            </div>
            <div class="box-body">
                <h4>Missing in File A</h4>
                @if (empty($results['missing_in_a']))
                <p>No missing records in File A.</p>
                @else
                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>Account</th>
                                <th>Debit (File B)</th>
                                <th>Credit (File B)</th>
                                <th>Rows</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($results['missing_in_a'] as $row)
                            <tr>
                                <td>{{ $row['label'] ?? $row['account'] }}</td>
                                <td>{{ number_format($row['debit'], 2) }}</td>
                                <td>{{ number_format($row['credit'], 2) }}</td>
                                <td>{{ $row['rows'] }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif

                <h4>Missing in File B</h4>
                @if (empty($results['missing_in_b']))
                <p>No missing records in File B.</p>
                @else
                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>Account</th>
                                <th>Debit (File A)</th>
                                <th>Credit (File A)</th>
                                <th>Rows</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($results['missing_in_b'] as $row)
                            <tr>
                                <td>{{ $row['label'] ?? $row['account'] }}</td>
                                <td>{{ number_format($row['debit'], 2) }}</td>
                                <td>{{ number_format($row['credit'], 2) }}</td>
                                <td>{{ $row['rows'] }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
            </div>
        </div>

        @php
            // Sort helper: rows with abs(diff) > 2 float to the top, then descending by abs(diff)
            $sortDiffs = function (array $rows): array {
                usort($rows, function ($a, $b) {
                    $aOver = abs($a['diff']) > 2 ? 1 : 0;
                    $bOver = abs($b['diff']) > 2 ? 1 : 0;
                    if ($aOver !== $bOver) return $bOver - $aOver;
                    return abs($b['diff']) <=> abs($a['diff']);
                });
                return $rows;
            };
            $debitDiffs  = $sortDiffs($results['debit_diffs']  ?? []);
            $creditDiffs = $sortDiffs($results['credit_diffs'] ?? []);
        @endphp

        <div class="box box-default">
            <div class="box-header with-border">
                <h3 class="box-title">Debit differences</h3>
            </div>
            <div class="box-body">
                @if (empty($debitDiffs))
                <p>No debit differences found.</p>
                @else
                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>Account</th>
                                <th>Debit (File A)</th>
                                <th>Debit (File B)</th>
                                <th>Difference (A - B)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($debitDiffs as $row)
                            @php $highlighted = abs($row['diff']) > 2; @endphp
                            <tr @if($highlighted) style="background-color:#fcf8e3;font-weight:600;" @endif>
                                <td>{{ $row['label'] ?? $row['account'] }}</td>
                                <td>{{ number_format($row['file_a'], 2) }}</td>
                                <td>{{ number_format($row['file_b'], 2) }}</td>
                                <td @if($highlighted) style="color:#8a6d3b;" @endif>
                                    {{ number_format($row['diff'], 2) }}
                                    @if($highlighted) &nbsp;<i class="fa fa-exclamation-triangle"></i>@endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
            </div>
        </div>

        <div class="box box-default">
            <div class="box-header with-border">
                <h3 class="box-title">Credit differences</h3>
            </div>
            <div class="box-body">
                @if (empty($creditDiffs))
                <p>No credit differences found.</p>
                @else
                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>Account</th>
                                <th>Credit (File A)</th>
                                <th>Credit (File B)</th>
                                <th>Difference (A - B)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($creditDiffs as $row)
                            @php $highlighted = abs($row['diff']) > 2; @endphp
                            <tr @if($highlighted) style="background-color:#fcf8e3;font-weight:600;" @endif>
                                <td>{{ $row['label'] ?? $row['account'] }}</td>
                                <td>{{ number_format($row['file_a'], 2) }}</td>
                                <td>{{ number_format($row['file_b'], 2) }}</td>
                                <td @if($highlighted) style="color:#8a6d3b;" @endif>
                                    {{ number_format($row['diff'], 2) }}
                                    @if($highlighted) &nbsp;<i class="fa fa-exclamation-triangle"></i>@endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
            </div>
        </div>
        @endif
    </section>
</div>
@if (!empty($results))
<script>
function promptSaveComparison() {
    var tag = window.prompt('Enter a filename or tag for this comparison:');
    if (!tag) {
        return false;
    }
    var input = document.getElementById('compare-save-tag');
    if (input) {
        input.value = tag;
    }
    return true;
}
</script>
@endif
@endsection
