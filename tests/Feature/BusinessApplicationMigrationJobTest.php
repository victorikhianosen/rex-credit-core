<?php

namespace Tests\Feature;

use App\Jobs\ProcessBusinessApplicationMigrationJob;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Covers the business application migration upload:
 *  - a new business_code creates the business and links the account;
 *  - an existing business_code is re-linked to the account owner's borrower,
 *    non-blank CSV values overwrite stored ones and blanks never wipe them;
 *  - re-running the same file changes nothing;
 *  - an account owned by another business, or a business that already has a
 *    different parent account, is skipped and reported, nothing written;
 *  - deleted businesses/accounts never match;
 *  - a business_code repeated in the file, or shared by several businesses,
 *    is rejected;
 *  - an uploader without a branch does not roll the whole file back.
 *
 * The job calls DB::reconnect(), which drops any wrapping test transaction,
 * so rows are created under a dedicated company id and deleted in tearDown.
 */
class BusinessApplicationMigrationJobTest extends TestCase
{
    private const COMPANY_ID = 9_100_777;

    private int $userId;

    private array $files = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->cleanUp();

        $user = new User([
            'first_name' => 'Import',
            'last_name' => 'Tester',
            'email' => 'business-import-tester+' . uniqid() . '@example.com',
            'company_id' => self::COMPANY_ID,
        ]);
        $user->branch_id = 1;
        $user->password = bcrypt('secret');
        $user->save();
        $this->userId = $user->id;
    }

    protected function tearDown(): void
    {
        $this->cleanUp();
        foreach ($this->files as $file) {
            File::delete(storage_path('app/' . $file));
        }
        parent::tearDown();
    }

    private function cleanUp(): void
    {
        foreach (['business_applications', 'savings', 'borrowers', 'next_of_kins', 'users'] as $table) {
            DB::table($table)->where('company_id', self::COMPANY_ID)->delete();
        }
    }

    // -----------------------------------------------------------------------

    private function makeBorrower(string $unique): int
    {
        return DB::table('borrowers')->insertGetId([
            'first_name' => 'Test',
            'last_name' => $unique,
            'unique_number' => $unique . uniqid(),
            'company_id' => self::COMPANY_ID,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function makeSavings(int $borrowerId, string $accountNo, array $extra = []): int
    {
        return DB::table('savings')->insertGetId(array_merge([
            'borrower_id' => $borrowerId,
            'savings_product_id' => 1,
            'account_number' => $accountNo,
            'company_id' => self::COMPANY_ID,
            'created_at' => now(),
            'updated_at' => now(),
        ], $extra));
    }

    private function makeBusiness(?int $borrowerId, string $code, array $extra = []): int
    {
        return DB::table('business_applications')->insertGetId(array_merge([
            'borrower_id' => $borrowerId,
            'business_name' => 'Old Name',
            'serial_number' => $code,
            'industry' => 'Old Industry',
            'state' => 'Lagos',
            'company_id' => self::COMPANY_ID,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ], $extra));
    }

    private function runImport(array $rows): array
    {
        $headers = ['primary_account_no', 'business_name', 'business_code', 'business_sector', 'state'];
        $lines = [implode(',', $headers)];
        foreach ($rows as $row) {
            $lines[] = implode(',', array_map(fn ($h) => $row[$h] ?? '', $headers));
        }

        $file = 'business-import-test-' . uniqid() . '.csv';
        File::put(storage_path('app/' . $file), implode("\n", $lines) . "\n");
        $this->files[] = $file;

        $cacheKey = 'business-import-test-' . uniqid();
        (new ProcessBusinessApplicationMigrationJob($file, $this->userId, $cacheKey, true))->handle();

        return Cache::get($cacheKey);
    }

    private function business(int $id): object
    {
        return DB::table('business_applications')->where('id', $id)->first();
    }

    private function savings(int $id): object
    {
        return DB::table('savings')->where('id', $id)->first();
    }

    // -----------------------------------------------------------------------

    public function test_new_business_code_creates_business_and_links_account(): void
    {
        $borrower = $this->makeBorrower('owner');
        $savings = $this->makeSavings($borrower, '9900000001');

        $summary = $this->runImport([
            ['primary_account_no' => '9900000001', 'business_name' => 'Fresh Ltd', 'business_code' => 'NEW1'],
        ]);

        $this->assertSame(1, $summary['success_count']);
        $business = DB::table('business_applications')->where('company_id', self::COMPANY_ID)->where('serial_number', 'NEW1')->first();
        $this->assertSame($borrower, (int) $business->borrower_id);
        $this->assertSame((string) $business->id, (string) $this->savings($savings)->business_id);
        $this->assertSame('business', $this->savings($savings)->account_type);
        $this->assertSame('approved', $business->status);
    }

    public function test_existing_business_code_is_relinked_to_account_owner(): void
    {
        $wrong = $this->makeBorrower('wrong');
        $right = $this->makeBorrower('right');
        $savings = $this->makeSavings($right, '9900000002', ['account_type' => 'savings']);
        $businessId = $this->makeBusiness($wrong, 'BIZ1');

        $summary = $this->runImport([
            ['primary_account_no' => '9900000002', 'business_name' => 'New Name', 'business_code' => 'BIZ1', 'business_sector' => ''],
        ]);

        $this->assertSame(0, $summary['success_count']);
        $this->assertSame(1, $summary['updated_count']);
        $this->assertStringContainsString("borrower {$wrong} → {$right}", $summary['updated'][0]);

        $business = $this->business($businessId);
        $this->assertSame($right, (int) $business->borrower_id);
        $this->assertSame('New Name', $business->business_name);
        // Blank CSV cells never wipe stored values.
        $this->assertSame('Old Industry', $business->industry);
        $this->assertSame('Lagos', $business->state);

        $this->assertSame((string) $businessId, (string) $this->savings($savings)->business_id);
        $this->assertSame('business', $this->savings($savings)->account_type);
        $this->assertSame(1, DB::table('business_applications')->where('company_id', self::COMPANY_ID)->count());
    }

    public function test_existing_pending_business_is_approved_but_other_statuses_are_kept(): void
    {
        $borrower = $this->makeBorrower('owner');
        $this->makeSavings($borrower, '9900000041');
        $this->makeSavings($borrower, '9900000042');
        $pending = $this->makeBusiness($borrower, 'PEND1', ['status' => 'pending']);
        $rejected = $this->makeBusiness($borrower, 'REJ1', ['status' => 'rejected']);

        $summary = $this->runImport([
            ['primary_account_no' => '9900000041', 'business_name' => 'Pend Ltd', 'business_code' => 'PEND1'],
            ['primary_account_no' => '9900000042', 'business_name' => 'Rej Ltd', 'business_code' => 'REJ1'],
        ]);

        $this->assertSame(2, $summary['updated_count']);
        $this->assertSame('approved', $this->business($pending)->status);
        $this->assertSame('rejected', $this->business($rejected)->status);
    }

    public function test_rerunning_the_same_file_is_unchanged(): void
    {
        $right = $this->makeBorrower('right');
        $this->makeSavings($right, '9900000003');
        $this->makeBusiness($this->makeBorrower('wrong'), 'BIZ2');
        $rows = [['primary_account_no' => '9900000003', 'business_name' => 'Same Name', 'business_code' => 'BIZ2']];

        $this->assertSame(1, $this->runImport($rows)['updated_count']);
        $second = $this->runImport($rows);

        $this->assertSame(0, $second['updated_count']);
        $this->assertSame(1, $second['unchanged_count']);
    }

    public function test_account_linked_to_another_business_is_skipped(): void
    {
        $wrong = $this->makeBorrower('wrong');
        $right = $this->makeBorrower('right');
        $other = $this->makeBusiness($right, 'OTHER');
        $savings = $this->makeSavings($right, '9900000004', ['business_id' => $other, 'account_type' => 'business']);
        $businessId = $this->makeBusiness($wrong, 'BIZ3');

        $summary = $this->runImport([
            ['primary_account_no' => '9900000004', 'business_name' => 'New Name', 'business_code' => 'BIZ3'],
        ]);

        $this->assertSame(0, $summary['updated_count']);
        $this->assertCount(1, $summary['skipped']);
        $this->assertStringContainsString("already linked to another business (#{$other})", $summary['skipped'][0]);
        $this->assertSame($wrong, (int) $this->business($businessId)->borrower_id);
        $this->assertSame('Old Name', $this->business($businessId)->business_name);
        $this->assertSame((string) $other, (string) $this->savings($savings)->business_id);
    }

    public function test_business_with_a_different_parent_account_is_skipped(): void
    {
        $wrong = $this->makeBorrower('wrong');
        $right = $this->makeBorrower('right');
        $businessId = $this->makeBusiness($wrong, 'BIZ4');
        $this->makeSavings($wrong, '9900000005', ['business_id' => $businessId, 'account_type' => 'business']);
        $target = $this->makeSavings($right, '9900000006');

        $summary = $this->runImport([
            ['primary_account_no' => '9900000006', 'business_name' => 'New Name', 'business_code' => 'BIZ4'],
        ]);

        $this->assertSame(0, $summary['updated_count']);
        $this->assertStringContainsString('already has parent account 9900000005', $summary['skipped'][0]);
        $this->assertSame($wrong, (int) $this->business($businessId)->borrower_id);
        $this->assertNull($this->savings($target)->business_id);
    }

    public function test_deleted_business_does_not_match_and_a_new_one_is_created(): void
    {
        $right = $this->makeBorrower('right');
        $this->makeSavings($right, '9900000007');
        $deleted = $this->makeBusiness($this->makeBorrower('wrong'), 'BIZ5', ['deleted_at' => now()]);

        $summary = $this->runImport([
            ['primary_account_no' => '9900000007', 'business_name' => 'Reborn', 'business_code' => 'BIZ5'],
        ]);

        $this->assertSame(1, $summary['success_count']);
        $this->assertSame(0, $summary['updated_count']);
        $this->assertSame('Old Name', $this->business($deleted)->business_name);
    }

    public function test_deleted_savings_account_does_not_match(): void
    {
        $this->makeSavings($this->makeBorrower('right'), '9900000008', ['deleted_at' => now()]);
        $businessId = $this->makeBusiness($this->makeBorrower('wrong'), 'BIZ6');

        $summary = $this->runImport([
            ['primary_account_no' => '9900000008', 'business_name' => 'New Name', 'business_code' => 'BIZ6'],
        ]);

        $this->assertSame(1, $summary['error_count']);
        $this->assertStringContainsString('no savings account found', $summary['errors'][0]);
        $this->assertSame('Old Name', $this->business($businessId)->business_name);
    }

    public function test_business_code_repeated_in_file_is_rejected(): void
    {
        $borrower = $this->makeBorrower('owner');
        $this->makeSavings($borrower, '9900000009');
        $this->makeSavings($borrower, '9900000010');

        $summary = $this->runImport([
            ['primary_account_no' => '9900000009', 'business_name' => 'First', 'business_code' => 'DUP'],
            ['primary_account_no' => '9900000010', 'business_name' => 'Second', 'business_code' => 'DUP'],
        ]);

        $this->assertSame(1, $summary['success_count']);
        $this->assertSame(0, $summary['updated_count']);
        $this->assertStringContainsString('duplicate business_code DUP in file (first seen on row 2)', $summary['errors'][0]);
        $this->assertSame('First', DB::table('business_applications')->where('company_id', self::COMPANY_ID)->where('serial_number', 'DUP')->value('business_name'));
    }

    public function test_business_code_shared_by_several_businesses_is_rejected(): void
    {
        $this->makeSavings($this->makeBorrower('right'), '9900000011');
        $wrong = $this->makeBorrower('wrong');
        $a = $this->makeBusiness($wrong, 'AMBIG');
        $b = $this->makeBusiness($wrong, 'AMBIG');

        $summary = $this->runImport([
            ['primary_account_no' => '9900000011', 'business_name' => 'New Name', 'business_code' => 'AMBIG'],
        ]);

        $this->assertSame(0, $summary['updated_count']);
        $this->assertStringContainsString("matches 2 businesses (#{$a}, #{$b})", $summary['errors'][0]);
        $this->assertSame($wrong, (int) $this->business($a)->borrower_id);
        $this->assertSame($wrong, (int) $this->business($b)->borrower_id);
    }

    public function test_uploader_without_branch_does_not_fail_the_file(): void
    {
        DB::table('users')->where('id', $this->userId)->update(['branch_id' => null]);
        $this->makeSavings($this->makeBorrower('owner'), '9900000012');

        $summary = $this->runImport([
            ['primary_account_no' => '9900000012', 'business_name' => 'No Branch Ltd', 'business_code' => 'NB1'],
        ]);

        $this->assertTrue($summary['success']);
        $this->assertSame(1, $summary['success_count']);
    }
}
