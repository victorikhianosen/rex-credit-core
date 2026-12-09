<?php

namespace Tests\Feature\GlIntegrity;

use App\Services\GlIntegrity\Checks\ControlGlBalanceCheck;
use App\Services\GlIntegrity\Checks\CrossCompanyPostingCheck;
use App\Services\GlIntegrity\Checks\DeletedSavingsResidueCheck;
use App\Services\GlIntegrity\Checks\DepositPrincipalParityCheck;
use App\Services\GlIntegrity\Checks\GlMappingIntegrityCheck;
use App\Services\GlIntegrity\Checks\GlSnapshotDriftCheck;
use App\Services\GlIntegrity\Checks\SavingsStatementParityCheck;
use App\Services\GlIntegrity\Checks\TrialBalanceCheck;
use App\Services\GlIntegrity\Checks\UnbalancedBatchCheck;
use App\Services\GlIntegrity\GlIntegrityService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\Tenant;

/**
 * Each integrity check stays silent on correct books and reports the exact
 * offending row — account, deposit, batch or GL — when the books are broken
 * the way the banker2 data was found broken on 2026-10-05.
 */
#[Group('money')]
class GlIntegrityChecksTest extends GlIntegrityTestCase
{
    public function test_correct_books_pass_every_check(): void
    {
        $savingsId = $this->fundedSavings(5000);
        $this->fundedSavings(1250.50, 'RexBiz');
        $this->fixedDeposit(100000);

        $run = $this->runChecks();

        $this->assertRunPassed($run);
        $this->assertSame(0, (int) $run->findings_count);
        $this->assertCount(count(GlIntegrityService::CHECKS), json_decode($run->checks, true));
        $this->assertTrialBalanceZero($this->tenant->companyId);
        $this->assertSavingsReconciles($savingsId);
    }

    public function test_transfer_between_tenants_is_reported_as_unbalanced_in_each_company(): void
    {
        $other = Tenant::create();
        // One batch, one leg per tenant — how a transfer between tenants posts today.
        $this->journal(['batch_ref' => 'XTENANT-1', 'coa_id' => $this->tenant->controlGlFor('Rex Channels'), 'debit_amount' => 499999]);
        $this->journal([
            'batch_ref' => 'XTENANT-1', 'company_id' => $other->companyId, 'branch_id' => $other->branchId,
            'coa_id' => $other->controlGlFor('Rex Channels'), 'credit_amount' => 499999,
        ]);

        $run = $this->runChecks();

        $batch = $this->findings($run, UnbalancedBatchCheck::CODE)->sole();
        $this->assertSame('XTENANT-1', $batch->subject_ref);
        $this->assertEquals(499999, (float) $batch->difference);
        $this->assertSame([['company_id' => $other->companyId, 'line_count' => 1]], $batch->details['other_company_legs']);

        $tb = $this->findings($run, TrialBalanceCheck::CODE)->sole();
        $this->assertEquals(499999, (float) $tb->difference);
        $this->assertSame(GlIntegrityService::STATUS_EXCEPTIONS, $run->status);

        $otherRun = $this->runChecks($other->companyId);
        $this->assertEquals(-499999, (float) $this->findings($otherRun, UnbalancedBatchCheck::CODE)->sole()->difference);
    }

    public function test_journal_on_another_companys_gl_is_reported(): void
    {
        $other = Tenant::create();
        $journalId = $this->journal(['batch_ref' => 'CARD-FEE', 'coa_id' => $other->gl['40100001'], 'credit_amount' => 1000]);
        $this->journal(['batch_ref' => 'CARD-FEE', 'coa_id' => $this->tenant->gl['10100001'], 'debit_amount' => 1000]);

        $finding = $this->findings($this->runChecks(), CrossCompanyPostingCheck::CODE)->sole();

        $this->assertSame($journalId, (int) $finding->subject_id);
        $this->assertSame('gl_of_other_company', $finding->details['reason']);
        $this->assertSame($other->companyId, $finding->details['gl_company_id']);
    }

    public function test_journal_backdated_into_a_closed_snapshot_is_reported(): void
    {
        $bank = $this->tenant->gl['10100001'];
        $fees = $this->tenant->gl['40100001'];
        $this->journalPair($bank, $fees, 700);

        // EOD closed the day with the 700 in it.
        foreach ([[$bank, 700, 0], [$fees, 0, 700]] as [$coa, $dr, $cr]) {
            DB::table('gl_balances')->insert([
                'company_id' => $this->tenant->companyId, 'coa_id' => $coa, 'balance_date' => $this->tenant->businessDate,
                'opening_balance' => 0, 'total_debit' => $dr, 'total_credit' => $cr, 'closing_balance' => $dr - $cr, 'status' => 'closed',
            ]);
        }
        $this->assertRunPassed($this->runChecks());

        // Posted afterwards, dated a day the snapshot already closed: the TB never sees it.
        $this->journalPair($bank, $fees, 5500, ['journal_date' => Carbon::parse($this->tenant->businessDate)->subYear()->toDateString()]);

        $drift = $this->findings($this->runChecks(), GlSnapshotDriftCheck::CODE)->keyBy('coa_id');
        $this->assertEquals(5500, (float) $drift[$bank]->difference);
        $this->assertEquals(-5500, (float) $drift[$fees]->difference);
    }

