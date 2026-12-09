@extends('layouts.email')

@section('title', 'Bulk Upload Completed')

@section('body')

<p>Hello {{ $details['user']->first_name ?? 'User' }},</p>

<p>
    Your bulk upload for <strong>{{ ucfirst($details['type']) }}</strong> has completed.
</p>

<ul>
    <li><strong>Total Uploaded:</strong> {{ $details['total_uploaded'] ?? 0 }}</li>
    <li><strong>Records Skipped:</strong> {{ $details['skipped_count'] ?? 0 }}</li>
</ul>

@if(!empty($details['result_path']))
<p>
    Some records were skipped during the upload process.<br>
    <a href="{{ url('/bulk-upload/result/' . basename($details['result_path'])) }}">
        Click here to view the skipped records.
    </a>
</p>
@endif

@if(!empty($details['report_url']))
<p>
    <a href="{{ $details['report_url'] }}">Download the full row-by-row report (CSV).</a>
</p>
@endif

@if(!empty($details['errors']))
<p><strong>Row-level issues ({{ count($details['errors']) }}):</strong></p>
<ul>
    @foreach(array_slice($details['errors'], 0, 25) as $error)
    <li>{{ $error }}</li>
    @endforeach
</ul>
@if(count($details['errors']) > 25)
<p><em>...and {{ count($details['errors']) - 25 }} more. See the application log for the full list.</em></p>
@endif
@endif

@if(!empty($details['skipped_items']))
<p><strong>Skipped rows ({{ count($details['skipped_items']) }}):</strong></p>
<ul>
    @foreach(array_slice($details['skipped_items'], 0, 25) as $skippedItem)
    <li>{{ $skippedItem }}</li>
    @endforeach
</ul>
@if(count($details['skipped_items']) > 25)
<p><em>...and {{ count($details['skipped_items']) - 25 }} more. See the application log for the full list.</em></p>
@endif
@endif


<div style="color: red;">
    <strong>Message:</strong> {{ $details['message'] ?? '' }}
</div>


@endsection