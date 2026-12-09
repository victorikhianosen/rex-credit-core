<?php

use App\Models\LoanFormSchema;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $form = LoanFormSchema::where('loan_type', 'contract_financing')->first();
        if (! $form) {
            return;
        }

        $schema = (array) $form->schema;

        if (isset($schema['contract_details'])) {
            foreach ($schema['contract_details'] as &$field) {
                if ($field['key'] === 'contract_value') {
                    $field['type'] = 'number';
                }
            }
            unset($field);
        }

        if (isset($schema['collateral'])) {
            foreach ($schema['collateral'] as &$field) {
                if ($field['key'] === 'collateral_type') {
                    $field['type'] = 'select';
                    $field['options'] = [
                        'Vehicle (Minimum year model 2008)',
                        'Real Estate (C of O, Lagos Only)',
                        'Cash Deposit (Rex Bank / RexCredit Only)',
                        'Settlement Account',
                    ];
                }
            }
            unset($field);
        }

        $form->schema = $schema;
        $form->save();
    }

    public function down(): void
    {
        // Data fix only; not reversible.
    }
};
