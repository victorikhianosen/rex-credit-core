<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('loan_form_schemas')) {
            return;
        }

        $form = DB::table('loan_form_schemas')->where('loan_type', 'invoice_discounting')->first();
        if (! $form) {
            return;
        }

        $schema = json_decode((string) $form->schema, true) ?: [];
        $fields = $schema['contract_details'] ?? [];
        $existing = collect($fields)->keyBy('key');

        $requiredFields = [
            'counterparty' => ['key' => 'counterparty', 'type' => 'text', 'label' => 'Counterparty', 'required' => true],
            'buyer_name' => ['key' => 'buyer_name', 'type' => 'text', 'label' => 'Buyer Name', 'required' => true],
            'invoice_number' => ['key' => 'invoice_number', 'type' => 'text', 'label' => 'Invoice Number', 'required' => true],
            'invoice_upload' => ['key' => 'invoice_upload', 'type' => 'file', 'label' => 'Invoice File', 'required' => true],
            'invoice_value' => ['key' => 'invoice_value', 'type' => 'number', 'label' => 'Invoice Value', 'required' => true],
            'invoice_date' => ['key' => 'invoice_date', 'type' => 'date', 'label' => 'Invoice Date', 'required' => true],
            'due_date' => ['key' => 'due_date', 'type' => 'date', 'label' => 'Due Date', 'required' => true],
        ];

        $schema['contract_details'] = collect($requiredFields)
            ->map(fn (array $field, string $key) => $existing->get($key, $field))
            ->values()
            ->all();

        DB::table('loan_form_schemas')->where('id', $form->id)->update([
            'schema' => json_encode($schema),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Do not remove customer-facing form fields automatically.
    }
};
