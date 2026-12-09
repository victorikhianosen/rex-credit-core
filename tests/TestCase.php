<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        // No test may reach a real provider (SLS, NIP, Paystack, CoralPay, bills,
        // QoreID, …): any request not matched by an Http::fake() throws.
        Http::preventStrayRequests();
    }
}
