<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\FixedAsset;

/**
 * Unit tests for FixedAsset model
 * These tests focus on model functionality without full migration support
 */
class FixedAssetModelTest extends TestCase
{
    /**
     * Test that FixedAsset model can be instantiated
     */
    public function test_fixed_asset_model_can_be_created(): void
    {
        $asset = new FixedAsset([
            'name' => 'Office Equipment',
            'asset_type' => 'Equipment',
            'is_purchased_or_opening_value' => 'purchased',
            'date' => '2025-01-01',
            'book_value' => 10000,
        ]);

        $this->assertEquals('Office Equipment', $asset->name);
        $this->assertEquals('Equipment', $asset->asset_type);
        $this->assertEquals('purchased', $asset->is_purchased_or_opening_value);
        $this->assertEquals(10000, $asset->book_value);
    }

    /**
     * Test FixedAsset fillable attributes
     */
    public function test_fixed_asset_fillable_attributes(): void
    {
        $asset = new FixedAsset();
        $fillable = $asset->getFillable();

        $expectedAttrs = [
            'asset_type',
            'name',
            'gl_configuration',
            'is_purchased_or_opening_value',
            'date',
            'book_value',
            'bank_account_id',
            'asset_sold',
            'sold_date',
            'sold_value',
            'destination_sold_bank_account_id',
            'replacement_value',
            'serial_number',
            'bought_from',
            'description_of_asset',
            'invoice_or_receipt_photo',
            'depreciation_value_over_time',
            'original_value',
            'depreciate_rate',
            'depreciation_frequency',
            'accumulated_depreciation',
            'net_book_value',
            'status',
            'company_id',
            'branch_id',
        ];

        foreach ($expectedAttrs as $attr) {
            $this->assertContains($attr, $fillable);
        }
    }

    /**
     * Test FixedAsset model uses SoftDeletes trait
     */
    public function test_fixed_asset_uses_soft_deletes(): void
    {
        $asset = new FixedAsset();

        $this->assertTrue(
            in_array('Illuminate\Database\Eloquent\SoftDeletes', class_uses_recursive(get_class($asset)))
        );
    }

    /**
     * Test GL configuration as JSON
     */
    public function test_gl_configuration_json_structure(): void
    {
        $glConfig = [
            'asset_gl' => 1,
            'depreciation_expense_gl' => 2,
            'accumulated_depreciation_gl' => 3,
            'loss_on_fixed_asset_disposal_gl' => 4,
            'gain_on_fixed_asset_disposal_gl' => 5,
            'bank_gl' => 6,
        ];

        $asset = new FixedAsset([
            'gl_configuration' => json_encode($glConfig),
        ]);

        $decoded = json_decode($asset->gl_configuration, true);

        $this->assertEquals($glConfig, $decoded);
        $this->assertEquals(1, $decoded['asset_gl']);
        $this->assertEquals(6, $decoded['bank_gl']);
    }

    /**
     * Test depreciation data JSON structure
     */
    public function test_depreciation_value_over_time_json(): void
    {
        $depData = [
            ['date' => '2025-01-01', 'value' => 100000],
            ['date' => '2026-01-01', 'value' => 95000],
        ];

        $asset = new FixedAsset([
            'depreciation_value_over_time' => json_encode($depData),
        ]);

        $decoded = json_decode($asset->depreciation_value_over_time, true);

        $this->assertCount(2, $decoded);
        $this->assertEquals('2025-01-01', $decoded[0]['date']);
        $this->assertEquals(100000, $decoded[0]['value']);
    }

    /**
     * Test asset attributes can be set and retrieved
     */
    public function test_asset_attributes_mass_assignment(): void
    {
        $data = [
            'name' => 'Building',
            'asset_type' => 'Building',
            'is_purchased_or_opening_value' => 'opening',
            'date' => '2024-01-01',
            'book_value' => 500000,
            'serial_number' => 'SN-001',
            'bought_from' => 'Constructor Inc',
            'depreciate_rate' => 5,
            'depreciation_frequency' => 'annual',
            'status' => 'active',
        ];

        $asset = new FixedAsset($data);

        foreach ($data as $key => $value) {
            $this->assertEquals($value, $asset->{$key});
        }
    }

    /**
     * Test asset sold flag and values
     */
    public function test_asset_sold_attributes(): void
    {
        $asset = new FixedAsset([
            'asset_sold' => true,
            'sold_date' => '2025-01-15',
            'sold_value' => 8000,
            'status' => 'disposed',
        ]);

        $this->assertTrue($asset->asset_sold);
        $this->assertEquals('2025-01-15', $asset->sold_date);
        $this->assertEquals(8000, $asset->sold_value);
        $this->assertEquals('disposed', $asset->status);
    }

