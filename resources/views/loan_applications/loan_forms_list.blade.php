@extends('layouts.admin')

@section('page-title')
{{ __('Loan Application Forms') }}
@endsection

@section('content')
<div class="content-wrapper">
    @include('partials.search_bar')
    <section class="content-header">
        <h1>Loan Application Forms</h1>
        <p class="text-muted">Directory: {{ $directory }}</p>
    </section>

    <section class="content">
        <div class="box box-success">
            <div class="box-body">
                <table class="table table-bordered table-hover">
                    <thead>
                        <tr>
                            <th>File</th>
                            <th>Size</th>
                            <th>Last Modified</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($files as $file)
                            @php
                                $encoded = rtrim(strtr(base64_encode($file['path']), '+/', '-_'), '=');
                            @endphp
                            <tr>
                                <td>{{ $file['name'] }}</td>
                                <td>{{ number_format($file['size'] / 1024, 2) }} KB</td>
                                <td>{{ date('Y-m-d H:i:s', $file['modified']) }}</td>
                                <td>
                                    <a class="btn btn-xs btn-primary" href="/loan-forms/view/{{ $encoded }}" target="_blank">View</a>
                                    <a class="btn btn-xs btn-default" href="/loan-forms/download/{{ $encoded }}">Download</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted">No loan forms found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="mt-2">
                    {{ $files->links() }}
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
