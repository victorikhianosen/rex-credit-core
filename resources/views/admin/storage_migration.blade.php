@extends('layouts.admin')

@section('page-title') S3 Storage Migration @endsection

@section('content')
<div class="container-fluid" style="max-width:700px;margin-top:30px;">

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="panel panel-default">
        <div class="panel-heading"><strong>Migrate Local Files → S3 (storage/ folder)</strong></div>
        <div class="panel-body">

            <table class="table table-bordered" style="margin-bottom:20px;">
                <tr><th>Total local files</th><td>{{ $total }}</td></tr>
                <tr><th>Already on S3</th><td>{{ $alreadyOnS3 }}</td></tr>
                <tr><th>Pending upload</th><td><strong>{{ $pending }}</strong></td></tr>
            </table>

            @if($pending === 0)
                <p class="text-success"><strong>All files are already on S3. Nothing to migrate.</strong></p>
            @else
                <p>This will upload <strong>{{ $pending }}</strong> file(s) from <code>storage/app/public/</code>
                   into the <code>storage/</code> folder of your S3 bucket.<br>
                   Files already on S3 are skipped — this operation is safe to repeat.</p>

                <form method="POST" action="{{ route('admin.storage.migrate') }}"
                      onsubmit="return confirm('Start S3 migration for {{ $pending }} file(s)?');">
                    @csrf
                    <button type="submit" class="btn btn-warning">
                        Migrate {{ $pending }} file(s) to S3
                    </button>
                </form>
            @endif

        </div>
    </div>

    <a href="/admin/index" class="btn btn-default">← Back to Admin</a>
</div>
@endsection