    /**
     * Test asset types
     */
    public function test_various_asset_types(): void
    {
        $types = ['Equipment', 'Vehicle', 'Building', 'Furniture', 'Technology'];

        foreach ($types as $type) {
            $asset = new FixedAsset(['asset_type' => $type]);
            $this->assertEquals($type, $asset->asset_type);
        }
    }

    /**
     * Test asset net book value calculation fields
     */
    public function test_asset_depreciation_fields(): void
    {
        $asset = new FixedAsset([
            'book_value' => 10000,
            'accumulated_depreciation' => 2000,
            'net_book_value' => 8000,
            'depreciate_rate' => 10,
            'depreciation_frequency' => 'annual',
            'original_value' => 12000,
            'replacement_value' => 11000,
        ]);

        $this->assertEquals(10000, $asset->book_value);
        $this->assertEquals(2000, $asset->accumulated_depreciation);
        $this->assertEquals(8000, $asset->net_book_value);
        $this->assertEquals(10, $asset->depreciate_rate);
        $this->assertEquals('annual', $asset->depreciation_frequency);
        $this->assertEquals(12000, $asset->original_value);
        $this->assertEquals(11000, $asset->replacement_value);
    }

    /**
     * Test company and branch associations
     */
    public function test_asset_company_and_branch_fields(): void
    {
        $asset = new FixedAsset([
            'company_id' => 1,
            'branch_id' => 5,
            'name' => 'Equipment',
        ]);

        $this->assertEquals(1, $asset->company_id);
        $this->assertEquals(5, $asset->branch_id);
    }

    /**
     * Test asset nullable fields
     */
    public function test_asset_nullable_fields(): void
    {
        $asset = new FixedAsset([
            'name' => 'Asset',
            'asset_type' => 'Equipment',
            'is_purchased_or_opening_value' => 'purchased',
            'date' => '2025-01-01',
            'book_value' => 5000,
            'sold_value' => null,
            'sold_date' => null,
            'depreciate_rate' => null,
        ]);

        $this->assertNull($asset->sold_value);
        $this->assertNull($asset->sold_date);
        $this->assertNull($asset->depreciate_rate);
    }

    /**
     * Test asset ownership purchase vs opening value
     */
    public function test_asset_purchase_vs_opening(): void
    {
        $purchased = new FixedAsset([
            'is_purchased_or_opening_value' => 'purchased',
            'date' => '2025-01-01',
        ]);

        $opening = new FixedAsset([
            'is_purchased_or_opening_value' => 'opening',
            'date' => '2024-12-31',
        ]);

        $this->assertEquals('purchased', $purchased->is_purchased_or_opening_value);
        $this->assertEquals('opening', $opening->is_purchased_or_opening_value);
    }

    /**
     * Test asset with full GL configuration
     */
    public function test_complete_asset_with_all_fields(): void
    {
        $glConfig = [
            'asset_gl' => 100,
            'depreciation_expense_gl' => 200,
            'accumulated_depreciation_gl' => 300,
            'loss_on_fixed_asset_disposal_gl' => 400,
            'gain_on_fixed_asset_disposal_gl' => 500,
            'bank_gl' => 600,
        ];

        $depData = [
            ['date' => '2025-01-01', 'value' => 100000],
            ['date' => '2026-01-01', 'value' => 95000],
        ];

        $asset = new FixedAsset([
            'name' => 'Complete Asset',
            'asset_type' => 'Building',
            'is_purchased_or_opening_value' => 'purchased',
            'date' => '2025-01-01',
            'book_value' => 100000,
            'original_value' => 100000,
            'replacement_value' => 105000,
            'accumulated_depreciation' => 0,
            'net_book_value' => 100000,
            'depreciate_rate' => 2.5,
            'depreciation_frequency' => 'annual',
            'serial_number' => 'BL-001',
            'bought_from' => 'Real Estate Co',
            'description_of_asset' => 'Main office building',
            'gl_configuration' => json_encode($glConfig),
            'depreciation_value_over_time' => json_encode($depData),
            'asset_sold' => false,
            'status' => 'active',
            'company_id' => 1,
            'branch_id' => 1,
        ]);

        $this->assertEquals('Complete Asset', $asset->name);
        $this->assertEquals('Building', $asset->asset_type);
        $this->assertEquals(100000, $asset->book_value);
        $this->assertEquals('BL-001', $asset->serial_number);
        $this->assertFalse($asset->asset_sold);

        $glDecoded = json_decode($asset->gl_configuration, true);
        $this->assertEquals(100, $glDecoded['asset_gl']);

        $depDecoded = json_decode($asset->depreciation_value_over_time, true);
        $this->assertCount(2, $depDecoded);
    }
}
