<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\TestCase;

class KycReviewIdentityVerificationOrderTest extends TestCase
{
    use RefreshesTestDatabase;

    private const COMPANY_ID = 9_600_005;

    protected function setUp(): void
    {
        parent::setUp();
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        $this->withoutMiddleware();
        view()->share('errors', new \Illuminate\Support\ViewErrorBag());

        $user = new User([
            'first_name' => 'Kyc', 'last_name' => 'Tester',
            'email' => 'kyc-order+' . uniqid() . '@example.com', 'company_id' => self::COMPANY_ID,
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

    public function test_verifications_load_newest_first_including_same_id_number_rows(): void
    {
        $borrowerId = DB::table('borrowers')->insertGetId([
            'first_name' => 'Kyc', 'last_name' => 'Borrower', 'unique_number' => 'KYC' . uniqid(),
            'company_id' => self::COMPANY_ID, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $row = fn (string $idNumber, ?int $borrower, $at) => [
            'company_id' => self::COMPANY_ID, 'borrower_id' => $borrower, 'type' => 'bvn',
            'id_number' => $idNumber, 'response_payload' => json_encode(['bvn' => ['firstname' => 'X']]),
            'created_at' => $at, 'updated_at' => $at,
        ];

        DB::table('identity_verifications')->insert([
            $row('11111111111', $borrowerId, now()->subDays(2)),
            $row('22222222222', $borrowerId, now()),
            $row('33333333333', null, now()->subDay()),
        ]);

        $view = $this->get('/borrowers/kyc-review?borrower_id=' . $borrowerId)->assertOk()->viewData('identityVerifications');

        $this->assertSame(['22222222222', '11111111111'], $view->pluck('id_number')->all());
    }

    public function test_index_migration_adds_id_number_index(): void
    {
        $this->assertNotEmpty(DB::select("SHOW INDEX FROM identity_verifications WHERE Key_name = 'identity_verifications_id_number_index'"));
    }
}
