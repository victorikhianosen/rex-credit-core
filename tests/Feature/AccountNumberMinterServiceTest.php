<?php

namespace Tests\Feature;

use App\Services\AccountNumberMinterService;
use Tests\Concerns\RefreshesTestDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Covers the 10-digit account-number minter:
 *  - a NULL cursor starts at range_start and the full value round-trips
 *    through save() (regression: a native-prepared driver used to truncate
 *    9976000001 to its low 32 bits, 1386065409);
 *  - the cursor only ever holds a number mint() actually issued;
 *  - a cursor left below range_start (hand-edit / legacy wrap) clamps up;
 *  - numbers already assigned to a savings_sub_account are skipped.
 */
class AccountNumberMinterServiceTest extends TestCase
{
    use RefreshesTestDatabase;

    private const SLUG = 'test_mint_9911';
    private const RANGE_START = 9911000001;
    private const RANGE_END = 9911009999;

    protected function setUp(): void
    {
        parent::setUp();
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
    }

    protected function tearDown(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
        parent::tearDown();
    }

    private function seedSequence(?int $lastMinted): void
    {
        DB::table('account_number_sequences')->insert([
            'slug'           => self::SLUG,
            'label'          => 'Test mint sequence',
            'range_start'    => self::RANGE_START,
            'range_end'      => self::RANGE_END,
            'last_minted'    => $lastMinted,
            'pad_to'         => 10,
            'is_phone_based' => 0,
            'is_active'      => 1,
            'company_id'     => null,
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);
    }

    private function storedCursor(): ?string
    {
        $v = DB::table('account_number_sequences')->where('slug', self::SLUG)->value('last_minted');

        return $v === null ? null : (string) $v;
    }

    private function minter(): AccountNumberMinterService
    {
        return app(AccountNumberMinterService::class);
    }

    public function test_null_cursor_mints_range_start_and_persists_the_full_value(): void
    {
        $this->seedSequence(null);

        $this->assertSame('9911000001', $this->minter()->mint(self::SLUG));
        // The exact value, not its low 32 bits (1386065409-style truncation).
        $this->assertSame('9911000001', $this->storedCursor());
    }

    public function test_consecutive_mints_increment_by_one(): void
    {
        $this->seedSequence(null);

        $this->assertSame('9911000001', $this->minter()->mint(self::SLUG));
        $this->assertSame('9911000002', $this->minter()->mint(self::SLUG));
        $this->assertSame('9911000003', $this->minter()->mint(self::SLUG));
        $this->assertSame('9911000003', $this->storedCursor());
    }

    public function test_cursor_below_range_start_clamps_up_to_range_start(): void
    {
        // 1386065409 is exactly 9911000001 & 0xFFFFFFFF — a wrapped legacy row.
        $this->seedSequence(1386065409);

        $this->assertSame('9911000001', $this->minter()->mint(self::SLUG));
        $this->assertSame('9911000001', $this->storedCursor());
    }

    public function test_mint_skips_a_number_already_held_by_a_savings_sub_account(): void
    {
        $this->seedSequence(null);

        DB::table('savings_sub_accounts')->insert([
            'company_id'        => 1,
            'business_id'       => 1,
            'parent_savings_id' => 1,
            'borrower_id'       => 1,
            'terminal_id'       => 987654321,
            'account_number'    => '9911000001',
            'account_name'      => 'Occupied',
            'status'            => 'active',
            'created_at'        => now(),
            'updated_at'        => now(),
        ]);

        $this->assertSame('9911000002', $this->minter()->mint(self::SLUG));
        $this->assertSame('9911000002', $this->storedCursor());
    }
}
