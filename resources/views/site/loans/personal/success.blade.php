@extends('site.loans.personal.layout')
@php $stepTitle = 'Application Submitted'; $step = 6; @endphp

@section('content')
<div class="text-center space-y-6 py-4">
    <div class="mx-auto w-16 h-16 rounded-full bg-emerald-500 flex items-center justify-center">
        <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
        </svg>
    </div>

    <div class="space-y-1.5">
        <h2 class="text-xl font-semibold text-rexNavy">Application Received!</h2>
        <p class="text-sm text-slate-500 leading-relaxed">We'll review your details and reach out via email with next steps.</p>
    </div>

    <div class="bg-[#eef4ff] rounded-xl p-5 text-left space-y-3 max-w-sm mx-auto">
        <p class="text-sm font-semibold text-rexNavy">Application Summary</p>
        <div class="flex justify-between text-sm">
            <span class="text-slate-500">Reference</span>
            <span class="font-semibold text-rexNavy">{{ $application['reference'] ?? '—' }}</span>
        </div>
        <div class="flex justify-between text-sm">
            <span class="text-slate-500">Loan Type</span>
            <span class="font-semibold text-rexNavy">{{ $application['loan_type'] ?? '—' }}</span>
        </div>
        <div class="flex justify-between text-sm">
            <span class="text-slate-500">Date</span>
            <span class="font-semibold text-rexNavy">{{ $application['submission_date'] ?? '—' }}</span>
        </div>
        <div class="flex justify-between text-sm">
            <span class="text-slate-500">Status</span>
            <span class="font-semibold text-rexBlue">Pending Review</span>
        </div>
    </div>

    <a href="{{ url('/rexcredit/personal') }}" class="inline-block px-8 py-3 rounded-xl text-sm font-semibold bg-rexNavy text-white hover:bg-blue-900 transition shadow">
        Done
    </a>
</div>
@endsection
