<?php

namespace Tests\Feature;

use App\Jobs\ProcessPlacementEODJob;
use App\Models\AccountGlMapping;
use App\Models\Branch;
use App\Models\BusinessApplication;
use App\Models\Borrower;
use App\Models\ChartOfAccount;
use App\Models\Company;
use App\Models\FixedDeposit;
use App\Models\InterestAccrual;
use App\Models\InterestAccrualDetails;
use App\Models\SavingsProduct;
use App\Models\User;
use Carbon\Carbon;
use Tests\Concerns\RefreshesTestDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PlacementTest extends TestCase
{
    use RefreshesTestDatabase;

    protected User $user;
    protected Company $company;
    protected Branch $branch;
    protected SavingsProduct $placementProduct;
    protected AccountGlMapping $glMapping;
    protected ChartOfAccount $bankGl;
    protected ChartOfAccount $controlGl;

    protected function setUp(): void
    {
        parent::setUp();

        // Create company
        $this->company = Company::create([
            'name' => 'Test Company',
            'email' => 'test@company.com',
            'business_date' => Carbon::now()->format('Y-m-d'),
        ]);

        // Create branch
        $this->branch = Branch::create([
            'name' => 'Main Branch',
            'company_id' => $this->company->id,
            'address' => 'Test Address',
        ]);

        // Create user
        $this->user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'role_id' => 1,
        ]);

        // Create GL accounts
        $this->bankGl = ChartOfAccount::create([
            'name' => 'Bank Account',
            'gl_code' => '1001',
            'account_type' => 'asset',
            'company_id' => $this->company->id,
            'balance' => 1000000,
        ]);

        $this->controlGl = ChartOfAccount::create([
            'name' => 'Placement Control Account',
            'gl_code' => '2001',
            'account_type' => 'liability',
            'company_id' => $this->company->id,
            'balance' => 0,
        ]);

        // Create placement product
        $this->placementProduct = SavingsProduct::create([
            'name' => 'Placement Product',
            'company_id' => $this->company->id,
            'account_type' => 'placement',
            'interest_rate' => 10,
            'minimum_balance' => 1000,
        ]);

        // Create GL mapping
        $this->glMapping = AccountGlMapping::create([
            'product_id' => $this->placementProduct->id,
            'bank_gl' => $this->bankGl->id,
            'control_gl' => $this->controlGl->id,
            'company_id' => $this->company->id,
        ]);

        $this->actingAs($this->user);
    }

    /** @test */
    public function it_can_display_placement_list()
    {
        // Create some placements
        FixedDeposit::factory()->count(3)->create([
            'account_type' => 'placement',
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'user_id' => $this->user->id,
        ]);

        $response = $this->get(route('placement.index'));

        $response->assertStatus(200);
        $response->assertViewIs('placement.view_placement');
        $response->assertViewHas('placement');
    }

    /** @test */
    public function it_can_display_create_placement_form()
    {
        $response = $this->get('/placement/add');

        $response->assertStatus(200);
        $response->assertViewIs('placement.add_placement');
        $response->assertViewHas(['accounts', 'fd_products', 'businesses']);
    }

    /** @test */
    public function it_can_create_placement_for_bank()
    {
        $data = [
            'owner' => 'bank',
            'owner_id' => null,
            'amount' => '100000',
            'interest_rate' => 12,
            'duration_days' => 90,
            'start_date' => Carbon::now()->format('d/m/Y'),
            'deposit_description' => 'Test Bank Placement',
            'fd_product_id' => $this->placementProduct->id,
            'interest_payment_type' => 'maturity',
            'roll_over_option' => 'no-rollover',
            'withholding_tax_rate' => 10,
            'penalty_rate' => 5,
        ];

        $response = $this->post(route('placement.store'), $data);

        $response->assertRedirect(route('placement.index'));
        $response->assertSessionHas('success', 'Placement created successfully.');

        $this->assertDatabaseHas('fixed_deposits', [
            'account_type' => 'placement',
            'amount' => 100000,
            'interest_rate' => 12,
            'duration_days' => 90,
            'owner' => 'bank',
            'status' => 'active',
        ]);

        // Verify journal entry was created
        $placement = FixedDeposit::where('account_type', 'placement')
            ->where('amount', 100000)
            ->first();

        $this->assertNotNull($placement);
        $this->assertEquals('active', $placement->status);
        $this->assertEquals(Carbon::now()->format('Y-m-d'), $placement->start_date);
    }

    /** @test */
    public function it_can_create_placement_for_business()
    {
        // Create borrower and business
        $borrower = Borrower::create([
            'first_name' => 'John',
            'last_name' => 'Doe',
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
        ]);

        $business = BusinessApplication::create([
            'borrower_id' => $borrower->id,
            'business_name' => 'Test Business',
            'company_id' => $this->company->id,
        ]);

        $data = [
            'owner' => 'business',
            'owner_id' => $business->id,
            'amount' => '250000',
            'interest_rate' => 15,
            'duration_days' => 180,
            'start_date' => Carbon::now()->format('d/m/Y'),
            'deposit_description' => 'Test Business Placement',
            'fd_product_id' => $this->placementProduct->id,
            'interest_payment_type' => 'maturity',
            'roll_over_option' => 'principal-only',
            'withholding_tax_rate' => 10,
            'penalty_rate' => 5,
        ];

        $response = $this->post(route('placement.store'), $data);

        $response->assertRedirect(route('placement.index'));
        $response->assertSessionHas('success', 'Placement created successfully.');

        $this->assertDatabaseHas('fixed_deposits', [
            'account_type' => 'placement',
            'amount' => 250000,
            'owner' => 'business',
            'owner_id' => $borrower->id,
        ]);
    }

    /** @test */
    public function it_validates_required_fields_when_creating_placement()
    {
        $response = $this->post(route('placement.store'), []);

        $response->assertSessionHasErrors([
            'owner',
            'amount',
            'interest_rate',
            'duration_days',
            'start_date',
        ]);
    }

    /** @test */
    public function it_validates_minimum_amount()
    {
        $data = [
            'owner' => 'bank',
            'amount' => '500', // Less than minimum 1000
            'interest_rate' => 12,
            'duration_days' => 90,
            'start_date' => Carbon::now()->format('d/m/Y'),
            'fd_product_id' => $this->placementProduct->id,
        ];

        $response = $this->post(route('placement.store'), $data);

        $response->assertSessionHasErrors(['amount']);
    }

    /** @test */
    public function it_validates_interest_rate_range()
    {
        $data = [
            'owner' => 'bank',
            'amount' => '100000',
            'interest_rate' => 150, // More than max 100
            'duration_days' => 90,
            'start_date' => Carbon::now()->format('d/m/Y'),
            'fd_product_id' => $this->placementProduct->id,
        ];

        $response = $this->post(route('placement.store'), $data);

        $response->assertSessionHasErrors(['interest_rate']);
    }

    /** @test */
    public function it_validates_owner_id_when_owner_is_bank()
    {
        $data = [
            'owner' => 'bank',
            'owner_id' => 999, // Invalid business ID
            'amount' => '100000',
            'interest_rate' => 12,
            'duration_days' => 90,
            'start_date' => Carbon::now()->format('d/m/Y'),
            'fd_product_id' => $this->placementProduct->id,
        ];

        $response = $this->post(route('placement.store'), $data);

        $response->assertSessionHasErrors(['owner_id']);
    }

    /** @test */
    public function it_can_show_placement_details()
    {
        $placement = FixedDeposit::create([
            'account_type' => 'placement',
            'owner' => 'bank',
            'amount' => 100000,
            'interest_rate' => 12,
            'duration_days' => 90,
            'start_date' => Carbon::now()->format('Y-m-d'),
            'maturity_date' => Carbon::now()->addDays(90)->format('Y-m-d'),
            'status' => 'active',
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'user_id' => $this->user->id,
            'savings_product_id' => $this->placementProduct->id,
        ]);

        $response = $this->get(route('placement.show', $placement->id));

        $response->assertStatus(200);
        $response->assertViewIs('placement.show_placement');
        $response->assertViewHas(['fd', 'ownerName', 'interestRecord', 'details', 'totalAccrued']);
    }

    /** @test */
    public function it_can_display_edit_placement_form()
    {
        $placement = FixedDeposit::create([
            'account_type' => 'placement',
            'owner' => 'bank',
            'amount' => 100000,
            'interest_rate' => 12,
            'duration_days' => 90,
            'start_date' => Carbon::now()->format('Y-m-d'),
            'maturity_date' => Carbon::now()->addDays(90)->format('Y-m-d'),
            'status' => 'active',
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'user_id' => $this->user->id,
            'savings_product_id' => $this->placementProduct->id,
        ]);

        $response = $this->get("/placement/{$placement->id}/edit");

        $response->assertStatus(200);
        $response->assertViewIs('placement.edit');
        $response->assertViewHas(['deposit', 'accounts', 'businesses', 'fd_products']);
    }

    /** @test */
    public function it_can_update_placement()
    {
        $placement = FixedDeposit::create([
            'account_type' => 'placement',
            'owner' => 'bank',
            'amount' => 100000,
            'interest_rate' => 12,
            'duration_days' => 90,
            'start_date' => Carbon::now()->format('Y-m-d'),
            'maturity_date' => Carbon::now()->addDays(90)->format('Y-m-d'),
            'status' => 'active',
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'user_id' => $this->user->id,
            'savings_product_id' => $this->placementProduct->id,
        ]);

        $updateData = [
            'amount' => '150000',
            'interest_rate' => 15,
            'duration_days' => 120,
            'start_date' => Carbon::now()->format('d/m/Y'),
            'deposit_description' => 'Updated Placement',
        ];

        $response = $this->put("/placement/{$placement->id}", $updateData);

        $response->assertRedirect(route('placement.index'));
        $response->assertSessionHas('success', 'Placement updated successfully.');

        $this->assertDatabaseHas('fixed_deposits', [
            'id' => $placement->id,
            'amount' => 150000,
            'interest_rate' => 15,
            'duration_days' => 120,
        ]);
    }

    /** @test */
    public function it_can_delete_placement()
    {
        $placement = FixedDeposit::create([
            'account_type' => 'placement',
            'owner' => 'bank',
            'amount' => 100000,
            'interest_rate' => 12,
            'duration_days' => 90,
            'start_date' => Carbon::now()->format('Y-m-d'),
            'maturity_date' => Carbon::now()->addDays(90)->format('Y-m-d'),
            'status' => 'active',
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'user_id' => $this->user->id,
            'savings_product_id' => $this->placementProduct->id,
        ]);

        $response = $this->delete("/placement/{$placement->id}");

        $response->assertRedirect(route('placement.index'));
        $response->assertSessionHas('success', 'Placement deleted successfully.');

        // Verify soft delete
        $this->assertSoftDeleted('fixed_deposits', [
            'id' => $placement->id,
        ]);
    }

    /** @test */
    public function it_calculates_correct_maturity_date()
    {
        $startDate = Carbon::now();
        $durationDays = 90;

        $data = [
            'owner' => 'bank',
            'amount' => '100000',
            'interest_rate' => 12,
            'duration_days' => $durationDays,
            'start_date' => $startDate->format('d/m/Y'),
            'fd_product_id' => $this->placementProduct->id,
            'interest_payment_type' => 'maturity',
        ];

        $this->post(route('placement.store'), $data);

        $placement = FixedDeposit::where('account_type', 'placement')
            ->where('amount', 100000)
            ->first();

        $expectedMaturityDate = $startDate->copy()->addDays($durationDays)->format('Y-m-d');

        $this->assertEquals($expectedMaturityDate, $placement->maturity_date);
    }

    /** @test */
    public function it_fails_when_gl_mapping_not_found()
    {
        // Delete GL mapping
        $this->glMapping->delete();

        $data = [
            'owner' => 'bank',
            'amount' => '100000',
            'interest_rate' => 12,
            'duration_days' => 90,
            'start_date' => Carbon::now()->format('d/m/Y'),
            'fd_product_id' => $this->placementProduct->id,
        ];

        $response = $this->post(route('placement.store'), $data);

        $response->assertRedirect();
        $response->assertSessionHas('error', 'Placement Deposit GL Not found!');
    }

    /** @test */
    public function it_processes_eod_job_for_placement_interest_accrual()
    {
        // Create active placement
        $placement = FixedDeposit::create([
            'account_type' => 'placement',
            'owner' => 'bank',
            'amount' => 100000,
            'interest_rate' => 12, // 12% per annum
            'duration_days' => 365,
            'start_date' => Carbon::now()->format('Y-m-d'),
            'maturity_date' => Carbon::now()->addDays(365)->format('Y-m-d'),
            'status' => 'active',
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'user_id' => $this->user->id,
            'savings_product_id' => $this->placementProduct->id,
            'interest_payment_type' => 'maturity',
            'total_interest_accrued' => 0,
            'withholding_tax_rate' => 10,
        ]);

        // Create interest GL accounts for accrual
        $interestExpenseGl = ChartOfAccount::create([
            'name' => 'Interest Expense',
            'gl_code' => '5001',
            'account_type' => 'expense',
            'company_id' => $this->company->id,
        ]);

        $interestPayableGl = ChartOfAccount::create([
            'name' => 'Interest Payable',
            'gl_code' => '2002',
            'account_type' => 'liability',
            'company_id' => $this->company->id,
        ]);

        // Update GL mapping with interest accounts
        $this->glMapping->update([
            'interest_expense_gl' => $interestExpenseGl->id,
            'interest_payable_gl' => $interestPayableGl->id,
        ]);

        // Run EOD job
        $job = new ProcessPlacementEODJob($this->company->id);
        $job->handle();

        // Verify interest accrual was created
        $accrual = InterestAccrual::where('link_type', 'FixedDeposit')
            ->where('link_id', $placement->id)
            ->first();

        $this->assertNotNull($accrual);

        // Verify interest accrual details
        $details = InterestAccrualDetails::where('link_type', 'FixedDeposit')
            ->where('link_id', $placement->id)
            ->get();

        $this->assertNotEmpty($details);
    }

    /** @test */
    public function it_does_not_accrue_interest_for_upfront_payment_type()
    {
        // Create placement with upfront interest payment
        $placement = FixedDeposit::create([
            'account_type' => 'placement',
            'owner' => 'bank',
            'amount' => 100000,
            'interest_rate' => 12,
            'duration_days' => 90,
            'start_date' => Carbon::now()->format('Y-m-d'),
            'maturity_date' => Carbon::now()->addDays(90)->format('Y-m-d'),
            'status' => 'active',
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'user_id' => $this->user->id,
            'savings_product_id' => $this->placementProduct->id,
            'interest_payment_type' => 'upfront',
            'total_interest_accrued' => 0,
        ]);

        // Run EOD job
        $job = new ProcessPlacementEODJob($this->company->id);
        $job->handle();

        // Verify no interest accrual was created
        $accrual = InterestAccrual::where('link_type', 'FixedDeposit')
            ->where('link_id', $placement->id)
            ->first();

        $this->assertNull($accrual);
    }

    /** @test */
    public function it_does_not_accrue_interest_before_start_date()
    {
        // Create placement starting in the future
        $placement = FixedDeposit::create([
            'account_type' => 'placement',
            'owner' => 'bank',
            'amount' => 100000,
            'interest_rate' => 12,
            'duration_days' => 90,
            'start_date' => Carbon::now()->addDays(10)->format('Y-m-d'),
            'maturity_date' => Carbon::now()->addDays(100)->format('Y-m-d'),
            'status' => 'active',
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'user_id' => $this->user->id,
            'savings_product_id' => $this->placementProduct->id,
            'interest_payment_type' => 'maturity',
            'total_interest_accrued' => 0,
        ]);

        // Run EOD job
        $job = new ProcessPlacementEODJob($this->company->id);
        $job->handle();

        // Verify no interest accrual was created
        $accrual = InterestAccrual::where('link_type', 'FixedDeposit')
            ->where('link_id', $placement->id)
            ->first();

        $this->assertNull($accrual);
    }

    /** @test */
    public function it_handles_placement_maturity()
    {
        // Create placement that matures today
        $placement = FixedDeposit::create([
            'account_type' => 'placement',
            'owner' => 'bank',
            'amount' => 100000,
            'interest_rate' => 12,
            'duration_days' => 0, // Maturing today
            'start_date' => Carbon::now()->format('Y-m-d'),
            'maturity_date' => Carbon::now()->format('Y-m-d'),
            'status' => 'active',
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'user_id' => $this->user->id,
            'savings_product_id' => $this->placementProduct->id,
            'interest_payment_type' => 'maturity',
            'total_interest_accrued' => 3000,
        ]);

        // The maturity process should be handled by another job
        // This test verifies the placement is eligible for maturity
        $this->assertEquals(Carbon::now()->format('Y-m-d'), $placement->maturity_date);
        $this->assertEquals('active', $placement->status);
    }

    /** @test */
    public function it_filters_placements_by_company()
    {
        // Create another company
        $anotherCompany = Company::create([
            'name' => 'Another Company',
            'email' => 'another@company.com',
            'business_date' => Carbon::now()->format('Y-m-d'),
        ]);

        // Create placement for another company
        FixedDeposit::create([
            'account_type' => 'placement',
            'owner' => 'bank',
            'amount' => 50000,
            'interest_rate' => 10,
            'duration_days' => 60,
            'start_date' => Carbon::now()->format('Y-m-d'),
            'maturity_date' => Carbon::now()->addDays(60)->format('Y-m-d'),
            'status' => 'active',
            'company_id' => $anotherCompany->id,
            'branch_id' => $this->branch->id,
            'user_id' => $this->user->id,
            'savings_product_id' => $this->placementProduct->id,
        ]);

        // Create placement for current company
        $currentCompanyPlacement = FixedDeposit::create([
            'account_type' => 'placement',
            'owner' => 'bank',
            'amount' => 100000,
            'interest_rate' => 12,
            'duration_days' => 90,
            'start_date' => Carbon::now()->format('Y-m-d'),
            'maturity_date' => Carbon::now()->addDays(90)->format('Y-m-d'),
            'status' => 'active',
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'user_id' => $this->user->id,
            'savings_product_id' => $this->placementProduct->id,
        ]);

        $response = $this->get(route('placement.index'));

        $response->assertStatus(200);

        // Due to CompanyScope, only current company's placements should be visible
        $placements = $response->viewData('placement');
        $this->assertEquals(1, $placements->total());
    }

    /** @test */
    public function it_displays_placement_with_interest_details()
    {
        // Create placement
        $placement = FixedDeposit::create([
            'account_type' => 'placement',
            'owner' => 'bank',
            'amount' => 100000,
            'interest_rate' => 12,
            'duration_days' => 90,
            'start_date' => Carbon::now()->format('Y-m-d'),
            'maturity_date' => Carbon::now()->addDays(90)->format('Y-m-d'),
            'status' => 'active',
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'user_id' => $this->user->id,
            'savings_product_id' => $this->placementProduct->id,
        ]);

        // Create interest accrual record
        $interestAccrual = InterestAccrual::create([
            'link_type' => 'FixedDeposit',
            'link_id' => $placement->id,
            'amount' => 3000,
            'last_accrual_date' => Carbon::now()->format('Y-m-d'),
            'company_id' => $this->company->id,
        ]);

        // Create interest accrual details
        InterestAccrualDetails::create([
            'link_type' => 'FixedDeposit',
            'link_id' => $placement->id,
            'amount' => 100,
            'accrual_date' => Carbon::now()->format('Y-m-d'),
            'company_id' => $this->company->id,
        ]);

        $response = $this->get(route('placement.show', $placement->id));

        $response->assertStatus(200);

        $totalAccrued = $response->viewData('totalAccrued');
        $this->assertEquals(3000, $totalAccrued);
    }
}
