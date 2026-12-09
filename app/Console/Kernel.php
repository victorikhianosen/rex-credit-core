<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // $schedule->command('inspire')->hourly();

        // Run interest processing daily at midnight
        $schedule->command('pos:expire-reserved-accounts')->everyMinute();

        // Tracked CIP float balance + low-balance email alerts (off the transfer path).
        $schedule->command('settlement-float:sync')->everyMinute()->withoutOverlapping()->runInBackground();

        // Wipe system_logs table at midnight every day
        $schedule->call(function () {
            \Illuminate\Support\Facades\DB::table('system_logs')->delete();
        })->dailyAt('00:00')->name('wipe-system-logs')->withoutOverlapping();

        // Expire maker–checker pending actions past their TTL
        $schedule->command('approvals:expire-stale')->hourly()->withoutOverlapping();

        // BaaS: finish or release movements we lost the answer to, and compare books with the wallets.
        // Auto-debit: ask for what wallets are short of before end of day takes installments, and settle answers through the day.
        $schedule->command('directdebit:collect')->dailyAt(config('directdebit.collect_at', '06:00'))->withoutOverlapping();
        $schedule->command('directdebit:collect --sweep-only')->everyThirtyMinutes()->withoutOverlapping();

        $schedule->command('baas:reconcile --movements')->everyFiveMinutes()->withoutOverlapping()->runInBackground();
        $schedule->command('baas:reconcile --parity')->dailyAt('01:30')->withoutOverlapping();

        // Credit AI learning loop: refresh repayment labels nightly (after EOD
        // snapshots), and log the model report monthly.
        $schedule->command('credit:label-outcomes')->dailyAt('04:30')->withoutOverlapping()->runInBackground();
        $schedule->command('credit:report --json')->monthlyOn(1, '06:00')
            ->appendOutputTo(storage_path('logs/credit-model-report.log'));
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }

    protected $commands = [
        \App\Console\Commands\AccrueDailyLoanInterest::class,
        \App\Console\Commands\DailyDbBackup::class,
        \App\Console\Commands\ExpireReservedTransferAccounts::class,
        \App\Console\Commands\SyncReservedTransferAccounts::class,
        \App\Console\Commands\LinkBusinessSavings::class,
        \App\Console\Commands\GrantAllPermissions::class,
        \App\Console\Commands\SyncSettlementFloats::class,
        \App\Console\Commands\ExpireStaleApprovals::class,
    ];
}
