<?php

namespace Tests\Feature;

use App\Models\Savings;
use App\Models\SavingsSubAccount;
use App\Models\Terminal;
use App\Services\AccountNumberMinterService;
use App\Services\SavingsSubAccounts\SavingsSubAccountAdminService;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\Support\Tenant;
use Tests\TestCase;

/**
 * Assigning a terminal to a merchant must leave it with a working savings
 * sub-account under that merchant's business parent savings.
 */
class EnsureSubAccountForTerminalTest extends TestCase
{
    use RefreshesTestDatabase;

    private int $nextNumber = 9976000001;

    protected function setUp(): void
    {
        parent::setUp();
        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        // The sequence table is not part of the test fixtures, so stand in for it.
        $minter = \Mockery::mock(AccountNumberMinterService::class);
        $minter->shouldReceive('peek')->andReturn((string) $this->nextNumber);
        $minter->shouldReceive('mint')->andReturnUsing(fn () => (string) $this->nextNumber++);
        $this->app->instance(AccountNumberMinterService::class, $minter);
    }

    protected function tearDown(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
        parent::tearDown();
    }

    private function service(): SavingsSubAccountAdminService
    {
        return app(SavingsSubAccountAdminService::class);
    }

    private function parentSavings(Tenant $t, int $businessId): Savings
    {
        $borrower = $t->borrower();
        $id = $t->savings($borrower, 'RexBiz', 0, ['account_type' => 'business', 'business_id' => $businessId]);

        return Savings::withoutGlobalScopes()->findOrFail($id);
    }

    private function terminal(Tenant $t, int $businessId): Terminal
    {
        $id = DB::table('terminals')->insertGetId([
            'company_id' => $t->companyId,
            'serial_no' => 'SN'.random_int(100000, 999999),
            'business_id' => $businessId,
            'status' => 'deployed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return Terminal::findOrFail($id);
    }

    public function test_mints_a_sub_account_under_the_business_parent(): void
    {
        $t = Tenant::create();
        $parent = $this->parentSavings($t, 501);
        $terminal = $this->terminal($t, 501);

        $account = $this->service()->ensureForTerminal($parent, $terminal, 'Acme — '.$terminal->serial_no);

        $this->assertSame($terminal->id, (int) $account->terminal_id);
        $this->assertSame($parent->id, (int) $account->parent_savings_id);
        $this->assertSame(501, (int) $account->business_id);
        $this->assertSame('active', $account->status);
    }

    public function test_is_idempotent_for_a_terminal_that_already_has_one(): void
    {
        $t = Tenant::create();
        $parent = $this->parentSavings($t, 502);
        $terminal = $this->terminal($t, 502);

        $first = $this->service()->ensureForTerminal($parent, $terminal, 'Acme');
        $second = $this->service()->ensureForTerminal($parent, $terminal, 'Acme');

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, SavingsSubAccount::where('terminal_id', $terminal->id)->count());
    }

    public function test_reuses_a_free_sub_account_of_the_same_business(): void
    {
        $t = Tenant::create();
        $parent = $this->parentSavings($t, 503);
        $free = $this->service()->createUnassignedSubAccount($parent, ['account_name' => 'Spare']);
        $terminal = $this->terminal($t, 503);

        $account = $this->service()->ensureForTerminal($parent, $terminal, 'Acme');

        $this->assertSame($free->id, $account->id);
        $this->assertSame($terminal->id, (int) $account->terminal_id);
    }

    public function test_reassignment_detaches_the_previous_business_sub_account(): void
    {
        $t = Tenant::create();
        $oldParent = $this->parentSavings($t, 504);
        $newParent = $this->parentSavings($t, 505);
        $terminal = $this->terminal($t, 504);

        $old = $this->service()->ensureForTerminal($oldParent, $terminal, 'Old');
        $terminal->business_id = 505;
        $terminal->save();

        $new = $this->service()->ensureForTerminal($newParent, $terminal, 'New');

        $this->assertNotSame($old->id, $new->id);
        $this->assertSame($newParent->id, (int) $new->parent_savings_id);
        $this->assertNull($old->refresh()->terminal_id);
    }
}
