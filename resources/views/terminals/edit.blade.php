@extends('layouts.admin')

@section('page-title')
{{ __('Edit Terminal') }}
@endsection

@section('content')
<div class="content-wrapper">
    @include('partials.search_bar')
    <section class="content-header">
        <h1>Edit Terminal</h1>
    </section>

    <section class="content">
        <div class="box box-info">
            <form method="POST" action="/terminals/{{ $terminal->id }}">
                @csrf
                @method('PUT')
                @include('terminals._form')
                <div class="box-footer">
                    <button type="submit" class="btn btn-primary">Update</button>
                    <a href="/terminals/{{ $terminal->id }}" class="btn btn-default">Cancel</a>
                </div>
            </form>
        </div>
    </section>
</div>
@endsection
