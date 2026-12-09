<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\TestCase;

class PreRegistrationOtpListTest extends TestCase
{
    use RefreshesTestDatabase;

    private const COMPANY_ID = 9_600_004;

    protected function setUp(): void
    {
        parent::setUp();
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        $this->withoutMiddleware();
        view()->share('errors', new \Illuminate\Support\ViewErrorBag());

        $user = new User([
            'first_name' => 'Otp', 'last_name' => 'Lister',
            'email' => 'otp-lister+' . uniqid() . '@example.com', 'company_id' => self::COMPANY_ID,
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

    private function makeOtp(array $extra = []): int
    {
        return DB::table('pre_registration_otps')->insertGetId($extra + [
            'company_id' => self::COMPANY_ID, 'email' => 'pre+' . uniqid() . '@example.com',
            'channel' => 'email', 'otp' => base64_encode('424242'),
            'expires_at' => now()->addMinutes(5), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_route_is_gated_by_borrowers_view_otp(): void
    {
        $route = Route::getRoutes()->match(\Illuminate\Http\Request::create('/admin/pre-registration-otps', 'GET'));
        $this->assertContains('permission:borrowers_view_otp', $route->gatherMiddleware());
    }

    public function test_list_shows_name_and_code_latest_first_company_scoped_and_audited(): void
    {
        $borrowerId = DB::table('borrowers')->insertGetId([
            'first_name' => 'Ada', 'last_name' => 'Lovelace', 'unique_number' => 'PRE' . uniqid(),
            'company_id' => self::COMPANY_ID, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->makeOtp(['borrower_id' => $borrowerId, 'email' => 'ada@example.com',
            'otp' => base64_encode('111111'), 'updated_at' => now()->subHour()]);
        $this->makeOtp(['first_name' => 'Grace', 'last_name' => 'Hopper', 'email' => 'grace@example.com',
            'otp' => base64_encode('222222')]);
        $this->makeOtp(['company_id' => self::COMPANY_ID + 1, 'email' => 'other@example.com',
            'otp' => base64_encode('333333')]);

        $this->get('/admin/pre-registration-otps')
            ->assertOk()
            ->assertSeeInOrder(['Grace Hopper', '222222', 'Ada Lovelace', '111111'])
            ->assertDontSee('333333');

        $this->get('/admin/pre-registration-otps?q=ada')
            ->assertOk()->assertSee('Ada Lovelace')->assertDontSee('Grace Hopper');

        $this->assertDatabaseHas('audit_logs', ['action' => 'view_otp_list']);
    }
}
