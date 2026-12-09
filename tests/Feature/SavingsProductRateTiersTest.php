<?php

namespace Tests\Feature;

use App\Models\SavingsProduct;
use App\Models\User;
use App\Services\ProductRateResolver;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * The FD / target savings product screen saves interest-rate tiers into
 * configuration.tiers. FD no longer posts the flat rate, so saving it must
 * not wipe the stored value; other product types never touch tiers.
 */
class SavingsProductRateTiersTest extends TestCase
{
    use DatabaseTransactions;

    private const COMPANY_ID = 9_600_017;

    protected function setUp(): void
    {
        parent::setUp();
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        $this->withoutMiddleware();
        // withoutMiddleware() also drops ShareErrorsFromSession, which the admin layout reads.
        view()->share('errors', new ViewErrorBag);

        $user = new User([
            'first_name' => 'Rate', 'last_name' => 'Admin',
            'email' => 'rate-tier-admin+'.uniqid().'@example.com',
            'company_id' => self::COMPANY_ID,
        ]);
        $user->password = bcrypt('secret');
        $user->branch_id = 1;
        $user->save();
        $this->actingAs($user);
    }

    protected function tearDown(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
        parent::tearDown();
    }

    private function product(string $type, array $attributes = []): SavingsProduct
    {
        return SavingsProduct::withoutGlobalScopes()->create(array_merge([
            'company_id' => self::COMPANY_ID, 'branch_id' => 1,
            'product_name' => strtoupper($type).' '.uniqid(), 'account_type' => $type,
            'interest_rate_per_annum' => '18.00', 'withholding_tax_rate' => '10.00',
        ], $attributes));
    }

    private function save(SavingsProduct $product, array $fields): TestResponse
    {
        return $this->post('/savings/add_savings_product_post/'.$product->id, array_merge([
            'product_name' => $product->product_name,
            'account_type' => $product->account_type,
            'type' => $product->account_type,
            'withholding_tax_rate' => '10',
            'penalty_rate' => '0',
            'control_gl' => 1,
        ], $fields));
    }

    private function fresh(SavingsProduct $product): SavingsProduct
    {
        return SavingsProduct::withoutGlobalScopes()->findOrFail($product->id);
    }

