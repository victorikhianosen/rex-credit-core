@extends('layouts.admin')

@section('page-title')
{{ __('Add Terminal') }}
@endsection

@section('content')
<div class="content-wrapper">
    @include('partials.search_bar')
    <section class="content-header">
        <h1>Add Terminal</h1>
    </section>

    <section class="content">
        <div class="box box-info">
            <form method="POST" action="/terminals">
                @csrf
                @include('terminals._form', ['terminal' => null])
                <div class="box-footer">
                    <button type="submit" class="btn btn-primary">Save</button>
                    <a href="/terminals" class="btn btn-default">Cancel</a>
                </div>
            </form>
        </div>
    </section>
</div>
@endsection
