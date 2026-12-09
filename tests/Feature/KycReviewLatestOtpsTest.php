<?php

namespace Tests\Feature;

use App\Models\Borrower;
use App\Models\User;
use App\Services\BorrowerOtpLookupService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\TestCase;

/**
 * BorrowerController::latest_otps — recoverable (base64) OTPs for a borrower, audit-logged.
 */
class KycReviewLatestOtpsTest extends TestCase
{
    use RefreshesTestDatabase;

    private const COMPANY_ID = 9_600_003;

    protected function setUp(): void
    {
        parent::setUp();
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        $this->withoutMiddleware();

        $user = new User([
            'first_name' => 'Otp', 'last_name' => 'Tester',
            'email' => 'otp-tester+' . uniqid() . '@example.com', 'company_id' => self::COMPANY_ID,
        ]);
        $user->password = bcrypt('secret');
        $user->save();
        $this->actingAs($user);
    }

    protected function tearDown(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
        parent::tearDown();
    }

    private function makeBorrower(array $extra = []): int
    {
        return DB::table('borrowers')->insertGetId($extra + [
            'first_name' => 'Otp', 'last_name' => 'Borrower',
            'unique_number' => 'OTPUID' . uniqid(),
            'email' => 'otp+' . uniqid() . '@example.com',
            'company_id' => self::COMPANY_ID,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_permission_is_seeded_and_route_is_gated(): void
    {
        $this->assertDatabaseHas('permissions', ['value' => 'borrowers_view_otp']);

        $route = Route::getRoutes()->match(\Illuminate\Http\Request::create('/borrowers/kyc-review/latest-otps', 'GET'));
        $this->assertContains('permission:borrowers_view_otp', $route->gatherMiddleware());
    }

    public function test_decode_handles_base64_plain_and_garbage(): void
    {
        $svc = new BorrowerOtpLookupService();

        $this->assertSame('123456', $svc->decode(base64_encode('123456')));
        $this->assertSame('123456', $svc->decode('123456'));
        $this->assertNull($svc->decode('$2y$10$notacode'));
        $this->assertNull($svc->decode(''));
        $this->assertNull($svc->decode(null));
    }

    public function test_returns_borrower_and_onboarding_otps_and_audits(): void
    {
        $email = 'onboard+' . uniqid() . '@example.com';
        $id = $this->makeBorrower([
            'email' => $email,
            'email_otp' => base64_encode('654321'),
            'email_otp_expires_at' => now()->addMinutes(3),
        ]);

        DB::table('pre_registration_otps')->insert([
            'company_id' => self::COMPANY_ID, 'email' => $email, 'channel' => 'email',
            'otp' => base64_encode('111222'), 'expires_at' => now()->subMinutes(30),
            'verified_at' => now()->subMinutes(32), 'borrower_id' => $id,
            'created_at' => now()->subHour(), 'updated_at' => now()->subHour(),
        ]);

        $json = $this->getJson('/borrowers/kyc-review/latest-otps?borrower_id=' . $id)
            ->assertOk()->json('otps');

        $bySource = collect($json)->keyBy('source');
        $this->assertSame('654321', $bySource['borrower_email_otp']['code']);
        $this->assertSame('active', $bySource['borrower_email_otp']['status']);
        $this->assertSame('111222', $bySource['pre_registration_otp']['code']);
        $this->assertSame('used', $bySource['pre_registration_otp']['status']);

        $this->assertDatabaseHas('audit_logs', ['action' => 'reveal_otp', 'subject_id' => $id]);
    }

    public function test_cleared_otp_is_not_listed_and_unknown_borrower_404s(): void
    {
        $id = $this->makeBorrower(['email_otp' => null]);

        $this->getJson('/borrowers/kyc-review/latest-otps?borrower_id=' . $id)
            ->assertOk()->assertJson(['otps' => []]);

        $this->getJson('/borrowers/kyc-review/latest-otps?borrower_id=999999999')->assertStatus(404);
    }

    public function test_expired_borrower_otp_is_flagged(): void
    {
        $id = $this->makeBorrower([
            'otp' => base64_encode('999000'),
            'otp_expires_at' => now()->subMinutes(10),
        ]);

        $otps = $this->getJson('/borrowers/kyc-review/latest-otps?borrower_id=' . $id)->json('otps');
        $this->assertSame('expired', $otps[0]['status']);
    }
}
