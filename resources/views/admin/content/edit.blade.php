@extends('layouts.admin')

@section('page-title')
{{ __('Edit Content') }}
@endsection

@section('content')
<div class="content-wrapper">
  @include('partials.search_bar')
  <section class="content-header">
    <h1>Edit Content: {{ $slug }}</h1>
  </section>

  <section class="content">
    <div class="box box-info">
      <div class="box-header with-border">
        <h3 class="box-title">Edit Content</h3>
      </div>

      <div class="box-body">
        @if(session('success'))
          <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
          <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        <form method="POST" action="/admin/content/{{ $slug }}" id="content-form">
          @csrf
          <div class="form-group">
            <label>HTML Content</label>
            <div id="content-editor">{!! $content !!}</div>
            <textarea name="content" id="content" style="display: none;">{{ $content }}</textarea>
          </div>
          <button type="submit" class="btn btn-primary">Save</button>
          <a href="/admin/content" class="btn btn-default">Back</a>
        </form>
      </div>
    </div>
  </section>
</div>
@endsection

@push('page-script')
<link href="https://cdn.jsdelivr.net/npm/quill@1.3.7/dist/quill.snow.css" rel="stylesheet">
<style>
  #content-editor { height: 400px; margin-bottom: 15px; background: #fff; }
</style>
@endpush

@push('script')
<script src="https://cdn.jsdelivr.net/npm/quill@1.3.7/dist/quill.min.js"></script>
<script>
  var contentQuill = new Quill('#content-editor', {
    theme: 'snow',
    modules: {
      toolbar: [
        [{ header: [1, 2, 3, false] }],
        ['bold', 'italic', 'underline', 'strike'],
        [{ list: 'ordered' }, { list: 'bullet' }],
        ['link', 'blockquote'],
        [{ align: [] }],
        ['clean']
      ]
    }
  });

  document.getElementById('content-form').addEventListener('submit', function () {
    document.getElementById('content').value = contentQuill.root.innerHTML;
  });
</script>
@endpush
