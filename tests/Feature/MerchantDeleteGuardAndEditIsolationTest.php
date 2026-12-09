<?php

namespace Tests\Feature;

use App\Models\Borrower;
use App\Models\BusinessApplication;
use App\Models\Savings;
use App\Models\Terminal;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\TestCase;

/**
 * Deleting a business, borrower or savings account is refused while records are
 * still tied to it, and editing one business never touches another business or
 * borrower. Both leave the audit trail accurate.
 */
class MerchantDeleteGuardAndEditIsolationTest extends TestCase
{
    use RefreshesTestDatabase;

    private const COMPANY_ID = 9_100_004;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        $this->withoutMiddleware();

        $this->user = new User([
            'first_name' => 'Tola',
            'last_name' => 'Guard',
            'email' => 'tola-guard+'.uniqid().'@example.com',
            'company_id' => self::COMPANY_ID,
        ]);
        $this->user->password = bcrypt('secret');
        $this->user->save();
        $this->actingAs($this->user);
    }

    protected function tearDown(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
        parent::tearDown();
    }

    private function makeBorrower(string $first = 'Ada', ?string $phone = null, ?string $email = null): int
    {
        return DB::table('borrowers')->insertGetId([
            'first_name' => $first,
            'last_name' => 'Merchant',
            'phone' => $phone,
            'email' => $email,
            'unique_number' => 'MRC-'.uniqid(),
            'company_id' => self::COMPANY_ID,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function makeBusiness(int $borrowerId, string $name = 'Ada Stores'): int
    {
        return DB::table('business_applications')->insertGetId([
            'borrower_id' => $borrowerId,
            'business_name' => $name,
            'business_address' => '1 Old Road',
            'status' => 'submitted',
            'company_id' => self::COMPANY_ID,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function makeSavings(int $borrowerId, ?int $businessId = null): int
    {
        return DB::table('savings')->insertGetId([
            'borrower_id' => $borrowerId,
            'business_id' => $businessId,
            'savings_product_id' => 0,
            'account_type' => $businessId ? 'business' : 'savings',
            'account_number' => '90'.random_int(10_000_000, 99_999_999),
            'company_id' => self::COMPANY_ID,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function makeTerminal(int $borrowerId, ?int $businessId = null, ?int $savingsId = null): int
    {
        return DB::table('terminals')->insertGetId([
            'serial_no' => 'SN-'.uniqid(),
            'borrower_id' => $borrowerId,
            'business_id' => $businessId,
            'savings_id' => $savingsId,
            'company_id' => self::COMPANY_ID,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function deleteBusiness(int $businessId)
    {
        return $this->get('/businesses?business_action=delete&business_id='.base64_encode($businessId));
    }

    private function auditEntry(string $action): ?object
    {
        return DB::table('audit_logs')->where('action', $action)->latest('id')->first();
    }

    private function borrowerRow(int $id): object
    {
        return DB::table('borrowers')->where('id', $id)->first();
    }

    private function businessRow(int $id): object
    {
        return DB::table('business_applications')->where('id', $id)->first();
    }

    // ---- business delete ----

    public function test_business_delete_is_refused_while_a_terminal_is_tied_to_it(): void
    {
        $borrowerId = $this->makeBorrower();
        $businessId = $this->makeBusiness($borrowerId);
        $this->makeTerminal($borrowerId, $businessId);

        $this->deleteBusiness($businessId)
            ->assertRedirect('/businesses')
            ->assertSessionHas('error', fn ($m) => str_contains($m, '1 terminal(s)'));

        $this->assertNull($this->businessRow($businessId)->deleted_at);
        $this->assertNull($this->borrowerRow($borrowerId)->deleted_at);
        $this->assertNull($this->auditEntry('merchant_deleted'));
    }

    public function test_clean_business_delete_removes_business_and_its_borrower(): void
    {
        $borrowerId = $this->makeBorrower();
        $businessId = $this->makeBusiness($borrowerId);

        $this->deleteBusiness($businessId)->assertRedirect('/businesses')->assertSessionHas('success');

        $this->assertNotNull($this->businessRow($businessId)->deleted_at);
        $this->assertNotNull($this->borrowerRow($borrowerId)->deleted_at);

        $meta = json_decode($this->auditEntry('merchant_deleted')->meta, true);
        $this->assertFalse($meta['borrower_retained']);
    }

    public function test_business_delete_keeps_a_borrower_that_still_has_a_terminal_of_its_own(): void
    {
        $borrowerId = $this->makeBorrower();
        $businessId = $this->makeBusiness($borrowerId);
        $this->makeTerminal($borrowerId, null);

        $this->deleteBusiness($businessId)->assertSessionHas('success');

        $this->assertNotNull($this->businessRow($businessId)->deleted_at);
        $this->assertNull($this->borrowerRow($borrowerId)->deleted_at);
        $this->assertTrue(json_decode($this->auditEntry('merchant_deleted')->meta, true)['borrower_retained']);
        $this->assertStringContainsString('borrower kept', $this->auditEntry('merchant_deleted')->message);
    }

    public function test_business_delete_keeps_a_borrower_shared_with_another_live_business(): void
    {
        $borrowerId = $this->makeBorrower();
        $first = $this->makeBusiness($borrowerId, 'Shop One');
        $second = $this->makeBusiness($borrowerId, 'Shop Two');

        $this->deleteBusiness($first)->assertSessionHas('success');

        $this->assertNull($this->borrowerRow($borrowerId)->deleted_at);
        $this->assertNull($this->businessRow($second)->deleted_at);

        // The last live business takes the borrower with it.
        $this->deleteBusiness($second)->assertSessionHas('success');
        $this->assertNotNull($this->borrowerRow($borrowerId)->deleted_at);
    }

    // ---- borrower delete ----

    public function test_borrower_delete_is_refused_while_a_business_or_savings_is_tied_to_it(): void
    {
        $borrowerId = $this->makeBorrower();
        $this->makeBusiness($borrowerId);
        $this->makeSavings($borrowerId);

        $this->from('/borrowers')->get('/borrowers/delete_borrower?borrower_id='.$borrowerId)
            ->assertRedirect('/borrowers')
            ->assertSessionHas('error', fn ($m) => str_contains($m, '1 savings account(s)') && str_contains($m, '1 business(es)'));

        $this->assertNull($this->borrowerRow($borrowerId)->deleted_at);
        $this->assertSame(1, DB::table('savings')->where('borrower_id', $borrowerId)->count());
    }

    public function test_borrower_delete_is_refused_while_a_terminal_is_tied_to_it(): void
    {
        $borrowerId = $this->makeBorrower();
        $this->makeTerminal($borrowerId);

        $this->from('/borrowers')->get('/borrowers/delete_borrower?borrower_id='.$borrowerId)
            ->assertSessionHas('error', fn ($m) => str_contains($m, '1 terminal(s)'));

        $this->assertNull($this->borrowerRow($borrowerId)->deleted_at);
    }

    public function test_borrower_with_nothing_tied_can_be_deleted_and_is_audited(): void
    {
        $borrowerId = $this->makeBorrower();

        $this->from('/borrowers')->get('/borrowers/delete_borrower?borrower_id='.$borrowerId)
            ->assertSessionHas('success');

        $this->assertNotNull($this->borrowerRow($borrowerId)->deleted_at);
        $log = $this->auditEntry('delete');
        $this->assertNotNull($log);
        $this->assertSame('borrowers', $log->category);
    }

    // ---- savings delete ----

    public function test_savings_delete_is_refused_while_a_terminal_uses_it(): void
    {
        $borrowerId = $this->makeBorrower();
        $savingsId = $this->makeSavings($borrowerId);
        $this->makeTerminal($borrowerId, null, $savingsId);

        $this->from('/savings')->get('/savings/delete_savings?savings_id='.$savingsId)
            ->assertSessionHas('error', fn ($m) => str_contains($m, '1 terminal(s)'));

        $this->assertNull(DB::table('savings')->where('id', $savingsId)->value('deleted_at'));
    }

    public function test_savings_delete_is_refused_while_it_holds_money(): void
    {
        $borrowerId = $this->makeBorrower();
        $savingsId = $this->makeSavings($borrowerId);
        DB::table('savings')->where('id', $savingsId)->update(['ledger_balance' => 500, 'available_balance' => 500]);

        $this->from('/savings')->get('/savings/delete_savings?savings_id='.$savingsId)
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'still holds money'));

        $this->assertNull(DB::table('savings')->where('id', $savingsId)->value('deleted_at'));
    }

    public function test_empty_savings_with_nothing_tied_can_be_deleted(): void
    {
        $borrowerId = $this->makeBorrower();
        $savingsId = $this->makeSavings($borrowerId);

        $this->get('/savings/delete_savings?savings_id='.$savingsId)->assertSessionHas('success');

        $this->assertNotNull(DB::table('savings')->where('id', $savingsId)->value('deleted_at'));
    }

    // ---- edit isolation ----

    private function step1Payload(array $overrides = []): array
    {
        return array_merge([
            'firstname' => 'Ada',
            'lastname' => 'Changed',
            'phone' => '08011110000',
            'email' => 'ada-changed@example.com',
            'gender' => 'Female',
            'dob' => '1990-01-01',
            'bvn' => '12345678901',
            'nin' => '10987654321',
            'residential_address' => '5 New Street',
            'state' => 'Lagos',
            'lga' => 'Ikeja',
            'nok_first_name' => 'Kin',
            'nok_last_name' => 'Person',
            'nok_relationship' => 'Sibling',
            'nok_phone' => '08022220000',
            'nok_dob' => '1985-01-01',
            'application_id' => 1,
        ], $overrides);
    }

    public function test_step1_edit_never_overwrites_another_borrower_with_the_same_phone_and_email(): void
    {
        $otherId = $this->makeBorrower('Bola', '08033330000', 'bola@example.com');
        $otherBusiness = $this->makeBusiness($otherId, 'Bola Mart');
        $ownId = $this->makeBorrower('Ada', '08044440000', 'ada@example.com');
        $ownBusiness = $this->makeBusiness($ownId);

        $this->from('/wizard/step1')->post('/wizard/step1/'.base64_encode($ownBusiness), $this->step1Payload([
            'phone' => '08033330000',
            'email' => 'bola@example.com',
        ]))->assertSessionHasErrors(['phone', 'email']);

        $this->assertSame('Bola', $this->borrowerRow($otherId)->first_name);
        $this->assertSame('Ada', $this->borrowerRow($ownId)->first_name);
        $this->assertSame($ownId, (int) $this->businessRow($ownBusiness)->borrower_id);
        $this->assertSame($otherId, (int) $this->businessRow($otherBusiness)->borrower_id);
    }

    public function test_step1_edit_changes_only_the_business_in_the_url_and_its_borrower(): void
    {
        $otherId = $this->makeBorrower('Bola', '08033330000', 'bola@example.com');
        $otherBusiness = $this->makeBusiness($otherId, 'Bola Mart');
        $ownId = $this->makeBorrower('Ada', '08044440000', 'ada@example.com');
        $ownBusiness = $this->makeBusiness($ownId);

        $this->post('/wizard/step1/'.base64_encode($ownBusiness), $this->step1Payload())
            ->assertRedirect('/wizard/step2/'.base64_encode($ownBusiness));

        $this->assertSame('Changed', $this->borrowerRow($ownId)->last_name);
        $this->assertSame($ownId, (int) $this->businessRow($ownBusiness)->borrower_id);

        $this->assertSame('Bola', $this->borrowerRow($otherId)->first_name);
        $this->assertSame('Merchant', $this->borrowerRow($otherId)->last_name);
        $this->assertSame('08033330000', $this->borrowerRow($otherId)->phone);
        $this->assertSame('Bola Mart', $this->businessRow($otherBusiness)->business_name);
        $this->assertSame('submitted', $this->businessRow($otherBusiness)->status);
        $this->assertSame(2, DB::table('business_applications')->count());
        $this->assertSame(2, DB::table('borrowers')->count());
    }

    public function test_step1_edit_is_recorded_in_the_audit_trail(): void
    {
        $ownId = $this->makeBorrower('Ada', '08044440000', 'ada@example.com');
        $ownBusiness = $this->makeBusiness($ownId);

        $this->post('/wizard/step1/'.base64_encode($ownBusiness), $this->step1Payload());

        $log = $this->auditEntry('merchant_updated');
        $this->assertNotNull($log);
        $this->assertSame($ownBusiness, (int) $log->subject_id);
        $this->assertSame($this->user->id, (int) $log->user_id);
        $this->assertSame('Tola Guard', json_decode($log->meta, true)['performed_by']['name']);
    }

    public function test_step3_edit_leaves_a_sibling_business_of_the_same_borrower_alone(): void
    {
        $borrowerId = $this->makeBorrower();
        $edited = $this->makeBusiness($borrowerId, 'Shop One');
        $sibling = $this->makeBusiness($borrowerId, 'Shop Two');
        $siblingBefore = (array) $this->businessRow($sibling);

        $this->post('/wizard/step3/'.base64_encode($edited), [
            'nature_of_business' => 'Retail',
            'industry' => 'Commerce',
            'business_address' => '2 New Road',
            'years_in_business' => 3,
            'caution_fee_paid' => 'YES',
            'terminal_id' => ['T1'],
            'terminal_serial_no' => ['SN-EDIT-1'],
        ])->assertRedirect('/wizard/step4/'.base64_encode($edited));

        $this->assertSame('2 New Road', $this->businessRow($edited)->business_address);
        $this->assertEquals($siblingBefore, (array) $this->businessRow($sibling));
        $this->assertSame($edited, (int) DB::table('terminals')->where('serial_no', 'SN-EDIT-1')->value('business_id'));
        $this->assertSame(0, DB::table('terminals')->where('business_id', $sibling)->count());
    }

    public function test_step3_rejects_a_serial_that_belongs_to_another_business(): void
    {
        $borrowerId = $this->makeBorrower();
        $edited = $this->makeBusiness($borrowerId, 'Shop One');
        $sibling = $this->makeBusiness($borrowerId, 'Shop Two');
        $terminalId = $this->makeTerminal($borrowerId, $sibling);
        $serial = DB::table('terminals')->where('id', $terminalId)->value('serial_no');

        $this->from('/wizard/step3')->post('/wizard/step3/'.base64_encode($edited), [
            'nature_of_business' => 'Retail',
            'industry' => 'Commerce',
            'business_address' => '2 New Road',
            'years_in_business' => 3,
            'caution_fee_paid' => 'YES',
            'terminal_id' => ['T1'],
            'terminal_serial_no' => [$serial],
        ])->assertSessionHasErrors('terminal_serial_no');

        $this->assertSame($sibling, (int) DB::table('terminals')->where('id', $terminalId)->value('business_id'));
        $this->assertSame('1 Old Road', $this->businessRow($edited)->business_address);
    }

    public function test_caution_fee_never_falls_back_to_another_business_savings_account(): void
    {
        $borrowerId = $this->makeBorrower();
        $edited = $this->makeBusiness($borrowerId, 'Shop One');
        $sibling = $this->makeBusiness($borrowerId, 'Shop Two');
        $this->makeSavings($borrowerId, $sibling);

        $this->from('/wizard/step3')->post('/wizard/step3/'.base64_encode($edited), [
            'nature_of_business' => 'Retail',
            'industry' => 'Commerce',
            'business_address' => '2 New Road',
            'years_in_business' => 3,
            'caution_fee_paid' => 'NO',
            'terminal_id' => ['T1'],
            'terminal_serial_no' => ['SN-NEW-1'],
        ])->assertSessionHasErrors('terminal_serial_no');

        $errors = session('errors')->get('terminal_serial_no');
        $this->assertStringContainsString('no savings account', $errors[0]);
        $this->assertSame(0, DB::table('terminals')->where('serial_no', 'SN-NEW-1')->count());
        $this->assertSame('1 Old Road', $this->businessRow($edited)->business_address);
    }
}
