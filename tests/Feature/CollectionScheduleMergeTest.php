<?php

namespace Tests\Feature;

use App\Models\Loan;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CollectionScheduleMergeTest extends TestCase
{
    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware();
        $this->createTables();

        $this->user = User::create([
            'email' => 'collector@example.com',
            'password' => bcrypt('secret'),
            'company_id' => 7,
        ]);

        $this->actingAs($this->user);
    }

    public function test_it_merges_selected_schedules_into_target_and_preserves_totals(): void
    {
        $loan = $this->createLoan();
        [$s1, $s2, $s3] = $this->createSchedules($loan->id);

        $principalBefore = Schedule::where('loan_id', $loan->id)->sum('loan_amount');
        $interestBefore = Schedule::where('loan_id', $loan->id)->sum('interest_repayment');

        $response = $this->post(
            "/collection_sheets/edit_collection_sheet/" . base64_encode((string) $loan->id) . "/merge",
            [
                'merge_schedule_ids' => [$s1->id, $s2->id],
                'merge_target_schedule_id' => $s3->id,
            ]
        );

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Repayment schedules collapsed successfully.');

        $s1->refresh();
        $s2->refresh();
        $s3->refresh();

        $this->assertSame(0.0, (float) $s1->loan_amount);
        $this->assertSame(0.0, (float) $s1->interest_repayment);
        $this->assertSame(0.0, (float) $s1->due_amount);

        $this->assertSame(0.0, (float) $s2->loan_amount);
        $this->assertSame(0.0, (float) $s2->interest_repayment);
        $this->assertSame(0.0, (float) $s2->due_amount);

        $this->assertSame(600.0, (float) $s3->loan_amount);
        $this->assertSame(60.0, (float) $s3->interest_repayment);
        $this->assertSame(660.0, (float) $s3->due_amount);

        $principalAfter = Schedule::where('loan_id', $loan->id)->sum('loan_amount');
        $interestAfter = Schedule::where('loan_id', $loan->id)->sum('interest_repayment');
        $this->assertSame(round((float) $principalBefore, 2), round((float) $principalAfter, 2));
        $this->assertSame(round((float) $interestBefore, 2), round((float) $interestAfter, 2));
    }

    public function test_it_rejects_target_when_also_selected_as_source(): void
    {
        $loan = $this->createLoan();
        [$s1, $s2, $s3] = $this->createSchedules($loan->id);

        $response = $this->from('/collection_sheets/edit_collection_sheet/' . base64_encode((string) $loan->id))
            ->post(
                "/collection_sheets/edit_collection_sheet/" . base64_encode((string) $loan->id) . "/merge",
                [
                    'merge_schedule_ids' => [$s1->id, $s3->id],
                    'merge_target_schedule_id' => $s3->id,
                ]
            );

        $response->assertSessionHasErrors(['merge_target_schedule_id']);

        $s1->refresh();
        $s2->refresh();
        $s3->refresh();
        $this->assertSame(100.0, (float) $s1->loan_amount);
        $this->assertSame(200.0, (float) $s2->loan_amount);
        $this->assertSame(300.0, (float) $s3->loan_amount);
    }

    public function test_it_validates_required_selection_and_target(): void
    {
        $loan = $this->createLoan();
        $this->createSchedules($loan->id);

        $response = $this->post(
            "/collection_sheets/edit_collection_sheet/" . base64_encode((string) $loan->id) . "/merge",
            []
        );

        $response->assertSessionHasErrors(['merge_schedule_ids', 'merge_target_schedule_id']);
    }

    public function test_it_blocks_merging_loan_from_another_company(): void
    {
        $loan = Loan::create([
            'company_id' => 99,
            'application_id' => 'LN-999',
            'loan_amount' => 1000,
            'loan_interest_rate' => 12,
            'interest_type' => 'percentage',
            'repayment_cycle' => 'monthly',
            'loan_release_date' => '2026-01-01',
            'loan_status' => 1,
            'description' => 'pending',
        ]);

        $target = Schedule::create([
            'loan_id' => $loan->id,
            'company_id' => 99,
            'repayment_date' => '2026-01-10',
            'loan_amount' => 100,
            'interest_repayment' => 10,
            'due_amount' => 110,
            'principal_balance' => 0,
            'status' => 'pending',
            'penalty_amount' => 0,
        ]);

        $response = $this->post(
            "/collection_sheets/edit_collection_sheet/" . base64_encode((string) $loan->id) . "/merge",
            [
                'merge_schedule_ids' => [$target->id],
                'merge_target_schedule_id' => $target->id + 1,
            ]
        );

        $response->assertStatus(403);
    }

    private function createLoan(): Loan
    {
        return Loan::create([
            'company_id' => 7,
            'application_id' => 'LN-100',
            'loan_amount' => 600,
            'loan_interest_rate' => 12,
            'interest_type' => 'percentage',
            'repayment_cycle' => 'monthly',
            'loan_release_date' => '2026-01-01',
            'loan_status' => 1,
            'description' => 'pending',
        ]);
    }

    private function createSchedules(int $loanId): array
    {
        $s1 = Schedule::create([
            'loan_id' => $loanId,
            'company_id' => 7,
            'repayment_date' => '2026-01-10',
            'loan_amount' => 100,
            'interest_repayment' => 10,
            'due_amount' => 110,
            'principal_balance' => 500,
            'status' => 'pending',
            'penalty_amount' => 0,
        ]);

        $s2 = Schedule::create([
            'loan_id' => $loanId,
            'company_id' => 7,
            'repayment_date' => '2026-02-10',
            'loan_amount' => 200,
            'interest_repayment' => 20,
            'due_amount' => 220,
            'principal_balance' => 300,
            'status' => 'pending',
            'penalty_amount' => 0,
        ]);

        $s3 = Schedule::create([
            'loan_id' => $loanId,
            'company_id' => 7,
            'repayment_date' => '2026-03-10',
            'loan_amount' => 300,
            'interest_repayment' => 30,
            'due_amount' => 330,
            'principal_balance' => 0,
            'status' => 'pending',
            'penalty_amount' => 0,
        ]);

        return [$s1, $s2, $s3];
    }

    private function createTables(): void
    {
        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table): void {
                $table->id();
                $table->string('email')->nullable();
                $table->string('password')->nullable();
                $table->unsignedBigInteger('company_id')->nullable();
                $table->rememberToken();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('loans')) {
            Schema::create('loans', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable();
                $table->string('application_id')->nullable();
                $table->decimal('loan_amount', 20, 2)->default(0);
                $table->decimal('loan_interest_rate', 20, 2)->default(0);
                $table->string('interest_type')->nullable();
                $table->string('repayment_cycle')->nullable();
                $table->date('loan_release_date')->nullable();
                $table->unsignedBigInteger('loan_status')->nullable();
                $table->string('description')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('schedules')) {
            Schema::create('schedules', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('loan_id');
                $table->unsignedBigInteger('company_id')->nullable();
                $table->date('repayment_date')->nullable();
                $table->decimal('loan_amount', 20, 2)->default(0);
                $table->decimal('interest_repayment', 20, 2)->default(0);
                $table->decimal('penalty_amount', 20, 2)->default(0);
                $table->decimal('due_amount', 20, 2)->default(0);
                $table->decimal('principal_balance', 20, 2)->default(0);
                $table->string('status')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }
}

