<?php

namespace App\Console\Commands;

use App\Models\FixedDeposit;
use App\Models\InterestAccrual;
use App\Models\InterestAccrualDetails;
use Illuminate\Console\Command;
use Carbon\Carbon;

class BackfillTargetSavingsInterestAccruals extends Command
{
    protected $signature = 'target-savings:backfill-accruals {--dry-run : Show what would be done without making changes}';
    protected $description = 'Backfill interest accrual records for target savings with upfront interest that are missing them';

    public function handle()
    {
        $dryRun = $this->option('dry-run');
        $this->info('Starting backfill of target savings interest accruals' . ($dryRun ? ' (DRY RUN)' : '') . '...');

        // Find all target savings that don't have accrual records
        $targetSavings = FixedDeposit::where('account_type', 'target_savings')
            ->select('id', 'amount', 'interest_rate', 'duration_days', 'start_date', 'owner_id', 'company_id', 'branch_id', 'interest_payment_type')
            ->get();

        $count = 0;
        $created = 0;

        foreach ($targetSavings as $fd) {
            // Check if accrual record already exists
            $existingAccrual = InterestAccrual::where('link_type', 'FixedDeposit')
                ->where('link_id', $fd->id)
                ->first();

            if ($existingAccrual) {
                continue;
            }

            $principal = $fd->amount;
            $interest = ($principal * $fd->interest_rate * $fd->duration_days) / (100 * 365);

            if ($interest <= 0) {
                continue;
            }

            $count++;
            $this->line("Creating accrual records for FD #{$fd->id} (Amount: ₦{$principal}, Interest: ₦{$interest}, Type: {$fd->interest_payment_type})");

            if (!$dryRun) {
                try {
                    // Create main accrual summary record (always)
                    InterestAccrual::create([
                        'link_type' => 'FixedDeposit',
                        'link_id' => $fd->id,
                        'borrower_id' => $fd->owner_id,
                        'start_date' => $fd->start_date,
                        'interest_per_annum' => $fd->interest_rate,
                        'interest_per_day' => ($principal * $fd->interest_rate) / (100 * 365),
                        'daily_accrued_interest' => $fd->interest_payment_type === 'upfront' ? $interest : 0,
                        'company_id' => $fd->company_id,
                        'branch_id' => $fd->branch_id,
                        'no_of_days' => $fd->duration_days,
                        'last_accrual_date' => $fd->start_date,
                        'status' => 'active',
                    ]);

                    // Create initial detail record ONLY for upfront interest
                    // For monthly/end_of_contract: EOD job creates daily detail records
                    if ($fd->interest_payment_type === 'upfront') {
                        InterestAccrualDetails::create([
                            'link_id' => $fd->id,
                            'link_type' => 'FixedDeposit',
                            'borrower_id' => $fd->owner_id,
                            'balance' => $principal,
                            'daily_accrued_interest' => $interest,
                            'total_accrued_interest' => $interest,
                            'interest_rate_per_annum' => $fd->interest_rate,
                            'no_of_days' => $fd->duration_days,
                            'accrual_date' => $fd->start_date,
                            'month' => Carbon::parse($fd->start_date)->format('m'),
                            'company_id' => $fd->company_id,
                            'branch_id' => $fd->branch_id,
                            'status' => 'active',
                        ]);
                    }

                    $created++;
                } catch (\Exception $e) {
                    $this->error("Error creating accruals for FD #{$fd->id}: " . $e->getMessage());
                }
            }
        }

        if ($dryRun) {
            $this->info("DRY RUN: Would create accrual records for {$count} target savings");
        } else {
            $this->info("✓ Successfully created accrual records for {$created} out of {$count} target savings without existing records");
        }
    }
}
