<?php

namespace Database\Seeders;

use App\Models\SystemParam;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds system-wide GL keys for every company.
 *
 * Run for all companies : php artisan db:seed --class=SystemParamSeeder
 * Run for one company   : SystemParamSeeder::seedForCompany($companyId)
 *
 * Safe to re-run — only creates missing keys; never overwrites a value
 * an admin has already configured.
 */
class SystemParamSeeder extends Seeder
{
    private static array $params = [

        // ── Outward Transfers ────────────────────────────────────────────────
        [
            'key'        => 'nip_bank_gl',
            'label'      => 'Outward Transfer via NIP — Bank GL',
            'group'      => 'outward_transfer',
            'sort_order' => 1,
        ],
        [
            'key'        => 'cip_bank_gl',
            'label'      => 'Outward Transfer via CIP — Bank GL',
            'group'      => 'outward_transfer',
            'sort_order' => 2,
        ],
        [
            'key'        => 'fees_income_outward_nip_pos_gl',
            'label'      => 'Fee Income — Outward NIP (Rex POS)',
            'group'      => 'outward_transfer',
            'sort_order' => 3,
        ],
        [
            'key'        => 'fees_income_outward_nip_mobile_gl',
            'label'      => 'Fee Income — Outward NIP (Rex App)',
            'group'      => 'outward_transfer',
            'sort_order' => 4,
        ],
        [
            'key'        => 'fees_income_outward_cip_pos_gl',
            'label'      => 'Fee Income — Outward CIP (Rex POS)',
            'group'      => 'outward_transfer',
            'sort_order' => 5,
        ],
        [
            'key'        => 'fees_income_outward_cip_mobile_gl',
            'label'      => 'Fee Income — Outward CIP (Rex App)',
            'group'      => 'outward_transfer',
            'sort_order' => 6,
        ],
        [
            'key'        => 'commission_expense_support_staff_gl',
            'label'      => 'E-TRXN Commission Expense — Support Staff',
            'group'      => 'outward_transfer',
            'sort_order' => 7,
        ],
        [
            'key'        => 'commission_expense_business_development_gl',
            'label'      => 'E-TRXN Commission Expense — Business Development',
            'group'      => 'outward_transfer',
            'sort_order' => 8,
        ],
        [
            'key'        => 'commission_payable_support_staff_gl',
            'label'      => 'Commission Payable — Support Staff',
            'group'      => 'outward_transfer',
            'sort_order' => 9,
        ],
        [
            'key'        => 'commission_payable_business_development_gl',
            'label'      => 'Commission Payable — Business Development',
            'group'      => 'outward_transfer',
            'sort_order' => 10,
        ],
        [
            'key'        => 'stamp_duty_gl',
            'label'      => 'Outward Transfer — Stamp Duty Charge',
            'group'      => 'outward_transfer',
            'sort_order' => 11,
        ],

        // ── Inward Transfers ─────────────────────────────────────────────────
        [
            'key'        => 'fees_income_inward_nip_pos_gl',
            'label'      => 'Fee Income — Inward NIP (Rex POS)',
            'group'      => 'inward_transfer',
            'sort_order' => 1,
        ],
        [
            'key'        => 'fees_income_inward_nip_mobile_gl',
            'label'      => 'Fee Income — Inward NIP (Rex App)',
            'group'      => 'inward_transfer',
            'sort_order' => 2,
        ],

        // ── Card Purchase ────────────────────────────────────────────────────
        [
            'key'        => 'card_purchase_bank_gl',
            'label'      => 'Card Purchase — Bank GL',
            'group'      => 'card_purchase',
            'sort_order' => 1,
        ],
        [
            'key'        => 'card_purchase_fee_income_interswitch_gl',
            'label'      => 'Card Purchase — Fee Income (Interswitch)',
            'group'      => 'card_purchase',
            'sort_order' => 2,
        ],
        [
            'key'        => 'card_purchase_interswitch_payable_gl',
            'label'      => 'Card Purchase — Interswitch Payable GL',
            'group'      => 'card_purchase',
            'sort_order' => 3,
        ],
        [
            'key'        => 'card_purchase_fee_income_nibss_gl',
            'label'      => 'Card Purchase — Fee Income (NIBSS)',
            'group'      => 'card_purchase',
            'sort_order' => 4,
        ],
        [
            'key'        => 'card_purchase_nibss_fee_income_receivable_gl',
            'label'      => 'Card Purchase — NIBSS Fee Income Receivable',
            'group'      => 'card_purchase',
            'sort_order' => 5,
        ],
        [
            'key'        => 'card_purchase_interswitch_max_amount',
            'label'      => 'Card Purchase — Interswitch Max Amount (₦)',
            'group'      => 'card_purchase',
            'type'       => 'config',
            'sort_order' => 6,
            'value'      => '4999.99',
        ],
    ];

    public function run(): void
    {
        $companies = DB::table('companies')->pluck('id');

        foreach ($companies as $companyId) {
            static::seedForCompany((int) $companyId);
        }
    }

    public static function seedForCompany(int $companyId): void
    {
        foreach (static::$params as $param) {
            $exists = SystemParam::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->where('key', $param['key'])
                ->exists();

            if (!$exists) {
                SystemParam::withoutGlobalScopes()->create([
                    'company_id'  => $companyId,
                    'key'         => $param['key'],
                    'label'       => $param['label'],
                    'group'       => $param['group'],
                    'type'        => $param['type']  ?? 'gl',
                    'sort_order'  => $param['sort_order'],
                    'value'       => $param['value'] ?? null,
                ]);
            }
        }
    }
}
