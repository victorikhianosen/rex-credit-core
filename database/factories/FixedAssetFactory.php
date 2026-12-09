<?php

namespace Database\Factories;

use App\Models\FixedAsset;
use App\Models\Company;
use App\Models\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\FixedAsset>
 */
class FixedAssetFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'branch_id' => Branch::factory(),
            'name' => $this->faker->word() . ' Asset',
            'asset_type' => $this->faker->randomElement(['Equipment', 'Vehicle', 'Building', 'Furniture', 'Technology']),
            'is_purchased_or_opening_value' => $this->faker->randomElement(['purchased', 'opening']),
            'date' => $this->faker->date(),
            'book_value' => $this->faker->numberBetween(1000, 100000),
            'original_value' => $this->faker->numberBetween(1000, 100000),
            'asset_sold' => false,
            'sold_date' => null,
            'sold_value' => null,
            'status' => 'active',
            'depreciate_rate' => $this->faker->numberBetween(5, 20),
            'depreciation_frequency' => $this->faker->randomElement(['annual', 'monthly', 'quarterly']),
            'accumulated_depreciation' => 0,
            'net_book_value' => $this->faker->numberBetween(1000, 100000),
            'serial_number' => $this->faker->unique()->numerify('SN-#####'),
            'bought_from' => $this->faker->company(),
            'description_of_asset' => $this->faker->sentence(),
            'gl_configuration' => json_encode([
                'asset_gl' => null,
                'depreciation_expense_gl' => null,
                'accumulated_depreciation_gl' => null,
                'loss_on_fixed_asset_disposal_gl' => null,
                'gain_on_fixed_asset_disposal_gl' => null,
                'bank_gl' => null,
            ]),
        ];
    }
}
