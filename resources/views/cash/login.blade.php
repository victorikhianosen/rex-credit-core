@extends('cash.layout')

@section('title', 'Login')

@section('content')
<div class="card p-4 shadow-lg" style="width: 350px;">
    <h2 class="text-center fw-bold">Login to your account</h2>
    <p class="text-center text-muted">Enter your details</p>

    <div class="text-center">
        <img src="{{ asset('images/login1.png') }}" alt="Login Illustration" class="img-fluid mb-3" style="max-width: 200px;">
    </div>

    <form action="" method="post">
        @csrf
        <div class="mb-3">
            <label class="form-label">E-mail or Phone no.</label>
            <input name="phone" type="text" class="form-control" placeholder="Your email or phone number" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Password</label> 
            <input name="pin" type="password" class="form-control" placeholder="Enter your password" required>
        </div>

        <div class="d-flex justify-content-between mb-3">
            <span></span>
            <a href="#" class="text-primary text-decoration-none">Forgot password?</a>
        </div>

        <button type="submit" class="btn btn-primary w-100">Next</button>
    </form>

    <p class="text-center mt-3">Don't have an account? <a href="/signup" class="fw-bold text-primary">Sign up</a></p>

    <p class="text-center text-muted mt-3 small">💬 Need help? Contact Support</p>
</div>
@endsection
