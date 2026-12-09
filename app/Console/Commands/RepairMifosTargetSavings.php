<?php

namespace App\Console\Commands;

use App\Models\FixedDeposit;
use App\Models\Savings;
use App\Scopes\CompanyScope;
use App\Services\Migration\MifosTargetSavingsFields;
use Carbon\Carbon;
use Illuminate\Console\Command;

/**
 * Fills the fields ProcessTargetSavingsMigrationJob used to leave out on
 * Mifos-migrated target-savings plans: the funding account (savings_id,
 * savings_account_number) and a typed configuration (auto_save as a bool,
 * lowercase frequency, numeric amounts). Safe to re-run — raw Mifos values
 * are kept under mifos_* keys and rebuilt from each time.
 *
 * Auto-save stays off unless --enable-auto-save: switching it on makes
 * TargetSavingsAutoSaveService start debiting the customer's account on the
 * next scheduled date, which is a decision for ops, not a side effect of a repair.
 */
class RepairMifosTargetSavings extends Command
{
    protected $signature = 'target-savings:repair-mifos
        {--dry-run : Show what would change without writing}
        {--company= : Only plans of this company id}
        {--enable-auto-save : Carry Mifos auto-save over (starts debits on the next scheduled date)}';

    protected $description = 'Link Mifos-migrated target savings to their Rex account and fix configuration types';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $allowAutoSave = (bool) $this->option('enable-auto-save');

        // CompanyScope only — withoutGlobalScopes() would also drop SoftDeletingScope
        // and repair plans that were deliberately deleted.
        $plans = FixedDeposit::withoutGlobalScope(CompanyScope::class)
            ->where('account_type', 'target_savings')
            ->where('configuration->migrated_from', 'mifos')
            ->when($this->option('company'), fn ($q, $companyId) => $q->where('company_id', (int) $companyId))
            ->orderBy('id')
            ->get();

        $this->info(sprintf('%d Mifos-migrated target savings plan(s)%s.', $plans->count(), $dryRun ? ' — DRY RUN, nothing written' : ''));

        $repaired = 0;
        $unresolved = 0;
        $autoSaveOn = 0;
        $autoSaveHeld = 0;

        foreach ($plans as $fd) {
            $config = is_array($fd->configuration) ? $fd->configuration : (json_decode((string) $fd->configuration, true) ?: []);
            $account = $this->fundingAccount($fd, $config);

            if (! $account) {
                $unresolved++;
                $this->warn("  #{$fd->id} {$fd->fd_account_no}: no Rex savings account for borrower #{$fd->owner_id} matching "
                    .($config['mifos_source_account'] ?? $config['funding_source_id'] ?? '(none)').' — left unchanged');

                continue;
            }

            $today = Carbon::parse(business_date($fd->company_id) ?? now())->toDateString();
            $newConfig = MifosTargetSavingsFields::configuration($config, $account, $today, $allowAutoSave);

            $mifosWantsAutoSave = filter_var($newConfig['mifos_auto_save'], FILTER_VALIDATE_BOOLEAN);
            if ($newConfig['auto_save']) {
                $autoSaveOn++;
            } elseif ($mifosWantsAutoSave) {
                $autoSaveHeld++;
            }

            $this->line(sprintf(
                '  #%d %s → account %s, auto_save %s, frequency %s, amount %s%s',
                $fd->id,
                $fd->fd_account_no,
                $account->account_number,
                var_export($newConfig['auto_save'], true),
                $newConfig['frequency'] ?? '-',
                $newConfig['auto_save_amount'] ?? '-',
                $newConfig['auto_save'] ? ', first debit '.$newConfig['auto_save_start_date'] : ''
            ));

            if (! $dryRun) {
                $fd->forceFill(MifosTargetSavingsFields::fundingColumns($account) + ['configuration' => $newConfig])->save();
            }

            $repaired++;
        }

        $this->info(sprintf('%s %d, unresolved %d.', $dryRun ? 'Would repair' : 'Repaired', $repaired, $unresolved));

        if ($autoSaveOn) {
            $this->warn("{$autoSaveOn} plan(s) now have auto-save ON and will be debited on their first-debit date.");
        }
        if ($autoSaveHeld) {
            $this->comment("{$autoSaveHeld} plan(s) had auto-save on in Mifos; kept OFF. Re-run with --enable-auto-save to carry it over.");
        }

        return self::SUCCESS;
    }

    /**
     * The plan's own account if already linked; otherwise the Mifos source
     * account, matched the way the migration matched it — scoped to the plan's
     * borrower and company so a stale number can't attach someone else's account.
     */
    private function fundingAccount(FixedDeposit $fd, array $config): ?Savings
    {
        $query = fn () => Savings::withoutGlobalScopes()
            ->where('company_id', $fd->company_id)
            ->where('borrower_id', $fd->owner_id);

        if ($fd->savings_id && ($linked = $query()->whereKey($fd->savings_id)->first())) {
            return $linked;
        }

        foreach (array_filter([$config['mifos_source_account'] ?? null, $config['funding_source_id'] ?? null]) as $number) {
            $account = $query()
                ->where(fn ($q) => $q->where('account_number', $number)->orWhere('old_account_number', $number))
                ->first();

            if ($account) {
                return $account;
            }
        }

        return null;
    }
}
