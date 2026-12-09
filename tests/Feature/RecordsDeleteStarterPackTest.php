<?php

namespace Tests\Feature;

use App\Support\PermissionBlocks;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\TestCase;

/** records_delete is Super Admin only: no role template may pre-check it, not even Admin ("every module"). */
class RecordsDeleteStarterPackTest extends TestCase
{
    use RefreshesTestDatabase;

    public function test_records_delete_is_not_in_any_starter_pack(): void
    {
        DB::table('permissions')->updateOrInsert(
            ['value' => 'records_delete'],
            ['name' => 'Records', 'description' => 'Records — Delete', 'created_at' => now(), 'updated_at' => now()]
        );

        foreach (PermissionBlocks::all() as $role => $slugs) {
            $this->assertNotContains('records_delete', $slugs, "$role starter pack must not include records_delete");
        }
    }
}
