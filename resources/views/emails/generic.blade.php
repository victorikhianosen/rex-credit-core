@extends('layouts.email')

@section('title', $title ?? config('app.name'))

@section('body')
    <p>{!! $msg !!}</p>

    @include('emails.partials.info_box', ['rows' => $info_rows ?? []])

    @if (empty($info_rows))
        <p>If you have any questions or need assistance getting started, please don't hesitate to reach out.</p>
    @endif
@endsection
