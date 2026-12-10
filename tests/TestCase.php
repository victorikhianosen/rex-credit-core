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

        // There is no .env.testing, so tests otherwise inherit the real
        // BAAS_REX_PARENT_ACCOUNT from .env, making every loan require BaaS funding
        // even in tests that only create a loan as a fixture. Only a test that
        // explicitly wires up a FakeBaasGateway and sets this itself needs BaaS.
        config(['baas.parent_account' => null]);
    }
}
