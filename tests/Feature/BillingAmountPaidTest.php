<?php

namespace Tests\Feature;

use App\Models\Billing;
use App\Models\Plan;
use App\Models\User;
use Tests\Concerns\RefreshesTestDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Regression test for BillingController: every write to `billings`
 * (changePlan, updateBillingTerm, canRenewPlan, renewPlan) referenced
 * 'paid_principal', which is not a billings column at all (it exists on
 * loans/schedules — a copy-paste from the unrelated loan-repayment domain)
 * — every one of those calls has always thrown "Column not found:
 * paid_principal". Separately, billings.amount_paid is NOT NULL with no
 * default and nothing in the flow (including the Paystack success callback)
 * ever set it, which would throw "Column 'amount_paid' cannot be null" once
 * the first bug was fixed.
 *
 * Two things had to be fixed together for amount_paid: the controller
 * passing it, AND amount_paid being in Billing::$fillable — mass-assignment
 * silently drops an unlisted key even when the controller does supply it,
 * which would have made the controller-only fix a no-op.
 */
class BillingAmountPaidTest extends TestCase
{
    use RefreshesTestDatabase;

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

    public function test_billing_can_be_created_with_the_controllers_updateOrCreate_payload(): void
    {
        $user = new User([
            'first_name' => 'Billing',
            'last_name' => 'Tester',
            'email' => 'billing-tester+' . uniqid() . '@example.com',
        ]);
        $user->password = bcrypt('secret');
        $user->save();

        // Plan::create() isn't used anywhere in the app (plans are seeded, not
        // admin-created) and Plan has no $fillable — insert directly rather
        // than trip an unrelated mass-assignment guard in this test.
        $planId = DB::table('plans')->insertGetId([
            'plan_name' => 'Test Plan',
            'plan_amount' => 5000,
            'currency' => 'NGN',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $plan = Plan::find($planId);

        // Mirrors the fixed payload shape shared by changePlan() /
        // updateBillingTerm() / canRenewPlan() / renewPlan() — no
        // paid_principal (not a real column), amount_paid always present.
        $billing = Billing::updateOrCreate(
            ['user_id' => $user->id],
            [
                'plan_id' => $plan->id,
                'expiry_date' => now()->addMonth(),
                'payment_status' => 'pending',
                'amount_paid' => 0,
            ]
        );

        $this->assertNotNull($billing->id);
        $this->assertSame('0.00', DB::table('billings')->where('id', $billing->id)->value('amount_paid'));
    }

    public function test_renewing_reads_the_plan_price_not_the_nonexistent_paid_principal_column(): void
    {
        $user = new User([
            'first_name' => 'Billing',
            'last_name' => 'Tester',
            'email' => 'billing-tester+' . uniqid() . '@example.com',
        ]);
        $user->password = bcrypt('secret');
        $user->save();

        $planId = DB::table('plans')->insertGetId([
            'plan_name' => 'Renewal Plan',
            'plan_amount' => 7500,
            'currency' => 'NGN',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('billings')->insert([
            'user_id' => $user->id,
            'plan_id' => $planId,
            'expiry_date' => now()->addDays(3),
            'payment_status' => 'pending',
            'amount_paid' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Mirrors renewPlan()'s corrected lookup.
        $currentPlan = Billing::where('user_id', $user->id)->with('plan')->latest()->first();
        $paymentAmount = $currentPlan->plan->plan_amount ?? 0;

        $this->assertSame('7500.00', (string) $paymentAmount);
    }
}
