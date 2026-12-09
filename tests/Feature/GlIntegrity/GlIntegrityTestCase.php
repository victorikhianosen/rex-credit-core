<?php

namespace Tests\Feature\GlIntegrity;

use App\Services\GlIntegrity\GlIntegrityService;
use App\Services\SavingsLedgerService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Concerns\AssertsLedgerInvariants;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\Support\Tenant;
use Tests\TestCase;

/**
 * Shared fixtures for the GL integrity tests: a tenant, money moved through
 * the real ledger (so the books start correct), and raw journal / balance
 * writes to break them on purpose.
 */
abstract class GlIntegrityTestCase extends TestCase
{
    use AssertsLedgerInvariants;
    use RefreshesTestDatabase;

    protected Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::create();
        $this->actingAs($this->tenant->user);
    }

    /** A savings account funded through SavingsLedgerService (Dr Cash and Bank, Cr control GL). */
    protected function fundedSavings(float $amount, string $product = 'Rex Channels', ?Tenant $tenant = null): int
    {
        $tenant ??= $this->tenant;
        $borrowerId = $tenant->borrower();
        $savingsId = $tenant->savings($borrowerId, $product);

        if ($amount > 0) {
            // CompanyScope hides other tenants' accounts from the logged-in user.
            $this->actingAs($tenant->user);
            $this->ledgerPost($tenant, $borrowerId, $savingsId, 'credit', $amount);
            $this->actingAs($this->tenant->user);
        }

        return $savingsId;
    }

    protected function ledgerPost(Tenant $tenant, int $borrowerId, int $savingsId, string $direction, float $amount): string
    {
        $reference = 'GLI-'.Str::upper(Str::random(10));
        app(SavingsLedgerService::class)->postBatch([[
            'company_id' => $tenant->companyId,
            'branch_id' => $tenant->branchId,
            'borrower_id' => $borrowerId,
            'savings_id' => $savingsId,
            'direction' => $direction,
            'amount' => $amount,
            'second_leg_coa_id' => $tenant->gl['10100001'],
            'transaction_date' => $tenant->businessDate,
            'transaction_time' => '10:00:00',
            'description' => "{$direction} {$reference}",
            'narration' => "{$direction} {$reference}",
            'reference' => $reference,
            'status' => 'approved',
            'link_id' => $savingsId,
            'link_type' => 'savings',
            'apply_holds' => false,
            'skip_overdraft' => true,
        ]], ['batch_ref' => $reference]);

        return $reference;
    }

    /** One raw journal line — for building broken books on purpose. */
    protected function journal(array $attributes): int
    {
        return DB::table('journals')->insertGetId(array_merge([
            'company_id' => $this->tenant->companyId,
            'branch_id' => $this->tenant->branchId,
            'narration' => 'GL integrity fixture',
            'journal_date' => $this->tenant->businessDate,
            'type' => ($attributes['debit_amount'] ?? 0) > 0 ? 'debit' : 'credit',
            'debit_amount' => 0,
            'credit_amount' => 0,
            'status' => 'approved',
            'batch_ref' => 'FIX-'.Str::random(8),
            'link_type' => 'GL',
            'link_id' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ], $attributes));
    }

    /** A balanced pair: Dr $debitGl, Cr $creditGl. */
    protected function journalPair(int $debitGl, int $creditGl, float $amount, array $common = []): string
    {
        $batchRef = $common['batch_ref'] ?? 'FIX-'.Str::random(8);
        $this->journal(array_merge($common, ['batch_ref' => $batchRef, 'coa_id' => $debitGl, 'debit_amount' => $amount]));
        $this->journal(array_merge($common, ['batch_ref' => $batchRef, 'coa_id' => $creditGl, 'credit_amount' => $amount]));

        return $batchRef;
    }

    /** An active fixed deposit on the tenant's FD product, optionally with its principal booked (Dr bank, Cr FD control). */
    protected function fixedDeposit(float $amount, bool $bookPrincipal = true, array $attributes = []): int
    {
        $borrowerId = $attributes['owner_id'] ?? $this->tenant->borrower();
        unset($attributes['owner_id']);

        $id = DB::table('fixed_deposits')->insertGetId(array_merge([
            'owner' => 'customer',
            'owner_id' => $borrowerId,
            'amount' => $amount,
            'fd_account_no' => 'FD-'.Str::upper(Str::random(8)),
            'interest_rate' => 10,
            'duration_days' => 30,
            'start_date' => $this->tenant->businessDate,
            'maturity_date' => now()->parse($this->tenant->businessDate)->addDays(30)->toDateString(),
            'savings_product_id' => $this->tenant->products['Fixed Deposit'],
            'account_type' => 'fixed_deposit',
            'status' => 'active',
            'company_id' => $this->tenant->companyId,
            'branch_id' => $this->tenant->branchId,
            'created_at' => now(),
            'updated_at' => now(),
        ], $attributes));

        if ($bookPrincipal) {
            $this->journalPair($this->tenant->gl['10100001'], $this->tenant->controlGlFor('Fixed Deposit'), $amount, [
                'link_type' => 'FixedDeposit',
                'link_id' => $id,
            ]);
        }

        return $id;
    }

    protected function runChecks(?int $companyId = null, string $mode = 'report'): object
    {
        return app(GlIntegrityService::class)->run($companyId ?? $this->tenant->companyId, $this->tenant->businessDate, 'manual', $mode);
    }

    /** @return \Illuminate\Support\Collection<int, object> */
    protected function findings(object $run, ?string $check = null)
    {
        return DB::table('gl_integrity_findings')
            ->where('run_id', $run->id)
            ->when($check, fn ($q) => $q->where('check_code', $check))
            ->orderBy('id')
            ->get()
            ->map(function ($f) {
                $f->details = json_decode((string) $f->details, true) ?: [];

                return $f;
            });
    }

    protected function assertRunPassed(object $run): void
    {
        $this->assertSame(GlIntegrityService::STATUS_PASSED, $run->status, 'Expected a clean run, got: '
            .$this->findings($run)->map(fn ($f) => "{$f->check_code} {$f->subject_type}#{$f->subject_id} {$f->subject_ref} diff {$f->difference}")->implode('; ')
            .($run->error ? " | errors: {$run->error}" : ''));
    }
}
