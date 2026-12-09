<?php

namespace Database\Seeders;

use App\Models\CardInventory;
use Illuminate\Database\Seeder;

class TestCardInventorySeeder extends Seeder
{
    private const COMPANY_ID = 4;
    private const CARD_COUNT = 5;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $companyId = (int) env('TEST_CARD_COMPANY_ID', self::COMPANY_ID);
        $count = (int) env('TEST_CARD_COUNT', self::CARD_COUNT);

        for ($i = 1; $i <= $count; $i++) {
            $suffix = str_pad((string) $i, 4, '0', STR_PAD_LEFT);

            $card = CardInventory::create([
                'company_id' => $companyId,
                'supply_batch_id' => null,
                'providus_card_id' => 'TEST-CARD-' . $suffix . '-' . uniqid(),
                'masked_pan' => '5399********' . $suffix,
                'pan_encrypted' => '5399123456789' . str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                'card_product_code' => 'TEST',
                'card_type' => 'PHYSICAL',
                'expiry_date' => now()->addYears(3)->toDateString(),
                'status' => 'AVAILABLE',
            ]);

            $this->command->info("Created test card inventory id {$card->id} - {$card->masked_pan}");
        }

        $this->command->info("Seeded {$count} test cards for company_id {$companyId}.");
    }
}
