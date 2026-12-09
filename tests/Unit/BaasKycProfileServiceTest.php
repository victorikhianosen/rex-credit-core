<?php

namespace Tests\Unit;

use App\Models\LogTrail;
use App\Services\ApiLoggerService;
use App\Services\BaasCore\BaasKycProfileService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BaasKycProfileServiceTest extends TestCase
{
    private function service(): BaasKycProfileService
    {
        // Stub the logger so the service never touches the log_trails table.
        $logger = new class extends ApiLoggerService
        {
            public function log($url, $payload = null, $response = null, string $type = 'GET', ?int $status = null, $userId = null, $Id = null): LogTrail
            {
                return new LogTrail;
            }
        };

        return new BaasKycProfileService($logger);
    }

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.baascore', [
            'base_url' => 'https://baascore-test.local/baas/api/v1',
            'x_client_id' => 'cid',
            'x_client_secret' => 'secret',
            'x_source_code' => 'APPBAWEB',
            'timeout' => 20,
            'kyc_pull_enabled' => true,
        ]);
    }

    public function test_it_normalizes_a_successful_kyc_profile(): void
    {
        Http::fake([
            '*/onboarding/v2/kyc-profile' => Http::response([
                'responseCode' => '00',
                'responseMessage' => 'Successful',
                'customers' => [[
                    'firstName' => 'Horphy', 'middleName' => 'A', 'lastName' => 'Tester',
                    'email' => 'HORPHY1@gmail.com', 'mobileNo' => '2348031234567', 'gender' => 'M',
                    'dob' => '12-05-1990', 'bvn' => '22158055532',
                    'identityType' => 'NIN', 'identityNo' => '11122233344',
                    'residentialAddress' => '1 Old Road', 'updatedAddress' => '2 New Road, Ikeja',
                    'state' => 'Lagos', 'lga' => 'Ikeja', 'city' => 'Ikeja', 'country' => 'Nigeria',
                    'profilePictureUrl' => 'https://s3.local/photo.jpg?sig=abc',
                    'nextOfKin' => [
                        'firstName' => 'Kin', 'lastName' => 'Person', 'relationship' => 'Sibling',
                        'mobile' => '08039998888', 'email' => 'kin@example.com',
                        'homeAddress' => '3 Kin Street', 'dob' => '1988-01-01',
                    ],
                    'documents' => [
                        ['documentType' => 'UTILITY_BILL', 'documentPath' => 'https://s3.local/bill.pdf?sig=x', 'verifiedStatus' => 'VERIFIED'],
                        ['documentType' => 'SELFIE', 'documentPath' => ''],
                    ],
                    'business' => null,
                ]],
            ], 200),
        ]);

        $result = $this->service()->fetchByEmail('horphy1@gmail.com');
        $c = $result['customer'];

        $this->assertTrue($result['ok']);
        $this->assertSame('Horphy', $c['first_name']);
        $this->assertSame('Tester', $c['last_name']);
        $this->assertSame('Male', $c['gender']);
        $this->assertSame('08031234567', $c['phone']);          // 234... -> local
        $this->assertSame('1990-05-12', $c['dob']);             // d-m-Y -> Y-m-d
        $this->assertSame('2 New Road, Ikeja', $c['address']);  // updatedAddress wins
        $this->assertSame('22158055532', $c['bvn']);
        $this->assertSame('11122233344', $c['nin']);            // falls back to identityNo when identityType=NIN
        $this->assertSame('Lagos', $c['state']);
        $this->assertSame('Ikeja', $c['lga']);
        $this->assertSame('08039998888', $c['next_of_kin']['phone']);
        $this->assertSame('Sibling', $c['next_of_kin']['relationship']);
        $this->assertSame('1988-01-01', $c['next_of_kin']['dob']);
        $this->assertCount(1, $c['documents']);                 // blank documentPath dropped
        $this->assertSame('UTILITY_BILL', $c['documents'][0]['type']);
    }

    public function test_it_sends_the_lowercased_email_and_client_headers(): void
    {
        Http::fake(['*' => Http::response(['responseCode' => '00', 'customers' => [['firstName' => 'X']]], 200)]);

        $this->service()->fetchByEmail('  MixedCase@Example.COM ');

        Http::assertSent(function ($request) {
            return $request->url() === 'https://baascore-test.local/baas/api/v1/onboarding/v2/kyc-profile'
                && $request['email'] === 'mixedcase@example.com'
                && $request->hasHeader('x-client-id', 'cid')
                && $request->hasHeader('x-source-code', 'APPBAWEB');
        });
    }

    public function test_non_00_response_code_is_a_failure(): void
    {
        Http::fake(['*' => Http::response(['responseCode' => '99', 'responseMessage' => 'Customer not found'], 200)]);

        $result = $this->service()->fetchByEmail('missing@example.com');

        $this->assertFalse($result['ok']);
        $this->assertNull($result['customer']);
        $this->assertSame('Customer not found', $result['message']);
    }

    public function test_empty_customers_array_is_a_failure(): void
    {
        Http::fake(['*' => Http::response(['responseCode' => '00', 'customers' => []], 200)]);

        $result = $this->service()->fetchByEmail('nobody@example.com');

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('No BaaScore customer', $result['message']);
    }

    public function test_http_error_is_a_failure(): void
    {
        Http::fake(['*' => Http::response(['responseMessage' => 'Bad gateway'], 502)]);

        $result = $this->service()->fetchByEmail('horphy1@gmail.com');

        $this->assertFalse($result['ok']);
    }

    public function test_connection_exception_is_caught(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));

        $result = $this->service()->fetchByEmail('horphy1@gmail.com');

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('Could not reach BaaScore', $result['message']);
    }

    public function test_disabled_flag_short_circuits(): void
    {
        config()->set('services.baascore.kyc_pull_enabled', false);
        Http::fake();

        $result = $this->service()->fetchByEmail('horphy1@gmail.com');

        $this->assertFalse($result['ok']);
        $this->assertSame('BaaScore KYC pull is disabled.', $result['message']);
        Http::assertNothingSent();
    }
}
