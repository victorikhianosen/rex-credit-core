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
        $keys = array_column($fields, 'key');
        $insertAt = array_search('invoice_upload', $keys, true);
        $insertAt = $insertAt === false ? count($fields) : $insertAt;

        $newFields = [];
        if (! in_array('buyer_name', $keys, true)) {
            $newFields[] = ['key' => 'buyer_name', 'type' => 'text', 'label' => 'Buyer Name', 'required' => true];
        }
        if (! in_array('invoice_number', $keys, true)) {
            $newFields[] = ['key' => 'invoice_number', 'type' => 'text', 'label' => 'Invoice Number', 'required' => true];
        }

        if ($newFields) {
            array_splice($fields, $insertAt, 0, $newFields);
            $schema['contract_details'] = $fields;
            DB::table('loan_form_schemas')->where('id', $form->id)->update([
                'schema' => json_encode($schema),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Form schemas may have been edited by staff; do not remove fields automatically.
    }
};
