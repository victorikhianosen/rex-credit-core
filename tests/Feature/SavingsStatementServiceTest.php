<?php

namespace Tests\Feature;

use App\Models\Savings;
use App\Scopes\CompanyScope;
use App\Services\SavingsStatementService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\Support\Tenant;
use Tests\TestCase;

class SavingsStatementServiceTest extends TestCase
{
    use RefreshesTestDatabase;

    private Tenant $tenant;

    private int $borrowerId;

    private int $savingsId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create();
        $this->actingAs($this->tenant->user);
        $this->borrowerId = $this->tenant->borrower();
        $this->savingsId = $this->tenant->savings($this->borrowerId);
    }

    private function row(?string $status, string $type, float $amount, float $balance, array $extra = []): int
    {
        return DB::table('savings_transactions')->insertGetId(array_merge([
            'reference' => 'STMT-'.Str::random(10),
            'company_id' => $this->tenant->companyId,
            'branch_id' => $this->tenant->branchId,
            'borrower_id' => $this->borrowerId,
            'savings_id' => $this->savingsId,
            'transaction_amount' => $amount,
            'balance' => $balance,
            'transaction_date' => '2026-10-01',
            'transaction_time' => '10:00:00',
            'transaction_type' => $type,
            'transaction_description' => ($status ?? 'legacy').' '.$type,
            'status_id' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ], $extra));
    }

    private function statementIds(): array
    {
        $savings = Savings::withoutGlobalScope(CompanyScope::class)->findOrFail($this->savingsId);
        $data = app(SavingsStatementService::class)->buildStatementData($savings, '2026-10-01', '2026-10-31');

        return $data['transactions']->pluck('id')->sort()->values()->all();
    }

    public function test_statement_lists_only_settled_transactions(): void
    {
        $kept = [
            $this->row('successful', 'credit', 1000, 1000),
            $this->row(null, 'credit', 50, 1050),
            $this->row('completed', 'debit', 20, 1030),
            $this->row('principal_hold', 'debit', 30, 1000),
        ];

        $this->row('pending', 'debit', 100, 900);
        $this->row('failed', 'debit', 200, 900);
        $this->row('manual_review', 'debit', 300, 600);
        $this->row('abandoned', 'credit', 400, 600);

        $this->assertSame(collect($kept)->sort()->values()->all(), $this->statementIds());
    }

    public function test_reversed_transaction_and_its_reversal_are_both_hidden(): void
    {
        $kept = $this->row('successful', 'credit', 1000, 1000);
        $original = $this->row('reversed', 'debit', 400, 600);
        $this->row('successful', 'credit', 400, 1000, ['reverses_transaction_id' => $original]);

        $this->assertSame([$kept], $this->statementIds());
    }

    public function test_failed_transfer_and_its_compensation_refund_are_both_hidden(): void
    {
        $kept = $this->row('successful', 'credit', 1000, 1000);
        $this->row('failed', 'debit', 400, 600, ['reference' => 'TRF-ABC123']);
        $this->row('successful', 'credit', 400, 1000, ['reference' => 'REV-TRF-ABC123']);

        $this->assertSame([$kept], $this->statementIds());
    }

    public function test_card_reversal_hides_the_original_it_reverses(): void
    {
        $kept = $this->row('successful', 'credit', 1000, 1000);
        $original = $this->row('successful', 'debit', 400, 600, ['reference' => 'CARD-1']);
        $this->row('reversed', 'credit', 400, 1000, ['reference' => 'REV-CARD-1', 'reverses_transaction_id' => $original]);

        $this->assertSame([$kept], $this->statementIds());
    }

    public function test_refund_for_a_settled_transaction_stays(): void
    {
        $debit = $this->row('successful', 'debit', 400, 600, ['reference' => 'TRF-OK']);
        $refund = $this->row('successful', 'credit', 400, 1000, ['reference' => 'REV-TRF-OK']);

        $this->assertSame([$debit, $refund], $this->statementIds());
    }
}
