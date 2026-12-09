<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\TestCase;

/** BorrowerController::location_history — JSON feed behind the KYC-review location map. */
class KycLocationHistoryTest extends TestCase
{
    use RefreshesTestDatabase;

    private const COMPANY_ID = 9_600_002;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware();
        $user = new User([
            'first_name' => 'Loc',
            'last_name' => 'Tester',
            'email' => 'loc-tester+' . uniqid() . '@example.com',
            'company_id' => self::COMPANY_ID,
        ]);
        $user->password = bcrypt('secret');
        $user->save();
        $this->actingAs($user);
    }

    private function makeBorrower(int $companyId): int
    {
        return DB::table('borrowers')->insertGetId([
            'first_name' => 'Loc',
            'last_name' => 'Borrower',
            'unique_number' => 'LOCUID' . uniqid(),
            'company_id' => $companyId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function addPoint(int $borrowerId, string $at, float $lat, string $source = 'login'): void
    {
        DB::table('borrower_locations')->insert([
            'borrower_id' => $borrowerId,
            'latitude' => $lat,
            'longitude' => 3.3308121,
            'source' => $source,
            'recorded_at' => $at,
        ]);
    }

    public function test_returns_all_points_oldest_first(): void
    {
        $id = $this->makeBorrower(self::COMPANY_ID);
        $this->addPoint($id, '2026-10-02 10:00:00', 6.7);
        $this->addPoint($id, '2026-10-01 09:00:00', 6.6, 'transfer');

        $points = $this->getJson('/borrowers/kyc-review/location-history?borrower_id=' . $id)
            ->assertOk()->json('points');

        $this->assertCount(2, $points);
        $this->assertSame(6.6, $points[0]['lat']);
        $this->assertSame('Transfer', $points[0]['source']);
        $this->assertSame(6.7, $points[1]['lat']);
    }

    public function test_other_companys_borrower_is_not_found(): void
    {
        $id = $this->makeBorrower(self::COMPANY_ID + 1);
        $this->addPoint($id, '2026-10-01 09:00:00', 6.6);

        $this->getJson('/borrowers/kyc-review/location-history?borrower_id=' . $id)->assertNotFound();
    }
}
