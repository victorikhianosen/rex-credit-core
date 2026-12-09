<?php

namespace Tests\Feature;

use App\Models\RewardPayout;
use App\Models\RewardProgram;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ViewErrorBag;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\TestCase;

/**
 * Operations' side of the signup/referral reward program: the settings screen
 * (amounts, budget, launch date, expense GL, open/close rules), the signup-bonus list
 * and the referred-customers list. Payouts themselves are made by rexmobileapp.
 */
class RewardProgramAdminTest extends TestCase
{
    use RefreshesTestDatabase;

    private const COMPANY_ID = 9_200_001;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware();
        // withoutMiddleware() also drops ShareErrorsFromSession, which the views rely on.
        view()->share('errors', new ViewErrorBag());

        $this->user = new User([
            'first_name' => 'Ola',
            'last_name'  => 'Ops',
            'email'      => 'ola-ops+'.uniqid().'@example.com',
            'company_id' => self::COMPANY_ID,
        ]);
        $this->user->password = bcrypt('secret');
        $this->user->save();
        $this->actingAs($this->user);

        // Finance's reward GLs (account_type_mains: 7 = Expense, 9 = Liability).
        $this->coa(self::COMPANY_ID, '50050074', 'App Download / Onboarding Incentive Expense', 7);
        $this->coa(self::COMPANY_ID, '20070034', 'App Download / Onboarding Incentive Payable', 9);
        $this->coa(self::COMPANY_ID, '50050073', 'Customer Referral Bonus Expense', 7);
        $this->coa(self::COMPANY_ID, '20070033', 'Customer Referral Bonus Payable', 9);
    }

    private function coa(int $companyId, string $code, string $name, int $group): int
    {
        return DB::table('chart_of_accounts')->insertGetId([
            'company_id'     => $companyId,
            'code'           => $code,
            'name'           => $name,
            'type'           => 9,
            'group'          => $group,
            'cash_flow_type' => 'operating',
        ]);
    }

    private function program(array $attrs = []): RewardProgram
    {
        $program = RewardProgram::current();
        // budget_* are guarded on the model (rexmobileapp owns them) — set them directly.
        DB::table('reward_programs')->where('id', $program->id)->update($attrs + ['updated_at' => now()]);

        return $program->refresh();
    }

    private function settings(array $overrides = []): array
    {
        return array_merge([
            'enabled'            => 1,
            'starts_at'          => '2026-11-01T00:00',
            'signup_amount'      => 250,
            'referral_amount'    => 250,
            'min_funding_amount' => 2000,
            'budget_total'       => 1000000,
            'ends_at'            => '2027-01-31T23:59',
            'signup_expense_gl_code'   => '50050074',
            'signup_payable_gl_code'   => '20070034',
            'referral_expense_gl_code' => '50050073',
            'referral_payable_gl_code' => '20070033',
        ], $overrides);
    }

    private function payout(int $qualifyingBorrowerId, string $type, array $attrs = []): RewardPayout
    {
        return RewardPayout::create(array_merge([
            'reward_program_id'      => RewardProgram::current()->id,
            'company_id'             => self::COMPANY_ID,
            'type'                   => $type,
            'recipient_borrower_id'  => $type === 'signup' ? $qualifyingBorrowerId : $qualifyingBorrowerId + 1000,
            'qualifying_borrower_id' => $qualifyingBorrowerId,
            'amount'                 => 250,
            'qualifying_amount'      => 2000,
            'ledger_reference'       => ($type === 'signup' ? 'RWD-SIGNUP-' : 'RWD-REF-').$qualifyingBorrowerId,
            'status'                 => 'pending',
        ], $attrs));
    }

    // ── Settings ─────────────────────────────────────────────────────────────

    public function test_settings_page_shows_budget_and_gl_pickers(): void
    {
        DB::table('companies')->insert(['id' => self::COMPANY_ID, 'company_name' => 'Rex Test Co', 'country' => 'NG', 'timezone' => 'Africa/Lagos', 'currency' => 'NGN', 'date_format' => 'd/m/Y', 'decimal_separator' => '.']);
        $this->program(['budget_total' => 1000000, 'budget_committed' => 250000, 'budget_paid' => 200000,
            'signup_expense_gl_code' => '50050074', 'referral_payable_gl_code' => '20070033']);
        $this->get(route('admin.referrals.settings'))
            ->assertOk()
            ->assertSee('1,000,000')
            ->assertSee('750,000')                       // remaining
            ->assertSee('<option value="20070033"', false)   // searchable GL pickers, one per account
            ->assertSee('<option value="50050074"', false)
            ->assertSee('Customer Referral Bonus Payable');
    }

    public function test_settings_page_shows_an_enabled_program_past_its_end_date_as_ended(): void
    {
        $this->program(['enabled' => true, 'status' => RewardProgram::STATUS_OPEN, 'starts_at' => now()->subMonth(),
            'ends_at' => now()->subDay()->setTime(23, 59)]);

        $this->get(route('admin.referrals.settings'))
            ->assertOk()
            ->assertSee('<h3>Ended</h3>', false)
            ->assertSee('Ended '.now()->subDay()->format('d M Y').' 23:59');
    }

    public function test_first_enable_saves_settings_and_opens_a_window(): void
    {
        $this->post(route('admin.referrals.settings.update'), $this->settings())
            ->assertRedirect(route('admin.referrals.settings'))
            ->assertSessionHas('success');

        $program = RewardProgram::current();
        $this->assertTrue($program->enabled);
        $this->assertSame('open', $program->status);
        $this->assertNotNull($program->opened_at);
        $this->assertSame('2026-11-01 00:00:00', $program->starts_at->toDateTimeString());
        $this->assertEquals(1000000, (float) $program->budget_total);
        $this->assertSame('2027-01-31 23:59:00', $program->ends_at->toDateTimeString());
        $this->assertSame('50050074', $program->signup_expense_gl_code);
        $this->assertSame('20070034', $program->signup_payable_gl_code);
        $this->assertSame('50050073', $program->referral_expense_gl_code);
        $this->assertSame('20070033', $program->referral_payable_gl_code);
    }

    public function test_editing_a_running_program_keeps_its_window(): void
    {
        $opened = now()->subDays(3)->startOfSecond();
        $this->program(['enabled' => true, 'status' => 'open', 'opened_at' => $opened, 'starts_at' => now()->subWeek(), 'budget_total' => 1000000]);

        $this->post(route('admin.referrals.settings.update'), $this->settings(['budget_total' => 2000000]))->assertSessionHas('success');

        $this->assertSame($opened->toDateTimeString(), RewardProgram::current()->opened_at->toDateTimeString());
    }

    public function test_raising_the_budget_of_a_closed_program_reopens_it_with_a_fresh_window(): void
    {
        $this->program(['enabled' => true, 'status' => 'closed', 'closed_at' => now()->subDay(), 'opened_at' => now()->subMonth(), 'starts_at' => now()->subMonth(), 'budget_total' => 1000000, 'budget_committed' => 1000000]);

        $this->post(route('admin.referrals.settings.update'), $this->settings(['budget_total' => 1500000]))->assertSessionHas('success');

        $program = RewardProgram::current();
        $this->assertSame('open', $program->status);
        $this->assertNull($program->closed_at);
        // Funding made while closed must not qualify: the window starts now.
        $this->assertTrue($program->opened_at->gt(now()->subMinute()));
    }

    public function test_switching_the_program_back_on_starts_a_fresh_window(): void
    {
        $this->program(['enabled' => false, 'status' => 'open', 'opened_at' => now()->subMonth(), 'starts_at' => now()->subMonth(), 'budget_total' => 1000000]);

        $this->post(route('admin.referrals.settings.update'), $this->settings())->assertSessionHas('success');

        $this->assertTrue(RewardProgram::current()->opened_at->gt(now()->subMinute()));
    }

    public function test_budget_cannot_go_below_what_is_already_committed(): void
    {
        $this->program(['budget_total' => 1000000, 'budget_committed' => 600000]);

        $this->post(route('admin.referrals.settings.update'), $this->settings(['budget_total' => 500000]))
            ->assertSessionHasErrors('budget_total');

        $this->assertEquals(1000000, (float) RewardProgram::current()->budget_total);
    }

    public function test_lowering_the_budget_to_what_is_committed_closes_the_program(): void
    {
        $this->program(['enabled' => true, 'status' => 'open', 'opened_at' => now()->subDay(), 'starts_at' => now()->subWeek(), 'budget_total' => 1000000, 'budget_committed' => 600100]);

        // ₦100 left is less than one ₦250 reward.
        $this->post(route('admin.referrals.settings.update'), $this->settings(['budget_total' => 600200]))->assertSessionHas('success');

        $program = RewardProgram::current();
        $this->assertSame('closed', $program->status);
        $this->assertNotNull($program->closed_at);
    }

    public function test_unknown_gl_code_is_refused(): void
    {
        $this->post(route('admin.referrals.settings.update'), $this->settings(['referral_expense_gl_code' => '99999999']))
            ->assertSessionHasErrors('referral_expense_gl_code');

        $this->assertFalse(RewardProgram::current()->enabled);
    }

    public function test_payable_must_be_a_liability_and_expense_an_expense_account(): void
    {
        // Swapped: an expense code in the payable slot and vice versa.
        $this->post(route('admin.referrals.settings.update'), $this->settings([
            'signup_payable_gl_code' => '50050074',
            'signup_expense_gl_code' => '20070034',
        ]))->assertSessionHasErrors(['signup_payable_gl_code', 'signup_expense_gl_code']);

        $this->assertFalse(RewardProgram::current()->enabled);
    }

    public function test_bonus_period_must_end_after_it_starts(): void
    {
        $this->post(route('admin.referrals.settings.update'), $this->settings(['ends_at' => '2026-10-01T00:00']))
            ->assertSessionHasErrors('ends_at');
    }

    public function test_bonus_period_cannot_end_in_the_past(): void
    {
        $this->post(route('admin.referrals.settings.update'), $this->settings([
            'starts_at' => now()->subDays(10)->format('Y-m-d\TH:i'),
            'ends_at'   => now()->subHour()->format('Y-m-d\TH:i'),
        ]))->assertSessionHasErrors('ends_at');
    }

    public function test_an_already_passed_end_date_can_be_resaved_unchanged(): void
    {
        $endsAt = now()->subHour()->startOfMinute();
        $this->program(['ends_at' => $endsAt]);

        $this->post(route('admin.referrals.settings.update'), $this->settings([
            'starts_at' => now()->subDays(10)->format('Y-m-d\TH:i'),
            'ends_at'   => $endsAt->format('Y-m-d\TH:i'),
        ]))->assertSessionDoesntHaveErrors('ends_at');
    }

    public function test_bonus_period_end_is_optional(): void
    {
        $this->post(route('admin.referrals.settings.update'), $this->settings(['ends_at' => null]))->assertSessionHas('success');

        $this->assertNull(RewardProgram::current()->ends_at);
    }

    public function test_enabling_requires_a_launch_date_and_all_reward_gls(): void
    {
        $this->post(route('admin.referrals.settings.update'), $this->settings(['starts_at' => null, 'signup_payable_gl_code' => null]))
            ->assertSessionHasErrors(['starts_at', 'signup_payable_gl_code']);

        $this->assertFalse(RewardProgram::current()->enabled);
    }

    public function test_settings_cannot_be_saved_without_all_reward_gls_even_when_disabled(): void
    {
        $this->post(route('admin.referrals.settings.update'), $this->settings(['enabled' => 0, 'referral_expense_gl_code' => null]))
            ->assertSessionHasErrors('referral_expense_gl_code');
    }

    public function test_a_saved_gl_missing_from_the_chart_of_accounts_shows_as_unselected(): void
    {
        $this->program(['signup_expense_gl_code' => '99999999']);

        $this->get(route('admin.referrals.settings'))
            ->assertOk()
            ->assertDontSee('99999999')
            ->assertDontSee('not found in the chart of accounts');
    }

    public function test_settings_never_touch_the_budget_counters(): void
    {
        $this->program(['budget_committed' => 500, 'budget_paid' => 250]);

        $this->post(route('admin.referrals.settings.update'), $this->settings(['budget_committed' => 0, 'budget_paid' => 0]))->assertSessionHas('success');

        $program = RewardProgram::current();
        $this->assertEquals(500, (float) $program->budget_committed);
        $this->assertEquals(250, (float) $program->budget_paid);
    }

    // ── Referred customers ───────────────────────────────────────────────────

    private function referredBorrower(string $first, ?int $referrerId, array $attrs = []): int
    {
        return DB::table('borrowers')->insertGetId($attrs + [
            'company_id'              => self::COMPANY_ID,
            'first_name'              => $first,
            'last_name'               => 'Test',
            'phone'                   => $phone = '080'.random_int(10000000, 99999999),
            'unique_number'           => $phone,
            'referred_by_borrower_id' => $referrerId,
            'referred_by_code'        => $referrerId ? 'ADA123' : null,
            'referred_at'             => $referrerId ? now() : null,
            'created_at'              => now(),
            'updated_at'              => now(),
        ]);
    }

    public function test_referred_page_lists_every_referred_customer_with_funding_and_reward_status(): void
    {
        $this->program(['starts_at' => now()->subDays(10), 'min_funding_amount' => 2000]);
        $ada = $this->referredBorrower('Ada', null);
        $paid = $this->referredBorrower('Bola', $ada);
        $partial = $this->referredBorrower('Chidi', $ada);
        $early = $this->referredBorrower('Dayo', $ada, ['created_at' => now()->subDays(30)]);
        $this->referredBorrower('Efe', null);   // not referred: never listed

        $this->payout($paid, 'signup', ['status' => 'successful', 'paid_at' => now()]);
        $this->payout($paid, 'referral', ['status' => 'successful', 'paid_at' => now(), 'recipient_borrower_id' => $ada]);

        $credit = ['borrower_id' => $partial, 'savings_id' => 1, 'status_id' => 'successful', 'transaction_date' => now()->toDateString(),
            'transaction_time' => now()->toTimeString(), 'transaction_type' => 'credit', 'transaction_description' => 'funding',
            'created_at' => now(), 'updated_at' => now()];
        DB::table('savings_transactions')->insert($credit + ['category' => 'inward_transfer', 'credit' => 1500, 'transaction_amount' => 1500, 'reference' => 'T1']);
        DB::table('savings_transactions')->insert($credit + ['category' => 'interest', 'credit' => 900, 'transaction_amount' => 900, 'reference' => 'T2']);

        $this->get(route('admin.referrals.referred'))
            ->assertOk()
            ->assertSee('Bola Test')
            ->assertSee('Chidi Test')
            ->assertSee('&#8358;1,500.00', false)       // interest is not funding
            ->assertSee('₦500.00 more to qualify')
            ->assertSee('Joined before the program started')
            ->assertDontSee('Efe Test');

        $this->get(route('admin.referrals.referred', ['status' => 'pending']))
            ->assertOk()
            ->assertSee('Chidi Test')
            ->assertDontSee('Bola Test')
            ->assertDontSee('Dayo Test');

        $this->get(route('admin.referrals.referred', ['status' => 'not_eligible']))
            ->assertOk()
            ->assertSee('Dayo Test')
            ->assertSee('Not Eligible')
            ->assertDontSee('Chidi Test');

        $this->get(route('admin.referrals.referred', ['status' => 'not_qualified']))
            ->assertRedirect(route('admin.referrals.referred', ['status' => 'pending']));
        $this->get(route('admin.referrals.referred', ['status' => 'not_rewarded']))
            ->assertRedirect(route('admin.referrals.referred', ['status' => 'not_eligible']));

        $this->get(route('admin.referrals.referred', ['status' => 'successful']))
            ->assertOk()
            ->assertSee('Bola Test')
            ->assertDontSee('Chidi Test');
    }

    // ── Signup bonuses ───────────────────────────────────────────────────────

    public function test_signups_page_lists_unreferred_customers_since_launch_with_their_signup_bonus(): void
    {
        $this->program(['starts_at' => now()->subDays(10), 'min_funding_amount' => 2000]);
        $ada = $this->referredBorrower('Ada', null, ['created_at' => now()->subDays(30)]);   // joined before launch
        $paid = $this->referredBorrower('Bola', null);
        $this->referredBorrower('Gbenga', $ada);                                              // referred: on the referred page
        $failed = $this->referredBorrower('Chidi', null);
        $this->referredBorrower('Dayo', null);
        $this->referredBorrower('Efe', null, ['created_at' => now()->subDays(30)]);         // joined before launch

        $this->payout($paid, 'signup', ['status' => 'successful', 'paid_at' => now()]);
        $this->payout($failed, 'signup', ['status' => 'failed', 'attempts' => 2, 'last_error' => 'ledger down']);

        $this->get(route('admin.referrals.signups'))
            ->assertOk()
            ->assertSee('Bola Test')
            ->assertDontSee('Gbenga Test')
            ->assertSee('Chidi Test')
            ->assertSee('ledger down')
            ->assertSee('Dayo Test')
            ->assertSee('₦2,000.00 more to qualify')
            ->assertDontSee('Efe Test')
            ->assertSee('<span class="badge">3</span>', false);   // All: every signup since launch

        $this->get(route('admin.referrals.signups', ['status' => 'successful']))
            ->assertOk()
            ->assertSee('Bola Test')
            ->assertDontSee('Chidi Test')
            ->assertDontSee('Dayo Test');

        $this->get(route('admin.referrals.signups', ['status' => 'pending']))
            ->assertOk()
            ->assertSee('Dayo Test')
            ->assertDontSee('Bola Test');

        $this->get('/admin/referrals/rewards')->assertRedirect('/admin/referrals/signups');
    }

    public function test_signups_page_lists_nobody_before_a_launch_date_is_set(): void
    {
        $this->program(['starts_at' => null]);
        $this->referredBorrower('Bola', null);

        $this->get(route('admin.referrals.signups'))
            ->assertOk()
            ->assertSee('no launch date yet')
            ->assertDontSee('Bola Test');
    }
}
