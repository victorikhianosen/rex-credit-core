@extends('layouts.preview')

@section('title', ucwords(str_replace('_', ' ', $reportType)) . ' Report Preview')


@section('actions')
{{-- Action buttons --}}
<button onclick="window.history.back()" class="btn btn-primary">
    <i class="fa fa-arrow-left"></i> Exit
</button>

<button onclick="window.print()" class="btn btn-primary">
    <i class="fa fa-print"></i> Print Preview
</button>

<form action="{{ route('reports.export') }}" method="POST" class="d-inline">
    @csrf
    <input type="hidden" name="report_type" value="{{ $reportType }}">
    @foreach ($columns as $col)
    <input type="hidden" name="show_columns[]" value="{{ $col }}">
    @endforeach
    <input type="hidden" name="submit" value="excel">
    <button type="submit" class="btn btn-success">
        <i class="fa fa-file-excel"></i> Excel
    </button>
</form>

<form action="{{ route('reports.export') }}" method="POST" class="d-inline">
    @csrf
    <input type="hidden" name="report_type" value="{{ $reportType }}">
    @foreach ($columns as $col)
    <input type="hidden" name="show_columns[]" value="{{ $col }}">
    @endforeach
    <input type="hidden" name="submit" value="csv">
    <button type="submit" class="btn btn-info">
        <i class="fa fa-file-csv"></i> CSV
    </button>
</form>

<form action="{{ route('reports.export') }}" method="POST" class="d-inline">
    @csrf
    <input type="hidden" name="report_type" value="{{ $reportType }}">
    @foreach ($columns as $col)
    <input type="hidden" name="show_columns[]" value="{{ $col }}">
    @endforeach
    <input type="hidden" name="submit" value="print">
    <button type="submit" class="btn btn-danger">
        <i class="fa fa-file-pdf"></i> PDF
    </button>
</form>
@endsection

@section('content')
<div class="table-responsive">
    <table class="table table-bordered table-striped table-sm">
        <thead class="table-dark">
            <tr>
                @foreach ($columns as $col)
                <th>{{ $columnLabels[$col] ?? $col }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
            <tr>
                @foreach ($columns as $col)
                <td>{{ $row[$col] ?? '' }}</td>
                @endforeach
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection