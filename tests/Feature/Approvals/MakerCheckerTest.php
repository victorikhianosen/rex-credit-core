<?php

namespace Tests\Feature\Approvals;

use App\Models\ApprovalPolicy;
use App\Models\PendingAction;
use App\Models\User;
use App\Services\Approvals\AbstractApprovalExecutor;
use App\Services\Approvals\ActionRegistry;
use App\Services\Approvals\ApprovalGate;
use App\Services\Approvals\Exceptions\PayloadIntegrityException;
use App\Services\Approvals\Exceptions\SeparationOfDutyException;
use Tests\Concerns\RefreshesTestDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Phase 0 framework tests — docs/maker-checker-plan.md. Uses an in-memory
 * "test.echo" executor registered at runtime; no real action is enrolled.
 *
 * RefreshesTestDatabase builds the *_test database from the schema dump plus
 * newer migrations and rolls each test back; the setUp guard still refuses to
 * run against anything that is not a *_phpunit / *_test database.
 */
class MakerCheckerTest extends TestCase
{
    use RefreshesTestDatabase;

    private const KEY = 'test.echo';

    private const APPROVE_PERM = 'test_echo_approve';

    protected function setUp(): void
    {
        parent::setUp();

        $database = (string) DB::connection()->getDatabaseName();
        if (! preg_match('/_(phpunit|test)$/', $database)) {
            $this->markTestSkipped("Refusing to write to '{$database}': point phpunit.xml DB_DATABASE at a dedicated *_phpunit / *_test database.");
        }
        if (! Schema::hasTable('pending_actions') || ! Schema::hasTable('approval_policies')) {
            $this->markTestSkipped("'{$database}' is missing the maker-checker tables — run the migrations against it first.");
        }

        // notifications is MyISAM in the shared schema, so its writes would survive the rollback.
        Notification::fake();
        config(['approvals.enabled' => true]);
        TestEchoExecutor::$runs = 0;
        $this->app->make(ActionRegistry::class)->register(new TestEchoExecutor);
    }

    private function gate(): ApprovalGate
    {
        return $this->app->make(ApprovalGate::class);
    }

