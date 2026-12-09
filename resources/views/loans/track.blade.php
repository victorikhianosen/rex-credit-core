@extends('layouts.public-loan')

@section('title', 'Track your application')

@section('benefits')
    <span class="benefit-pill">No login needed</span>
@endsection

@section('page_title', 'Track your application')
@section('page_subtitle', 'Enter the reference we gave you and the email you applied with.')

@section('content')
<div class="max-w-md mx-auto pt-8">
    <div class="section-card">
        <form method="POST" action="{{ url('/loans/track') }}">
            @csrf
            <label class="form-label">Reference</label>
            <input type="text" name="reference" class="form-input" value="{{ old('reference') }}" placeholder="LA-261024-AB12CD" required>
            <label class="form-label mt-4">Email</label>
            <input type="email" name="email" class="form-input" value="{{ old('email') }}" required>
            @if ($errors->any()) <p class="text-red-600 text-sm mt-2">{{ $errors->first() }}</p> @endif
            <button type="submit" class="btn-primary mt-4">Check status</button>
        </form>

        @isset($notFound)
            @if ($notFound)
                <p class="text-sm text-red-600 mt-6">We could not find an application with that reference and email.</p>
            @else
                <div class="mt-6 rounded-xl bg-[#f8faff] p-4">
                    <p class="text-xs font-semibold text-[#5b89e5] uppercase tracking-wider">Status</p>
                    <p class="text-sm text-gray-700 mt-1">{{ $status }}</p>
                    <p class="text-xs text-gray-400 mt-2">Submitted {{ $application->created_at->format('j M Y') }}</p>
                </div>
            @endif
        @endisset
    </div>
</div>
@endsection