    public function test_balance_changed_without_the_ledger_is_reported_on_the_account_and_its_control_gl(): void
    {
        $clean = $this->fundedSavings(2000);
        $tampered = $this->fundedSavings(1000);
        DB::table('savings')->where('id', $tampered)->update(['available_balance' => 5000, 'ledger_balance' => 5000]);

        $run = $this->runChecks();

        $account = $this->findings($run, SavingsStatementParityCheck::CODE)->sole();
        $this->assertSame($tampered, (int) $account->subject_id);
        $this->assertEquals(1000, (float) $account->expected);
        $this->assertEquals(5000, (float) $account->actual);
        $this->assertEquals(4000, (float) $account->difference);
        $this->assertNotSame($clean, (int) $account->subject_id);

        $gl = $this->findings($run, ControlGlBalanceCheck::CODE)->sole();
        $this->assertSame($this->tenant->controlGlFor('Rex Channels'), (int) $gl->coa_id);
        $this->assertEquals(7000, (float) $gl->expected);
        $this->assertEquals(3000, (float) $gl->actual);
    }

    public function test_deposit_parity_finds_missing_principal_and_principal_left_on_a_closed_deposit(): void
    {
        $this->fixedDeposit(250000);                               // correct
        $unbooked = $this->fixedDeposit(520000, bookPrincipal: false);
        $rolledOver = $this->fixedDeposit(234839335.98);
        DB::table('fixed_deposits')->where('id', $rolledOver)->update(['status' => 'matured']);

        $run = $this->runChecks();
        $findings = $this->findings($run, DepositPrincipalParityCheck::CODE)->keyBy('subject_id');

        $this->assertEqualsCanonicalizing([$unbooked, $rolledOver], $findings->keys()->map(fn ($k) => (int) $k)->all());
        $this->assertEquals(-520000, (float) $findings[$unbooked]->difference);
        $this->assertEquals(234839335.98, (float) $findings[$rolledOver]->difference);
        $this->assertSame('matured', $findings[$rolledOver]->details['status']);

        // At GL level the two errors are visible only as their net.
        $gl = $this->findings($run, ControlGlBalanceCheck::CODE)->sole();
        $this->assertEquals(234839335.98 - 520000, (float) $gl->difference);
    }

    public function test_deleted_account_with_money_left_behind_is_reported(): void
    {
        $savingsId = $this->fundedSavings(1250000);
        // Deleted the way deleteBorrower used to: a bulk delete, no model events.
        DB::table('savings')->where('id', $savingsId)->update(['deleted_at' => now()]);

        $run = $this->runChecks();

        $residue = $this->findings($run, DeletedSavingsResidueCheck::CODE)->sole();
        $this->assertSame($savingsId, (int) $residue->subject_id);
        $this->assertEquals(1250000, (float) $residue->details['control_gl_residue']);

        $gl = $this->findings($run, ControlGlBalanceCheck::CODE)->sole();
        $this->assertEquals(1250000, (float) $gl->details['deleted_savings_residue']);
    }

    public function test_mapping_to_another_companys_gl_and_borrowed_product_are_reported(): void
    {
        $other = Tenant::create();
        $mappingId = $this->tenant->glMappings[$this->tenant->products['RexBiz']];
        DB::table('account_gl_mappings')->where('id', $mappingId)->update(['fees_gl' => $other->gl['40100001']]);

        // An account opened on another tenant's product, which this company has no mapping for.
        $this->tenant->savings($this->tenant->borrower(), 'Rex Channels', 0, ['savings_product_id' => $other->products['Target Savings']]);

        $findings = $this->findings($this->runChecks(), GlMappingIntegrityCheck::CODE);

        $mapping = $findings->firstWhere('subject_type', 'gl_mapping');
        $this->assertSame($mappingId, (int) $mapping->subject_id);
        $this->assertSame('fees_gl', $mapping->subject_ref);
        $this->assertSame('gl_of_other_company', $mapping->details['reason']);

        $product = $findings->firstWhere('subject_type', 'savings_product');
        $this->assertSame($other->products['Target Savings'], (int) $product->subject_id);
        $this->assertSame(['product_of_other_company', 'no_own_company_mapping'], $product->details['reasons']);
    }

    public function test_one_company_breaks_do_not_leak_into_another_companys_run(): void
    {
        $other = Tenant::create();
        $tampered = $this->fundedSavings(1000);
        DB::table('savings')->where('id', $tampered)->update(['available_balance' => 9, 'ledger_balance' => 9]);
        $this->fundedSavings(3000, tenant: $other);

        $this->assertRunPassed($this->runChecks($other->companyId));
    }
}
