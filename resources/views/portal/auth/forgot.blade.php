@extends('portal.layouts.guest')
@section('title', 'Forgot Passcode')

@section('content')
<h1 class="text-xl font-bold text-[#002766] mb-1">Forgot passcode, or first time here?</h1>
<p class="text-sm text-gray-500 mb-6">Already applied for a loan with us? Enter the email or phone number you used and we will send a code to the email address or phone number we have on your account, so you can set a passcode and follow your loans.</p>

<form method="POST" action="{{ route('portal.password.send') }}" class="space-y-4">
    @csrf
    <div>
        <label class="form-label" for="identifier">Email or phone number</label>
        <input class="form-input" id="identifier" name="identifier" value="{{ old('identifier') }}" required autofocus>
    </div>
    <button class="btn-primary w-full">Send code</button>
</form>
<p class="text-sm text-center text-gray-600 mt-6"><a href="{{ route('portal.login') }}" class="text-[#002766] font-semibold hover:underline">Back to log in</a></p>
@endsection
