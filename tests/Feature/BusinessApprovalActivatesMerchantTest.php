<?php

namespace Tests\Feature;

use App\Models\Borrower;
use App\Jobs\SendMailJob;
use App\Models\User;
use App\Services\BusinessAccountService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\TestCase;

/**
 * Rexcore is the sole approver of BRM-onboarded merchants, so a business
 * account decision has to carry over to the merchant's borrower record:
 *  - approving activates a pending BRM merchant and logs merchant.approved;
 *  - approving emails the merchant's BRM;
 *  - rejecting marks a pending BRM merchant rejected and logs merchant.rejected;
 *  - a deliberately restricted merchant is never re-activated by an approval;
 *  - a borrower who was not onboarded by a BRM is left untouched.
 */
class BusinessApprovalActivatesMerchantTest extends TestCase
{
    use RefreshesTestDatabase;

    private const COMPANY_ID = 9_100_002;

    protected function setUp(): void
    {
        parent::setUp();
        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        $this->withoutMiddleware();

        $user = new User([
            'first_name' => 'Ops',
            'last_name' => 'Reviewer',
            'email' => 'ops-reviewer+' . uniqid() . '@example.com',
            'company_id' => self::COMPANY_ID,
        ]);
        $user->password = bcrypt('secret');
        $user->save();
        $this->actingAs($user);

        // The checklist itself is covered elsewhere; here it always passes.
        $this->mock(BusinessAccountService::class)
            ->shouldReceive('validateChecklist')
            ->andReturn(['ok' => true, 'status' => 200, 'message' => 'Business checklist satisfied.']);
    }

    protected function tearDown(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
        parent::tearDown();
    }

    private function makeBorrower(string $status, ?int $parentId, ?string $role = 'merchant'): int
    {
        return DB::table('borrowers')->insertGetId([
            'first_name' => 'Ada',
            'last_name' => 'Merchant',
            'unique_number' => 'MRC-' . uniqid(),
            'company_id' => self::COMPANY_ID,
            'borrower_parent_id' => $parentId,
            'role' => $role,
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function makeBusiness(int $borrowerId): int
    {
        $businessId = DB::table('business_applications')->insertGetId([
            'borrower_id' => $borrowerId,
            'business_name' => 'Ada Stores',
            'status' => 'pending',
            'company_id' => self::COMPANY_ID,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Approval requires the business's own account number to exist.
        DB::table('savings')->insert([
            'borrower_id' => $borrowerId,
            'business_id' => $businessId,
            'savings_product_id' => 0,
            'account_type' => 'business',
            'account_number' => '90' . random_int(10_000_000, 99_999_999),
            'company_id' => self::COMPANY_ID,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $businessId;
    }

    private function borrowerStatus(int $borrowerId): string
    {
        return DB::table('borrowers')->where('id', $borrowerId)->value('status');
    }

    public function test_approving_activates_a_pending_brm_merchant(): void
    {
        $merchantId = $this->makeBorrower('pending', parentId: 77);
        $businessId = $this->makeBusiness($merchantId);

        $this->post('/businesses/approve_business/' . base64_encode($businessId))
            ->assertRedirect('/businesses');

        $this->assertSame('approved', DB::table('business_applications')->where('id', $businessId)->value('status'));
        $this->assertSame('active', $this->borrowerStatus($merchantId));

        $log = DB::table('audit_logs')
            ->where('action', 'merchant.approved')
            ->where('subject_type', Borrower::class)
            ->where('subject_id', $merchantId)
            ->first();

        $this->assertNotNull($log);
        $this->assertSame('Ops Reviewer', json_decode($log->meta, true)['approved_by_name']);
    }

    private function mailRecipients(SendMailJob $job): array
    {
        return (new \ReflectionProperty($job, 'toList'))->getValue($job);
    }

    public function test_approving_emails_the_merchants_brm(): void
    {
        Queue::fake();

        $brmId = DB::table('borrowers')->insertGetId([
            'first_name' => 'Bola',
            'last_name' => 'Brm',
            'email' => 'brm+' . uniqid() . '@example.com',
            'unique_number' => 'BRM-' . uniqid(),
            'company_id' => self::COMPANY_ID,
            'role' => 'brm',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $brmEmail = DB::table('borrowers')->where('id', $brmId)->value('email');

        $merchantId = $this->makeBorrower('pending', parentId: $brmId);
        $businessId = $this->makeBusiness($merchantId);

        $this->post('/businesses/approve_business/' . base64_encode($businessId))
            ->assertRedirect('/businesses');

        Queue::assertPushed(SendMailJob::class, fn (SendMailJob $job) => $this->mailRecipients($job) === [$brmEmail]);
    }

    public function test_rejecting_marks_a_pending_brm_merchant_rejected(): void
    {
        $merchantId = $this->makeBorrower('review', parentId: 77);
        $businessId = $this->makeBusiness($merchantId);

        $this->post('/businesses/reject_business/' . base64_encode($businessId), ['reason' => 'CAC document is unreadable'])
            ->assertRedirect('/businesses');

        $this->assertSame('rejected', DB::table('business_applications')->where('id', $businessId)->value('status'));
        $this->assertSame('rejected', $this->borrowerStatus($merchantId));
        $this->assertTrue(
            DB::table('audit_logs')->where('action', 'merchant.rejected')->where('subject_id', $merchantId)->exists()
        );
    }

    public function test_approval_does_not_lift_a_restriction(): void
    {
        $merchantId = $this->makeBorrower('pnd', parentId: 77);
        $businessId = $this->makeBusiness($merchantId);

        $this->post('/businesses/approve_business/' . base64_encode($businessId))
            ->assertRedirect('/businesses');

        $this->assertSame('pnd', $this->borrowerStatus($merchantId));
        $this->assertFalse(DB::table('audit_logs')->where('subject_id', $merchantId)->where('action', 'merchant.approved')->exists());
    }

    public function test_a_borrower_not_onboarded_by_a_brm_is_left_untouched(): void
    {
        $borrowerId = $this->makeBorrower('pending_otp', parentId: null, role: null);
        $businessId = $this->makeBusiness($borrowerId);

        $this->post('/businesses/approve_business/' . base64_encode($businessId))
            ->assertRedirect('/businesses');

        $this->assertSame('approved', DB::table('business_applications')->where('id', $businessId)->value('status'));
        $this->assertSame('pending_otp', $this->borrowerStatus($borrowerId));
    }
}
