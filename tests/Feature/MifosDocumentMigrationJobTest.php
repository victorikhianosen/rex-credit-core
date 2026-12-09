<?php

namespace Tests\Feature;

use App\Jobs\ProcessMifosDocumentMigrationJob;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Covers the Mifos document migration (step 09):
 *  - personal documents land on the borrower (kyc_documents + blank borrower
 *    columns), profile photos fill borrowers.photo;
 *  - a utility bill on a business's parent account goes to the person AND the
 *    business; business-only documents need a migrated business;
 *  - nothing that already exists is replaced, and a re-run is a no-op;
 *  - legacy duplicates collapse to the best copy; rejected copies never fill
 *    a column;
 *  - borrowers no longer in the migrated state are never touched;
 *  - a dry run writes nothing and reports unreachable files;
 *  - files are read from the legacy bucket (bare keys and bucket URLs) or the
 *    legacy app's uploads over HTTP.
 *
 * The job calls DB::reconnect(), which drops any wrapping test transaction,
 * so rows are created under a dedicated company id and deleted in tearDown.
 */
class MifosDocumentMigrationJobTest extends TestCase
{
    private const COMPANY_ID = 9_100_909;

    private const HEADERS = ['legacy_ref', 'account_no', 'owner_account_nos', 'business_count', 'document_type', 'document_title', 'document_name', 'source_kind', 'source_ref', 'verified_status', 'verified_date', 'created_date'];

    private int $userId;

    private array $files = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->cleanUp();

        config([
            'filesystems.disks.s3-uploads.bucket' => null, // uploads go to the (faked) public disk
            'filesystems.disks.mifos-legacy.bucket' => 'baascorebucket',
            'mifos.legacy_uploads_base_url' => 'https://legacy.example.test',
        ]);
        Storage::fake('public');
        Storage::fake('mifos-legacy');

