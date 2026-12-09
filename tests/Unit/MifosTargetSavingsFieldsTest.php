<?php

namespace Tests\Unit;

use App\Models\Savings;
use App\Services\Migration\MifosTargetSavingsFields;
use Tests\TestCase;

/**
 * A Mifos-migrated target-savings plan must carry the same typed fields as an
 * app-created one: the API and app read auto_save as a bool (a "0" string hid
 * the customer's whole Rex Save list), and TargetSavingsAutoSaveService needs
 * auto_save + auto_save_amount + frequency + auto_save_start_date together.
 */
class MifosTargetSavingsFieldsTest extends TestCase
{
    private function account(): Savings
    {
        $savings = new Savings;
        $savings->id = 1138684;
        $savings->account_number = '0000453082';

        return $savings;
    }

    private function raw(array $overrides = []): array
    {
        return array_merge([
            'migrated_from' => 'mifos',
            'mifos_source_account' => '0000453082',
            'target_amount' => '1500000.00',
            'initial_amount' => '0.00',
            'recurring_amount' => '50000.00',
            'frequency' => 'Monthly',
            'auto_save' => '1',
            'next_saving_date' => '2026-05-29',
            'funding_source_type' => 'ACCOUNT',
            'funding_source_id' => '0000453082',
        ], $overrides);
    }

    public function test_mifos_strings_become_the_types_the_app_reads(): void
    {
        $config = MifosTargetSavingsFields::configuration($this->raw(['auto_save' => '0']), $this->account(), '2026-10-04');

        $this->assertFalse($config['auto_save']);
        $this->assertSame(1500000.0, $config['target_amount']);
        $this->assertSame(50000.0, $config['auto_save_amount']);
        $this->assertSame('monthly', $config['frequency']);
        $this->assertNull($config['auto_save_start_date']);
        $this->assertSame('0000453082', $config['savings_account_number']);
        // Raw Mifos values kept for audit and re-runs.
        $this->assertSame('0', $config['mifos_auto_save']);
        $this->assertSame('Monthly', $config['mifos_frequency']);
        $this->assertSame('0000453082', $config['funding_source_id']);
    }

    public function test_mifos_auto_save_carries_over_from_the_next_date_not_a_past_one(): void
    {
        $config = MifosTargetSavingsFields::configuration($this->raw(), $this->account(), '2026-10-04');

        $this->assertTrue($config['auto_save']);
        // 2026-05-29 rolled forward monthly → first date on or after the business date.
        $this->assertSame('2026-10-29', $config['auto_save_start_date']);
    }

    public function test_auto_save_can_be_held_off(): void
    {
        $config = MifosTargetSavingsFields::configuration($this->raw(), $this->account(), '2026-10-04', allowAutoSave: false);

        $this->assertFalse($config['auto_save']);
        $this->assertNull($config['auto_save_start_date']);
        $this->assertSame('1', $config['mifos_auto_save']);
        $this->assertSame(50000.0, $config['auto_save_amount']);
    }

    public function test_auto_save_needs_a_known_frequency_and_an_amount(): void
    {
        $noFrequency = MifosTargetSavingsFields::configuration($this->raw(['frequency' => null]), $this->account(), '2026-10-04');
        $oddFrequency = MifosTargetSavingsFields::configuration($this->raw(['frequency' => 'Quarterly']), $this->account(), '2026-10-04');
        $noAmount = MifosTargetSavingsFields::configuration($this->raw(['recurring_amount' => null]), $this->account(), '2026-10-04');

        $this->assertFalse($noFrequency['auto_save']);
        $this->assertNull($oddFrequency['frequency']);
        $this->assertFalse($oddFrequency['auto_save']);
        $this->assertFalse($noAmount['auto_save']);
        $this->assertNull($noAmount['auto_save_amount']);
    }

    public function test_rebuilding_an_already_repaired_configuration_is_stable(): void
    {
        $once = MifosTargetSavingsFields::configuration($this->raw(), $this->account(), '2026-10-04');
        $twice = MifosTargetSavingsFields::configuration($once, $this->account(), '2026-10-04');

        $this->assertSame($once, $twice);
    }

    public function test_next_saving_date_rolls_by_frequency(): void
    {
        $this->assertSame('2026-10-04', MifosTargetSavingsFields::nextSavingDate('2026-10-01', 'daily', '2026-10-04'));
        $this->assertSame('2026-10-08', MifosTargetSavingsFields::nextSavingDate('2026-10-01', 'weekly', '2026-10-04'));
        $this->assertSame('2026-11-01', MifosTargetSavingsFields::nextSavingDate('2026-10-01', 'monthly', '2026-10-04'));
        $this->assertSame('2026-12-01', MifosTargetSavingsFields::nextSavingDate('2026-12-01', 'monthly', '2026-10-04'));
        $this->assertSame('2026-10-04', MifosTargetSavingsFields::nextSavingDate(null, 'monthly', '2026-10-04'));
    }

    public function test_funding_columns_match_an_app_created_plan(): void
    {
        $this->assertSame(
            ['savings_id' => 1138684, 'savings_account_number' => '0000453082'],
            MifosTargetSavingsFields::fundingColumns($this->account())
        );
    }
}
