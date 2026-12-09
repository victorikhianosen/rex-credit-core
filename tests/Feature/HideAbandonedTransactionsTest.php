<?php

namespace Tests\Feature;

use App\Models\SavingsTransaction;
use App\Models\User;
use App\Scopes\CompanyScope;
use App\Scopes\HideAbandonedTransactionsScope;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Abandoned savings transactions (POS card attempts / invoices nobody paid) never
 * moved money and are hidden from every listing — Eloquent through
 * HideAbandonedTransactionsScope, raw listings through its exclude() helper.
 */
class HideAbandonedTransactionsTest extends TestCase
{
    use DatabaseTransactions;

    private int $companyId;

    private int $savingsId;

    private int $borrowerId;

    protected function setUp(): void
    {
        parent::setUp();

        $db = DB::connection()->getDatabaseName();
        if (! preg_match('/_(test|phpunit)$/', $db)) {
            $this->markTestSkipped("Refusing to run against non-test database '{$db}'.");
        }

        config(['auth.two_fa_enabled' => false]);

        $this->companyId = DB::table('companies')->insertGetId([
            'company_name' => 'Abandoned Test Co', 'country' => 'NG', 'timezone' => 'Africa/Lagos',
            'currency' => 'NGN', 'date_format' => 'Y-m-d', 'decimal_separator' => '.',
            'business_date' => now()->toDateString(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->borrowerId = DB::table('borrowers')->insertGetId([
            'first_name' => 'Pos', 'last_name' => 'Merchant', 'unique_number' => 'T'.Str::random(10),
            'company_id' => $this->companyId, 'branch_id' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->savingsId = DB::table('savings')->insertGetId([
            'borrower_id' => $this->borrowerId, 'savings_product_id' => 1, 'company_id' => $this->companyId, 'branch_id' => 1,
            'account_number' => (string) random_int(1000000000, 9999999999), 'available_balance' => 0, 'ledger_balance' => 0,
            'overdraft_balance' => 0, 'overdraft_fees' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_abandoned_rows_are_hidden_from_eloquent_and_the_transaction_monitor(): void
    {
        $abandoned = $this->transaction('abandoned', 'ABANDONED');
        $paid = $this->transaction('successful', 'card-purchase');

        $this->assertFalse(SavingsTransaction::withoutGlobalScopes([CompanyScope::class])->where('reference', $abandoned)->exists());
        $this->assertTrue(SavingsTransaction::withoutGlobalScopes([CompanyScope::class])->where('reference', $paid)->exists());
        $this->assertTrue(SavingsTransaction::withoutGlobalScope(HideAbandonedTransactionsScope::class)->withoutGlobalScopes([CompanyScope::class])->where('reference', $abandoned)->exists(), 'the row is kept, only hidden');

        $this->actingAs($this->staff(['transaction_monitor_view_all']));
        $this->get(route('admin.transaction_monitor.index', ['search' => '']))
            ->assertOk()
            ->assertSee($paid)
            ->assertDontSee($abandoned);
    }

    public function test_raw_listing_helper_excludes_abandoned_but_keeps_null_status(): void
    {
        $abandoned = $this->transaction('abandoned', 'ABANDONED');
        $legacy = $this->transaction(null, 'legacy row');

        $refs = HideAbandonedTransactionsScope::exclude(DB::table('savings_transactions')->where('savings_id', $this->savingsId))
            ->pluck('reference')->all();

        $this->assertNotContains($abandoned, $refs);
        $this->assertContains($legacy, $refs);
    }

    private function transaction(?string $status, string $description): string
    {
        $ref = 'ABN'.Str::upper(Str::random(12));
        DB::table('savings_transactions')->insert([
            'company_id' => $this->companyId, 'branch_id' => 1, 'borrower_id' => $this->borrowerId,
            'savings_id' => $this->savingsId, 'reference' => $ref, 'transaction_amount' => 1500,
            'transaction_type' => 'credit', 'transaction_description' => $description, 'credit' => 1500, 'debit' => 0,
            'status_id' => $status, 'category' => 'card_purchase', 'channel' => 'pos',
            'transaction_date' => now()->toDateString(), 'transaction_time' => now()->toTimeString(),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return $ref;
    }

    private function staff(array $permissions): User
    {
        $user = User::forceCreate([
            'first_name' => 'T', 'last_name' => 'U', 'password' => bcrypt('x'),
            'email' => uniqid('abn', true).'@example.com', 'company_id' => $this->companyId,
        ]);
        $roleId = DB::table('roles')->insertGetId([
            'role_name' => 'Abandoned Role '.$user->id, 'permissions' => '[]', 'company_id' => $this->companyId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('staffs')->insert([
            'user_id' => $user->id, 'company_id' => $this->companyId, 'branch_id' => 1, 'role_id' => $roleId,
            'email' => $user->email, 'first_name' => 'T', 'last_name' => 'U', 'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach ($permissions as $value) {
            $permId = DB::table('permissions')->where('value', $value)->value('id')
                ?: DB::table('permissions')->insertGetId(['name' => 'Test', 'description' => $value, 'value' => $value, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('role_permissions')->insert(['role_id' => $roleId, 'permission_id' => $permId]);
        }

        return $user->fresh();
    }
}