        $user = new User([
            'first_name' => 'Import',
            'last_name' => 'Tester',
            'email' => 'document-import-tester+' . uniqid() . '@example.com',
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
        $borrowerIds = DB::table('borrowers')->where('company_id', self::COMPANY_ID)->pluck('id');
        DB::table('kyc_documents')->whereIn('borrower_id', $borrowerIds)->delete();
        foreach (['business_applications', 'savings', 'borrowers', 'users'] as $table) {
            DB::table($table)->where('company_id', self::COMPANY_ID)->delete();
        }
    }

    // -----------------------------------------------------------------------

    private function makeBorrower(array $extra = []): int
    {
        return DB::table('borrowers')->insertGetId(array_merge([
            'first_name' => 'Test',
            'last_name' => 'Borrower',
            'unique_number' => 'doc-test-' . uniqid(),
            'kyc_status' => 'is_migrated_user',
            'company_id' => self::COMPANY_ID,
            'created_at' => now(),
            'updated_at' => now(),
        ], $extra));
    }

    private function makeSavings(int $borrowerId, string $accountNo, ?int $businessId = null): int
    {
        return DB::table('savings')->insertGetId([
            'borrower_id' => $borrowerId,
            'savings_product_id' => 1,
            'account_number' => $accountNo,
            'business_id' => $businessId,
            'company_id' => self::COMPANY_ID,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function makeBusiness(int $borrowerId, array $extra = []): int
    {
        return DB::table('business_applications')->insertGetId(array_merge([
            'borrower_id' => $borrowerId,
            'business_name' => 'Test Business',
            'serial_number' => 'BIZ' . uniqid(),
            'company_id' => self::COMPANY_ID,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ], $extra));
    }

    /** A legacy-bucket document row; the file is put on the fake legacy disk unless $withFile is false. */
    private function doc(string $ref, string $accountNo, string $type, array $extra = [], bool $withFile = true): array
    {
        $key = str_replace('#', '_', $ref) . '_scan.jpg';
        if ($withFile) {
            Storage::disk('mifos-legacy')->put($key, "bytes of {$ref}");
        }

        return array_merge([
            'legacy_ref' => $ref,
            'account_no' => $accountNo,
            'owner_account_nos' => $accountNo,
            'business_count' => '0',
            'document_type' => $type,
            'document_name' => 'scan.jpg',
            'source_kind' => 's3_key',
            'source_ref' => $key,
            'verified_status' => 'PENDING',
            'created_date' => '2025-01-01 10:00:00',
        ], $extra);
    }

    private function runImport(array $rows, bool $dryRun = false): array
    {
        $lines = [implode(',', self::HEADERS)];
        foreach ($rows as $row) {
            $lines[] = implode(',', array_map(fn ($h) => '"' . str_replace('"', '""', (string) ($row[$h] ?? '')) . '"', self::HEADERS));
        }

        $file = 'document-import-test-' . uniqid() . '.csv';
        File::put(storage_path('app/' . $file), implode("\n", $lines) . "\n");
        $this->files[] = $file;

        $cacheKey = 'document-import-test-' . uniqid();
        app()->call([new ProcessMifosDocumentMigrationJob($file, $this->userId, $dryRun, $cacheKey, true), 'handle']);

        return Cache::get($cacheKey);
    }

    private function kycDocs(int $borrowerId): \Illuminate\Support\Collection
    {
        return DB::table('kyc_documents')->where('borrower_id', $borrowerId)->orderBy('id')->get();
    }

    private function copiedBytes(string $storedReference): string
    {
        $path = ltrim((string) parse_url($storedReference, PHP_URL_PATH), '/');

        return Storage::disk('public')->get(preg_replace('#^storage/#', '', $path));
    }

    // -----------------------------------------------------------------------

    public function test_personal_documents_and_profile_photo_attach_to_borrower(): void
    {
        $borrowerId = $this->makeBorrower();
        $this->makeSavings($borrowerId, '7000000001');

        $result = $this->runImport([
            $this->doc('ba_documents#1', '7000000001', 'Passport Photo', ['verified_status' => 'approved', 'verified_date' => '2025-02-01 09:00:00']),
            $this->doc('ba_documents#2', '7000000001', 'Nin Slip'),
            $this->doc('ba_documents#3', '7000000001', "Driver's_License"),
            $this->doc('ba_user_profiles#9', '', 'PROFILE_PHOTO', ['owner_account_nos' => '7000000001']),
        ]);

        $this->assertSame([], $result['errors']);
        $this->assertSame(4, $result['success_count']);

        $docs = $this->kycDocs($borrowerId)->keyBy('document_type');
        $this->assertEqualsCanonicalizing(['photo', 'nin_slip', 'valid_id'], $docs->keys()->all());
        $this->assertNull($docs['photo']->business_id);
        $this->assertSame('verified', $docs['photo']->status);
        $this->assertSame('2025-02-01 09:00:00', $docs['photo']->verified_at);
        $this->assertSame('pending', $docs['nin_slip']->status);
        $this->assertStringStartsWith('mifos:ba_documents#3', $docs['valid_id']->description);
        $this->assertStringContainsString("Driver's_License", $docs['valid_id']->description);
        $this->assertSame('bytes of ba_documents#1', $this->copiedBytes($docs['photo']->file_path));

        $borrower = DB::table('borrowers')->find($borrowerId);
        $this->assertSame($docs['photo']->file_path, $borrower->passport_photo);
        $this->assertSame($docs['nin_slip']->file_path, $borrower->nin_slip_image);
        $this->assertSame('bytes of ba_user_profiles#9', $this->copiedBytes($borrower->photo));
    }

    public function test_utility_bill_on_business_account_goes_to_person_and_business(): void
    {
        $borrowerId = $this->makeBorrower();
        $businessId = $this->makeBusiness($borrowerId);
        $this->makeSavings($borrowerId, '7000000002', $businessId);
        $personalOnly = $this->makeBorrower();
        $this->makeSavings($personalOnly, '7000000003');

        $result = $this->runImport([
            $this->doc('ba_documents#10', '7000000002', 'UTILITY_BILL'),
            $this->doc('ba_documents#11', '7000000002', 'CAC Certificate of registration', ['business_count' => '2']),
            $this->doc('ba_documents#12', '7000000002', 'BUSINESS_LOGO'),
            $this->doc('ba_documents#13', '7000000003', 'Utility Bill'),
            $this->doc('ba_documents#14', '7000000003', 'CAC'),
        ]);

        $docs = $this->kycDocs($borrowerId);
        $this->assertEqualsCanonicalizing(
            ['utility_bill:-', "utility_bill:{$businessId}", "cac_certificate:{$businessId}", "business_logo:{$businessId}"],
            $docs->map(fn ($d) => $d->document_type . ':' . ($d->business_id ?? '-'))->all()
        );
        $bills = $docs->where('document_type', 'utility_bill');
        $this->assertCount(1, $bills->pluck('file_path')->unique(), 'one copy shared by both targets');

        $logo = $docs->firstWhere('document_type', 'business_logo');
        $this->assertSame($logo->file_path, DB::table('business_applications')->where('id', $businessId)->value('logo'));

        $this->assertSame(['utility_bill'], $this->kycDocs($personalOnly)->pluck('document_type')->all());
        $this->assertStringContainsString('ba_documents#14', implode("\n", $result['skipped']));
        $this->assertStringContainsString('not the parent account of a migrated business', implode("\n", $result['skipped']));
        $this->assertStringContainsString('owned 2 legacy businesses', implode("\n", $result['skipped']));
    }

    public function test_never_replaces_existing_documents_or_fields_and_rerun_is_a_no_op(): void
    {
        $borrowerId = $this->makeBorrower(['photo' => 'existing/photo.jpg']);
        $this->makeSavings($borrowerId, '7000000004');
        DB::table('kyc_documents')->insert([
            'borrower_id' => $borrowerId,
            'document_type' => 'signature',
            'file_path' => 'existing/signature.jpg',
            'status' => 'verified',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $rows = [
            $this->doc('ba_user_profiles#20', '', 'PROFILE_PHOTO', ['owner_account_nos' => '7000000004']),
            $this->doc('ba_documents#21', '7000000004', 'Signature'),
            $this->doc('ba_documents#22', '7000000004', 'Utility Bill'),
        ];

        $first = $this->runImport($rows);
        $this->assertSame(2, $first['success_count'], 'signature (blank column only) + utility bill');
        $this->assertSame('existing/photo.jpg', DB::table('borrowers')->where('id', $borrowerId)->value('photo'));

        $signature = $this->kycDocs($borrowerId)->where('document_type', 'signature');
        $this->assertCount(1, $signature);
        $this->assertSame('existing/signature.jpg', $signature->first()->file_path);
        // the signature column was blank, so it is still filled from the legacy copy
        $this->assertNotNull(DB::table('borrowers')->where('id', $borrowerId)->value('sign'));

        $before = $this->kycDocs($borrowerId)->count();
        $filesBefore = count(Storage::disk('public')->allFiles());

        $second = $this->runImport($rows);
        $this->assertSame(0, $second['success_count']);
        $this->assertSame([], $second['errors']);
        $this->assertSame($before, $this->kycDocs($borrowerId)->count());
        $this->assertCount($filesBefore, Storage::disk('public')->allFiles());
    }

    public function test_duplicates_keep_the_best_copy_and_rejected_never_fills_a_column(): void
    {
        $borrowerId = $this->makeBorrower();
        $this->makeSavings($borrowerId, '7000000005');

        $result = $this->runImport([
            $this->doc('ba_documents#30', '7000000005', 'UTILITY BILL', ['verified_status' => 'approved', 'created_date' => '2025-01-01 00:00:00']),
            $this->doc('ba_documents#31', '7000000005', 'UTILITY_BILL', ['verified_status' => 'PENDING', 'created_date' => '2026-01-01 00:00:00']),
            $this->doc('ba_documents#32', '7000000005', 'Signature', ['verified_status' => 'REJECTED']),
        ]);

        $docs = $this->kycDocs($borrowerId)->keyBy('document_type');
        $this->assertStringStartsWith('mifos:ba_documents#30', $docs['utility_bill']->description);
        $this->assertSame('verified', $docs['utility_bill']->status);
        $this->assertSame('rejected', $docs['signature']->status);
        $this->assertNull(DB::table('borrowers')->where('id', $borrowerId)->value('sign'));
        $this->assertStringContainsString('ba_documents#31): superseded', implode("\n", $result['skipped']));
    }

    public function test_borrowers_outside_the_migration_and_unknown_types_are_skipped(): void
    {
        $reviewed = $this->makeBorrower(['kyc_status' => 'approved']);
        $this->makeSavings($reviewed, '7000000006');

        $result = $this->runImport([
            $this->doc('ba_documents#40', '7000000006', 'Passport Photo'),
            $this->doc('ba_documents#41', '7000000006', 'Others'),
            $this->doc('ba_documents#42', '7999999999', 'Signature'),
        ]);

        $this->assertSame(0, $result['success_count']);
        $this->assertCount(0, $this->kycDocs($reviewed));
        $this->assertNull(DB::table('borrowers')->where('id', $reviewed)->value('passport_photo'));
        $skipped = implode("\n", $result['skipped']);
        $this->assertStringContainsString('no longer a migrated record', $skipped);
        $this->assertStringContainsString("unmapped document_type 'Others'", $skipped);
        $this->assertStringContainsString('no migrated account found (7999999999)', $skipped);
    }

    public function test_dry_run_writes_nothing_and_reports_unreachable_files(): void
    {
        $borrowerId = $this->makeBorrower();
        $this->makeSavings($borrowerId, '7000000007');

        $result = $this->runImport([
            $this->doc('ba_documents#50', '7000000007', 'Passport Photo'),
            $this->doc('ba_documents#51', '7000000007', 'Signature', [], false),
        ], true);

        $this->assertSame(1, $result['success_count']);
        $this->assertStringContainsString('ba_documents#51): file not reachable', implode("\n", $result['errors']));
        $this->assertCount(0, $this->kycDocs($borrowerId));
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertNull(DB::table('borrowers')->where('id', $borrowerId)->value('passport_photo'));
    }

    public function test_reads_bucket_urls_from_the_disk_and_legacy_uploads_over_http(): void
    {
        $borrowerId = $this->makeBorrower();
        $this->makeSavings($borrowerId, '7000000008');
        Storage::disk('mifos-legacy')->put('06088_IMG 1.jpg', 'bucket bytes');
        Http::fake([
            'legacy.example.test/uploads/ba_documents/1_sig.jpg' => Http::response('upload bytes'),
            '*' => Http::response('', 404),
        ]);

        $result = $this->runImport([
            $this->doc('ba_documents#60', '7000000008', 'Passport Photo', [
                'source_kind' => 'url',
                'source_ref' => 'https://baascorebucket.s3.eu-west-1.amazonaws.com/06088_IMG%201.jpg',
            ]),
            $this->doc('ba_documents#61', '7000000008', 'Signature', [
                'source_kind' => 'legacy_upload',
                'source_ref' => 'uploads/ba_documents/1_sig.jpg',
            ]),
            $this->doc('ba_documents#62', '7000000008', 'Nin Slip', [
                'source_kind' => 'legacy_upload',
                'source_ref' => 'uploads/ba_documents/missing.jpg',
            ]),
        ]);

        $docs = $this->kycDocs($borrowerId)->keyBy('document_type');
        $this->assertSame('bucket bytes', $this->copiedBytes($docs['photo']->file_path));
        $this->assertSame('upload bytes', $this->copiedBytes($docs['signature']->file_path));
        $this->assertFalse($docs->has('nin_slip'));
        $this->assertStringContainsString('ba_documents#62', implode("\n", $result['errors']));
    }

    public function test_missing_legacy_uploads_base_url_is_reported_per_row(): void
    {
        config(['mifos.legacy_uploads_base_url' => null]);
        $borrowerId = $this->makeBorrower();
        $this->makeSavings($borrowerId, '7000000009');

        $result = $this->runImport([
            $this->doc('ba_documents#70', '7000000009', 'Signature', [
                'source_kind' => 'legacy_upload',
                'source_ref' => 'uploads/ba_documents/2_sig.jpg',
            ]),
        ]);

        $this->assertStringContainsString('MIFOS_LEGACY_UPLOADS_BASE_URL is not set', implode("\n", $result['errors']));
        $this->assertCount(0, $this->kycDocs($borrowerId));
    }
}
