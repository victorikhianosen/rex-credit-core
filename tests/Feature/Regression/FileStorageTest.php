<?php

namespace Tests\Feature\Regression;

use App\Services\FileUploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\Support\Tenant;
use Tests\TestCase;

/** Permanent files, uploaded or generated, live in S3 and are reached through signed links; older local files still open. */
class FileStorageTest extends TestCase
{
    use RefreshesTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('s3-uploads');
        Storage::fake('public');
        config(['filesystems.disks.s3-uploads.bucket' => 'test-bucket']);
        Storage::disk('s3-uploads')->buildTemporaryUrlsUsing(fn ($path) => 'https://signed.example/' . $path);
    }

    private function files(): FileUploadService
    {
        return app(FileUploadService::class);
    }

    public function test_a_stored_file_is_read_from_s3_and_a_pre_s3_local_file_still_opens(): void
    {
        $ref = $this->files()->store(UploadedFile::fake()->create('pay.pdf', 5, 'application/pdf'), 'loan_applications/payslips');
        $this->assertStringStartsWith('s3-uploads:loan_applications/payslips/', $ref);
        Storage::disk('s3-uploads')->assertExists(substr($ref, strlen('s3-uploads:')));
        $this->assertTrue($this->files()->exists($ref));
        $this->assertSame('https://signed.example/' . substr($ref, 11), $this->files()->displayUrl($ref));

        Storage::disk('public')->put('legacy/old.txt', 'old file');
        $this->assertTrue($this->files()->exists('legacy/old.txt'));
        $this->assertSame('old file', $this->files()->read('legacy/old.txt'));
        $this->assertSame('old file', $this->files()->get('legacy/old.txt'));

        $this->assertFalse($this->files()->exists('nowhere/at-all.txt'));
        $this->assertNull($this->files()->read('nowhere/at-all.txt'));
    }

    public function test_a_stored_file_can_be_copied_locally_for_tools_that_need_a_path_and_the_copy_is_removed(): void
    {
        $this->files()->put('docs/a.txt', 'hello');
        $seen = null;

        $result = $this->files()->withLocalCopy('s3-uploads:docs/a.txt', function (string $path) use (&$seen) {
            $seen = $path;

            return file_get_contents($path);
        });

        $this->assertSame('hello', $result);
        $this->assertFileDoesNotExist($seen);
        $this->assertNull($this->files()->withLocalCopy('s3-uploads:docs/missing.txt', fn () => 'x'));
    }

    public function test_the_listing_combines_s3_and_older_local_files_newest_first(): void
    {
        $this->files()->put('loan_applications/loan_forms/new.pdf', 'n');
        Storage::disk('public')->put('loan_applications/loan_forms/old.pdf', 'o');

        $names = array_column($this->files()->listFiles('loan_applications/loan_forms'), 'name');

        $this->assertEqualsCanonicalizing(['new.pdf', 'old.pdf'], $names);
    }

    public function test_the_upload_endpoints_store_in_s3_and_the_returned_link_opens_a_signed_url(): void
    {
        $tenant = Tenant::create();

        $name = $this->post('/upload-file', ['file' => UploadedFile::fake()->create('Receipt 1.pdf', 5, 'application/pdf')])
            ->assertOk()->json('file');
        $this->assertMatchesRegularExpression('#^/uploads/\d+_Receipt_1\.pdf$#', $name);
        Storage::disk('s3-uploads')->assertExists('uploads/' . basename($name));
        $this->assertFileDoesNotExist(public_path('uploads/' . basename($name)));

        $many = $this->post('/upload-files', ['files' => [UploadedFile::fake()->image('a.png'), UploadedFile::fake()->image('b.png')]])->assertOk()->json('files');
        $this->assertCount(2, $many);
        foreach ($many as $link) {
            Storage::disk('s3-uploads')->assertExists('uploads/' . basename($link));
        }

        $this->get($name)->assertRedirect(route('login'));
        $this->actingAs($tenant->user)->get($name)->assertRedirect('https://signed.example/uploads/' . basename($name));
        $this->get('/uploads/not-there.pdf')->assertNotFound();
    }

    public function test_deleting_an_upload_only_reaches_the_uploads_folder(): void
    {
        $tenant = Tenant::create();
        $this->files()->put('uploads/keep.pdf', 'x');
        $this->files()->put('private/secret.pdf', 'y');

        $this->actingAs($tenant->user)->post('/upload-file/delete', ['uuid' => '../private/secret.pdf']);
        Storage::disk('s3-uploads')->assertExists('private/secret.pdf');

        $this->actingAs($tenant->user)->post('/upload-file/delete', ['uuid' => 'keep.pdf']);
        Storage::disk('s3-uploads')->assertMissing('uploads/keep.pdf');
    }

    public function test_a_generated_export_is_kept_in_s3_and_handed_back_as_a_signed_link_with_no_scratch_file_left(): void
    {
        $tenant = Tenant::create();
        $before = glob(sys_get_temp_dir() . '/export_*') ?: [];

        // Not autoloaded (its namespace does not match its folder, and nothing calls it yet): load it by hand.
        require_once app_path('Http/Helpers/DataExporter.php');
        $url = \App\Helpers\DataExporter::export('companies', ['id', 'company_name'], [], 'csv');

        $this->assertStringStartsWith('https://signed.example/exports/companies_', $url);
        $key = substr($url, strlen('https://signed.example/'));
        Storage::disk('s3-uploads')->assertExists($key);
        $this->assertStringContainsString('company_name', Storage::disk('s3-uploads')->get($key));
        $this->assertSame([], array_diff(glob(sys_get_temp_dir() . '/export_*') ?: [], $before), 'the scratch file is removed');
        $this->assertNotNull($tenant);
    }

    public function test_an_old_ledger_report_on_local_disk_and_a_new_one_in_s3_both_read(): void
    {
        $controller = app(\App\Http\Controllers\AccountController::class);
        $read = new \ReflectionMethod($controller, 'readReportFile');

        $this->files()->putGenerated('ledger_reports/ledger_report_1.json', '{"new":true}');
        $legacy = tempnam(sys_get_temp_dir(), 'ledger_old_');
        file_put_contents($legacy, '{"old":true}');

        $this->assertSame('{"new":true}', $read->invoke($controller, 's3-uploads:ledger_reports/ledger_report_1.json'));
        $this->assertSame('{"old":true}', $read->invoke($controller, $legacy));
        $this->assertNull($read->invoke($controller, 's3-uploads:ledger_reports/missing.json'));
        $this->assertNull($read->invoke($controller, ''));
        @unlink($legacy);
    }
}