    private function makeUser(int $companyId, bool $canApprove = false): User
    {
        $user = User::forceCreate([
            'first_name' => 'T', 'last_name' => 'U',
            'email' => uniqid('u', true).'@example.com',
            'password' => bcrypt('secret'),
            'company_id' => $companyId,
        ]);

        $roleId = DB::table('roles')->insertGetId([
            'role_name' => 'Role '.$user->id, 'company_id' => $companyId, 'permissions' => '',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        if ($canApprove) {
            $permId = DB::table('permissions')->where('value', self::APPROVE_PERM)->value('id')
                ?: DB::table('permissions')->insertGetId([
                    'name' => 'Maker Checker', 'description' => 'Test Echo Approve', 'value' => self::APPROVE_PERM,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            DB::table('role_permissions')->insert(['role_id' => $roleId, 'permission_id' => $permId]);
        }

        DB::table('staffs')->insert([
            'user_id' => $user->id, 'company_id' => $companyId, 'branch_id' => 1,
            'role_id' => $roleId, 'email' => $user->email,
            'first_name' => 'T', 'last_name' => 'U',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return $user->fresh();
    }

    private function enablePolicy(array $overrides = []): ApprovalPolicy
    {
        return ApprovalPolicy::create(array_merge([
            'action_key' => self::KEY, 'company_id' => null, 'tier' => 'tier1',
            'enabled' => true, 'min_amount' => 0, 'approvals_required' => 1,
            'approver_permission' => self::APPROVE_PERM, 'ttl_hours' => 72,
        ], $overrides));
    }

    /* ------------------------------------------------------------------ */

    public function test_master_switch_off_lets_action_proceed_uncaptured(): void
    {
        config(['approvals.enabled' => false]);
        $this->enablePolicy();
        $this->actingAs($this->makeUser(1));

        $result = $this->gate()->guard(self::KEY, ['x' => 1]);

        $this->assertTrue($result->proceed);
        $this->assertSame(0, PendingAction::withoutGlobalScopes()->where('action_key', self::KEY)->count());
    }

    public function test_unenrolled_action_proceeds(): void
    {
        $this->actingAs($this->makeUser(1));
        // no policy row

        $this->assertTrue($this->gate()->guard(self::KEY, ['x' => 1])->proceed);
        $this->assertSame(0, PendingAction::withoutGlobalScopes()->where('action_key', self::KEY)->count());
    }

    public function test_enabled_action_is_captured_not_executed(): void
    {
        $this->enablePolicy();
        $maker = $this->makeUser(1);
        $this->actingAs($maker);

        $result = $this->gate()->guard(self::KEY, ['amount' => 5000, 'note' => 'hi']);

        $this->assertFalse($result->proceed);
        $this->assertNotNull($result->pendingAction);
        $this->assertSame(PendingAction::STATUS_PENDING, $result->pendingAction->status);
        $this->assertSame((int) $maker->id, (int) $result->pendingAction->maker_id);
        $this->assertSame(0, TestEchoExecutor::$runs, 'executor must not run at capture time');
        $this->assertDatabaseHas('pending_action_events', [
            'pending_action_id' => $result->pendingAction->id, 'event' => 'created',
        ]);
    }

    public function test_below_threshold_proceeds_single_actor(): void
    {
        $this->enablePolicy(['min_amount' => 10000]);
        $this->actingAs($this->makeUser(1));

        $this->assertTrue($this->gate()->guard(self::KEY, ['amount' => 999])->proceed);
        $this->assertSame(0, PendingAction::withoutGlobalScopes()->where('action_key', self::KEY)->count());
    }

    public function test_maker_cannot_approve_their_own_action(): void
    {
        $this->enablePolicy();
        $maker = $this->makeUser(1, canApprove: true);
        $this->actingAs($maker);
        $action = $this->gate()->guard(self::KEY, ['amount' => 5000])->pendingAction;

        $this->expectException(SeparationOfDutyException::class);
        $this->gate()->approve($action, $maker, 'looks fine to me');
    }

    public function test_checker_without_permission_is_rejected(): void
    {
        $this->enablePolicy();
        $this->actingAs($maker = $this->makeUser(1));
        $action = $this->gate()->guard(self::KEY, ['amount' => 5000])->pendingAction;

        $checker = $this->makeUser(1, canApprove: false);

        $this->expectException(SeparationOfDutyException::class);
        $this->gate()->approve($action, $checker, 'approving');
    }

    public function test_valid_checker_approves_and_action_executes(): void
    {
        $this->enablePolicy();
        $this->actingAs($this->makeUser(1));
        $action = $this->gate()->guard(self::KEY, ['amount' => 5000, 'ref' => 'R1'])->pendingAction;

        $checker = $this->makeUser(1, canApprove: true);
        $updated = $this->gate()->approve($action, $checker, 'verified against source doc');

        $this->assertSame(PendingAction::STATUS_EXECUTED, $updated->status);
        $this->assertSame(1, TestEchoExecutor::$runs);
        $this->assertSame(['R1'], [$updated->execution_result['echo']['ref'] ?? null]);
        $this->assertDatabaseHas('pending_action_events', ['pending_action_id' => $action->id, 'event' => 'executed']);
    }

    public function test_reject_does_not_execute(): void
    {
        $this->enablePolicy();
        $this->actingAs($this->makeUser(1));
        $action = $this->gate()->guard(self::KEY, ['amount' => 5000])->pendingAction;

        $checker = $this->makeUser(1, canApprove: true);
        $updated = $this->gate()->reject($action, $checker, 'not authorised by treasury');

        $this->assertSame(PendingAction::STATUS_REJECTED, $updated->status);
        $this->assertSame(0, TestEchoExecutor::$runs);
    }

    public function test_two_of_two_requires_two_distinct_checkers(): void
    {
        $this->enablePolicy(['approvals_required' => 2]);
        $this->actingAs($this->makeUser(1));
        $action = $this->gate()->guard(self::KEY, ['amount' => 5000])->pendingAction;

        $c1 = $this->makeUser(1, canApprove: true);
        $c2 = $this->makeUser(1, canApprove: true);

        $this->gate()->approve($action, $c1, 'first');
        $this->assertSame(PendingAction::STATUS_PENDING, $action->fresh()->status);
        $this->assertSame(0, TestEchoExecutor::$runs);

        $this->gate()->approve($action->fresh(), $c2, 'second');
        $this->assertSame(PendingAction::STATUS_EXECUTED, $action->fresh()->status);
        $this->assertSame(1, TestEchoExecutor::$runs);
    }

    public function test_payload_tamper_fails_integrity_check(): void
    {
        $this->enablePolicy();
        $this->actingAs($this->makeUser(1));
        $action = $this->gate()->guard(self::KEY, ['amount' => 5000])->pendingAction;

        // Tamper directly in the DB, bypassing the model.
        DB::table('pending_actions')->where('id', $action->id)->update([
            'payload' => json_encode(['amount' => 999999]),
            'status' => PendingAction::STATUS_APPROVED,
        ]);

        $this->expectException(PayloadIntegrityException::class);
        $this->gate()->execute($action->fresh());

        $this->assertSame(PendingAction::STATUS_FAILED, $action->fresh()->status);
        $this->assertSame(0, TestEchoExecutor::$runs);
    }

    public function test_expire_stale_marks_past_ttl_pending_as_expired(): void
    {
        $this->enablePolicy();
        $this->actingAs($this->makeUser(1));
        $action = $this->gate()->guard(self::KEY, ['amount' => 5000])->pendingAction;

        DB::table('pending_actions')->where('id', $action->id)
            ->update(['ttl_expires_at' => now()->subDay()]);

        $count = $this->gate()->expireStale();

        $this->assertSame(1, $count);
        $this->assertSame(PendingAction::STATUS_EXPIRED, $action->fresh()->status);
    }
}

/**
 * Runtime-registered fake executor for these tests.
 */
class TestEchoExecutor extends AbstractApprovalExecutor
{
    public static int $runs = 0;

    public function key(): string
    {
        return 'test.echo';
    }

    public function amount(array $payload): ?float
    {
        return isset($payload['amount']) ? (float) $payload['amount'] : null;
    }

    public function summarize(array $payload): string
    {
        return 'Echo test payload';
    }

    public function execute(array $payload, PendingAction $action): array
    {
        self::$runs++;

        return ['ok' => true, 'echo' => $payload];
    }
}
