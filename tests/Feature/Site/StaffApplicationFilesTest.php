<?php

namespace Tests\Feature\Site;

use App\Services\FileUploadService;
use Illuminate\Support\Facades\DB;
use Mockery\MockInterface;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\Support\Tenant;
use Tests\TestCase;

/** Files an applicant uploads are stored in S3 as "s3-uploads:…" references; staff must be sent to a signed S3 link, not /storage/. */
class StaffApplicationFilesTest extends TestCase
{
    use RefreshesTestDatabase;

    public function test_staff_get_signed_links_for_s3_uploads_on_the_application_screens(): void
    {
        $tenant = Tenant::create();
        $this->mock(FileUploadService::class, function (MockInterface $m) {
            $m->shouldReceive('displayUrl')->andReturnUsing(fn ($v) => $v ? 'https://signed.example/' . $v : null);
        });

        $id = DB::table('loan_applications')->insertGetId([
            'first_name' => 'Ada', 'last_name' => 'Obi', 'status' => 'pending', 'loan_type' => 'Public Sector', 'company_id' => $tenant->companyId,
            'photo' => 's3-uploads:loan_applications/photos/p.jpg',
            'id_card' => 's3-uploads:loan_applications/id_cards/i.jpg',
            'payslip' => 's3-uploads:loan_applications/payslips/YePkSbEaqJcklGHkAwo0Il5QIBvJEKUS1PpPcRlr.pdf',
            'bank_statement' => 's3-uploads:loan_applications/bank_statements/b.pdf',
            'other_files' => json_encode(['s3-uploads:loan_applications/other_files/o1.pdf', 's3-uploads:loan_applications/other_files/o2.pdf']),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('loan_files')->insert(['loan_id' => $id, 'field_key' => 'guarantee', 'file' => 's3-uploads:loan_docs/g.pdf', 'company_id' => $tenant->companyId, 'branch_id' => $tenant->branchId, 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($tenant->user);

        $application = \App\Models\LoanApplication::withoutGlobalScopes()->find($id);
        $pages = [
            '/borrowers/loan_application' => fn () => $this->get("/borrowers/loan_application?application_id={$id}")->assertOk()->getContent(),
            // The staff-assisted form needs a Sales Department Manager to exist; render it directly.
            '/loan-applications' => fn () => view('apply', ['loan_officers' => collect(), 'loan_products' => collect(), 'application' => $application])->render(),
        ];

        foreach ($pages as $url => $render) {
            $html = $render();

            $this->assertStringNotContainsString('/storage/s3-uploads:', $html, $url);
            foreach (['payslips/YePkSbEaqJcklGHkAwo0Il5QIBvJEKUS1PpPcRlr.pdf', 'other_files/o1.pdf', 'other_files/o2.pdf', 'id_cards/i.jpg'] as $file) {
                $this->assertStringContainsString("https://signed.example/s3-uploads:loan_applications/{$file}", $html, "{$url}: {$file}");
            }
        }
    }
}
