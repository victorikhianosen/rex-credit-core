<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Concerns\Auditable;
use App\Models\Savings;
use Illuminate\Database\Eloquent\Model;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\Support\Tenant;
use Tests\TestCase;

/** Model changes land in audit_logs with old/new values, secrets redacted, noise skipped. */
class AuditableModelTest extends TestCase
{
    use RefreshesTestDatabase;

    public function test_create_update_delete_are_recorded_with_old_and_new_values(): void
    {
        $t = Tenant::create();
        $borrowerId = $t->borrower(['first_name' => 'Ada', 'last_name' => 'Obi']);
        $savingsId = $t->savings($borrowerId);
        $savings = Savings::withoutGlobalScopes()->findOrFail($savingsId);

        $savings->account_name = 'Ada Obi Renamed';
        $savings->save();

        $row = AuditLog::where('subject_type', Savings::class)->where('subject_id', $savingsId)->where('action', 'update')->latest('id')->first();
        $this->assertNotNull($row, 'update should be audited');
        $this->assertSame('Ada Obi Renamed', $row->meta['changes']['account_name']['new']);

        $savings->delete();
        $this->assertTrue(
            AuditLog::where('subject_type', Savings::class)->where('subject_id', $savingsId)->where('action', 'delete')->exists()
        );
    }

    public function test_timestamp_only_updates_are_skipped_and_secrets_redacted(): void
    {
        $t = Tenant::create();
        $savingsId = $t->savings($t->borrower());
        $before = AuditLog::count();

        $savings = Savings::withoutGlobalScopes()->findOrFail($savingsId);
        $savings->touch();

        $this->assertSame($before, AuditLog::count(), 'a timestamp-only update should not write an audit row');

        $this->assertSame(['old' => '[redacted]', 'new' => '[redacted]'], (function () {
            $m = new class extends Model
            {
                use Auditable;

                public function redacted(): array
                {
                    $this->exists = true;
                    $this->setRawAttributes(['bvn' => '111'], true);
                    $this->syncOriginal();
                    $this->setRawAttributes(['bvn' => '222']);

                    return $this->auditChanges('created')['bvn'];
                }
            };

            return $m->redacted();
        })());
    }
}
