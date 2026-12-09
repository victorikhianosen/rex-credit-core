@extends('layouts.admin')

@section('page-title')
{{ __('Saved Comparisons') }}
@endsection

@section('content')
<div class="content-wrapper">
    <section class="content-header">
        <h1>Saved Comparisons</h1>
    </section>

    <section class="content">
        @if (session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
        @endif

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

        <div class="box box-info">
            <div class="box-header with-border">
                <h3 class="box-title">Comparisons</h3>
                <div class="pull-right">
                    <a class="btn btn-default btn-sm" href="{{ route('admin.compare-posting') }}">Back to compare</a>
                </div>
            </div>
            <div class="box-body">
                @if (empty($comparisons))
                <p>No saved comparisons yet.</p>
                @else
                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>Tag</th>
                                <th>Created At</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($comparisons as $comparison)
                            <tr>
                                <td>{{ $comparison['tag'] }}</td>
                                <td>{{ $comparison['created_at'] }}</td>
                                <td>
                                    <a class="btn btn-primary btn-xs" href="{{ route('admin.compare-posting.show', ['filename' => $comparison['filename']]) }}">View</a>
                                    @canDelete <form method="post" action="{{ route('admin.compare-posting.delete', ['filename' => $comparison['filename']]) }}" onsubmit="return confirm('Delete this saved comparison?');" style="display:inline;">
                                        @csrf
                                        <button type="submit" class="btn btn-danger btn-xs">Delete</button>
                                    </form> @endcanDelete
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
            </div>
        </div>
    </section>
</div>
@endsection
