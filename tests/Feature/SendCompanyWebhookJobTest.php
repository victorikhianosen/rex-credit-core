<?php

namespace Tests\Feature;

use App\Jobs\SendCompanyWebhookJob;
use Tests\Concerns\RefreshesTestDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SendCompanyWebhookJobTest extends TestCase
{
    use RefreshesTestDatabase;

    // -------------------------------------------------------------------------
    // Job handle: payload delivery
    // -------------------------------------------------------------------------

    /** @test */
    public function job_posts_correct_payload_to_webhook_url(): void
    {
        Http::fake([
            'https://tnation.example.com/webhook/rexbank' => Http::response(['ok' => true], 200),
        ]);

        $companyId = $this->insertCompany('https://tnation.example.com/webhook/rexbank');

        $payload = $this->sampleWebhookPayload();
        (new SendCompanyWebhookJob($companyId, $payload))->handle();

        Http::assertSent(function ($request) use ($payload) {
            return $request->url() === 'https://tnation.example.com/webhook/rexbank'
                && $request['event']            === $payload['event']
                && $request['sessionId']        === $payload['sessionId']
                && $request['paymentReference'] === $payload['paymentReference']
                && (float) $request['amount']   === (float) $payload['amount']
                && $request['status']           === 'SUCCESS';
        });
    }

    /** @test */
    public function job_skips_silently_when_company_has_no_webhook_url(): void
    {
        Http::fake();

        $companyId = $this->insertCompany(null);

        (new SendCompanyWebhookJob($companyId, $this->sampleWebhookPayload()))->handle();

        Http::assertNothingSent();
    }

    /** @test */
    public function job_skips_silently_for_unknown_company(): void
    {
        Http::fake();

        (new SendCompanyWebhookJob(999999, $this->sampleWebhookPayload()))->handle();

        Http::assertNothingSent();
    }

    /** @test */
    public function job_rethrows_on_connection_failure_so_queue_can_retry(): void
    {
        Http::fake([
            '*' => fn() => throw new \Illuminate\Http\Client\ConnectionException('connection refused'),
        ]);

        $companyId = $this->insertCompany('https://tnation.example.com/webhook/rexbank');

        $this->expectException(\Throwable::class);

        (new SendCompanyWebhookJob($companyId, $this->sampleWebhookPayload()))->handle();
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------
    //
    // NOTE: dispatch-path coverage (inbound /api/ft/dc -> SendCompanyWebhookJob)
    // moved to the rexmobileapp backend along with the API route itself.

    private function insertCompany(?string $webhookUrl): int
    {
        return DB::table('companies')->insertGetId([
            'company_name'                      => 'TestCo ' . uniqid(),
            'webhook_url'                       => $webhookUrl,
            'country'                           => 'NG',
            'timezone'                          => 'Africa/Lagos',
            'currency'                          => 'NGN',
            'currency_in_words'                 => 'Naira',
            'date_format'                       => 'Y-m-d',
            'decimal_separator'                 => '.',
            'thousand_separator'                => ',',
            'monthly_repayment_cycle'           => '30',
            'yearly_loans_repayment_cycle'      => '365',
            'days_in_month_interest_calculation'=> '30',
            'days_in_year_interest_calculation' => '365',
            'business_reg_number'               => 'RC' . uniqid(),
            'address'                           => '1 Test St',
            'city'                              => 'Lagos',
            'state'                             => 'Lagos',
            'zipcode'                           => '100001',
            'company_logo'                      => '',
            'created_at'                        => now(),
            'updated_at'                        => now(),
        ]);
    }


    private function sampleWebhookPayload(): array
    {
        return [
            'event'                  => 'inward_transfer',
            'sessionId'              => 'SESS123',
            'paymentReference'       => 'PAYREF456',
            'transactionId'          => 99,
            'amount'                 => 5000.00,
            'narration'              => 'Test payment',
            'beneficiaryAccountNo'   => '2001234567',
            'beneficiaryAccountName' => 'Test User',
            'originatorAccountNo'    => '0123456789',
            'originatorAccountName'  => 'TNation Sender',
            'balance'                => 5000.00,
            'status'                 => 'SUCCESS',
            'timestamp'              => now()->toDateTimeString(),
        ];
    }
}