    public function test_fd_tiers_are_saved_sorted_and_the_flat_rate_is_kept(): void
    {
        $fd = $this->product('fixed_deposit', ['configuration' => ['other' => 'kept']]);

        $this->save($fd, [
            'rate_tiers_present' => '1',
            'rate_tiers' => [
                ['min_days' => '360', 'rate' => '21'],
                ['min_days' => '30', 'rate' => '16.5'],
                ['min_days' => '', 'rate' => ''],
            ],
        ])->assertRedirect();

        $saved = $this->fresh($fd);
        $this->assertEquals([['min_days' => 30, 'rate' => 16.5], ['min_days' => 360, 'rate' => 21]], $saved->configuration['tiers']);
        $this->assertSame('kept', $saved->configuration['other']);
        $this->assertSame('18.00', (string) $saved->interest_rate_per_annum);
        $this->assertSame(21.0, ProductRateResolver::fixedDepositRate($saved, 720));
        $this->assertDatabaseHas('audit_logs', ['action' => 'savings_product_rate_tiers_updated', 'subject_id' => $fd->id]);

        // Saving the same tiers again is not a change — no second audit entry.
        $this->save($saved, [
            'rate_tiers_present' => '1',
            'rate_tiers' => [['min_days' => '30', 'rate' => '16.5'], ['min_days' => '360', 'rate' => '21']],
        ])->assertRedirect();
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'savings_product_rate_tiers_updated')->where('subject_id', $fd->id)->count());
    }

    public function test_clearing_tiers_returns_fd_to_the_code_fallback(): void
    {
        $fd = $this->product('fixed_deposit', ['configuration' => ['tiers' => [['min_days' => 30, 'rate' => 12]]]]);

        $this->save($fd, ['rate_tiers_present' => '1'])->assertRedirect();

        $saved = $this->fresh($fd);
        $this->assertArrayNotHasKey('tiers', $saved->configuration ?? []);
        $this->assertSame(22.0, ProductRateResolver::fixedDepositRate($saved, 720));
    }

    public function test_invalid_tiers_are_rejected_and_nothing_is_saved(): void
    {
        $fd = $this->product('fixed_deposit');

        $this->save($fd, [
            'rate_tiers_present' => '1',
            'rate_tiers' => [['min_days' => '90', 'rate' => '15'], ['min_days' => '90', 'rate' => '16']],
        ])->assertSessionHasErrors('rate_tiers.1.min_days');

        $this->save($fd, [
            'rate_tiers_present' => '1',
            'rate_tiers' => [['min_days' => '90', 'rate' => '150']],
        ])->assertSessionHasErrors('rate_tiers.0.rate');

        $this->assertNull($this->fresh($fd)->configuration);
    }

    public function test_ts_tiers_and_default_rate_are_both_saved(): void
    {
        $ts = $this->product('target_savings');

        $this->save($ts, [
            'interest_rate_per_annum' => '14',
            'rate_tiers_present' => '1',
            'rate_tiers' => [['min_days' => '180', 'rate' => '17']],
        ])->assertRedirect();

        $saved = $this->fresh($ts);
        $this->assertSame('14.00', (string) $saved->interest_rate_per_annum);
        $this->assertSame(14.0, ProductRateResolver::targetSavingsRate($saved, 90));
        $this->assertSame(17.0, ProductRateResolver::targetSavingsRate($saved, 360));
    }

    public function test_a_form_without_the_tiers_section_never_touches_tiers(): void
    {
        $ts = $this->product('target_savings', ['configuration' => ['tiers' => [['min_days' => 30, 'rate' => 15]]]]);

        $this->save($ts, ['interest_rate_per_annum' => '18'])->assertRedirect();

        $this->assertSame([['min_days' => 30, 'rate' => 15]], $this->fresh($ts)->configuration['tiers']);
    }

    public function test_fd_form_shows_tiers_and_hides_the_flat_rate(): void
    {
        $fd = $this->product('fixed_deposit', ['configuration' => ['tiers' => [['min_days' => 90, 'rate' => 17.25]]]]);

        $this->get('/savings/add_savings_product/'.$fd->id.'?p=fixed_deposit')
            ->assertOk()
            ->assertSee('Interest Rate Tiers')
            ->assertSee('name="rate_tiers[0][min_days]" value="90"', false)
            ->assertSee('value="17.25"', false)
            ->assertDontSee('name="interest_rate_per_annum"', false);
    }

    public function test_fd_form_without_tiers_explains_the_default_rates(): void
    {
        $fd = $this->product('fixed_deposit');

        $this->get('/savings/add_savings_product/'.$fd->id.'?p=fixed_deposit')
            ->assertOk()
            ->assertSee('270+ days 22%');
    }

    public function test_ts_form_shows_the_default_rate_and_tiers(): void
    {
        $ts = $this->product('target_savings');

        $this->get('/savings/add_savings_product/'.$ts->id.'?p=target_savings')
            ->assertOk()
            ->assertSee('Default Interest Rate Per Annum %')
            ->assertSee('name="interest_rate_per_annum"', false)
            ->assertSee('Interest Rate Tiers');
    }

    public function test_savings_form_is_unchanged(): void
    {
        $savings = $this->product('savings');

        $this->get('/savings/add_savings_product/'.$savings->id)
            ->assertOk()
            ->assertSee('name="interest_rate_per_annum"', false)
            ->assertDontSee('Interest Rate Tiers');
    }

    public function test_product_list_shows_fd_tiers_and_ts_default_rate(): void
    {
        $this->product('fixed_deposit', ['configuration' => ['tiers' => [['min_days' => 90, 'rate' => 17.25]]]]);
        $this->product('target_savings', ['interest_rate_per_annum' => '14.00', 'configuration' => ['tiers' => [['min_days' => 180, 'rate' => 16]]]]);

        $this->get('/admin/view_savings_products')
            ->assertOk()
            ->assertSee('90+ days: 17.25%')
            ->assertSee('180+ days 16%');
    }
}
