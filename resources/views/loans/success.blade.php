@extends('layouts.public-loan')

@section('title', 'Application Received')

@section('benefits')
    <span class="benefit-pill">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        Application Submitted
    </span>
@endsection

@section('page_title', 'Application Received')
@section('page_subtitle', 'Thank you for applying with Rex. Our team will review your application shortly.')

@section('content')
<div class="max-w-2xl mx-auto pt-8">
    <div class="section-card text-center py-12">
        <div class="w-20 h-20 bg-[#eef2fb] rounded-full flex items-center justify-center mx-auto mb-6">
            <svg class="w-10 h-10 text-[#5b89e5]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>
        <h2 class="text-2xl font-bold text-[#002766] mb-3">You're all set!</h2>
        <p class="text-gray-500 text-base max-w-sm mx-auto mb-2">
            Your
            @if($type === 'public-sector') Public Sector Loan
            @elseif($type === 'corporate') Corporate Loan
            @elseif($type === 'personal') Personal Loan
            @else Top-up / Renewal
            @endif
            application has been submitted successfully.
        </p>
        @if (session('loan_reference'))
            <div class="bg-[#f8faff] rounded-xl p-4 max-w-sm mx-auto mb-6">
                <p class="text-xs font-semibold text-[#5b89e5] uppercase tracking-wider mb-1">Your reference</p>
                <p class="text-xl font-bold text-[#002766] tracking-wide">{{ session('loan_reference') }}</p>
                <p class="text-xs text-gray-400 mt-1">Keep it. You can <a href="{{ url('/loans/track') }}" class="underline">check your status</a> with it and your email.</p>
            </div>
        @endif
        @if (session('new_customer'))
            <p class="text-gray-500 text-sm max-w-sm mx-auto mb-6">We have emailed you a <strong>temporary password</strong> and this reference. Log in to the <a href="{{ route('portal.login') }}" class="underline text-[#002766]">customer portal</a> to follow approval and repayments; you will choose your own password first.</p>
        @else
            <p class="text-gray-500 text-sm max-w-sm mx-auto mb-6">Follow approval and repayments in the <a href="{{ route('portal.login') }}" class="underline text-[#002766]">customer portal</a> with your existing password. Forgotten it? Use <em>Forgot password</em> there.</p>
        @endif
        <p class="text-gray-400 text-sm mb-8">Our team will contact you within <strong class="text-[#002766]">24–48 business hours</strong> to guide you through the next steps.</p>

        <div class="bg-[#f8faff] rounded-xl p-5 text-left mb-8">
            <p class="text-xs font-semibold text-[#5b89e5] uppercase tracking-wider mb-3">What happens next</p>
            <div class="space-y-3">
                <div class="flex items-start gap-3">
                    <div class="w-6 h-6 rounded-full bg-[#002766] text-white text-xs flex items-center justify-center flex-shrink-0 mt-0.5 font-bold">1</div>
                    <p class="text-sm text-gray-600">Our credit team reviews your application and documents</p>
                </div>
                <div class="flex items-start gap-3">
                    <div class="w-6 h-6 rounded-full bg-[#002766] text-white text-xs flex items-center justify-center flex-shrink-0 mt-0.5 font-bold">2</div>
                    <p class="text-sm text-gray-600">We contact you to confirm your details and offer</p>
                </div>
                <div class="flex items-start gap-3">
                    <div class="w-6 h-6 rounded-full bg-[#002766] text-white text-xs flex items-center justify-center flex-shrink-0 mt-0.5 font-bold">3</div>
                    <p class="text-sm text-gray-600">Upon approval, funds are disbursed to your account</p>
                </div>
            </div>
        </div>

        <div class="flex flex-col sm:flex-row gap-3 justify-center">
            <a href="{{ url('/') }}"
               class="inline-flex items-center justify-center gap-2 bg-[#002766] text-white px-6 py-3 rounded-xl font-semibold text-sm hover:bg-[#001a4d] transition-colors">
                Return to the website
            </a>
            <a href="{{ url('/loans/personal') }}"
               class="inline-flex items-center justify-center gap-2 border border-gray-200 text-gray-600 px-6 py-3 rounded-xl font-semibold text-sm hover:bg-gray-50 transition-colors">
                Submit another application
            </a>
        </div>
    </div>
</div>
@endsection
