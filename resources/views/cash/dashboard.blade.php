@extends('cash.app')

@section('title', 'Wallet Home')

@section('content')
<div class="text-center">
    <h4 class="mt-3">Welcome</h4>
    <h2>IFY NODI</h2>

    <div class="d-flex justify-content-around my-4">
        <a href="/pay"><div class="text-center">
            <i class="bi bi-qr-code" style="font-size: 24px;"></i>
            <p>Scan to Pay</p>
        </div>
        </a>
        <div class="text-center">
            <i class="bi bi-credit-card" style="font-size: 24px;"></i>
            <p>Tap to Pay</p>
        </div>
        <div class="text-center">
            <i class="bi bi-share" style="font-size: 24px;"></i>
            <p>Use Account No</p>
        </div>
    </div>

    <h1 class="mt-3">PAY</h1>
    <h5 class="mt-3">Your Balance: <span class="fw-bold">10,000</span></h5>

    <div class="card mx-auto my-3" style="width: 18rem;">
        <!-- <img src="{{ asset('images/card-image.jpg') }}" class="card-img-top" alt="GTBank Card"> -->
        <!-- <div class="card-body">
            <h5 class="card-title">GTBank</h5>
            <p class="card-text">09 / 25</p>
        </div> -->
    </div>
</div>
@endsection
