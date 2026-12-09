<?php

namespace Tests\Feature;

use App\Services\JournalService;
use App\Services\SavingsLedgerService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SavingsLedgerSecondLegBalanceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (!Schema::hasTable('savings')) {
            Schema::create('savings', function (Blueprint $table): void {
                $table->unsignedBigInteger('id')->primary();
                $table->decimal('available_balance', 20, 2)->default(0);
                $table->decimal('ledger_balance', 20, 2)->default(0);
                $table->decimal('overdraft_balance', 20, 2)->default(0);
                $table->decimal('overdraft_fees', 20, 2)->default(0);
                $table->timestamp('updated_at')->nullable();
            });
        }

        DB::table('savings')->delete();
        DB::table('savings')->insert([
            'id' => 1,
            'available_balance' => 1000000,
            'ledger_balance' => 1000000,
            'overdraft_balance' => 0,
            'overdraft_fees' => 0,
            'updated_at' => now(),
        ]);
    }

    public function test_fd_monthly_drop_is_imbalanced_when_wht_counter_leg_is_missing(): void
    {
        $fdRef = '04540013003003652';
        $monthlyAmount = 190137.88;
        $whtAmount = 19013.79;

        $journalRows = $this->postAndCaptureJournalRows(
            [
                [
                    'borrower_id' => null,
                    'savings_id' => 1,
                    'direction' => 'credit',
                    'amount' => $monthlyAmount,
                    'skip_second_leg' => true,
                    'skip_savings_update' => true,
                    'transaction_date' => '2026-01-31',
                    'description' => "Monthly FD Interest Drop - {$fdRef}",
                    'narration' => "Monthly FD Interest Drop {$fdRef} - MonthlyAmount:{$monthlyAmount}",
                    'reference' => $fdRef,
                    'company_id' => 7,
                    'branch_id' => 1,
                    'link_id' => 923,
                    'link_type' => 'FixedDeposit',
                    'status' => 'approved',
                ],
                [
                    'borrower_id' => null,
                    'savings_id' => 1,
                    'direction' => 'debit',
                    'amount' => $whtAmount,
                    'skip_second_leg' => true,
                    'skip_savings_update' => true,
                    'transaction_date' => '2026-01-31',
                    'description' => "WHT on Monthly FD Interest - {$fdRef}",
                    'narration' => "WHT on Monthly FD Interest Drop {$fdRef} - MonthlyAmount:{$monthlyAmount}",
                    'reference' => $fdRef,
                    'company_id' => 7,
                    'branch_id' => 1,
                    'link_id' => 923,
                    'link_type' => 'FixedDeposit',
                    'status' => 'approved',
                ],
            ],
            [
                [
                    'debit_amount' => $monthlyAmount,
                    'credit_amount' => 0,
                    'coa_id' => 289,
                    'narration' => "Monthly FD Interest Drop {$fdRef} - MonthlyAmount:{$monthlyAmount}",
                    'journal_date' => '2026-01-31',
                    'description' => "Monthly FD Interest Drop - {$fdRef}",
                    'link_id' => 923,
                    'link_type' => 'FixedDeposit',
                    'company_id' => 7,
                    'branch_id' => 1,
                    'status' => 'approved',
                    'type' => 'debit',
                    'batch_ref' => $fdRef,
                ],
            ],
            $fdRef
        );

        $totals = $this->sumByBatchRef($journalRows, $fdRef);
        $this->assertEquals(209151.67, $totals['debit']);
        $this->assertEquals(190137.88, $totals['credit']);
        $this->assertEquals(19013.79, $totals['diff']);
    }

    public function test_fd_monthly_drop_is_balanced_when_wht_counter_leg_is_added_as_external_row(): void
    {
        $fdRef = '04540013003003652';
        $monthlyAmount = 190137.88;
        $whtAmount = 19013.79;

        $journalRows = $this->postAndCaptureJournalRows(
            [
                [
                    'borrower_id' => null,
                    'savings_id' => 1,
                    'direction' => 'credit',
                    'amount' => $monthlyAmount,
                    'skip_second_leg' => true,
                    'skip_savings_update' => true,
                    'transaction_date' => '2026-01-31',
                    'description' => "Monthly FD Interest Drop - {$fdRef}",
                    'narration' => "Monthly FD Interest Drop {$fdRef} - MonthlyAmount:{$monthlyAmount}",
                    'reference' => $fdRef,
                    'company_id' => 7,
                    'branch_id' => 1,
                    'link_id' => 923,
                    'link_type' => 'FixedDeposit',
                    'status' => 'approved',
                ],
                [
                    'borrower_id' => null,
                    'savings_id' => 1,
                    'direction' => 'debit',
                    'amount' => $whtAmount,
                    'skip_second_leg' => true,
                    'skip_savings_update' => true,
                    'transaction_date' => '2026-01-31',
                    'description' => "WHT on Monthly FD Interest - {$fdRef}",
                    'narration' => "WHT on Monthly FD Interest Drop {$fdRef} - MonthlyAmount:{$monthlyAmount}",
                    'reference' => $fdRef,
                    'company_id' => 7,
                    'branch_id' => 1,
                    'link_id' => 923,
                    'link_type' => 'FixedDeposit',
                    'status' => 'approved',
                ],
            ],
            [
                [
                    'debit_amount' => $monthlyAmount,
                    'credit_amount' => 0,
                    'coa_id' => 289,
                    'narration' => "Monthly FD Interest Drop {$fdRef} - MonthlyAmount:{$monthlyAmount}",
                    'journal_date' => '2026-01-31',
                    'description' => "Monthly FD Interest Drop - {$fdRef}",
                    'link_id' => 923,
                    'link_type' => 'FixedDeposit',
                    'company_id' => 7,
                    'branch_id' => 1,
                    'status' => 'approved',
                    'type' => 'debit',
                    'batch_ref' => $fdRef,
                ],
                [
                    'debit_amount' => 0,
                    'credit_amount' => $whtAmount,
                    'coa_id' => 777, // WHT GL
                    'narration' => "WHT on Monthly FD Interest Drop {$fdRef} - MonthlyAmount:{$monthlyAmount}",
                    'journal_date' => '2026-01-31',
                    'description' => "WHT on Monthly FD Interest - {$fdRef}",
                    'link_id' => 923,
                    'link_type' => 'FixedDeposit',
                    'company_id' => 7,
                    'branch_id' => 1,
                    'status' => 'approved',
                    'type' => 'credit',
                    'batch_ref' => $fdRef,
                ],
            ],
            $fdRef
        );

        $totals = $this->sumByBatchRef($journalRows, $fdRef);
        $this->assertEquals(209151.67, $totals['debit']);
        $this->assertEquals(209151.67, $totals['credit']);
        $this->assertEquals(0.00, $totals['diff']);
    }

    public function test_fd_job_style_events_with_skip_second_leg_and_external_rows_are_balanced(): void
    {
        $monthlyRef = 'FD-MONTHLY-001';
        $maturityRef = 'FD-MATURITY-001';
        $upfrontRef = 'FD-UPFRONT-001';
        $rollPrincipalRef = 'FD-ROLL-P-001';
        $rollWithInterestRef = 'FD-ROLL-I-001';

        $monthlyAmount = 190137.88;
        $monthlyWht = 19013.79;
        $principal = 500000.00;
        $interest = 25000.00;
        $maturityWht = 2500.00;
        $rollPrincipal = 500000.00;
        $rollWithInterest = 522500.00;

        $journalRows = $this->postAndCaptureJournalRows(
            [
                [
                    'borrower_id' => null,
                    'savings_id' => 1,
                    'direction' => 'credit',
                    'amount' => $monthlyAmount,
                    'skip_second_leg' => true,
                    'skip_savings_update' => true,
                    'transaction_date' => '2026-01-31',
                    'description' => "Monthly FD Interest Drop - {$monthlyRef}",
                    'narration' => "Monthly FD Interest Drop {$monthlyRef}",
                    'reference' => $monthlyRef,
                    'company_id' => 7,
                    'branch_id' => 1,
                    'link_id' => 923,
                    'link_type' => 'FixedDeposit',
                    'status' => 'approved',
                ],
                [
                    'borrower_id' => null,
                    'savings_id' => 1,
                    'direction' => 'debit',
                    'amount' => $monthlyWht,
                    'skip_second_leg' => true,
                    'skip_savings_update' => true,
                    'transaction_date' => '2026-01-31',
                    'description' => "WHT on Monthly FD Interest - {$monthlyRef}",
                    'narration' => "WHT on Monthly FD Interest Drop {$monthlyRef}",
                    'reference' => $monthlyRef,
                    'company_id' => 7,
                    'branch_id' => 1,
                    'link_id' => 923,
                    'link_type' => 'FixedDeposit',
                    'status' => 'approved',
                ],
                [
                    'borrower_id' => null,
                    'savings_id' => 1,
                    'direction' => 'credit',
                    'amount' => $principal,
                    'skip_second_leg' => true,
                    'skip_savings_update' => true,
                    'transaction_date' => '2026-01-31',
                    'description' => "FD Maturity - {$maturityRef}",
                    'narration' => "FD Maturity - {$maturityRef}",
                    'reference' => $maturityRef,
                    'company_id' => 7,
                    'branch_id' => 1,
                    'link_id' => 924,
                    'link_type' => 'FixedDeposit',
                    'status' => 'approved',
                ],
                [
                    'borrower_id' => null,
                    'savings_id' => 1,
                    'direction' => 'credit',
                    'amount' => $interest,
                    'skip_second_leg' => true,
                    'skip_savings_update' => true,
                    'transaction_date' => '2026-01-31',
                    'description' => "FD Maturity Interest - {$maturityRef}",
                    'narration' => "FD Maturity - {$maturityRef}",
                    'reference' => $maturityRef,
                    'company_id' => 7,
                    'branch_id' => 1,
                    'link_id' => 924,
                    'link_type' => 'FixedDeposit',
                    'status' => 'approved',
                ],
                [
                    'borrower_id' => null,
                    'savings_id' => 1,
                    'direction' => 'debit',
                    'amount' => $maturityWht,
                    'skip_second_leg' => true,
                    'skip_savings_update' => true,
                    'transaction_date' => '2026-01-31',
                    'description' => "WHT Charges for {$maturityRef}",
                    'narration' => "FD Maturity - {$maturityRef}",
                    'reference' => $maturityRef,
                    'company_id' => 7,
                    'branch_id' => 1,
                    'link_id' => 924,
                    'link_type' => 'FixedDeposit',
                    'status' => 'approved',
                ],
                [
                    'borrower_id' => null,
                    'savings_id' => 1,
                    'direction' => 'credit',
                    'amount' => $principal,
                    'skip_second_leg' => true,
                    'skip_savings_update' => true,
                    'transaction_date' => '2026-01-31',
                    'description' => "FD Maturity Upfront - {$upfrontRef}",
                    'narration' => "FD Maturity - {$upfrontRef}",
                    'reference' => $upfrontRef,
                    'company_id' => 7,
                    'branch_id' => 1,
                    'link_id' => 925,
                    'link_type' => 'FixedDeposit',
                    'status' => 'approved',
                ],
                [
                    'borrower_id' => null,
                    'savings_id' => 1,
                    'direction' => 'debit',
                    'amount' => $rollPrincipal,
                    'skip_second_leg' => true,
                    'skip_savings_update' => true,
                    'transaction_date' => '2026-01-31',
                    'description' => "Rollover principal - {$rollPrincipalRef}",
                    'narration' => "Rollover principal - {$rollPrincipalRef}",
                    'reference' => $rollPrincipalRef,
                    'company_id' => 7,
                    'branch_id' => 1,
                    'link_id' => 926,
                    'link_type' => 'FixedDeposit',
                    'status' => 'approved',
                ],
                [
                    'borrower_id' => null,
                    'savings_id' => 1,
                    'direction' => 'debit',
                    'amount' => $rollWithInterest,
                    'skip_second_leg' => true,
                    'skip_savings_update' => true,
                    'transaction_date' => '2026-01-31',
                    'description' => "Rollover with interest - {$rollWithInterestRef}",
                    'narration' => "Rollover with interest - {$rollWithInterestRef}",
                    'reference' => $rollWithInterestRef,
                    'company_id' => 7,
                    'branch_id' => 1,
                    'link_id' => 927,
                    'link_type' => 'FixedDeposit',
                    'status' => 'approved',
                ],
            ],
            [
                [
                    'debit_amount' => $monthlyAmount,
                    'credit_amount' => 0,
                    'coa_id' => 289,
                    'narration' => "Monthly FD Interest Drop {$monthlyRef}",
                    'journal_date' => '2026-01-31',
                    'description' => "Monthly FD Interest Drop - {$monthlyRef}",
                    'link_id' => 923,
                    'link_type' => 'FixedDeposit',
                    'company_id' => 7,
                    'branch_id' => 1,
                    'status' => 'approved',
                    'type' => 'debit',
                    'batch_ref' => $monthlyRef,
                ],
                [
                    'debit_amount' => 0,
                    'credit_amount' => $monthlyWht,
                    'coa_id' => 777,
                    'narration' => "WHT on Monthly FD Interest Drop {$monthlyRef}",
                    'journal_date' => '2026-01-31',
                    'description' => "WHT on Monthly FD Interest - {$monthlyRef}",
                    'link_id' => 923,
                    'link_type' => 'FixedDeposit',
                    'company_id' => 7,
                    'branch_id' => 1,
                    'status' => 'approved',
                    'type' => 'credit',
                    'batch_ref' => $monthlyRef,
                ],
                [
                    'debit_amount' => $principal,
                    'credit_amount' => 0,
                    'coa_id' => 488,
                    'narration' => "FD Maturity - {$maturityRef}",
                    'journal_date' => '2026-01-31',
                    'description' => "FD Maturity - {$maturityRef}",
                    'link_id' => 924,
                    'link_type' => 'FixedDeposit',
                    'company_id' => 7,
                    'branch_id' => 1,
                    'status' => 'approved',
                    'type' => 'debit',
                    'batch_ref' => $maturityRef,
                ],
                [
                    'debit_amount' => $interest,
                    'credit_amount' => 0,
                    'coa_id' => 289,
                    'narration' => "FD Maturity - {$maturityRef}",
                    'journal_date' => '2026-01-31',
                    'description' => "FD Maturity Interest - {$maturityRef}",
                    'link_id' => 924,
                    'link_type' => 'FixedDeposit',
                    'company_id' => 7,
                    'branch_id' => 1,
                    'status' => 'approved',
                    'type' => 'debit',
                    'batch_ref' => $maturityRef,
                ],
                [
                    'debit_amount' => 0,
                    'credit_amount' => $maturityWht,
                    'coa_id' => 777,
                    'narration' => "FD Maturity - {$maturityRef}",
                    'journal_date' => '2026-01-31',
                    'description' => "WHT Charges for {$maturityRef}",
                    'link_id' => 924,
                    'link_type' => 'FixedDeposit',
                    'company_id' => 7,
                    'branch_id' => 1,
                    'status' => 'approved',
                    'type' => 'credit',
                    'batch_ref' => $maturityRef,
                ],
                [
                    'debit_amount' => $principal,
                    'credit_amount' => 0,
                    'coa_id' => 488,
                    'narration' => "FD Maturity - {$upfrontRef}",
                    'journal_date' => '2026-01-31',
                    'description' => "FD Maturity Upfront - {$upfrontRef}",
                    'link_id' => 925,
                    'link_type' => 'FixedDeposit',
                    'company_id' => 7,
                    'branch_id' => 1,
                    'status' => 'approved',
                    'type' => 'debit',
                    'batch_ref' => $upfrontRef,
                ],
                [
                    'debit_amount' => 0,
                    'credit_amount' => $rollPrincipal,
                    'coa_id' => 488,
                    'narration' => "Rollover principal - {$rollPrincipalRef}",
                    'journal_date' => '2026-01-31',
                    'description' => "Rollover principal - {$rollPrincipalRef}",
                    'link_id' => 926,
                    'link_type' => 'FixedDeposit',
                    'company_id' => 7,
                    'branch_id' => 1,
                    'status' => 'approved',
                    'type' => 'credit',
                    'batch_ref' => $rollPrincipalRef,
                ],
                [
                    'debit_amount' => 0,
                    'credit_amount' => $rollWithInterest,
                    'coa_id' => 488,
                    'narration' => "Rollover with interest - {$rollWithInterestRef}",
                    'journal_date' => '2026-01-31',
                    'description' => "Rollover with interest - {$rollWithInterestRef}",
                    'link_id' => 927,
                    'link_type' => 'FixedDeposit',
                    'company_id' => 7,
                    'branch_id' => 1,
                    'status' => 'approved',
                    'type' => 'credit',
                    'batch_ref' => $rollWithInterestRef,
                ],
            ],
            $monthlyRef
        );

        foreach ([$monthlyRef, $maturityRef, $upfrontRef, $rollPrincipalRef, $rollWithInterestRef] as $ref) {
            $totals = $this->sumByBatchRef($journalRows, $ref);
            $this->assertEquals(
                0.00,
                $totals['diff'],
                "Batch {$ref} is not balanced: debit {$totals['debit']} vs credit {$totals['credit']}"
            );
        }
    }

    private function postAndCaptureJournalRows(array $events, array $externalRows, string $batchRef): array
    {
        $journalSpy = new class {
            public array $rows = [];

            public function post(array $rows): void
            {
                $this->rows = $rows;
            }
        };

        app()->instance(JournalService::class, $journalSpy);

        app(SavingsLedgerService::class)->postBatchWithExternalRows(
            $events,
            $externalRows,
            [
                'batch_ref' => "FD-EOD-{$batchRef}",
                'now' => '2026-01-31 23:59:59',
                'skip_holds' => true,
                'savings_snapshot' => [
                    [
                        'id' => 1,
                        'borrower_id' => null,
                        'available_balance' => 1000000,
                        'ledger_balance' => 1000000,
                        'overdraft_balance' => 0,
                        'overdraft_fees' => 0,
                        'savings_product_id' => 99,
                        'company_id' => 7,
                        'branch_id' => 1,
                    ],
                ],
                'savings_gl_map' => [
                    99 => (object) [
                        'product_id' => 99,
                        'control_gl' => 250,
                        'overdraft_gl' => null,
                    ],
                ],
            ]
        );

        return $journalSpy->rows;
    }

    private function sumByBatchRef(array $rows, string $batchRef): array
    {
        $debit = 0.0;
        $credit = 0.0;

        foreach ($rows as $row) {
            if (($row['batch_ref'] ?? null) !== $batchRef) {
                continue;
            }
            $debit += (float) ($row['debit_amount'] ?? 0);
            $credit += (float) ($row['credit_amount'] ?? 0);
        }

        return [
            'debit' => round($debit, 2),
            'credit' => round($credit, 2),
            'diff' => round(abs($debit - $credit), 2),
        ];
    }
}
