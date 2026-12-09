@extends('layouts.admin')

@section('page-title')
{{ __('Static Content') }}
@endsection

@section('content')
<div class="content-wrapper">
  @include('partials.search_bar')
  <section class="content-header">
    <h1>Static Content</h1>
  </section>

  <section class="content">
    <div class="box box-info">
      <div class="box-header with-border">
        <h3 class="box-title">Content Pages</h3>
      </div>

      <div class="box-body">
        @if(session('success'))
          <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
          <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        <form method="POST" action="/admin/content" class="form-inline" style="margin-bottom: 15px;">
          @csrf
          <div class="form-group">
            <label for="slug">New Slug</label>
            <input type="text" name="slug" id="slug" class="form-control" placeholder="legal, terms, privacy" required>
          </div>
          <button type="submit" class="btn btn-primary">Create</button>
        </form>

        <table class="table table-bordered table-striped">
          <thead>
            <tr>
              <th>Slug</th>
              <th>Updated</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            @forelse($items as $item)
              <tr>
                <td>{{ $item['slug'] }}</td>
                <td>{{ $item['updated_at'] }}</td>
                <td>
                  <a class="btn btn-xs btn-info" href="/admin/content/{{ $item['slug'] }}/edit">Edit</a>
                  <a class="btn btn-xs btn-default" href="/admin/content/{{ $item['slug'] }}/view" target="_blank">View</a>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="3">No content files found.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </section>
</div>
@endsection
