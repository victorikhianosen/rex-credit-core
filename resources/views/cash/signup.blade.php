@extends('cash.layout')

@section('title', 'OTP Verification')

@section('content')

@if(isset($phone))
<div class="card p-4 shadow-lg otp-card">
    <h2 class="text-center fw-bold">OTP Verification</h2>
    <p class="text-center text-muted">Enter the OTP {{$otp}} sent to your phone number {{$phone}}</p>

    <div class="alert alert-info d-flex align-items-center">
        <!-- <img src="{{ asset('images/mail-icon.png') }}" alt="Email Icon" class="me-2" width="30"> -->
        <span>We have sent a one-time OTP to your phone number</span>
    </div>

    <form action="/verify-otp" method="post">
        @csrf
        <div class="mb-3">
            <label class="form-label">Enter OTP</label>
            <input type="text" class="form-control text-center fs-4" name="otp" placeholder="Enter OTP" maxlength="6">
            <input type="hidden" value="{{base64_encode($phone)}}" name="jar" >
        </div>

        <button type="submit" class="btn btn-primary w-100">Next</button>
    </form>

    <p class="text-center mt-3 text-muted small">Resend OTP in <span id="timer">0:32</span></p>
</div>


<script>
    document.addEventListener("DOMContentLoaded", function () {
        let timerElement = document.getElementById("timer");
        let timeLeft = 32;

        function updateTimer() {
            let minutes = Math.floor(timeLeft / 60);
            let seconds = timeLeft % 60;
            timerElement.textContent = `${minutes}:${seconds < 10 ? '0' : ''}${seconds}`;
            if (timeLeft > 0) {
                timeLeft--;
                setTimeout(updateTimer, 1000);
            } else {
                timerElement.textContent = "Resend OTP";
                timerElement.style.color = "blue";
                timerElement.style.cursor = "pointer";
            }
        }
        updateTimer();
    });
</script>
@else
<div class="card p-4 shadow-lg otp-card">
    <h2 class="text-center fw-bold">Get Started </h2>
    <p class="text-center text-muted">Let's verify your phone number</p>


    <form action="" method="post">
        @csrf
        <div class="mb-3">
            <label class="form-label">Enter Phone</label>
            <input type="text" name="phone" class="form-control text-center fs-4" placeholder="Enter Phone Number" maxlength="11">
        </div>

        <button type="submit" class="btn btn-primary w-100">Send OTP</button>
    </form>

</div>


@endif

@endsection

