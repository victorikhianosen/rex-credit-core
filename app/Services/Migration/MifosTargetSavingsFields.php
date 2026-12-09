<?php

namespace App\Services\Migration;

use App\Models\Savings;
use Carbon\Carbon;

/**
 * Builds the fields a Mifos-migrated target-savings plan needs to behave like
 * one created in the mobile app (TargetSavingsController::create_target_saving
 * in rexmobileapp): the funding account on the plan itself, and a
 * configuration whose auto-save keys have the types the API, the app and
 * TargetSavingsAutoSaveService read.
 *
 * Mifos values arrive as raw CSV strings ("0"/"1", "Monthly", "100000.00").
 * Passed through untyped, auto_save "0" broke the app's whole Rex Save list,
 * and no savings_id/savings_account_number left top-up, withdrawal and
 * termination with no account. The raw values are kept under mifos_* keys so
 * a repair can rebuild the configuration without losing what Mifos said.
 */
class MifosTargetSavingsFields
{
    private const FREQUENCIES = [
        'daily' => 'daily', 'day' => 'daily',
        'weekly' => 'weekly', 'week' => 'weekly',
        'monthly' => 'monthly', 'month' => 'monthly',
    ];

    /**
     * @param  array  $raw  Mifos values: the CSV columns, or a previously migrated configuration
     * @param  bool  $allowAutoSave  false keeps auto-save off whatever Mifos said
     */
    public static function configuration(array $raw, Savings $fundingAccount, string $today, bool $allowAutoSave = true): array
    {
        $mifosAutoSave = $raw['mifos_auto_save'] ?? $raw['auto_save'] ?? null;
        $mifosFrequency = $raw['mifos_frequency'] ?? $raw['frequency'] ?? null;

        $frequency = self::frequency($mifosFrequency);
        $amount = self::positiveAmount($raw['recurring_amount'] ?? null);
        $autoSave = $allowAutoSave
            && filter_var($mifosAutoSave, FILTER_VALIDATE_BOOLEAN)
            && $frequency !== null
            && $amount !== null;

        $config = array_merge($raw, [
            'migrated_from' => 'mifos',
            'target_amount' => self::positiveAmount($raw['target_amount'] ?? null),
            'auto_save' => $autoSave,
            'auto_save_amount' => $amount,
            'frequency' => $frequency,
            'auto_save_start_date' => $autoSave
                ? self::nextSavingDate($raw['next_saving_date'] ?? null, $frequency, $today)
                : null,
            'savings_account_number' => (string) $fundingAccount->account_number,
            'mifos_auto_save' => $mifosAutoSave,
            'mifos_frequency' => $mifosFrequency,
        ]);

        return $config;
    }

    /** Columns on the fixed_deposits row itself, matching an app-created plan. */
    public static function fundingColumns(Savings $fundingAccount): array
    {
        return [
            'savings_id' => $fundingAccount->id,
            'savings_account_number' => (string) $fundingAccount->account_number,
        ];
    }

    public static function frequency(?string $value): ?string
    {
        return self::FREQUENCIES[strtolower(trim((string) $value))] ?? null;
    }

    /**
     * The Mifos next-saving date, rolled forward by whole periods to today or
     * later. TargetSavingsAutoSaveService debits as soon as the start date has
     * passed and nothing has been saved yet, so a past date would fire a
     * catch-up debit on the first run after migration.
     */
    public static function nextSavingDate(?string $nextSavingDate, string $frequency, string $today): string
    {
        $todayDate = Carbon::parse($today)->startOfDay();

        try {
            $date = $nextSavingDate ? Carbon::parse($nextSavingDate)->startOfDay() : $todayDate->copy();
        } catch (\Throwable) {
            $date = $todayDate->copy();
        }

        while ($date->lt($todayDate)) {
            $date = match ($frequency) {
                'daily' => $date->addDay(),
                'weekly' => $date->addWeek(),
                default => $date->addMonthNoOverflow(),
            };
        }

        return $date->toDateString();
    }

    private static function positiveAmount($value): ?float
    {
        if (! is_numeric($value)) {
            return null;
        }

        $amount = round((float) $value, 2);

        return $amount > 0 ? $amount : null;
    }
}
